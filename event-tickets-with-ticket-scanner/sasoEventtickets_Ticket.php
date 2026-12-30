<?php
if (!defined('ABSPATH')) exit; // direct access protection
include_once(plugin_dir_path(__FILE__)."init_file.php");
final class sasoEventtickets_Ticket {
	private $MAIN;

	/** True while rest_offline_sync processes events — redeem errors must
	 *  surface as exceptions (caught per event), never as wp_send_json_error
	 *  (wp_die) which would kill the process outside an AJAX request. */
	private $in_offline_sync_context = false;

	/** JSON error for the scanner endpoints. Production (REST / legacy AJAX):
	 *  the legacy answer shape — wp_send_json_error() echoes the JSON body and
	 *  terminates the request (t_e518263b: this branch used to call itself,
	 *  turning every online redeem error into a fatal 500). Everywhere the
	 *  die would kill a still-running process — offline sync per-event
	 *  handling, PHPUnit — a catchable exception is thrown instead. */
	private function _json_error($message) {
		if ($this->in_offline_sync_context || (defined('PHPUNIT_COMPOSER_INSTALL') && PHPUNIT_COMPOSER_INSTALL)) {
			throw new Exception(is_string($message) ? esc_html($message) : '');
		}
		wp_send_json_error($message);
	}

	private $request_uri;
	private $parts = null;

	private $codeObj;
	private $order;
	private $orders_cache = [];

	private $isScanner = null;
	private $authtoken = null; // only set if the ticket scanner is sending the request with authtoken
	private $authtoken_id = 0;  // resolved DB id of $authtoken — used as audit trail on redeem

	private $redeem_successfully = false;
	private $onlyLoggedInScannerAllowed = null;

	public static function Instance($request_uri) {
		static $inst = null;
        if ($inst === null) {
            $inst = new sasoEventtickets_Ticket($request_uri);
        } else {
			$inst->setRequestURI($request_uri);
		}
        return $inst;
	}

	public function __construct($request_uri) {
		global $sasoEventtickets;
		if ($sasoEventtickets == null) {
			$sasoEventtickets = sasoEventtickets::Instance();
		}
		$this->MAIN = $sasoEventtickets;

		$this->setRequestURI($request_uri);
		// Options are loaded lazily to avoid triggering translations before 'init'
		add_action( 'init', [$this, 'initOptionsFromConstructor'], 1 );
	}

	public function initOptionsFromConstructor(): void {
		$this->onlyLoggedInScannerAllowed = $this->MAIN->getOptions()->isOptionCheckboxActive('wcTicketOnlyLoggedInScannerAllowed');
		if ($this->MAIN->getOptions()->isOptionCheckboxActive('wcTicketActivateOBFlush')) {
			remove_action( 'shutdown', 'wp_ob_end_flush_all', 1 );
			add_action( 'shutdown', function() {
				while ( ob_get_level() > 0 ) {
					@ob_end_flush();
				}
			} );
		}
	}

	private function isOnlyLoggedInScannerAllowed(): bool {
		if ($this->onlyLoggedInScannerAllowed === null) {
			$this->onlyLoggedInScannerAllowed = $this->MAIN->getOptions()->isOptionCheckboxActive('wcTicketOnlyLoggedInScannerAllowed');
		}
		return $this->onlyLoggedInScannerAllowed;
	}

	/**
	 * Scanner access key check for the "open" scanner mode (no login, no role,
	 * no auth token). Returns true when the request carries the configured
	 * key. Returns a 401 WP_Error (code rest_scanner_access_key) when no key
	 * is configured or the given key does not match, so the scanner frontend
	 * can prompt for the key instead of failing silently.
	 *
	 * Fixes unauthenticated redeem_ticket (CWE-306, #015888): the open mode
	 * no longer grants access by default — the site owner must configure a
	 * key and hand it to the scanning staff.
	 */
	private function checkScannerAccessKey(WP_REST_Request $web_request) {
		$configured = (string) $this->MAIN->getOptions()->getOptionValue('wcTicketScannerAccessKey');
		$given = (string) $web_request->get_param('access_key');
		if ($configured === '' || $given === '' || !hash_equals($configured, $given)) {
			return new WP_Error('rest_scanner_access_key',
				__('Scanner access key required. The event organizer sets it under Event Tickets → Settings → Scanner (Scanner access key) and shares it with the scanning staff.', 'event-tickets-with-ticket-scanner'),
				['status' => 401]
			);
		}
		return true;
	}

	/**
	 * Rate limit for all scanner REST routes: 240 requests per minute per
	 * source IP (Cloudflare client IP when present). Protects against
	 * unauthenticated ticket-code guessing on routes that accept a code
	 * parameter. Returns true or a 429 WP_Error.
	 */
	private function checkScannerRateLimit() {
		$ip = 'unknown';
		if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
			$ip = $_SERVER['HTTP_CF_CONNECTING_IP'];
		} elseif (!empty($_SERVER['REMOTE_ADDR'])) {
			$ip = $_SERVER['REMOTE_ADDR'];
		}
		$bucket = 'sasoet_scan_rl_' . md5((string) $ip);
		$count = (int) get_transient($bucket);
		if ($count >= 240) {
			return new WP_Error('rest_scanner_rate_limited',
				__('Too many scanner requests. Please wait a minute and try again.', 'event-tickets-with-ticket-scanner'),
				['status' => 429]
			);
		}
		set_transient($bucket, $count + 1, MINUTE_IN_SECONDS);
		return true;
	}

	public function getWPMLProductId($product_id) {
		$pid = $product_id;
		if ($product_id) {
			$pid = apply_filters('wpml_object_id', $product_id, 'product', true );
			// polygone error handling or any other idiot is overwriting the wpml filter
			if ($pid == null || empty($pid) || !is_numeric($pid) || intval($pid) < 1) {
				$pid = $product_id;
			}
		}
		return $pid;
	}

	public function setRequestURI($request_uri) {
		$this->request_uri = trim($request_uri);
	}

	public function cronJobDaily() {
		$this->hideAllTicketProductsWithExpiredEndDate();
		$this->checkForPremiumSerialExpiration();
		do_action( $this->MAIN->_do_action_prefix.'ticket_cronJobDaily' );
	}

	/**
	 * Get premium subscription expiration info
	 *
	 * @return array Expiration info with keys: last_run, timestamp, expiration_date, timezone, subscription_type, grace_period_days
	 */
	public function get_expiration(): array {
		$option_name = $this->MAIN->getPrefix()."_premium_serial_expiration";
		$info = get_option( $option_name );
		$info_obj = [
			"last_run" => 0,
			"timestamp" => 0,
			"expiration_date" => "",
			"timezone" => "",
			"subscription_type" => "abo",      // 'abo' or 'lifetime'
			"grace_period_days" => 7,          // Days after expiration where features still work
			"last_success" => 0,               // Last successful license check
			"consecutive_failures" => 0        // Failed license check attempts
		];
		if (!empty($info)) {
			$decoded = json_decode($info, true);
			if (is_array($decoded)) {
				$info_obj = array_merge($info_obj, $decoded);
			}
		}
		$info_obj = apply_filters( $this->MAIN->_add_filter_prefix.'ticket_get_expiration', $info_obj );
		return $info_obj;
	}

	/**
	 * Check if the premium subscription is currently active
	 *
	 * Considers:
	 * - Lifetime licenses (timestamp = -1 or subscription_type = 'lifetime')
	 * - Regular subscriptions with expiration date
	 * - Grace period after expiration
	 *
	 * @return bool True if subscription is active, false if expired
	 */
	/**
	 * Does the installed premium plugin refresh the license state itself?
	 *
	 * Since premium 1.8.0 the premium plugin owns the server call. This used
	 * to gate a transition safety net in isSubscriptionActive() (old premium
	 * versions kept their features on) — that net was REMOVED on 2026-11-09,
	 * three months after the 1.8.0 rollout (license server data: only 15
	 * installations still checked in with < 1.8.0, 3 of them with expired
	 * licenses running premium for free). The license state alone decides.
	 * The method stays as a public diagnostic/filter surface.
	 *
	 * @return bool
	 */
	public function premiumProvidesLicenseState(): bool {
		$provides = defined('SASO_EVENTTICKETS_PREMIUM_PLUGIN_VERSION')
			&& version_compare(SASO_EVENTTICKETS_PREMIUM_PLUGIN_VERSION, '1.8.0', '>=');

		return (bool) apply_filters( $this->MAIN->_add_filter_prefix.'ticket_premiumProvidesLicenseState', $provides );
	}

	public function isSubscriptionActive(): bool {
		$info = $this->get_expiration();

		// Lifetime = immer aktiv
		if (isset($info['timestamp']) && $info['timestamp'] == -1) return true;
		if (isset($info['subscription_type']) && $info['subscription_type'] === 'lifetime') return true;

		// Zu viele Fehler hintereinander = inaktiv
		// Schwelle 10 statt 5: ein kurzer Serverausfall (z.B. Wartung) soll nicht
		// sofort Premium deaktivieren. Bei 7-Tage-Intervall = 70 Tage Toleranz.
		if (intval($info['consecutive_failures'] ?? 0) >= 10) return false;

		// Checksum-Prüfung: wurden Werte manipuliert?
		if (!$this->verifyExpirationChecksum($info)) return false;

		// Noch nie erfolgreich geprüft?
		$last_success = intval($info['last_success'] ?? 0);
		if ($last_success === 0) {
			// First-Install Grace: 3 Tage Zeit für ersten Server-Check
			$first_seen = intval($info['first_seen'] ?? 0);
			if ($first_seen === 0) {
				// Allererster Aufruf - first_seen setzen
				$this->setFirstSeen();
				return true;
			}
			// Mehr als 3 Tage ohne erfolgreichen Check = inaktiv
			return (time() - $first_seen) < (3 * 86400);
		}

		// Letzter erfolgreicher Check zu alt (>21 Tage) = inaktiv
		// 21 statt 10 Tage: gibt dem System mehr Zeit, sich von einem
		// Serverausfall zu erholen, bevor Premium deaktiviert wird.
		if ((time() - $last_success) > (21 * 86400)) return false;

		// Kein Timestamp vom Server = inaktiv (außer in Grace Period)
		if (empty($info['timestamp']) || $info['timestamp'] <= 0) return false;

		// Normale Expiration + Grace Period
		$grace_days = intval($info['grace_period_days'] ?? 7);
		return time() < ($info['timestamp'] + ($grace_days * 86400));
	}

	/**
	 * Store the result of a license check
	 *
	 * The license server is talked to by the premium plugin; the basic plugin only
	 * keeps the answer and decides the feature gate from it. Kept here so the
	 * checksum stays in one place.
	 *
	 * @param array $state Fields from the license server (timestamp, expiration_date,
	 *                     timezone, notvalid, subscription_type, grace_period_days)
	 * @return bool
	 */
	public function applyLicenseState(array $state): bool {
		$option_name = $this->MAIN->getPrefix()."_premium_serial_expiration";
		$info = get_option($option_name);
		$info_obj = !empty($info) ? json_decode($info, true) : [];
		if (!is_array($info_obj)) $info_obj = [];

		foreach (['timestamp', 'expiration_date', 'timezone', 'notvalid', 'isCheckCall', 'subscription_type', 'grace_period_days'] as $key) {
			if (array_key_exists($key, $state)) {
				$info_obj[$key] = $state[$key];
			}
		}

		$info_obj['last_run'] = time();
		$info_obj['last_success'] = time();
		$info_obj['consecutive_failures'] = 0;
		$info_obj['_checksum'] = $this->calculateExpirationChecksum($info_obj);

		$ret = update_option($option_name, $this->MAIN->getCore()->json_encode_with_error_handling($info_obj));
		do_action( $this->MAIN->_do_action_prefix.'ticket_applyLicenseState', $info_obj );

		return $ret !== false;
	}

	/**
	 * Record a license check that did not reach a verdict
	 *
	 * Counted, but the last successful check is kept — a short server outage must
	 * not switch premium off (isSubscriptionActive tolerates up to 10 in a row).
	 *
	 * @return void
	 */
	public function recordLicenseCheckFailure(): void {
		$option_name = $this->MAIN->getPrefix()."_premium_serial_expiration";
		$info = get_option($option_name);
		$info_obj = !empty($info) ? json_decode($info, true) : [];
		if (!is_array($info_obj)) $info_obj = [];

		$info_obj['consecutive_failures'] = intval($info_obj['consecutive_failures'] ?? 0) + 1;
		$info_obj['last_run'] = time();
		$info_obj['_checksum'] = $this->calculateExpirationChecksum($info_obj);

		update_option($option_name, $this->MAIN->getCore()->json_encode_with_error_handling($info_obj));
	}

	/**
	 * Calculate HMAC checksum over critical license fields to detect DB manipulation.
	 */
	private function calculateExpirationChecksum(array $info): string {
		$critical = [
			'timestamp' => $info['timestamp'] ?? 0,
			'last_success' => $info['last_success'] ?? 0,
			'notvalid' => $info['notvalid'] ?? 0,
			'consecutive_failures' => $info['consecutive_failures'] ?? 0,
		];
		$salt = defined('AUTH_KEY') ? AUTH_KEY : 'saso_et_fallback_salt';
		return hash_hmac('sha256', json_encode($critical), $salt);
	}

	/**
	 * Verify that stored license data has not been tampered with.
	 * Legacy data without checksum is accepted.
	 */
	private function verifyExpirationChecksum(array $info): bool {
		if (!isset($info['_checksum'])) return true; // Legacy-Daten ohne Checksum = OK
		return hash_equals($info['_checksum'], $this->calculateExpirationChecksum($info));
	}

	/**
	 * Record the first time the plugin was seen (for grace period on fresh installs).
	 */
	private function setFirstSeen(): void {
		$option_name = $this->MAIN->getPrefix() . "_premium_serial_expiration";
		$info = get_option($option_name);
		$info_obj = !empty($info) ? json_decode($info, true) : [];
		$info_obj['first_seen'] = time();
		$info_obj['_checksum'] = $this->calculateExpirationChecksum($info_obj);
		update_option($option_name, json_encode($info_obj));
	}

	public function checkForPremiumSerialExpiration(bool $force = false) {
		$option_name = $this->MAIN->getPrefix()."_premium_serial_expiration";
		// Also run when premium plugin is installed with a serial key but isPremium() is false (recovery from deadlock)
		$hasPremiumPlugin = class_exists('sasoEventtickets_PremiumFunctions');
		$serial = trim(get_option("saso-event-tickets-premium_serial", ""));
		$hasSerial = !empty($serial);
		if ($this->MAIN->isPremium() || ($hasPremiumPlugin && $hasSerial)) {
			$info_obj = $this->get_expiration();

			// Detect serial change: reset failure data so corrected serials get a fresh chance
			$serial_hash = $hasSerial ? md5($serial) : '';
			if (isset($info_obj["_serial_hash"]) && $info_obj["_serial_hash"] !== $serial_hash) {
				$info_obj["consecutive_failures"] = 0;
				$info_obj["last_run"] = 0;
				$info_obj["last_success"] = 0;
				unset($info_obj["notvalid"]);
			}
			// Force-check with failures = deadlock recovery: reset failures so the
			// server response can actually fix the state (otherwise isSubscriptionActive
			// stays false even after a successful server check).
			$stateChanged = false;
			if ($force && intval($info_obj["consecutive_failures"] ?? 0) > 0) {
				$info_obj["consecutive_failures"] = 0;
				$stateChanged = true;
			}
			if (($info_obj["_serial_hash"] ?? '') !== $serial_hash) {
				$stateChanged = true;
			}
			$info_obj["_serial_hash"] = $serial_hash;

			// Persist only what we actually decided here (force-reset, new serial) —
			// this write used to happen at the end of the removed server call
			if ($stateChanged) {
				$info_obj['_checksum'] = $this->calculateExpirationChecksum($info_obj);
				update_option($option_name, $this->MAIN->getCore()->json_encode_with_error_handling($info_obj));
			}

			$doCheck = false;
			if ($force) {
				$doCheck = true;
			} elseif ($info_obj["last_run"] == 0) {
				$doCheck = true;
			} else {
				if (isset($info_obj["timestamp"])) {
					if ($info_obj["timestamp"] >= 0) {
						$doCheck = true;
						if (strtotime("+21 days") > intval($info_obj["timestamp"])) {
							// check if enough time past after the last check
							if (strtotime("-7 days") < intval($info_obj["last_run"])) {
								$doCheck = false; // wait till the cache expires
							}
						}
					}
				} else {
					$doCheck = true;
				}
			}
			if ($doCheck && $hasSerial && defined('SASO_EVENTTICKETS_PREMIUM_PLUGIN_VERSION')) {
				// The basic plugin is on WordPress.org and must not phone home for
				// licensing. The premium plugin listens here, asks the server and
				// hands the verdict back via applyLicenseState().
				do_action( $this->MAIN->_do_action_prefix.'license_refresh_requested', $force );
			}
		}
		do_action( $this->MAIN->_do_action_prefix.'ticket_checkForPremiumSerialExpiration' );
	}

	private function hideAllTicketProductsWithExpiredEndDate() {
		if ($this->MAIN->getOptions()->isOptionCheckboxActive('wcTicketHideTicketAfterEventEnd')) {
			// Produkte abrufen, die nicht als "Privat" markiert sind
			$products_args = array(
				'post_type' => 'product',
				'post_status' => 'publish',
				'posts_per_page' => -1, // -1 zeigt alle Produkte an
				'meta_query' => array(
					/*array(
						'key' => '_visibility',
						'value' => array('catalog', 'visible'), // Produkte, die nicht als "Privat" gelten
						'compare' => 'IN',
					),*/
					[
					'key' => 'saso_eventtickets_is_ticket',
					'value' => 'yes',
					'compare' => '='
					]
				)
			);

			$products = get_posts($products_args);
			// Ergebnisse überprüfen
			if ($products && function_exists("wp_update_post")) {
				foreach ($products as $product) {
					// check if ticket
					$product_id = $product->ID; //$product->get_id();
					$product_id_orig = $this->getWPMLProductId($product_id);
					//if ($this->MAIN->getWC()->isTicketByProductId($product_id) ) {
						// check if event date end is set
						$dates = $this->calcDateStringAllowedRedeemFrom($product_id_orig);
						if (!empty($dates['ticket_end_date_orig'])) { // only if end date is also set
							// check if expired - non premium
							if ($dates['ticket_end_date_timestamp'] < $dates['server_time_timestamp']) {
								// set product to hidden
								$product_data = array(
									'ID' => $product_id,
									'post_status' => 'private', // Setzen Sie den Status auf 'private'
								);
								wp_update_post($product_data);
								if ($product_id != $product_id_orig) {
									// update the original product too
									$product_data = array(
										'ID' => $product_id_orig,
										'post_status' => 'private', // Setzen Sie den Status auf 'private'
									);
									wp_update_post($product_data);
								}
							}
						}
					//}
				}
			}

			do_action( $this->MAIN->_do_action_prefix.'ticket_hideAllTicketProductsWithExpiredEndDate', $products );
		}
	}

	function rest_permission_callback(WP_REST_Request $web_request) {
		$ret = false;

		// Rate limit: brute-force protection for all scanner routes (fixes
		// "no rate limit" on unauthenticated code guessing, #015888). 240
		// requests/minute per source IP; large events stay well below this
		// even with several scanners behind one connection.
		$rate_limit_check = $this->checkScannerRateLimit();
		if (is_wp_error($rate_limit_check)) {
			return $rate_limit_check;
		}

		// Path 1: Authtoken authentication (for scanner team without WP accounts)
		if ($web_request->has_param($this->MAIN->getAuthtokenHandler()::$authtoken_param)) {
			$authHandler = $this->MAIN->getAuthtokenHandler();
			$this->authtoken = $web_request->get_param($authHandler::$authtoken_param);
			$ret = $authHandler->checkAccessForAuthtoken($this->authtoken);
			if ($ret) {
				// Resolve token id once so the redeem record can reference it.
				$tokenObj = $authHandler->getAuthtokenByCode($this->authtoken);
				if ($tokenObj && !empty($tokenObj['id'])) {
					$this->authtoken_id = (int) $tokenObj['id'];
				}
			}
		} else {
			// Path 2: Scanner open mode — one gate for every caller (fixes
			// authenticated redeem_ticket, #015993): the scanner access key
			// now applies to logged-in users as well; only administrators
			// stay exempt (the organizer themselves). Anonymous without a
			// key stays closed (CWE-306, #015888); a logged-in non-admin
			// without the key gets the same 401 key prompt, so the scanner
			// UI asks for the key once — staff with a WP account simply
			// enters it like account-free staff does. Role, login-only and
			// auth-token modes are unchanged (Path 3 / Path 1).
			$allowed_role = $this->MAIN->getOptions()->getOptionValue('wcTicketScannerAllowedRoles');
			if ($allowed_role == "-" && !$this->isOnlyLoggedInScannerAllowed()) {
				$is_admin = is_user_logged_in()
					&& in_array("administrator", (array) wp_get_current_user()->roles, true);
				$ret = $is_admin ? true : $this->checkScannerAccessKey($web_request);
			} else {
				// Path 3: WordPress user authentication (must be logged in)
				if (!is_user_logged_in()) return false;

				$user = wp_get_current_user();
				$user_roles = (array) $user->roles;

				// Administrators always have access
				if (in_array("administrator", $user_roles)) return true;

				if ($this->isOnlyLoggedInScannerAllowed()) {
					// Strict mode: only administrators (already checked above)
					$ret = false;
				} else if ($allowed_role != "-") {
					// Specific role required
					$ret = in_array($allowed_role, $user_roles);
				}
			}
		}

		$ret = apply_filters( $this->MAIN->_add_filter_prefix.'ticket_rest_permission_callback', $ret, $web_request );
		return $ret;
	}
	function rest_permission_callback_offline_config(WP_REST_Request $web_request) {
		$rate_limit_check = $this->checkScannerRateLimit();
		if (is_wp_error($rate_limit_check)) {
			return $rate_limit_check;
		}

		$authHandler = $this->MAIN->getAuthtokenHandler();
		if ($web_request->has_param($authHandler::$authtoken_param)) {
			$code = (string) $web_request->get_param($authHandler::$authtoken_param);
			try {
				$tokenObj = $authHandler->getAuthtokenByCode($code);
			} catch (Exception $e) {
				$tokenObj = null; // unknown token → neutral answer
			}
			if ($tokenObj) {
				$this->authtoken = $code;
				if (!empty($tokenObj['id'])) $this->authtoken_id = (int) $tokenObj['id'];
			}
		}

		$ret = apply_filters( $this->MAIN->_add_filter_prefix.'ticket_rest_permission_callback', true, $web_request );
		return $ret;
	}
	function rest_ping(?WP_REST_Request $web_request = null) {
		return ['time'=>time(), 'img_pfad'=>plugins_url( "img/",__FILE__ ), '_ret'=>['_server'=>$this->getTimes()] ];
	}

	// ── offline scanning (token-controlled, engine serves the scanner) ──

	/**
	 * Resolve the auth token for an offline request (param or the one the
	 * permission callback already found). Returns the token row or null.
	 */
	private function offline_token(?WP_REST_Request $web_request) {
		$authHandler = $this->MAIN->getAuthtokenHandler();
		$code = null;
		if (is_object($web_request) && method_exists($web_request, 'get_param') && $web_request->has_param($authHandler::$authtoken_param)) {
			$code = $web_request->get_param($authHandler::$authtoken_param);
		}
		if (($code === null || $code === '') && !empty($this->authtoken)) {
			$code = $this->authtoken;
		}
		if (empty($code)) return null;
		try {
			$tokenObj = $authHandler->getAuthtokenByCode($code);
		} catch (Exception $e) {
			return null;
		}
		if (!$tokenObj) return null;
		// keep the redeem path's token context in sync (list bindings etc.)
		$this->authtoken = $code;
		if (!empty($tokenObj['id'])) $this->authtoken_id = (int) $tokenObj['id'];
		return $tokenObj;
	}

	private function offline_token_meta($tokenObj): array {
		$metaObj = $this->MAIN->getCore()->encodeMetaValuesAndFillObjectAuthtoken($tokenObj['meta'] ?? '');
		return is_array($metaObj['ticketscanner'] ?? null) ? $metaObj['ticketscanner'] : [];
	}

	/**
	 * Master switch for offline scanning: a premium feature. Off (or free
	 * version) means the scanner behaves exactly as before this existed —
	 * no pack, no queue, no endpoints answering anything.
	 */
	public function offline_master_active(): bool {
		return $this->MAIN->isPremium()
			&& $this->MAIN->getOptions()->isOptionCheckboxActive('ticketScannerOfflineMode');
	}

	public function offline_enabled_for_request(?WP_REST_Request $web_request): bool {
		if (!$this->offline_master_active()) return false;
		$tokenObj = $this->offline_token($web_request);
		if (!$tokenObj) return false;
		$ts = $this->offline_token_meta($tokenObj);
		return intval($ts['offline_enabled'] ?? 0) === 1;
	}

	function rest_offline_config($web_request) {
		if (!$this->offline_master_active()) {
			return ['offline' => false, 'mode' => 'off', 'lists' => '', 'label' => '', 'v' => time()];
		}
		$tokenObj = $this->offline_token($web_request);
		$ts = $tokenObj ? $this->offline_token_meta($tokenObj) : [];
		$tokenOn = $tokenObj && intval($ts['offline_enabled'] ?? 0) === 1;
		if ($tokenOn) {
			return [
				'offline' => true,
				'mode' => 'token',
				'lists' => (string) ($ts['offline_lists'] ?? 'all'),
				'label' => (string) ($tokenObj['name'] ?? ''),
				'v' => time(),
			];
		}
		// master on, but no (activated) token: the scanner has access — ask at
		// start whether to preload tickets (all from today, or today only)
		return ['offline' => true, 'mode' => 'ask', 'lists' => '', 'label' => '', 'v' => time()];
	}

	/**
	 * Ticket pack for offline validation: the lists the token may preload
	 * (offline_lists 'all' or csv) intersected with its list bindings.
	 * Tickets carry the public ticket id (what a scan delivers), the redeem
	 * budget, used count and flags — no buyer data (data minimization).
	 */
	function rest_offline_pack($web_request) {
		if (!$this->offline_master_active()) throw new Exception("#9013 ".esc_html__("offline scanning is not enabled", 'event-tickets-with-ticket-scanner'));
		$tokenObj = $this->offline_token($web_request);
		$ts = [];
		if ($tokenObj) {
			$ts = $this->offline_token_meta($tokenObj);
			if (intval($ts['offline_enabled'] ?? 0) !== 1) $ts = [];
		}
		// token packs follow the token's list setup; ask-loads (no token
		// activated) preload every accessible list — narrowed by scope
		$scope = strtolower(trim((string) (is_object($web_request) && method_exists($web_request, 'get_param') ? $web_request->get_param('scope') : '')) ?: 'all');
		if (!in_array($scope, ['all', 'today', 'since'], true)) $scope = 'all';

		$allowed = $this->offline_pack_list_ids($ts);
		$listsOut = [];
		foreach ($allowed as $listId) {
			if ($scope !== 'all' && !$this->offline_list_in_scope(intval($listId), $scope)) continue;
			$listRow = $this->MAIN->getDB()->_db_datenholen(
				"select id, name from ".$this->MAIN->getDB()->getTabelle('lists')." where id = ".intval($listId)." and aktiv = 1 limit 1"
			);
			if (empty($listRow)) continue;
			$tickets = [];
			$rows = $this->MAIN->getDB()->_db_datenholen(
				"select * from ".$this->MAIN->getDB()->getTabelle('codes')." where list_id = ".intval($listId)." and aktiv = 1"
			);
			foreach ((array) $rows as $row) {
				$codeObj = $this->MAIN->getCore()->setMetaObj($row);
				$metaObj = $codeObj['metaObj'];
				$publicId = $this->MAIN->getCore()->getTicketId($codeObj, $metaObj);
				if ($publicId === '') continue;
				$used = max(
					count((array) ($metaObj['wc_ticket']['stats_redeemed'] ?? [])),
					intval($row['redeemed'] ?? 0)
				);
				$tickets[] = [
					'c' => $publicId,
					'r' => max(1, $this->getMaxRedeemAmountOfTicket($codeObj)),
					'u' => $used,
					'cvv' => $this->MAIN->getCore()->isCVVRequiredForScanner($codeObj) ? 1 : 0,
				];
			}
			$listsOut[] = ['id' => intval($listId), 'name' => (string) $listRow[0]['name'], 'tickets' => $tickets];
		}
		return ['v' => time(), 'scope' => $scope, 'label' => $tokenObj ? (string) ($tokenObj['name'] ?? '') : '', 'lists' => $listsOut];
	}

	private function offline_pack_list_ids(array $ts): array {
		$db = $this->MAIN->getDB();
		$want = trim((string) ($ts['offline_lists'] ?? 'all'));
		if ($want === '' || strtolower($want) === 'all') {
			$rows = $db->_db_datenholen("select id from ".$db->getTabelle('lists')." where aktiv = 1 order by id asc");
			$ids = array_map('intval', array_column((array) $rows, 'id'));
		} else {
			$ids = array_filter(array_map('intval', explode(',', $want)));
		}
		$bound = trim((string) ($ts['bound_to_lists'] ?? ''));
		if ($bound !== '') {
			$boundIds = array_filter(array_map('intval', explode(',', $bound)));
			$ids = array_values(array_intersect($ids, $boundIds));
		}
		return array_values(array_unique($ids));
	}

	private function offline_reset_scan_state() {
		// between replayed events the per-scan caches must go, the token stays
		$this->setCodeObj(null);
		$ref = new ReflectionProperty($this, 'parts');
		$ref->setAccessible(true);
		$ref->setValue($this, null);
		$refO = new ReflectionProperty($this, 'order');
		$refO->setAccessible(true);
		$refO->setValue($this, null);
	}

	/**
	 * Event window scope for ask-loads: 'today' = running today, 'since' =
	 * not over yet. Lists without event dates always pass — never lose a
	 * ticket just because the organizer skipped the date fields.
	 */
	private function offline_list_in_scope(int $listId, string $scope): bool {
		$row = $this->MAIN->getDB()->_db_datenholen(
			"select meta from ".$this->MAIN->getDB()->getTabelle('lists')." where id = ".$listId." limit 1"
		);
		if (empty($row)) return false;
		$metaObj = $this->MAIN->getCore()->encodeMetaValuesAndFillObjectList($row[0]['meta'] ?? '');
		$start = trim((string) ($metaObj['event_start_date'] ?? ''));
		$end = trim((string) ($metaObj['event_end_date'] ?? ''));
		if ($start === '' && $end === '') return true;
		$todayStart = strtotime(wp_date('Y-m-d') . ' 00:00:00');
		$todayEnd = strtotime(wp_date('Y-m-d') . ' 23:59:59');
		$startTs = $start !== '' ? strtotime($start . ' ' . trim((string) ($metaObj['event_start_time'] ?? '')) . '') : null;
		$endTs = $end !== '' ? strtotime($end . ' ' . (trim((string) ($metaObj['event_end_time'] ?? '')) ?: '23:59:59')) : null;
		if ($scope === 'today') {
			$from = $startTs ?? 0;
			$to = $endTs ?? PHP_INT_MAX;
			return $from <= $todayEnd && $to >= $todayStart;
		}
		// since: not over yet
		$to = $endTs ?? PHP_INT_MAX;
		return $to >= $todayStart;
	}

	/**
	 * Replay queued offline scans. Each event runs through the SAME redeem
	 * path as a live scan (CVV gate, token bindings, direct-sale state).
	 * Idempotent per client event id: a network retry returns the stored
	 * result, marked duplicate — never a second redemption.
	 * Returns per event: state ok|conflict|invalid|cvv, duplicate flag.
	 */
	function rest_offline_sync(WP_REST_Request $web_request) {
		$this->in_offline_sync_context = true;
		try {
		return $this->_rest_offline_sync_inner($web_request);
		} finally {
			$this->in_offline_sync_context = false;
		}
	}

	private function _rest_offline_sync_inner(WP_REST_Request $web_request) {
		if (!$this->offline_master_active()) throw new Exception("#9023 ".esc_html__("offline scanning is not enabled", 'event-tickets-with-ticket-scanner'));
		$tokenObj = $this->offline_token($web_request);
		if ($tokenObj) {
			$ts = $this->offline_token_meta($tokenObj);
			if (intval($ts['offline_enabled'] ?? 0) !== 1) throw new Exception("#9021 ".esc_html__("offline scanning is not enabled for this token", 'event-tickets-with-ticket-scanner'));
		}

		$scannerId = trim((string) $web_request->get_param('sid'));
		$events = $web_request->get_param('events');
		if (!is_array($events) || count($events) === 0) throw new Exception("#9022 ".esc_html__("no events", 'event-tickets-with-ticket-scanner'));

		$results = [];
		foreach ($events as $event) {
			if (!is_array($event)) continue;
			$eid = substr(trim((string) ($event['eid'] ?? '')), 0, 64);
			$code = trim((string) ($event['code'] ?? ''));
			if ($eid === '' || $code === '') {
				$results[] = ['eid' => $eid, 'state' => 'invalid', 'msg' => 'malformed event'];
				continue;
			}

			// dedupe: already processed event ids answer with the stored state
			// security (Wordfence review 2026-10): eid is client-controlled REST
			// input — must never be interpolated raw. Prepared + escaped.
			$existing = $this->MAIN->getDB()->_db_datenholen_prepared(
				"select state from ".$this->MAIN->getDB()->getTabelle('offline_sync')." where eid = %s limit 1",
				[$eid]
			);
			if (!empty($existing)) {
				$results[] = ['eid' => $eid, 'state' => (string) $existing[0]['state'], 'duplicate' => true];
				continue;
			}

			$state = 'invalid';
			$msg = '';
			try {
				$evReq = new WP_REST_Request('GET');
				$evReq->set_param('code', $code);
				if (!empty($event['cvv']) && is_string($event['cvv'])) $evReq->set_param('cvv', $event['cvv']);
				$ret = $this->rest_redeem_ticket($evReq);
				$payload = is_array($ret) ? $ret : (is_object($ret) && method_exists($ret, 'get_data') ? $ret->get_data() : null);
				if (is_array($payload) && !empty($payload['requires_cvv'])) {
					$state = 'cvv';
					$msg = 'cvv required';
				} elseif (is_array($payload) && !empty($payload['redeem_successfully'])) {
					$state = 'ok';
				} else {
					$msg = 'redeem refused';
				}
				$this->offline_reset_scan_state();
			} catch (Exception $e) {
				$m = strtolower($e->getMessage());
				if (strpos($m, 'cvv') !== false) {
					$state = 'cvv';
				} elseif (strpos($m, 'redeem') !== false) {
					$state = 'conflict';
					$msg = 'already redeemed (another scanner or earlier scan)';
				} else {
					$msg = substr($e->getMessage(), 0, 200);
				}
				$this->offline_reset_scan_state();
			}

			$this->MAIN->getDB()->insert('offline_sync', [
				'time' => current_time('mysql'),
				'eid' => $eid,
				'authtoken_id' => $this->authtoken_id,
				'scanner_id' => substr($scannerId, 0, 64),
				'code' => substr($code, 0, 255),
				'state' => $state,
			]);
			$results[] = ['eid' => $eid, 'state' => $state, 'duplicate' => false, 'msg' => $msg];
		}
		return ['results' => $results, 'v' => time()];
	}

	function rest_helper_tickets_redeemed($codeObj) {
		$metaObj = $metaObj = $codeObj['metaObj'];
		$ret = [];
		$ret['tickets_redeemed'] = 0;
		$ret['tickets_redeemed_by_codes'] = 0;
		$ret['tickets_redeemed_not_by_codes'] = 0;
		$ret['tickets_redeemed_show'] = false;
		$ret['tickets_redeemed_show_c'] = false;
		$ret['tickets_redeemed_show_cn'] = false;
		if (isset($metaObj['woocommerce']) && isset($metaObj['woocommerce']['product_id'])) {
			if ($this->MAIN->getOptions()->isOptionCheckboxActive('wcTicketDisplayRedeemedAtScanner') == false) {
				$ret['tickets_redeemed_show'] = true;
				if ($this->MAIN->isPremium() && method_exists($this->MAIN->getPremiumFunctions(), 'getTicketStats')) {
					if (method_exists($this->MAIN->getPremiumFunctions()->getTicketStats(), 'getEntryAmountForProductId')) {
						$ret['tickets_redeemed'] = $this->MAIN->getPremiumFunctions()->getTicketStats()->getEntryAmountForProductId($metaObj['woocommerce']['product_id']);
					}
				}
			}
			if ($this->MAIN->getOptions()->isOptionCheckboxActive('wcTicketDisplayRedeemedByCodesAtScanner') == true) {
				$ret['tickets_redeemed_show_c'] = true;
				if ($this->MAIN->isPremium() && method_exists($this->MAIN->getPremiumFunctions(), 'getTicketStats')) {
					if (method_exists($this->MAIN->getPremiumFunctions()->getTicketStats(), 'getEntryAmountForProductIdRedeemed')) {
						$ret['tickets_redeemed_by_codes'] = $this->MAIN->getPremiumFunctions()->getTicketStats()->getEntryAmountForProductIdRedeemed($metaObj['woocommerce']['product_id']);
					}
				}
			}
			if ($this->MAIN->getOptions()->isOptionCheckboxActive('wcTicketDisplayRedeemedNotByCodesAtScanner') == true) {
				$ret['tickets_redeemed_show_cn'] = true;
				if ($this->MAIN->isPremium() && method_exists($this->MAIN->getPremiumFunctions(), 'getTicketStats')) {
					if (method_exists($this->MAIN->getPremiumFunctions()->getTicketStats(), 'getEntryAmountForProductIdNotRedeemed')) {
						$ret['tickets_redeemed_not_by_codes'] = $this->MAIN->getPremiumFunctions()->getTicketStats()->getEntryAmountForProductIdNotRedeemed($metaObj['woocommerce']['product_id']);
					}
				}
			}
		}
		$ret = apply_filters( $this->MAIN->_add_filter_prefix.'ticket_rest_permission_callback', $ret, $codeObj );
		return $ret;
	}

	private function isProductAllowedByAuthToken($product_ids=[]) {
		if (!is_array($product_ids)) {
			$product_ids = [$product_ids];
		}
		$ret = false;
		if ($this->authtoken == null){
			$ret = true;
		} else {
			$authHandler = $this->MAIN->getAuthtokenHandler();
			if ($authHandler->isProductAllowedByAuthToken($this->authtoken, $product_ids)) {
				$ret = true;
			}
		}
		$ret = apply_filters( $this->MAIN->_add_filter_prefix.'ticket_isProductAllowedByAuthToken', $ret, $product_ids );
		if ($ret == false) {
			throw new Exception("#301 - product id ".esc_html(join(", ", $product_ids))." is not allowed to be rededemed with this ticket scanner authentication");
		}
	}
	/**
	 * Guard: may this scanner token redeem a ticket of this list?
	 *
	 * Applies to every ticket. For tickets without an order it is the only
	 * restriction there is — they carry no product to bind a token to.
	 *
	 * @param int $list_id Ticket list of the scanned ticket
	 * @return void
	 * @throws Exception When the token is bound to other lists
	 */
	private function isListAllowedByAuthToken($list_id) {
		$list_id = intval($list_id);
		$ret = true;
		if ($this->authtoken != null) {
			$ret = $this->MAIN->getAuthtokenHandler()->isListAllowedByAuthToken($this->authtoken, [$list_id]);
		}
		$ret = apply_filters( $this->MAIN->_add_filter_prefix.'ticket_isListAllowedByAuthToken', $ret, $list_id );
		if ($ret == false) {
			throw new Exception("#304 - ticket list ".esc_html($list_id)." is not allowed to be redeemed with this ticket scanner authentication");
		}
	}

	private function is_ticket_code_orderticket($code) {
		// is it an order ticket id
		$ret = false;
		$code = trim($code);
		if (strlen($code) > 13 && substr($code, 0, 13) == "ordertickets-") {
			$ret = true;
		}
		$ret = apply_filters( $this->MAIN->_add_filter_prefix.'ticket_is_ticket_code_orderticket', $ret, $code );
		return $ret;
	}
	function rest_retrieve_ticket($web_request) {
		// Accept code from $_GET / $_POST (legacy AJAX path) OR from the
		// WP_REST_Request object (REST API path / PHPUnit tests).
		$code = '';
		if (SASO_EVENTTICKETS::issetRPara('code')) {
			$code = trim(SASO_EVENTTICKETS::getRequestPara('code'));
		} elseif (is_object($web_request) && method_exists($web_request, 'get_param')) {
			$paramCode = $web_request->get_param('code');
			if ($paramCode !== null && $paramCode !== '') {
				$code = trim((string) $paramCode);
				// Propagate to $_GET so downstream helpers (getTicketURLComponents,
				// issetRPara) can see the code without needing a browser request.
				$_GET['code'] = $code;
			}
		}
		if ($code === '') {
			return $this->_json_error(esc_html__("code missing", 'event-tickets-with-ticket-scanner'));
		}
		// Read CVV from REST request object (preferred) or superglobal fallback.
		$cvv = '';
		if (is_object($web_request) && method_exists($web_request, 'get_param')) {
			$paramCvv = $web_request->get_param('cvv');
			if ($paramCvv !== null) {
				$cvv = trim((string) $paramCvv);
			}
		}
		if ($cvv === '' && SASO_EVENTTICKETS::issetRPara('cvv')) {
			$rawCvv = SASO_EVENTTICKETS::getRequestPara('cvv');
			if (!is_array($rawCvv)) {
				$cvv = trim((string) $rawCvv);
			}
		}
		if ($this->is_ticket_code_orderticket($code)) {
			// Order-ticket path: cvv may be a per-row map keyed by ticket code
			// (cvv[ticketCode1]=val1&cvv[ticketCode2]=val2). Task 15.
			$cvvMap = $this->readCVVMapFromRequest($web_request);
			return $this->retrieve_order_ticket($code, $cvvMap);
		}
		// Proof gate (discount ticket types): proof_ok=1 is the scanner's
		// "eligibility checked at the door" confirmation — without it a
		// proof-required ticket is returned unredeemed with its infos.
		$proofConfirmed = false;
		if (SASO_EVENTTICKETS::issetRPara('proof_ok')) {
			$proofConfirmed = intval(SASO_EVENTTICKETS::getRequestPara('proof_ok')) === 1;
		} elseif (is_object($web_request) && method_exists($web_request, 'get_param')) {
			$paramProof = $web_request->get_param('proof_ok');
			if ($paramProof !== null) {
				$proofConfirmed = intval($paramProof) === 1;
			}
		}
		return $this->retrieve_ticket($code, $cvv, $proofConfirmed);
	}

	/**
	 * Read the per-row CVV map from a request. Order-ticket scans can supply
	 * CVVs per ticket as cvv[ticketCode1]=val1&cvv[ticketCode2]=val2 or as a
	 * JSON-encoded string. Returns an associative array keyed by ticket code.
	 *
	 * @param mixed $web_request WP_REST_Request or null
	 * @return array<string,string> map of ticket-code => cvv (trimmed strings)
	 */
	private function readCVVMapFromRequest($web_request): array {
		$cvvMap = [];
		// Prefer REST request object — has its own param store independent of $_GET/$_POST.
		if (is_object($web_request) && method_exists($web_request, 'get_param')) {
			$paramCvv = $web_request->get_param('cvv');
			if (is_array($paramCvv)) {
				$cvvMap = $paramCvv;
			} elseif ($paramCvv !== null && $paramCvv !== '') {
				$decoded = json_decode((string) $paramCvv, true);
				if (is_array($decoded)) {
					$cvvMap = $decoded;
				}
			}
		}
		if (empty($cvvMap) && SASO_EVENTTICKETS::issetRPara('cvv')) {
			$raw = SASO_EVENTTICKETS::getRequestPara('cvv');
			if (is_array($raw)) {
				$cvvMap = $raw;
			} elseif (is_string($raw) && $raw !== '') {
				$decoded = json_decode($raw, true);
				if (is_array($decoded)) {
					$cvvMap = $decoded;
				}
			}
		}
		$normalized = [];
		foreach ($cvvMap as $k => $v) {
			$normalized[(string) $k] = is_scalar($v) ? trim((string) $v) : '';
		}
		return $normalized;
	}

	/**
	 * Strip ticket details from an order-ticket info row when its CVV gate fails.
	 * Exposes only the fields the scanner JS needs before CVV is verified:
	 * code, public_ticket_id, requires_cvv, attempts_remaining, locked,
	 * product_id, product_parent_id. No name/seat/order details.
	 *
	 * product_id and product_parent_id are deliberately retained: ticket_scanner.js
	 * (displayOrderTicketInfo, line ~1397) matches every ticket_infos row to its
	 * product group using `item.product_id == product.product_id &&
	 * item.product_parent_id == product.product_parent_id`. Without these two fields
	 * CVV-required rows would not be rendered inside the correct product section.
	 * Both values are product-public (visible in the shop URL / HTML) and carry no
	 * personal or booking-sensitive information.
	 *
	 * @param array       $ticketObj  Original ticket info row (will be replaced).
	 *                                Expected keys: code, code_display, code_public,
	 *                                product_id, product_parent_id.
	 * @param array|null  $cvvResult  Result of verifyCVV, or null if CVV missing.
	 * @param array       $metaObj    metaObj of the code (for cvv_attempts fallback).
	 * @return array Stripped row exposing only the fields listed above.
	 */
	private function stripDetailsForCVVLocked(array $ticketObj, ?array $cvvResult, array $metaObj): array {
		$attemptsRemaining = 5;
		$locked = false;
		if (is_array($cvvResult)) {
			$attemptsRemaining = (int) ($cvvResult['attempts_remaining'] ?? 0);
			$locked = (bool) ($cvvResult['locked'] ?? false);
		} else {
			$attempts = $metaObj['cvv_attempts'] ?? ['count' => 0, 'locked' => false];
			$attemptsRemaining = max(0, 5 - (int) ($attempts['count'] ?? 0));
			$locked = (bool) ($attempts['locked'] ?? false);
		}
		return [
			'requires_cvv'       => true,
			'attempts_remaining' => $attemptsRemaining,
			'locked'             => $locked,
			'public_ticket_id'   => (string) ($ticketObj['code_public'] ?? ''),
			'code_public'        => (string) ($ticketObj['code_public'] ?? ''),
			'code'               => (string) ($ticketObj['code'] ?? ''),
			'code_display'       => (string) ($ticketObj['code_display'] ?? ''),
			// product_id / product_parent_id are product-public values needed by
			// ticket_scanner.js to place this row in the correct product section.
			'product_id'         => (int) ($ticketObj['product_id'] ?? 0),
			'product_parent_id'  => (int) ($ticketObj['product_parent_id'] ?? 0),
		];
	}

	private function retrieve_order_ticket($code, array $cvvMap = []) {
		$parts = $this->getParts($code);
		if (!isset($parts["order_id"]) || !isset($parts["code"])) throw new Exception("#299 - wrong order ticket id");
		if (empty($parts["order_id"]) || empty($parts["code"])) throw new Exception("#297 - wrong order ticket id");

		$infos = $this->getOrderTicketsInfos($parts['order_id'], $parts['code']);
		if (!is_array($infos)) throw new Exception("#298 - wrong order ticket id");

		// Task 15 — per-row CVV gate: each ticket row may have its own CVV requirement.
		// Rows whose product requires CVV but for which no valid CVV was supplied get
		// their details stripped (anti-info-leak). Other rows pass through untouched.
		if (isset($infos['ticket_infos']) && is_array($infos['ticket_infos'])) {
			$infos['ticket_infos'] = $this->applyCVVGateToTicketInfos($infos['ticket_infos'], $cvvMap);
			$infos['cvv_required_for_any_row'] = false;
			foreach ($infos['ticket_infos'] as $row) {
				if (!empty($row['requires_cvv'])) {
					$infos['cvv_required_for_any_row'] = true;
					break;
				}
			}
		}

		$infos = apply_filters( $this->MAIN->_add_filter_prefix.'ticket_retrieve_order_ticket', $infos, $code );

		return $infos;
	}

	/**
	 * Apply per-row CVV gating to an order-ticket's ticket_infos array.
	 * Each row is checked against isCVVRequiredForScanner; rows that require CVV
	 * but have no/wrong CVV supplied are replaced with a stripped row that exposes
	 * only minimal anti-info-leak fields. Locked rows return the locked stub.
	 *
	 * @param array $ticketInfos Original ticket_infos array from getOrderTicketsInfos
	 * @param array<string,string> $cvvMap Map of raw ticket code => CVV input
	 * @return array Updated ticket_infos with stripped rows for CVV-blocked tickets
	 */
	private function applyCVVGateToTicketInfos(array $ticketInfos, array $cvvMap): array {
		foreach ($ticketInfos as $idx => $ticketObj) {
			$rawCode = (string) ($ticketObj['code'] ?? '');
			$displayCode = (string) ($ticketObj['code_display'] ?? '');
			if ($rawCode === '') continue;

			// Check locked state first via direct meta read — avoids needing to
			// load codeObj for an already-locked ticket.
			$lockedRow = $this->loadLockedMetaForCode($rawCode);
			if ($lockedRow !== null) {
				$ticketInfos[$idx] = [
					'requires_cvv'       => true,
					'attempts_remaining' => 0,
					'locked'             => true,
					'public_ticket_id'   => (string) ($ticketObj['code_public'] ?? ($lockedRow['public_ticket_id'] ?? '')),
					'code_public'        => (string) ($ticketObj['code_public'] ?? ''),
					'code'               => $rawCode,
					'code_display'       => $displayCode,
					'product_id'         => (int) ($ticketObj['product_id'] ?? 0),
					'product_parent_id'  => (int) ($ticketObj['product_parent_id'] ?? 0),
				];
				continue;
			}

			try {
				$codeObj = $this->MAIN->getCore()->retrieveCodeByCode($rawCode);
			} catch (Exception $e) {
				continue;
			}
			$codeObj = $this->MAIN->getCore()->setMetaObj($codeObj);
			$metaObj = $codeObj['metaObj'] ?? [];

			if (!$this->MAIN->getCore()->isCVVRequiredForScanner($codeObj)) {
				continue; // no CVV required — row passes through normally
			}

			// CVV map may be keyed by either raw or display code — accept both.
			$cvvInput = '';
			if (isset($cvvMap[$rawCode])) {
				$cvvInput = (string) $cvvMap[$rawCode];
			} elseif ($displayCode !== '' && isset($cvvMap[$displayCode])) {
				$cvvInput = (string) $cvvMap[$displayCode];
			}
			if ($cvvInput === '') {
				$ticketInfos[$idx] = $this->stripDetailsForCVVLocked($ticketObj, null, $metaObj);
				continue;
			}
			$result = $this->MAIN->getCore()->verifyCVV($codeObj, $cvvInput);
			if (!$result['ok']) {
				$ticketInfos[$idx] = $this->stripDetailsForCVVLocked($ticketObj, $result, $metaObj);
				continue;
			}
			// CVV verified — row passes through untouched
		}
		return $ticketInfos;
	}

	/**
	 * Quick locked-state probe for a raw code. Mirrors the locked pre-check in
	 * retrieve_ticket/redeem_ticket but operates on the raw code (no scanner-format
	 * decoding needed because the order-ticket already has the raw code).
	 *
	 * @param string $rawCode Raw code value (column codes.code)
	 * @return array{public_ticket_id:string}|null Returns minimal info if locked, null otherwise
	 */
	private function loadLockedMetaForCode(string $rawCode): ?array {
		if ($rawCode === '') return null;
		global $wpdb;
		$codesTable = $this->MAIN->getDB()->getTabelle('codes');
		$row = $wpdb->get_row(
			$wpdb->prepare("SELECT meta FROM $codesTable WHERE code = %s LIMIT 1", $rawCode),
			ARRAY_A
		);
		if ($row === null) return null;
		$rowMeta = json_decode($row['meta'] ?? '', true);
		if (!is_array($rowMeta) || empty($rowMeta['cvv_attempts']['locked'])) {
			return null;
		}
		return [
			'public_ticket_id' => (string) ($rowMeta['wc_ticket']['_public_ticket_id'] ?? ''),
		];
	}
	private function retrieve_ticket($code, string $cvv = '', bool $proofConfirmed = false) {
		$ret = [];

		// CVV-locked pre-check: if this ticket was locked by 5 wrong CVV attempts,
		// return the structured locked response directly. We skip the normal
		// getCodeObj() call because it throws on aktiv=0, which a CVV-lock sets.
		try {
			$_preCheckRawCode = $this->getParts($code)['code'] ?? '';
		} catch (Exception $_e) {
			$_preCheckRawCode = '';
		}
		if (!empty($_preCheckRawCode)) {
			global $wpdb;
			$codesTable = $this->MAIN->getDB()->getTabelle('codes');
			$row = $wpdb->get_row(
				$wpdb->prepare("SELECT meta FROM $codesTable WHERE code = %s LIMIT 1", $_preCheckRawCode),
				ARRAY_A
			);
			if ($row !== null) {
				$rowMeta = json_decode($row['meta'] ?? '', true);
				if (is_array($rowMeta) && !empty($rowMeta['cvv_attempts']['locked'])) {
					return [
						'requires_cvv'       => true,
						'attempts_remaining' => 0,
						'locked'             => true,
						'public_ticket_id'   => (string) ($rowMeta['wc_ticket']['_public_ticket_id'] ?? ''),
					];
				}
			}
		}

		// Resolve codeObj early so the CVV gate can read product meta BEFORE the
		// redeem-immediately path — otherwise ?redeem=1 would bypass the CVV check.
		$codeObj = $this->getCodeObj(true, $code);
		$codeObj = apply_filters( $this->MAIN->_add_filter_prefix.'filter_updateExpirationInfo', $codeObj );
		$metaObj = $codeObj['metaObj'];

		// CVV gate: short-circuit with minimal info if the per-product option requires
		// a CVV and the request did not provide a correct one. Anti-information-leak —
		// only the public ticket id is exposed; no name/seat/order details until verified.
		// IMPORTANT: this gate runs BEFORE the redeem-immediately block so that
		// ?redeem=1 cannot bypass CVV verification on a CVV-protected ticket.
		if ($this->MAIN->getCore()->isCVVRequiredForScanner($codeObj)) {
			$publicId = (string) ($metaObj['wc_ticket']['_public_ticket_id'] ?? '');
			if ($cvv === '') {
				$attempts = $metaObj['cvv_attempts'] ?? ['count' => 0, 'locked' => false];
				return [
					'requires_cvv'       => true,
					'attempts_remaining' => max(0, 5 - (int) ($attempts['count'] ?? 0)),
					'locked'             => (bool) ($attempts['locked'] ?? false),
					'public_ticket_id'   => $publicId,
				];
			}
			$result = $this->MAIN->getCore()->verifyCVV($codeObj, $cvv);
			if (!$result['ok']) {
				return [
					'requires_cvv'       => true,
					'attempts_remaining' => $result['attempts_remaining'],
					'locked'             => $result['locked'],
					'public_ticket_id'   => $publicId,
				];
			}
			// CVV verified — fall through to normal retrieve flow below
		}

		// check if redeem immediately is requested (runs AFTER CVV gate above)
		// Proof gate (discount ticket types): auto-redeem must not fire for a
		// proof-required ticket until the operator confirmed the eligibility
		// check at the door (proof_ok=1). The response then carries the ticket
		// infos + proof_required so the scanner shows the prompt instead.
		$proofRequired = !empty($metaObj['internal_order']['proof_required']);
		if (isset($_GET['redeem']) && $_GET['redeem'] == "1" && !($proofRequired && !$proofConfirmed)) {
			// redeem immediately
			$_redeem_ret = [];
			try {
				$_redeem_ret = $this->redeem_ticket($code, null, $cvv);
				$this->setCodeObj(null); // reset object so the refresh below re-reads from DB
			} catch(Exception $e) {
				$_redeem_ret = ["error"=>$e->getMessage()];
			}
			$ret["redeem_operation"] = $_redeem_ret;
			// Re-fetch codeObj after redeem so the retrieve response reflects the updated
			// redeemed/aktiv state from the database (setCodeObj(null) cleared the cache above).
			$codeObj = $this->getCodeObj(true, $code);
			$codeObj = apply_filters( $this->MAIN->_add_filter_prefix.'filter_updateExpirationInfo', $codeObj );
			$metaObj = $codeObj['metaObj'];
		}

		// A ticket without an order has neither order item nor product. Everything
		// derived from them stays empty below; the ticket's own state (valid,
		// redeemed, expired, CVV) is what the scanner needs and works regardless.
		$this->isListAllowedByAuthToken($codeObj['list_id'] ?? 0);

		$isOrderless = $this->MAIN->getCore()->isOrderlessTicketAllowed($codeObj);
		$order = null;
		$is_variation = false;
		$product_parent_id = 0;
		$saso_eventtickets_is_date_for_all_variants = true;

		if ($isOrderless) {
			// Empty stand-ins carrying the ticket list name: every product meta read
			// below resolves to nothing instead of fataling, and the scanner shows the
			// list as the ticket title. Tickets sold via Kasse / online shop carry
			// their ticket type as the frozen internal-order product name — that
			// name wins (falls back to the list/event name).
			$order_item = new WC_Order_Item_Product();
			$product = new WC_Product_Simple();
			$listObj = $this->MAIN->getCore()->getListById(intval($codeObj['list_id'] ?? 0));
			$ticketTypeName = !empty($metaObj['internal_order']['product_name'])
				? (string) $metaObj['internal_order']['product_name']
				: (!empty($listObj['name']) ? $listObj['name'] : '');
			$product->set_name($ticketTypeName);
			$product_parent = $product;
			$product_original = $product;
			$product_parent_original = $product;
		}

		if (!$isOrderless) {
			$order = $this->getOrderById($codeObj["order_id"]);
			$order_item = $this->getOrderItem($order, $metaObj);
			if ($order_item == null) return $this->_json_error(__("Order item not found", 'event-tickets-with-ticket-scanner'));
			$product = $order_item->get_product();
			if ($product == null) return $this->_json_error(esc_html__("product of the order and ticket not found!", 'event-tickets-with-ticket-scanner'));

			$is_variation = ($product && $product->get_type() == "variation") ? true : false;
			$product_parent = $product;
			$product_parent_id = $product->get_parent_id();

			if ($is_variation && $product_parent_id > 0) {
				$product_parent = $this->get_product( $product_parent_id );
			}

			$product_original = $product; // original product, due to wpml
			$product_parent_original = $product_parent; // original product parent, due to wpml
			$product_original_id = $product->get_id();

			// load a possible language based product
			$product_original_id = $this->getWPMLProductId($product_original_id);
			if ($product_original == null) {
				return $this->_json_error(esc_html__("original product of the order and ticket not found!", 'event-tickets-with-ticket-scanner'));
			}
			if ($product_original_id < 1) {
				$product_original_id = $product->get_id(); // repair the product id
			} else {
				$product_original = $this->get_product($product_original_id);
				if ($product_original_id > 0 && $product_original_id != $product->get_id()) {
					$product_original = $this->get_product($product_original_id);
				}
			}

			if ($is_variation && $product_parent_id > 0) {
				$saso_eventtickets_is_date_for_all_variants = get_post_meta( $product_parent_original->get_id(), 'saso_eventtickets_is_date_for_all_variants', true ) == "yes" ? true : false;
			}

			$this->isProductAllowedByAuthToken([$product->get_id()]);
		}

		if ($this->MAIN->getOptions()->isOptionCheckboxActive('wcTicketScanneCountRetrieveAsConfirmed')) {
			$codeObj = $this->MAIN->getFrontend()->countConfirmedStatus($codeObj, true);
			$metaObj = $codeObj['metaObj'];
		}

		if (!isset($metaObj["wc_ticket"]["_public_ticket_id"])) $metaObj["wc_ticket"]["_public_ticket_id"] = "";
		do_action( $this->MAIN->_do_action_prefix.'trackIPForTicketScannerCheck', array_merge($codeObj, ["_data_code"=>$metaObj["wc_ticket"]["_public_ticket_id"]]) );

		$date_time_format = $this->MAIN->getOptions()->getOptionDateTimeFormat();

		$is_expired = $this->MAIN->getCore()->checkCodeExpired($codeObj);

		$ret['is_expired'] = $is_expired;
		$ret['timezone_id'] = wp_timezone_string();
		$ret['option_displayDateFormat'] = $this->MAIN->getOptions()->getOptionDateFormat();
		$ret['option_displayTimeFormat'] = $this->MAIN->getOptions()->getOptionTimeFormat();
		$ret['option_displayDateTimeFormat'] = $date_time_format;

		$ret['is_paid'] = $this->isPaid($order);
		// Eine Karte, die nie durch den Shop lief, ist nicht "unbezahlt" - sie ist
		// ein anderer Fall. Der Scanner soll ihn benennen statt einen Mangel zu melden.
		$ret['is_without_order'] = $this->MAIN->getCore()->isOrderlessTicketAllowed($codeObj);
		// Proof-of-eligibility flag (discount ticket types sold via Kasse/online
		// shop): the scanner shows the door-check prompt before redeeming.
		$ret['proof_required'] = !empty($metaObj['internal_order']['proof_required']) ? 1 : 0;
		$ret['allow_redeem_only_paid'] = $this->MAIN->getOptions()->isOptionCheckboxActive('wcTicketAllowRedeemOnlyPaid');
		$ret['order_status'] = $order != null ? $order->get_status() : '';
		$ret = array_merge($ret, $this->rest_helper_tickets_redeemed($codeObj));
		$ret['ticket_heading'] = esc_html($this->MAIN->getAdmin()->getOptionValue("wcTicketHeading"));
		$ret['ticket_title'] = esc_html($product_parent->get_Title());
		$ret['ticket_sub_title'] = "";
		//if ($is_variation && $this->MAIN->getOptions()->isOptionCheckboxActive('wcTicketPDFDisplayVariantName') && count($product->get_attributes()) > 0) {
		if ($is_variation && count($product->get_attributes()) > 0) {
			foreach($product->get_attributes() as $k => $v){
				$ret['ticket_sub_title'] .= $v." ";
			}
			$ret['ticket_sub_title'] = trim($ret['ticket_sub_title']);
		}
		$ret['ticket_location'] = $this->getEventLocationForCodeObj($codeObj, $product_parent_original->get_id());
		$ret['ticket_info'] = wp_kses_post(nl2br(trim(get_post_meta( $product_parent_original->get_id(), 'saso_eventtickets_ticket_is_ticket_info', true ))));
		$ret['ticket_location_label'] = wp_kses_post($this->MAIN->getAdmin()->getOptionValue("wcTicketTransLocation"));

		$tmp_product = $product_parent_original;
		if (!$saso_eventtickets_is_date_for_all_variants) $tmp_product = $product_original; // unter Umständen die Variante

		$ret = array_merge($ret, $this->calcDateStringAllowedRedeemFrom($tmp_product->get_id(), $codeObj));

		// No product behind an order-less ticket, so there is no event date to print
		$ret['ticket_date_as_string'] = $tmp_product->get_id() > 0
			? $this->displayTicketDateAsString($tmp_product->get_id(), $this->MAIN->getOptions()->getOptionDateFormat(), $this->MAIN->getOptions()->getOptionTimeFormat(), $codeObj)
			: '';
		$ret['short_desc'] = "";
		if ($this->MAIN->getOptions()->isOptionCheckboxActive('wcTicketDisplayShortDesc')) {
			$ret['short_desc'] = wp_kses_post(trim($product_parent->get_short_description()));
		}
		$ret['cst_label'] = "";
		$ret['cst_billing_address'] = "";
		if (!$this->MAIN->getOptions()->isOptionCheckboxActive('wcTicketDontDisplayCustomer')) {
			$ret['cst_label'] = wp_kses_post($this->MAIN->getAdmin()->getOptionValue("wcTicketTransCustomer"));
			$ret['cst_billing_address'] = $order != null ? wp_kses_post(trim($order->get_formatted_billing_address())) : '';
		}
		// Large-display elements (scanner big blocks). The guest name comes
		// from the order — WooCommerce billing name, or the customer name of
		// the plugin's own checkout (internal order) once it stores one.
		$ret['cst_name'] = "";
		if ($order != null) {
			$ret['cst_name'] = esc_html(trim($order->get_billing_first_name()." ".$order->get_billing_last_name()));
		} else if (!empty($metaObj['internal_order']['customer_name'])) {
			$ret['cst_name'] = esc_html(trim((string) $metaObj['internal_order']['customer_name']));
		}
		// Per-element switches, transported with every scan response.
		$ret['big'] = [
			'name' => $this->MAIN->getOptions()->isOptionCheckboxActive('wcTicketScannerBigCustomerName') ? 1 : 0,
			'values' => $this->MAIN->getOptions()->isOptionCheckboxActive('wcTicketScannerBigTicketValues') ? 1 : 0,
			'type' => $this->MAIN->getOptions()->isOptionCheckboxActive('wcTicketScannerBigTicketType') ? 1 : 0,
		];
		$ret['payment_label'] = "";
		$ret['payment_paid_at_label'] = "";
		$ret['payment_paid_at'] = "";
		$ret['payment_completed_at_label'] = "";
		$ret['payment_completed_at'] = "";
		$ret['payment_method'] = "";
		$ret['payment_trx_id'] = "";
		$ret['payment_method_label'] = "";
		$ret['coupon_label'] = "";
		$ret['coupon'] = "";
		if (!$this->MAIN->getOptions()->isOptionCheckboxActive('wcTicketDontDisplayPayment')) {
			$ret['payment_label'] = wp_kses_post(trim($this->MAIN->getAdmin()->getOptionValue("wcTicketTransPaymentDetail")));
			$ret['payment_paid_at_label'] = wp_kses_post($this->MAIN->getAdmin()->getOptionValue("wcTicketTransPaymentDetailPaidAt"));
			$ret['payment_completed_at_label'] = wp_kses_post($this->MAIN->getAdmin()->getOptionValue("wcTicketTransPaymentDetailCompletedAt"));
			$ret['payment_paid_at'] = ($order != null && $order->get_date_paid() != null) ? wp_date($date_time_format, strtotime($order->get_date_paid())) : "-";
			$ret['payment_completed_at'] = ($order != null && $order->get_date_completed() != null) ? wp_date($date_time_format, strtotime($order->get_date_completed())) : "-";
			$payment_method = $order != null ? $order->get_payment_method_title() : '';
			if (!empty($payment_method)) {
				$ret['payment_method_label'] = wp_kses_post($this->MAIN->getAdmin()->getOptionValue("wcTicketTransPaymentDetailPaidVia"));
				$ret['payment_method'] = esc_html($payment_method);
				$ret['payment_trx_id'] = $order != null ? esc_html($order->get_transaction_id()) : '';
			} else {
				$ret['payment_method_label'] = wp_kses_post($this->MAIN->getAdmin()->getOptionValue("wcTicketTransPaymentDetailFreeTicket"));
			}
			$coupons = $order != null ? $order->get_coupon_codes() : [];
			if (count($coupons) > 0) {
				$ret['coupon_label'] = wp_kses_post($this->MAIN->getAdmin()->getOptionValue("wcTicketTransPaymentDetailCouponUsed"));
				$ret['coupon'] = esc_html(implode(", ", $coupons));
			}
		}
		$ret['product'] = [];
		$ret['product']['id'] = $product->get_id();
		$ret['product']['parent_id'] = $product_parent->get_id();
		$ret['product']['id_original'] = $product_original->get_id();
		$ret['product']['parent_id_original'] = $product_parent_original->get_id();
		$ret['product']['name'] = esc_html($product_parent->get_Title());
		// Order-less tickets (plugin's own checkout) have no product title —
		// fall back to the frozen ticket-type name of the internal order.
		if (trim((string) $ret['product']['name']) === '' && !empty($metaObj['internal_order']['product_name'])) {
			$ret['product']['name'] = esc_html((string) $metaObj['internal_order']['product_name']);
		}
		$ret['product']['name_variant'] = "";
		//if ($is_variation && $this->MAIN->getOptions()->isOptionCheckboxActive('wcTicketPDFDisplayVariantName') && count($product->get_attributes()) > 0) {
		if ($is_variation && count($product->get_attributes()) > 0) {
			foreach($product->get_attributes() as $k => $v){
				$ret['product']['name_variant'] .= $v." ";
			}
		}
		$ret['product']['sku'] = esc_html($product->get_sku());
		$ret['product']['type'] = esc_html($product->get_type());

		$order_quantity = $order_item->get_quantity();
		$ticket_pos = "";
		if ($order_quantity > 1) {
			// ermittel ticket pos
			$codes = explode(",", $order_item->get_meta('_saso_eventtickets_product_code', true));
			$ticket_pos = $this->ermittelCodePosition($codeObj['code_display'], $codes);
		}
		$_vid = $is_variation ? $product_original->get_id() : 0;
		$label = esc_attr($this->getLabelNamePerTicket($product_parent_original->get_id(), $_vid));
		$ret['name_per_ticket_label'] = str_replace("{count}", $ticket_pos, $label);

		$ticket_pos = "";
		if ($order_quantity > 1) {
			// ermittel ticket pos
			$codes = explode(",", $order_item->get_meta('_saso_eventtickets_product_code', true));
			$ticket_pos = $this->ermittelCodePosition($codeObj['code_display'], $codes);
		}
		$label = esc_attr($this->getLabelValuePerTicket($product_parent_original->get_id(), $_vid));
		$ret['value_per_ticket_label'] = str_replace("{count}", $ticket_pos, $label);

		$ticket_pos = "";
		if ($order_quantity > 1) {
			// ermittel ticket pos
			$codes = explode(",", $order_item->get_meta('_saso_eventtickets_product_code', true));
			$ticket_pos = $this->ermittelCodePosition($codeObj['code_display'], $codes);
		}
		$label = esc_attr($this->getLabelDaychooserPerTicket($product_parent_original->get_id()));
		$ret['day_per_ticket_label'] = str_replace("{count}", $ticket_pos, $label);

		// Seat information
		$ret['seat_label'] = !empty($metaObj['wc_ticket']['seat_label']) ? esc_html($metaObj['wc_ticket']['seat_label']) : '';
		$ret['seat_category'] = !empty($metaObj['wc_ticket']['seat_category']) ? esc_html($metaObj['wc_ticket']['seat_category']) : '';
		$ret['seat_id'] = !empty($metaObj['wc_ticket']['seat_id']) ? intval($metaObj['wc_ticket']['seat_id']) : 0;
		$ret['seat_desc'] = '';
		$ret['seating_plan_id'] = 0;
		$ret['seating_plan_name'] = '';
		$ret['seat_label_text'] = '';
		if ($ret['seat_id'] > 0) {
			$ret['seat_label_text'] = esc_html($this->MAIN->getOptions()->getOptionValue('wcTicketTransSeat'));
			if (empty($ret['seat_label_text'])) {
				$ret['seat_label_text'] = __('Seat', 'event-tickets-with-ticket-scanner');
			}
			// Load seat description if option active
			if ($this->MAIN->getOptions()->isOptionCheckboxActive('seatingShowDescInScanner')) {
				$seat = $this->MAIN->getSeating()->getSeatManager()->getById($ret['seat_id']);
				if ($seat && !empty($seat['meta'])) {
					$seatMeta = is_array($seat['meta']) ? $seat['meta'] : json_decode($seat['meta'], true);
					$ret['seat_desc'] = esc_html($seatMeta['seat_desc'] ?? '');
				}
			}
			// Only load plan info if not hidden
			if (!$this->MAIN->getOptions()->isOptionCheckboxActive('seatingHidePlanNameInScanner')) {
				$planId = $this->MAIN->getSeating()->getSeatManager()->getSeatingPlanIdForSeatId($ret['seat_id']);
				if ($planId) {
					$ret['seating_plan_id'] = intval($planId);
					$plan = $this->MAIN->getSeating()->getPlanManager()->getById($planId);
					if ($plan) {
						$ret['seating_plan_name'] = esc_html($plan['name']);
					}
				}
			}
			// Load seating plan data for buttons
			$showVenueOption = $this->MAIN->getOptions()->isOptionCheckboxActive('ticketScannerShowVenueImage');
			$showSeatingPlanOption = $this->MAIN->getOptions()->isOptionCheckboxActive('ticketScannerShowSeatingPlan');
			if ($showVenueOption || $showSeatingPlanOption) {
				$planId = $ret['seating_plan_id'] > 0 ? $ret['seating_plan_id'] : $this->MAIN->getSeating()->getSeatManager()->getSeatingPlanIdForSeatId($ret['seat_id']);
				if ($planId) {
					$plan = $this->MAIN->getSeating()->getPlanManager()->getById($planId);
					if ($plan) {
						$planMeta = is_array($plan['meta']) ? $plan['meta'] : json_decode($plan['meta'], true);
						$ret['seating_plan_layout_type'] = esc_html($plan['layout_type'] ?? 'simple');
						$ret['seating_plan_description'] = esc_html($planMeta['description'] ?? '');

						// Venue image - available for ALL plan types
						$imageId = intval($planMeta['image_id'] ?? 0);
						$ret['seating_plan_image_url'] = '';
						if ($imageId > 0) {
							$ret['seating_plan_image_url'] = wp_get_attachment_url($imageId);
						}
						// Show venue image button if image exists AND option is active
						$ret['seating_plan_show_venue_button'] = $showVenueOption && !empty($ret['seating_plan_image_url']);

						// For visual plans: show button, data loaded on demand via REST endpoint
						$ret['seating_plan_show_visual_button'] = ($plan['layout_type'] === 'visual' && $showSeatingPlanOption);
					}
				}
			}
		}

		$ret['ticket_amount_label'] = "";
		if ($this->MAIN->getOptions()->isOptionCheckboxActive('wcTicketDisplayPurchasedTicketQuantity')) {
			$text_ticket_amount = wp_kses_post($this->MAIN->getOptions()->getOptionValue('wcTicketPrefixTextTicketQuantity'));
			//$order_quantity = $order_item->get_quantity();
			$ticket_pos = 1;
			if ($order_quantity > 1) {
				// ermittel ticket pos
				$codes = explode(",", $order_item->get_meta('_saso_eventtickets_product_code', true));
				$ticket_pos = $this->ermittelCodePosition($codeObj['code_display'], $codes);
			}
			$text_ticket_amount = str_replace("{TICKET_POSITION}", $ticket_pos, $text_ticket_amount);
			$text_ticket_amount = str_replace("{TICKET_TOTAL_AMOUNT}", $order_quantity, $text_ticket_amount);
			$ret['ticket_amount_label'] = $text_ticket_amount;
		}
		$ret['ticket_label'] = wp_kses_post($this->MAIN->getAdmin()->getOptionValue("wcTicketTransTicket"));
		$paid_price = $order_item->get_subtotal() / $order_item->get_quantity();
		$ret['paid_price_label'] = wp_kses_post($this->MAIN->getAdmin()->getOptionValue("wcTicketTransPrice"));
		$ret['paid_price'] = floatval($paid_price);
		$ret['paid_price_as_string'] = function_exists("wc_price") ? wc_price($paid_price, ['decimals'=>2]) : $paid_price;
		$product_price = $product_original->get_price();
		$ret['product_price_label'] = wp_kses_post($this->MAIN->getAdmin()->getOptionValue("wcTicketTransProductPrice"));
		$ret['product_price'] = floatval($product_price);
		$ret['product_price_as_string'] = function_exists("wc_price") ? wc_price($product_price, ['decimals'=>2]) : $product_price;

		$ret['msg_redeemed'] = wp_kses_post($this->MAIN->getAdmin()->getOptionValue("wcTicketTransTicketRedeemed"));
		$ret['redeemed_date_label'] = wp_kses_post($this->MAIN->getAdmin()->getOptionValue("wcTicketTransRedeemDate"));
		$ret['msg_ticket_valid'] = wp_kses_post($this->MAIN->getAdmin()->getOptionValue("wcTicketTransTicketValid"));
		$ret['msg_ticket_expired'] = wp_kses_post($this->MAIN->getAdmin()->getOptionValue("wcTicketTransTicketExpired"));

		$ret['msg_ticket_not_valid_yet'] = wp_kses_post($this->MAIN->getAdmin()->getOptionValue("wcTicketTransTicketNotValidToEarly"));
		$ret['msg_ticket_not_valid_anymore'] = wp_kses_post($this->MAIN->getAdmin()->getOptionValue("wcTicketTransTicketNotValidToLate"));
		$ret['msg_ticket_event_ended'] = wp_kses_post($this->MAIN->getAdmin()->getOptionValue("wcTicketTransTicketNotValidToLateEndEvent"));
		$ret['msg_ticket_not_valid_excluded_date'] = esc_html__("Ticket not valid on this date (excluded day).", 'event-tickets-with-ticket-scanner');

		$ret['max_redeem_amount'] = intval(get_post_meta( $product_parent_original->get_id(), 'saso_eventtickets_ticket_max_redeem_amount', true ));
		if ($ret['max_redeem_amount'] < 0) $ret['max_redeem_amount'] = 1;

		$ret['max_redeem_per_day'] = intval(get_post_meta($product_parent_original->get_id(), 'saso_eventtickets_ticket_max_redeem_per_day', true));
		$ret['redeems_today'] = $this->countRedeemsToday($metaObj['wc_ticket']['stats_redeemed']);

		$ret['_options'] = [
			"displayConfirmedCounter"=>$this->MAIN->getOptions()->isOptionCheckboxActive('wcTicketScannerDisplayConfirmedCount'),
			"wcTicketDontAllowRedeemTicketBeforeStart"=>$this->MAIN->getOptions()->isOptionCheckboxActive('wcTicketDontAllowRedeemTicketBeforeStart'),
			"wcTicketAllowRedeemTicketAfterEnd"=>$this->MAIN->getOptions()->isOptionCheckboxActive('wcTicketAllowRedeemTicketAfterEnd'),
			"wsticketDenyRedeemAfterstart"=>$this->MAIN->getOptions()->isOptionCheckboxActive('wsticketDenyRedeemAfterstart'),
			"isRedeemOperationTooEarly"=>$this->isRedeemOperationTooEarly($codeObj, $metaObj, $order),
			"isRedeemOperationTooLateEventEnded"=>$this->isRedeemOperationTooLateEventEnded($codeObj, $metaObj, $order),
			"isRedeemOperationTooLate"=>$this->isRedeemOperationTooLate($codeObj, $metaObj, $order),
			"isRedeemOperationOnExcludedDate"=>$this->isRedeemOperationOnExcludedDate($codeObj, $metaObj, $order)
		];

		$ret['_server'] = $this->getTimes();

		$codeObj["_ret"] = $ret;
		$codeObj["metaObj"] = $metaObj;

		$codeObj = apply_filters( $this->MAIN->_add_filter_prefix.'ticket_retrieve_ticket', $codeObj, $code );

		return $codeObj;
	}
	function getTimes() {
		$timezone_utc = new DateTimeZone("UTC");
		$dt = new DateTime('now', $timezone_utc);
		return [
			"time"=>wp_date("Y-m-d H:i:s"),
			"timestamp"=>time(),
			"UTC_time"=>$dt->format("Y-m-d H:i:s"),
			"timezone"=>wp_timezone()
		];
	}
	function rest_redeem_ticket(WP_REST_Request $web_request) {
		// Accept code from WP_REST_Request object (REST API / PHPUnit) OR from
		// $_GET/$_POST superglobals (legacy AJAX path). Mirror rest_retrieve_ticket.
		$code = '';
		if (is_object($web_request) && method_exists($web_request, 'get_param')) {
			$paramCode = $web_request->get_param('code');
			if ($paramCode !== null && $paramCode !== '') {
				$code = trim((string) $paramCode);
				$_GET['code'] = $code;
			}
		}
		if ($code === '' && SASO_EVENTTICKETS::issetRPara('code')) {
			$code = trim((string) SASO_EVENTTICKETS::getRequestPara('code'));
		}
		if ($code === '') {
			$this->_json_error(esc_html__("code missing", 'event-tickets-with-ticket-scanner'));
		}

		// Read CVV from REST request object (preferred) or superglobal fallback.
		// For order-ticket scans the cvv param may be a per-row map (array) — keep it
		// out of the scalar $cvv used by the single-ticket path.
		$cvv = '';
		if (is_object($web_request) && method_exists($web_request, 'get_param')) {
			$paramCvv = $web_request->get_param('cvv');
			if ($paramCvv !== null && !is_array($paramCvv)) {
				$cvv = trim((string) $paramCvv);
			}
		}
		if ($cvv === '' && SASO_EVENTTICKETS::issetRPara('cvv')) {
			$rawCvv = SASO_EVENTTICKETS::getRequestPara('cvv');
			if (!is_array($rawCvv)) {
				$cvv = trim((string) $rawCvv);
			}
		}

		$ret = null;
		try {
			if ($this->is_ticket_code_orderticket($code)) {
				// Per-row CVV map (Task 15)
				$cvvMap = $this->readCVVMapFromRequest($web_request);
				$ret = $this->redeem_order_ticket($code, $cvvMap);
			}
			if ($ret == null) {
				$ret = $this->redeem_ticket($code, null, $cvv);
			}
		} catch (Exception $e) {
			// Inside rest_offline_sync the per-event try/catch consumes the
			// exception and reports a per-event state — rethrow as-is there.
			// On the online scanner path keep the exact legacy answer shape
			// (JSON error payload, same as before the exception conversion).
			if ($this->in_offline_sync_context) throw $e;
			return $this->_json_error($e->getMessage());
		}
		$ret = apply_filters( $this->MAIN->_add_filter_prefix.'ticket_rest_redeem_ticket', $ret, $web_request );
		return $ret;
	}

	/**
	 * REST endpoint to load seating plan data (lazy loading for ticket scanner)
	 *
	 * @param WP_REST_Request $web_request Request with plan_id and optional seat_id
	 * @return array Seating plan data for rendering
	 */
	function rest_seating_plan(WP_REST_Request $web_request): array {
		$planId = intval(SASO_EVENTTICKETS::getRequestPara('plan_id'));
		$seatIdToHighlight = intval(SASO_EVENTTICKETS::getRequestPara('seat_id'));

		if ($planId <= 0) {
			throw new Exception(esc_html__("Plan ID missing", 'event-tickets-with-ticket-scanner'));
		}

		$plan = $this->MAIN->getSeating()->getPlanManager()->getById($planId);
		if (!$plan) {
			throw new Exception(esc_html__("Seating plan not found", 'event-tickets-with-ticket-scanner'));
		}

		$planMeta = is_array($plan['meta']) ? $plan['meta'] : json_decode($plan['meta'], true);

		// Get published meta (same as frontend does)
		$designerMeta = !empty($plan['meta_published'])
			? (is_array($plan['meta_published']) ? $plan['meta_published'] : json_decode($plan['meta_published'], true))
			: [];

		// Merge plan meta with designer meta
		$fullMeta = array_replace_recursive(
			$this->MAIN->getSeating()->getPlanManager()->getMetaObject(),
			is_array($planMeta) ? $planMeta : [],
			is_array($designerMeta) ? $designerMeta : []
		);

		// Venue image
		$imageId = intval($planMeta['image_id'] ?? 0);
		$planImageUrl = $imageId > 0 ? wp_get_attachment_url($imageId) : '';

		$ret = [
			'planId' => intval($plan['id']),
			'planName' => $plan['name'] ?? '',
			'layoutType' => $plan['layout_type'],
			'planImage' => $planImageUrl,
			'currentSeatId' => $seatIdToHighlight,
			'meta' => [
				'canvas_width' => intval($fullMeta['canvas_width'] ?? 800),
				'canvas_height' => intval($fullMeta['canvas_height'] ?? 600),
				'background_color' => $fullMeta['background_color'] ?? '#ffffff',
				'background_image' => $fullMeta['background_image'] ?? '',
				'decorations' => $fullMeta['decorations'] ?? [],
				'lines' => $fullMeta['lines'] ?? [],
				'labels' => $fullMeta['labels'] ?? [],
			],
			'seats' => []
		];

		// Get all seats with their full meta
		$allSeats = $this->MAIN->getSeating()->getSeatManager()->getByPlanId($planId, true);
		foreach ($allSeats as $s) {
			$sMeta = is_array($s['meta']) ? $s['meta'] : json_decode($s['meta'], true);
			$ret['seats'][] = [
				'id' => intval($s['id']),
				'seat_identifier' => $s['seat_identifier'],
				'meta' => $sMeta,
				'is_current' => intval($s['id']) === $seatIdToHighlight
			];
		}

		return $ret;
	}

	private function redeem_order_ticket($code, array $cvvMap = []) {
		$parts = $this->getParts($code);
		if (!isset($parts["order_id"]) || !isset($parts["code"])) throw new Exception("#296 - wrong order ticket id");
		if (empty($parts["order_id"]) || empty($parts["code"])) throw new Exception("#295 - wrong order ticket id");

		$order_id = intval($parts["order_id"]);
		$order = wc_get_order($order_id);
		if ($order == null) return "Wrong ticket code id for redeem order ticket";
		$idcode = $order->get_meta('_saso_eventtickets_order_idcode');
		if (empty($idcode) || $idcode != $parts["code"]) return "Wrong ticket code for redeem order ticket";

		$products = $this->MAIN->getWC()->getTicketsFromOrder($order);
		$ret = ["is_order_ticket"=>true, "errors"=>[], "not_redeemed"=>[], "redeemed"=>[], "cvv_required"=>[], "products"=>[]];
		foreach($products as $obj) { // one ticket can have multiple
			$codes = [];
			if (!empty($obj['codes'])) {
				$codes = explode(",", $obj['codes']);
				$ret["products"][] = $obj;
			}
			foreach($codes as $code) {
				$public_ticket_id = "";
				try {
					$this->parts = null; // clear cache
					$codeObj = $this->MAIN->getCore()->retrieveCodeByCode($code);
					$metaObj = $this->MAIN->getCore()->encodeMetaValuesAndFillObject($codeObj['meta'], $codeObj);
					$codeObj["metaObj"] = $metaObj;
					$public_ticket_id = $metaObj["wc_ticket"]["_public_ticket_id"];
					$gate = $this->cvvGateOrderRow($codeObj, (string) $code, $cvvMap, $metaObj, $public_ticket_id);
					if ($gate !== null) {
						$ret["cvv_required"][] = $gate;
						continue;
					}

					$r = $this->redeem_ticket("", $codeObj);
					$r["code"] = $code;
					if ($this->redeem_successfully) {
						$ret["redeemed"][] = $r;
					} else {
						// F2 (t_3382c1e7): list-append, never overwrite — the
						// scanner JS iterates not_redeemed with .length/.forEach
						// (ticket_scanner.js) and a second failed ticket must not
						// clobber the first. Reachable soft-fail: redeemTicket()
						// skips its redeem block when redeemed_date is set and
						// max_redeem_amount <= 0.
						$ret["not_redeemed"][] = $r;
					}
				} catch(Exception $e) {
					$ret["errors"][] = ["error"=>$e->getMessage(), "code"=>$code, "ticket_id"=>$public_ticket_id];
				}
			}
		}

		// ── Reconcile against the codes table ─────────────────────────────
		// The order item meta code list can drift from the real ticket rows
		// (partial refunds rewrite the meta; ticket generation before 3.2.8
		// could lose part of it under parallel triggers). "Redeem Complete
		// Order" must cover EVERY active ticket of the order, so missing
		// rows are redeemed here too and reported via order_redeem_reconciled.
		$processed = [];
		foreach ($ret["redeemed"] as $r) { $processed[] = (string) $r["code"]; }
		foreach ($ret["errors"] as $r) { $processed[] = (string) $r["code"]; }
		foreach ($ret["cvv_required"] as $r) { if (!empty($r["code"])) $processed[] = (string) $r["code"]; }
		// F2 (t_3382c1e7): a soft-failed ticket was processed — count it, or
		// the reconcile pass re-runs it and appends the SAME row to
		// not_redeemed twice (duplicate list entry, wrong
		// order_redeem_reconciled). Errors-row style, no !empty guard:
		// $r["code"] is force-set above the redeemed/not_redeemed branch,
		// unlike the constructed cvv stub rows.
		foreach ($ret["not_redeemed"] as $r) { $processed[] = (string) $r["code"]; }
		$missing = [];
		try {
			$rows = $this->MAIN->getDB()->_db_datenholen(
				"select code, code_display from " . $this->MAIN->getDB()->getTabelle("codes") .
				" where order_id = " . $order_id . " and aktiv = 1"
			);
			foreach ((array) $rows as $row) {
				$display = (string) ($row["code_display"] ?? $row["code"]);
				if (!in_array($display, $processed, true) && !in_array((string) $row["code"], $processed, true)) {
					$missing[] = $display;
				}
			}
		} catch (Exception $e) { /* best-effort: without the lookup the loop above stands */ }
		$ret["order_redeem_reconciled"] = count($missing);
		foreach ($missing as $code) {
			$public_ticket_id = "";
			try {
				$this->parts = null;
				$codeObj = $this->MAIN->getCore()->retrieveCodeByCode($code);
				$metaObj = $this->MAIN->getCore()->encodeMetaValuesAndFillObject($codeObj['meta'], $codeObj);
				$codeObj["metaObj"] = $metaObj;
				$public_ticket_id = $metaObj["wc_ticket"]["_public_ticket_id"] ?? "";
				$gate = $this->cvvGateOrderRow($codeObj, (string) $code, $cvvMap, $metaObj, $public_ticket_id);
				if ($gate !== null) {
					$ret["cvv_required"][] = $gate;
					continue;
				}
				$r = $this->redeem_ticket("", $codeObj);
				$r["code"] = $code;
				if ($this->redeem_successfully) {
					$ret["redeemed"][] = $r;
				} else {
					// F2 (t_3382c1e7): list-append here too — see the main
					// loop above for the JS array contract.
					$ret["not_redeemed"][] = $r;
				}
			} catch (Exception $e) {
				$ret["errors"][] = ["error"=>$e->getMessage(), "code"=>$code, "ticket_id"=>$public_ticket_id];
			}
		}
		$ret = apply_filters( $this->MAIN->_add_filter_prefix.'ticket_redeem_order_ticket', $ret, $code );
		do_action( $this->MAIN->_do_action_prefix.'ticket_redeem_order_ticket', $code, $ret );
		return $ret;
	}

	/**
	 * Per-row CVV gate for order-ticket redemption loops (batch "Redeem
	 * Complete Order" and the reconcile pass). Returns a requires_cvv stub
	 * row when this ticket must NOT be redeemed yet, null when it may pass.
	 */
	private function cvvGateOrderRow(array $codeObj, string $code, array $cvvMap, array $metaObj, string $public_ticket_id) {
		if (!$this->MAIN->getCore()->isCVVRequiredForScanner($codeObj)) return null;
		$rawCodeForGate = (string) ($codeObj['code'] ?? '');
		$stubTicketObj = [
			'code'              => $rawCodeForGate,
			'code_display'      => (string) $code,
			'code_public'       => (string) $public_ticket_id,
			'product_id'        => (int) ($metaObj['woocommerce']['product_id'] ?? 0),
			'product_parent_id' => (int) ($metaObj['woocommerce']['product_parent_id'] ?? 0),
		];
		$lockedMeta = $rawCodeForGate !== '' ? $this->loadLockedMetaForCode($rawCodeForGate) : null;
		if ($lockedMeta !== null) {
			return $this->stripDetailsForCVVLocked($stubTicketObj, ['attempts_remaining' => 0, 'locked' => true], $metaObj);
		}
		$cvvInput = '';
		if ($rawCodeForGate !== '' && isset($cvvMap[$rawCodeForGate])) {
			$cvvInput = (string) $cvvMap[$rawCodeForGate];
		} elseif (isset($cvvMap[(string) $code])) {
			$cvvInput = (string) $cvvMap[(string) $code];
		}
		if ($cvvInput === '') {
			return $this->stripDetailsForCVVLocked($stubTicketObj, null, $metaObj);
		}
		$result = $this->MAIN->getCore()->verifyCVV($codeObj, $cvvInput);
		if (!$result['ok']) {
			return $this->stripDetailsForCVVLocked($stubTicketObj, $result, $metaObj);
		}
		return null;
	}
	private function redeem_ticket($code, $codeObj=null, string $cvv = '') {
		// CVV-locked pre-check: if this ticket was locked by 5 wrong CVV attempts,
		// return the structured locked response directly. We skip the normal
		// getCodeObj() call because it throws on aktiv=0, which a CVV-lock sets.
		if ($codeObj === null && !empty($code)) {
			try {
				$_preCheckRawCode = $this->getParts($code)['code'] ?? '';
			} catch (Exception $_e) {
				$_preCheckRawCode = '';
			}
			if (!empty($_preCheckRawCode)) {
				global $wpdb;
				$codesTable = $this->MAIN->getDB()->getTabelle('codes');
				$_preRow = $wpdb->get_row(
					$wpdb->prepare("SELECT meta FROM $codesTable WHERE code = %s LIMIT 1", $_preCheckRawCode),
					ARRAY_A
				);
				if ($_preRow !== null) {
					$_preMeta = json_decode($_preRow['meta'] ?? '', true);
					if (is_array($_preMeta) && !empty($_preMeta['cvv_attempts']['locked'])) {
						return [
							'requires_cvv'       => true,
							'attempts_remaining' => 0,
							'locked'             => true,
							'public_ticket_id'   => (string) ($_preMeta['wc_ticket']['_public_ticket_id'] ?? ''),
						];
					}
				}
			}
		}

		if ($codeObj === null) {
			$codeObj = $this->getCodeObj(true, $code);
		}
		$metaObj = $codeObj['metaObj'];

		// CVV gate: short-circuit with minimal info if the per-product option requires
		// a CVV and the request did not provide a correct one. Anti-information-leak —
		// only the public ticket id is exposed; no name/seat/order details until verified.
		// IMPORTANT: this gate runs BEFORE redeemTicket() so that the ticket cannot be
		// redeemed without a valid CVV on CVV-protected products.
		// Skip CVV gate for the order-ticket path (which passes $code='' + pre-resolved $codeObj).
		// Per-row CVV handling in order-ticket scans is Task 15.
		if (!empty($code) && $this->MAIN->getCore()->isCVVRequiredForScanner($codeObj)) {
			$publicId = (string) ($metaObj['wc_ticket']['_public_ticket_id'] ?? '');
			if ($cvv === '') {
				$attempts = $metaObj['cvv_attempts'] ?? ['count' => 0, 'locked' => false];
				return [
					'requires_cvv'       => true,
					'attempts_remaining' => max(0, 5 - (int) ($attempts['count'] ?? 0)),
					'locked'             => (bool) ($attempts['locked'] ?? false),
					'public_ticket_id'   => $publicId,
				];
			}
			$result = $this->MAIN->getCore()->verifyCVV($codeObj, $cvv);
			if (!$result['ok']) {
				return [
					'requires_cvv'       => true,
					'attempts_remaining' => $result['attempts_remaining'],
					'locked'             => $result['locked'],
					'public_ticket_id'   => $publicId,
				];
			}
			// CVV verified — fall through to actual redeem
		}

		// Token may be bound to ticket lists — the only binding that can apply to
		// tickets without an order
		$this->isListAllowedByAuthToken($codeObj['list_id'] ?? 0);

		// A ticket without an order has no order item and no product to check
		// against — the switch says that is wanted, everything else below stays
		if (!$this->MAIN->getCore()->isOrderlessTicketAllowed($codeObj)) {
			$order = $this->getOrderById($codeObj["order_id"]);
			$order_item = $this->getOrderItem($order, $metaObj);
			if ($order_item == null) return $this->_json_error("#302 ".__("Order item not found", 'event-tickets-with-ticket-scanner'));
			$product = $order_item->get_product();
			if ($product == null) return $this->_json_error("#303 ".esc_html__("product of the order and ticket not found!", 'event-tickets-with-ticket-scanner'));

			$this->isProductAllowedByAuthToken([$product->get_id()]);
		} else if ($this->MAIN->getCore()->isDirectSaleTicket($codeObj)) {
			// Direct sale: the internal order carries the payment confirmation —
			// the Kasse sets it with 'completed'. Without it the ticket does not
			// redeem (spec: direct-sales-internal-orders).
			if (!$this->MAIN->getCore()->isInternalOrderRedeemable($codeObj)) {
				$_io = $this->MAIN->getCore()->getInternalOrderById($this->MAIN->getCore()->getInternalOrderIdOfCode($codeObj));
				$_io_status = is_array($_io) ? (string) $_io['status'] : 'unknown';
				// Exception, not wp_send_json_error: this method also runs inside
				// rest_offline_sync, where wp_send_json_error's wp_die would kill
				// the whole process (observed as a silent phpunit exit mid-suite).
				// rest_redeem_ticket converts this back into the same JSON error
				// for the online scanner path.
				throw new Exception("#8030 ".esc_html(sprintf(
					/* translators: %s: internal order status */
					__('The ticket was sold directly but its sale has not been confirmed as paid yet (sale status: %s).', 'event-tickets-with-ticket-scanner'),
					$_io_status
					)));
			}
		}

		$this->redeemTicket($codeObj);
		$ticket_id = $this->MAIN->getCore()->getTicketId($codeObj, $metaObj);

		$ret = ['redeem_successfully'=>$this->redeem_successfully, 'ticket_id'=>$ticket_id];
		$ret["_ret"] = $this->rest_helper_tickets_redeemed($codeObj);

		$ret = apply_filters( $this->MAIN->_add_filter_prefix.'ticket_redeem_ticket', $ret, $code, $codeObj );

		return $ret;
	}

	public function getCalcDateStringAllowedRedeemFromCorrectProduct($product_id, $codeObj = null) {
		$product = $this->get_product( $product_id );
		if ($product == null) {
			return $this->_json_error(esc_html__("#232 original product of the order and ticket not found!", 'event-tickets-with-ticket-scanner'));
		}
		$is_variation = false;
		try {
			$is_variation = ($product && $product->get_type() == "variation");
		} catch (Exception $e) {
			$this->MAIN->getAdmin()->logErrorToDB($e);
		}
		// #015303: the ticket code's woocommerce meta stores the PARENT product id
		// (item->get_product_id()). When the event dates live on the purchased
		// variation (parent fields empty, "date valid for all variants" off),
		// reading the parent silently falls back to TODAY (#8011 fallback chain).
		// Resolve the variation from the order item so variation dates are used.
		if (!$is_variation && $codeObj != null && isset($codeObj['metaObj']['woocommerce'])) {
			$wcMeta = $codeObj['metaObj']['woocommerce'];
			$order_id = intval($wcMeta['order_id'] ?? 0);
			$item_id = intval($wcMeta['item_id'] ?? 0);
			if ($order_id > 0 && $item_id > 0) {
				try {
					$order = wc_get_order($order_id);
					if ($order != null) {
						$item = $order->get_item($item_id);
						if ($item != null && $item->get_variation_id() > 0) {
							$variation = $this->get_product($item->get_variation_id());
							if ($variation != null) {
								$product = $variation;
								$is_variation = true;
							}
						}
					}
				} catch (Exception $e) {
					$this->MAIN->getAdmin()->logErrorToDB($e);
				}
			}
		}
		$tmp_prod = $product;
		if ($is_variation) {
			$product_parent_id = $product->get_parent_id();
			$product_parent_id_orig = $this->getWPMLProductId($product_parent_id);
			if ($product_parent_id_orig > 0) {
				$product_parent = $this->get_product( $product_parent_id_orig );
				$saso_eventtickets_is_date_for_all_variants = get_post_meta( $product_parent->get_id(), 'saso_eventtickets_is_date_for_all_variants', true ) == "yes";
				if ($saso_eventtickets_is_date_for_all_variants) {
					$tmp_prod = $product_parent;
				}
			}
		}
		return $this->calcDateStringAllowedRedeemFrom($tmp_prod->get_id(), $codeObj);
	}
	/**
	 * Convert a local date+time (as entered by admin in WordPress timezone) to a UTC Unix timestamp.
	 * WordPress sets PHP timezone to UTC, so strtotime() would wrongly interpret local dates as UTC.
	 */
	public function localDateToTimestamp(string $date, string $time = ''): int {
		$datetime_str = trim($date . ' ' . $time);
		try {
			$dt = new \DateTime($datetime_str, wp_timezone());
			return $dt->getTimestamp();
		} catch (\Exception $e) {
			return (int) strtotime($datetime_str);
		}
	}

	/**
	 * Event config of a ticket list (the event entity). Order-less tickets
	 * (Kasse / online shop, no WooCommerce product) read their event data —
	 * date, times and location — from here instead of product post meta.
	 * @param int $list_id
	 * @return array{location:string, ticket_start_date:string, ticket_start_time:string, ticket_end_date:string, ticket_end_time:string}
	 */
	public function getEventConfigForList(int $list_id): array {
		$ret = ['location' => '', 'ticket_start_date' => '', 'ticket_start_time' => '',
			'ticket_end_date' => '', 'ticket_end_time' => ''];
		if ($list_id < 1) return $ret;
		try {
			$listObj = $this->MAIN->getAdmin()->getList(['id' => $list_id]);
		} catch (Exception $e) {
			return $ret;
		}
		$metaObj = $this->MAIN->getCore()->encodeMetaValuesAndFillObjectList($listObj['meta']);
		foreach (['ticket_start_date' => 'event_start_date', 'ticket_end_date' => 'event_end_date',
			'ticket_start_time' => 'event_start_time', 'ticket_end_time' => 'event_end_time'] as $target => $key) {
			if (!empty($metaObj[$key])) $ret[$target] = trim((string) $metaObj[$key]);
		}
		if (!empty($metaObj['event_location'])) $ret['location'] = trim(sanitize_text_field((string) $metaObj['event_location']));
		return $ret;
	}

	/**
	 * Event location for a ticket: product post meta when a product is bound
	 * (classic Woo path), the list's event config for order-less tickets.
	 */
	public function getEventLocationForCodeObj($codeObj, $product_id): string {
		$product_id = intval($product_id);
		if ($product_id > 0) {
			return trim(get_post_meta($product_id, 'saso_eventtickets_event_location', true));
		}
		if (is_array($codeObj)) {
			return $this->getEventConfigForList(intval($codeObj['list_id'] ?? 0))['location'];
		}
		return '';
	}

	public function calcDateStringAllowedRedeemFrom($product_id, $codeObj = null) {
		// check if product id is from WPML plugin
		// get the original product id, because the event ticket information is stored in the original product
		$product_id_orig = $this->getWPMLProductId($product_id);

		$ret = [];
		// Event source: an order-less ticket (Kasse / online shop without a
		// WooCommerce product) carries no product config — its event date and
		// times come from the ticket list (the event entity) instead.
		$listEvent = null;
		if (empty($product_id_orig) && is_array($codeObj)) {
			$listEvent = $this->getEventConfigForList(intval($codeObj['list_id'] ?? 0));
		}
		$readEvent = function(string $post_key, string $list_key) use ($product_id_orig, $listEvent): string {
			if ($listEvent !== null) return $listEvent[$list_key];
			return trim(get_post_meta($product_id_orig, $post_key, true));
		};
		$ret['is_daychooser'] = $listEvent === null && get_post_meta( $product_id_orig, 'saso_eventtickets_is_daychooser', true ) == "yes" ? true : false;
		$ret['is_daychooser_value_set'] = false;
		$ret['is_date_for_all_variants'] = $listEvent === null && get_post_meta( $product_id_orig, 'saso_eventtickets_is_date_for_all_variants', true ) == "yes" ? true : false;
		$ret['is_date_set'] = true;
		$ret['is_end_date_set'] = true;
		$ret['is_end_time_set'] = false;

		$ret['ticket_start_date'] = $readEvent('saso_eventtickets_ticket_start_date', 'ticket_start_date');
		$ret['is_start_date_set'] = !empty($ret['ticket_start_date']) ? true : false;
		$ret['ticket_start_time'] = $readEvent('saso_eventtickets_ticket_start_time', 'ticket_start_time');
		$ret['is_start_time_set'] = !empty($ret['ticket_start_time']) ? true : false;
		$ret['ticket_end_date'] = $readEvent('saso_eventtickets_ticket_end_date', 'ticket_end_date');
		$ret['ticket_end_date_orig'] = $ret['ticket_end_date'];
		$ret['ticket_end_time'] = $readEvent('saso_eventtickets_ticket_end_time', 'ticket_end_time');

		$ret['daychooser_offset_start'] = $listEvent === null ? intval(get_post_meta( $product_id_orig, 'saso_eventtickets_daychooser_offset_start', true )) : 0;
		$ret['daychooser_offset_end'] = $listEvent === null ? intval(get_post_meta( $product_id_orig, 'saso_eventtickets_daychooser_offset_end', true )) : 0;
		$ret['daychooser_exclude_wdays'] = $listEvent !== null ? [] : get_post_meta( $product_id_orig, 'saso_eventtickets_daychooser_exclude_wdays', true );
		if ($ret['daychooser_exclude_wdays'] == "") $ret['daychooser_exclude_wdays'] = [];

		$ret['daychooser_exclude_dates'] = [];
		if ($this->MAIN->isPremium() && method_exists($this->MAIN->getPremiumFunctions(), 'getDayChooserExclusionDates')) {
			$ret['daychooser_exclude_dates'] = $this->MAIN->getPremiumFunctions()->getDayChooserExclusionDates($product_id_orig);
			if (!is_array($ret['daychooser_exclude_dates'])) $ret['daychooser_exclude_dates'] = [];
		}
		// Extension point for the excluded-dates list (tests, integrations) —
		// the check-in enforcement reads it (isRedeemOperationOnExcludedDate).
		$ret['daychooser_exclude_dates'] = apply_filters(
			$this->MAIN->_add_filter_prefix.'ticket_daychooser_exclude_dates',
			$ret['daychooser_exclude_dates'],
			$product_id_orig,
			$codeObj
		);

		if ($codeObj != null && $ret['is_daychooser']) {
			// use date of the codeObj
			$codeObj = $this->MAIN->getCore()->setMetaObj($codeObj);
			$metaObj = $codeObj['metaObj'];
			$is_daychooser = intval($metaObj["wc_ticket"]["is_daychooser"]);
			$day_per_ticket = $metaObj["wc_ticket"]["day_per_ticket"];
			if ($is_daychooser == 1 && !empty($day_per_ticket)) {
				if (empty($ret['ticket_start_time'])) {
					$ret['ticket_start_time'] = "00:00:00";
				}
				$ret['ticket_start_date'] = $day_per_ticket;
				// Der gewaehlte Tag ist Anfang und Ende zugleich. Das Enddatum ist
				// hier also wieder ein Fuellwert und keine Eingabe - sonst stuende
				// der Tag auf dem Ticket zweimal (#014841).
				$ret['ticket_end_date'] = $day_per_ticket;
				$ret['is_end_date_set'] = false;
				$ret['is_daychooser_value_set'] = true;
			}
		}

		if (empty($ret['ticket_start_date']) && empty($ret['ticket_start_time'])) { // date not set
			$ret['is_date_set'] = false; // indicates that the ticket start date is not set, and the values are calculated
		}
		if (empty($ret['ticket_start_date'])) {
			$ret['ticket_start_date'] = wp_date("Y-m-d");
		}
		$ret['ticket_start_date_timestamp'] = $this->localDateToTimestamp($ret['ticket_start_date'], $ret['ticket_start_time']);
		$ret['ticket_start_p_date'] = wp_date("d", $ret['ticket_start_date_timestamp']);
		$ret['ticket_start_p_month'] = wp_date("m", $ret['ticket_start_date_timestamp']);
		$ret['ticket_start_p_year'] = wp_date("Y", $ret['ticket_start_date_timestamp']);
		$ret['ticket_start_p_hour'] = wp_date("H", $ret['ticket_start_date_timestamp']);
		$ret['ticket_start_p_min'] = wp_date("i", $ret['ticket_start_date_timestamp']);
		$ret['ticket_start_p_sec'] = wp_date("s", $ret['ticket_start_date_timestamp']);

		if (empty($ret['ticket_end_date'])) {
			$ret['ticket_end_date'] = $ret['ticket_start_date'];
			$ret['is_end_date_set'] = false;
		}

		if (empty($ret['ticket_end_time'])) {
			$ret['ticket_end_time'] = "23:59:59";
		} else {
			$ret['is_end_time_set'] = true;
		}
		$ret['ticket_end_date_timestamp'] = $this->localDateToTimestamp($ret['ticket_end_date'], $ret['ticket_end_time']);
		$ret['ticket_end_p_date'] = wp_date("d", $ret['ticket_end_date_timestamp']);
		$ret['ticket_end_p_month'] = wp_date("m", $ret['ticket_end_date_timestamp']);
		$ret['ticket_end_p_year'] = wp_date("Y", $ret['ticket_end_date_timestamp']);
		$ret['ticket_end_p_hour'] = wp_date("H", $ret['ticket_end_date_timestamp']);
		$ret['ticket_end_p_min'] = wp_date("i", $ret['ticket_end_date_timestamp']);
		$ret['ticket_end_p_sec'] = wp_date("s", $ret['ticket_end_date_timestamp']);

		$redeem_allowed_from = time();
		if ($this->MAIN->getOptions()->isOptionCheckboxActive('wcTicketDontAllowRedeemTicketBeforeStart')) {
			$time_offset = intval($this->MAIN->getAdmin()->getOptionValue("wcTicketOffsetAllowRedeemTicketBeforeStart"));
			if ($time_offset < 0) $time_offset = 0;
			//$offset  = (float) get_option( 'gmt_offset' ); // timezone offset
			//$redeem_allowed_from = $ret['ticket_start_date_timestamp'] - ($time_offset * 3600) - ($offset * 3600);
			//if ($offset > 0)  $redeem_allowed_from -= ($offset * 3600);
			//else $redeem_allowed_from += ($offset * 3600);
			$redeem_allowed_from = $ret['ticket_start_date_timestamp'] - ($time_offset * 3600);
		}
		$ret['redeem_allowed_from'] = wp_date("Y-m-d H:i", $redeem_allowed_from);
		$ret['redeem_allowed_from_timestamp'] = $redeem_allowed_from;
		$ret['redeem_allowed_until'] = wp_date("Y-m-d H:i:s", $ret['ticket_end_date_timestamp']);
		$ret['redeem_allowed_until_timestamp'] = $ret['ticket_end_date_timestamp'];
		$ret['server_time_timestamp'] = time(); // real Unix timestamp
		$ret['redeem_allowed_too_late'] = $ret['ticket_end_date_timestamp'] < $ret['server_time_timestamp'];
		$ret['server_time'] = wp_date("Y-m-d H:i:s"); // formatted with timezone
		$ret = apply_filters( $this->MAIN->_add_filter_prefix.'ticket_calcDateStringAllowedRedeemFrom', $ret, $product_id, $codeObj, $product_id_orig );
		return $ret;
	}

	/**
	 * Get post meta with variation-to-parent fallback.
	 * If variation has the meta key set, use it. Otherwise fall back to parent product.
	 *
	 * @param int $product_id Parent product ID
	 * @param int $variation_id Variation ID (0 for simple products)
	 * @param string $meta_key Meta key to look up
	 * @param bool $single Return single value
	 * @return mixed
	 */
	public function getMetaWithVariationFallback(int $product_id, int $variation_id, string $meta_key, bool $single = true) {
		if ($variation_id > 0) {
			$val = get_post_meta($variation_id, $meta_key, $single);
			if (!empty($val)) {
				return $val;
			}
		}
		return get_post_meta($product_id, $meta_key, $single);
	}

	public function getLabelNamePerTicket($product_id, int $variation_id = 0) {
		$product_id_orig = $this->getWPMLProductId($product_id);
		if ($variation_id > 0) {
			$t = trim(get_post_meta($variation_id, "saso_eventtickets_request_name_per_ticket_label", true));
			if (!empty($t)) return $t;
		}
		$t = trim(get_post_meta($product_id_orig, "saso_eventtickets_request_name_per_ticket_label", true));
        if (empty($t)) $t = "Name for the ticket #{count}:";
		return $t;
	}
	public function getLabelValuePerTicket($product_id, int $variation_id = 0) {
		$product_id_orig = $this->getWPMLProductId($product_id);
		if ($variation_id > 0) {
			$t = trim(get_post_meta($variation_id, "saso_eventtickets_request_value_per_ticket_label", true));
			if (!empty($t)) return $t;
		}
		$t = trim(get_post_meta($product_id_orig, "saso_eventtickets_request_value_per_ticket_label", true));
        if (empty($t)) $t = "Please choose a value #{count}:";
		return $t;
	}
	public function getLabelDaychooserPerTicket($product_id) {
		$product_id_orig = $this->getWPMLProductId($product_id);
		$t = trim(get_post_meta($product_id_orig, "saso_eventtickets_request_daychooser_per_ticket_label", true));
		if (empty($t)) $t = "Please choose a day #{count}:";
		return $t;
	}

	/**
	 * has to be explicitly called
	 */
	public function initFilterAndActions() {
		add_filter('query_vars', function( $query_vars ){
		    $query_vars[] = 'symbol';
		    return $query_vars;
		});
		add_filter("pre_get_document_title", function($title){
			return __("Ticket Info", "event-tickets-with-ticket-scanner");
		}, 2000);
		add_action('wp_head', function() {
			include_once plugin_dir_path(__FILE__)."sasoEventtickets_Ticket.php";
			$sasoEventtickets_Ticket = sasoEventtickets_Ticket::Instance($_SERVER["REQUEST_URI"]);
			$sasoEventtickets_Ticket->addMetaTags();
		}, 1);
		add_action('template_redirect', function() {
			include_once plugin_dir_path(__FILE__)."sasoEventtickets_Ticket.php";
			$sasoEventtickets_Ticket = sasoEventtickets_Ticket::Instance($_SERVER["REQUEST_URI"]);
			$sasoEventtickets_Ticket->output();
			exit;
		}, 300);
		do_action( $this->MAIN->_do_action_prefix.'ticket_initFilterAndActions' );
	}

	public function initFilterAndActionsTicketScanner() {
		add_filter('query_vars', function( $query_vars ){
		    $query_vars[] = 'symbol';
		    return $query_vars;
		});
		add_filter("pre_get_document_title", function($title){
			return __("Ticket Info", "event-tickets-with-ticket-scanner");
		}, 2000);
		add_action('template_redirect', function() {
			include_once plugin_dir_path(__FILE__)."sasoEventtickets_Ticket.php";
			$sasoEventtickets_Ticket = sasoEventtickets_Ticket::Instance($_SERVER["REQUEST_URI"]);
			$sasoEventtickets_Ticket->outputTicketScannerStandalone();
			exit;
		}, 100);
		do_action( $this->MAIN->_do_action_prefix.'ticket_initFilterAndActionsTicketScanner' );
	}

	/** falls man direkt aufrufen muss. Wie beim /ticket/scanner/ */
	public function renderPage() {
		include_once plugin_dir_path(__FILE__)."sasoEventtickets_Ticket.php";
		$vollstart_Ticket = sasoEventtickets_Ticket::Instance($_SERVER["REQUEST_URI"]);
		$vollstart_Ticket->output();
	}

	public function isScanner() {
		// /wp-content/plugins/event-tickets-with-ticket-scanner/ticket/scanner/
		if ($this->isScanner == null) {
			if ($this->isOnlyLoggedInScannerAllowed()) {
				if (!in_array('administrator',  wp_get_current_user()->roles)) {
					return false;
				}
			}

			$ret = false;
			$teile = explode("/", $this->request_uri);
			$teile = array_reverse($teile);
			if (count($teile) > 1) {
				if (substr(strtolower(trim($teile[1])), 0, 7) == "scanner") $ret = true;
			}
			$this->isScanner = $ret;
		}
		return $this->isScanner;
	}

	public function setOrder($order) {
		$this->order = $order;
	}

	private function getOrderById($order_id) {
		if (isset($this->orders_cache[$order_id])) {
			return $this->orders_cache[$order_id];
		}
		$order = null;
		if (function_exists("wc_get_order")) {
			$order = wc_get_order( $order_id );
			if (!$order) throw new Exception("#8009 Order not found by order id");
		}
		if (!isset($this->orders_cache[$order_id])) { // store also null, to prevent rechecks of this order_id
			$this->orders_cache[$order_id] = $order;
		}
		return $order;
	}

	private function getOrder() {
		if ($this->order != null) return $this->order;

		$codeObj = $this->getCodeObj();
		if (intval($codeObj['order_id']) == 0) throw new Exception("#8010 Order not available");

		$this->order = $this->getOrderById($codeObj['order_id']);
		return $this->order;
	}

	/**
	 * getOrder() for render paths that merely want to update the order status
	 * after viewing a ticket: for an order-less ticket (switch active) there
	 * is no order and nothing to update — return null instead of throwing
	 * #8010, so the ticket detail page renders at all.
	 *
	 * @return WC_Order|null
	 */
	private function getOrderOrNullForOrderless() {
		$codeObj = $this->getCodeObj();
		if (intval($codeObj['order_id']) == 0) {
			if ($this->MAIN->getCore()->isOrderlessTicketAllowed($codeObj)) return null;
			throw new Exception("#8010 Order not available");
		}
		if ($this->order != null) return $this->order;
		$this->order = $this->getOrderById($codeObj['order_id']);
		return $this->order;
	}

	public function get_product($product_id) {
		$product = null;
		if (function_exists("wc_get_product")) {
			$product = wc_get_product( $product_id );
		}
		return $product;
	}

	public function get_is_paid_statuses() {
		$def = ['processing', 'completed'];
		if (function_exists("wc_get_is_paid_statuses")) {
			$def = wc_get_is_paid_statuses();
		}
		$def = apply_filters( $this->MAIN->_add_filter_prefix.'ticket_get_is_paid_statuses', $def );
		return $def;
	}

	private function getParts($code="") {
		if ($this->parts == null) {
			if ($this->isScanner()) {
				if (!SASO_EVENTTICKETS::issetRPara('code')) {
					throw new Exception("#8007 ticket number parameter missing");
				} else {
					if (empty($code)) {
						$code = SASO_EVENTTICKETS::getRequestPara('code', $def='');
					}
					$uri = trim($code);
					$this->parts =  $this->MAIN->getCore()->getTicketURLComponents($uri);
				}
			} else {
				$this->parts =  $this->MAIN->getCore()->getTicketURLComponents($this->request_uri);
			}
		}
		return $this->parts;
	}

	public function generateICSFile($product, $codeObj = null) {
		$product_id = $product->get_id();
		$titel = $product->get_name();
		$short_desc = "";

		$product_parent_id = $product->get_parent_id();
		$product_parent = $product;
		if ($product_parent_id > 0) {
			$product_parent = $this->get_product( $product_parent_id );
		}

		$product_original = $product;
		$product_parent_original = $product_parent;

		$product_original_id = $this->getWPMLProductId($product->get_id());
		if ($product_original_id != $product->get_id()) {
			$product_original = $this->get_product($product_original_id);
		}
		if ($product_parent_id > 0) {
			$product_parent_original_id = $this->getWPMLProductId($product_parent_id);
			if ($product_parent_original_id != $product_parent_id) {
				$product_parent_original = $this->get_product($product_parent_original_id);
			}
		}

		if ($this->MAIN->getOptions()->isOptionCheckboxActive('wcTicketDisplayShortDesc')) {
			$short_desc .= trim($product_parent->get_short_description());
		}

		$tzid = wp_timezone_string();
		//$tzid_text = empty($tzid) ? '' : ';TZID="'.wp_timezone_string().'":';

		$ticket_info = wp_kses_post(nl2br(trim(get_post_meta( $product_original->get_id(), 'saso_eventtickets_ticket_is_ticket_info', true ))));
		if (!empty($short_desc) && !empty($ticket_info)) $short_desc .= "\n\n";
		$short_desc .= trim($ticket_info);

		$ticket_times = $this->getCalcDateStringAllowedRedeemFromCorrectProduct($product_id, $codeObj);
		$ticket_start_date = $ticket_times['ticket_start_date'];
		$ticket_start_time = $ticket_times['ticket_start_time'];
		$ticket_end_date = $ticket_times['ticket_end_date'];
		$ticket_end_time = $ticket_times['ticket_end_time'];

		if (empty($ticket_start_date) && !empty($ticket_start_time)) {
			$ticket_start_date = wp_date("Y-m-d");
		}
		if (empty($ticket_start_date)) throw new Exception("#8011 ".esc_html__("No date available", 'event-tickets-with-ticket-scanner'));

		if (empty($ticket_end_date) && !empty($ticket_end_time)) {
			$ticket_end_date = $ticket_start_date;
		}
		if (empty($ticket_end_time)) $ticket_end_time = "23:59:59";

		$start_timestamp = strtotime(trim($ticket_start_date." ".$ticket_start_time));
		$end_timestamp = strtotime(trim($ticket_end_date." ".$ticket_end_time));

		$DTSTART_line = "DTSTART";
		$DTEND_line = "";
		if (empty($ticket_start_time)) {
			// Use date() - ticket dates are stored in local time, using wp_date() would double-convert
			$DTSTART_line .= ";VALUE=DATE:".gmdate("Ymd", $start_timestamp);
			if (!empty($ticket_end_date)) {
				$DTEND_line .= ";VALUE=DATE:".gmdate("Ymd", strtotime(trim($ticket_start_date)));
			}
		} else {
			$DTEND_line = "DTEND";
			// using utc to leave out the tzid
			//if (!empty($tzid)) {
			//	$DTSTART_line .= ";TZID=".$tzid;
			//	$DTEND_line .= ";TZID=".$tzid;
			//}
			// Use date() - ticket dates are stored in local time, using wp_date() would double-convert
			$DTSTART_line .= ":".gmdate("Ymd\THis", $start_timestamp);
			$DTEND_line .= ":".gmdate("Ymd\THis", $end_timestamp);
		}

		$LOCATION = trim(get_post_meta( $product_parent_original->get_id(), 'saso_eventtickets_event_location', true ));

		$temp = wp_kses_post(str_replace(array("\r\n", "<br>"),"\n",$short_desc));
		$lines = explode("\n",$temp);
		$new_lines =array();
		foreach($lines as $i => $line) {
			if(!empty($line))
			$new_lines[]=trim($line);
		}
		$desc = implode("\r\n ",$new_lines);

		$event_url = get_permalink( $product->get_id() );
		$uid = $product_id."-".wp_date("Y-m-d-H-i-s")."-".get_site_url();

		$wcTicketICSOrganizerEmail = trim($this->MAIN->getOptions()->getOptionValue("wcTicketICSOrganizerEmail"));

		$ret = "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//hacksw/handcal//NONSGML v1.0//EN\r\nBEGIN:VEVENT\r\n";
		$ret .= "UID:".$uid."\r\n";
		if ($wcTicketICSOrganizerEmail != "") {
			$ret .= "ORGANIZER;CN=".trim(wp_kses_post(str_replace(":", " ", get_bloginfo('name')))).":mailto:".$wcTicketICSOrganizerEmail."\r\n";
		}
		$ret .= "LOCATION:".htmlentities($LOCATION)."\r\n";
		//$ret .= "DTSTAMP:".gmdate("Ymd\THis")."\r\n";
		$ret .= "DTSTAMP:".wp_date("Ymd\THis")."\r\n";
		$ret .= $DTSTART_line."\r\n";
		if (!empty($DTEND_line)) $ret .= $DTEND_line."\r\n";
		$ret .= "SUMMARY:".$titel."\r\n";
		$ret .= "DESCRIPTION:".$desc."\r\n ".$event_url."\r\n";
		$ret .= "X-ALT-DESC;FMTTYPE=text/html:".$desc."<br>".$event_url."\r\n";
		$ret .= "URL:".trim($event_url)."\r\n";
		$ret .= "END:VEVENT\r\n";
		// Seam: additional VEVENT blocks (e.g. the attendee's own agenda plan).
		// The filter receives the finished event block and may append more
		// VEVENT entries; $codeObj is the ticket the file is generated for.
		$ret = apply_filters($this->MAIN->_add_filter_prefix.'ics_events', $ret, $product, $codeObj);
		$ret .= "END:VCALENDAR";
		return $ret;
	}

	public function setCodeObj($codeObj) {
		$this->codeObj = $codeObj;
		$this->order = null;
	}

	/**
	 * Forget the scanner auth token of this handler instance.
	 *
	 * The token is request state: it is set in rest_permission_callback() and
	 * in offline_token() and belongs to the request that carried it. The
	 * handler is a singleton, so without an explicit reset the token of the
	 * previous request stays on the instance and is used for the next one —
	 * and as soon as that token is not in the database anymore (deleted, or
	 * rolled back) every list/product check fails with "#509 auth token not
	 * found" instead of running unauthenticated.
	 *
	 * @return void
	 */
	public function resetAuthtoken(): void {
		$this->authtoken = null;
		$this->authtoken_id = 0;
	}
	private function getCodeObj($dontFailPaid=false, $code="") {
		if ($this->codeObj != null) {
			$this->codeObj = $this->MAIN->getCore()->setMetaObj($this->codeObj);
			return $this->codeObj;
		}
		$codeObj = $this->MAIN->getCore()->retrieveCodeByCode($this->getParts($code)['code']);
		if ($codeObj['aktiv'] == 2) throw new Exception("#8005 ".esc_html($this->MAIN->getAdmin()->getOptionValue("wcTicketTransTicketIsStolen")));
		if ($codeObj['aktiv'] != 1) throw new Exception("#8006 ".esc_html($this->MAIN->getAdmin()->getOptionValue("wcTicketTransTicketNotValid")));
		$metaObj = $this->MAIN->getCore()->encodeMetaValuesAndFillObject($codeObj['meta'], $codeObj);
		$codeObj["metaObj"] = $metaObj;

		// check ob order_id stimmen — the order part of the public id is the
		// INTERNAL order id for direct-sale (no-Woo) tickets (getTicketId),
		// the Woo order id otherwise. Compare against the same value the id
		// was built from, otherwise every Kasse print fails #8001.
		$expectedOrderId = $codeObj['order_id'];
		if ($this->MAIN->getCore()->getInternalOrderIdOfCode($codeObj) > 0) {
			$expectedOrderId = $this->MAIN->getCore()->getInternalOrderIdOfCode($codeObj);
		}
		if ($this->getParts($code)['order_id'] != $expectedOrderId) throw new Exception("#8001 ".esc_html($this->MAIN->getAdmin()->getOptionValue("wcTicketTransTicketNumberWrong")));
		// check idcode
		if ($this->getParts($code)['idcode'] != $metaObj['wc_ticket']['idcode']) throw new Exception("#8006 ".esc_html($this->MAIN->getAdmin()->getOptionValue("wcTicketTransTicketNumberWrong")));
		// check ob serial ein ticket ist
		if ($metaObj['wc_ticket']['is_ticket'] != 1) throw new Exception("#8002 ".esc_html($this->MAIN->getAdmin()->getOptionValue("wcTicketTransTicketNotValid")));
		// Direct-sale delivery gate: a draft internal order has not been paid
		// yet — no ticket page, PDF, ICS or badge may leave the shop (same
		// rule as the ticket mail that only goes out after confirmation and
		// the redeem gate #8030 in redeem_ticket). Scanner requests keep the
		// redeem path's own JSON error shape, so the gate is page-context only.
		if (!$this->isScanner()) {
			$_internalOrderId = $this->MAIN->getCore()->getInternalOrderIdOfCode($codeObj);
			if ($_internalOrderId > 0 && !$this->MAIN->getCore()->isInternalOrderRedeemable($codeObj)) {
				$_io = $this->MAIN->getCore()->getInternalOrderById($_internalOrderId);
				$_io_status = is_array($_io) ? (string) $_io['status'] : 'unknown';
				throw new Exception("#8030 ".esc_html(sprintf(
					/* translators: %s: internal order status */
					__('The ticket was sold directly but its sale has not been confirmed as paid yet (sale status: %s).', 'event-tickets-with-ticket-scanner'),
					$_io_status
				)));
			}
		}
		// check ob order bezahlt ist — entfällt für Tickets ohne Order, das ist
		// der bewusste Verzicht hinter dem Schalter (Core::isOrderlessTicketAllowed)
		if ($dontFailPaid == false && !$this->MAIN->getCore()->isOrderlessTicketAllowed($codeObj)) {
			$order = $this->getOrderById($codeObj["order_id"]);
			$ok_order_statuses = $this->get_is_paid_statuses();
			if (!$dontFailPaid && !$this->isPaid($order)) throw new Exception("#8003 Ticket payment is not completed. The ticket order status has to be set to a paid status like ".esc_html(join(" or ", $ok_order_statuses)).".");
		}

		$this->codeObj = $codeObj;
		return $codeObj;
	}

	private function isPaid($order) {
		return SASO_EVENTTICKETS::isOrderPaid($order);
	}

	public function getTicketScannerHTMLBoilerplate() {
		$modern = $this->isModernLayout();
		if ($modern) {
			// Modern: BEM classes, no inline styles — styled by styles-frontend.css
			$t = '
		<div class="saso-scanner__wrapper">
			<div class="saso-ticket ticket_content">
				<div id="ticket_scanner_info_area"></div>
				<div id="ticket_info_retrieved"></div>
				<div id="reader_output"></div>
				<div id="reader"></div>
				<div id="order_info"></div>
				<div id="ticket_info"></div>
				<div id="ticket_add_info"></div>
				<div id="ticket_info_btns"></div>
				<div id="reader_options"></div>
			</div>
		</div>
		';
		} else {
			// Legacy: original inline styles, frozen
			$t = '
		<div style="width: 100%; justify-content: center;align-items: center;position: relative;">
			<div class="ticket_content" style="background-color:white;color:black;padding:15px;display:block;position: relative;left: 0;right: 0;margin: auto;text-align:left;border:1px solid black;">
				<div id="ticket_scanner_info_area"></div>
				<div id="ticket_info_retrieved" style="padding-top:20px;padding-bottom:20px;"></div>
				<div id="reader_output"></div>
				<div id="reader" style="width:100%"></div>
				<div id="order_info"></div>
				<div id="ticket_info"></div>
				<div id="ticket_add_info"></div>
				<div id="ticket_info_btns" style="padding-top:20px;padding-bottom:20px;"></div>
				<div id="reader_options" style="width:100%"></div>
			</div>
		</div>
		';
		}
		$t = apply_filters( $this->MAIN->_add_filter_prefix.'ticket_getTicketScannerHTMLBoilerplate', $t );
		return trim($t);
	}

	public function outputTicketScannerStandalone() {
		$this->handleLayoutSwitchRequest();

		if ($this->isModernLayout()) {
			$this->outputTicketScannerStandaloneModern();
		} else {
			$this->outputTicketScannerStandaloneLegacy();
		}
	}

	/**
	 * Legacy standalone scanner — the original PWA page, frozen.
	 */
	public function outputTicketScannerStandaloneLegacy() {
		header('HTTP/1.1 200 OK');
		$this->MAIN->setTicketScannerJS();
		$pwaEnabled = $this->MAIN->getOptions()->isOptionCheckboxActive('ticketScannerPWA');
		$themeColor = $this->MAIN->getOptions()->getOptionValue('ticketScannerThemeColor', '#2e74b5');
		if (empty($themeColor)) $themeColor = '#2e74b5';
		echo '<!DOCTYPE html>';
		echo '<html lang="'.esc_attr(get_locale()).'">';
		echo '<head>';
		echo '<meta charset="UTF-8">';
		echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
		if ($pwaEnabled) {
			echo '<meta name="theme-color" content="'.esc_attr($themeColor).'">';
			echo '<meta name="mobile-web-app-capable" content="yes">';
			echo '<link rel="manifest" href="'.esc_url(rest_url(SASO_EVENTTICKETS::getRESTPrefixURL().'/ticket/scanner/pwa-manifest')).'">';
			echo '<link rel="apple-touch-icon" href="'.esc_url(plugins_url('img/pwa-icon-192.png', __FILE__)).'">';
		}
		$tc = $themeColor;
		?>
		<style>
            body {font-family: Helvetica, Arial, sans-serif;}
            h3,h4,h5 {padding-bottom:0.5em;margin-bottom:0;}
            p {padding:0;margin:0;margin-bottom:1em;}
			div.ticket_content p {font-size:initial !important;margin-bottom:1em !important;}
            button {padding:10px;font-size: 1.5em;}
            .lds-dual-ring {display:inline-block;width:64px;height:64px;}
            .lds-dual-ring:after {content:" ";display:block;width:46px;height:46px;margin:1px;border-radius:50%;border:5px solid #fff;border-color:<?php echo esc_html($tc); ?> transparent <?php echo esc_html($tc); ?> transparent;animation:lds-dual-ring 0.6s linear infinite;}
            @keyframes lds-dual-ring {0% {transform: rotate(0deg);} 100% {transform: rotate(360deg);}}
		</style>
		<?php
		wp_head();
		?>
		</head><body>
		<center>
        <h1>Ticket Scanner</h1>
        <div style="width:90%;max-width:800px;">
		<?php echo $this->getTicketScannerHTMLBoilerplate(); // phpcs:ignore WordPress.Security.EscapeOutput -- filterable static markup renderer (apply_filters), escaping would break filtered output ?>
        </div>
        </center>
		<?php
		wp_footer();
		echo '</body></html>';
	}

	/**
	 * Modern standalone scanner — loads the BEM CSS, adds body class.
	 * Uses the same boilerplate as legacy (JS fills it).
	 * No header/title — looks like a real scanner device display.
	 */
	public function outputTicketScannerStandaloneModern() {
		header('HTTP/1.1 200 OK');
		$this->MAIN->setTicketScannerJS();
		$this->enqueueModernFrontendCSS();
		$pwaEnabled = $this->MAIN->getOptions()->isOptionCheckboxActive('ticketScannerPWA');
		$themeColor = $this->MAIN->getOptions()->getOptionValue('ticketScannerThemeColor', '#2e74b5');
		if (empty($themeColor)) $themeColor = '#2e74b5';

		echo '<!DOCTYPE html>';
		echo '<html lang="'.esc_attr(get_locale()).'">';
		echo '<head>';
		echo '<meta charset="UTF-8">';
		echo '<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">';
		if ($pwaEnabled) {
			echo '<meta name="theme-color" content="'.esc_attr($themeColor).'">';
			echo '<meta name="mobile-web-app-capable" content="yes">';
			echo '<link rel="manifest" href="'.esc_url(rest_url(SASO_EVENTTICKETS::getRESTPrefixURL().'/ticket/scanner/pwa-manifest')).'">';
			echo '<link rel="apple-touch-icon" href="'.esc_url(plugins_url('img/pwa-icon-192.png', __FILE__)).'">';
		}
		wp_head();
		echo '</head><body class="saso-scanner-standalone">';
		echo $this->getTicketScannerHTMLBoilerplate(); // phpcs:ignore WordPress.Security.EscapeOutput -- filterable static markup renderer (apply_filters)
		wp_footer();
		echo '</body></html>';
	}

	// ── Layout dispatcher ──────────────────────────────────────
	// Routes to the modern BEM layout or the legacy layout depending on
	// the frontendLayoutVersion option. Legacy is kept for 2-3 releases
	// as a fallback; security fixes go into both paths.

	/**
	 * Returns true if the modern layout is active.
	 * Reads the URL parameter ?layout=legacy — same pattern as useoldticketscanner.
	 * No option, no admin setting. Toggle is directly in the scanner UI.
	 */
	public function isModernLayout(): bool {
		// URL parameter ?layout=legacy switches to legacy mode
		if (isset($_GET['layout']) && $_GET['layout'] === 'legacy') {
			return false;
		}
		return true;
	}

	/**
	 * Enqueues the modern frontend stylesheet (css/styles-frontend.css).
	 * Called only when isModernLayout() returns true.
	 */
	public function enqueueModernFrontendCSS(): void {
		wp_enqueue_style(
			'saso-eventtickets-frontend',
			plugins_url('css/styles-frontend.css', __FILE__),
			[],
			$this->MAIN->getPluginVersion()
		);
		// Inject the PWA theme color as the --saso-primary CSS variable
		$themeColor = $this->MAIN->getOptions()->getOptionValue('ticketScannerThemeColor', '#2e74b5');
		if (empty($themeColor)) $themeColor = '#2e74b5';
		$inline = ':root{--saso-primary:' . esc_attr($themeColor) . ';--saso-primary-hover:' . esc_attr($themeColor) . ';}';
		wp_add_inline_style('saso-eventtickets-frontend', $inline);
	}

	/**
	 * Renders the admin quick-switch link (only visible to manage_options users).
	 * Uses AJAX to toggle frontendLayoutVersion without going to WP-Admin.
	 */
	/**
	 * Standalone scanner layout switch was attempted as an in-page button.
	 * Removed — the layout is a plain plugin option now (frontendLayoutVersion),
	 * set in the admin settings next to the other scanner options.
	 */
	private function renderAdminLayoutSwitch(): void {
		// Intentionally empty — option is set in plugin settings.
	}

	/**
	 * Handle inline layout switch POST (legacy fallback — if AJAX fails).
	 * No-op if not applicable. The proper AJAX endpoint is saso_et_layout_switch
	 * registered in index.php.
	 */
	public function handleLayoutSwitchRequest(): void {
		// Intentionally empty — AJAX endpoint handles this now.
		// Kept for backward compat with any code that calls it.
	}

	public function outputTicketScanner() {
		if ($this->isModernLayout()) {
			$this->outputTicketScannerModern();
		} else {
			$this->outputTicketScannerLegacy();
		}
	}

	/**
	 * Legacy scanner output — the original layout, frozen.
	 * Kept as fallback for 2-3 releases. Security fixes go into both paths.
	 */
	public function outputTicketScannerLegacy() {
		echo '<center>';
		echo '<h3>'.esc_html__('Ticket scanner', 'event-tickets-with-ticket-scanner').'</h3>';
		echo '<div id="ticket_scanner_info_area">';
		if (isset($_GET['code']) && isset($_GET['redeemauto']) && $this->redeem_successfully == false) {
			echo '<h3 style="color:red;">'.esc_html__('TICKET NOT REDEEMED - see reason below', 'event-tickets-with-ticket-scanner').'</h3>';
		} else if (isset($_GET['code']) && isset($_GET['redeemauto']) && $this->redeem_successfully) {
			echo '<h3 style="color:green;">'.esc_html__('TICKET OK - Redeemed', 'event-tickets-with-ticket-scanner').'</h3>';
		}
		echo '</div>';

		echo '</center>';
		echo '<div id="reader_output">';
		if (SASO_EVENTTICKETS::issetRPara("code")) {
			try {
				$codeObj = $this->getCodeObj();
				$metaObj = $codeObj["metaObj"];

				$ticket_id = $this->MAIN->getCore()->getTicketId($codeObj, $metaObj);

				$ticket_times = $this->getCalcDateStringAllowedRedeemFromCorrectProduct($metaObj['woocommerce']['product_id'], $codeObj);
				$ticket_end_date = $ticket_times['ticket_end_date'];
				$ticket_end_date_timestamp = $ticket_times['ticket_end_date_timestamp'];
				$color = 'green';
				if ($ticket_end_date != "" && $ticket_end_date_timestamp < time()) {
					$color = 'orange';
				}
				if (!empty($metaObj['wc_ticket']['redeemed_date'])) {
					$color = 'red';
				}

				if (SASO_EVENTTICKETS::issetRPara('action') && SASO_EVENTTICKETS::getRequestPara('action') == "redeem") {
					if ($this->redeem_successfully) {
						echo '<p style="text-align:center;color:green"><svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="#16a34a" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg><br><b>'.esc_html__("Successfully redeemed", 'event-tickets-with-ticket-scanner').'</b></p>';
					} else {
						echo '<p style="text-align:center;color:red;"><svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="#dc2626" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg><br><b>'.esc_html__("Failed to redeem", 'event-tickets-with-ticket-scanner').'</b></p>';
					}
				}

				echo '<div style="border:5px solid '.esc_attr($color).';margin:10px;padding:10px;">';
				$this->outputTicketInfo();
				echo '</div>';

				echo '<form id="f_reload" action="?" method="get">
					<input type="hidden" name="code" value="'.urlencode($ticket_id).'">
					</form>';
				echo '
					<script>
					function reload_ticket() {
						document.getElementById("f_reload").submit();
					}
					</script>
				';
				if (empty($metaObj['wc_ticket']['redeemed_date'])) {
					echo '<form id="f_redeem" action="?" method="post">
						<input type="hidden" name="action" value="redeem">
						<input type="hidden" name="code" value="'.urlencode($ticket_id).'">
						</form></p></center>';
					echo '
						<script>
						function redeem_ticket() {
							document.getElementById("f_redeem").submit();
						}
						</script>
					';
				}
				echo '<center><p><button onclick="reload_ticket()">'.esc_attr__("Reload Ticket", 'event-tickets-with-ticket-scanner').'</button>';
				if (empty($metaObj['wc_ticket']['redeemed_date'])) {
					echo '<button onclick="redeem_ticket()" style="background-color:green;color:white;">'.esc_html__("Redeem Ticket", 'event-tickets-with-ticket-scanner').'</button>';
				}
				echo '</p></center>';
			} catch (Exception $e) {
				echo '</div>';
				echo '<div style="color:red;">'.esc_html($e->getMessage()).'</div>';
				echo esc_html($this->getParts()['code']);
			}
		}
		echo '</div>';
		echo '<center>';
		echo '<div id="reader" style="width:600px"></div>';
		echo '</center>';
		$this->outputScannerJSScriptsLegacy();
		$this->outputScannerOptionsAndCounterLegacy();
	}

	/**
	 * Legacy JS scripts for the scanner — shared between legacy and modern
	 * because the Html5QrcodeScanner logic is identical.
	 * Marked Legacy because it writes directly to the legacy element IDs.
	 */
	private function outputScannerJSScriptsLegacy(): void {
		echo '<script>
			var serial_ticket_scanner_redeem = '.(isset($_GET['redeemauto']) ? 'true' : 'false').';
			var loadingticket = false;
			function setRedeemImmediately() {
				serial_ticket_scanner_redeem = !serial_ticket_scanner_redeem;
			}
			function onScanSuccess(decodedText, decodedResult) {
				if (loadingticket) return;
				loadingticket = true;
				jQuery("#reader_output").html(decodedText+"<br>...'.esc_js(__("loading", 'event-tickets-with-ticket-scanner')).'...");
				window.location.href = "?code="+encodeURIComponent(decodedText) + (serial_ticket_scanner_redeem ? "&redeemauto=1" : "");
				window.setTimeout(()=>{
					html5QrcodeScanner.stop().then((ignore) => {}).catch((err) => {});
				}, 250);
		  	}
		  	function onScanFailure(error) {
				console.warn("Code scan error = ${error}");
		  	}
		  	var html5QrcodeScanner = new Html5QrcodeScanner(
				"reader",
				{ fps: 10, qrbox: {width: 250, height: 250} },
				/* verbose= */ false);
		  </script>';
	  	echo '<script>
		  function startScanner() {
				jQuery("#ticket_scanner_info_area").html("");
				jQuery("#reader_output").html("");
			  	html5QrcodeScanner.render(onScanSuccess, onScanFailure);
		  }
		  </script>';
	}

	/**
	 * Legacy options row and counter — separate so modern can reuse the logic
	 * without the legacy markup.
	 */
	private function outputScannerOptionsAndCounterLegacy(): void {
		if (SASO_EVENTTICKETS::issetRPara("code")) {
			echo "<center>";
			echo '<input type="checkbox" onclick="setRedeemImmediately()"'.(SASO_EVENTTICKETS::issetRPara("redeemauto") ? " ".'checked' :'').'> '.esc_html__('Scan and Redeem immediately', 'event-tickets-with-ticket-scanner').'<br>';
			echo '<button onclick="startScanner()">'.esc_attr__("Scan next Ticket", 'event-tickets-with-ticket-scanner').'</button>';
			echo "</center>";

			try {
				$codeObj = $this->getCodeObj();
				$redeemed_tickets = $this->rest_helper_tickets_redeemed($codeObj);
				if ($redeemed_tickets['tickets_redeemed_show']) {
					echo "<center><h5>";
					echo esc_html($redeemed_tickets['tickets_redeemed'])." ".esc_html__('ticket redeemed already', 'event-tickets-with-ticket-scanner');
					echo "</h5></center>";
				}
			} catch (Exception $e) {}
		} else {
			echo '<script>
			startScanner();
			</script>';
		}
	}

	/**
	 * Modern scanner output — BEM layout with CSS custom properties.
	 * Same business logic as legacy, new HTML structure.
	 * Old element IDs are kept as aliases for backward compatibility.
	 */
	public function outputTicketScannerModern() {
		$this->enqueueModernFrontendCSS();

		echo '<div class="saso-scanner">';
		echo '<div class="saso-scanner__header"><p class="saso-scanner__title">' . esc_html__('Ticket Scanner', 'event-tickets-with-ticket-scanner') . '</p></div>';

		// Status banner
		echo '<div class="saso-scanner__status" id="ticket_scanner_info_area">';
		if (isset($_GET['code']) && isset($_GET['redeemauto']) && $this->redeem_successfully == false) {
			echo wp_kses_post($this->renderStatusBanner('error', esc_html__('Ticket not redeemed', 'event-tickets-with-ticket-scanner'), esc_html__('See reason below.', 'event-tickets-with-ticket-scanner')));
		} else if (isset($_GET['code']) && isset($_GET['redeemauto']) && $this->redeem_successfully) {
			echo wp_kses_post($this->renderStatusBanner('success', esc_html__('TICKET OK — Redeemed', 'event-tickets-with-ticket-scanner'), ''));
		}
		echo '</div>';

		// Ticket result area
		echo '<div class="saso-scanner__result" id="reader_output">';
		if (SASO_EVENTTICKETS::issetRPara("code")) {
			try {
				$codeObj = $this->getCodeObj();
				$metaObj = $codeObj["metaObj"];
				$ticket_id = $this->MAIN->getCore()->getTicketId($codeObj, $metaObj);

				$ticket_times = $this->getCalcDateStringAllowedRedeemFromCorrectProduct($metaObj['woocommerce']['product_id'], $codeObj);
				$ticket_end_date = $ticket_times['ticket_end_date'];
				$ticket_end_date_timestamp = $ticket_times['ticket_end_date_timestamp'];

				$state = 'valid';
				if (!empty($metaObj['wc_ticket']['redeemed_date'])) {
					$state = 'redeemed';
				} elseif ($ticket_end_date != "" && $ticket_end_date_timestamp < time()) {
					$state = 'expired';
				}

				if (SASO_EVENTTICKETS::issetRPara('action') && SASO_EVENTTICKETS::getRequestPara('action') == "redeem") {
					if ($this->redeem_successfully) {
						echo wp_kses_post($this->renderStatusBanner('success', esc_html__("Successfully redeemed", 'event-tickets-with-ticket-scanner'), ''));
					} else {
						echo wp_kses_post($this->renderStatusBanner('error', esc_html__("Failed to redeem", 'event-tickets-with-ticket-scanner'), ''));
					}
				}

				echo '<div class="saso-scanner__ticket-card" data-state="' . esc_attr($state) . '">';
				$this->outputTicketInfo();
				echo '</div>';

				// Hidden forms (same IDs as legacy for JS compatibility)
				echo '<form id="f_reload" action="?" method="get"><input type="hidden" name="code" value="' . urlencode($ticket_id) . '"></form>';
				echo '<script>function reload_ticket(){document.getElementById("f_reload").submit();}</script>';
				if (empty($metaObj['wc_ticket']['redeemed_date'])) {
					echo '<form id="f_redeem" action="?" method="post"><input type="hidden" name="action" value="redeem"><input type="hidden" name="code" value="' . urlencode($ticket_id) . '"></form>';
					echo '<script>function redeem_ticket(){document.getElementById("f_redeem").submit();}</script>';
				}

				// Action buttons
				echo '<div class="saso-scanner__actions">';
				echo '<button class="saso-btn saso-btn--outline saso-btn--lg" onclick="reload_ticket()">' . esc_html__("Reload Ticket", 'event-tickets-with-ticket-scanner') . '</button>';
				if (empty($metaObj['wc_ticket']['redeemed_date'])) {
					echo '<button class="saso-btn saso-btn--success saso-btn--lg" onclick="redeem_ticket()">' . esc_html__("Redeem Ticket", 'event-tickets-with-ticket-scanner') . '</button>';
				}
				echo '</div>';
			} catch (Exception $e) {
				echo wp_kses_post($this->renderStatusBanner('error', esc_html($e->getMessage()), $this->getParts()['code'] ?? ''));
			}
		}
		echo '</div>'; // /.saso-scanner__result

		// QR Reader (same ID as legacy for Html5QrcodeScanner compatibility)
		echo '<div class="saso-scanner__reader" id="reader"></div>';

		// JS scripts (identical logic, legacy element IDs still used by Html5QrcodeScanner)
		$this->outputScannerJSScriptsLegacy();

		// Options + counter
		if (SASO_EVENTTICKETS::issetRPara("code")) {
			echo '<div class="saso-scanner__options">';
			$checked = SASO_EVENTTICKETS::issetRPara("redeemauto") ? ' checked' : '';
			echo '<label class="saso-scanner__toggle"><input type="checkbox" onclick="setRedeemImmediately()"' . esc_attr($checked) . '><span class="saso-scanner__toggle-slider"></span></label>';
			echo '<span>' . esc_html__('Scan and Redeem immediately', 'event-tickets-with-ticket-scanner') . '</span>';
			echo '</div>';

			echo '<div class="saso-scanner__actions">';
			echo '<button class="saso-btn saso-btn--primary" onclick="startScanner()">' . esc_html__("Scan next Ticket", 'event-tickets-with-ticket-scanner') . '</button>';
			echo '</div>';

			try {
				$codeObj = $this->getCodeObj();
				$redeemed_tickets = $this->rest_helper_tickets_redeemed($codeObj);
				if ($redeemed_tickets['tickets_redeemed_show']) {
					echo '<div class="saso-scanner__counter"><strong>' . esc_html($redeemed_tickets['tickets_redeemed']) . '</strong> ' . esc_html__('ticket redeemed already', 'event-tickets-with-ticket-scanner') . '</div>';
				}
			} catch (Exception $e) {}
		} else {
			echo '<script>startScanner();</script>';
		}

		// Admin quick-switch
		$this->renderAdminLayoutSwitch();

		echo '</div>'; // /.saso-scanner
	}

	/**
	 * Helper: render a status banner with BEM classes.
	 * @param string $type success|error|warning|info
	 * @param string $title
	 * @param string $detail
	 * @return string
	 */
	private function renderStatusBanner(string $type, string $title, string $detail = ''): string {
		$icons = ['success' => '✓', 'error' => '✕', 'warning' => '!', 'info' => 'i'];
		$icon = $icons[$type] ?? 'i';
		$html = '<div class="saso-status saso-status--' . esc_attr($type) . '">';
		$html .= '<div class="saso-status__icon">' . $icon . '</div>';
		$html .= '<div class="saso-status__body">';
		$html .= '<div class="saso-status__title">' . wp_kses_post($title) . '</div>';
		if (!empty($detail)) {
			$html .= '<div class="saso-status__detail">' . wp_kses_post($detail) . '</div>';
		}
		$html .= '</div></div>';
		return $html;
	}

	private function checkIfDownloadIsAllowed() {
		if ($this->MAIN->getOptions()->isOptionCheckboxActive('wcTicketAllowOnlyLoggedinToDownload')) {
			if (!is_user_logged_in()) {
				$url = $this->MAIN->getOptions()->getOptionValue("wcTicketAllowOnlyLoggedinToDownloadRedirectURL");
				if (!empty($url)) {
					wp_redirect( $url );
				} else {
					// send header not allowed
					header("HTTP/1.1 403 Forbidden");
					echo esc_html__("You are not allowed to download the ticket PDF. Please log in to your account.", 'event-tickets-with-ticket-scanner');
					//wp_redirect( home_url() );
				}
				exit;
			}
		}
	}

	private function sendBadgeFile() {
		$codeObj = $this->getCodeObj(true);
		$badgeHandler = $this->MAIN->getTicketBadgeHandler();
		$badgeHandler->downloadPDFTicketBadge($codeObj);
		die();
	}

	private function sendICSFile() {
		$codeObj = $this->getCodeObj(true);
		$metaObj = $codeObj['metaObj'];
		do_action( $this->MAIN->_do_action_prefix.'trackIPForICSDownload', $codeObj );
		$product_id = $metaObj['woocommerce']['product_id'];
		$this->sendICSFileByProductId($product_id, $codeObj);
	}

	public function sendICSFileByProductId($product_id, $codeObj = null) { // null, because it could be called for the product
		$product = $this->get_product( $product_id );
		$contents = $this->generateICSFile($product, $codeObj);
		SASO_EVENTTICKETS::sendeDaten($contents, "ics_".$product_id.".ics", "text/calendar");
	}

	/**
	 * will generate all tickets PDF
	 * then merge them together to one PDF
	 */
	public function outputPDFTicketsForOrder($order, $filemode="I") {
		$tickets = $this->MAIN->getWC()->getTicketsFromOrder($order);
		if (count($tickets) > 0) {
			set_time_limit(0);
			$this->setOrder($order);
			if ($filemode == "I") {
				do_action( $this->MAIN->_do_action_prefix.'trackIPForPDFOneView', $order );
			}
			$filepaths = [];
			foreach($tickets as $key => $obj) {
				$codes = [];
				if (!empty($obj['codes'])) {
					$codes = explode(",", $obj['codes']);
				}
				foreach($codes as $code) {
					try {
						$codeObj = $this->MAIN->getCore()->retrieveCodeByCode($code);
					} catch (Exception $e) {
						continue;
					}
					$this->setCodeObj($codeObj);
					// attach PDF
					$filepaths[] = $this->outputPDF("F");
				}
			}
			$filename = "tickets_".$order->get_id().".pdf";
			// merge files
			$fullFilePath = $this->MAIN->getCore()->mergePDFs($filepaths, $filename, $filemode);
			return $fullFilePath; // if not already exit call was made
		}
	}
	public function generateOnePDFForCodes($codes=[], $filename=null, $filemode="I") {
		try {
			if (count($codes) > 0) {
				set_time_limit(0);
				$filepaths = [];
				foreach($codes as $code) {
					try {
						$codeObj = $this->MAIN->getCore()->retrieveCodeByCode($code);
					} catch (Exception $e) {
						continue;
					}
					$this->setCodeObj($codeObj);
					// attach PDF
					$filepaths[] = $this->outputPDF("F");
				}
				if ($filename == null) {
					$filename = "tickets_".wp_date("Ymd_Hi").".pdf";
				}
				// merge files
				$fullFilePath = $this->MAIN->getCore()->mergePDFs($filepaths, $filename, $filemode);
				return $fullFilePath; // if not already exit call was made
			}
		} catch (Exception $e) {
			$this->MAIN->getAdmin()->logErrorToDB($e);
			throw $e;
		}
	}

	public function generateOneBadgePDFForCodes($codes=[], $filename=null, $filemode="I") {
		// set_time_limit(0); // should be set by the caller already
		try {
			if (count($codes) > 0) {
				$badgeHandler = $this->MAIN->getTicketBadgeHandler();
				// Same source of truth as the ticket PDF; falls back to the
				// uploads directory and reports #8022 when nothing is writable.
				$dirname = $this->MAIN->getCore()->getWritableTempDir();
				set_time_limit(0);
				$filepaths = [];
				foreach($codes as $code) {
					try {
						$codeObj = $this->MAIN->getCore()->retrieveCodeByCode($code);
					} catch (Exception $e) {
						continue;
					}
					$this->setCodeObj($codeObj);
					// attach PDF
					$filepaths[] = $badgeHandler->getPDFTicketBadgeFilepath($codeObj, $dirname);
				}
				if ($filename == null) {
					$filename = "ticketsbadges_".wp_date("Ymd_Hi").".pdf";
				}
				// merge files
				$fullFilePath = $this->MAIN->getCore()->mergePDFs($filepaths, $filename, $filemode);
				return $fullFilePath; // if not already exit call was made
			}
		} catch (Exception $e) {
			$this->MAIN->getAdmin()->logErrorToDB($e);
			throw $e;
		}
	}

	public function outputPDF($filemode="I") {
		$codeObj = $this->getCodeObj(true);
		$metaObj = $codeObj['metaObj'];

		$isOrderless = $this->MAIN->getCore()->isOrderlessTicketAllowed($codeObj);
		$order = null;
		$order_item = null;
		if ($isOrderless) {
			// Same stand-ins as the scanner path: an empty order item and a
			// simple product carrying the ticket list name. Every product-meta
			// read below resolves to nothing, the ticket renders with its own
			// state (number, list, QR, redeem info) instead of #8010/#8013.
			$order_item = new WC_Order_Item_Product();
			$product = new WC_Product_Simple();
			$listObj = $this->MAIN->getCore()->getListById(intval($codeObj['list_id'] ?? 0));
			$product->set_name(!empty($listObj['name']) ? $listObj['name'] : '');
		} else {
			$order = $this->getOrder();
			$order_item = $this->getOrderItem($order, $metaObj);
			if ($order_item == null) throw new Exception("#8013 ".esc_html__("Order item not found for the PDF ticket", 'event-tickets-with-ticket-scanner'));
		}
		$ticket_id = $this->MAIN->getCore()->getTicketId($codeObj, $metaObj);

		if ($filemode == "I" && $order != null) {
			do_action( $this->MAIN->_do_action_prefix.'trackIPForPDFView', $codeObj );
			$this->setOrderStatusAfterViewOperation($order);
		}

		// Map the stored product_id through getWPMLProductId() before the
		// template filter is consulted, so that multilingual setups (WPML,
		// Polylang, TranslatePress, Weglot, …) and leftover translation
		// hooks resolve the template against the original product rather
		// than the translated id. Mirrors the mapping in the other render
		// paths (frontend list, AJAX code-gen, variation setup, calcDateString,
		// Twig setup). Falls back to the stored id when the hook returns 0.
		//
		// Note: $codeObj is a value-copy of $this->codeObj (PHP arrays are
		// copy-on-write), so the mutation below only lands on $this->codeObj
		// when we re-store it via setCodeObj(). Without that re-store the
		// local $codeObj still carries the mapped value, which is enough
		// for the apply_filters() call below, but downstream $this->getCodeObj()
		// calls in this same request would still see the un-mapped value.
		if ( isset($codeObj['metaObj']['woocommerce']['product_id']) ) {
			$stored_product_id = intval( $codeObj['metaObj']['woocommerce']['product_id'] );
			$mapped_product_id  = intval( $this->MAIN->getTicketHandler()->getWPMLProductId( $stored_product_id ) );
			if ( $mapped_product_id > 0 ) {
				$codeObj['metaObj']['woocommerce']['product_id'] = $mapped_product_id;
				// Re-store so the mapped value sticks for any further
				// getCodeObj() call in this request (e.g. the Twig
				// variable setup later in outputTicketInfo()).
				$this->setCodeObj( $codeObj );
			}
		}

		$ticket_template = apply_filters( $this->MAIN->_add_filter_prefix.'ticket_outputTicketInfo_template', null, $codeObj );

		if (!$isOrderless) {
			$product = $order_item->get_product();
			if ($product == null) throw new Exception("#8020 ".esc_html__("Product not found for the PDF ticket", 'event-tickets-with-ticket-scanner'));
		}
		// (order-less path: $product is the stand-in simple product set above)

		$product_id = $product->get_id();
		$product_parent_id = $product->get_parent_id();
		$is_variation = ($product && $product->get_type() == "variation") ? true : false;
		if ($is_variation && $product_parent_id > 0) {
			$product_id = $product_parent_id;
		}

		ob_start();
		try {
			$this->outputTicketInfo(true);
			$html = trim(ob_get_contents());
		} catch (Exception $e) {
			$this->MAIN->getAdmin()->logErrorToDB($e);
			$html = $e->getMessage();
		}
		ob_end_clean();
		// The output buffer must never stay open: an exception in between
		// would swallow the output of the whole page.
		$etObLevel = ob_get_level();
		ob_start();
		try {
		$pdf = $this->MAIN->getNewPDFObject();

		// RTL product approach
		$rtl = false;
		if ($ticket_template != null) {
			$rtl = $ticket_template['metaObj']['wcTicketPDFisRTL'] == true || intval($ticket_template['metaObj']['wcTicketPDFisRTL']) == 1;
		} else {
			//if (get_post_meta( $metaObj['woocommerce']['product_id'], 'saso_eventtickets_ticket_is_RTL', true ) == "yes") {
				//$rtl = true;
			//}
			if (SASO_EVENTTICKETS::issetRPara('testDesigner') && $this->MAIN->getOptions()->isOptionCheckboxActive('wcTicketPDFisRTLTest')) {
				$rtl = true;
			} else if($this->MAIN->getOptions()->isOptionCheckboxActive('wcTicketPDFisRTL')) {
				$rtl = true;
			}
		}
		$pdf->setRTL($rtl);

		$pdf->setQRParams(['style'=>['position'=>'C'],'align'=>'N']);
		//$pdf->setQRParams(['style'=>['position'=>'R','vpadding'=>0,'hpadding'=>0], 'align'=>'C']);
		if ($pdf->isRTL()) {
			//$pdf->setQRParams(['style'=>['position'=>'L'], 'align'=>'C']);
			$lg = Array();
			$lg['a_meta_charset'] = 'UTF-8';
			$lg['a_meta_dir'] = 'rtl';
			$lg['a_meta_language'] = 'fa';
			$lg['w_page'] = 'page';
			// set some language-dependent strings (optional)
			$pdf->setLanguageArray($lg);
			$pdf->setQRParams(['style'=>['position'=>'T'],'align'=>'T']);
		}

		$marginZero = false;
		if ($ticket_template != null) {
			$marginZero = $ticket_template['metaObj']['wcTicketPDFZeroMargin'] == true || intval($ticket_template['metaObj']['wcTicketPDFZeroMargin']) == 1;
		} else {
			if (SASO_EVENTTICKETS::issetRPara('testDesigner')) {
				if ($this->MAIN->getOptions()->isOptionCheckboxActive('wcTicketPDFZeroMarginTest')) {
					$marginZero = true;
				}
			} else {
				if ($this->MAIN->getOptions()->isOptionCheckboxActive('wcTicketPDFZeroMargin')) {
					$marginZero = true;
				}
			}
		}
		$pdf->marginsZero = $marginZero;

		// Full bleed mode for edge-to-edge printing
		$fullBleed = false;
		if ($ticket_template != null) {
			$fullBleed = $ticket_template['metaObj']['wcTicketPDFFullBleed'] == true || intval($ticket_template['metaObj']['wcTicketPDFFullBleed']) == 1;
		} else {
			if (SASO_EVENTTICKETS::issetRPara('testDesigner')) {
				if ($this->MAIN->getOptions()->isOptionCheckboxActive('wcTicketPDFFullBleedTest')) {
					$fullBleed = true;
				}
			} else {
				if ($this->MAIN->getOptions()->isOptionCheckboxActive('wcTicketPDFFullBleed')) {
					$fullBleed = true;
				}
			}
		}
		$pdf->fullBleed = $fullBleed;

		$width = 210;
        $height = 297;
		$qr_code_size = 0; // takes default then
		if ($ticket_template != null) {
			$width = intval($ticket_template['metaObj']['wcTicketSizeWidth']);
			$height = intval($ticket_template['metaObj']['wcTicketSizeHeight']);
			$qr_code_size = intval($ticket_template['metaObj']['wcTicketQRSize']);
		} else {
			if (SASO_EVENTTICKETS::issetRPara('testDesigner')) {
				$width = $this->MAIN->getOptions()->getOptionValue("wcTicketSizeWidthTest", 0);
				$height = $this->MAIN->getOptions()->getOptionValue("wcTicketSizeHeightTest", 0);
				$qr_code_size = intval($this->MAIN->getOptions()->getOptionValue("wcTicketQRSizeTest", 0));
			} else {
				$width = $this->MAIN->getOptions()->getOptionValue("wcTicketSizeWidth", 0);
				$height = $this->MAIN->getOptions()->getOptionValue("wcTicketSizeHeight", 0);
				$qr_code_size = intval($this->MAIN->getOptions()->getOptionValue("wcTicketQRSize", 0));
			}
		}

        $width = $width > 0 ? $width : 210;
        $height = $height > 0 ? $height : 297;
		$pdf->setSize($width, $height);

		if ($qr_code_size > 0) {
			$pdf->setQRParams(['size'=>['width'=>$qr_code_size, 'height'=>$qr_code_size]]);
		}

		$pdf->setFilemode($filemode);
		// Order-less tickets have no order id — the list id takes its place
		// in the filename so PDFs stay uniquely named and sortable.
		$order_id_for_filename = $order != null ? $order->get_id() : intval($codeObj['list_id'] ?? 0);
		if ($pdf->getFilemode() == "F") {
			// getWritableTempDir() throws when no directory is writable, so a
			// broken path can no longer reach the merge step unnoticed.
			$dirname = $this->MAIN->getCore()->getWritableTempDir();
			$filename = "ticket_".$order_id_for_filename."_".$ticket_id.".pdf";
			$pdf->setFilepath($dirname);
		} else {
			$filename = "ticket_".$order_id_for_filename."_".$ticket_id.".pdf";
		}
		$pdf->setFilename($filename);

		$wcTicketTicketBanner = $this->MAIN->getAdmin()->getOptionValue('wcTicketTicketBanner');
		$wcTicketTicketBanner = apply_filters( $this->MAIN->_add_filter_prefix.'wcTicketTicketBanner', $wcTicketTicketBanner, $product_id);
		if (!empty($wcTicketTicketBanner) && intval($wcTicketTicketBanner) > 0) {
			//$option_wcTicketTicketBanner = $this->MAIN->getOptions()->getOption('wcTicketTicketBanner');
			$mediaData = SASO_EVENTTICKETS::getMediaData($wcTicketTicketBanner);
			/*$width = "600";
			if (isset($option_wcTicketTicketBanner['additional']) && isset($option_wcTicketTicketBanner['additional']['min']) && isset($option_wcTicketTicketBanner['additional']['min']['width'])) {
				$width = $option_wcTicketTicketBanner['additional']['min']['width'];
			}*/
			//if (!empty($mediaData['location']) && file_exists($mediaData['location'])) {
			$has_banner = false;
			if ($this->MAIN->getOptions()->isOptionCheckboxActive('wcTicketCompatibilityUseURL')) {
				if (!empty($mediaData['url'])) {
					$pdf->addPart('<div style="text-align:center;"><img src="'.$mediaData['url'].'"></div>');
					$has_banner = true;
				}
			} else {
				if (!empty($mediaData['for_pdf'])) {
					$pdf->addPart('<div style="text-align:center;"><img src="'.$mediaData['for_pdf'].'"></div>');
					$has_banner = true;
				}
			}
			if ($has_banner && isset($mediaData['meta']) && isset($mediaData['meta']['height']) && floatval($mediaData['meta']['height']) > 0) {
				$dpiY = 96;
				if (function_exists("getimagesize")) {
					$imageInfo = getimagesize($mediaData['location']);
					// DPI-Werte aus den EXIF-Daten extrahieren
					$dpiY = isset($imageInfo['dpi_y']) ? $imageInfo['dpi_y'] : $dpiY;
				}
				$units = $pdf->convertPixelIntoMm($mediaData['meta']['height'] + 10, $dpiY);
				$pdf->setQRParams(['pos'=>['y'=>$units]]);
			}
		}

		/* old approach
		$pdf->addPart('<h1 style="font-size:20pt;text-align:center;">'.htmlentities($this->MAIN->getAdmin()->getOptionValue("wcTicketHeading")).'</h1>');
		$pdf->addPart('{QRCODE_INLINE}');
		$pdf->addPart("<style>h4{font-size:16pt;} table.ticket_content_upper {width:14cm;padding-top:10pt;} table.ticket_content_upper td {height:5cm;}</style>".$html);
		$pdf->addPart('<br><br><p style="text-align:center;">'.$ticket_id.'</p>');
		*/

		if (strpos(" ".$html,"{QRCODE_INLINE}") > 0 || strpos(" ".$html,"{QRCODE}") > 0) {
		} else {
			$pdf->addPart('{QRCODE}');
		}

		$pdf->addPart($html);

		$wcTicketDontDisplayBlogName = $this->MAIN->getOptions()->isOptionCheckboxActive('wcTicketDontDisplayBlogName');
		if (!$wcTicketDontDisplayBlogName) {
			$pdf->addPart('<br><br><div style="text-align:center;font-size:10pt;"><b>'.wp_kses_post(get_bloginfo("name")).'</b></div>');
		}
		$wcTicketDontDisplayBlogDesc = $this->MAIN->getOptions()->isOptionCheckboxActive('wcTicketDontDisplayBlogDesc');
		if (!$wcTicketDontDisplayBlogDesc) {
			if ($wcTicketDontDisplayBlogName) $pdf->addPart('<br>');
			$pdf->addPart('<div style="text-align:center;font-size:10pt;">'.wp_kses_post(get_bloginfo("description")).'</div>');
		}
		if (!$this->MAIN->getOptions()->isOptionCheckboxActive('wcTicketDontDisplayBlogURL')) {
			$pdf->addPart('<br><div style="text-align:center;font-size:10pt;">'.site_url().'</div>');
		}

		$wcTicketTicketLogo = $this->MAIN->getAdmin()->getOptionValue('wcTicketTicketLogo');
		$wcTicketTicketLogo = apply_filters( $this->MAIN->_add_filter_prefix.'wcTicketTicketLogo', $wcTicketTicketLogo, $product_id);
		if (!empty($wcTicketTicketLogo) && intval($wcTicketTicketLogo) >0) {
			$option_wcTicketTicketLogo = $this->MAIN->getOptions()->getOption('wcTicketTicketLogo');
			$mediaData = SASO_EVENTTICKETS::getMediaData($wcTicketTicketLogo);
			$width = "200";
			if (isset($option_wcTicketTicketLogo['additional']) && isset($option_wcTicketTicketLogo['additional']['max']) && isset($option_wcTicketTicketLogo['additional']['max']['width'])) {
				$width = $option_wcTicketTicketLogo['additional']['max']['width'];
			}
			//if (!empty($mediaData['location']) && file_exists($mediaData['location'])) {
			if ($this->MAIN->getOptions()->isOptionCheckboxActive('wcTicketCompatibilityUseURL')) {
				if (!empty($mediaData['url'])) {
					$pdf->addPart('<br><br><p style="text-align:center;"><img width="'.$width.'" src="'.$mediaData['url'].'"></p>');
				}
			} else {
				if (!empty($mediaData['for_pdf'])) {
					$pdf->addPart('<br><br><p style="text-align:center;"><img width="'.$width.'" src="'.$mediaData['for_pdf'].'"></p>');
				}
			}
		}
		$brandingHidePluginBannerText = $this->MAIN->getOptions()->isOptionCheckboxActive('brandingHidePluginBannerText');
		if ($brandingHidePluginBannerText == false) {
			$pdf->addPart('<br><p style="text-align:center;font-size:6pt;">"Event Tickets With Ticket Scanner Plugin" for Wordpress</p>');
		}

		$wcTicketTicketBG = $this->MAIN->getAdmin()->getOptionValue('wcTicketTicketBG');
		$wcTicketTicketBG = apply_filters( $this->MAIN->_add_filter_prefix.'wcTicketTicketBG', $wcTicketTicketBG, $product_id);
		if (!empty($wcTicketTicketBG) && intval($wcTicketTicketBG) >0) {
			$mediaData = SASO_EVENTTICKETS::getMediaData($wcTicketTicketBG);
			if ($this->MAIN->getOptions()->isOptionCheckboxActive('wcTicketCompatibilityUseURL')) {
				if (!empty($mediaData['url'])) {
					$pdf->setBackgroundImage($mediaData['url']);
				}
			} else {
				if (!empty($mediaData['for_pdf'])) {
					$pdf->setBackgroundImage($mediaData['for_pdf']);
				}
			}
		}

		// Background color (as fallback when no image or to fill gaps)
		$bgColorOption = SASO_EVENTTICKETS::issetRPara('testDesigner')
			? 'wcTicketPDFBackgroundColorTest'
			: 'wcTicketPDFBackgroundColor';
		$wcTicketPDFBackgroundColor = $this->MAIN->getOptions()->getOptionValue($bgColorOption);
		if (!empty($wcTicketPDFBackgroundColor)) {
			$pdf->setBackgroundColor($wcTicketPDFBackgroundColor);
		}

		$wcTicketTicketAttachPDFOnTicket = $this->MAIN->getAdmin()->getOptionValue('wcTicketTicketAttachPDFOnTicket');
		if (!empty($wcTicketTicketAttachPDFOnTicket)) {
			$mediaData = SASO_EVENTTICKETS::getMediaData($wcTicketTicketAttachPDFOnTicket);
			if (!empty($mediaData['location']) && file_exists($mediaData['location'])) {
				$pdf->setAdditionalPDFsToAttachThem([$mediaData['location']]);
			}
		}

		$qrCodeContent = $this->MAIN->getCore()->getQRCodeContent($codeObj);
		$qrTicketPDFPadding = intval($this->MAIN->getOptions()->getOptionValue('qrTicketPDFPadding'));
		$pdf->setQRCodeContent(["text"=>$qrCodeContent, "style"=>["vpadding"=>$qrTicketPDFPadding, "hpadding"=>$qrTicketPDFPadding]]);

		ob_end_clean();
		} finally {
			while (ob_get_level() > $etObLevel) {
				ob_end_clean();
			}
		}

		try {
			$pdf->render();
		} catch(Exception $e) {}
		if ($pdf->getFilemode() == "F") {
			$fullFilePath = $pdf->getFullFilePath();
			// Verify the render actually produced a file - returning a path to a
			// missing file made WooCommerce send the email without the ticket.
			if (!is_readable($fullFilePath) || filesize($fullFilePath) === 0) {
				throw new Exception("#8024 ".esc_html__("The ticket PDF could not be written to the temporary directory.", 'event-tickets-with-ticket-scanner')." (".esc_html($fullFilePath).")");
			}
			return $fullFilePath;
		} else {
			die("PDF render not possible. Please remove HTML tags from the product description and ticket info with the product detail view.");
		}
	}

	public function displayDayChooserDateAsString($codeObj, $withTime=false) {
		if ($codeObj == null) return "";

		// check of product is day chooser
		$codeObj = $this->MAIN->getCore()->setMetaObj($codeObj);
		$metaObj = $codeObj['metaObj'];
		$is_daychooser = intval($metaObj["wc_ticket"]["is_daychooser"]);
		if ($is_daychooser != 1) return "";

		$day_per_ticket = $metaObj["wc_ticket"]["day_per_ticket"];
		if (empty($day_per_ticket)) return "";

		$date_string = "";

		if ($withTime) {
			$format = $this->MAIN->getOptions()->getOptionDateTimeFormat();

			// get time from product
			$product_id = intval($metaObj['woocommerce']['product_id']);
			if ($product_id > 0) {
				$ticket_times = $this->getCalcDateStringAllowedRedeemFromCorrectProduct($product_id, $codeObj);
				if ($ticket_times['is_start_time_set']) {
					$time_str = $day_per_ticket." ".$ticket_times['ticket_start_time'];
					// Use date_i18n with gmt=true - input is already in local time, gmt=true prevents timezone conversion but translates month/day names
					$date_string = date_i18n($format, strtotime($time_str), true);
				}
			}
		}

		if (empty($date_string)) {
			// format day_per_ticket - use date_i18n with gmt=true to translate month/day names without timezone conversion
			$date_format = $this->MAIN->getOptions()->getOptionDateFormat();
			$date_string = date_i18n($date_format, strtotime($day_per_ticket), true);
		}

		return $date_string;
	}

	public function displayTicketDateAsString($product_id, $date_format="Y/m/d", $time_format="H:i", $codeObj = null) {
		$product_id = intval($product_id);
		if ($product_id <= 0) throw new Exception("#8021 ".esc_html__("Product ID not valid for ticket date string", 'event-tickets-with-ticket-scanner'));

		$ticket_times = $this->calcDateStringAllowedRedeemFrom($product_id, $codeObj);
		$ticket_start_date = $ticket_times['ticket_start_date'];
		$ticket_start_time = $ticket_times['ticket_start_time'];
		$ticket_end_date = $ticket_times['ticket_end_date'];
		$ticket_end_time = $ticket_times['ticket_end_time'];
		$is_daychooser = $ticket_times['is_daychooser'];
		$is_date_set = $ticket_times['is_date_set'];
		$is_end_date_set = $ticket_times['is_end_date_set'];
		$is_end_time_set = $ticket_times['is_end_time_set'];
		$is_start_time_set = $ticket_times['is_start_time_set'];
		$ret = "";

		// not start day and time set
		// then only display what is set
		// to avoid something like " - 2024-12-12 14:00"
		// or "2024-12-12 14:00 - "
		// or " - 14:00"
		// or "2024-12-12 - "
		// or " - 2024-12-12"

		// Use date_i18n with gmt=true - input is already in local time, gmt=true prevents timezone conversion but translates month/day names
		if ($is_date_set) {
			$ret .= date_i18n($date_format." ".$time_format, strtotime($ticket_start_date." ".$ticket_start_time), true);
		} else if (!empty($ticket_start_date)) {
			$ret .= date_i18n($date_format, strtotime($ticket_start_date), true);
		} else if ($is_start_time_set) {
			$ret .= date_i18n($time_format, strtotime($ticket_start_time), true);
		}
		// Ein fehlendes Enddatum wird intern mit dem Startdatum aufgefuellt, damit
		// das Ticket bis 23:59 des Eventtags gilt (calcDateStringAllowedRedeemFrom).
		// Fuer die ANZEIGE ist dieser Fuellwert keine Eingabe: wird er wie eine
		// behandelt, steht bei einer eintaegigen Veranstaltung der Tag zweimal auf
		// dem Ticket (#014841). Massgeblich ist deshalb is_end_date_set, nicht der
		// gefuellte Wert. Die Klammern sind ebenfalls Absicht: ohne sie band das
		// UND staerker als das ODER, und eine reine Endzeit ohne Startangabe
		// begann mit einem fuehrenden " - ".
		if (!empty($ret) && ($is_end_date_set || $is_end_time_set)) $ret .= " - ";
		if ($is_end_date_set && $is_end_time_set) {
			$ret .= date_i18n($date_format." ".$time_format, strtotime($ticket_end_date." ".$ticket_end_time), true);
		} else if ($is_end_date_set) {
			$ret .= date_i18n($date_format, strtotime($ticket_end_date), true);
		} else if ($is_end_time_set) {
			$ret .= date_i18n($time_format, strtotime($ticket_end_time), true);
		}

		return $ret;
	}

	public function getOrderItem($order, $metaObj) {
		$order_item = null;
		if (!is_object($order) || !method_exists($order, 'get_items')) {
			return $order_item; // no order (deleted, or a ticket that never had one)
		}
		foreach ( $order->get_items() as $item_id => $item ) {
			if ($metaObj['woocommerce']['item_id'] == $item_id) {
				$order_item = $item;
				break;
			}
		}
		return $order_item;
	}

	private function getOrderTicketsInfos($order_id, $my_idcode) {
		$order_id = intval($order_id);
		$order = wc_get_order($order_id);
		if ($order == null) return "Wrong ticket code id";
		$idcode = $order->get_meta('_saso_eventtickets_order_idcode');
		if (empty($idcode) || $idcode != $my_idcode) return "Wrong ticket code";

		$option_displayDateTimeFormat = $this->MAIN->getOptions()->getOptionDateTimeFormat();
		$products = []; // to have the single items listed on the order view
		$ticket_infos = [];
		$tickets = $this->MAIN->getWC()->getTicketsFromOrder($order);
		if (count($tickets) > 0) {
			set_time_limit(0);
			$this->setOrder($order);

			$wcTicketHideDateOnPDF = $this->MAIN->getOptions()->isOptionCheckboxActive('wcTicketHideDateOnPDF');

			foreach($tickets as $key => $obj) {
				$codes = [];
				if (!empty($obj['codes'])) {
					$codes = explode(",", $obj['codes']);
				}
				foreach($codes as $code) {
					try {
						$codeObj = $this->MAIN->getCore()->retrieveCodeByCode($code);
					} catch (Exception $e) {
						continue;
					}
					$codeObj = $this->MAIN->getCore()->setMetaObj($codeObj);
					$metaObj = $codeObj['metaObj'];

					$order_item = $this->getOrderItem($order, $metaObj);
					if ($order_item == null) throw new Exception("#8004 Order not found");
					$product = $order_item->get_product();
					$is_variation = ($product && $product->get_type() == "variation") ? true : false;
					$product_parent = $product;
					$product_parent_id = $product->get_parent_id();

					if ($is_variation && $product_parent_id > 0) {
						$product_parent = $this->get_product( $product_parent_id );
					}

					$product_original = $product;
					$product_parent_original = $product_parent;

					$product_original_id = $this->getWPMLProductId($product->get_id());
					$product_parent_original_id = $this->getWPMLProductId($product_parent_id);
					if ($product_original_id != $product->get_id()) {
						$product_original = $this->get_product($product_original_id);
					}
					if ($product_parent_original_id > 0 && $product_parent_original_id != $product_parent->get_id()) {
						$product_parent_original = $this->get_product($product_parent_original_id);
					}

					$saso_eventtickets_is_date_for_all_variants = true;
					if ($is_variation && $product_parent_id > 0) {
						$saso_eventtickets_is_date_for_all_variants = get_post_meta( $product_parent_original->get_id(), 'saso_eventtickets_is_date_for_all_variants', true ) == "yes" ? true : false;
					}

					$this->isProductAllowedByAuthToken([$product->get_id()]);

					$tmp_product = $product_parent;
					if (!$saso_eventtickets_is_date_for_all_variants) $tmp_product = $product; // unter Umständen die Variante
					$ticket_start_date = trim(get_post_meta( $tmp_product->get_id(), 'saso_eventtickets_ticket_start_date', true ));
					$ticket_start_time = trim(get_post_meta( $tmp_product->get_id(), 'saso_eventtickets_ticket_start_time', true ));
					if (empty($ticket_start_date) && !empty($ticket_start_time)) {
						$ticket_start_date = wp_date("Y-m-d");
					}

					$ticket_id = $this->MAIN->getCore()->getTicketId($codeObj, $metaObj);
					$qrCodeContent = $this->MAIN->getCore()->getQRCodeContent($codeObj, $metaObj);

					$ticketObj = [];
					$ticketObj['ticket_id'] = $ticket_id;
					$ticketObj['product_id'] = $product->get_id();
					$ticketObj['product_parent_id'] = $product_parent->get_id();
					$ticketObj['qrcode_content'] = $qrCodeContent;
					$ticketObj['code_public'] = $metaObj["wc_ticket"]["_public_ticket_id"];
					$ticketObj['code'] = $codeObj['code'];
					$ticketObj['code_display'] = $codeObj['code_display'];
					$ticketObj['product_name'] = esc_html($product_parent->get_Title());
					$ticketObj['product_name_variant'] = "";
					if ($is_variation && $this->MAIN->getOptions()->isOptionCheckboxActive('wcTicketPDFDisplayVariantName') && count($product->get_attributes()) > 0) {
						foreach($product->get_attributes() as $k => $v){
							$ticketObj['product_name_variant'] .= $v." ";
						}
					}
					$location = trim(get_post_meta( $product_parent_original->get_id(), 'saso_eventtickets_event_location', true ));
					$ticketObj['location'] = $location == "" ? "" : wp_kses_post($this->MAIN->getAdmin()->getOptionValue("wcTicketTransLocation"))." <b>".wp_kses_post($location)."</b>";
					$ticketObj['ticket_date'] = "";
					if ($wcTicketHideDateOnPDF == false && !empty($ticket_start_date)) {
						$ticketObj['ticket_date'] = $this->displayTicketDateAsString($tmp_product->get_id(), $this->MAIN->getOptions()->getOptionDateFormat(), $this->MAIN->getOptions()->getOptionTimeFormat(), $codeObj);
					}
					$ticketObj['name_per_ticket'] = "";
					if (!empty($metaObj['wc_ticket']['name_per_ticket'])) {
						$order_quantity = $order_item->get_quantity();
						$ticket_pos = "";
						if ($order_quantity > 1) {
							// ermittel ticket pos
							$codes = explode(",", $order_item->get_meta('_saso_eventtickets_product_code', true));
							$ticket_pos = $this->ermittelCodePosition($codeObj['code_display'], $codes);
						}
						$_vid2 = $is_variation ? $product_original->get_id() : 0;
						$label = esc_attr($this->getLabelNamePerTicket($product_parent_original->get_id(), $_vid2));
						$ticketObj['name_per_ticket'] = str_replace("{count}", $ticket_pos, $label)." ".esc_attr($metaObj['wc_ticket']['name_per_ticket']);
					}
					$ticketObj['value_per_ticket'] = "";
					if (!empty($metaObj['wc_ticket']['value_per_ticket'])) {
						$order_quantity = $order_item->get_quantity();
						$ticket_pos = "";
						if ($order_quantity > 1) {
							$codes = explode(",", $order_item->get_meta('_saso_eventtickets_product_code', true));
							$ticket_pos = $this->ermittelCodePosition($codeObj['code_display'], $codes);
						}
						$_vid2 = $is_variation ? $product_original->get_id() : 0;
						$label = esc_attr($this->getLabelValuePerTicket($product_parent_original->get_id(), $_vid2));
						$ticketObj['value_per_ticket'] = str_replace("{count}", $ticket_pos, $label)." ".esc_attr($metaObj['wc_ticket']['value_per_ticket']);
					}

					// Seat information
					$ticketObj['seat_label'] = !empty($metaObj['wc_ticket']['seat_label']) ? esc_html($metaObj['wc_ticket']['seat_label']) : '';
					$ticketObj['seat_category'] = !empty($metaObj['wc_ticket']['seat_category']) ? esc_html($metaObj['wc_ticket']['seat_category']) : '';
					$ticketObj['seat_id'] = !empty($metaObj['wc_ticket']['seat_id']) ? intval($metaObj['wc_ticket']['seat_id']) : 0;
					$ticketObj['seating_plan_id'] = 0;
					$ticketObj['seating_plan_name'] = '';
					$hidePlanInScanner = $this->MAIN->getOptions()->isOptionCheckboxActive('seatingHidePlanNameInScanner');
					if ($ticketObj['seat_id'] > 0 && !$hidePlanInScanner) {
						$planId = $this->MAIN->getSeating()->getSeatManager()->getSeatingPlanIdForSeatId($ticketObj['seat_id']);
						if ($planId) {
							$ticketObj['seating_plan_id'] = intval($planId);
							$plan = $this->MAIN->getSeating()->getPlanManager()->getById($planId);
							if ($plan) {
								$ticketObj['seating_plan_name'] = esc_html($plan['name']);
							}
						}
					}

					$ticket_infos[] = $ticketObj;

					$products[$product->get_id()] = [
						"product_id"=>$product->get_id(),
						"product_parent_id"=>$product_parent->get_id(),
						"product_id_original"=>$product_original->get_id(),
						"product_parent_original_id"=>$product_parent_original->get_id(),
						"product_name"=>$ticketObj['product_name'],
						"product_name_variant"=>$ticketObj['product_name_variant'],
					];
				}
			}
		}

		$order_code = $this->getParts(trim(SASO_EVENTTICKETS::getRequestPara('code', $def='')))["foundcode"];
		$qrcode_content = $order_code;
		if ($this->MAIN->getOptions()->isOptionCheckboxActive('ticketQRUseURLToTicketScanner')) {
			$qrcode_content = $this->MAIN->getCore()->getTicketScannerURL($order_code);
		}
		$order_infos = [
				"id"=>$order_id,
				"is_order_ticket"=>true, // for the ticket scanner to recognize the answer
				"code"=>$order_code,
				"qrcode_content"=>$qrcode_content,
				"option_displayDateTimeFormat"=>$option_displayDateTimeFormat,
				"date_created"=>wp_date($option_displayDateTimeFormat, strtotime($order->get_date_created())),
				"date_paid"=> $order->get_date_paid() != null ? wp_date($option_displayDateTimeFormat, strtotime($order->get_date_paid())) : "-",
				"date_completed"=>$order->get_date_completed() != null ? wp_date($option_displayDateTimeFormat, strtotime($order->get_date_completed())) : "-",
				"total"=>$order->get_formatted_order_total(),
				"customer_id"=>$order->get_customer_id(),
				"billing_name"=>$order->get_formatted_billing_full_name(),
				"products"=>array_values($products)
			];

		$ret = ["order"=>$order, "order_infos"=>$order_infos, "ticket_infos"=>$ticket_infos];
		$ret = apply_filters( $this->MAIN->_add_filter_prefix.'ticket_getOrderTicketsInfos', $ret );
		return $ret;
	}

	private function outputOrderTicketsInfos() {
		$parts = $this->getParts();
		if (count($parts) < 3) return "WRONG CODE";

		// Die Beleg-Seite traegt den Idcode im URL. Sie darf nicht indexiert
		// werden — ein Crawler, der sie im Index fuehrt, legt den Zugangsschlüssel
		// des Bestellbelegs offen. Ticket #015967 (Crawler-URL, HTTP 500).
		if (!headers_sent()) {
			header('X-Robots-Tag: noindex, nofollow');
		}

		wp_enqueue_style("wp-jquery-ui-dialog");

		wp_enqueue_script(
            'ajax_script_order_ticket',
            plugins_url("order_details.js?_v=".$this->MAIN->getPluginVersion(), __FILE__),
            array('jquery', 'jquery-ui-dialog', 'wp-i18n')
        );
		wp_set_script_translations('ajax_script_order_ticket', 'event-tickets-with-ticket-scanner', __DIR__.'/languages');

		$infos = $this->getOrderTicketsInfos($parts['order_id'], $parts['code']);
		// getOrderTicketsInfos() liefert einen TEXT zurueck, wenn die Bestellung
		// nicht (mehr) existiert ("Wrong ticket code id") oder der Idcode nicht
		// passt ("Wrong ticket code"). Der Aufrufer griff ungeprueft auf
		// $infos["order"] zu -> PHP Fatal (Cannot access offset of type string on
		// string) -> HTTP 500. Ticket #015967: 12 Fatals am 23./25.12.2026.
		if (!is_array($infos) || !isset($infos["order"])) {
			// The exception message is escaped by the handler when it is
			// written to the output, so it must NOT be escaped here.
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- escaped on output
			throw new Exception(is_string($infos) ? $infos : __('Wrong ticket code', 'event-tickets-with-ticket-scanner'));
		}
		$order = $infos["order"];

		$this->setOrderStatusAfterViewOperation($order);

		$order_infos = $infos["order_infos"];
		$ticket_infos = $infos["ticket_infos"];

		if ($this->MAIN->getOptions()->isOptionCheckboxActive('wcTicketDisplayDownloadAllTicketsPDFButtonOnOrderdetail')) {
			$url = $this->MAIN->getCore()->getOrderTicketsURL($order);
			$dlnbtnlabel = $this->MAIN->getOptions()->getOptionValue('wcTicketLabelPDFDownload');
			$dlnbtnlabelHeading = $this->MAIN->getOptions()->getOptionValue('wcTicketLabelPDFDownloadHeading');
			$order_infos["wcTicketDisplayDownloadAllTicketsPDFButtonOnOrderdetail"] = 1;
			$order_infos["wcTicketLabelPDFDownloadHeading"] = esc_html($dlnbtnlabelHeading);
			$order_infos["url_order_tickets"] = esc_url($url);
			$order_infos["wcTicketLabelPDFDownload"] = esc_html($dlnbtnlabel);
		}

		echo '<div id="'.esc_attr($this->MAIN->getPrefix()).'_order_detail_area"></div>';
		echo "\n<script>\n";
		echo 'let sasoEventtickets_order_detail_data = {"order":{},"tickets":[]};'."\n";
		// Security (CVE-2026-157975): the order/ticket blobs carry request-derived
		// values (e.g. the scanned "code"). Without JSON_HEX_* a payload containing
		// "<" closes the inline <script> block, which is a stored/reflected XSS
		// sink. JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT escapes
		// <, >, &, ' and " inside the JSON string values, so the JSON stays
		// syntactically valid and can never break out of the script element.
		$json_flags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
		echo 'sasoEventtickets_order_detail_data.order = '.json_encode($order_infos, $json_flags).';';
		echo 'sasoEventtickets_order_detail_data.tickets = '.json_encode($ticket_infos, $json_flags).';';
		echo 'sasoEventtickets_order_detail_data.system = '.json_encode(["base_url"=>plugin_dir_url(__FILE__), "divPrefix"=>$this->MAIN->getPrefix()], $json_flags).';';
		echo '</script>';
	}

	private function outputTicketInfo($forPDFOutput=false) {
		$codeObj = $this->getCodeObj();
		$codeObj = $this->MAIN->getCore()->setMetaObj($codeObj);
		$metaObj = $codeObj['metaObj'];

		// Map the stored product_id through getWPMLProductId() so that the
		// premium template filter resolves against the original product in
		// multilingual setups (WPML, Polylang, TranslatePress, Weglot, …) and
		// leftover translation hooks. Mirrors the mapping in outputPDF()
		// and the other render paths (frontend list, AJAX code-gen, variation
		// setup, calcDateString, Twig setup). Defensive: skip the assignment
		// when the wpml_object_id hook returns 0 / empty / non-numeric so a
		// broken mapping does not propagate an invalid id.
		//
		// Note: $codeObj is a value-copy of $this->codeObj (PHP arrays are
		// copy-on-write), so the mutation below only lands on $this->codeObj
		// when we re-store it via setCodeObj(). Without that re-store, any
		// later codeObj lookup in this request would still see the un-mapped
		// value.
		if ( isset($codeObj['metaObj']['woocommerce']['product_id']) ) {
			$stored_product_id = intval( $codeObj['metaObj']['woocommerce']['product_id'] );
			$mapped_product_id  = intval( $this->MAIN->getTicketHandler()->getWPMLProductId( $stored_product_id ) );
			if ( $mapped_product_id > 0 ) {
				$codeObj['metaObj']['woocommerce']['product_id'] = $mapped_product_id;
				$metaObj = $codeObj['metaObj'];
				$this->setCodeObj( $codeObj );
			}
		}

		if ($forPDFOutput == false) {
			do_action( $this->MAIN->_do_action_prefix.'trackIPForTicketView', $codeObj );
		}

		$display_the_ticket = apply_filters( $this->MAIN->_do_action_prefix.'ticket_outputTicketInfo', true, $codeObj, $forPDFOutput );
		do_action( $this->MAIN->_do_action_prefix.'ticket_outputTicketInfo_pre', $display_the_ticket, $codeObj, $forPDFOutput );

		if ($display_the_ticket) {
			$ticketDesigner = $this->MAIN->getTicketDesignerHandler();

			// !!! nonce test is not working, because this function is also called from the other methods
			//if (SASO_EVENTTICKETS::issetRPara('testDesigner') && current_user_can( 'manage_options' ) ) {
			//$a = SASO_EVENTTICKETS::getRequestPara('nonce');
			//$b = $this->MAIN->_js_nonce;

			//$is_nonce_check_ok = wp_verify_nonce(SASO_EVENTTICKETS::getRequestPara('nonce'), $this->MAIN->_js_nonce);
			//if (SASO_EVENTTICKETS::issetRPara('testDesigner') && $this->MAIN->isUserAllowedToAccessAdminArea() ) {
			//if (SASO_EVENTTICKETS::issetRPara('testDesigner') && $is_nonce_check_ok ) {

			$template = "";
			$ticket_template = apply_filters( $this->MAIN->_add_filter_prefix.'ticket_outputTicketInfo_template', null, $codeObj );
			if ($ticket_template != null) {
				$template = $ticket_template['template'];
			}
			// Security (26.11.2026, Security-Sweep): the admin preview mode was
			// reachable for every visitor who added ?testDesigner=1 to the
			// ticket URL — the capability/nonce checks were commented out
			// ("nonce test is not working, because this function is also
			// called from the other methods"). The nonce cannot be verified
			// here, but the capability can: the preview is an admin feature
			// and must not be switchable from the outside.
			$isDesignerTestMode = SASO_EVENTTICKETS::issetRPara('testDesigner')
				&& current_user_can('manage_options');
			if ($isDesignerTestMode ) {
				if (empty($template)) {
					$template = $this->MAIN->getAdmin()->getOptionValue("wcTicketDesignerTemplateTest");
				}
			} else {
				if ($this->MAIN->getOptions()->isOptionCheckboxActive('wcTicketTemplateUseDefault') == false) {
					if (empty($template)) {
						$template = $this->MAIN->getAdmin()->getOptionValue("wcTicketDesignerTemplate");
					}
				}
			}
			$ticketDesigner->setTemplate($template);
			echo $ticketDesigner->renderHTML($codeObj, $forPDFOutput); // phpcs:ignore WordPress.Security.EscapeOutput -- admin-authored ticket-designer template markup

			// buttons
			$vars = $ticketDesigner->getVariables();
			$ticket_times = $this->calcDateStringAllowedRedeemFrom($vars["PRODUCT"]->get_id(), $codeObj);
			if ($vars["forPDFOutput"] == false) {
				$is_expired = $this->MAIN->getCore()->checkCodeExpired($codeObj);
				if (!empty($vars["METAOBJ"]["wc_ticket"]["redeemed_date"])) {
					$redeem_counter = count($vars["METAOBJ"]["wc_ticket"]["stats_redeemed"]);
					$redeem_max = intval(get_post_meta( $vars["PRODUCT_PARENT"]->get_id(), 'saso_eventtickets_ticket_max_redeem_amount', true ));
					$color = "red";
					if ($redeem_max == 0) { // unlimited
						$color = "green";
					} elseif ($redeem_max > 1 && $redeem_counter <= $redeem_max) {
						$color = "green";
					}
					echo '<center>';
					echo '<h4 style="color:'.esc_attr($color).';">'.wp_kses_post($vars["OPTIONS"]["wcTicketTransTicketRedeemed"]).'</h4>';
					// Use date_i18n with gmt=true - redeemed_date is stored in local time, gmt=true prevents timezone conversion but translates month/day names
				echo wp_kses_post($vars["OPTIONS"]["wcTicketTransRedeemDate"]).' '.esc_html(date_i18n($vars["TICKET"]["date_time_format"], strtotime($vars["METAOBJ"]["wc_ticket"]["redeemed_date"]), true));
					if ($is_expired == false && $vars["isScanner"] == false && $ticket_times['ticket_end_date_timestamp'] > $ticket_times['server_time_timestamp']) {
						echo '<h5 style="font-weight:bold;color:green;">'.wp_kses_post($vars["OPTIONS"]["wcTicketTransTicketValid"]).'</h5>';
						echo '<form method="get"><input type="hidden" name="code" value="'.esc_attr($metaObj["wc_ticket"]["_public_ticket_id"]).'"><input type="submit" value="'.esc_attr($vars["OPTIONS"]["wcTicketTransRefreshPage"]).'"></form>';
					}
					echo '</center>';
				}
				if ($vars["isScanner"] == false) {
					if ($vars["OPTIONS"]["wcTicketShowRedeemBtnOnTicket"] == true) {
						$display_button = true;
						if ($is_expired) {
							$display_button = false;
							echo ' <center><h4 style="color:red;">'.wp_kses_post($vars["OPTIONS"]["wcTicketTransTicketExpired"]).'</h4></center>';
						} elseif ($ticket_times['is_date_set'] == true && $ticket_times['ticket_end_date_timestamp'] < $ticket_times['server_time_timestamp']) {
							$display_button = false;
							echo ' <center><h4 style="color:red;">'.wp_kses_post($vars["OPTIONS"]["wcTicketTransTicketNotValidToLate"]).'</h4></center>';
						} elseif ($ticket_times['is_date_set'] == true && $ticket_times['redeem_allowed_from_timestamp'] > $ticket_times['server_time_timestamp']) {
							$display_button = false;
							echo ' <center><h4 style="color:red;">'.wp_kses_post($vars["OPTIONS"]["wcTicketTransTicketNotValidToEarly"]).'</h4></center>';
						}
						if ($display_button) {
								echo '
								<script>
									function redeem_ticket() {
									if (confirm("'.esc_js($vars["OPTIONS"]["wcTicketTransRedeemQuestion"]).'")) {
										return true;
									}
									return false;
								}
								</script>
								<div style="margin-top:30px;margin-bottom:30px;text-align:center;">
									<form onsubmit="return redeem_ticket()" method="post">
										<input type="hidden" name="action" value="redeem">
										<input type="submit" class="button-primary" value="'.wp_kses_post($vars["OPTIONS"]["wcTicketTransBtnRedeemTicket"]).'">
									</form>
								</div>';
						}
					}
				}
				if (SASO_EVENTTICKETS::issetRPara('displaytime')) {
					echo '<p>Server time: '.esc_html(wp_date("Y-m-d H:i")).'</p>';
					print_r($ticket_times);
				}
				if ($vars["OPTIONS"]["wcTicketDontDisplayPDFButtonOnDetail"] == false ||  $vars["OPTIONS"]["wcTicketLabelICSDownload"] == false || $vars["OPTIONS"]["wcTicketBadgeDisplayButtonOnDetail"]) {
					echo '<p style="text-align:center;">';
					if ($vars["OPTIONS"]["wcTicketDontDisplayPDFButtonOnDetail"] == false) {
						echo '<a class="button button-primary" target="_blank" href="'.esc_url($vars["METAOBJ"]["wc_ticket"]["_url"]).'?pdf">'.wp_kses_post($vars["OPTIONS"]["wcTicketLabelPDFDownload"]).'</a> ';
					}
					if ($vars["OPTIONS"]["wcTicketDontDisplayICSButtonOnDetail"] == false) {
						echo '<a class="button button-primary" target="_blank" href="'.esc_url($vars["METAOBJ"]["wc_ticket"]["_url"]).'?ics">'.wp_kses_post($vars["OPTIONS"]["wcTicketLabelICSDownload"]).'</a> ';
					}
					if ($vars["OPTIONS"]["wcTicketBadgeDisplayButtonOnDetail"] == true) {
						echo '<a class="button button-primary" target="_blank" href="'.esc_url($vars["METAOBJ"]["wc_ticket"]["_url"]).'?badge">'.wp_kses_post($vars["OPTIONS"]["wcTicketBadgeLabelDownload"]).'</a>';
					}
					echo '</p>';
				}
			}
		}

		do_action( $this->MAIN->_do_action_prefix.'ticket_outputTicketInfo_after', $codeObj, $forPDFOutput );
	}

	/**
	 * welche position in den erstellten tickets für das order item hat der code
	 * @param $codes array mit den codes
	 */
	public function ermittelCodePosition($code, $codes) {
		$pos = array_search($code, $codes);
		if ($pos === false) return 1;
		return $pos + 1;
	}

	public function getMaxRedeemAmountOfTicket($codeObj) {
		$codeObj = $this->MAIN->getCore()->setMetaObj($codeObj);
		$metaObj = $codeObj['metaObj'];
		$max_redeem_amount = 1;
		if (isset($metaObj['woocommerce']) && isset($metaObj['woocommerce']['product_id'])) {
			$product_id = intval($metaObj['woocommerce']['product_id']);
			if ($product_id > 0) {
				$product = $this->get_product( $product_id );
				// The product may no longer exist (deleted after the sale).
				// Without this guard the offline scanner pack crashes with a
				// fatal error on get_parent_id()/get_id() on false (#204).
				if (!$product) {
					return $max_redeem_amount;
				}
				$is_variation = ($product && $product->get_type() == "variation") ? true : false;
				$product_parent_id = $product->get_parent_id();
				if ($is_variation && $product_parent_id > 0) {
					$product = $this->get_product( $product_parent_id );
				}
				$max_redeem_amount = intval(get_post_meta( $product->get_id(), 'saso_eventtickets_ticket_max_redeem_amount', true ));
			}
		}
		return $max_redeem_amount;
	}

	public function getMaxRedeemPerDayOfTicket($codeObj): int {
		$codeObj = $this->MAIN->getCore()->setMetaObj($codeObj);
		$metaObj = $codeObj['metaObj'];
		$max_per_day = 0;
		if (isset($metaObj['woocommerce'], $metaObj['woocommerce']['product_id'])) {
			$product_id = intval($metaObj['woocommerce']['product_id']);
			if ($product_id > 0) {
				$product = $this->get_product($product_id);
				if ($product->get_type() == "variation" && $product->get_parent_id() > 0) {
					$product = $this->get_product($product->get_parent_id());
				}
				$max_per_day = intval(get_post_meta($product->get_id(), 'saso_eventtickets_ticket_max_redeem_per_day', true));
			}
		}
		return $max_per_day;
	}

	/**
	 * Count how many times a ticket was redeemed today
	 *
	 * @param array $statsRedeemed Array of redeem entries from stats_redeemed
	 * @return int Number of redeems today
	 */
	public function countRedeemsToday(array $statsRedeemed): int {
		$today = wp_date('Y-m-d');
		$count = 0;
		foreach ($statsRedeemed as $entry) {
			if (!empty($entry['redeemed_date']) && substr($entry['redeemed_date'], 0, 10) === $today) {
				$count++;
			}
		}
		return $count;
	}

	public function getRedeemAmountText($codeObj, $metaObj, $forPDFOutput=false) {
		$text_redeem_amount = "";
		$max_redeem_amount = $this->getMaxRedeemAmountOfTicket($codeObj);
		if ($max_redeem_amount > 1) {
			if ($forPDFOutput) {
				$text_redeem_amount = wp_kses_post($this->MAIN->getOptions()->getOptionValue('wcTicketTransRedeemMaxAmount'));
				$text_redeem_amount = str_replace("{MAX_REDEEM_AMOUNT}", $max_redeem_amount, $text_redeem_amount);
			} else {
				$text_redeem_amount = wp_kses_post($this->MAIN->getOptions()->getOptionValue('wcTicketTransRedeemedAmount'));
				$text_redeem_amount = str_replace("{MAX_REDEEM_AMOUNT}", $max_redeem_amount, $text_redeem_amount);
				$text_redeem_amount = str_replace("{REDEEMED_AMOUNT}", count($metaObj['wc_ticket']['stats_redeemed']), $text_redeem_amount);
			}
		}
		return $text_redeem_amount;
	}

	private function isRedeemOperationTooEarly($codeObj, $metaObj, $order) {
		// see checkEventStart(): the list carries the window
		if ($order == null && $this->MAIN->getCore()->isOrderlessTicketAllowed($codeObj)) {
			return $this->isOrderlessRedeemTooEarly($codeObj);
		}
		// ermittel product
		$order_item = $this->getOrderItem($order, $metaObj);
		if ($order_item == null) throw new Exception("#8015 ".esc_html__("Can not find the product for this ticket.", 'event-tickets-with-ticket-scanner'));
		$product = $order_item->get_product();
		$product_id = $product->get_id();
		if ($product_id < 1) {
			throw new Exception("#236 product id could not be retrieved");
		}
		$ret = $this->getCalcDateStringAllowedRedeemFromCorrectProduct($product_id, $codeObj);
		return $ret['redeem_allowed_from_timestamp'] >= $ret['server_time_timestamp'];
	}
	private function isRedeemOperationTooLateEventEnded($codeObj, $metaObj, $order) {
		// see checkEventStart(): the list carries the window
		if ($order == null && $this->MAIN->getCore()->isOrderlessTicketAllowed($codeObj)) {
			return $this->isOrderlessRedeemTooLate($codeObj, true);
		}
		$order_item = $this->getOrderItem($order, $metaObj);
		if ($order_item == null) throw new Exception("#8015 ".esc_html__("Can not find the product for this ticket.", 'event-tickets-with-ticket-scanner'));
		$product = $order_item->get_product();
		$product_id = $product->get_id();
		if ($product_id < 1) {
			throw new Exception("#233 product id could not be retrieved");
		}
		$ret = $this->getCalcDateStringAllowedRedeemFromCorrectProduct($product_id, $codeObj);
		return $ret['ticket_end_date_timestamp'] <= $ret['server_time_timestamp'];
	}
	private function isRedeemOperationTooLate($codeObj, $metaObj, $order) {
		// see checkEventStart(): the list carries the window
		if ($order == null && $this->MAIN->getCore()->isOrderlessTicketAllowed($codeObj)) {
			return $this->isOrderlessRedeemTooLate($codeObj, false);
		}
		$order_item = $this->getOrderItem($order, $metaObj);
		if ($order_item == null) throw new Exception("#8018 ".esc_html__("Can not find the product for this ticket.", 'event-tickets-with-ticket-scanner'));
		$product = $order_item->get_product();
		$product_id = $product->get_id();
		if ($product_id < 1) {
			throw new Exception("#234 product id could not be retrieved");
		}
		$ret = $this->getCalcDateStringAllowedRedeemFromCorrectProduct($product_id, $codeObj);
		return $ret['is_date_set'] && $ret['ticket_start_date_timestamp'] < $ret['server_time_timestamp'];
	}

	/**
	 * Guard data: is the check-in date (venue timezone) on the product's
	 * excluded-dates list (Premium DayChooser exclusion dates)?
	 *
	 * A period ticket without a chosen visit day passes the start/end window
	 * on EVERY day of the period — including days the admin explicitly
	 * blocked. This closes that gap: the exclusion list is checked at
	 * check-in, so an undated summer ticket is rejected on Christmas.
	 * (#015678)
	 *
	 * @return bool True when today is an excluded date for this ticket's product
	 */
	private function isRedeemOperationOnExcludedDate($codeObj, $metaObj, $order) {
		// Orderless tickets (Kasse/direct sale without a Woo product) carry
		// their date config on the ticket LIST — calcDateStringAllowedRedeemFrom
		// resolves that internally when no product exists. The order path goes
		// through CorrectProduct (variation → parent resolution).
		if ($order == null && $this->MAIN->getCore()->isOrderlessTicketAllowed($codeObj)) {
			$ret = $this->calcDateStringAllowedRedeemFrom(0, $codeObj);
		} else {
			$order_item = $this->getOrderItem($order, $metaObj);
			if ($order_item == null) return false; // the window guards throw for this; excluded-date stays no-op
			$product = $order_item->get_product();
			if ($product == null || $product->get_id() < 1) return false;
			$ret = $this->getCalcDateStringAllowedRedeemFromCorrectProduct($product->get_id(), $codeObj);
			if (!isset($ret['daychooser_exclude_dates'])) return false; // _json_error shape — no date data
		}
		$exclude = $ret['daychooser_exclude_dates'] ?? [];
		if (!is_array($exclude) || empty($exclude)) return false;
		$today = wp_date('Y-m-d'); // venue timezone
		return in_array($today, array_map('strval', $exclude), true);
	}

	/**
	 * Authority check (redeem path): refuse the redeem when today is an
	 * excluded date for the ticket's product. Unconditional by design —
	 * the admin listed these dates explicitly, blocking is the intent.
	 */
	private function checkExcludedDate($codeObj, $metaObj, $order) {
		if ($this->isRedeemOperationOnExcludedDate($codeObj, $metaObj, $order)) {
			throw new Exception("#8021 ".esc_html__("Ticket not valid on this date (excluded day).", 'event-tickets-with-ticket-scanner'));
		}
	}
	/**
	 * Is an order-less ticket scanned before its list's event starts?
	 *
	 * @param array $codeObj Ticket row
	 * @return bool
	 */
	private function isOrderlessRedeemTooEarly($codeObj): bool {
		$window = $this->MAIN->getCore()->getOrderlessEventWindow($codeObj);
		if ($window === null || empty($window['start'])) {
			return false;
		}

		$offsetHours = intval($this->MAIN->getOptions()->getOptionValue('wcTicketOffsetAllowRedeemTicketBeforeStart'));

		return time() < ($window['start'] - ($offsetHours * 3600));
	}

	/**
	 * Is an order-less ticket scanned after its list's event ended (or started)?
	 *
	 * @param array $codeObj Ticket row
	 * @param bool $useEnd true = compare against the end, false = against the start
	 * @return bool
	 */
	private function isOrderlessRedeemTooLate($codeObj, bool $useEnd): bool {
		$window = $this->MAIN->getCore()->getOrderlessEventWindow($codeObj);
		if ($window === null) {
			return false;
		}

		$moment = $useEnd ? ($window['end'] ?? null) : ($window['start'] ?? null);
		if (empty($moment)) {
			return false;
		}

		return time() > $moment;
	}

	private function checkEventStart($codeObj, $metaObj, $order) {
		// No product behind an order-less ticket — its window comes from the list
		if ($order == null && $this->MAIN->getCore()->isOrderlessTicketAllowed($codeObj)) {
			if ($this->MAIN->getOptions()->isOptionCheckboxActive('wcTicketDontAllowRedeemTicketBeforeStart')
				&& $this->isOrderlessRedeemTooEarly($codeObj)) {
				throw new Exception("#8016 ".esc_html__("Too early. Ticket cannot be redeemed yet.", 'event-tickets-with-ticket-scanner'));
			}
			return;
		}
		if ($this->MAIN->getOptions()->isOptionCheckboxActive('wcTicketDontAllowRedeemTicketBeforeStart')) {
			if ($this->isRedeemOperationTooEarly($codeObj, $metaObj, $order)) {
				throw new Exception("#8016 ".esc_html__("Too early. Ticket cannot be redeemed yet.", 'event-tickets-with-ticket-scanner'));
			}
		}
	}
	private function checkEventEnd($codeObj, $metaObj, $order) {
		// see checkEventStart(): the list carries the window
		if ($order == null && $this->MAIN->getCore()->isOrderlessTicketAllowed($codeObj)) {
			if ($this->MAIN->getOptions()->isOptionCheckboxActive('wcTicketAllowRedeemTicketAfterEnd') == false
				&& $this->isOrderlessRedeemTooLate($codeObj, true)) {
				throw new Exception("#8017 ".esc_html__("Too late, event finished. Ticket cannot be redeemed anymore.", 'event-tickets-with-ticket-scanner'));
			}
			if ($this->MAIN->getOptions()->isOptionCheckboxActive('wsticketDenyRedeemAfterstart')
				&& $this->isOrderlessRedeemTooLate($codeObj, false)) {
				throw new Exception("#8019 ".esc_html__("Too late, event started. Ticket cannot be redeemed anymore.", 'event-tickets-with-ticket-scanner'));
			}
			return;
		}
		if ($this->MAIN->getOptions()->isOptionCheckboxActive('wcTicketAllowRedeemTicketAfterEnd') == false) {
			if ($this->isRedeemOperationTooLateEventEnded($codeObj, $metaObj, $order)) {
				throw new Exception("#8017 ".esc_html__("Too late, event finished. Ticket cannot be redeemed anymore.", 'event-tickets-with-ticket-scanner'));
			}
		}
		if ($this->MAIN->getOptions()->isOptionCheckboxActive('wsticketDenyRedeemAfterstart')) {
			if ($this->isRedeemOperationTooLate($codeObj, $metaObj, $order)) {
				throw new Exception("#8019 ".esc_html__("Too late, event started. Ticket cannot be redeemed anymore.", 'event-tickets-with-ticket-scanner'));
			}
		}
	}
	private function setStatusAfterRedeemOperation($order) {
		$ticketScannerSetOrderStatusAfterRedeem = $this->MAIN->getOptions()->getOptionValue("ticketScannerSetOrderStatusAfterRedeem");
		if (strlen($ticketScannerSetOrderStatusAfterRedeem) > 1) { // no status change = "1"
			if ($order != null) {
				if ($order->get_status() != $ticketScannerSetOrderStatusAfterRedeem) {
					$order->update_status($ticketScannerSetOrderStatusAfterRedeem);
				}
			}
		}
		return $order;
	}
	private function setOrderStatusAfterViewOperation($order) {
		$ticketScannerSetOrderStatusAfterTicketView = $this->MAIN->getOptions()->getOptionValue("ticketScannerSetOrderStatusAfterTicketView");
		if (strlen($ticketScannerSetOrderStatusAfterTicketView) > 1) { // no status change = "1"
			if ($order != null) {
				if ($order->get_status() != $ticketScannerSetOrderStatusAfterTicketView) {
					$order->update_status($ticketScannerSetOrderStatusAfterTicketView);
				}
			}
		}
		return $order;
	}
	private function redeemTicket($codeObj = null) {
		$this->redeem_successfully = false;
		if ($codeObj == null) {
			$codeObj = $this->getCodeObj();
		}
		$metaObj = $codeObj['metaObj'];

		// check wird nochmal in adminsetting redeem gemacht, aber ohne eigenen Text
		$max_redeem_amount = $this->getMaxRedeemAmountOfTicket($codeObj);

		if ($metaObj['wc_ticket']['redeemed_date'] == "" || $max_redeem_amount > 0) {
			// A ticket without an order has nothing to check the payment against —
			// that is what the switch buys. The time window still applies.
			$isOrderless = $this->MAIN->getCore()->isOrderlessTicketAllowed($codeObj);
			$order = $isOrderless ? null : $this->getOrderById($codeObj["order_id"]);

			if (!$isOrderless) {
				$is_paid = $this->isPaid($order);
				if (!$is_paid && $this->MAIN->getOptions()->isOptionCheckboxActive('wcTicketAllowRedeemOnlyPaid')) {
					throw new Exception("#8014 ".esc_html__("Order is not paid. And the option is active to allow only paid ticket to be redeemed is active.", 'event-tickets-with-ticket-scanner'));
				}
			}

			$this->checkEventStart($codeObj, $metaObj, $order);
			$this->checkEventEnd($codeObj, $metaObj, $order);
			$this->checkExcludedDate($codeObj, $metaObj, $order);

			$user_id = $order != null ? intval($order->get_user_id()) : get_current_user_id();
			$user_id = intval($user_id);
			$data = [
				'code'=>$codeObj['code'],
				'userid'=>$user_id,
				'redeemed_by_admin'=>1
			];
			if ($this->authtoken_id > 0) {
				$data['authtoken_id'] = $this->authtoken_id;
			}
			$this->MAIN->getAdmin()->executeJSON('redeemWoocommerceTicketForCode', $data, true);

			$order = $this->setStatusAfterRedeemOperation($order);

			$this->redeem_successfully = true;
			do_action( $this->MAIN->_do_action_prefix.'ticket_redeemTicket', $codeObj, $data );
		}
	}

	private function executeRequestScanner() {
		$this->handleLayoutSwitchRequest();
		if (SASO_EVENTTICKETS::issetRPara('action') && SASO_EVENTTICKETS::getRequestPara('action') == "redeem" || (SASO_EVENTTICKETS::issetRPara('redeemauto') && SASO_EVENTTICKETS::issetRPara('code'))) {
			if (!SASO_EVENTTICKETS::issetRPara('code')) throw new Exception("#8008 ".esc_html__('Ticket number to redeem is missing', 'event-tickets-with-ticket-scanner')); // hmm, seems that this will never be called
			$this->redeemTicket();
			$this->codeObj = null;
		}
	}

	private function executeRequest() {
		// auswerten $this->getParts()['_request']
		//if ($this->getParts()['_request'] == "action=redeem") {
		if (SASO_EVENTTICKETS::issetRPara('action') && SASO_EVENTTICKETS::getRequestPara('action') == "redeem") {
			// redeem ausführen
			$codeObjForOrderless = $this->getCodeObj(true, SASO_EVENTTICKETS::getRequestPara('code'));
			$isOrderlessRedeem = $this->MAIN->getCore()->isOrderlessTicketAllowed($codeObjForOrderless);
			$order = $isOrderlessRedeem ? null : $this->getOrder();
			if ($isOrderlessRedeem || $this->isPaid($order)) {
				$codeObj = $this->getCodeObj();
				$metaObj = $codeObj['metaObj'];

					$user_id = get_current_user_id();
					if (empty($user_id) && $order != null) {
						$user_id = $order->get_user_id();
					}
					$user_id = intval($user_id);
					$data = [
						'code'=>$codeObj['code'],
						'userid'=>$user_id
					];

					try {
						$this->checkEventStart($codeObj, $metaObj, $order);
					} catch (Exception $e) {
						throw new Exception(esc_html__("Redeem operation not yet possible.", 'event-tickets-with-ticket-scanner'));
					}

					try {
						$this->checkEventEnd($codeObj, $metaObj, $order);
					} catch (Exception $e) {
						throw new Exception(esc_html__("Redeem operation not possible. Too late.", 'event-tickets-with-ticket-scanner'));
					}

					try {
						$this->checkExcludedDate($codeObj, $metaObj, $order);
					} catch (Exception $e) {
						throw new Exception(esc_html__("Ticket not valid on this date (excluded day).", 'event-tickets-with-ticket-scanner'));
					}

					$this->MAIN->getAdmin()->executeJSON('redeemWoocommerceTicketForCode', $data, true);

					$order = $this->setStatusAfterRedeemOperation($order);

					// check if ticket redirection is activated
					if ($this->MAIN->getOptions()->isOptionCheckboxActive('wcTicketRedirectUser')) {
						// redirect
						$url = $this->MAIN->getAdmin()->getOptionValue('wcTicketRedirectUserURL');
						$url = $this->MAIN->getCore()->replaceURLParameters($url, $codeObj);
						if (!empty($url)) {
							header('Location: '.$url);
							exit;
						}
					}
					// check if user redirect is activated - Big BS, did not realize it was already implemented :( , now we need it twice here (on the front end, only the user redirect will be used)
					if ($this->MAIN->getOptions()->isOptionCheckboxActive('userJSRedirectActiv')) {
						$url = $this->MAIN->getTicketHandler()->getUserRedirectURLForCode($codeObj);
						if (!empty($url)) {
							header('Location: '.$url);
							exit;
						}
					}

					$this->codeObj = null;

			} else {
				throw new Exception(esc_html__("Order not marked as paid. Ticket not redeemed.", 'event-tickets-with-ticket-scanner'));
			}
		}
	}

	public function getUserRedirectURLForCode($codeObj) {
		$url = $this->MAIN->getOptions()->getOptionValue('userJSRedirectURL');
		// check if code list has url
		if ($codeObj['list_id'] != 0) {
			// hole code list
			$listObj = $this->MAIN->getCore()->getListById($codeObj['list_id']);
			$metaObj = $this->MAIN->getCore()->encodeMetaValuesAndFillObjectList($listObj['meta']);
			if (isset($metaObj['redirect']['url'])) {
				$_url = trim($metaObj['redirect']['url']);
				if (!empty($_url)) $url = $_url;
			}
		}

		$url = apply_filters($this->MAIN->_add_filter_prefix.'getJSRedirectURL', $codeObj);
		if (is_array($_url)) $_url = ""; // codeobj kam zurück, da niemand auf den hook hört (premium missing/deaktiviert)
		if (!empty($_url)) $url = $_url;

		// replace place holder
		$url = $this->MAIN->getCore()->replaceURLParameters($url, $codeObj);
		return $url;
	}

	public function addMetaTags() {
		echo "\n<!-- Meta TICKET EVENT -->\n";
        echo '<meta property="og:title" content="'.esc_attr__("Ticket Info", 'event-tickets-with-ticket-scanner').'" />';
        echo '<meta property="og:type" content="article" />';
        //echo '<meta property="og:description" content="'.$this->getPageDescription().'" />';
		echo '<style>
			div.ticket_content p {font-size:initial !important;margin-bottom:1em !important;}
			</style>';
        echo "\n<!-- Ende Meta TICKET EVENT -->\n\n";
	}

	/**
	 * Per-view access toggle. Each output reachable through the ticket link
	 * (view/pdf/ics/badge/onepdf/congress) can be switched off individually via
	 * its wcTicketShow* option. Default is ENABLED, so an unknown view type or a
	 * missing option never blocks an existing flow.
	 */
	public function isViewEnabled(string $viewType): bool {
		$map = [
			'view'     => 'wcTicketShowView',
			'pdf'      => 'wcTicketShowPDFView',
			'ics'      => 'wcTicketShowICSView',
			'badge'    => 'wcTicketShowBadgeView',
			'onepdf'   => 'wcTicketShowOnePDFView',
			'congress' => 'wcTicketShowCongressView',
		];
		if (!isset($map[$viewType])) return true;
		return $this->MAIN->getOptions()->isOptionCheckboxActive($map[$viewType]);
	}

	/**
	 * Notice shown when a view was switched off via its wcTicketShow* option.
	 */
	public function getViewDisabledMessage(): string {
		return __("This view has been deactivated.", 'event-tickets-with-ticket-scanner');
	}

	/**
	 * Download view (pdf/ics/badge/onepdf) is switched off → 403 + notice, exit.
	 */
	private function sendViewDisabled403() {
		header("HTTP/1.1 403 Forbidden");
		echo esc_html($this->getViewDisabledMessage());
		exit;
	}

	/**
	 * HTML view (ticket detail / congress) is switched off → small notice page.
	 */
	private function renderViewDisabledHtmlPage() {
		$modern = $this->isModernLayout();
		if ($modern) $this->enqueueModernFrontendCSS();
		if ($this->MAIN->getOptions()->isOptionCheckboxActive('brandingHideHeader') == false) $this->renderThemeHeader();
		if ($modern) {
			echo '<div style="max-width:640px;margin:40px auto;">';
			echo wp_kses_post($this->renderStatusBanner('info', esc_html($this->getViewDisabledMessage()), ''));
			echo '</div>';
		} else {
			echo '<div style="max-width:640px;margin:40px auto;padding:15px;border:1px solid #ccc;text-align:center;">';
			echo '<p>'.esc_html($this->getViewDisabledMessage()).'</p>';
			echo '</div>';
		}
		if ($this->MAIN->getOptions()->isOptionCheckboxActive('brandingHideFooter') == false) $this->renderThemeFooter();
	}

	/**
	 * Theme header for the public ticket page.
	 *
	 * Block themes (full site editing) have no header.php — WP then loads the
	 * deprecated theme-compat fallback (Kubrick markup + deprecation notice,
	 * "Theme without header.php is deprecated since 3.0.0"). On block themes we
	 * render a minimal shell instead; classic themes keep get_header().
	 */
	private function renderThemeHeader() {
		if (function_exists('wp_is_block_theme') && wp_is_block_theme()) {
			echo '<!DOCTYPE html>';
			echo '<html ';
			language_attributes();
			echo '><head><meta charset="'.esc_attr(get_bloginfo('charset')).'" />';
			echo '<meta name="viewport" content="width=device-width, initial-scale=1" />';
			echo '<title>'.esc_html(wp_get_document_title()).'</title>';
			wp_head();
			echo '</head><body class="'.esc_attr(implode(' ', get_body_class())).'">';
			return;
		}
		get_header();
	}

	/**
	 * Theme footer counterpart to renderThemeHeader().
	 */
	private function renderThemeFooter() {
		if (function_exists('wp_is_block_theme') && wp_is_block_theme()) {
			wp_footer();
			echo '</body></html>';
			return;
		}
		get_footer();
	}

	private function isPDFRequest() {
		if (isset($_GET['pdf'])) return true;
		$this->getParts();
		if ($this->parts != null && isset($this->parts['_isPDFRequest'])) {
			return $this->parts['_isPDFRequest'];
		}
		return false;
	}

	private function isICSRequest() {
		if (isset($_GET['ics'])) return true;
		$this->getParts();
		if ($this->parts != null && isset($this->parts['_isICSRequest'])) {
			return $this->parts['_isICSRequest'];
		}
		return false;
	}

	private function isBadgeRequest() {
		if (isset($_GET['badge'])) return true;
		$this->getParts();
		if ($this->parts != null && isset($this->parts['_isBadgeRequest'])) {
			return $this->parts['_isBadgeRequest'];
		}
		return false;
	}

	private function isCongressRequest() {
		if (isset($_GET['congress'])) return true;
		$this->getParts();
		if ($this->parts != null && isset($this->parts['_isCongressRequest'])) {
			return $this->parts['_isCongressRequest'];
		}
		return false;
	}

	private function isOrderTicketInfo() {
		$parts = $this->getParts();
		// bsp ordertickets-395-3477288899
		if (isset($parts['idcode']) && $parts['idcode'] == "ordertickets") return true;
		return false;
	}

	private function isOnePDFRequest() {
		$parts = $this->getParts();
		// bsp order-395-3477288899
		if (isset($parts['idcode']) && $parts['idcode'] == "order") return true;
		return false;
	}

	private function initOnePDFOutput() {
		$parts = $this->getParts();
		if (count($parts) > 2) {
			$order_id = intval($parts['order_id']);
			$order = wc_get_order($order_id);
			$idcode = $order->get_meta('_saso_eventtickets_order_idcode');
			if (!empty($idcode) && $idcode == $parts['code']) {
				$this->setOrderStatusAfterViewOperation($order);
				$this->outputPDFTicketsForOrder($order);
			} else {
				echo "Wrong ticket code";
			}
		}
	}

	/**
	 * Render ticket detail for shortcode (returns HTML, no header/footer)
	 */
	public function renderTicketDetailForShortcode(): string {
		if (!class_exists('WooCommerce')) {
			return '<p>' . esc_html__('No WooCommerce Support Found', 'event-tickets-with-ticket-scanner') . '</p>';
		}

		$modern = $this->isModernLayout();
		if ($modern) $this->enqueueModernFrontendCSS();

		wp_enqueue_style("wp-jquery-ui-dialog");
		$js_url = "jquery.qrcode.min.js?_v=" . $this->MAIN->getPluginVersion();
		wp_enqueue_script(
			'ajax_script',
			plugins_url("3rd/" . $js_url, __FILE__),
			array('jquery', 'jquery-ui-dialog', 'wp-i18n')
		);
		wp_set_script_translations('ajax_script', 'event-tickets-with-ticket-scanner', __DIR__ . '/languages');

		ob_start();
		// Wrapper: BEM class 'saso-ticket' + legacy class 'ticket_content' for backward compat.
		// Inline styles only in legacy mode; modern mode styles via styles-frontend.css.
		if ($modern) {
			echo '<div class="saso-ticket ticket_content">';
		} else {
			echo '<div class="ticket_content" style="background-color:white;color:black;padding:15px;display:block;position:relative;text-align:left;max-width:640px;border:1px solid black;margin:0 auto;">';
		}
		try {
			if ($this->isOrderTicketInfo()) {
				$this->outputOrderTicketsInfos();
			} else {
				$this->outputTicketInfo();
				$order = $this->getOrderOrNullForOrderless();
				if ($order != null) {
					$this->setOrderStatusAfterViewOperation($order);
				}
			}
		} catch (Exception $e) {
			if ($modern) {
				echo wp_kses_post($this->renderStatusBanner('error', esc_html__('Error', 'event-tickets-with-ticket-scanner'), esc_html($e->getMessage())));
			} else {
				echo '<h1 style="color:red;">' . esc_html__('Error', 'event-tickets-with-ticket-scanner') . '</h1>';
				echo '<p>' . esc_html($e->getMessage()) . '</p>';
			}
		}
		echo '</div>';
		return ob_get_clean();
	}

	public function output() {
		$hasError = false;
		header('HTTP/1.1 200 OK');
		if (class_exists( 'WooCommerce' )) {

			try {
				if (!$this->isScanner()) {
					if ($this->isCongressRequest()) {
						if (!$this->isViewEnabled('congress')) { $this->renderViewDisabledHtmlPage(); exit; }
						$this->getParts();
						// Full public ticket id ({idcode}-{order}-{code}) so self-referential
						// URLs (manifest/start_url) stay valid ticket URLs.
						$congress_ticket_id = ($this->parts != null && isset($this->parts['code']))
							? $this->parts['idcode'] . '-' . $this->parts['order_id'] . '-' . $this->parts['code']
							: '';
						$this->MAIN->getCongressPage()->renderForTicket($congress_ticket_id);
						exit;
					} elseif($this->isPDFRequest()) {
						if (!$this->isViewEnabled('pdf')) { $this->sendViewDisabled403(); }
						$this->checkIfDownloadIsAllowed();
						try {
							$this->outputPDF();
							exit;
						} catch (Exception $e) {}
					} elseif ($this->isICSRequest()) {
						if (!$this->isViewEnabled('ics')) { $this->sendViewDisabled403(); }
						$this->checkIfDownloadIsAllowed();
						$this->sendICSFile();
						exit;
					} elseif ($this->isBadgeRequest()) {
						if (!$this->isViewEnabled('badge')) { $this->sendViewDisabled403(); }
						$this->checkIfDownloadIsAllowed();
						$this->sendBadgeFile();
						exit;
					} elseif ($this->isOnePDFRequest()) {
						if (!$this->isViewEnabled('onepdf')) { $this->sendViewDisabled403(); }
						$this->checkIfDownloadIsAllowed();
						$this->initOnePDFOutput();
						exit;
					}
				}
			} catch(Exception $e) {
				$this->MAIN->getAdmin()->logErrorToDB($e);
				$hasError = true;
				$modern = $this->isModernLayout();
				if ($modern) $this->enqueueModernFrontendCSS();
				$this->renderThemeHeader();
				if ($modern) {
					echo '<div style="width:100%;">';
					echo '<div class="saso-ticket ticket_content">';
				} else {
					echo '<div style="width: 100%; justify-content: center;align-items: center;position: relative;">';
					echo '<div class="ticket_content" style="background-color:white;color:black;padding:15px;display:block;position: relative;left: 0;right: 0;margin: auto;text-align:left;max-width:640px;border:1px solid black;">';
				}
				if ($modern) {
					echo wp_kses_post($this->renderStatusBanner('error', esc_html__('Error', 'event-tickets-with-ticket-scanner'), esc_html($e->getMessage())));
				} else {
					echo '<h1 style="color:red;">'.esc_html__('Error', 'event-tickets-with-ticket-scanner').'</h1>';
					echo '<p>'.esc_html($e->getMessage()).'</p>';
				}
			}

			if (!$hasError) {
				$modern = $this->isModernLayout();
				if ($modern) $this->enqueueModernFrontendCSS();

				wp_enqueue_style("wp-jquery-ui-dialog");

				$js_url = "jquery.qrcode.min.js?_v=".$this->MAIN->getPluginVersion();
				wp_enqueue_script(
					'ajax_script',
					plugins_url( "3rd/".$js_url,__FILE__ ),
					array('jquery', 'jquery-ui-dialog', 'wp-i18n')
				);
				wp_set_script_translations('ajax_script', 'event-tickets-with-ticket-scanner', __DIR__.'/languages');

				if ($this->MAIN->getOptions()->isOptionCheckboxActive('brandingHideHeader') == false) {
					$this->renderThemeHeader();
				}
				// Wrapper: modern uses BEM class + legacy alias; legacy keeps inline styles.
				if ($modern) {
					echo '<div style="width:100%;">';
					echo '<div class="saso-ticket ticket_content">';
				} else {
					echo '<div style="width: 100%; justify-content: center;align-items: center;position: relative;">';
					echo '<div class="ticket_content" style="background-color:white;color:black;padding:15px;display:block;position: relative;left: 0;right: 0;margin: auto;text-align:left;max-width:640px;border:1px solid black;">';
				}

				try {
					if ($this->isScanner()) { // old approach
						$this->executeRequestScanner();
						$this->outputTicketScanner();
					} elseif (!$this->isViewEnabled('view')) {
						if ($modern) {
							echo wp_kses_post($this->renderStatusBanner('info', esc_html($this->getViewDisabledMessage()), ''));
						} else {
							echo '<p>'.esc_html($this->getViewDisabledMessage()).'</p>';
						}
					} else {
						$this->executeRequest();
						if ($this->isOrderTicketInfo()) {
							$this->outputOrderTicketsInfos();
						} else {
							$this->outputTicketInfo();
							$order = $this->getOrderOrNullForOrderless();
							if ($order != null) {
								$this->setOrderStatusAfterViewOperation($order);
							}
						}
					}
				} catch(Exception $e) {
					if ($modern) {
						echo wp_kses_post($this->renderStatusBanner('error', esc_html__('Error', 'event-tickets-with-ticket-scanner'), esc_html($e->getMessage())));
					} else {
						echo '<h1 style="color:red;">Error</h1>';
						echo esc_html($e->getMessage());
					}
				}
			}

			echo '</div>';
			echo '</div>';

			if ($hasError || $this->MAIN->getOptions()->isOptionCheckboxActive('brandingHideFooter') == false) {
				$this->renderThemeFooter();
			}
		} else {
			$this->renderThemeHeader();
			echo '<h1 style="color:red;">'.esc_html__('No WooCommerce Support Found', 'event-tickets-with-ticket-scanner').'</h1>';
			echo '<p>'.esc_html__('Please contact us for a solution.', 'event-tickets-with-ticket-scanner').'</p>';
			$this->renderThemeFooter();
		}
	}
}
?>