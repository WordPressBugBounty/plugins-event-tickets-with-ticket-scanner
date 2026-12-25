<?php
if (!defined('ABSPATH')) exit; // direct access protection
include_once(plugin_dir_path(__FILE__)."init_file.php");
class sasoEventtickets_AdminSettings {

	/** A foreign plugin may fill the template-fields filter, not flood it. */
	private const MAX_TEMPLATE_ORDER_FIELDS = 200;
	/**
	 * #015815: how many codes the redeemed-migration may mark per batch.
	 * Keeps the work per request bounded so no request times out.
	 */
	private const MIGRATION_BATCH_SIZE = 500;

	/**
	 * #015815: time budget (seconds) for the migration within one request.
	 */
	private const MIGRATION_TIME_BUDGET = 5.0;
	private $MAIN;

	private $_CACHE = [];

	public function __construct($MAIN) {
		$this->MAIN = $MAIN;
	}
	public static function plugin_uninstall(){
		//delete_option
		//delete tabellen
	}
	public function executeJSON($a, $data=[], $just_ret=false, $skipNonceTest=true) {
		$ret = "";
		$justJSON = false;

		if (!$skipNonceTest) {
			$nonce_mode = $this->MAIN->_js_nonce;
			if (!wp_verify_nonce(SASO_EVENTTICKETS::getRequestPara('nonce'), $nonce_mode)) {
				if ($just_ret) throw new Exception("Security check failed");
				return wp_send_json_error ("Security check failed");
			}
		}

		// Defense in depth: require manage_options for sensitive actions
		// (audit follow-up 2026-10-31: deleteTaxRate, removeTicketProduct,
		// exportTableCodes added). getInternalOrderReceipt deliberately stays
		// OUTSIDE this list: it is the Kassenbeleg print of an already
		// confirmed direct sale (backend.js "Confirm payment" -> "Receipt"),
		// part of the documented shop_manager Kasse flow.
		$sensitive_actions = [
			'changeOption', 'resetOptions', 'deleteOptions', 'exportOptions', 'importOptions', 'applyWizardPreset', 'applyPremiumDefaults', 'recheckLicense', 'migrateOptionsToCustomTable', 'getOptionsHistory', 'revertOption', 'cleanupOptionsHistory', 'dismissSuggestion',
			'emptyTableCodes', 'emptyTableLists', 'emptyTableErrorLogs',
			'removeCode', 'removeCodes', 'removeAllCodesFromList', 'resetCVVAttempts',
			'addAuthtoken', 'editAuthtoken', 'removeAuthtoken',
			// Security (26.11.2026, Security-Sweep): the READ counterparts of
			// the token actions were not protected. getAuthtokens/getAuthtoken
			// hand out the scanner token codes — with them a role that is
			// allowed in the admin area can operate the scanner REST API
			// (including offline_pack, a mass export of all ticket codes).
			// getCodes exposes all buyer data, downloadPDFTicket the PDF with
			// participant PII, editUseridFor* re-binds a registration to a
			// foreign user id, and seating is a full CRUD on the seating
			// plans (which the separate executeSeatingAdmin endpoint already
			// gates hard on manage_options).
			'getAuthtokens', 'getAuthtoken',
			'getCodes', 'downloadPDFTicket', 'downloadPDFTicketBadge',
			'editUseridForUserRegistrationFromCode', 'editUseridForUsedInformationFromCode',
			'seating',
			// The Woo actions above (downloadPDFTicket / downloadPDFTicketBadge)
			// are part of the documented shop_manager ticket flow: the shop
			// manager prints the ticket PDF for a customer at the counter. They
			// are gated on the Woo shop capability (same rule as the other
			// Woo actions in woocommerce-hooks.php), not on manage_options —
			// manage_options would take the counter flow away from a role that
			// is allowed to sell tickets. The plain admin-area check is not
			// enough (osTicket 014902): a role granted admin-area access only
			// could otherwise read every customer's ticket data.
			'repairTables', 'expose_desctables', 'testing',
			'addList', 'editList', 'removeList',
			'addCode', 'addCodes', 'editCode',
			'removeWoocommerceOrderInfoFromCode', 'removeWoocommerceRstrPurchaseInfoFromCode',
			'removeUserRegistrationFromCode', 'removeUsedInformationFromCode',
			'removeUsedInformationFromCodeBulk', 'editTicketMetaEntry',
			'getAllDaychooserCalendarData', 'getProductCalendarDetails', 'getRedemptionSummary', 'getRedemptionDetails', 'downloadRedemptionSummary',
			'downloadSoldTicketsCSV', 'downloadErrorLogsCSV',
			'deleteTaxRate', 'removeTicketProduct', 'exportTableCodes',
		];
		// security (Wordfence review 2026-10): this layer used to fall back to
		// isUserAllowedToAccessAdminArea() — dead code, because every caller of
		// this dispatcher already passed that exact check, so the inner
		// condition was never false and destructive actions (changeOption,
		// emptyTableCodes, token reads, CSV exports) were reachable by ANY role
		// listed in adminAreaAllowedRoles. Sensitive actions now hard-require
		// manage_options.
		// Woo ticket actions follow the Woo shop capability (shop_manager may
		// print tickets), everything else needs manage_options.
		$woo_shop_actions = ['downloadPDFTicket', 'downloadPDFTicketBadge'];
		$has_permission = current_user_can('manage_options');
		if (in_array(trim($a), $woo_shop_actions, true)) {
			$has_permission = current_user_can('manage_woocommerce') || current_user_can('edit_shop_orders');
		}
		// Ticket list management (add/edit/remove a list) follows the same
		// pattern as the Woo ticket actions above: the list admin role
		// (option ticketListManageRoles) may manage lists without
		// manage_options. Lists carry no buyer data, no ticket codes and no
		// scanner tokens — they are names plus their own message texts, so
		// this does not widen the shop_manager data exposure. Default: the
		// option is empty, so the behaviour stays exactly as before
		// (manage_options required).
		$list_actions = ['addList', 'editList', 'removeList'];
		if (in_array(trim($a), $list_actions, true) && $this->hasTicketListManagePermission()) {
			$has_permission = true;
		}
		// The permission decision itself is filterable, so a site can grant
		// a role access to further areas without changing the plugin.
		$has_permission = apply_filters( $this->MAIN->_add_filter_prefix.'admin_has_permission', $has_permission, trim($a), $data );
		// The list of protected actions is filterable too, so a site can
		// take an action out of the protected set (or put one in).
		$sensitive_actions = apply_filters( $this->MAIN->_add_filter_prefix.'admin_sensitive_actions', $sensitive_actions, trim($a) );
		if (in_array(trim($a), $sensitive_actions) && !$has_permission) {
			if ($just_ret) throw new Exception("Permission denied");
			return wp_send_json_error("Permission denied", 403);
		}

		try {
			switch (trim($a)) {
				case "getAuthtokens":
					$ret = $this->getAuthtokens();
					break;
				case "getAuthtoken":
					$ret = $this->getAuthtoken($data);
					break;
				case "addAuthtoken":
					$ret = $this->addAuthtoken($data);
					break;
				case "editAuthtoken":
					$ret = $this->editAuthtoken($data);
					break;
				case "removeAuthtoken":
					$ret = $this->removeAuthtoken($data);
					break;
				case "getLists":
					$ret = $this->getLists();
					break;
				case "getList":
					$ret = $this->getList($data);
					break;
				case "addList":
					$ret = $this->addList($data);
					break;
				case "editList":
					$ret = $this->editList($data);
					break;
				case "removeList":
					$ret = $this->removeList($data);
					break;
				case "getCodes":
					$ret = $this->getCodes($data, SASO_EVENTTICKETS::getRequest());
					$justJSON = true;
					break;
				case "addCode":
					$ret = $this->addCode($data);
					break;
				case "addCodes":
					$ret = $this->addCodes($data);
					break;
				case "editCode":
					$ret = $this->editCode($data);
					break;
				case "removeCode":
					$ret = $this->removeCode($data);
					break;
				case "removeCodes":
					$ret = $this->removeCodes($data);
					break;
				case "removeAllCodesFromList":
					$ret = $this->removeAllCodesFromList($data);
					break;
				case "resetCVVAttempts":
					$ret = $this->resetCVVAttempts_a($data);
					break;
				case "emptyTableLists":
					$ret = $this->emptyTableLists($data);
					break;
				case "emptyTableCodes":
					$ret = $this->emptyTableCodes($data);
					break;
				case "exportTableCodes":
					$ret = $this->exportTableCodes($data);
					break;
				case "getErrorLogs":
					$ret = $this->getErrorLogs($data, SASO_EVENTTICKETS::getRequest());
					$justJSON = true;
					break;
				case "emptyTableErrorLogs":
					$ret = $this->emptyTableErrorLogs();
					break;
				case "getInternalOrders":
					$ret = $this->getInternalOrders($data, SASO_EVENTTICKETS::getRequest());
					$justJSON = true; // DataTables serverSide needs raw {draw,records*,data} — no WP success wrapper
					break;
				case "addInternalOrder":
					$ret = $this->addInternalOrder($data);
					break;
				case "addRsvp":
					// manual RSVP registration (3.5.0 R2, plan Kernidee 5):
					// the organizer adds a guest by hand — same completion
					// engine as the public form, minus the public guards
					$ret = $this->MAIN->getRsvpHandler()->adminAddRsvp($data);
					break;
				case "setInternalOrderStatus":
					$ret = $this->setInternalOrderStatus($data);
					break;
				case "getInternalOrderTicketURL":
					$ret = $this->getInternalOrderTicketURL($data);
					break;
				case "getInternalOrderReceipt":
					$ret = $this->getInternalOrderReceipt($data);
					break;
				case "getInternalOrderDetails":
					$ret = $this->getInternalOrderDetails($data);
					break;
				case "getTicketProducts":
					$ret = $this->getTicketProducts($data);
					break;
				case "getProductsForAdmin":
					$ret = $this->getProductsForAdmin($data);
					break;
				case "addTicketProduct":
					$ret = $this->addTicketProduct($data);
					break;
				case "editTicketProduct":
					$ret = $this->editTicketProduct($data);
					break;
				case "removeTicketProduct":
					$ret = $this->removeTicketProduct($data);
					break;
				case "getProductCategories":
					$ret = $this->getProductCategories($data);
					break;
				case "addProductCategory":
					$ret = $this->addProductCategory($data);
					break;
				case "updateProductCategory":
					$ret = $this->updateProductCategory($data);
					break;
				case "deleteProductCategory":
					$ret = $this->deleteProductCategory($data);
					break;
				case "getTaxRates":
					$ret = $this->getTaxRates($data);
					break;
				case "saveTaxRate":
					$ret = $this->saveTaxRate($data);
					break;
				case "deleteTaxRate":
					$ret = $this->deleteTaxRate($data);
					break;
				case "premium":
					$ret = $this->executeJSONPremium($data);
					break;
				case "removeWoocommerceOrderInfoFromCode":
					$ret = $this->removeWoocommerceOrderInfoFromCode($data);
					break;
				case "removeWoocommerceRstrPurchaseInfoFromCode":
					$ret = $this->removeWoocommerceRstrPurchaseInfoFromCode($data);
					break;
				case "setWoocommerceTicketForCode":
					$ret = $this->setWoocommerceTicketForCode($data);
					break;
				case "redeemWoocommerceTicketForCode":
					$ret = $this->redeemWoocommerceTicketForCode($data);
					break;
				case "removeRedeemWoocommerceTicketForCode":
					$ret = $this->removeRedeemWoocommerceTicketForCode($data);
					break;
				case "removeRedeemWoocommerceTicketForCodeBulk":
					$ret = $this->removeRedeemWoocommerceTicketForCodeBulk($data);
					break;
				case "assignTicketListToTicketsBulk":
					$ret = $this->assignTicketListToTicketsBulk($data);
					break;
				case "generateOnePDFForTicketsBulk":
					$ret = $this->generateOnePDFForTicketsBulk($data);
					break;
				case "generateOnePDFForBadgesBulk":
					$ret = $this->generateOnePDFForBadgesBulk($data);
					break;
				case "removeWoocommerceTicketForCode":
					$ret = $this->removeWoocommerceTicketForCode($data);
					break;
				case "getOptions":
					$ret = $this->getOptions();
					break;
				case "changeOption":
					$ret = $this->changeOption($data);
					break;
				case "applyWizardPreset":
					$ret = $this->applyWizardPreset($data);
					break;
				case "applyPremiumDefaults":
					$ret = $this->applyPremiumDefaults($data);
					break;
				case "recheckLicense":
					$ret = $this->recheckLicense();
					break;
				case "migrateOptionsToCustomTable":
					$ret = $this->migrateOptionsToCustomTable();
					break;
				case "getOptionsHistory":
					$ret = $this->getOptionsHistory($data, SASO_EVENTTICKETS::getRequest());
					$justJSON = true;
					break;
				case "revertOption":
					$ret = $this->revertOption($data);
					break;
				case "cleanupOptionsHistory":
					$ret = $this->cleanupOptionsHistory();
					break;
				case "dismissSuggestion":
					$ret = $this->dismissSuggestion($data);
					break;
				case "resetOptions":
					$ret = $this->resetOptions($data);
					break;
				case "deleteOptions":
					$ret = $this->deleteOptions($data);
					break;
				case "exportOptions":
					$ret = $this->exportOptions();
					break;
				case "importOptions":
					$ret = $this->importOptions($data);
					break;
				case "getMetaOfCode":
					$ret = $this->getMetaOfCode($data);
					break;
				case "removeUserRegistrationFromCode":
					$ret = $this->removeUserRegistrationFromCode($data);
					break;
				case "editUseridForUserRegistrationFromCode":
					$ret = $this->editUseridForUserRegistrationFromCode($data);
					break;
				case "removeUsedInformationFromCode":
					$ret = $this->removeUsedInformationFromCode($data);
					break;
				case "removeUsedInformationFromCodeBulk":
					$ret = $this->removeUsedInformationFromCodeBulk($data);
					break;
				case "editUseridForUsedInformationFromCode":
					$ret = $this->editUseridForUsedInformationFromCode($data);
					break;
				case "editTicketMetaEntry":
					$ret = $this->editTicketMetaEntry($data);
					break;
				case "repairTables":
					$ret = $this->repairTables($data);
					break;
				case "getMediaData":
					$ret = $this->getMediaData($data);
					break;
				case "getSupportInfos":
					$ret = $this->getSupportInfos($data);
					break;
				case "downloadPDFTicket":
					$ret = $this->downloadPDFTicket($data);
					break;
				case "downloadPDFTicketBadge":
					$ret = $this->downloadPDFTicketBadge($data);
					break;
				case "testing":
					$ret = $this->testing($data);
					break;
				case "expose_desctables":
					$ret = $this->expose("tables", $data);
					break;
				case "seating":
					$ret = $this->executeJSONSeating($data);
					break;
				case "ping":
					$ret = $this->ping($data);
					break;
				case "getAllDaychooserCalendarData":
					$ret = $this->MAIN->getWC()->getProductManager()->getAllDaychooserCalendarData($data);
					break;
				case "getProductCalendarDetails":
					$ret = $this->MAIN->getWC()->getProductManager()->getProductCalendarDetails($data);
					break;
				case "getRedemptionSummary":
					$ret = $this->getRedemptionSummary($data);
					break;
				case "getRedemptionDetails":
					$ret = $this->getRedemptionDetails($data);
					break;
				case "downloadRedemptionSummary":
					$this->downloadRedemptionSummary($data);
					break;
				case "downloadSoldTicketsCSV":
					$this->downloadSoldTicketsCSV($data);
					break;
				case "downloadErrorLogsCSV":
					$this->downloadErrorLogsCSV();
					break;
				default:
					throw new Exception(sprintf(/* translators: %s: function name */esc_html__('function "%s" not implemented', 'event-tickets-with-ticket-scanner'), $a));
			}
		} catch(Exception $e) {
			$this->logErrorToDB($e, "executeJSON", __FILE__." on Line: ".__LINE__);
			if ($just_ret) throw $e;
			if ($justJSON) return ["error"=>$e->getMessage()];
			return wp_send_json_error ($e->getMessage());
		}
		if ($just_ret) return $ret;
		if ($justJSON) return wp_send_json($ret);
		else {
			if (is_array($ret) && count($ret) > 0 && SASO_EVENTTICKETS::is_assoc_array($ret) && !isset($ret['nonce'])) {
				$ret['nonce'] = wp_create_nonce( $this->MAIN->_js_nonce );
			}
			return wp_send_json_success( $ret );
		}
	}
	private function ping($data) {
		return ["ret"=>"pong", "timestamp"=>time(), "date"=>wp_date("Y-m-d H:i:s")];
	}
	private function executeJSONPremium($data) {
		if (!$this->MAIN->isPremium() || !method_exists($this->MAIN->getPremiumFunctions(), "executeJSON")) {
			throw new Exception("#9001 premium is not active");
		}
		if (!isset($data['c'])) throw new Exception("#9002 premium action paramter is missing");
		return $this->MAIN->getPremiumFunctions()->executeJSON($data['c'], $data);
	}

	private function executeJSONSeating($data) {
		if (!isset($data['c'])) throw new Exception("#8501 seating action parameter is missing");
		return $this->MAIN->getSeating()->executeJSON($data['c'], $data);
	}

	/**
	 * Daily Redemption Summary — aggregated redeemed ticket counts by date and list/product.
	 * Premium feature (#236).
	 *
	 * @param array $data {date_from?: string, date_to?: string} Y-m-d format, defaults to today
	 * @return array {summary: {total_redeemed, total_codes, date_from, date_to}, rows: [...]}
	 */
	public function getRedemptionSummary(array $data): array {
		if (!$this->MAIN->isPremium()) {
			throw new Exception("#9701 premium is required for redemption summary");
		}

		$today = wp_date('Y-m-d');
		$date_from = isset($data['date_from']) && $data['date_from'] !== '' ? sanitize_text_field($data['date_from']) : $today;
		$date_to   = isset($data['date_to'])   && $data['date_to']   !== '' ? sanitize_text_field($data['date_to'])   : $today;

		if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_from) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_to)) {
			throw new Exception("#9702 invalid date format — expected Y-m-d");
		}

		$db = $this->MAIN->getDB();
		$codes_table = $db->getTabelle('codes');
		$lists_table = $db->getTabelle('lists');

		// 1. Build list_id → {list_name, product_id, product_name} mapping
		$lists = $db->_db_datenholen("SELECT id, name FROM {$lists_table}");
		$list_map = [];
		foreach ($lists as $list) {
			$list_map[(int)$list['id']] = [
				'list_name'    => $list['name'],
				'product_id'   => 0,
				'product_name' => '',
			];
		}

		// Find WooCommerce products linked to each list
		global $wpdb;
		$product_links = $wpdb->get_results(
			"SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = 'saso_eventtickets_list' AND meta_value != ''",
			ARRAY_A
		);
		foreach ($product_links as $link) {
			$lid = (int)$link['meta_value'];
			if (isset($list_map[$lid]) && $list_map[$lid]['product_id'] === 0) {
				$pid = (int)$link['post_id'];
				$list_map[$lid]['product_id']   = $pid;
				$list_map[$lid]['product_name'] = get_the_title($pid);
			}
		}

		// 2. Get total codes per list (for "total_in_list" column)
		$totals_raw = $db->_db_datenholen("SELECT list_id, COUNT(*) as cnt FROM {$codes_table} GROUP BY list_id");
		$totals_per_list = [];
		foreach ($totals_raw as $row) {
			$totals_per_list[(int)$row['list_id']] = (int)$row['cnt'];
		}

		// 2b. Get no-show count per list (unredeemed WC tickets)
		$no_show_raw = $db->_db_datenholen(
			"SELECT list_id, COUNT(*) as cnt FROM {$codes_table}
			 WHERE redeemed = 0 AND JSON_EXTRACT(meta, '$.wc_ticket.is_ticket') = 1
			 GROUP BY list_id"
		);
		$no_show_per_list = [];
		foreach ($no_show_raw as $row) {
			$no_show_per_list[(int)$row['list_id']] = (int)$row['cnt'];
		}

		// 3. Fetch all redeemed codes with meta
		$redeemed_codes = $db->_db_datenholen(
			"SELECT id, list_id, meta FROM {$codes_table} WHERE redeemed = 1"
		);

		// 4. Aggregate by date + list_id
		$agg = []; // key: "Y-m-d|list_id" → count
		$total_redeemed = 0;

		foreach ($redeemed_codes as $code) {
			$meta = @json_decode($code['meta'], true);
			if (!is_array($meta)) continue;

			$wc = $meta['wc_ticket'] ?? [];
			$redemption_dates = [];

			// Multi-use tickets: each entry in stats_redeemed is a separate redemption
			$stats = $wc['stats_redeemed'] ?? [];
			if (is_array($stats) && count($stats) > 0) {
				foreach ($stats as $stat) {
					if (!empty($stat['redeemed_date'])) {
						$redemption_dates[] = substr($stat['redeemed_date'], 0, 10);
					}
				}
			} elseif (!empty($wc['redeemed_date'])) {
				// Single-use: only redeemed_date
				$redemption_dates[] = substr($wc['redeemed_date'], 0, 10);
			}

			$list_id = (int)$code['list_id'];
			foreach ($redemption_dates as $rd) {
				if ($rd < $date_from || $rd > $date_to) continue;
				$key = $rd . '|' . $list_id;
				if (!isset($agg[$key])) {
					$agg[$key] = 0;
				}
				$agg[$key]++;
				$total_redeemed++;
			}
		}

		// 5. Build result rows
		$rows = [];
		foreach ($agg as $key => $count) {
			[$date, $lid_str] = explode('|', $key);
			$lid = (int)$lid_str;
			$info = $list_map[$lid] ?? ['list_name' => '', 'product_id' => 0, 'product_name' => ''];
			$rows[] = [
				'date'           => $date,
				'list_id'        => $lid,
				'list_name'      => $info['list_name'],
				'product_id'     => $info['product_id'],
				'product_name'   => $info['product_name'],
				'redeemed_count' => $count,
				'total_in_list'  => $totals_per_list[$lid] ?? 0,
				'no_show_count'  => $no_show_per_list[$lid] ?? 0,
			];
		}

		// Sort by date DESC, list_name ASC
		usort($rows, function ($a, $b) {
			$cmp = strcmp($b['date'], $a['date']);
			return $cmp !== 0 ? $cmp : strcmp($a['list_name'], $b['list_name']);
		});

		// Total codes in all lists that have redemptions in the date range
		$involved_lists = array_unique(array_column($rows, 'list_id'));
		$total_codes = 0;
		$total_no_show = 0;
		foreach ($involved_lists as $lid) {
			$total_codes += $totals_per_list[$lid] ?? 0;
			$total_no_show += $no_show_per_list[$lid] ?? 0;
		}

		return [
			'summary' => [
				'total_redeemed' => $total_redeemed,
				'total_codes'    => $total_codes,
				'total_no_show'  => $total_no_show,
				'date_from'      => $date_from,
				'date_to'        => $date_to,
			],
			'rows' => $rows,
		];
	}

	/**
	 * Get individual redeemed ticket codes for a specific date + list combination.
	 * Drill-down data for the Attendance table (#236).
	 */
	public function getRedemptionDetails(array $data): array {
		if (!$this->MAIN->isPremium()) {
			throw new Exception("#9703 premium is required for redemption details");
		}

		$date = isset($data['date']) ? sanitize_text_field($data['date']) : '';
		$list_id = isset($data['list_id']) ? (int)$data['list_id'] : 0;

		if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
			throw new Exception("#9704 invalid date format — expected Y-m-d");
		}
		if ($list_id <= 0) {
			throw new Exception("#9705 invalid list_id");
		}

		$db = $this->MAIN->getDB();
		$codes_table = $db->getTabelle('codes');

		$redeemed_codes = $db->_db_datenholen(
			"SELECT code, code_display, order_id, meta FROM {$codes_table} WHERE list_id = " . intval($list_id) . " AND redeemed = 1"
		);

		$results = [];
		foreach ($redeemed_codes as $code) {
			$meta = @json_decode($code['meta'], true);
			if (!is_array($meta)) continue;

			$wc = $meta['wc_ticket'] ?? [];

			// Multi-use tickets
			$stats = $wc['stats_redeemed'] ?? [];
			if (is_array($stats) && count($stats) > 0) {
				foreach ($stats as $stat) {
					if (!empty($stat['redeemed_date'])) {
						$rd = substr($stat['redeemed_date'], 0, 10);
						if ($rd === $date) {
							$results[] = [
								'code'          => $code['code'],
								'code_display'  => $code['code_display'] ?: $code['code'],
								'order_id'      => (int)$code['order_id'],
								'redeemed_date' => $rd,
								'redeemed_time' => substr($stat['redeemed_date'], 11, 8),
							];
						}
					}
				}
			} elseif (!empty($wc['redeemed_date'])) {
				$rd = substr($wc['redeemed_date'], 0, 10);
				if ($rd === $date) {
					$results[] = [
						'code'          => $code['code'],
						'code_display'  => $code['code_display'] ?: $code['code'],
						'order_id'      => (int)$code['order_id'],
						'redeemed_date' => $rd,
						'redeemed_time' => substr($wc['redeemed_date'], 11, 8),
					];
				}
			}
		}

		usort($results, function ($a, $b) {
			return strcmp($a['redeemed_time'], $b['redeemed_time']);
		});

		return $results;
	}

	/**
	 * Download the redemption summary as CSV (#236).
	 */
	private function downloadRedemptionSummary(array $data): void {
		$result = $this->getRedemptionSummary($data);

		$csvRows = [];
		foreach ($result['rows'] as $row) {
			$csvRows[] = [
				'Date'          => $row['date'],
				'Event / List'  => $row['list_name'],
				'Product'       => $row['product_name'],
				'Product ID'    => $row['product_id'],
				'Redeemed'      => $row['redeemed_count'],
				'Total in List' => $row['total_in_list'],
				'No Show'       => $row['no_show_count'],
			];
		}

		$filename = 'redemption-summary-' . $result['summary']['date_from'] . '-to-' . $result['summary']['date_to'] . '.csv';
		SASO_EVENTTICKETS::_basics_sendeDateiCSVvonDBdaten($csvRows, $filename, ',');
		exit;
	}

	/**
	 * Download the sold tickets calendar data as CSV.
	 */
	private function downloadSoldTicketsCSV(array $data): void {
		$result = $this->MAIN->getWC()->getProductManager()->getAllDaychooserCalendarData($data);

		$csvRows = [];
		if (!empty($result['dates'])) {
			foreach ($result['dates'] as $date => $entries) {
				foreach ($entries as $entry) {
					$csvRows[] = [
						'Date'         => $date,
						'Product'      => $entry['product_name'],
						'Product ID'   => $entry['product_id'],
						'Ticket Count' => $entry['count'],
					];
				}
			}
		}

		$dateFrom = $result['date_from'] ?? ($data['date_from'] ?? wp_date('Y-m-d'));
		$dateTo = $result['date_to'] ?? ($data['date_to'] ?? wp_date('Y-m-d'));
		$filename = 'sold-tickets-' . $dateFrom . '-to-' . $dateTo . '.csv';
		SASO_EVENTTICKETS::_basics_sendeDateiCSVvonDBdaten($csvRows, $filename, ',');
		exit;
	}

	private function downloadErrorLogsCSV(): void {
		$sql = "SELECT time, exception_msg, caller_name, msg FROM " . $this->MAIN->getDB()->getTabelle("errorlogs") . " ORDER BY time DESC";
		$rows = $this->MAIN->getDB()->_db_datenholen($sql);

		$csvRows = [];
		foreach ($rows as $row) {
			$csvRows[] = [
				'Time'      => $row['time'] ?? '',
				'Exception' => $row['exception_msg'] ?? '',
				'Caller'    => $row['caller_name'] ?? '',
				'Message'   => $row['msg'] ?? '',
			];
		}

		$filename = 'error-logs_' . wp_date('Y-m-d') . '.csv';
		SASO_EVENTTICKETS::_basics_sendeDateiCSVvonDBdaten($csvRows, $filename, ',');
		exit;
	}

	private function repairTables() {
		$this->MAIN->getDB()->installiereTabellen(true);
		do_action($this->MAIN->_do_action_prefix."repairTables", true);

		// aktualisiere nicht erfasste userid für orders
		$sql = "select * from ".$this->MAIN->getDB()->getTabelle("codes")." where
			order_id != 0 and
			json_extract(meta, '$.wc_ticket.is_ticket') = 1 and
			json_extract(meta, '$.woocommerce.user_id') is null
		";
		$d = $this->MAIN->getDB()->_db_datenholen($sql);
		if (count($d) > 0) {
			foreach($d as $codeObj) {
				$metaObj = $this->MAIN->getCore()->encodeMetaValuesAndFillObject($codeObj['meta'], $codeObj);
				$order = wc_get_order( $codeObj['order_id'] );
				$metaObj['woocommerce']['user_id'] = intval($order->get_user_id());
				$codeObj['meta'] = $this->MAIN->getCore()->json_encode_with_error_handling($metaObj);
				$this->MAIN->getDB()->update("codes", ["meta"=>$codeObj['meta']], ['id'=>$codeObj['id']]);
			}
		}

		do_action( $this->MAIN->_do_action_prefix.'db_repairTables', $d );

		return "tables repair executed at ".wp_date("Y/m/d H:i:s");
	}

	private function getMediaData($data) {
		if (!isset($data['mediaid'])) throw new Exception("#9005 media id is missing");
		return SASO_EVENTTICKETS::getMediaData($data['mediaid']);
	}

	private function downloadPDFTicket($data) {
		$codeObj = $this->MAIN->getCore()->retrieveCodeByCode($data['code']);
		$this->MAIN->getTicketHandler()->setCodeObj($codeObj);
		$this->MAIN->getTicketHandler()->outputPDF("I");
		die();
	}

	public function downloadPDFTicketBadge($data) {
		$codeObj = $this->MAIN->getCore()->retrieveCodeByCode($data['code']);
		$badgeHandler = $this->MAIN->getTicketBadgeHandler();
		$badgeHandler->downloadPDFTicketBadge($codeObj);
		die();
	}

	/**
	 * Reads a WP.org readme.txt header (e.g. "Tested up to") from the
	 * plugin's own readme.txt. Single source of truth for the support-info
	 * block so it can never lag behind the readme again.
	 *
	 * @param string $header header name, e.g. 'Tested up to'
	 * @param string $fallback returned when the readme or the header is missing
	 * @return string
	 */
	private function _readmeHeader($header, $fallback = '') {
		static $readme = null;
		if ($readme === null) {
			$readme = @file_get_contents($this->MAIN->getPluginPath().'readme.txt');
			if ($readme === false) $readme = '';
		}
		if ($readme !== '' && preg_match('/^'.preg_quote($header, '/').':\s*(.+)$/im', $readme, $m)) {
			return trim($m[1]);
		}
		return $fallback;
	}

	private function getSupportInfos($data) {
		$codes_size = $this->MAIN->getDB()->getCodesSize();
		$lists_size = $this->MAIN->getDB()->_db_getRecordCountOfTable('lists');
		$ips_size = $this->MAIN->getDB()->_db_getRecordCountOfTable('ips');
		$ret = [
			"amount"=>["codes"=>$codes_size, "lists"=>$lists_size, "ips"=>$ips_size]
		];
		$ret = apply_filters( $this->MAIN->_add_filter_prefix.'admin_getSupportInfos', $ret );

		return $ret;
	}

	public function wpdocs_custom_timezone_string() {
		//$timezone_string = get_option( 'timezone_string' );
		//if (empty($timezone_string)) $timezone_string = wp_timezone_string();
		$timezone_string = wp_timezone_string();
		$offset  = (float) get_option( 'gmt_offset' );
		$hours   = (int) $offset;
		$minutes = ( $offset - $hours );
		$sign      = ( $offset < 0 ) ? '-' : '+';
		$abs_hour  = abs( $hours );
		$abs_mins  = abs( $minutes * 60 );
		$tz_offset = sprintf( '%s%02d:%02d', $sign, $abs_hour, $abs_mins );
		$timezone = $timezone_string ? $timezone_string . ' [' . $tz_offset . ']' : $tz_offset;

		$timezone = apply_filters( $this->MAIN->_add_filter_prefix.'admin_wpdocs_custom_timezone_string', $timezone );

		return $timezone;
	}

	/**
	 * Checkout fields of other plugins that a ticket template can print.
	 *
	 * We do not read anyone else's storage format - a helper written for one
	 * plugin's tables stays in our support queue forever, long after that plugin
	 * is gone. Instead we publish a seam: a plugin (or a snippet in a theme)
	 * hands us its own fields, and we only show them where the template is
	 * written, so nobody has to look up a meta key in the database.
	 *
	 * Two shapes are accepted. Grouped, which spares the caller from repeating
	 * its name on every single field:
	 *
	 *     $fields['My Checkout Plugin'] = [
	 *         ['key' => '_arrival_day', 'name' => 'Arrival day'],
	 *     ];
	 *
	 * And flat, where an entry may carry its own title:
	 *
	 *     $fields[] = ['key' => '_arrival_day', 'name' => 'Arrival day'];
	 *
	 * Without a title we name the plugin that registered the callback, so the
	 * caller usually has to provide nothing but key and name.
	 *
	 * Every entry also carries a source: the registering plugin. Two plugins
	 * that happen to pick the same heading must NOT end up in one group - that
	 * would claim they belong together. The heading is what the user reads, the
	 * source is what keeps them apart.
	 *
	 * Whatever arrives here is foreign code: it is trimmed, stripped of markup,
	 * capped, and deduplicated per source before it reaches the options page.
	 *
	 * @return array List of ['key'=>string, 'name'=>string, 'title'=>string, 'source'=>string]
	 */
	public function getTemplateOrderFields(): array {
		$hook = $this->MAIN->_add_filter_prefix.'template_order_fields';
		$ret = [];
		$seen = [];

		foreach ($this->collectTemplateOrderFieldsPerCallback($hook) as $batch) {
			foreach ($this->flattenTemplateOrderFields($batch['fields'], $batch['source_name']) as $entry) {
				if (count($ret) >= self::MAX_TEMPLATE_ORDER_FIELDS) break 2;
				// Herkunft UND Titel gehoeren zur Identitaet: zwei Anbieter mit
				// derselben Ueberschrift duerfen nicht zu einer Gruppe werden, und
				// zwei Ueberschriften desselben Anbieters bleiben getrennt.
				$id = $batch['source'].'|'.$entry['title'].'|'.$entry['key'];
				if (isset($seen[$id])) continue;
				$seen[$id] = true;
				$entry['source'] = $batch['source'];
				$ret[] = $entry;
			}
		}

		return $ret;
	}

	/**
	 * Run the registered callbacks one by one so every field keeps its origin.
	 *
	 * apply_filters() would hand back one merged array in which nobody can tell
	 * who contributed what - and then a missing title could not be filled in,
	 * and two plugins sharing a heading could not be kept apart. Priority order
	 * is preserved, and each callback sees what the previous ones returned, so
	 * the result is the same as a normal filter run.
	 *
	 * @param string $hook Filter name
	 * @return array List of ['fields'=>array, 'source'=>string, 'source_name'=>string]
	 */
	private function collectTemplateOrderFieldsPerCallback(string $hook): array {
		global $wp_filter;
		if (!isset($wp_filter[$hook])) return [];

		$callbacks = $wp_filter[$hook]->callbacks;
		if (!is_array($callbacks)) return [];
		ksort($callbacks);

		$batches = [];
		$carry = [];
		$index = 0;
		foreach ($callbacks as $group) {
			foreach ($group as $cb) {
				$index++;
				if (!isset($cb['function']) || !is_callable($cb['function'])) continue;

				$before = $carry;
				$result = call_user_func($cb['function'], $carry);
				if (!is_array($result)) continue;
				$carry = $result;

				$added = $this->diffTemplateOrderFields($before, $carry);
				if (!$added) continue;

				$plugin = $this->pluginNameForCallback($cb['function']);
				$batches[] = [
					'fields' => $added,
					'source' => $plugin !== '' ? $plugin : 'callback-'.$index,
					'source_name' => $plugin,
				];
			}
		}

		return $batches;
	}

	/** What this callback added on top of what was already there. */
	private function diffTemplateOrderFields(array $before, array $after): array {
		$added = [];
		foreach ($after as $key => $value) {
			if (array_key_exists($key, $before) && $before[$key] === $value) continue;
			$added[$key] = $value;
		}
		return $added;
	}

	/**
	 * Normalize both shapes into a flat list.
	 *
	 * @param array $fields Raw value from one callback
	 * @param string $fallbackTitle Name of the registering plugin, used when no title is given
	 * @return array List of ['key'=>string, 'name'=>string, 'title'=>string]
	 */
	private function flattenTemplateOrderFields(array $fields, string $fallbackTitle = ''): array {
		$ret = [];
		foreach ($fields as $groupKey => $value) {
			if (!is_array($value)) continue;

			// Grouped: a non-numeric key is the heading, the value a list of entries.
			$groupTitle = is_string($groupKey) ? trim(wp_strip_all_tags($groupKey)) : '';
			$entries = ($groupTitle !== '' && !isset($value['key'])) ? $value : [$value];

			foreach ($entries as $entry) {
				if (!is_array($entry) || !isset($entry['key'])) continue;

				$key = trim(wp_strip_all_tags((string) $entry['key']));
				if ($key === '') continue;

				$name = isset($entry['name']) ? trim(wp_strip_all_tags((string) $entry['name'])) : '';
				$title = isset($entry['title']) ? trim(wp_strip_all_tags((string) $entry['title'])) : '';
				if ($title === '') $title = $groupTitle;
				if ($title === '') $title = $fallbackTitle;

				$ret[] = [
					'key' => $key,
					'name' => $name !== '' ? $name : $key,
					'title' => $title,
				];
			}
		}
		return $ret;
	}

	/**
	 * The plugin a callback was written in, via the file it is defined in.
	 *
	 * Best effort by design: a callback from a theme or a mu-plugin has no
	 * plugin name, and then the caller's own title decides. Never fatal - a
	 * heading is not worth an error page.
	 *
	 * @param mixed $callback
	 * @return string Plugin name, or an empty string
	 */
	private function pluginNameForCallback($callback): string {
		try {
			if (is_string($callback) && strpos($callback, '::') !== false) {
				$callback = explode('::', $callback);
			}
			if (is_array($callback) && count($callback) === 2) {
				$ref = new ReflectionMethod($callback[0], $callback[1]);
			} elseif (is_object($callback) && !($callback instanceof Closure)) {
				$ref = new ReflectionMethod($callback, '__invoke');
			} else {
				$ref = new ReflectionFunction($callback);
			}
			$file = (string) $ref->getFileName();
		} catch (Throwable $e) {
			return '';
		}

		if ($file === '') return '';
		$file = wp_normalize_path($file);

		// Am Pfadsegment erkannt, nicht am Praefix von WP_PLUGIN_DIR: Plugin-Ordner
		// duerfen verlinkt sein oder woanders liegen, und in der Testumgebung tun
		// sie es auch.
		if (preg_match('#/plugins/([^/]+)/#', $file, $m)) {
			$slug = $m[1];
		} else {
			// Kein /plugins/-Segment (z. B. Testbaum unter /tmp oder ein
			// verlinkter Plugin-Ordner): der Plugin-Ordner ist das Segment vor
			// tests/ — ohne diesen Fallback bleibt der Anbieter namenlos.
			$parts = explode('/', $file);
			$slug = '';
			foreach ($parts as $i => $part) {
				if ($part === 'tests' && $i > 0) { $slug = $parts[$i - 1]; break; }
			}
			if ($slug === '') { $slug = basename(dirname($file)); }
		}
		if ($slug === '') return '';

		if (!function_exists('get_plugins')) {
			require_once ABSPATH.'wp-admin/includes/plugin.php';
		}
		foreach (get_plugins() as $pluginFile => $pluginData) {
			if (strpos($pluginFile, $slug.'/') === 0 && !empty($pluginData['Name'])) {
				return trim(wp_strip_all_tags($pluginData['Name']));
			}
		}

		return $slug;
	}

	public function getOptions() {
		global $wpdb, $wp_version ;
		$options = $this->MAIN->getOptions()->getOptions();

		$tags = $this->MAIN->getCore()->getMetaObjectAllowedReplacementTags();

		$ret = ['options'=>$options, 'meta_tags_keys'=>$tags, 'order_field_keys'=>$this->getTemplateOrderFields(), 'versions'=>[], 'infos'=>[]];
		if (is_admin()) {
			$pversions = $this->MAIN->getPluginVersions();
			$premium_db_version = '';
			if ($this->MAIN->isPremium() && method_exists($this->MAIN->getPremiumFunctions(), 'getDBVersion')) {
				$premium_db_version = $this->MAIN->getPremiumFunctions()->getDBVersion();
			}
			//$current = get_site_transient( 'update_core' );
			$mysql_version = 'N/A';
			if ( method_exists( $wpdb, 'db_version' ) ) {
				$mysql_version = preg_replace( '/[^0-9.].*/', '', $wpdb->db_version() );
			}
			// #015050: the SQL mode decides whether e.g. `date_col = ''` is a
			// silent warning (loose) or a hard error (strict) — half the seat-map
			// debugging sessions start with this question. Empty = not MySQL-ish
			// (SQLite drop-in etc.).
			$sql_mode = 'N/A';
			if ( method_exists( $wpdb, 'get_var' ) ) {
				$raw_mode = $wpdb->get_var( "SELECT @@SESSION.sql_mode" );
				$sql_mode = ( $raw_mode === null || $raw_mode === false ) ? 'N/A' : ( $raw_mode === '' ? '(empty - loose)' : $raw_mode );
			}
			$versions = [
				'php'=>phpversion(),
				'wp'=>$wp_version,
				'mysql'=>$mysql_version,
				'sql_mode'=>$sql_mode,
				'db'=>$this->MAIN->getDB()->dbversion,
				'premium_db'=>$premium_db_version,
				'basic'=>$pversions['basic'],
				'premium'=>$pversions['premium'] != "" ? $pversions['premium'] : '',
				'is_debug'=>isset($pversions['debug']) ? 1 : 0,
				'premium_serial'=>$this->getOptionValue("serial", "-"),
				'first_activated_at'=>(string) get_option('saso_eventtickets_first_activated_at', ''),
				'is_wc_available'=>class_exists( 'WooCommerce' ) ? 1 : 0,
				'IS_PRETTY_PERMALINK_ACTIVATED' => get_option('permalink_structure') ? true :false,
				'plugin_version' => defined('SASO_EVENTTICKETS_PREMIUM_PLUGIN_VERSION') ? SASO_EVENTTICKETS_PREMIUM_PLUGIN_VERSION : SASO_EVENTTICKETS_PLUGIN_VERSION,
				// readme.txt is the single source of truth for the WP.org
				// headers — read them from there so the support info can never
				// lag behind the readme again (it did: hardcoded 6.9 while the
				// readme already said 7.1). Fallback = last known values.
				'requires_wp' => $this->_readmeHeader('Requires at least', '6.0'),
				'tested_up_to' => $this->_readmeHeader('Tested up to', '6.9'),
				'requires_php' => $this->_readmeHeader('Requires PHP', '8.1')
				];
			$versions["isOldPremiumDetected"] = $this->MAIN->isOldPremiumDetected();
			$versions["isStarterOrStopDetected"] = $this->MAIN->isStarterOrStopDetected();
			$versions["date_default_timezone"] = date_default_timezone_get();
			$versions["date_WP_timezone"] = wp_timezone_string();
			$versions["date_WP_timezone_time"] = $this->wpdocs_custom_timezone_string();
			$versions["date_default_timezone_time"] = wp_date("Y-m-d H:i:s");
			$timezone = new DateTimeZone("UTC");
			$dt = new DateTime('now', $timezone);
			$versions["date_UTC_timezone_time"] = $dt->format("Y-m-d H:i:s");

			$infos = [
				'ticket'=>[
					'ticket_base_url'=>$this->MAIN->getCore()->getTicketURLBase(true),
					'ticket_detail_path'=>$this->MAIN->getCore()->getTicketURLPath(true),
					'ticket_scanner_path'=>$this->MAIN->getCore()->getTicketURLPath(true).'scanner/',
					'ticket_scanner_url'=>$this->MAIN->getCore()->getTicketScannerURL(""),
					'counter'=>$this->MAIN->getBase()->getOverallTicketCounterValue(),
					'redeemed_count'=>(int) $this->MAIN->getDB()->_db_getRecordCountOfTable('codes', 'redeemed = 1')
				],
				'site'=>[
					'is_multisite'=>is_multisite() ? 1 : 0,
					'home'=>home_url(),
					'network_home'=>network_home_url(),
					'site_url'=>site_url()
				],
				'congress'=>[
					'url_pattern'=>$this->MAIN->getCongressRepository()->getUrl('{TICKET-ID}'),
					'active'=>$this->MAIN->getOptions()->isOptionCheckboxActive('congressModeActive') ? 1 : 0
				]
			];
			$infos["premium_expiration"] = $this->MAIN->getTicketHandler()->get_expiration();

			$tickets_for_testing = $this->getTicketsForTesting();
			$ticket_templates = $this->MAIN->getTicketDesignerHandler()->getTemplateList();
			$option_displayTimeFormat = $this->MAIN->getOptions()->getOptionTimeFormat();
			$option_displayDateFormat = $this->MAIN->getOptions()->getOptionDateFormat();
			$option_displayDateTimeFormat = $this->MAIN->getOptions()->getOptionDateTimeFormat();

			$options_special = [
				'format_date'=>$option_displayDateFormat,
				'format_time'=>$option_displayTimeFormat,
				'format_datetime'=>$option_displayDateTimeFormat,
				'option_displayTimeFormat'=>$option_displayTimeFormat,
				'option_displayDateFormat'=>$option_displayDateFormat,
				'option_displayDateTimeFormat'=>$option_displayDateTimeFormat
			];

			$ret = ['options'=>$options, 'options_special'=>$options_special, 'meta_tags_keys'=>$tags, 'versions'=>$versions, 'infos'=>$infos, 'tickets_for_testing'=>$tickets_for_testing, 'ticket_templates'=>$ticket_templates];
		}
		$ret['dismissed_suggestions'] = $this->getDismissedSuggestions();
		$ret['essentials'] = $this->getEssentialOptionKeys();
		// Travels with the options payload on purpose: the admin page already
		// waits for this one call, and a second round trip would let the setup
		// hint drop in after the page has been read and scrolled past.
		// Dismissed means dismissed: no data, and no queries to produce it.
		// Exception, and only one: broken permalinks make the ticket page and
		// the scanner unreachable. That is worth an option read even on an
		// installation that asked for quiet.
		$hidden = $this->isSetupStatusDismissed() && get_option('permalink_structure') !== '';
		$ret['setup_status'] = $hidden ? null : $this->getSetupStatus();

		$ret = apply_filters( $this->MAIN->_add_filter_prefix.'admin_getOptions', $ret );

		return $ret;
	}
	public function changeOption($data) {
		// Shop template overrides (3.3.0 Slice 3): compile + sandbox-check
		// BEFORE the write — invalid Twig is rejected with an error and
		// nothing is stored; an empty value resets to the built-in rendering.
		$this->validateShopTemplateOption(isset($data['key']) ? (string) $data['key'] : "", isset($data['value']) ? $data['value'] : "");
		$this->MAIN->getOptions()->changeOption($data);
	}

	/**
	 * Guard for the two shop-template option keys (shopTemplateCatalog /
	 * shopTemplateEventDetail): a non-empty value must compile and pass
	 * a sandboxed test render before anything is saved. Throws with a
	 * readable message — the AJAX dispatcher turns it into a JSON error.
	 * Unknown keys and empty values pass untouched.
	 *
	 * Premium/other shop-template surfaces register their own validator
	 * via the shop_template_option_validator filter (key in, callable or
	 * null out) — same contract: invalid = throw, nothing is stored. The
	 * filter runs for save AND options import (both come through here).
	 */
	private function validateShopTemplateOption(string $key, $value): void {
		if (in_array($key, ['shopTemplateCatalog', 'shopTemplateEventDetail'], true)) {
			if (trim((string) $value) === "") return; // empty = default rendering, always valid
			$this->MAIN->getShopTemplatesHandler()->validateTemplate((string) $value);
			return;
		}
		// mail template keys (renderMail surfaces): same save-time guard
		// with a mail-shaped trial payload. IMPORTANT: resolve the handler
		// FIRST — the class literal would fatal in boot orders where the
		// shop templates class is not loaded yet (CLI/cron).
		$st = $this->MAIN->getShopTemplatesHandler();
		if (in_array($key, array_values($st::OPTION_KEYS), true)) {
			if (trim((string) $value) === "") return;
			$st->validateMailTemplate((string) $value);
			return;
		}
		$validator = apply_filters($this->MAIN->_add_filter_prefix.'shop_template_option_validator', null, $key);
		if (!is_callable($validator)) return;
		if (trim((string) $value) === "") return; // empty = default rendering, always valid
		call_user_func($validator, (string) $value);
	}
	/**
	 * Resets options to their defaults - all of them, or only the keys the
	 * current view is responsible for ($data['keys']).
	 *
	 * Without keys it keeps returning true - the premium plugin and the existing
	 * "Reset All Options" button rely on that.
	 *
	 * @param array<string,mixed> $data
	 * @return array{reset:int,all:bool}|bool
	 */
	public function resetOptions($data = []) {
		$keys = [];
		if (is_array($data) && isset($data['keys'])) {
			$keys = is_array($data['keys']) ? $data['keys'] : explode(',', (string) $data['keys']);
			$keys = array_filter(array_map('trim', $keys));
		}
		if (empty($keys)) {
			return $this->MAIN->getOptions()->resetAllOptionValuesToDefault();
		}
		return ['reset' => $this->MAIN->getOptions()->resetOptionValuesToDefault($keys), 'all' => false];
	}
	public function deleteOptions() {
		return $this->MAIN->getOptions()->deleteAllOptionValues();
	}
	public function exportOptions(): array {
		$options = $this->MAIN->getOptions()->getOptions();
		$export = [];
		foreach ($options as $option) {
			if ($option['type'] === 'heading') {
				continue;
			}
			$export[$option['key']] = $this->MAIN->getOptions()->getOptionValue($option['key']);
		}
		return [
			'plugin' => 'event-tickets-with-ticket-scanner',
			'version' => $this->MAIN->getPluginVersion(),
			'exported_at' => gmdate('Y-m-d\TH:i:s\Z'),
			'options' => $export,
		];
	}
	public function importOptions(array $data): array {
		$validKeys = $this->MAIN->getOptions()->getOptionsKeys();
		$imported = 0;
		$skipped = 0;
		$raw = isset($data['options']) ? $data['options'] : '{}';
		if (is_string($raw)) {
			$raw = stripslashes($raw);
		}
		$optionsData = is_array($raw) ? $raw : json_decode($raw, true);
		if (!is_array($optionsData)) {
			$optionsData = [];
		}
		foreach ($optionsData as $key => $value) {
			if (!in_array($key, $validKeys, true)) {
				$skipped++;
				continue;
			}
			$option = $this->MAIN->getOptions()->getOption($key);
			if ($option === null || $option['type'] === 'heading') {
				$skipped++;
				continue;
			}
			// shop templates (3.3.0 Slice 3): an invalid import must never
			// reach the store — it counts as skipped instead of aborting
			// the whole import
			try {
				$this->validateShopTemplateOption((string) $key, $value);
			} catch (\Throwable $e) {
				$skipped++;
				continue;
			}
			$this->MAIN->getOptions()->changeOption(['key' => $key, 'value' => $value]);
			$imported++;
		}
		return ['imported' => $imported, 'skipped' => $skipped];
	}

	/**
	 * Reads the real state of the installation and answers the very first question
	 * a new admin has: "what do I actually have to do?".
	 *
	 * Two steps make up a setup that can sell and check tickets. Each step is
	 * derived from data, never from an option that somebody could have flipped
	 * without doing the work.
	 *
	 * Creating a ticket list is deliberately not a step: plugin_activated() does
	 * it through generateFirstCodeList(). A step that is always done is noise.
	 * Only if every list was deleted does the product step point there instead.
	 *
	 * @return array{ready:bool,steps:array<int,array<string,mixed>>,counts:array<string,int>}
	 */
	/**
	 * Whether the shop has waved the setup hint away. The check itself costs one
	 * option read, the hint it saves costs four queries - so this is asked
	 * before anything is counted.
	 */
	public function isSetupStatusDismissed(): bool {
		return trim((string) $this->MAIN->getOptions()->getOptionValue('setupStatusDismissed')) !== '';
	}

	public function getSetupStatus(): array {
		$db = $this->MAIN->getDB();

		$listCount = (int) $db->_db_getRecordCountOfTable('lists');
		$productCounts = $this->countTicketProducts();
		$tokenCount = (int) $db->_db_getRecordCountOfTable('authtokens', 'aktiv = 1');
		$scannerRole = (string) $this->MAIN->getOptions()->getOptionValue('wcTicketScannerAllowedRoles');
		$isWCAvailable = class_exists('WooCommerce');

		$productStep = [
			'key' => 'product',
			'done' => $productCounts['with_list'] > 0,
			'label' => __('Connect a product with a ticket list', 'event-tickets-with-ticket-scanner'),
			'desc' => $productCounts['without_list'] > 0
				? __('A product is marked as a ticket but has no list assigned - without a list it does not create tickets.', 'event-tickets-with-ticket-scanner')
				: __('Mark a WooCommerce product as a ticket and assign your list. That is all it takes to sell tickets.', 'event-tickets-with-ticket-scanner'),
			'action_label' => $isWCAvailable
				? __('Open products', 'event-tickets-with-ticket-scanner')
				: __('Install WooCommerce', 'event-tickets-with-ticket-scanner'),
			'action' => 'products',
			'action_url' => $isWCAvailable
				? admin_url('edit.php?post_type=product')
				: admin_url('plugin-install.php?s=woocommerce&tab=search&type=term')
		];
		if ($listCount === 0) {
			// Every list was deleted, so there is nothing to connect the product to.
			$productStep['desc'] = __('There is no ticket list to connect a product to - create one first, then assign it to your product.', 'event-tickets-with-ticket-scanner');
			$productStep['action_label'] = __('Create list', 'event-tickets-with-ticket-scanner');
			$productStep['action'] = 'lists';
			$productStep['action_url'] = '';
		}

		$steps = [];

		// Ohne saubere Permalinks sind Ticket-Detailseite und Scanner nicht
		// erreichbar - alles andere waere dann vergebliche Muehe. Der Schritt
		// erscheint nur, wenn es wirklich klemmt: eine korrekte Installation
		// braucht die Zeile nicht.
		if (get_option('permalink_structure') === '') {
			$steps[] = [
				'key' => 'permalinks',
				'done' => false,
				'label' => __('Switch permalinks away from "Plain"', 'event-tickets-with-ticket-scanner'),
				'desc' => __('With plain permalinks the ticket page and the ticket scanner cannot be reached. Pick any other structure in the WordPress permalink settings - "Post name" is the usual choice.', 'event-tickets-with-ticket-scanner'),
				'action_label' => __('Open permalink settings', 'event-tickets-with-ticket-scanner'),
				'action' => 'permalinks',
				'action_url' => admin_url('options-permalink.php')
			];
		}

		$steps[] = $productStep;
		$steps[] = [
			'key' => 'scanner',
			'done' => $tokenCount > 0 || ($scannerRole !== '' && $scannerRole !== '-'),
			'label' => __('Set up scanner access', 'event-tickets-with-ticket-scanner'),
			'desc' => __('Your door team needs access to the ticket scanner - either with an auth token or by allowing a user role.', 'event-tickets-with-ticket-scanner'),
			'action_label' => __('Set up access', 'event-tickets-with-ticket-scanner'),
			'action' => 'authtokens',
			'action_url' => ''
		];

		$ready = true;
		foreach ($steps as $step) {
			if (!$step['done']) {
				$ready = false;
			}
		}

		return [
			'ready' => $ready,
			'steps' => $steps,
			'counts' => [
				'lists' => $listCount,
				'ticket_products' => $productCounts['with_list'] + $productCounts['without_list'],
				'ticket_products_without_list' => $productCounts['without_list'],
				'authtokens' => $tokenCount,
				'is_wc_available' => $isWCAvailable ? 1 : 0
			]
		];
	}

	/**
	 * Counts published products (and variations) that are marked as a ticket,
	 * split by whether a ticket list is assigned to them.
	 *
	 * @return array{with_list:int,without_list:int}
	 */
	private function countTicketProducts(): array {
		global $wpdb;

		$row = $wpdb->get_row($wpdb->prepare(
			"SELECT COUNT(DISTINCT p.ID) AS anzahl,
			SUM(CASE WHEN ml.meta_value IS NOT NULL AND ml.meta_value <> '' AND ml.meta_value <> '0' THEN 1 ELSE 0 END) AS mit_liste
			FROM {$wpdb->posts} p
			INNER JOIN {$wpdb->postmeta} mt ON mt.post_id = p.ID AND mt.meta_key = %s AND mt.meta_value = 'yes'
			LEFT JOIN {$wpdb->postmeta} ml ON ml.post_id = p.ID AND ml.meta_key = %s
			WHERE p.post_type IN ('product','product_variation') AND p.post_status = 'publish'",
			'saso_eventtickets_is_ticket', 'saso_eventtickets_list'
		), ARRAY_A);

		$all = isset($row['anzahl']) ? (int) $row['anzahl'] : 0;
		$withList = isset($row['mit_liste']) ? (int) $row['mit_liste'] : 0;

		return ['with_list' => $withList, 'without_list' => max(0, $all - $withList)];
	}

	/**
	 * The handful of options that actually decide how a shop of a given kind
	 * behaves - the entry point of the filtered settings view.
	 *
	 * Grouping by use-case alone barely helps: most groups matter to every kind
	 * of sale, so "event" still leaves 233 of 306 options on the page. The setup
	 * wizard already carries the curated shortlist per kind, so the view reuses
	 * exactly that list instead of inventing a second, competing curation.
	 *
	 * @return array<string,array<int,string>> use-case => option keys
	 */
	public function getEssentialOptionKeys(): array {
		// Whatever must never be filtered away is part of the entry view too -
		// the license key is of no use to anybody if it only shows up two clicks
		// deeper than the support answer says.
		$always = $this->MAIN->getOptions()->getAlwaysVisibleOptionKeys();
		$essentials = [];
		foreach (sasoEventtickets_Options::USE_CASES as $useCase) {
			$essentials[$useCase] = array_values(array_unique(
				array_merge($always, array_keys(self::getWizardPresetDefaults($useCase)))
			));
		}
		return apply_filters( $this->MAIN->_add_filter_prefix.'options_essentials', $essentials );
	}

	/**
	 * Returns the preset option values for a given use-case.
	 *
	 * @param string $preset One of: event, daypass, membership, voucher
	 * @return array<string,int> option_key => value
	 */
	public static function getWizardPresetDefaults(string $preset): array {
		$presets = [
			'event' => [
				// Printed cards: off by default, the wizard asks for it
				'wcTicketAllowTicketsWithoutOrder' => 0,
				// Redemption rules
				'wcTicketDontAllowRedeemTicketBeforeStart' => 1,
				'wcTicketOffsetAllowRedeemTicketBeforeStart' => 1,
				'wcTicketAllowRedeemTicketAfterEnd' => 0,
				// Scanner
				'ticketScannerScanAndRedeemImmediately' => 1,
				'ticketScannerVibrate' => 1,
				// Customer features
				'wcTicketShowRedeemBtnOnTicket' => 0,
				'wcTicketUserProfileDisplayRedeemAmount' => 0,
				// Email: order view + one-PDF link (groups/families)
				'wcTicketDisplayOrderTicketsViewLinkOnMail' => 1,
				'wcTicketDisplayDownloadAllTicketsPDFButtonOnMail' => 1,
				'wcTicketDisplayOrderTicketsViewLinkOnCheckout' => 1,
				// Email: event date + calendar file
				'wcTicketAttachICSToMail' => 1,
				'wcTicketDisplayDateOnMail' => 1,
				// Order processing
				'wcTicketSetOrderToCompleteIfAllOrderItemsAreTickets' => 1,
			],
			'daypass' => [
				// Printed cards: off by default, the wizard asks for it
				'wcTicketAllowTicketsWithoutOrder' => 0,
				// Redemption rules
				'wcTicketDontAllowRedeemTicketBeforeStart' => 0,
				'wcTicketOffsetAllowRedeemTicketBeforeStart' => 1,
				'wcTicketAllowRedeemTicketAfterEnd' => 1,
				// Scanner
				'ticketScannerScanAndRedeemImmediately' => 1,
				'ticketScannerVibrate' => 1,
				// Customer features
				'wcTicketShowRedeemBtnOnTicket' => 0,
				'wcTicketUserProfileDisplayRedeemAmount' => 0,
				// Email: order view + one-PDF link (families)
				'wcTicketDisplayOrderTicketsViewLinkOnMail' => 1,
				'wcTicketDisplayDownloadAllTicketsPDFButtonOnMail' => 1,
				'wcTicketDisplayOrderTicketsViewLinkOnCheckout' => 1,
				// Email: no date/calendar (day chooser or flexible)
				'wcTicketAttachICSToMail' => 0,
				'wcTicketDisplayDateOnMail' => 0,
				// Order processing
				'wcTicketSetOrderToCompleteIfAllOrderItemsAreTickets' => 1,
			],
			'membership' => [
				// Printed cards: off by default, the wizard asks for it
				'wcTicketAllowTicketsWithoutOrder' => 0,
				// Redemption rules
				'wcTicketDontAllowRedeemTicketBeforeStart' => 0,
				'wcTicketOffsetAllowRedeemTicketBeforeStart' => 1,
				'wcTicketAllowRedeemTicketAfterEnd' => 1,
				// Scanner
				'ticketScannerScanAndRedeemImmediately' => 0,
				'ticketScannerVibrate' => 1,
				// Customer features
				'wcTicketShowRedeemBtnOnTicket' => 1,
				'wcTicketUserProfileDisplayRedeemAmount' => 1,
				// Email: no group view (single pass)
				'wcTicketDisplayOrderTicketsViewLinkOnMail' => 0,
				'wcTicketDisplayDownloadAllTicketsPDFButtonOnMail' => 0,
				'wcTicketDisplayOrderTicketsViewLinkOnCheckout' => 0,
				// Email: no date/calendar
				'wcTicketAttachICSToMail' => 0,
				'wcTicketDisplayDateOnMail' => 0,
				// Order processing
				'wcTicketSetOrderToCompleteIfAllOrderItemsAreTickets' => 1,
			],
			'voucher' => [
				// Printed cards: off by default, the wizard asks for it
				'wcTicketAllowTicketsWithoutOrder' => 0,
				// Redemption rules
				'wcTicketDontAllowRedeemTicketBeforeStart' => 0,
				'wcTicketOffsetAllowRedeemTicketBeforeStart' => 1,
				'wcTicketAllowRedeemTicketAfterEnd' => 1,
				// Scanner
				'ticketScannerScanAndRedeemImmediately' => 1,
				'ticketScannerVibrate' => 1,
				// Customer features
				'wcTicketShowRedeemBtnOnTicket' => 1,
				'wcTicketUserProfileDisplayRedeemAmount' => 0,
				// Email: no group view (single code)
				'wcTicketDisplayOrderTicketsViewLinkOnMail' => 0,
				'wcTicketDisplayDownloadAllTicketsPDFButtonOnMail' => 0,
				'wcTicketDisplayOrderTicketsViewLinkOnCheckout' => 0,
				// Email: no date/calendar
				'wcTicketAttachICSToMail' => 0,
				'wcTicketDisplayDateOnMail' => 0,
				// Order processing
				'wcTicketSetOrderToCompleteIfAllOrderItemsAreTickets' => 1,
			],
			'direct' => [
				// Sell or hand out tickets WITHOUT a WooCommerce order: at the
				// door, by invoice, as printed cards. The whole point of the
				// preset — the orderless path is on, everything that would act
				// on a WooCommerce order (auto-complete, order view links,
				// ICS/calendar to the purchase mail) is deliberately absent.
				'wcTicketAllowTicketsWithoutOrder' => 1,
				// Redemption rules: no product → the ticket list's event window
				// governs; unlock nothing by default, the list is configured
				// per event anyway.
				'wcTicketDontAllowRedeemTicketBeforeStart' => 0,
				'wcTicketOffsetAllowRedeemTicketBeforeStart' => 0,
				'wcTicketAllowRedeemTicketAfterEnd' => 1,
				// Scanner
				'ticketScannerScanAndRedeemImmediately' => 1,
				'ticketScannerVibrate' => 1,
				// Customer features: printed cards carry no self-redeem page
				// by default; the counter display belongs to memberships.
				'wcTicketShowRedeemBtnOnTicket' => 0,
				'wcTicketUserProfileDisplayRedeemAmount' => 0,
			],
		];
		if (!isset($presets[$preset])) {
			return [];
		}
		return $presets[$preset];
	}

	/**
	 * Returns premium-only preset additions for a given use-case.
	 * These are applied on top of the base preset when premium is active.
	 *
	 * @param string $preset One of: event, daypass, membership, voucher
	 * @return array<string,int> option_key => value
	 */
	public static function getWizardPresetPremiumDefaults(string $preset): array {
		$presets = [
			'event' => [
				'wcTicketAttachTicketToMail' => 1,
				'wcTicketAttachTicketToMailAsOnePDF' => 1,
				'wcTicketAttachTicketToMailMax' => 21,
			],
			'daypass' => [
				'wcTicketAttachTicketToMail' => 1,
				'wcTicketAttachTicketToMailAsOnePDF' => 1,
				'wcTicketAttachTicketToMailMax' => 21,
			],
			'membership' => [
				'wcTicketAttachTicketToMail' => 1,
				'wcTicketAttachTicketToMailAsOnePDF' => 0,
				'wcTicketAttachTicketToMailMax' => 5,
			],
			'voucher' => [
				'wcTicketAttachTicketToMail' => 1,
				'wcTicketAttachTicketToMailAsOnePDF' => 0,
				'wcTicketAttachTicketToMailMax' => 5,
			],
			// Direct sales: no order, no purchase email to attach anything to.
			// Deliberately empty — PDFs come from the admin print sheet.
			'direct' => [],
		];
		if (!isset($presets[$preset])) {
			return [];
		}
		return $presets[$preset];
	}

	/**
	 * Apply a wizard preset: sets multiple options at once and marks the wizard as completed.
	 *
	 * @param array $data Expected keys: 'preset' (string), optional 'overrides' (array of key=>value)
	 * @return array Result with applied count
	 */
	public function applyWizardPreset(array $data): array {
		$preset = isset($data['preset']) ? sanitize_text_field($data['preset']) : '';
		$defaults = self::getWizardPresetDefaults($preset);
		if (empty($defaults)) {
			throw new \Exception(sprintf(
				/* translators: %s: wizard preset name */esc_html__('Unknown wizard preset: "%s"', 'event-tickets-with-ticket-scanner'),
				esc_html($preset)
			));
		}

		// Merge premium defaults if premium is active
		if ($this->MAIN->isPremium()) {
			$premiumDefaults = self::getWizardPresetPremiumDefaults($preset);
			$defaults = array_merge($defaults, $premiumDefaults);
		}

		// Apply overrides from step 3 questions (comes as JSON string from JS)
		$raw_overrides = isset($data['overrides']) ? $data['overrides'] : [];
		if (is_string($raw_overrides)) {
			$raw_overrides = json_decode(stripslashes($raw_overrides), true);
			if (!is_array($raw_overrides)) {
				$raw_overrides = [];
			}
		}
		$overrides = $raw_overrides;
		$validKeys = array_keys($defaults);
		foreach ($overrides as $key => $value) {
			if (in_array($key, $validKeys, true)) {
				$defaults[$key] = $value;
			}
		}

		// Apply all preset values via the existing changeOption mechanism
		$applied = 0;
		foreach ($defaults as $key => $value) {
			$this->MAIN->getOptions()->changeOption(['key' => $key, 'value' => $value]);
			$applied++;
		}

		// Mark wizard as completed with current plugin version
		$this->MAIN->getOptions()->changeOption([
			'key' => 'wizardCompleted',
			'value' => $this->MAIN->getPluginVersion(),
		]);

		// The wizard's second step asks exactly what the settings view asks:
		// which kind of sale is this? Answering it once has to be enough, so the
		// answer becomes the event type and the settings page stops asking.
		if (in_array($preset, sasoEventtickets_Options::USE_CASES, true)) {
			$this->MAIN->getOptions()->changeOption(['key' => 'wcTicketUseCase', 'value' => $preset]);
			$this->MAIN->getOptions()->changeOption([
				'key' => 'useCaseChooserSeen',
				'value' => $this->MAIN->getPluginVersion(),
			]);
		}

		return ['applied' => $applied, 'preset' => $preset];
	}

	/**
	 * Apply premium defaults: enables recommended premium options and marks premium wizard as completed.
	 *
	 * @param array $data Currently unused, reserved for future overrides
	 * @return array Result with applied count and option details
	 */
	public function applyPremiumDefaults(array $data): array {
		if (!$this->MAIN->isPremium()) {
			throw new \Exception(
				esc_html__('Premium plugin is not active.', 'event-tickets-with-ticket-scanner')
			);
		}

		$defaults = [
			'wcTicketAttachTicketToMail' => 1,
			'wcTicketAttachTicketToMailAsOnePDF' => 1,
			'wcTicketAttachTicketToMailMax' => 21,
		];

		$applied = 0;
		$appliedKeys = [];
		foreach ($defaults as $key => $value) {
			$this->MAIN->getOptions()->changeOption(['key' => $key, 'value' => $value]);
			$appliedKeys[$key] = $value;
			$applied++;
		}

		// Mark premium wizard as completed
		$this->MAIN->getOptions()->changeOption([
			'key' => 'premiumWizardCompleted',
			'value' => $this->MAIN->getPluginVersion(),
		]);

		return ['applied' => $applied, 'options' => $appliedKeys];
	}

	/**
	 * Re-check the premium license status by calling checkForPremiumSerialExpiration()
	 * and returning the current license info for display in the admin UI.
	 *
	 * No traffic leaves the site from here: the basic plugin only asks the premium
	 * plugin to refresh (action 'license_refresh_requested') and reads the stored state.
	 */
	public function recheckLicense(): array {
		$this->MAIN->getTicketHandler()->checkForPremiumSerialExpiration(true);
		$this->MAIN->invalidatePremiumCache();
		$info = $this->MAIN->getTicketHandler()->get_expiration();
		$active = $this->MAIN->getTicketHandler()->isSubscriptionActive();
		return [
			'active' => $active,
			'last_success' => intval($info['last_success'] ?? 0),
			'consecutive_failures' => intval($info['consecutive_failures'] ?? 0),
			'expiration_date' => $info['expiration_date'] ?? '',
			'timestamp' => intval($info['timestamp'] ?? 0),
			'subscription_type' => $info['subscription_type'] ?? '',
			'notvalid' => intval($info['notvalid'] ?? 0),
		];
	}

	public function getOptionValue($name, $defvalue="") {
		return $this->MAIN->getOptions()->getOptionValue($name, $defvalue);
	}
	public function isOptionCheckboxActive($name) {
		return $this->MAIN->getOptions()->isOptionCheckboxActive($name);
	}

	public function getMetaOfCode($data) {
		if (!isset($data['code'])) throw new Exception("#9101 ticket code parameter is missing - cannot load the meta object for the ticket");
		$codeObj = $this->MAIN->getCore()->retrieveCodeByCode($data['code']);
		$codeObj = apply_filters( $this->MAIN->_add_filter_prefix.'filter_updateExpirationInfo', $codeObj );
		$metaObj = $this->MAIN->getCore()->encodeMetaValuesAndFillObject($codeObj['meta'], $codeObj);

		$max_redeem_amount = 1;
		if (class_exists( 'WooCommerce' )) {
			// load user info of woocommerce sale

			if ($metaObj["wc_ticket"]["is_ticket"]) {
				$max_redeem_amount = $this->MAIN->getTicketHandler()->getMaxRedeemAmountOfTicket($codeObj);
			}
		}
		$metaObj["wc_ticket"]["_max_redeem_amount"] = $max_redeem_amount;

		$url = $this->getOptionValue("qrDirectURL");
		if (!empty($url)) {
			$url = $this->MAIN->getCore()->replaceURLParameters($url, $codeObj);
			$metaObj['_QR']['directURL'] = trim($url);
		}

		$url = "";
		$url2 = "";
		if ($codeObj['order_id'] > 0) {
			$order = wc_get_order( $codeObj['order_id'] );
			if ($order != null) {
				$url = $this->MAIN->getCore()->getOrderTicketsURL($order);
				$url2 = $this->MAIN->getCore()->getOrderTicketsURL($order, "ordertickets-");
				$metaObj["woocommerce"]["_order_status"] = $order->get_status();
				$metaObj["woocommerce"]["_billing_email"] = $order->get_billing_email();
			}
		}
		$productId = intval($metaObj['woocommerce']['product_id'] ?? 0);
		if ($productId > 0) {
			$product = wc_get_product($productId);
			if ($product) {
				$metaObj["woocommerce"]["_product_name"] = $product->get_name();
				if ($product->is_type('variation')) {
					$metaObj["woocommerce"]["_variation_attributes"] = $product->get_attribute_summary();
				}
			}
		}
		$metaObj["wc_ticket"]["_order_url"] = $url;
		$metaObj["wc_ticket"]["_order_page_url"] = $url2;
		$metaObj["wc_ticket"]["_qr_content"] = $this->MAIN->getCore()->getQRCodeContent($codeObj);

		$metaObj = apply_filters( $this->MAIN->_add_filter_prefix.'admin_getMetaOfCode', $metaObj );

		return $metaObj;
	}

	public function removeUserRegistrationFromCode($data) {
		if(!isset($data['code'])) throw new Exception("#9221 code paramter missing - cannot remove user registration from the ticket");
		$codeObj = $this->MAIN->getCore()->retrieveCodeByCode($data['code']);
		$metaObj = $this->MAIN->getCore()->encodeMetaValuesAndFillObject($codeObj['meta'], $codeObj);
		$metaObj['user']['value'] = "";
		$metaObj['user']['reg_ip'] = "";
		$metaObj['user']['reg_approved'] = 0;
		$metaObj['user']['reg_request'] = "";
		$metaObj['user']['reg_request_tz'] = "";
		$metaObj['user']['reg_userid'] = 0;
		$codeObj['meta'] = $this->MAIN->getCore()->json_encode_with_error_handling($metaObj);
		$this->MAIN->getDB()->update("codes", ["meta"=>$codeObj['meta'], "user_id"=>0], ['id'=>$codeObj['id']]);
		do_action( $this->MAIN->_do_action_prefix.'removeUserRegistrationFromCode', $data, $codeObj );
		return $codeObj;
	}
	private function editUseridForUserRegistrationFromCode($data) {
		if(!isset($data['code'])) throw new Exception("#9222 code parameter missing - cannot edit user reg information");
		$codeObj = $this->MAIN->getCore()->retrieveCodeByCode($data['code']);
		// speicher neue registrierung
		$metaObj = $this->MAIN->getCore()->encodeMetaValuesAndFillObject($codeObj['meta'], $codeObj);
		if (isset($data['value'])) $metaObj['user']['value'] = htmlentities(trim($data['value']));
		$metaObj['user']['reg_ip'] = $this->MAIN->getCore()->getRealIpAddr();
		$metaObj['user']['reg_approved'] = 1; // auto approval
		if (empty($metaObj['user']['reg_request'])) {
			$metaObj['user']['reg_request'] = wp_date("Y-m-d H:i:s");
			$metaObj['user']['reg_request_tz'] = wp_timezone_string();
		}
		if (isset($data['reg_userid'])) $metaObj['user']['reg_userid'] = intval($data['reg_userid']);
		$codeObj['meta'] = $this->MAIN->getCore()->json_encode_with_error_handling($metaObj);
		$this->MAIN->getDB()->update("codes", ["meta"=>$codeObj['meta'], "user_id"=>$metaObj['user']['reg_userid']], ['id'=>$codeObj['id']]);
		// send webhook if activated
		$this->MAIN->getCore()->triggerWebhooks(7, $codeObj);
		do_action( $this->MAIN->_do_action_prefix.'editUseridForUserRegistrationFromCode', $data, $codeObj, $metaObj );
		return $codeObj;
	}
	public function removeUsedInformationFromCode($data) {
		if(!isset($data['code'])) throw new Exception("#9231 code parameter missing - cannot remove used information from the ticket");
		$codeObj = $this->MAIN->getCore()->retrieveCodeByCode($data['code']);
		$metaObj = $this->MAIN->getCore()->encodeMetaValuesAndFillObject($codeObj['meta'], $codeObj);
		$metaObj['used']['reg_ip'] = "";
		$metaObj['used']['reg_request'] = "";
		$metaObj['used']['reg_request_tz'] = "";
		$metaObj['confirmedCount'] = 0;
		$codeObj['meta'] = $this->MAIN->getCore()->json_encode_with_error_handling($metaObj);
		$this->MAIN->getDB()->update("codes", ["meta"=>$codeObj['meta']], ['id'=>$codeObj['id']]);
		do_action( $this->MAIN->_do_action_prefix.'removeUsedInformationFromCode', $data, $codeObj );
		return $codeObj;
	}
	private function removeUsedInformationFromCodeBulk($data) {
		if (!isset($data['codes'])) throw new Exception("#9235 codes parameter are missing - cannot remove used information from the tickets");
		if (!is_array($data['codes'])) throw new Exception("#9236 codes parameter must be an array");
		set_time_limit(0);
		$ret = [];
		foreach($data['codes'] as $v) {
			$_data = ['code'=>$v];
			$ret[$v] = $this->removeUsedInformationFromCode($_data);
		}
		$ret = ["count"=>count($data['codes']), "ret"=>$ret];
		$ret = apply_filters( $this->MAIN->_add_filter_prefix.'admin_removeUsedInformationFromCodeBulk', $ret );
		return $ret;
	}
	private function editUseridForUsedInformationFromCode($data) {
		if(!isset($data['code'])) throw new Exception("#9233 code parameter missing - cannot edit used information on the ticket");
		$codeObj = $this->MAIN->getCore()->retrieveCodeByCode($data['code']);
		// speicher neue registrierung
		$metaObj = $this->MAIN->getCore()->encodeMetaValuesAndFillObject($codeObj['meta'], $codeObj);
		$metaObj['used']['reg_ip'] = $this->MAIN->getCore()->getRealIpAddr();
		if (empty($metaObj['used']['reg_request'])) {
			$metaObj['used']['reg_request'] = wp_date("Y-m-d H:i:s");
			$metaObj['used']['reg_request_tz'] = wp_timezone_string();
		}
		if (isset($data['reg_userid'])) $metaObj['used']['reg_userid'] = intval($data['reg_userid']);
		$codeObj['meta'] = $this->MAIN->getCore()->json_encode_with_error_handling($metaObj);
		$this->MAIN->getDB()->update("codes", ["meta"=>$codeObj['meta']], ['id'=>$codeObj['id']]);
		// send webhook if activated
		$this->MAIN->getCore()->triggerWebhooks(6, $codeObj);
		do_action( $this->MAIN->_do_action_prefix.'editUseridForUsedInformationFromCode', $data, $codeObj );
		return $codeObj;
	}
	private function editTicketMetaEntry($data) {
		if(!isset($data['code'])) throw new Exception("#9234 code parameter missing - cannot edit ticket meta");
		$key = $data['key'];
		$value = trim($data['value']);
		$codeObj = $this->MAIN->getCore()->retrieveCodeByCode($data['code']);
		$metaObj = $this->MAIN->getCore()->encodeMetaValuesAndFillObject($codeObj['meta'], $codeObj);
		$is_changed = false;
		switch ($key) {
			case "wc_ticket.value_per_ticket":
				$is_changed = true;
				// Same treatment as the request paths: plain text, unslashed.
				$metaObj['wc_ticket']['value_per_ticket'] = SASO_EVENTTICKETS::sanitizePerTicketValues($value);
				break;
			case "wc_ticket.name_per_ticket":
				$is_changed = true;
				$metaObj['wc_ticket']['name_per_ticket'] = SASO_EVENTTICKETS::sanitizePerTicketValues($value);
				break;
			case "wc_ticket.day_per_ticket":
				$is_changed = true;
				$metaObj['wc_ticket']['day_per_ticket'] = SASO_EVENTTICKETS::sanitizePerTicketValues($value);
				break;
			case "wc_ticket.is_daychooser":
				$is_changed = true;
				$value = intval($value);
				if ($value < 0 || $value > 1) $value = 0;
				$metaObj['wc_ticket']['is_daychooser'] = intval($value);
				break;
		}
		if ($is_changed) {
			$codeObj['meta'] = $this->MAIN->getCore()->json_encode_with_error_handling($metaObj);
			$this->MAIN->getDB()->update("codes", ["meta"=>$codeObj['meta']], ['id'=>$codeObj['id']]);
		}
		return $codeObj;
	}

	private function _setMetaDataForList($data, $metaObj) {
		if (isset($data['meta'])) {
			if (isset($data['meta']['desc'])) {
				// WordPress slashes every POST/AJAX payload (magic-quote
				// emulation) — without wp_unslash the stored meta carries
				// literal backslashes that show up in the frontend.
				$metaObj['desc'] = trim(wp_unslash($data['meta']['desc']));
			}
			if (isset($data['meta']['formatter']['active'])) {
				$metaObj['formatter']['active'] = 0;
				if ($data['meta']['formatter']['active'] == 1) $metaObj['formatter']['active'] = 1;
			}
			if (isset($data['meta']['formatter']['format'])) {
				$metaObj['formatter']['format'] = trim($data['meta']['formatter']['format']);
			}
			if (isset($data['meta']['redirect']) && isset($data['meta']['redirect']['url'])) {
				$metaObj['redirect']['url'] = trim($data['meta']['redirect']['url']);
			}
			if (isset($data['meta']['webhooks']) && isset($data['meta']['webhooks']['webhookURLaddwcticketsold'])) {
				$metaObj['webhooks']['webhookURLaddwcticketsold'] = trim($data['meta']['webhooks']['webhookURLaddwcticketsold']);
			}
			if (isset($data['meta']['orderless'])) {
				$metaObj['orderless'] = intval($data['meta']['orderless']) === 1 ? 1 : 0;
			}
			if (isset($data['meta']['event_location'])) {
				// Event location of the event entity — shown on order-less
				// tickets (Kasse / online shop) and the shop page.
				$metaObj['event_location'] = mb_substr(trim(sanitize_text_field(wp_unslash($data['meta']['event_location']))), 0, 255);
			}
			if (isset($data['meta']['max_tickets'])) {
				// Overall capacity shared by ALL ticket types of the list
				// (e.g. the venue's total seats) — independent of the
				// per-type contingents on each ticket product. 0 = no limit.
				$metaObj['max_tickets'] = intval($data['meta']['max_tickets']) > 0 ? intval($data['meta']['max_tickets']) : 0;
			}
			if (isset($data['meta']['show_in_shop'])) {
				// Shop catalog (central /tickets/ Kasse overview, premium):
				// every list appears as a purchasable event section BY DEFAULT;
				// 0 hides this list from the catalog only — its own event
				// page (/tickets/<id>/) and WooCommerce keep working.
				$metaObj['show_in_shop'] = intval($data['meta']['show_in_shop']) === 1 ? 1 : 0;
			}
			if (isset($data['meta']['event_mode'])) {
				// Event mode (3.5.0 R1): 'rsvp' switches the event from
				// ticket sales to free visitor registration — capacity
				// (max_tickets) and registration types (the ticket
				// products) stay the SAME knobs. Anything unknown
				// normalizes to sales so a registration form never
				// appears for a list that was not explicitly switched.
				$metaObj['event_mode'] = (trim((string)$data['meta']['event_mode']) === 'rsvp') ? 'rsvp' : 'sales';
			}
			foreach (['event_start_date', 'event_end_date'] as $_dateKey) {
				if (isset($data['meta'][$_dateKey])) {
					$metaObj[$_dateKey] = SASO_EVENTTICKETS::sanitize_date_from_datepicker($data['meta'][$_dateKey]);
				}
			}
			foreach (['event_start_time', 'event_end_time'] as $_timeKey) {
				if (isset($data['meta'][$_timeKey])) {
					$_time = trim(sanitize_text_field($data['meta'][$_timeKey]));
					$metaObj[$_timeKey] = preg_match('/^\d{1,2}:\d{2}(:\d{2})?$/', $_time) ? $_time : '';
				}
			}
		}
		return $metaObj;
	}

	public function generateFirstCodeList() {
		$lists = $this->_getLists();
		if (count($lists) == 0) {
			$data = ['name'=>'Ticket list'];
			$this->_addList($data);
		}
	}

	public function getAuthtokens() {
		$handler = $this->MAIN->getAuthtokenHandler();
		add_filter( $this->MAIN->_add_filter_prefix.'getAuthtokens', [$handler, 'getAuthtokens'], 10, 0 );
		return apply_filters( $this->MAIN->_add_filter_prefix.'getAuthtokens', 1);
	}
	public function getAuthtoken($data) {
		$handler = $this->MAIN->getAuthtokenHandler();
		add_filter( $this->MAIN->_add_filter_prefix.'getAuthtoken', [$handler, 'getAuthtoken'], 10, 1 );
		return apply_filters( $this->MAIN->_add_filter_prefix.'getAuthtoken', $data );
	}
	private function addAuthtoken($data) {
		$handler = $this->MAIN->getAuthtokenHandler();
		add_filter( $this->MAIN->_add_filter_prefix.'addAuthtoken', [$handler, 'addAuthtoken'], 10, 1 );
		return apply_filters( $this->MAIN->_add_filter_prefix.'addAuthtoken', $data);
	}
	public function editAuthtoken($data) {
		$handler = $this->MAIN->getAuthtokenHandler();
		add_filter( $this->MAIN->_add_filter_prefix.'editAuthtoken', [$handler, 'editAuthtoken'], 10, 1 );
		return apply_filters( $this->MAIN->_add_filter_prefix.'editAuthtoken', $data);
	}
	private function removeAuthtoken($data) {
		$handler = $this->MAIN->getAuthtokenHandler();
		$ret = $handler->removeAuthtoken($data);
		do_action( $this->MAIN->_do_action_prefix.'admin_removeAuthtoken', $data, $ret );
		return $ret;
	}

	public function _getList($data) {
		if (!isset($data['id'])) throw new Exception("#104 ticket list id is missing");
		$sql = "select * from ".$this->MAIN->getDB()->getTabelle("lists")." where id = ".intval($data['id']);
		$ret = $this->MAIN->getDB()->_db_datenholen($sql);
		if (count($ret) == 0) throw new Exception("#105 ticket list not found");
		return $ret[0];
	}
	public function getList($data) {
		add_filter( $this->MAIN->_add_filter_prefix.'getList', [$this, '_getList'], 10, 1 );
		return apply_filters( $this->MAIN->_add_filter_prefix.'getList', $data );
	}
	/**
	 * May the current user manage ticket lists (add/edit/remove) without
	 * manage_options?
	 *
	 * The site owner names the role(s) in the option ticketListManageRoles.
	 * The option is empty by default, so this returns false and the
	 * behaviour stays exactly as it was (manage_options required).
	 *
	 * A ticket list is a name plus its own message texts — no buyer data, no
	 * ticket code, no scanner token. That is why this is separate from the
	 * shop manager data access, which stays on the Woo shop capability.
	 */
	private function hasTicketListManagePermission(): bool {
		if (current_user_can('manage_options')) return true;
		$roles = $this->MAIN->getOptions()->getOptionValue('ticketListManageRoles');
		if (empty($roles)) return false;
		if (!is_array($roles)) $roles = [$roles];
		// "-" is the placeholder of the "no role except Administrator"
		// dropdown entry — it names no role.
		$roles = array_filter($roles, function($r) { return is_string($r) && $r !== '' && $r !== '-'; });
		if (empty($roles)) return false;
		// Only roles that really exist count. A stored value that names a
		// role that no longer exists (or was never a role) grants nothing.
		$known_roles = array_keys(wp_roles()->roles);
		$user_roles = (array) wp_get_current_user()->roles;
		foreach ($roles as $role_name) {
			if (!in_array($role_name, $known_roles, true)) continue;
			if (in_array($role_name, $user_roles, true)) return true;
		}
		return false;
	}
	public function _getLists() {
		$sql = "select * from ".$this->MAIN->getDB()->getTabelle("lists")." order by name asc";
		$daten = $this->MAIN->getDB()->_db_datenholen($sql);
		// Data layer responsibility: deliver a render-ready list description.
		// wp_kses_post sanitizes the operator-authored rich text server-side;
		// wp_unslash repairs rows saved before the unslash fix landed (their
		// desc still carries the WordPress-added backslashes). The frontend
		// (Kasse tiles) then renders the desc as HTML — it does not sanitize.
		foreach ($daten as &$r) {
			if (!empty($r['meta'])) {
				$metaObj = json_decode($r['meta'], true);
				if (is_array($metaObj) && isset($metaObj['desc']) && is_string($metaObj['desc']) && $metaObj['desc'] !== "") {
					$metaObj['desc'] = wp_kses_post(wp_unslash($metaObj['desc']));
					$r['meta'] = $this->MAIN->getCore()->json_encode_with_error_handling($metaObj);
				}
			}
		}
		unset($r);
		return $daten;
	}
	public function getLists() {
		add_filter( $this->MAIN->_add_filter_prefix.'getLists', [$this, '_getLists'], 10 );
		return apply_filters( $this->MAIN->_add_filter_prefix.'getLists', 1);
	}

	public function _addList($data) {
		if (!isset($data['name']) || trim($data['name']) == "") throw new Exception("#101 name parameter missing - cannot add ticket list");
		if (!$this->MAIN->getBase()->_isMaxReachedForList($this->MAIN->getDB()->_db_getRecordCountOfTable('lists'))) throw new Exception("#108 too many codes. Unlimited codes only with premium possible");
		$data['name'] = wp_strip_all_tags($data['name']);

		$listObj = ['meta'=>''];
		$metaObj = $this->MAIN->getCore()->encodeMetaValuesAndFillObjectList($listObj['meta']);

		$felder = ["name"=>$data['name'], "aktiv"=>1, "time"=>wp_date("Y-m-d H:i:s")];

		$metaObj = $this->_setMetaDataForList($data, $metaObj);

		if ($this->MAIN->isPremium() && method_exists($this->MAIN->getPremiumFunctions(), 'setFelderListEdit')) {
			$felder = $this->MAIN->getPremiumFunctions()->setFelderListEdit($felder, $data, $listObj, $metaObj);
		}
		if (isset($felder['meta']) && !empty($felder['meta'])) { // evtl gesetzt vom premium plugin
			$metaObj = array_replace_recursive($metaObj, json_decode($felder['meta'], true));
		}
		$felder["meta"] = $this->MAIN->getCore()->json_encode_with_error_handling($metaObj);

		try {
			return $this->MAIN->getDB()->insert("lists", $felder);
		} catch(Exception $e) {
			throw new Exception(esc_html__("Could not create code list. Name exists already.", 'event-tickets-with-ticket-scanner'));
		}
	}
	private function addList($data) {
		add_filter( $this->MAIN->_add_filter_prefix.'addList', [$this, '_addList'], 10, 1 );
		return apply_filters( $this->MAIN->_add_filter_prefix.'addList', $data);
	}

	public function _editList($data) {
		if (!isset($data['name']) || trim($data['name']) == "") throw new Exception("#102 name missing");
		if (!isset($data['id']) || intval($data['id']) == 0) throw new Exception("#103 id missing");
		$data['name'] = wp_strip_all_tags($data['name']);

		$listObj = $this->getList($data);
		$metaObj = $this->MAIN->getCore()->encodeMetaValuesAndFillObjectList($listObj['meta']);

		$felder["name"] = $data['name'];

		$metaObj = $this->_setMetaDataForList($data, $metaObj);

		// Clear format warning when list is manually saved (user likely adjusted formatter)
		if (!empty($metaObj['messages']['format_limit_threshold_warning']['last_email']) ||
		    !empty($metaObj['messages']['format_end_warning']['last_email'])) {
			$metaObj['messages']['format_limit_threshold_warning'] = [
				'attempts' => 0,
				'last_email' => ''
			];
			$metaObj['messages']['format_end_warning'] = [
				'attempts' => 0,
				'last_email' => ''
			];
		}

		if ($this->MAIN->isPremium() && method_exists($this->MAIN->getPremiumFunctions(), 'setFelderListEdit')) {
			$felder = $this->MAIN->getPremiumFunctions()->setFelderListEdit($felder, $data, $listObj, $metaObj);
		}
		if (isset($felder['meta']) && !empty($felder['meta'])) { // evtl gesetzt vom premium plugin
			$metaObj = array_replace_recursive($metaObj, json_decode($felder['meta'], true));
		}
		$felder["meta"] = $this->MAIN->getCore()->json_encode_with_error_handling($metaObj);

		$where = ["id"=>intval($data['id'])];
		return $this->MAIN->getDB()->update("lists", $felder, $where);
	}
	public function editList($data) {
		add_filter( $this->MAIN->_add_filter_prefix.'editList', [$this, '_editList'], 10, 1 );
		return apply_filters( $this->MAIN->_add_filter_prefix.'editList', $data);
	}

	private function removeList(array $data): array {
		if (!isset($data['id'])) throw new Exception("#106 id parameter of the list is missing");
		$list_id = intval($data['id']);

		// Check for products using this list (default: check enabled)
		$skip_check = isset($data['skip_product_check']) && $data['skip_product_check'] === true;
		if (!$skip_check) {
			$products = $this->getProductsUsingList($list_id);
			if (!empty($products)) {
				return [
					'error' => 'list_in_use',
					'products' => $products
				];
			}
		}

		// Ticket-Löschschutz (#015122): deleting a list that still contains
		// tickets orphans them (codes.list_id=0) — QR/PDF/scanner then lose
		// their list-based idcode (#9232-class fallout). Block unless the
		// admin explicitly confirms with skip_ticket_check.
		$skip_ticket_check = isset($data['skip_ticket_check']) && $data['skip_ticket_check'] === true;
		if (!$skip_ticket_check) {
			$ticketCount = $this->countTicketsInList($list_id);
			if ($ticketCount > 0) {
				return [
					'error' => 'list_has_tickets',
					'ticket_count' => $ticketCount
				];
			}
		}

		$felder = ["list_id"=>0];
		$where = ["list_id"=>$list_id];
		$this->MAIN->getDB()->update("codes", $felder, $where);
		$sql = "delete from ".$this->MAIN->getDB()->getTabelle("lists")." where id = ".$list_id;
		$this->MAIN->getDB()->_db_query($sql);
		do_action( $this->MAIN->_do_action_prefix.'removeList', $data );
		return ['success' => true];
	}

	/**
	 * Count tickets (codes) still assigned to a list (#015122)
	 */
	private function countTicketsInList(int $list_id): int {
		$sql = "select count(*) as anzahl from ".$this->MAIN->getDB()->getTabelle("codes")." where list_id = ".intval($list_id);
		$ret = $this->MAIN->getDB()->_db_datenholen($sql);
		return intval($ret[0]['anzahl'] ?? 0);
	}

	/**
	 * Get WooCommerce products that use a specific ticket list
	 */
	private function getProductsUsingList(int $list_id): array {
		$products = [];
		$args = [
			'post_type' => 'product',
			'post_status' => 'any',
			'posts_per_page' => -1,
			'meta_query' => [
				[
					'key' => 'saso_eventtickets_list',
					'value' => $list_id,
					'compare' => '='
				]
			],
			'fields' => 'ids'
		];
		$product_ids = get_posts($args);

		foreach ($product_ids as $product_id) {
			$products[] = [
				'id' => $product_id,
				'name' => get_the_title($product_id),
				'edit_url' => get_edit_post_link($product_id, 'raw')
			];
		}

		return $products;
	}

	private function getCode($data) {
		if (!isset($data['code']) || trim($data['code']) == "") throw new Exception("#202 code missing");
		return $this->MAIN->getCore()->retrieveCodeByCode($data['code'], true);
	}
	/**
	 * #015500: product-id match that also covers product VARIATIONS of Woo
	 * variable products. A ticket belongs to id X when
	 *  (a) meta.woocommerce.product_id  = X (parent product, as always stored)
	 *  (b) meta.woocommerce.variation_id = X (persisted at code creation since this change)
	 *  (c) the Woo order item of the ticket carries _variation_id = X
	 *      (legacy tickets sold before (b) existed — the order item keeps it)
	 * Post IDs are unique across products and variations, so the OR cannot mix ids.
	 */
	private function buildProductIdMatchSql(string $alias, int $product_id): string {
		global $wpdb;
		$product_id = intval($product_id);
		return " (json_extract(".$alias.".meta, '$.woocommerce.product_id') = ".$product_id.
			" or json_extract(".$alias.".meta, '$.woocommerce.variation_id') = ".$product_id.
			" or exists (select 1 from ".$wpdb->prefix."woocommerce_order_itemmeta vim".
			" where vim.order_item_id = json_extract(".$alias.".meta, '$.woocommerce.item_id')".
			" and vim.meta_key = '_variation_id' and vim.meta_value = '".$product_id."')) ";
	}

	public function getCodesByProductId($product_id) {
		$sql = "select a.*, order_id as o, b.name as list_name ";
		$sql .= " from ".$this->MAIN->getDB()->getTabelle("codes")." a left join ".$this->MAIN->getDB()->getTabelle("lists")." b on a.list_id = b.id";
		$sql .= " where";
		// #015500: variation ids resolve here too (downloadTicketInfosOfProduct
		// accepts any id) — same three-way match as the PRODUCTID: list filter.
		$sql .= " a.meta != '' and ".$this->buildProductIdMatchSql("a", intval($product_id));
		$sql .= " order by a.time";
		$daten = $this->MAIN->getDB()->_db_datenholen($sql);
		foreach($daten as $key => $item) {
			$metaObj = $this->MAIN->getCore()->encodeMetaValuesAndFillObject($item['meta']);
			$order_id = intval($metaObj['woocommerce']['order_id']);
			$daten[$key]['_customer_name'] = $this->getCustomerName($order_id);
		}
		return $daten;
	}
	private function getCodes($data, $request) {
		$sql = "select a.*, order_id as o, b.name as list_name ";
		$sql .= " from ".$this->MAIN->getDB()->getTabelle("codes")." a left join ".$this->MAIN->getDB()->getTabelle("lists")." b on a.list_id = b.id";

		// für datatables
		$length = 0; // wieviele pro seite angezeigt werden sollen (limit)
		if (isset($request['length'])) $length = intval($request['length']);
		$draw = 1; // sequenz zähler, also fortlaufend für jede aktion auf der JS datentabelle
		if (isset($request['draw'])) $draw = intval($request['draw']);
		$start = 0;
		if (isset($request['start'])) $start = intval($request['start']);
		$order_column = "code";

		$displayAdminAreaColumnRedeemedInfo = $this->isOptionCheckboxActive('displayAdminAreaColumnRedeemedInfo');
		$displayAdminAreaColumnBillingName = $this->isOptionCheckboxActive('displayAdminAreaColumnBillingName');
		$displayAdminAreaColumnBillingCompany = $this->isOptionCheckboxActive('displayAdminAreaColumnBillingCompany');
		$displayAdminAreaColumnOrderItemFields = $this->isOptionCheckboxActive('displayAdminAreaColumnOrderItemFields');

		if (isset($request['order'])) {
			$order_columns = array('', '', 'code');
			if ($displayAdminAreaColumnBillingName) $order_columns[] = '';
			if ($displayAdminAreaColumnBillingCompany) $order_columns[] = '';
			$order_columns[] = 'list_name';
			$order_columns[] = 'time';
			$order_columns[] = 'redeemed';
			if ($displayAdminAreaColumnRedeemedInfo) $order_columns[] = '';
			$order_columns[] = 'order_id';
			if ($displayAdminAreaColumnOrderItemFields) $order_columns[] = '';
			$order_columns[] = '';
			$order_columns[] = 'aktiv';
			$order_column = $order_columns[intval($request['order'][0]['column'])];
		}
		$order_dir = "asc";
		if (isset($request['order']) && $request['order'][0]['dir'] == 'desc') $order_dir = "desc";
		$search = "";
		if (isset($request['search'])) $search = (string) $request['search']['value'];

		$where = "";
		if ($search != "") {
			$sql .= " where 1=1 ";

			$search_elements = explode("&", $search);
			foreach($search_elements as $search_element) {
				$nomatch = true;
				$search_element = trim($search_element);
				$orig_search_element = $search_element;

				$matches = [];
				preg_match('/\s?LIST:\s*([0-9]*)/', $search_element, $matches);
				if ($matches && count($matches) > 1) {
					$search_element = str_replace($matches[0], "", $search_element);
					$list_id = intval($matches[1]);
					$where .= " and a.list_id = ".$list_id." ";
					$nomatch = false;
				} else {
					preg_match('/\s?LIST:\s*\*/', $search_element, $matches);
					if ($matches && count($matches) > 1) {
						$search_element = str_replace($matches[0], "", $search_element);
						$where .= " and a.list_id > 0 ";
						$nomatch = false;
					}
				}
				preg_match('/\s?ORDERID:\s*([0-9]+)/', $search_element, $matches);
				if ($matches && count($matches) > 1) {
					$search_element = str_replace($matches[0], "", $search_element);
					$order_id = intval($matches[1]);
					$where .= " and a.order_id = ".$order_id." ";
					$nomatch = false;
				} else {
					preg_match('/\s?ORDERID:\s*\*/', $search_element, $matches);
					if ($matches && count($matches) > 0) {
						$search_element = str_replace($matches[0], "", $search_element);
						$where .= " and a.order_id > 0 ";
						$nomatch = false;
					}
				}
				preg_match('/\s?CVV:\s*([^\s]*)/', $search_element, $matches);
				if ($matches && count($matches) > 1) {
					$search_element = str_replace($matches[0], "", $search_element);
					$cvv = $matches[1];
					$where .= " and a.cvv = '".sanitize_text_field($cvv)."' ";
					$nomatch = false;
				}
				preg_match('/\s?STATUS:\s*([0-9]*)/', $search_element, $matches);
				if ($matches && count($matches) > 1) {
					$search_element = str_replace($matches[0], "", $search_element);
					$status = intval($matches[1]);
					$where .= " and a.aktiv = ".$status." ";
					$nomatch = false;
				}
				preg_match('/\s?REDEEMED:\s*([0-1]*)/', $search_element, $matches);
				if ($matches && count($matches) > 1) {
					$search_element = str_replace($matches[0], "", $search_element);
					$status = intval($matches[1]);
					$where .= " and a.redeemed = ".$status." ";
					$nomatch = false;
				}
				preg_match('/\s?USERID:\s*([0-9]*)/', $search_element, $matches);
				if ($matches && count($matches) > 1) {
					$search_element = str_replace($matches[0], "", $search_element);
					$user_id = intval($matches[1]);
					$where .= " and a.user_id = ".$user_id." ";
					$nomatch = false;
				}
				preg_match('/\s?CUSTOMER:\s*([^\s]*)/', $search_element, $matches);
				if ($matches && count($matches) > 1) {
					$search_element = str_replace($matches[0], "", $search_element);
					$result = $this->MAIN->getCore()->getUserIdsForCustomerName($matches[1]);

					$has_user_ids = count($result['user_ids']) > 0;
					$has_order_ids = count($result['order_ids']) > 0;

					if ($has_user_ids || $has_order_ids) {
						$conditions = [];
						if ($has_user_ids) {
							$conditions[] = "json_extract(a.meta, '$.woocommerce.user_id') IN (".join(",", $result['user_ids']).")";
						}
						if ($has_order_ids) {
							// Guest orders: search by order_id instead of user_id
							$conditions[] = "json_extract(a.meta, '$.woocommerce.order_id') IN (".join(",", $result['order_ids']).")";
						}
						$where .= " AND (" . join(" OR ", $conditions) . ")";
						$nomatch = false;
					} else {
						// No matches - return no results
						$where .= " AND 1=0";
						$nomatch = false;
					}
				}
				preg_match('/\s?PRODUCTID:\s*([0-9]*)/', $search_element, $matches);
				if ($matches && count($matches) > 1) {
					$search_element = str_replace($matches[0], "", $search_element);
					$product_id = intval($matches[1]);
					// #015500: PRODUCTID also matches a product VARIATION id (Woo
					// variable products) — see buildProductIdMatchSql().
					$where .= " and ".$this->buildProductIdMatchSql("a", $product_id);
					$nomatch = false;
				}
				preg_match('/\s?AUTHTOKEN:\s*([0-9]+)/', $search_element, $matches);
				if ($matches && count($matches) > 1) {
					$search_element = str_replace($matches[0], "", $search_element);
					$authtoken_id = intval($matches[1]);
					$where .= " and json_extract(a.meta, '$.wc_ticket.redeemed_via_authtoken_id') = ".$authtoken_id." ";
					$nomatch = false;
				}
				preg_match('/\s?DAYPERTICKET:\s*([^\s]*)/', $search_element, $matches);
				if ($matches && count($matches) > 1) {
					$search_element = str_replace($matches[0], "", $search_element);
					$json_search_value = $matches[1];
					$where .= " and json_extract(a.meta, '$.wc_ticket.is_daychooser') = 1 and json_unquote(json_extract(a.meta, '$.wc_ticket.day_per_ticket')) like '".sanitize_text_field($json_search_value)."%' ";
					$nomatch = false;
				}

				preg_match('/\s?RSVP:\s*([0-9]+)/', $search_element, $matches);
				if ($matches && count($matches) > 1) {
					// RSVP filter of the ticket overview (3.5.0 R2, plan
					// Kernidee 5): 1 = registered (all live RSVP tickets),
					// 2 = came (redeemed), 3 = not came (redeem still open).
					// The marker lives on the ticket's internal-order meta
					// snapshot (stamped at the R2 completion) — a cancelled
					// registration's tickets are freed back to the pool by
					// the storno and drop out of all three views.
					$search_element = str_replace($matches[0], "", $search_element);
					$rsvpFilter = intval($matches[1]);
					$where .= " and json_extract(a.meta, '$.internal_order.rsvp') = 1 ";
					if ($rsvpFilter == 2) $where .= " and a.redeemed = 1 ";
					if ($rsvpFilter == 3) $where .= " and a.redeemed = 0 ";
					$nomatch = false;
				}

				$where .= apply_filters( $this->MAIN->_add_filter_prefix.'admin_getCodes_searchword', "", $orig_search_element, $where);

				if ($nomatch == false) {
					$search = str_replace($orig_search_element, "", $search);
				}
			}
			$search = trim(str_replace("&", "", $search));

			if ($search != "") {
				// CVE-2026-115870 class fix: prepare() + esc_like() instead
				// of concatenated slashed values (the slashed $search went
				// into b.name/a.time raw; clearCode() must only normalize
				// the code lookup, never act as an SQL escaper).
				global $wpdb;
				$likeCode = '%' . $wpdb->esc_like($this->MAIN->getCore()->clearCode($search)) . '%';
				$likeName = '%' . $wpdb->esc_like($search) . '%';
				$where .= $wpdb->prepare(
					" and (a.code like %s or b.name like %s or a.time like %s ",
					$likeCode, $likeName, $likeName
				);
				if (intval($search) > 0) {
					$where .= " or a.order_id = ".intval($search)." ";
				}
				$where .= ") ";
			}

			$sql .= $where;
		}
		if ($order_column != "") $sql .= " order by ".$order_column." ".$order_dir;
		if ($length > 0)
			$sql .= " limit ".$start.", ".$length;

		$daten = $this->MAIN->getDB()->_db_datenholen($sql);
		$recordsTotal = $this->MAIN->getDB()->_db_getRecordCountOfTable('codes');
		$recordsTotalFilter = $recordsTotal;
		if (!empty($where)) {
			$sql = "select count(a.id) as anzahl
					from
					".$this->MAIN->getDB()->getTabelle("codes")." a left join
					".$this->MAIN->getDB()->getTabelle("lists")." b on a.list_id = b.id
					where 1=1 ".$where;
			list($d) = $this->MAIN->getDB()->_db_datenholen($sql);
			$recordsTotalFilter = $d['anzahl'];
		}
		$redeemedRecordsTotal = $this->MAIN->getDB()->_db_getRecordCountOfTable('codes', 'redeemed = 1');
		$redeemedRecordsFiltered = $redeemedRecordsTotal;
		if (!empty($where)) {
			$sql = "select count(a.id) as anzahl
			from
			(select * from ".$this->MAIN->getDB()->getTabelle("codes")." where redeemed = 1) a left join
			".$this->MAIN->getDB()->getTabelle("lists")." b on a.list_id = b.id
			where 1=1 ".$where;
			list($d) = $this->MAIN->getDB()->_db_datenholen($sql);
			$redeemedRecordsFiltered = $d['anzahl'];
		}

		if ($displayAdminAreaColumnOrderItemFields) {
			// Was ein Add-on-Plugin an der Bestellzeile abgefragt hat. Der Wert gehoert
			// zur Position, nicht zum einzelnen Ticket - deshalb heisst die Spalte nach
			// der Bestellposition und nicht nach dem Gast.
			$orderManager = $this->MAIN->getWC()->getOrderManager();
			$had_error = false;
			foreach($daten as $key => $item) {
				$daten[$key]['_order_item_fields'] = "";
				try {
					$parts = [];
					foreach ($orderManager->getOrderItemExtraFields($item) as $field) {
						$parts[] = $field['key'].': '.$field['value'];
					}
					$daten[$key]['_order_item_fields'] = join(' · ', $parts);
				} catch (Exception $e) {
					if ($had_error == false) {
						$this->logErrorToDB($e->getMessage());
					}
					$had_error = true;
				}
			}
		}
		if ($displayAdminAreaColumnBillingName) {
			$had_error = false;
			foreach($daten as $key => $item) {
				$daten[$key]['_customer_name'] = "";
				if ($item['order_id'] > 0) {
					try {
						$daten[$key]['_customer_name'] = $this->getCustomerName($item['order_id']);
					} catch (Exception $e) {
						if ($had_error == false) {
							$this->logErrorToDB($e->getMessage());
						}
						$had_error = true;
					}
				}
			}
		}
		if ($displayAdminAreaColumnBillingCompany) {
			$had_error = false;
			foreach($daten as $key => $item) {
				$daten[$key]['_customer_company'] = "";
				if ($item['order_id'] > 0) {
					try {
						$daten[$key]['_customer_company'] = $this->getCompanyName($item['order_id']);
					} catch (Exception $e) {
						if ($had_error == false) {
							$this->logErrorToDB($e->getMessage());
						}
						$had_error = true;
					}
				}
			}
		}
		if ($displayAdminAreaColumnRedeemedInfo) {
			$products_max_redeem_amounts = []; // cache
			foreach($daten as $key => $item) {
				if (!isset($item['meta']) || empty($item['meta'])) {
					$daten[$key]['meta'] = $this->MAIN->getCore()->json_encode_with_error_handling($this->MAIN->getCore()->getMetaObject());
				}
				$redeemAmount = $this->getRedeemAmount($item, $products_max_redeem_amounts);
				$daten[$key]['_redeemed_counter'] = $redeemAmount['_redeemed_counter'];
				$daten[$key]['_max_redeem_amount'] = $redeemAmount['_max_redeem_amount'];
				$products_max_redeem_amounts = $redeemAmount['cache'];
			}
		}

		return ["draw"=>$draw,
				"recordsTotal"=>intval($recordsTotal),
				"recordsFiltered"=>intval($recordsTotalFilter),
				"redeemedRecordsTotal"=>intval($redeemedRecordsTotal),
				"redeemedRecordsFiltered"=>intval($redeemedRecordsFiltered),
				"data"=>$daten];
	}
	public function getCustomerName($order_id) {
		$ret = "";
		$order_id = intval($order_id);
		if ($order_id > 0) {
			if (!isset($this->_CACHE['order'])) {
				$this->_CACHE['order'] = ['getCustomerName'=> [] ];
			}
			if (!isset($this->_CACHE['order']['getCustomerName'])) {
				$this->_CACHE['order']['getCustomerName'] = [];
			}
			if (isset($this->_CACHE['order']['getCustomerName'][$order_id])) {
				$ret = $this->_CACHE['order']['getCustomerName'][$order_id];
			} else {
				try {
					$order = wc_get_order( $order_id );
					if ($order != null) {
						//$ret = $order->get_billing_company()." ".$order->get_billing_last_name();
						// Security (26.11.2026, Security-Sweep): the billing name comes from
						// the guest at checkout and WooCommerce stores it unfiltered. It was
						// handed to the admin UI raw (DataTables column, print view), where
						// it is parsed as HTML -> stored XSS against the admin session.
						// esc_html() here covers every sink at once.
						$ret = esc_html($order->get_formatted_billing_full_name());
					} else {
						$ret = __('Order not found', 'event-tickets-with-ticket-scanner');
					}
				} catch (Exception $e) {
					//$this->logErrorToDB($e->getMessage());
				}
				$this->_CACHE['order']['getCustomerName'][$order_id] = $ret;
			}
		}

		$ret = apply_filters( $this->MAIN->_add_filter_prefix.'admin_getCustomerName', $ret, $order_id);
		return $ret;
	}
	public function getCompanyName($order_id) {
		$ret = "";
		$order_id = intval($order_id);
		if ($order_id > 0) {
			try {
				$order = wc_get_order( $order_id );
				if ($order != null) {
					// Security (26.11.2026, Security-Sweep): see getCustomerName() — the
					// company name is guest-controlled at checkout and must not reach
					// the admin UI as raw HTML.
					$ret = esc_html($order->get_billing_company());
				}
			} catch (Exception $e) {}
		}
		$ret = apply_filters( $this->MAIN->_add_filter_prefix.'admin_getCompanyName', $ret, $order_id);
		return $ret;
	}
	public function getRedeemAmount($codeObj, $cache=[]) {
		$ret = ["_redeemed_counter"=>0, "_max_redeem_amount"=>0];
		if (isset($codeObj['metaObj'])) {
			$metaObj = $codeObj['metaObj'];
		} else {
			if (!isset($codeObj['meta'])) throw new Exception("meta object is missing: ".__METHOD__);
			$metaObj = $this->MAIN->getCore()->encodeMetaValuesAndFillObject($codeObj['meta']);
		}
		if ($metaObj['wc_ticket']['is_ticket'] == 1) {
			$ret['_redeemed_counter'] = count($metaObj['wc_ticket']['stats_redeemed']);
			$product_id = intval($metaObj['woocommerce']['product_id']);
			if ($product_id > 0) {
				if (!isset($cache[$product_id])) {
					$cache[$product_id] = intval(get_post_meta( $product_id, 'saso_eventtickets_ticket_max_redeem_amount', true ));
				}
				$ret['_max_redeem_amount'] = $cache[$product_id];
			}
		}
		$ret['cache'] = $cache;
		return $ret;
	}
	private function _addCode($newcode, $list_id=0) {
		$cvv = "";
		$teile = explode(";", $newcode);
		if (count($teile) > 1) {
			$newcode = trim($teile[0]);
			$cvv = trim($teile[1]);
		}
		$code = $this->MAIN->getCore()->clearCode($newcode);
		if (empty($code)) {
			throw new Exception(esc_html__('Code is empty', 'event-tickets-with-ticket-scanner'));
		}
		try {
			$this->MAIN->getCore()->retrieveCodeByCode($code, false);
		} catch(Exception $e) { // not found -> add new
			$this->MAIN->getCore()->checkCodesSize();
			$felder = ["code"=>$code, "code_display"=>$newcode, "cvv"=>$cvv, "aktiv"=>1, "time"=>wp_date("Y-m-d H:i:s"), "meta"=>"", "list_id"=>$list_id];
			$this->MAIN->getBase()->increaseGlobalTicketCounter();
			return $this->MAIN->getDB()->insert("codes", $felder);
		}
		throw new Exception("#205 ".esc_html__('code exists already', 'event-tickets-with-ticket-scanner'));
	}

	public function addCodeFromListForOrder($list_id, $order_id, $product_id = 0, $item_id = 0, $formatterValues="", $variation_id = 0) {
		// item_id is in der order der eintrag
		$list_id = intval($list_id);
		if ($list_id == 0) throw new Exception("#602 list id is invalid");
		$listObj = $this->getList(['id'=>$list_id]); // throws #104, #105
		// uses a list to define the autogenerated code, that will be taken (if not used codes exists) or store a new generated code to the list
		$data = ["code"=>"", "list_id"=>$list_id, "order_id"=>$order_id, "semaphorecode"=>""]; // semaphorecode wird beim speichern wieder frei gemacht
		$id = 0;
		$reusedCode = false;
		// check if option is activate to reuse not purchased codes from the code list assigned to the woocommerce product
		if ($this->isOptionCheckboxActive('wcassignmentReuseNotusedCodes')) {
			// semaphore to prevent stealing code on heavy loaded servers
			// CWE-338 (DIG-1762): CSPRNG instead of md5(PasswortGenerieren() + microtime() + rand());
			// PasswortGenerieren() itself uses rand()/shuffle(), so the whole expression was
			// non-cryptographic. random_bytes(16) yields the same 32 hex chars (column is varchar(50)).
			$semaphorecode = bin2hex(random_bytes(16));
			$rescueCounter = 0;
			while($rescueCounter < 50) {
				// get a code from the list with order_id = 0
				$sql = "select id from ".$this->MAIN->getDB()->getTabelle("codes")." where
						order_id = 0 and semaphorecode = '' and
						list_id = ".$list_id."
						limit 1";
				$d = $this->MAIN->getDB()->_db_datenholen($sql);
				if (count($d) == 0) {
					break; // if no unregistered code could be found => create a new one
				} else {
					//if (SASO_EVENTTICKETS::issetRPara('a') && SASO_EVENTTICKETS::getRequestPara('a') == 'testing') echo "<p>FOUND UNUSED</p>";
					// update it with a random code if not already a code is assigned
					$this->MAIN->getDB()->update("codes", ['semaphorecode'=>$semaphorecode], ['id'=>$d[0]['id'], 'semaphorecode'=>'']);
					// retrieve the code again and check if the random code could be set
					$sql = "select id, code_display, semaphorecode from ".$this->MAIN->getDB()->getTabelle("codes")." where id = ".$d[0]['id'];
					$d = $this->MAIN->getDB()->_db_datenholen($sql);
					// if not managed to add the random code do it again
					if ($d[0]['semaphorecode'] == $semaphorecode) {
						if ($semaphorecode == "") break; // semaphorecode is empty => create a new serial
						// set the $id
						$id = intval($d[0]['id']);
						$data['code'] = $d[0]['code_display'];
						$reusedCode = true;
						// too clean up again after the testing // $this->MAIN->getDB()->update("codes", ['semaphorecode'=>''], ['id'=>$d[0]['id']]);
						break; // done
					}
				}
				$rescueCounter++;
			}
		}
		if (SASO_EVENTTICKETS::issetRPara('a') && SASO_EVENTTICKETS::getRequestPara('a') == 'testing') {
			/*
			echo(esc_html($id));
			if ($id > 0) {
				print_r($this->MAIN->getCore()->retrieveCodeById($id, true));
			}

			$this->MAIN->getDB()->update("codes", ['semaphorecode'=>""], ['list_id'=>$list_id, 'order_id'=>0]);
			$sql = "select * from ".$this->MAIN->getDB()->getTabelle("codes")." where
					order_id = 0 and
					list_id = ".$list_id;
			$d = $this->MAIN->getDB()->_db_datenholen($sql);
			print_r($d);
			if ($id == 0) {
				echo "no reusabel code found";
				exit;
			}
			*/
		}

		if ($id == 0 && empty($data['code'])) {
			// check if serial code formatter is active
			if (empty($formatterValues)) {
				$metaObj = $this->MAIN->getCore()->encodeMetaValuesAndFillObjectList($listObj['meta']);
				if ($metaObj['formatter']['active'] == 1) {
					$formatterValues = stripslashes($metaObj['formatter']['format']);
				}
			}

			$counter = 0;
			while($counter < 500) {
				$counter++;
				$data["code"] = $this->generateCode($formatterValues);
				try {
					$id = $this->addCode($data);
					// Check if counter exceeded threshold (50% warning)
					if ($counter > 250) {
						$this->checkAndSaveFormatWarning($list_id, $counter, 'format_limit_threshold_warning');
					}
					break;
				} catch(Exception $e) {
					// code exists already, try a new one
					if (substr($e->getMessage(), 0, 5) == "#208 ") { // no premium and limit exceeded
						$data["code"] = $this->getOptionValue('wcassignmentTextNoCodePossible', __("Please contact our support for the ticket/code", 'event-tickets-with-ticket-scanner'));
						return $data["code"];
					}
				}
			}

			// If loop exhausted without finding a unique code (all 500 attempts produced duplicates)
			if ($id == 0 && $counter >= 500) {
				$this->checkAndSaveFormatWarning($list_id, $counter, 'format_end_warning');
				$data["code"] = $this->getOptionValue('wcassignmentTextNoCodePossible', __("Please contact our support for the ticket/code", 'event-tickets-with-ticket-scanner'));
				return $data["code"];
			}
		}
		//if (SASO_EVENTTICKETS::issetRPara('a') && SASO_EVENTTICKETS::getRequestPara('a') == 'testing') exit;

		if ($id > 0) {
			// Lazy cleanup on reuse (Saso 2026-09-10, same as Serial Codes): a ticket
			// re-drawn from the pool may still carry registration/usage remains from a
			// refund that ran before the refund-cleanup knew how to clear them. Only
			// re-used tickets are touched, and only when remains actually exist —
			// the new order must not inherit the previous owner.
			if ($reusedCode) {
				try {
					$stale = $this->MAIN->getCore()->retrieveCodeById($id, true);
					$staleMeta = $this->MAIN->getCore()->encodeMetaValuesAndFillObject($stale['meta'], $stale);
					$hasRemains = (
						intval($stale['user_id']) !== 0
						|| !empty($staleMeta['user']['value'])
						|| !empty($staleMeta['user']['reg_ip'])
						|| intval($staleMeta['user']['reg_approved']) !== 0
						|| !empty($staleMeta['user']['reg_request'])
						|| !empty($staleMeta['used']['reg_ip'])
						|| !empty($staleMeta['used']['reg_request'])
						|| intval($staleMeta['confirmedCount']) !== 0
					);
					if ($hasRemains) {
						$this->removeUserRegistrationFromCode(['code'=>$data['code']]);
						$this->removeUsedInformationFromCode(['code'=>$data['code']]);
					}
				} catch (Exception $e) {
					// best effort: never block the assignment on cleanup
				}
			}

			// Auto-generate CVV when the product has the "Require CVV at scanner"
			// option on — extracted to Core for SRP and to be testable in isolation.
			$this->MAIN->getCore()->maybeGenerateCVVForCode($id, $product_id);
			$this->editCode($data); // order_id wird nicht beim anlegen gespeichert, deswegen hier nochmal ein update
			$codeObj = $this->addWoocommerceInfoToCode([
											'code'=>$data["code"],
											'list_id'=>$list_id,
											'order_id'=>$order_id,
											'product_id'=>$product_id,
											'item_id'=>$item_id,
											'variation_id'=>intval($variation_id)
											]);
			if ($this->MAIN->isPremium() && method_exists($this->MAIN->getPremiumFunctions(), 'addCodeFromListForOrderAfter')) {
				$codeObj = $this->MAIN->getPremiumFunctions()->addCodeFromListForOrderAfter($codeObj);
			}

			$this->MAIN->getCore()->triggerWebhooks(17, $codeObj);

			return $data["code"];
		}
		throw new Exception("#601 ".esc_html__('code could not be generated and stored', 'event-tickets-with-ticket-scanner'));
	}
	private function generateCode($formatterValues="") {
		$datePrefix = $this->encodeDateToLetters();
		// CWE-338 (DIG-1762): CSPRNG instead of md5(time()."_".rand()), which was
		// predictable from wall-clock time + process ordering. random_bytes(5) yields
		// the same 10 uppercase hex chars, so the printed code format stays identical.
		$code = $datePrefix . '-' . implode('-', str_split(strtoupper(bin2hex(random_bytes(5))), 5));
		if (!empty($formatterValues) || $this->isOptionCheckboxActive("wcassignmentUseGlobalSerialFormatter")) {
			if (empty($formatterValues)) {
				$codeFormatterJSON = $this->getOptionValue('wcassignmentUseGlobalSerialFormatter_values');
			} else {
				$codeFormatterJSON = $formatterValues;
			}
			// The options layer decodes JSON values into arrays
			// (_loadSingleOption / _applyDbCacheToOption) and list meta can carry
			// a decoded array as well — json_decode() on an array is a TypeError
			// (fatal 500 via addInternalOrder, seen 2026-09-14). Normalize: an
			// array is already the decoded formatter object, re-encode it.
			if (is_array($codeFormatterJSON)) {
				$codeFormatterJSON = wp_json_encode($codeFormatterJSON);
			}
			// check ob formatter infos gespeichert
			if (!empty($codeFormatterJSON)) {
				// check ob man das JSON erstellen kann
				$obj = json_decode($codeFormatterJSON, true);
				if (is_array($obj)) {
					// bauen den code
					$laenge = 0;
					if (isset($obj['input_amount_letters'])) $laenge = intval($obj['input_amount_letters']);
					if ($laenge == 0) $laenge = 12;
					$charset = join("", range("a", "z"));
					$letterStyle = 0;
					if (isset($obj['input_letter_style'])) $letterStyle = intval($obj['input_letter_style']);
					if ($letterStyle == 1) $charset = strtoupper($charset);
					if ($letterStyle == 3) $charset .= strtoupper($charset);
					$withnumbers = 0;
					if (isset($obj['input_include_numbers'])) $withnumbers = intval($obj['input_include_numbers']);
					if ($withnumbers == 2) $charset .= '0123456789';
					if ($withnumbers == 3) $charset = '0123456789';
					$exclusion = 0;
					if (isset($obj['input_letter_excl'])) $exclusion = intval($obj['input_letter_excl']);
					if ($exclusion == 2) {
						$charset = str_ireplace(['i','l','o','p','q'], "", $charset);
					}
					$letters = str_split($charset);
					$code = "";
					for ($a=0;$a<$laenge;$a++) {
				        shuffle($letters);
				        $zufallszahl = wp_rand(0, count($letters)-1);
				        $buchstabe = $letters[$zufallszahl];
				        $code .= $buchstabe;
					}

					// add delimiter to the code
					$serial_delimiter = 0;
					if (isset($obj['input_serial_delimiter'])) $serial_delimiter = intval($obj['input_serial_delimiter']);
					if ($serial_delimiter > 0) {
						$serial_delimiter_space = 3;
						if (isset($obj['input_serial_delimiter_space'])) $serial_delimiter_space = intval($obj['input_serial_delimiter_space']);
						$delimiter = ['','-',' ',':'][$serial_delimiter - 1];
						$codeLetters = str_split($code);
						$chunks = array_chunk($codeLetters, $serial_delimiter_space);
						$codeChunks = [];
						foreach($chunks as $chunk) {
							$codeChunks[] = join("", $chunk);
						}
						$code = join($delimiter, $codeChunks);
					}

					// prefix
					if (isset($obj['input_prefix_codes']) && trim($obj['input_prefix_codes']) !== '') {
						$prefix_code = trim($obj['input_prefix_codes']);
						$prefix_code = str_replace(" ", "_", $prefix_code);
						$prefix_code = $this->replacePlaceholderForCode($prefix_code);
						$prefix_code = str_replace("/", "-", $prefix_code);
						$code = $prefix_code.$code;
					} else {
						// No prefix configured: add date prefix to avoid collisions
						$code = $datePrefix . '-' . $code;
					}
				}
			}
		}
		return $code;
	}

	/**
	 * Encode current date as 5 uppercase letters (base-26, days since 2020-01-01)
	 * Covers ~32,000 years. Same day = same prefix = partitioned address space.
	 * @return string e.g. "AADIL" for 2026-02-24
	 */
	private function encodeDateToLetters(): string {
		$today = wp_date('Y-m-d');
		$daysSinceRef = max(0, (int)((strtotime($today) - strtotime('2020-01-01')) / 86400));
		$chars = '';
		for ($i = 0; $i < 5; $i++) {
			$chars = chr(65 + ($daysSinceRef % 26)) . $chars;
			$daysSinceRef = intdiv($daysSinceRef, 26);
		}
		return $chars;
	}
	private function replacePlaceholderForCode($code) {
		$time = time();
		$code = str_replace("{TIMESTAMP}", $time, $code);
		$code = str_replace("{Y}", wp_date("Y", $time), $code);
		$code = str_replace("{m}", wp_date("m", $time), $code);
		$code = str_replace("{d}", wp_date("d", $time), $code);
		$code = str_replace("{H}", wp_date("H", $time), $code);
		$code = str_replace("{i}", wp_date("i", $time), $code);
		$code = str_replace("{s}", wp_date("s", $time), $code);
		return $code;
	}
	public function addRetrictionCodeToOrder($code, $list_id, $order_id, $product_id = 0, $item_id = 0) {
		if (!empty($code)) {
			return $this->addWoocommerceInfoToCode([
										'code'=>$code,
										'list_id'=>intval($list_id),
										'order_id'=>$order_id,
										'product_id'=>$product_id,
										'item_id'=>$item_id,
										'is_restriction_purchase'=>1
										]);
		}
	}
	private function addWoocommerceInfoToCode($data, $trigger_webhooks = true) {
		// $data = ['code'=>$data["code"], 'list_id'=>$list_id, 'order_id'=>$order_id, 'product_id'=>$product_id, 'item_id'=>$item_id]
		if (!isset($data['code'])) throw new Exception("#9601 code parameter is missing");
		if (!isset($data['order_id'])) throw new Exception("#9602 order id parameter is missing");
		//if (!isset($data['product_id'])) throw new Exception("#9603 product id is missing");
		//if (!isset($data['item_id'])) throw new Exception("#9604 item id is missing"); // position within the order
		$codeObj = $this->MAIN->getCore()->retrieveCodeByCode($data['code']);
		$metaObj = $this->MAIN->getCore()->encodeMetaValuesAndFillObject($codeObj['meta'], $codeObj);

		$key = 'woocommerce';
		if (isset($data['is_restriction_purchase']) && $data['is_restriction_purchase'] == 1) {
			$key = 'wc_rp';
		}

		$order = wc_get_order( $data['order_id'] );
		$metaObj[$key] = ['order_id'=>$data['order_id'], 'creation_date'=>wp_date("Y-m-d H:i:s"), 'creation_date_tz'=>wp_timezone_string()];
		if (isset($data['product_id'])) $metaObj[$key]['product_id'] = $data['product_id'];
		if (isset($data['item_id'])) $metaObj[$key]['item_id'] = $data['item_id'];
		// #015500: persist the variation id of variable-product purchases so
		// PRODUCTID: filters and exports resolve variations without the
		// order-itemmeta fallback. Only stored when actually set (> 0).
		if (isset($data['variation_id']) && intval($data['variation_id']) > 0) $metaObj[$key]['variation_id'] = intval($data['variation_id']);
		$metaObj[$key]['user_id'] = intval($order->get_user_id());

		$codeObj['meta'] = $this->MAIN->getCore()->json_encode_with_error_handling($metaObj);
		$db = $this->MAIN->getDB();
		if (method_exists($db, 'update_guarded')) {
			// Optimistic Locking (#015355): Meta nur schreiben, wenn meta_lock
			// unverändert ist. Zwischen Lesen und Schreiben kann ein paralleler
			// Writer (zweiter Order-Prozess, Scanner, Premium) die Meta bereits
			// weitergeschrieben haben — dann frisch lesen und den eigenen Block
			// auf den frischen Stand erneut anwenden, statt ihn zu überbügeln.
			$affected = $db->update_guarded("codes", ["meta"=>$codeObj['meta']], ['id'=>intval($codeObj['id'])], isset($codeObj['meta_lock']) ? $codeObj['meta_lock'] : "");
			if ($affected === 0) {
				$frisch = $this->MAIN->getCore()->retrieveCodeByCode($data['code']);
				$frischMeta = $this->MAIN->getCore()->encodeMetaValuesAndFillObject($frisch['meta'], $frisch);
				$frischMeta[$key] = $metaObj[$key]; // unser Block ist ein Voll-Ersatz
				$frisch['meta'] = $this->MAIN->getCore()->json_encode_with_error_handling($frischMeta);
				$db->update_guarded("codes", ["meta"=>$frisch['meta']], ['id'=>intval($frisch['id'])], isset($frisch['meta_lock']) ? $frisch['meta_lock'] : "");
				$codeObj = $frisch;
			}
		} else {
			$this->MAIN->getDB()->update("codes", ["meta"=>$codeObj['meta']], ['id'=>$codeObj['id']]);
		}

		if($trigger_webhooks) {
			$this->MAIN->getCore()->triggerWebhooks(10, $codeObj);
		}

		do_action( $this->MAIN->_do_action_prefix.'admin_addWoocommerceInfoToCode', $data, $codeObj );

		return $codeObj;
	}
	public function removeWoocommerceOrderInfoFromCode($data) {
		if (!isset($data['code'])) throw new Exception("#9611 code parameter is missing");
		if (class_exists( 'WooCommerce' )) {
			// include Woocommerce file for delete
			if ( !function_exists( 'wc_get_order' ) ) {
				require_once WP_PLUGIN_DIR . '/woocommerce/includes/wc-order-functions.php';
			}
			// include Woocommerce file for delete
			if ( !function_exists( 'wc_delete_order_item_meta' ) ) {
				require_once WP_PLUGIN_DIR . '/woocommerce/includes/wc-order-item-functions.php';
			}
		}
		// lade code
		$codeObj = $this->MAIN->getCore()->retrieveCodeByCode($data['code']);
		$metaObj = $this->MAIN->getCore()->encodeMetaValuesAndFillObject($codeObj['meta'], $codeObj);
		if ($codeObj['order_id'] > 0 || $metaObj['woocommerce']['order_id'] > 0) {

				// extrahiere item id
				$item_id = isset($metaObj['woocommerce']['item_id']) ? $metaObj['woocommerce']['item_id'] : 0;
				if ($item_id > 0) {

					$existingCodes = wc_get_order_item_meta($item_id , '_saso_eventtickets_product_code', true);
					if (!empty($existingCodes)) {
						$codes = explode(",", $existingCodes);
						$public_ticket_ids_value = wc_get_order_item_meta($item_id , '_saso_eventtickets_public_ticket_ids', true);
						$existing_plublic_ticket_ids = explode(",", $public_ticket_ids_value);
						$_saso_eventtickets_daychooser = wc_get_order_item_meta($item_id , '_saso_eventtickets_daychooser', true);
						$existing_saso_eventtickets_daychooser = explode(",", $_saso_eventtickets_daychooser);
						$public_ticket_ids = [];
						$daychooser = [];
						$new_codes = [];
						// an der Bestellposition steht die Nummer in der Anzeigeform (mit Trennzeichen),
						// im Datensatz ohne - beide Formen vergleichen, sonst trifft der Filter nie zu
						$code_to_remove = trim($codeObj["code"]);
						$code_display_to_remove = isset($codeObj["code_display"]) ? trim($codeObj["code_display"]) : "";
						foreach($codes as $idx => $code) {
							$code = trim($code);
							if ($code != $code_to_remove && ($code_display_to_remove === "" || $code != $code_display_to_remove)) { // do not re-add the ticket number, that need to be removed
								$new_codes[] = $code;
								// die drei Listen laufen ueber denselben Index: fuer jede behaltene
								// Nummer muss auch dann ein Platz belegt werden, wenn die oeffentliche
								// Nummer oder der Tag fehlt - sonst verschieben sie sich gegeneinander
								$public_ticket_ids[] = isset($existing_plublic_ticket_ids[$idx]) ? $existing_plublic_ticket_ids[$idx] : "";
								$daychooser[] = isset($existing_saso_eventtickets_daychooser[$idx]) ? $existing_saso_eventtickets_daychooser[$idx] : "";
							}
						}
						if (count($new_codes) == 0) {
							$this->MAIN->getWC()->getOrderManager()->deleteCodesEntryOnOrderItem($item_id);
							$this->removeWoocommerceTicketForCode($data);
						} else {
							wc_delete_order_item_meta( $item_id, '_saso_eventtickets_product_code' );
							wc_add_order_item_meta($item_id , '_saso_eventtickets_product_code', implode(",", $new_codes) );
							wc_delete_order_item_meta( $item_id, "_saso_eventtickets_public_ticket_ids" );
							wc_add_order_item_meta($item_id , "_saso_eventtickets_public_ticket_ids", implode(",", $public_ticket_ids) ) ;
							wc_delete_order_item_meta( $item_id, "_saso_eventtickets_daychooser" );
							wc_add_order_item_meta($item_id , "_saso_eventtickets_daychooser", implode(",", $daychooser) ) ;
						}
					}
				}

		}
		// leere meta woocommerce
		$defMeta = $this->MAIN->getCore()->getMetaObject();
		$metaObj['woocommerce'] = $defMeta['woocommerce'];
		$metaObj['wc_ticket'] = $defMeta['wc_ticket'];
		$codeObj['order_id'] = 0;
		$codeObj['meta'] = $this->MAIN->getCore()->json_encode_with_error_handling($metaObj);

		$felder = ['order_id'=>0, 'semaphorecode'=>'', "meta"=>$codeObj['meta']];
		if ($this->MAIN->isPremium() && method_exists($this->MAIN->getPremiumFunctions(), 'removeWoocommerceOrderInfoFromCode')) {
			$felder = $this->MAIN->getPremiumFunctions()->removeWoocommerceOrderInfoFromCode($codeObj, $felder, $data);
		}
		$where = ['id'=>intval($codeObj['id'])];

		$this->MAIN->getDB()->update("codes", $felder, $where);
		$this->MAIN->getCore()->triggerWebhooks(11, $codeObj);
		do_action( $this->MAIN->_do_action_prefix.'admin_removeWoocommerceOrderInfoFromCode', $data, $codeObj );
		return $codeObj;
	}
	public function removeWoocommerceRstrPurchaseInfoFromCode($data) {
		if (!isset($data['code'])) throw new Exception("#9611 code parameter is missing");
		// lade code
		$codeObj = $this->MAIN->getCore()->retrieveCodeByCode($data['code']);
		$metaObj = $this->MAIN->getCore()->encodeMetaValuesAndFillObject($codeObj['meta'], $codeObj);

		// purchase restrictions do not add an order_id to the code level
		if ($metaObj['wc_rp']['order_id'] > 0) {
			if (class_exists( 'WooCommerce' )) {
				// include Woocommerce file for delete
				if ( !function_exists( 'wc_get_order' ) ) {
					require_once WP_PLUGIN_DIR . '/woocommerce/includes/wc-order-functions.php';
				}
				if ( !function_exists( 'wc_delete_order_item_meta' ) ) {
					require_once WP_PLUGIN_DIR . '/woocommerce/includes/wc-order-item-functions.php';
				}
				// extrahiere item id
				$item_id = isset($metaObj['wc_rp']['item_id']) ? $metaObj['wc_rp']['item_id'] : 0;
				if ($item_id > 0) {
					$this->MAIN->getWC()->getOrderManager()->deleteRestrictionEntryOnOrderItem($item_id);
				}
			}
		}

		// leere meta wc_rp
		$defMeta = $this->MAIN->getCore()->getMetaObject();
		$metaObj['wc_rp'] = $defMeta['wc_rp'];
		$codeObj['meta'] = $this->MAIN->getCore()->json_encode_with_error_handling($metaObj);

		$felder = ["meta"=>$codeObj['meta']];
		if ($this->MAIN->isPremium() && method_exists($this->MAIN->getPremiumFunctions(), 'removeWoocommerceRstrPurchaseInfoFromCode')) {
			$felder = $this->MAIN->getPremiumFunctions()->removeWoocommerceRstrPurchaseInfoFromCode($codeObj, $felder, $data);
		}
		$where = ['id'=>intval($codeObj['id'])];

		$this->MAIN->getDB()->update("codes", $felder, $where);
		do_action( $this->MAIN->_do_action_prefix.'admin_removeWoocommerceRstrPurchaseInfoFromCode', $data, $codeObj );
		return $codeObj;
	}
	private function generateOnePDFForTicketsBulk($data) {
		if (!isset($data['codes'])) throw new Exception("#9437 codes parameter is missing");
		if (trim($data['codes']) == "") throw new Exception("#9438 codes cannot be empty");
		$codes = explode(",", $data['codes']);
		$handler = $this->MAIN->getTicketHandler();
		$handler->generateOnePDFForCodes($codes);
	}
	private function generateOnePDFForBadgesBulk($data) {
		if (!isset($data['codes'])) throw new Exception("#9439 codes parameter is missing");
		if (trim($data['codes']) == "") throw new Exception("#9440 codes cannot be empty");
		$codes = explode(",", $data['codes']);
		$handler = $this->MAIN->getTicketHandler();
		$handler->generateOneBadgePDFForCodes($codes);
	}
	private function assignTicketListToTicketsBulk($data) {
		if (!isset($data['codes'])) throw new Exception("#9441 codes parameter is missing");
		if (!is_array($data['codes'])) throw new Exception("#9442 codes must be an array");
		set_time_limit(0);
		$felder = ["list_id"=>intval($data['list_id'])];
		foreach($data['ids'] as $v) {
			$where = ["id"=>intval($v)];
			$ret[$v] = $this->MAIN->getDB()->update("codes", $felder, $where);
		}
		return ["count"=>count($data['codes']), "ret"=>$ret];
	}
	private function removeRedeemWoocommerceTicketForCodeBulk($data) {
		if (!isset($data['codes'])) throw new Exception("#9237 codes parameter is missing");
		if (!is_array($data['codes'])) throw new Exception("#9238 codes must be an array");
		set_time_limit(0);
		$ret = [];
		foreach($data['codes'] as $v) {
			$_data = ['code'=>$v];
			$ret[$v] = $this->removeRedeemWoocommerceTicketForCode($_data);
		}
		return ["count"=>count($data['codes']), "ret"=>$ret];
	}
	public function removeRedeemWoocommerceTicketForCode($data, $codeObj = null) {
		if (!isset($data['code'])) throw new Exception("#9621 code parameter is missing");
		// lade code
		if ($codeObj === null) {
			$codeObj = $this->MAIN->getCore()->retrieveCodeByCode($data['code']);
		}
		$metaObj = $this->MAIN->getCore()->encodeMetaValuesAndFillObject($codeObj['meta'], $codeObj);

		// leere meta wc_ticket
		$defMeta = $this->MAIN->getCore()->getMetaObject();
		$metaObj['used'] = $defMeta['used'];
		$metaObj['wc_ticket']['ip'] = "";
		$metaObj['wc_ticket']['userid'] = 0;
		$metaObj['wc_ticket']['_username'] = "";
		$metaObj['wc_ticket']['redeemed_date'] = "";
		$metaObj['wc_ticket']['redeemed_date_tz'] = "";
		$metaObj['wc_ticket']['redeemed_by_admin'] = 0;
		$metaObj['wc_ticket']['redeemed_via_authtoken_id'] = 0;
		$metaObj['wc_ticket']['set_by_admin'] = 0;
		$metaObj['wc_ticket']['set_by_admin_date'] = "";
		$metaObj['wc_ticket']['set_by_admin_date_tz'] = "";
		$metaObj['wc_ticket']['stats_redeemed'] = [];

		$codeObj['meta'] = $this->MAIN->getCore()->json_encode_with_error_handling($metaObj);

		$felder = ["meta"=>$codeObj['meta'], "redeemed"=>0];
		if ($this->MAIN->isPremium() && method_exists($this->MAIN->getPremiumFunctions(), 'removeRedeemWoocommerceTicketForCode')) {
			$felder = $this->MAIN->getPremiumFunctions()->removeRedeemWoocommerceTicketForCode($codeObj, $felder, $data);
		}
		$where = ['id'=>intval($codeObj['id'])];

		$this->MAIN->getDB()->update("codes", $felder, $where);
		$this->MAIN->getCore()->triggerWebhooks(14, $codeObj);
		return $codeObj;
	}
	public function removeWoocommerceTicketForCode($data) {
		if (!isset($data['code'])) throw new Exception("#9625 code parameter is missing");
		if (class_exists( 'WooCommerce' )) {
			// include Woocommerce file for delete
			if ( !function_exists( 'wc_get_order' ) ) {
				require_once WP_PLUGIN_DIR . '/woocommerce/includes/wc-order-functions.php';
			}
			if ( !function_exists( 'wc_delete_order_item_meta' ) ) {
				require_once WP_PLUGIN_DIR . '/woocommerce/includes/wc-order-item-functions.php';
			}
		}
		// lade code
		$codeObj = $this->MAIN->getCore()->retrieveCodeByCode($data['code']);
		$metaObj = $this->MAIN->getCore()->encodeMetaValuesAndFillObject($codeObj['meta'], $codeObj);
		if ($codeObj['order_id'] > 0 || $metaObj['woocommerce']['order_id'] > 0) {
			if (class_exists( 'WooCommerce' )) {
				// extrahiere item id
				$item_id = isset($metaObj['woocommerce']['item_id']) ? $metaObj['woocommerce']['item_id'] : 0;
				if ($item_id > 0) {
					wc_delete_order_item_meta( $item_id, '_saso_eventtickets_is_ticket' );
				}
			}
		}

		$order_id = intval($metaObj['woocommerce']['order_id']);
		if (class_exists( 'WooCommerce' )) {
			$order = new WC_Order( $order_id );

			// set order note
			$order->add_order_note( "Ticket number: ".$codeObj['code_display']." for order item of product #".intval($metaObj['woocommerce']['product_id'])." removed." );

			$order->update_meta_data( '_saso_eventtickets_order_idcode', "" );
			$order->save();
		}

		// leere meta woocommerce
		$defMeta = $this->MAIN->getCore()->getMetaObject();
		$idcode = $metaObj['wc_ticket']['idcode'];
		$metaObj['wc_ticket'] = $defMeta['wc_ticket'];
		$metaObj['wc_ticket']['idcode'] = $idcode;
		$codeObj['meta'] = $this->MAIN->getCore()->json_encode_with_error_handling($metaObj);

		$felder = ["meta"=>$codeObj['meta']];
		if ($this->MAIN->isPremium() && method_exists($this->MAIN->getPremiumFunctions(), 'removeWoocommerceTicketForCode')) {
			$felder = $this->MAIN->getPremiumFunctions()->removeWoocommerceTicketForCode($codeObj, $felder, $data);
		}
		$where = ['id'=>intval($codeObj['id'])];

		$this->MAIN->getDB()->update("codes", $felder, $where);
		$this->MAIN->getCore()->triggerWebhooks(15, $codeObj);
		do_action( $this->MAIN->_do_action_prefix.'admin_removeWoocommerceTicketForCode', $data, $codeObj );
		return $codeObj;
	}
	/**
	 * Öffentlicher Retry-Wrapper für Optimistic Locking (osTicket #014976-Followup):
	 * bei verlorenem Lock-Rennen (Exception #9650) wird frisch gelesen und erneut
	 * versucht — die komplette Prüf-Logik (max_redeem etc.) läuft im Retry mit
	 * aktuellen Daten erneut.
	 */
	public function redeemWoocommerceTicketForCodeGuarded($data, $expectedLock = "") {
		$versuche = 3;
		for ($i = 0; $i < $versuche; $i++) {
			try {
				return $this->redeemWoocommerceTicketForCode($data);
			} catch (Exception $e) {
				if (strpos($e->getMessage(), "#9650") === false) throw $e;
				usleep(150000 + random_int(0, 100000)); // kurzes Jitter, dann neuer Versuch
			}
		}
		throw new Exception("#9651 concurrent redeem detected, please rescan");
	}

	private function redeemWoocommerceTicketForCode($data) {
		if (!isset($data['code'])) throw new Exception("#9622 code parameter is missing");
		// lade code
		$codeObj = $this->MAIN->getCore()->retrieveCodeByCode($data['code']);
		$codeObj = apply_filters( $this->MAIN->_add_filter_prefix.'filter_setExpirationDateFromDays', $codeObj );
		$metaObj = $this->MAIN->getCore()->encodeMetaValuesAndFillObject($codeObj['meta'], $codeObj);

		$max_redeem_amount = $this->MAIN->getTicketHandler()->getMaxRedeemAmountOfTicket($codeObj);
		if ($max_redeem_amount > 0) {
			$redeemed_counter = count($metaObj['wc_ticket']['stats_redeemed']);
			if ($redeemed_counter >= $max_redeem_amount) {
				throw new Exception(sprintf(/* translators: 1: redeemed ticket counter 2: max redeem possible */esc_html__('Ticket cannot be redeemed anymore. All redeem operations are used up. %1$d of %2$d.', 'event-tickets-with-ticket-scanner'), esc_html($redeemed_counter), esc_html($max_redeem_amount)));
			}
		}

		$metaObj["wc_ticket"]["_max_redeem_amount"] = $max_redeem_amount;

		// Per-day limit check (last in chain, after total max check)
		$max_per_day = $this->MAIN->getTicketHandler()->getMaxRedeemPerDayOfTicket($codeObj);
		if ($max_per_day > 0) {
			$redeems_today = $this->MAIN->getTicketHandler()->countRedeemsToday($metaObj['wc_ticket']['stats_redeemed']);
			if ($redeems_today >= $max_per_day) {
				throw new Exception(sprintf(
					/* translators: 1: redeems used today 2: max allowed per day */
					esc_html__('Daily redeem limit reached: %1$d of %2$d. Try again tomorrow.', 'event-tickets-with-ticket-scanner'),
					esc_html($redeems_today), esc_html($max_per_day)
				));
			}
		}

		if (empty($metaObj['wc_ticket']['redeemed_date']) || $max_redeem_amount > 1) {
			$stat_redeem = [];
			$metaObj['wc_ticket']['redeemed_date'] = wp_date("Y-m-d H:i:s");
			$metaObj['wc_ticket']['redeemed_date_tz'] = wp_timezone_string();
			$metaObj['wc_ticket']['ip'] = $this->MAIN->getCore()->getRealIpAddr();
			if (isset($data['userid'])) $metaObj['wc_ticket']['userid'] = intval($data['userid']);
			if (is_admin() || isset($data['redeemed_by_admin'])) {
				// kann sein, dass der admin nicht eingeloggt ist (externer mitarbeiter)
				$metaObj['wc_ticket']['redeemed_by_admin'] = get_current_user_id();
			}
			// Authtoken-Pfad: kein WP-User, dafür ID des Tokens als Audit-Spur.
			// Name wird live im fillObject aufgelöst (cached), nicht persistiert.
			if (!empty($data['authtoken_id'])) {
				$metaObj['wc_ticket']['redeemed_via_authtoken_id'] = (int) $data['authtoken_id'];
			}

			$stat_redeem['redeemed_date'] = $metaObj['wc_ticket']['redeemed_date'];
			$stat_redeem['redeemed_date_tz'] = wp_timezone_string();
			$stat_redeem['ip'] = $metaObj['wc_ticket']['ip'];
			$stat_redeem['userid'] = $metaObj['wc_ticket']['userid'];
			$stat_redeem['redeemed_by_admin'] = $metaObj['wc_ticket']['redeemed_by_admin'];
			$stat_redeem['redeemed_via_authtoken_id'] = (int) ($metaObj['wc_ticket']['redeemed_via_authtoken_id'] ?? 0);
			$metaObj['wc_ticket']['stats_redeemed'][] = $stat_redeem;

			// set the last usage
			$metaObj['used']['reg_ip'] = $this->MAIN->getCore()->getRealIpAddr();
			$metaObj['used']['reg_request'] = $metaObj['wc_ticket']['redeemed_date'];
			$metaObj['used']['reg_request_tz'] = $metaObj['wc_ticket']['redeemed_date_tz'];

			if (isset($data['userid'])) $metaObj['used']['reg_userid'] = intval($data['userid']);

			$codeObj['meta'] = $this->MAIN->getCore()->json_encode_with_error_handling($metaObj);

			$felder = ["meta"=>$codeObj['meta'], "redeemed"=>1];
			if ($this->MAIN->isPremium() && method_exists($this->MAIN->getPremiumFunctions(), 'redeemWoocommerceTicketForCode')) {
				$felder = $this->MAIN->getPremiumFunctions()->redeemWoocommerceTicketForCode($codeObj, $felder, $data);
			}
			$where = ['id'=>intval($codeObj['id'])];

			// Optimistic Locking (#014976): nur schreiben, wenn meta_lock unverändert;
			// bei Konflikt #9650 werfen, der Retry-Wrapper liest neu und prüft erneut.
			$affected = $this->MAIN->getDB()->update_guarded("codes", $felder, $where, isset($codeObj['meta_lock']) ? $codeObj['meta_lock'] : "");
			if ($affected === 0) {
				throw new Exception("#9650 concurrent write on ticket, retrying");
			}
			$this->MAIN->getCore()->triggerWebhooks(13, $codeObj);
			do_action( $this->MAIN->_do_action_prefix.'admin_redeemWoocommerceTicketForCode', $data, $codeObj );
		}
		return $codeObj;
	}
	private function setWoocommerceTicketForCode($data) {
		if (!isset($data['code'])) throw new Exception("#9623 code parameter is missing");
		$codeObj = $this->MAIN->getCore()->retrieveCodeByCode($data['code']);
		$metaObj = $this->MAIN->getCore()->encodeMetaValuesAndFillObject($codeObj['meta'], $codeObj);

		if ($metaObj['wc_ticket']['is_ticket'] == 1) return $codeObj; // früher abbruch

		// check order
		if (!isset($metaObj['woocommerce']) || !isset($metaObj['woocommerce']['order_id']) || $metaObj['woocommerce']['order_id'] == 0) throw new Exception("#9624 ticket number is not bound to an order");
		// check if woocommerce exists
		if ( ! class_exists( 'WooCommerce' ) )  throw new Exception("#9625 WooCommerce plugin is missing or not active");

		if ( !function_exists( 'wc_get_order' ) ) {
		    require_once WP_PLUGIN_DIR . '/woocommerce/includes/wc-order-functions.php';
		}
		// include Woocommerce file for delete
		if ( !function_exists( 'wc_add_order_item_meta' ) || !function_exists('wc_delete_order_item_meta')) {
			require_once WP_PLUGIN_DIR . '/woocommerce/includes/wc-order-item-functions.php';
		}

		$order_id = intval($metaObj['woocommerce']['order_id']);
		$order = new WC_Order( $order_id );

		// set order note
		$order->add_order_note( sprintf(/* translators: %1$s: ticket number */esc_html__('Order item changed to ticket with ticket number: %1$s', 'event-tickets-with-ticket-scanner'), $codeObj['code_display']));

		// set
		$item_id = intval($metaObj['woocommerce']['item_id']);
		wc_delete_order_item_meta( $item_id, '_saso_eventtickets_is_ticket' );
		wc_add_order_item_meta( $item_id, '_saso_eventtickets_is_ticket', '1', true);

		// set codeobj meta and set webhook trigger

		$metaObj['wc_ticket']['set_by_admin'] = get_current_user_id();
		$metaObj['wc_ticket']['set_by_admin_date'] = wp_date("d.m.Y H:i:s");
		$metaObj['wc_ticket']['set_by_admin_date_tz'] = wp_timezone_string();

		$codeObj['meta'] = $this->MAIN->getCore()->json_encode_with_error_handling($metaObj);

		$felder = ["meta"=>$codeObj['meta']];
		if ($this->MAIN->isPremium() && method_exists($this->MAIN->getPremiumFunctions(), 'setWoocommerceTicketForCode')) {
			$felder = $this->MAIN->getPremiumFunctions()->setWoocommerceTicketForCode($codeObj, $felder, $code);
		}
		$where = ['id'=>intval($codeObj['id'])];

		$this->MAIN->getDB()->update("codes", $felder, $where);

		return $this->setWoocommerceTicketInfoForCode($data['code']);
	}
	public function setWoocommerceTicketInfoForCode($code, $namePerTicket="", $valuePerTicket="", $dayPerTicket="", $seatData=null) {
		$codeObj = $this->MAIN->getCore()->retrieveCodeByCode($code);
		$metaObj = $this->MAIN->getCore()->encodeMetaValuesAndFillObject($codeObj['meta'], $codeObj);
		$metaObj = $this->applyWcTicketInfoToMetaObj($metaObj, $codeObj, $namePerTicket, $valuePerTicket, $dayPerTicket, $seatData);

		$codeObj['meta'] = $this->MAIN->getCore()->json_encode_with_error_handling($metaObj);

		$felder = ["meta"=>$codeObj['meta']];
		if ($this->MAIN->isPremium() && method_exists($this->MAIN->getPremiumFunctions(), 'setWoocommerceTicketInfoForCode')) {
			$felder = $this->MAIN->getPremiumFunctions()->setWoocommerceTicketInfoForCode($codeObj, $felder, $code);
		}
		$db = $this->MAIN->getDB();
		if (method_exists($db, 'update_guarded')) {
			// Optimistic Locking (#015355): siehe addWoocommerceInfoToCode — bei
			// Konflikt frisch lesen und die Feld-Änderungen erneut anwenden.
			$affected = $db->update_guarded("codes", $felder, ['id'=>intval($codeObj['id'])], isset($codeObj['meta_lock']) ? $codeObj['meta_lock'] : "");
			if ($affected === 0) {
				$frisch = $this->MAIN->getCore()->retrieveCodeByCode($code);
				$frischMeta = $this->MAIN->getCore()->encodeMetaValuesAndFillObject($frisch['meta'], $frisch);
				$frischMeta = $this->applyWcTicketInfoToMetaObj($frischMeta, $frisch, $namePerTicket, $valuePerTicket, $dayPerTicket, $seatData);
				$frisch['meta'] = $this->MAIN->getCore()->json_encode_with_error_handling($frischMeta);
				$felderNeu = ["meta"=>$frisch['meta']];
				if ($this->MAIN->isPremium() && method_exists($this->MAIN->getPremiumFunctions(), 'setWoocommerceTicketInfoForCode')) {
					$felderNeu = $this->MAIN->getPremiumFunctions()->setWoocommerceTicketInfoForCode($frisch, $felderNeu, $code);
				}
				$db->update_guarded("codes", $felderNeu, ['id'=>intval($frisch['id'])], isset($frisch['meta_lock']) ? $frisch['meta_lock'] : "");
				$codeObj = $frisch;
			}
		} else {
			$this->MAIN->getDB()->update("codes", $felder, ['id'=>intval($codeObj['id'])]);
		}
		$this->MAIN->getCore()->triggerWebhooks(12, $codeObj);
		do_action( $this->MAIN->_do_action_prefix.'admin_setWoocommerceTicketInfoForCode', $code, $codeObj );
		return $codeObj;
	}

	/**
	 * Apply the order-item ticket fields (name/value/day/seat) to a meta object.
	 *
	 * Extracted from setWoocommerceTicketInfoForCode so the optimistic-locking
	 * conflict path can re-apply exactly the same field changes on a freshly
	 * read state (#015355).
	 *
	 * @param array $metaObj decoded meta object (modified in place)
	 * @param array $codeObj code row the meta belongs to
	 * @param string $namePerTicket buyer-entered name for this ticket
	 * @param string $valuePerTicket buyer-entered value for this ticket
	 * @param string $dayPerTicket chosen day for day-chooser products
	 * @param array|null $seatData seat selection data
	 * @return array the modified meta object
	 */
	private function applyWcTicketInfoToMetaObj($metaObj, $codeObj, $namePerTicket="", $valuePerTicket="", $dayPerTicket="", $seatData=null) {
		$metaObj['wc_ticket']['is_ticket'] = 1;
		// Defence in depth: the name/value are guest-controlled and are
		// rendered unescaped by the public ticket template
		// ({% autoescape false %}). Sanitize again on the way into the ticket
		// meta so that data stored before the request-boundary fix cannot
		// reach the page as markup.
		$namePerTicket = is_array($namePerTicket) ? '' : trim((string) $namePerTicket);
		$namePerTicket = sanitize_text_field($namePerTicket);
		if (!empty($namePerTicket)) {
			$metaObj['wc_ticket']['name_per_ticket'] = substr($namePerTicket, 0, 140);
		}
		$valuePerTicket = is_array($valuePerTicket) ? '' : trim((string) $valuePerTicket);
		$valuePerTicket = sanitize_text_field($valuePerTicket);
		if (!empty($valuePerTicket)) {
			$metaObj['wc_ticket']['value_per_ticket'] = substr($valuePerTicket, 0, 140);
		}
		$dayPerTicket = trim($dayPerTicket);
		if (!empty($dayPerTicket)) {
			$metaObj['wc_ticket']['is_daychooser'] = 1;
			$metaObj['wc_ticket']['day_per_ticket'] = substr($dayPerTicket, 0, 10); // 9 should be fine too
		}
		// Seat data for seating plan integration
		if (!empty($seatData) && is_array($seatData) && !empty($seatData['seat_id'])) {
			$metaObj['wc_ticket']['seat_id'] = (int) $seatData['seat_id'];
			// Defense in depth: the seat label / category / identifier are
			// guest-controlled and are rendered unescaped by the public ticket
			// template ({% autoescape false %}). Sanitize again on the way into
			// the ticket meta so that data stored before the request-boundary
			// fix cannot reach the page as markup.
			// CVE-2026-137139.
			$metaObj['wc_ticket']['seat_identifier'] = substr(sanitize_text_field((string) ($seatData['seat_identifier'] ?? '')), 0, 50);
			$metaObj['wc_ticket']['seat_label'] = substr(sanitize_text_field((string) ($seatData['seat_label'] ?? '')), 0, 140);
			$metaObj['wc_ticket']['seat_category'] = substr(sanitize_text_field((string) ($seatData['seat_category'] ?? '')), 0, 50);
		}
		if (empty($metaObj['wc_ticket']['idcode']))	$metaObj['wc_ticket']['idcode'] = crc32($codeObj['id']."-".time());
		$metaObj['wc_ticket']['_url'] = $this->MAIN->getCore()->getTicketURL($codeObj, $metaObj);
		$metaObj['wc_ticket']['_public_ticket_id'] = $this->MAIN->getCore()->getTicketId($codeObj, $metaObj);
		return $metaObj;
	}
	public function addCode($data) {
		if (!isset($data['code']) || trim($data['code']) == "") throw new Exception("#201 code parameter missing");
		$id = $this->_addCode($data['code'], isset($data['list_id']) ? intval($data['list_id']) : 0);
		if ($this->MAIN->isPremium() && method_exists($this->MAIN->getPremiumFunctions(), 'updateCodeMetas')) {
			$this->MAIN->getPremiumFunctions()->updateCodeMetas($data['code'], $data);
		}
		do_action( $this->MAIN->_do_action_prefix.'admin_addCode', $data, $id );
		return $id;
	}
	public function addCodes($data) {
		if (!isset($data['codes'])) throw new Exception("#211 codes parameter missing");
		if (!is_array($data['codes'])) throw new Exception("#212 codes parameter must be an array");

		$ret = ['ok'=>[], 'notok'=>[]];

		foreach($data['codes'] as $v) {
			$ok = false;
			try {
				$id = $this->_addCode($v, isset($data['list_id']) ? intval($data['list_id']) : 0);
				$ret['ok'][] = $v;
				$ok = true;
			} catch (Exception $e) {
				$ret['notok'][] = $v;
			}
			try {
				if ($ok && $this->MAIN->isPremium() && method_exists($this->MAIN->getPremiumFunctions(), 'updateCodeMetas')) {
					$this->MAIN->getPremiumFunctions()->updateCodeMetas($v, $data);
				}
			} catch (Exception $e) {}
		}

		$ret['total_size'] = $this->MAIN->getDB()->getCodesSize();
		return $ret;
	}
	private function editCode($data) {
		if (!isset($data['code']) || trim($data['code']) == "") throw new Exception("#206 code parameter missing");
		$data['code'] = $this->MAIN->getCore()->clearCode($data['code']);
		$codeObj = $this->MAIN->getCore()->retrieveCodeByCode($data['code']);
		$felder = [];
		if (isset($data['list_id'])) $felder['list_id'] = intval($data['list_id']);
		if (isset($data['cvv'])) $felder['cvv'] = trim($data['cvv']);
		if (isset($data['code_display'])) $felder['code_display'] = trim($data['code_display']);
		if (isset($data['order_id'])) $felder['order_id'] = intval($data['order_id']);
		if (isset($data['aktiv']) && (intval($data['aktiv']) == 1 || intval($data['aktiv']) == 2)) $felder['aktiv'] = intval($data['aktiv']);
		if ($this->MAIN->isPremium() && method_exists($this->MAIN->getPremiumFunctions(), 'setFelderCodeEdit')) {
			$felder = $this->MAIN->getPremiumFunctions()->setFelderCodeEdit($felder, $data, $codeObj);
		}
		if (count($felder) > 0) {
			$where = ["code"=>$this->MAIN->getDB()->reinigen_in($data['code'])];
			$ret = $this->MAIN->getDB()->update("codes", $felder, $where);
			do_action( $this->MAIN->_do_action_prefix.'admin_editCode', $data, $ret );
			return $ret;
		}
		return "nothing to update";
	}
	public function removeCode($data) {
		if (!isset($data['id'])) throw new Exception("#207 ticket id parameter is missing - cannot remove the ticket");

		$codeObj = $this->MAIN->getCore()->retrieveCodeById($data['id']);
		$data['code'] = $codeObj['code'];

		// entferne code from produkt
		$this->removeRedeemWoocommerceTicketForCode($data);
		$this->removeWoocommerceOrderInfoFromCode($data); // remove order info
		$this->removeWoocommerceRstrPurchaseInfoFromCode($data); // remove wc_rp info

		$code = $this->MAIN->getCore()->clearCode($data['code']);
		//$sql = "delete from ".$this->MAIN->getDB()->getTabelle("codes")." where code = '".$this->MAIN->getDB()->reinigen_in($code)."'";
		$sql = "delete from ".$this->MAIN->getDB()->getTabelle("codes")." where id = ".intval($data['id']);
		$ret = $this->MAIN->getDB()->_db_query($sql);

		return $ret;
	}
	private function removeCodes($data) {
		if (!isset($data['ids'])) throw new Exception("#209 ticket ids parameter is missing - cannot remove tickets");
		if (!is_array($data['ids'])) throw new Exception("#210 ticket ids must be an array");
		foreach($data['ids'] as $v) {
			$sql = "delete from ".$this->MAIN->getDB()->getTabelle("codes")." where id = '".intval($v)."'";
			$this->MAIN->getDB()->_db_query($sql);
		}
		do_action( $this->MAIN->_do_action_prefix.'admin_removeCodes', $data );
		return count($data['ids']);
	}

	/**
	 * Tickets removed per removeAllCodesFromList call. A list can hold many thousands
	 * of tickets, so the caller repeats the request until nothing is left instead of
	 * keeping one request busy for minutes.
	 */
	const REMOVE_ALL_BATCH_SIZE = 100;

	/**
	 * Remove one batch of codes/tickets from a specific list
	 * Uses removeCode() for each ticket to ensure proper cleanup of WooCommerce data
	 *
	 * Call again while 'remaining' is above zero to empty the whole list.
	 *
	 * @param array $data Must contain 'list_id'
	 * @return array ['deleted' => int, 'errors' => int, 'remaining' => int]
	 */
	private function removeAllCodesFromList(array $data): array {
		if (!isset($data['list_id'])) {
			throw new Exception("#211 list_id parameter is missing - cannot remove tickets");
		}

		$list_id = intval($data['list_id']);
		if ($list_id <= 0) {
			throw new Exception("#212 list_id must be a positive integer");
		}

		$db = $this->MAIN->getDB();
		$tabelle = $db->getTabelle("codes");

		// Only one batch per call - the browser loops and the server can breathe.
		$sql = "SELECT id, code FROM " . $tabelle . " WHERE list_id = " . $list_id
			. " ORDER BY id ASC LIMIT " . self::REMOVE_ALL_BATCH_SIZE;
		$codes = $db->_db_datenholen($sql);

		$deleted = 0;
		$errors = 0;

		foreach ($codes as $codeRow) {
			try {
				// Use removeCode to properly clean up WooCommerce data
				$this->removeCode(['id' => $codeRow['id'], 'code' => $codeRow['code']]);
				$deleted++;
			} catch (Exception $e) {
				$errors++;
				$this->MAIN->getDB()->logError("Error deleting code ID " . $codeRow['id'] . ": " . $e->getMessage(), 'removeAllCodesFromList');
			}
		}

		$remaining = intval($db->_db_getRecordCountOfTable("codes", "list_id = " . $list_id));

		// Log the bulk deletion
		$this->MAIN->getDB()->logError(
			sprintf("Bulk delete: %d tickets deleted from list ID %d (errors: %d, remaining: %d)", $deleted, $list_id, $errors, $remaining),
			'removeAllCodesFromList'
		);

		do_action($this->MAIN->_do_action_prefix . 'admin_removeAllCodesFromList', $data, $deleted, $errors);

		return ['deleted' => $deleted, 'errors' => $errors, 'remaining' => $remaining];
	}

	/**
	 * AJAX: Admin "Reset CVV attempts" action — unlocks a CVV-locked code
	 * and zeros the attempt counter. Delegates to Core::resetCVVAttempts.
	 *
	 * @param array $data Request data with 'id' = code id
	 * @return array
	 * @throws Exception If id is missing or invalid
	 */
	private function resetCVVAttempts_a(array $data): array {
		$codeId = isset($data['id']) ? intval($data['id']) : 0;
		if ($codeId < 1) throw new Exception('#700 code id missing or invalid');

		$this->MAIN->getCore()->resetCVVAttempts($codeId);

		// Audit trail — info-level errorlog entry
		try {
			$this->logErrorToDB(
				new Exception('Admin (user ' . get_current_user_id() . ') reset CVV attempts on code id ' . $codeId),
				'resetCVVAttempts',
				__FILE__ . ':' . __LINE__
			);
		} catch (Throwable $e) {
			// Audit failure must not block the reset
		}

		return ['ok' => true];
	}

	private function emptyTableLists($data) {
		$sql = "update ".$this->MAIN->getDB()->getTabelle("codes")." set list_id = 0";
		$this->MAIN->getDB()->_db_query($sql);
		$sql = "delete from ".$this->MAIN->getDB()->getTabelle("lists");
		return $this->MAIN->getDB()->_db_query($sql);
	}
	private function emptyTableCodes($data) {
		$sql = "delete from ".$this->MAIN->getDB()->getTabelle("codes");
		return $this->MAIN->getDB()->_db_query($sql);
	}
	private function exportTableCodes($data) {
		$delimiters = [',',';','|'];
		$filesuffixes = ['.csv','.txt'];
		$orderbys = ['time', 'code', 'code_display', 'list_name'];
		$orderbydirections = ['asc','desc'];
		$delimiter = $delimiters[0];
		$filesuffix = $filesuffixes[0];
		$orderby = $orderbys[0];
		$orderbydirection = $orderbydirections[0];

		$displayAdminAreaColumnRedeemedInfo = $this->isOptionCheckboxActive('displayAdminAreaColumnRedeemedInfo');
		$displayAdminAreaColumnBillingName = $this->isOptionCheckboxActive('displayAdminAreaColumnBillingName');
		$displayAdminAreaColumnBillingCompany = $this->isOptionCheckboxActive('displayAdminAreaColumnBillingCompany');

		$field_options = [
			"displayAdminAreaColumnRedeemedInfo"=>$displayAdminAreaColumnRedeemedInfo,
			"displayAdminAreaColumnBillingName"=>$displayAdminAreaColumnBillingName,
			"displayAdminAreaColumnBillingCompany"=>$displayAdminAreaColumnBillingCompany,
		];
		$fields = $this->getExportColumnFields($field_options);

		if (isset($data['delimiter']) && isset($delimiters[$data['delimiter']-1])) $delimiter = $delimiters[$data['delimiter']-1];
		if (isset($data['filesuffix']) && isset($filesuffixes[$data['filesuffix']-1])) $filesuffix = $filesuffixes[$data['filesuffix']-1];
		if (isset($data['orderby']) && isset($orderbys[$data['orderby']-1])) $orderby = $orderbys[$data['orderby']-1];
		if (isset($data['orderbydirection']) && isset($orderbydirections[$data['orderbydirection']-1])) $orderbydirection = $orderbydirections[$data['orderbydirection']-1];
		set_time_limit(0);
		// hole daten
		$sql = "select a.*, b.name as list_name from ".$this->MAIN->getDB()->getTabelle("codes")." a left join ".$this->MAIN->getDB()->getTabelle("lists")." b on a.list_id = b.id";
		if (isset($data['listchooser']) && !empty($data['listchooser']) && intval($data['listchooser']) > 0) {
			$sql .= " where a.list_id = ".intval($data['listchooser']);
		}
		$sql .= " order by ".$orderby." ".$orderbydirection;
		if (isset($data['rangestart'])) {
			$sql .= " limit ".intval($data['rangestart']);
			if (isset($data['rangeamount'])) {
				$sql .= ", ".intval($data['rangeamount']);
			}
		}
		$daten = $this->MAIN->getDB()->_db_datenholen($sql);
		foreach($daten as &$row) {
			$row = $this->transformMetaObjectToExportColumn($row, $fields, $field_options);
		}
		// RSVP registration facts (3.5.0 R2, plan Kernidee 5): join the
		// registration row of each RSVP ticket's order onto the ticket rows
		// (name/email/seats/status) — the export is the organizer's
		// attendance sheet.
		$daten = $this->addRsvpExportInfo($daten);
		// sende csv datei
		$filename = "export_codes_sasoEventtickets_".wp_date("YmdHis").$filesuffix;

		if ($this->MAIN->isPremium() && method_exists($this->MAIN->getPremiumFunctions(), 'exportTableCodes')) {
			$ret_ar = $this->MAIN->getPremiumFunctions()->exportTableCodes($data, $daten, $filename, $delimiter);
			if (is_array($ret_ar)) {
				if (isset($ret_ar["daten"])) $daten = $ret_ar["daten"];
				if (isset($ret_ar["filename"])) $filename = $ret_ar["filename"];
				if (isset($ret_ar["delimiter"])) $delimiter = $ret_ar["delimiter"];
			}
		}
		// else send csv data
		SASO_EVENTTICKETS::_basics_sendeDateiCSVvonDBdaten($daten, $filename, $delimiter);
		exit;
	}
	private function getExportColumnFields($options=[]) {
		$fields = [
			'meta_validation', 'meta_validation_first_success', 'meta_validation_first_success_tz', 'meta_validation_first_ip', 'meta_validation_last_success', 'meta_validation_last_success_tz', 'meta_validation_last_ip',
			'meta_user', 'meta_user_reg_approved', 'meta_user_reg_request_date', 'meta_user_reg_request_date_tz', 'meta_user_value', 'meta_user_reg_ip', 'meta_user_reg_userid',
			'meta_expireDate',
			'meta_used', 'meta_used_reg_ip', 'meta_used_reg_request_date', 'meta_used_reg_request_date_tz', 'meta_used_reg_userid',
			'meta_confirmedCount',
			'meta_woocommerce', 'meta_woocommerce_order_id', 'meta_woocommerce_product_id', 'meta_woocommerce_creation_date', 'meta_woocommerce_creation_date_tz', 'meta_woocommerce_item_id', 'meta_woocommerce_user_id',
			'meta_wc_rp', 'meta_wc_rp_order_id', 'meta_wc_rp_product_id', 'meta_wc_rp_creation_date', 'meta_wc_rp_creation_date_tz', 'meta_wc_rp_item_id',
			'meta_wc_ticket', 'meta_wc_ticket_is_ticket', 'meta_wc_ticket_ip', 'meta_wc_ticket_userid', 'meta_wc_ticket_redeemed_date', 'meta_wc_ticket_redeemed_date_tz', 'meta_wc_ticket_redeemed_by_admin', 'meta_wc_ticket_redeemed_via_authtoken_id', 'meta_wc_ticket_redeemed_via_authtoken_name', 'meta_wc_ticket_set_by_admin', 'meta_wc_ticket_set_by_admin_date', 'meta_wc_ticket_set_by_admin_date_tz', 'meta_wc_ticket_idcode', 'meta_wc_ticket_stats_redeemed', 'meta_wc_ticket_public_ticket_id','meta_wc_ticket_customer_name', 'meta_wc_ticket_name_per_ticket', 'meta_wc_ticket_value_per_ticket', 'meta_wc_ticket_is_daychooser', 'meta_wc_ticket_day_per_ticket', 'meta_wc_ticket_subs', 'meta_wc_ticket_seat_id', 'meta_wc_ticket_seat_identifier', 'meta_wc_ticket_seat_label', 'meta_wc_ticket_seat_category',
			'meta_cvv_attempts_count',
			'meta_cvv_attempts_last_at',
			'meta_cvv_attempts_locked',
			'meta_internal_order', 'meta_internal_order_rsvp', 'meta_internal_order_status', 'meta_internal_order_product_name', 'meta_internal_order_customer_name',
			'rsvp_name', 'rsvp_email', 'rsvp_seats', 'rsvp_registered_at', 'rsvp_status'
			];
		if ($options != null && is_array($options)) {
			if (isset($options["displayAdminAreaColumnBillingName"])) {
				$fields[] = "displayAdminAreaColumnBillingName";
			}
			if (isset($options["displayAdminAreaColumnBillingCompany"])) {
				$fields[] = "displayAdminAreaColumnBillingCompany";
			}
		}
		if ($this->MAIN->isPremium() && method_exists($this->MAIN->getPremiumFunctions(), 'getExportColumnFields')) {
			$fields = $this->MAIN->getPremiumFunctions()->getExportColumnFields($fields);
		}
		return $fields;
	}
	public function transformMetaObjectToExportColumn($row, $fields=null, $options=[]) {
		if ($fields == null) {
			$fields = $this->getExportColumnFields();
		}
		foreach($fields as $v) {
			$row[$v] = '';
		}
		// nehme meta object
		if (!empty($row['meta'])) {
			$metaObj = $this->MAIN->getCore()->encodeMetaValuesAndFillObject($row['meta']);
			// zerlege das object und inhalte in einzelne spalten
			if (isset($metaObj['validation'])) {
				if (!empty($metaObj['validation']['first_success'])) $row['meta_validation_first_success'] = $metaObj['validation']['first_success'];
				if (!empty($metaObj['validation']['first_success_tz'])) $row['meta_validation_first_success_tz'] = $metaObj['validation']['first_success_tz'];
				if (!empty($metaObj['validation']['first_ip'])) $row['meta_validation_first_ip'] = $metaObj['validation']['first_ip'];
				if (!empty($metaObj['validation']['last_success'])) $row['meta_validation_last_success'] = $metaObj['validation']['last_success'];
				if (!empty($metaObj['validation']['last_success_tz'])) $row['meta_validation_last_success_tz'] = $metaObj['validation']['last_success_tz'];
				if (!empty($metaObj['validation']['last_ip'])) $row['meta_validation_last_ip'] = $metaObj['validation']['last_ip'];
			}
			if (isset($metaObj['user'])) {
				if (!empty($metaObj['user']['reg_approved'])) $row['meta_user_reg_approved'] = $metaObj['user']['reg_approved'];
				if (!empty($metaObj['user']['reg_request'])) $row['meta_user_reg_request_date'] = $metaObj['user']['reg_request'];
				if (!empty($metaObj['user']['reg_request_tz'])) $row['meta_user_reg_request_date_tz'] = $metaObj['user']['reg_request_tz'];
				if (!empty($metaObj['user']['reg_userid'])) $row['meta_user_reg_userid'] = $metaObj['user']['reg_userid'];
				if (!empty($metaObj['user']['value'])) $row['meta_user_value'] = $metaObj['user']['value'];
				if (!empty($metaObj['user']['reg_ip'])) $row['meta_user_reg_ip'] = $metaObj['user']['reg_ip'];
				if (!empty($row['meta_user_reg_request_date'])) $row['meta_user'] = 1;
			}
			if (isset($metaObj['expireDate'])) $row['meta_expireDate'] = $metaObj['expireDate'];
			if (isset($metaObj['used'])) {
				if (!empty($metaObj['used']['reg_ip'])) $row['meta_used_reg_ip'] = $metaObj['used']['reg_ip'];
				if (!empty($metaObj['used']['reg_request'])) $row['meta_used_reg_request_date'] = $metaObj['used']['reg_request'];
				if (!empty($metaObj['used']['reg_request_tz'])) $row['meta_used_reg_request_date_tz'] = $metaObj['used']['reg_request_tz'];
				if (!empty($metaObj['used']['reg_userid'])) $row['meta_used_reg_userid'] = $metaObj['used']['reg_userid'];
				if (!empty($row['meta_used_req_request_date'])) $row['meta_used'] = 1;
			}
			if (isset($metaObj['confirmedCount'])) $row['meta_confirmedCount'] = $metaObj['confirmedCount'];
			if (isset($metaObj['woocommerce'])) {
				if (!empty($metaObj['woocommerce']['order_id'])) $row['meta_woocommerce_order_id'] = $metaObj['woocommerce']['order_id'];
				if (!empty($metaObj['woocommerce']['product_id'])) $row['meta_woocommerce_product_id'] = $metaObj['woocommerce']['product_id'];
				if (!empty($metaObj['woocommerce']['creation_date'])) $row['meta_woocommerce_creation_date'] = $metaObj['woocommerce']['creation_date'];
				if (!empty($metaObj['woocommerce']['creation_date_tz'])) $row['meta_woocommerce_creation_date_tz'] = $metaObj['woocommerce']['creation_date_tz'];
				if (!empty($metaObj['woocommerce']['item_id'])) $row['meta_woocommerce_item_id'] = $metaObj['woocommerce']['item_id'];
				if (!empty($metaObj['woocommerce']['user_id'])) $row['meta_woocommerce_user_id'] = $metaObj['woocommerce']['user_id'];
			}
			if (isset($metaObj['wc_rp'])) {
				if (!empty($metaObj['wc_rp']['order_id'])) $row['meta_wc_rp_order_id'] = $metaObj['wc_rp']['order_id'];
				if (!empty($metaObj['wc_rp']['product_id'])) $row['meta_wc_rp_product_id'] = $metaObj['wc_rp']['product_id'];
				if (!empty($metaObj['wc_rp']['creation_date'])) $row['meta_wc_rp_creation_date'] = $metaObj['wc_rp']['creation_date'];
				if (!empty($metaObj['wc_rp']['creation_date_tz'])) $row['meta_wc_rp_creation_date_tz'] = $metaObj['wc_rp']['creation_date_tz'];
				if (!empty($metaObj['wc_rp']['item_id'])) $row['meta_wc_rp_item_id'] = $metaObj['wc_rp']['item_id'];
			}
			if (isset($metaObj['wc_ticket'])) {
				if (!empty($metaObj['wc_ticket']['is_ticket'])) $row['meta_wc_ticket_is_ticket'] = $metaObj['wc_ticket']['is_ticket'];
				if (!empty($metaObj['wc_ticket']['ip'])) $row['meta_wc_ticket_ip'] = $metaObj['wc_ticket']['ip'];
				if (!empty($metaObj['wc_ticket']['userid'])) $row['meta_wc_ticket_userid'] = $metaObj['wc_ticket']['userid'];
				if (!empty($metaObj['wc_ticket']['redeemed_date'])) $row['meta_wc_ticket_redeemed_date'] = $metaObj['wc_ticket']['redeemed_date'];
				if (!empty($metaObj['wc_ticket']['redeemed_date_tz'])) $row['meta_wc_ticket_redeemed_date_tz'] = $metaObj['wc_ticket']['redeemed_date_tz'];
				if (!empty($metaObj['wc_ticket']['redeemed_by_admin'])) $row['meta_wc_ticket_redeemed_by_admin'] = $metaObj['wc_ticket']['redeemed_by_admin'];
				if (!empty($metaObj['wc_ticket']['redeemed_via_authtoken_id'])) {
					$row['meta_wc_ticket_redeemed_via_authtoken_id']   = $metaObj['wc_ticket']['redeemed_via_authtoken_id'];
					$row['meta_wc_ticket_redeemed_via_authtoken_name'] = $metaObj['wc_ticket']['_redeemed_via_authtoken_name'] ?? '';
				}
				if (!empty($metaObj['wc_ticket']['set_by_admin'])) $row['meta_wc_ticket_redeemed_by_admin'] = $metaObj['wc_ticket']['set_by_admin'];
				if (!empty($metaObj['wc_ticket']['set_by_admin_date'])) $row['meta_wc_ticket_set_by_admin_date'] = $metaObj['wc_ticket']['set_by_admin_date'];
				if (!empty($metaObj['wc_ticket']['set_by_admin_date_tz'])) $row['meta_wc_ticket_set_by_admin_date_tz'] = $metaObj['wc_ticket']['set_by_admin_date_tz'];
				if (!empty($metaObj['wc_ticket']['idcode'])) $row['meta_wc_ticket_idcode'] = $metaObj['wc_ticket']['idcode'];
				if (!empty($metaObj['wc_ticket']['stats_redeemed'])) $row['meta_wc_ticket_stats_redeemed'] = $this->MAIN->getCore()->json_encode_with_error_handling($metaObj['wc_ticket']['stats_redeemed']);
				if (!empty($metaObj['wc_ticket']['_public_ticket_id'])) $row['meta_wc_ticket_public_ticket_id'] = $metaObj['wc_ticket']['_public_ticket_id'];
				if (!empty($metaObj['wc_ticket']['name_per_ticket'])) $row['meta_wc_ticket_name_per_ticket'] = $metaObj['wc_ticket']['name_per_ticket'];
				if (!empty($metaObj['wc_ticket']['value_per_ticket'])) $row['meta_wc_ticket_value_per_ticket'] = $metaObj['wc_ticket']['value_per_ticket'];
				if (!empty($metaObj['wc_ticket']['is_daychooser'])) $row['meta_wc_ticket_is_daychooser'] = $metaObj['wc_ticket']['is_daychooser'];
				if (!empty($metaObj['wc_ticket']['day_per_ticket'])) $row['meta_wc_ticket_day_per_ticket'] = $metaObj['wc_ticket']['day_per_ticket'];
				if (!empty($metaObj['wc_ticket']['subs'])) $row['meta_wc_ticket_subs'] = $metaObj['wc_ticket']['subs'];
				// Seat data
				if (!empty($metaObj['wc_ticket']['seat_id'])) $row['meta_wc_ticket_seat_id'] = $metaObj['wc_ticket']['seat_id'];
				if (!empty($metaObj['wc_ticket']['seat_identifier'])) $row['meta_wc_ticket_seat_identifier'] = $metaObj['wc_ticket']['seat_identifier'];
				if (!empty($metaObj['wc_ticket']['seat_label'])) $row['meta_wc_ticket_seat_label'] = $metaObj['wc_ticket']['seat_label'];
				if (!empty($metaObj['wc_ticket']['seat_category'])) $row['meta_wc_ticket_seat_category'] = $metaObj['wc_ticket']['seat_category'];

				if (isset($metaObj['cvv_attempts']['count']))    $row['meta_cvv_attempts_count']   = $metaObj['cvv_attempts']['count'];
				if (!empty($metaObj['cvv_attempts']['last_at'])) $row['meta_cvv_attempts_last_at'] = $metaObj['cvv_attempts']['last_at'];
				if (isset($metaObj['cvv_attempts']['locked']))   $row['meta_cvv_attempts_locked']  = $metaObj['cvv_attempts']['locked'] ? '1' : '0';

				// Internal order snapshot (3.5.0 R2): direct-sale and RSVP
				// tickets both carry this — the rsvp flag marks the
				// payment-free registrations.
				if (isset($metaObj['internal_order']) && is_array($metaObj['internal_order'])) {
					$row['meta_internal_order'] = '1';
					if (isset($metaObj['internal_order']['rsvp'])) $row['meta_internal_order_rsvp'] = $metaObj['internal_order']['rsvp'] ? '1' : '0';
					if (!empty($metaObj['internal_order']['status'])) $row['meta_internal_order_status'] = $metaObj['internal_order']['status'];
					if (!empty($metaObj['internal_order']['product_name'])) $row['meta_internal_order_product_name'] = $metaObj['internal_order']['product_name'];
					if (!empty($metaObj['internal_order']['customer_name'])) $row['meta_internal_order_customer_name'] = $metaObj['internal_order']['customer_name'];
				}

				if ($options != null && is_array($options)) {
					if (isset($options["displayAdminAreaColumnBillingName"]) && $options["displayAdminAreaColumnBillingName"]) {
						if (!empty($metaObj['wc_ticket']['_username'])) $row['displayAdminAreaColumnBillingName'] = $metaObj['wc_ticket']['_username'];
						$row['meta_wc_ticket_customer_name'] = $this->getCustomerName($metaObj['woocommerce']['order_id']);
					}
					if (isset($options["displayAdminAreaColumnBillingCompany"]) && $options["displayAdminAreaColumnBillingCompany"]) {
						if (!empty($metaObj['wc_ticket']['_company'])) $row['displayAdminAreaColumnBillingCompany'] = $metaObj['wc_ticket']['_company'];
						$row['meta_wc_ticket_customer_company'] = $this->getCompanyName($metaObj['woocommerce']['order_id']);
					}
				}
			}
		}
		if ($this->MAIN->isPremium() && method_exists($this->MAIN->getPremiumFunctions(), 'transformMetaObjectToExportColumn')) {
			$row = $this->MAIN->getPremiumFunctions()->transformMetaObjectToExportColumn($row);
		}
		return $row;
	}

	/**
	 * RSVP registration facts onto exported ticket rows (3.5.0 R2): the
	 * rsvps row of each RSVP ticket's internal order joins by
	 * internal_order_id (name/email/seats/registered_at/status). Pure
	 * array-in/array-out — kept public so the CSV contract is testable
	 * without the download/exit path.
	 */
	public function addRsvpExportInfo(array $daten): array {
		$orderIds = [];
		foreach ($daten as $row) {
			if (is_array($row) && !empty($row['internal_order_id'])) $orderIds[] = intval($row['internal_order_id']);
		}
		if (count($orderIds) == 0) return $daten;
		$rsvpMap = $this->MAIN->getRsvpHandler()->getRsvpsByOrderIds($orderIds);
		if (count($rsvpMap) == 0) return $daten;
		foreach ($daten as &$row) {
			if (!is_array($row) || empty($row['internal_order_id'])) continue;
			$rsvp = $rsvpMap[intval($row['internal_order_id'])] ?? null;
			if (!is_array($rsvp)) continue;
			$row['rsvp_name'] = (string)$rsvp['name'];
			$row['rsvp_email'] = (string)$rsvp['email'];
			$row['rsvp_seats'] = intval($rsvp['seats']);
			$row['rsvp_registered_at'] = (string)$rsvp['time'];
			$row['rsvp_status'] = (string)$rsvp['status'];
		}
		return $daten;
	}


	/**
	 * Mark codes that carry a redemption date in their meta as redeemed.
	 *
	 * #015815 (09.12.2026): the migration used to run as ONE statement over the
	 * whole codes table on every plugin update (the block was guarded only by the
	 * new db version, not by the previous one) — with millions of codes the LIKE
	 * on the longtext meta column scanned the entire table and the request died
	 * with a 504. Now:
	 *  - it runs only when the db version actually crosses the 1.0 boundary,
	 *  - it works in batches, so one request never touches more than
	 *    MIGRATION_BATCH_SIZE rows per batch,
	 *  - the work is spread over several calls until every candidate is marked.
	 *
	 * @param int $maxBatches 0 = run batches until the time budget is used up
	 * @return int number of rows marked in this call
	 */
	public function markRedeemedCodesWithRedemptionDate(int $maxBatches = 0): int {
		global $wpdb;
		$table = $this->MAIN->getDB()->getTabelle("codes");

		$batchSize = (int) apply_filters($this->MAIN->_add_filter_prefix.'migration_batch_size', self::MIGRATION_BATCH_SIZE);
		if ($batchSize < 1) {
			$batchSize = self::MIGRATION_BATCH_SIZE;
		}

		$marked = 0;
		$batches = 0;
		$deadline = microtime(true) + self::MIGRATION_TIME_BUDGET;

		do {
			// Only codes still flagged as not redeemed can qualify — the index on
			// `redeemed` makes that filter cheap. The candidates are read in
			// batches, so the memory usage stays flat no matter how big the table is.
			$ids = $wpdb->get_col(
				"SELECT id FROM {$table}
				 WHERE redeemed = 0
				   AND meta LIKE '%\"redeemed_date\":\"%'
				   AND meta NOT LIKE '%\"redeemed_date\":\"\"%'
				 ORDER BY id ASC
				 LIMIT " . intval($batchSize)
			);

			if (empty($ids)) {
				delete_option($this->MAIN->getPrefix() . 'codes_redeemed_migration_pending');
				break;
			}

			$idList = implode(',', array_map('intval', $ids));
			$marked += (int) $wpdb->query(
				"UPDATE {$table} SET redeemed = 1 WHERE id IN ({$idList}) AND redeemed = 0"
			);

			$batches++;
			if ($maxBatches > 0 && $batches >= $maxBatches) {
				break;
			}
		} while (microtime(true) < $deadline);

		// Is there work left? Then remember it so the next admin request
		// continues — the migration must not depend on a single request.
		$left = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table} WHERE redeemed = 0 AND meta LIKE '%\"redeemed_date\":\"%' AND meta NOT LIKE '%\"redeemed_date\":\"\"%'");
		if ($left > 0) {
			update_option($this->MAIN->getPrefix() . 'codes_redeemed_migration_pending', '1', false);
		} else {
			delete_option($this->MAIN->getPrefix() . 'codes_redeemed_migration_pending');
		}

		return $marked;
	}

	/**
	 * Continue the redeemed-migration if it did not finish in one go.
	 *
	 * #015815: on installations with millions of codes the migration cannot run
	 * to the end inside a single request without a timeout. The remaining work
	 * is picked up by the following admin requests instead.
	 */
	/**
	 * Is the redeemed-migration still unfinished?
	 *
	 * #015815: the db_version must only be written when the migration is done —
	 * otherwise the following request would consider the upgrade finished and
	 * the migration would never be completed.
	 */
	public function hasPendingRedeemedMigration(): bool {
		return (bool) get_option($this->MAIN->getPrefix() . 'codes_redeemed_migration_pending');
	}

	public function continuePendingRedeemedMigration(): void {
		if (!get_option($this->MAIN->getPrefix() . 'codes_redeemed_migration_pending')) {
			return;
		}
		$this->markRedeemedCodesWithRedemptionDate(1);
	}

	public function performJobsAfterDBUpgraded($dbversion="", $dbversion_pre="") {
		if (empty($dbversion)) {
			$dbversion = $this->MAIN->getDB()->dbversion;
		}

		// Migration: codes that carry a redemption date in their meta but are
		// still flagged redeemed=0 get marked as redeemed.
		//
		// #015815 (09.12.2026): the block used to be guarded ONLY by the new db
		// version ("> 1.0 && < 2.0") and not by the previous one — so with
		// db_version = 1.28 it ran on EVERY plugin update. The LIKE on the
		// longtext meta column is a full table scan; on installations with
		// millions of codes the request died with a 504 timeout. Because the
		// timeout killed the request before db_version was written, the whole
		// thing repeated on every following request. It now runs only when the
		// db version actually crosses the 1.0 boundary — exactly like every
		// sibling migration block below.
		if (version_compare( $dbversion, '1.0', '>=' ) && version_compare( $dbversion_pre, '1.0', '<=' )
			&& version_compare( $dbversion, '2.0', '<' )) {
			$this->markRedeemedCodesWithRedemptionDate();
		}

		// Migration: codes that carry a redemption date in their meta but are
		// still flagged redeemed=0 get marked as redeemed.
		//
		// #015815 (09.12.2026): the block used to be guarded ONLY by the new db
		// version ("> 1.0 && < 2.0") and not by the previous one — so with
		// db_version = 1.28 it ran on EVERY plugin update. The LIKE on the
		// longtext `meta` column is a full table scan; on installations with
		// millions of codes the request died with a 504 timeout. It now runs
		// only when the db version actually crosses the 1.0 boundary, like every
		// sibling migration block below.


		// #015815 (09.12.2026): Index auf codes.list_id. Rund zehn Queries der
		// Produktion filtern nach list_id (Listen-Uebersicht, Export je Liste,
		// Code-Liste je Liste) — ohne Index ist jede davon ein Full-Table-Scan.
		// Eigener Block mit Versions-Guard: in der 'additional'-Liste laeuft jedes
		// CREATE INDEX bei jedem installiereTabellen() mit.
		if (version_compare($dbversion, '1.29', '>=') && version_compare($dbversion_pre, '1.29', '<')) {
			global $wpdb;
			$table = $this->MAIN->getDB()->getTabelle("codes");
			$hasIndex = $wpdb->get_results("SHOW INDEX FROM {$table} WHERE Column_name = 'list_id'");
			if (empty($hasIndex)) {
				$wpdb->query("CREATE INDEX idx7 ON {$table} (list_id)");
			}
		}

		// v1.10: Add last_seen column to seat_blocks for heartbeat tracking
		if (version_compare($dbversion, '1.10', '>=') && version_compare($dbversion_pre, '1.10', '<')) {
			global $wpdb;
			$table = $this->MAIN->getDB()->getTabelle('seat_blocks');
			// Check if column exists before adding
			$columns = $wpdb->get_col("DESCRIBE {$table}", 0);
			if (!in_array('last_seen', $columns)) {
				$wpdb->query("ALTER TABLE {$table} ADD COLUMN last_seen datetime DEFAULT NULL AFTER expires_at");
			}
		}

		// v1.11: Migrate options from wp_options to custom table
		// The migration moves the values OUT of wp_options, so it must not
		// run twice: db_version is intentionally not stored while the
		// redeemed migration is pending (#015815), so the upgrade runs again
		// on the next request. The flag makes the migration idempotent.
		if (version_compare($dbversion, '1.11', '>=') && version_compare($dbversion_pre, '1.11', '<')
			&& get_option('saso_eventtickets_options_migrated') !== '1') {
			$this->migrateOptionsToCustomTable();
		}

		// v1.13: Add changed_at index to options_history
		if (version_compare($dbversion, '1.13', '>=') && version_compare($dbversion_pre, '1.13', '<')) {
			global $wpdb;
			$table = $this->MAIN->getDB()->getTabelle('options_history');
			$indexes = $wpdb->get_results("SHOW INDEX FROM {$table} WHERE Key_name = 'changed_at'");
			if (empty($indexes)) {
				$wpdb->query("CREATE INDEX changed_at ON {$table} (changed_at)");
			}
		}

		// v1.15: Add created_at, updated_at, created_by_user_id, updated_by_user_id to congress_sections
		if (version_compare($dbversion, '1.15', '>=') && version_compare($dbversion_pre, '1.15', '<')) {
			global $wpdb;
			$t = $this->MAIN->getDB()->getTabelle('congress_sections');
			$cols = $wpdb->get_col("SHOW COLUMNS FROM {$t}");
			if (!in_array('created_at', $cols))
				$wpdb->query("ALTER TABLE {$t} ADD COLUMN created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP");
			if (!in_array('updated_at', $cols))
				$wpdb->query("ALTER TABLE {$t} ADD COLUMN updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP");
			if (!in_array('created_by_user_id', $cols))
				$wpdb->query("ALTER TABLE {$t} ADD COLUMN created_by_user_id int(11) unsigned NOT NULL DEFAULT 0");
			if (!in_array('updated_by_user_id', $cols))
				$wpdb->query("ALTER TABLE {$t} ADD COLUMN updated_by_user_id int(11) unsigned NOT NULL DEFAULT 0");
		}

		// v1.16: Add event_start_at, event_end_at to congresses (event-relative access window)
		if (version_compare($dbversion, '1.16', '>=') && version_compare($dbversion_pre, '1.16', '<')) {
			global $wpdb;
			$t = $this->MAIN->getDB()->getTabelle('congresses');
			$cols = $wpdb->get_col("SHOW COLUMNS FROM {$t}");
			if (!in_array('event_start_at', $cols))
				$wpdb->query("ALTER TABLE {$t} ADD COLUMN event_start_at datetime DEFAULT NULL");
			if (!in_array('event_end_at', $cols))
				$wpdb->query("ALTER TABLE {$t} ADD COLUMN event_end_at datetime DEFAULT NULL");
		}

		// v1.17: Pages layer. Add page_id to congress_sections, then create one start page
		// per congress (title = congress title) and assign all existing sections to it.
		if (version_compare($dbversion, '1.17', '>=') && version_compare($dbversion_pre, '1.17', '<')) {
			global $wpdb;
			$db        = $this->MAIN->getDB();
			$t_pages   = $db->getTabelle('congress_pages');
			$t_sec     = $db->getTabelle('congress_sections');
			$t_con     = $db->getTabelle('congresses');

			$sec_cols = $wpdb->get_col("SHOW COLUMNS FROM {$t_sec}");
			if (!in_array('page_id', $sec_cols))
				$wpdb->query("ALTER TABLE {$t_sec} ADD COLUMN page_id int(32) unsigned NOT NULL DEFAULT 0 AFTER congress_id");

			// Backfill: one start page per congress that still has page-less sections.
			$congress_ids = $wpdb->get_col("SELECT DISTINCT congress_id FROM {$t_sec} WHERE page_id = 0");
			foreach ($congress_ids as $cid) {
				$cid   = (int) $cid;
				$title = $wpdb->get_var($wpdb->prepare("SELECT title FROM {$t_con} WHERE id = %d", $cid));
				if ($title === null || $title === '') $title = 'Start';
				$wpdb->insert($t_pages, [
					'congress_id' => $cid,
					'title'       => $title,
					'sort_order'  => 0,
				]);
				$page_id = (int) $wpdb->insert_id;
				if ($page_id > 0) {
					$wpdb->query($wpdb->prepare("UPDATE {$t_sec} SET page_id = %d WHERE congress_id = %d AND page_id = 0", $page_id, $cid));
				}
			}
		}

		// v1.18: per-congress active/visible flag (master + window still apply on top).
		if (version_compare($dbversion, '1.18', '>=') && version_compare($dbversion_pre, '1.18', '<')) {
			global $wpdb;
			$t    = $this->MAIN->getDB()->getTabelle('congresses');
			$cols = $wpdb->get_col("SHOW COLUMNS FROM {$t}");
			if (!in_array('is_active', $cols)) {
				$wpdb->query("ALTER TABLE {$t} ADD COLUMN is_active tinyint(1) NOT NULL DEFAULT 1");
			}
		}

		// v1.25: product categories + products.category_id (Saso 2026-10-27
		// "online verkaufssystem — produkte, kategorien")
		if (version_compare($dbversion, '1.25', '>=') && version_compare($dbversion_pre, '1.25', '<')) {
			global $wpdb;
			$products = $this->MAIN->getDB()->getTabelle('products');
			$cols = $wpdb->get_col("DESCRIBE {$products}", 0);
			if (!in_array('category_id', $cols, true)) {
				$wpdb->query("ALTER TABLE {$products} ADD COLUMN category_id int(32) unsigned NOT NULL DEFAULT 0 AFTER sort");
			}
			$cats = $this->MAIN->getDB()->getTabelle('product_categories');
			// $tabellen CREATE runs for missing tables; belt-and-braces for
			// installs where the installer skipped it:
			$exists = $wpdb->get_var("SHOW TABLES LIKE '{$cats}'");
			if (!$exists) {
				dbDelta("CREATE TABLE {$cats} (
					id int(32) unsigned NOT NULL auto_increment,
					time datetime DEFAULT '0000-00-00 00:00:00' NOT NULL,
					timezone varchar(64) NOT NULL DEFAULT '',
					name varchar(255) NOT NULL DEFAULT '',
					aktiv int(1) unsigned NOT NULL DEFAULT 1,
					sort int(11) NOT NULL DEFAULT 0,
					meta longtext NOT NULL DEFAULT '',
					PRIMARY KEY (id)
				) ".$this->MAIN->getDB()->getCharsetCollate().";");
			}
		}

		// v1.26: Products & Tax (3.3.0) — tax_rates table, products
		// product_type/tax_rate_id/is_optional/auto_add, lists
		// default_tax_rate_id, legacy meta.tax_rate -> tax_rate_id backfill.
		// All ADD COLUMN only + idempotent (see migrateProductsAndTax).
		if (version_compare($dbversion, '1.26', '>=') && version_compare($dbversion_pre, '1.26', '<')) {
			$this->migrateProductsAndTax();
		}

		// Premium and hook calls wrapped in try/catch — an exception here must NOT
		// prevent update_option(db_version) from being saved in installiereTabellen(),
		// otherwise the upgrade re-runs on every request → infinite crash loop.
		try {
			if ($this->MAIN->isPremium() && method_exists($this->MAIN->getPremiumFunctions(), 'performJobsAfterDBUpgraded')) {
				$this->MAIN->getPremiumFunctions()->performJobsAfterDBUpgraded($dbversion, $dbversion_pre);
			}
		} catch (\Throwable $e) {
			$this->logErrorToDB($e, null, 'Premium upgrade job failed: ' . $e->getMessage());
		}
		try {
			do_action( $this->MAIN->_do_action_prefix.'performJobsAfterDBUpgraded', $dbversion, $dbversion_pre );
		} catch (\Throwable $e) {
			$this->logErrorToDB($e, null, 'Upgrade action hook failed: ' . $e->getMessage());
		}
	}

	/**
	 * Migrate all plugin options from wp_options to the custom saso_eventtickets_options table.
	 * Each option is migrated atomically (INSERT IGNORE + DELETE) so a crash at any point
	 * leaves the system in a recoverable state.
	 */
	public function migrateOptionsToCustomTable(): array {
		global $wpdb;
		$table = $this->MAIN->getDB()->getTabelle('options');
		$prefix = $this->MAIN->getPrefix();
		$options = $this->MAIN->getOptions()->getOptions();
		$migrated = 0;
		$skipped = 0;

		// Collect known option keys from the framework definitions
		$knownKeys = [];
		foreach ($options as $option) {
			if ($option['type'] === 'heading' || $option['type'] === 'desc') {
				continue;
			}
			$knownKeys[$option['key']] = true;

			$wpOptionKey = $prefix . $option['key'];
			$value = get_option($wpOptionKey, null);

			if ($value === null) {
				$skipped++;
				continue;
			}

			// Store in custom table (REPLACE — idempotent, updates value if already exists from partial migration)
			$storeValue = is_array($value) ? json_encode($value) : (string) $value;
			$wpdb->replace($table, [
				'option_key'   => $option['key'],
				'option_value' => $storeValue,
				'updated_at'   => wp_date('Y-m-d H:i:s'),
				'updated_by'   => get_current_user_id(),
			]);

			// Delete from wp_options
			delete_option($wpOptionKey);
			$migrated++;
		}

		// Safety net: migrate any remaining wp_options with our prefix that were NOT
		// in the framework definitions (e.g. premium options if premium plugin was not
		// active during this migration, or options from older versions).
		$prefixLen = strlen($prefix);
		$remaining = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name LIKE %s",
				$prefix . '%'
			),
			ARRAY_A
		);
		foreach ($remaining as $row) {
			$key = substr($row['option_name'], $prefixLen);
			// Skip internal/system keys and keys already migrated
			if (empty($key) || isset($knownKeys[$key]) || $key === '_premium_serial_expiration') {
				continue;
			}
			$value = $row['option_value'];
			$storeValue = is_array($value) ? json_encode($value) : (string) $value;
			$wpdb->replace($table, [
				'option_key'   => $key,
				'option_value' => $storeValue,
				'updated_at'   => wp_date('Y-m-d H:i:s'),
				'updated_by'   => get_current_user_id(),
			]);
			delete_option($row['option_name']);
			$migrated++;
		}

		// Mark migration complete
		update_option('saso_eventtickets_options_migrated', '1');
		$this->MAIN->getOptions()->resetMigrationCache();

		return ['migrated' => $migrated, 'skipped' => $skipped];
	}

	/**
	 * v1.26 "Products & Tax" migration (3.3.0, vault specs/imported-from-plugin/plan-products-mwst.md).
	 * Self-healing and idempotent — safe to run any number of times:
	 * - ensures the tax_rates table exists (belt-and-braces dbDelta)
	 * - ADD COLUMN only (never drops/renames), every column checked via
	 *   information_schema before the ALTER
	 * - backfill: products with meta.tax_rate > 0 and tax_rate_id = 0 get a
	 *   matching tax_rates row (name generated from the percent, "Standard
	 *   19%" style, decimal POINT) and tax_rate_id set; the same percent
	 *   shares one rate row. Running twice neither duplicates rates nor
	 *   reassigns — only tax_rate_id = 0 rows are touched.
	 * Returns counters for tests and the error log.
	 */
	public function migrateProductsAndTax(): array {
		global $wpdb;
		$db = $this->MAIN->getDB();
		$productsTable = $db->getTabelle('products');
		$listsTable = $db->getTabelle('lists');
		$taxRatesTable = $db->getTabelle('tax_rates');
		$stats = ["rates_created" => 0, "products_assigned" => 0];

		// a) tax_rates table — belt-and-braces for installs where the installer skipped it
		if (!$wpdb->get_var("SHOW TABLES LIKE '{$taxRatesTable}'")) {
			require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
			dbDelta("CREATE TABLE {$taxRatesTable} (
				id int(32) unsigned NOT NULL auto_increment,
				time datetime DEFAULT '0000-00-00 00:00:00' NOT NULL,
				timezone varchar(64) NOT NULL DEFAULT '',
				name varchar(255) NOT NULL DEFAULT '',
				percent decimal(5,2) NOT NULL DEFAULT 0,
				aktiv tinyint(1) unsigned NOT NULL DEFAULT 1,
				is_deleted tinyint(1) unsigned NOT NULL DEFAULT 0,
				created_by int(32) unsigned DEFAULT NULL,
				updated_by int(32) unsigned DEFAULT NULL,
				created_at datetime DEFAULT NULL,
				updated_at datetime DEFAULT NULL,
				PRIMARY KEY (id)
			) ".$db->getCharsetCollate().";");
		}

		// b) self-healing columns — ADD COLUMN only, checked first
		$this->migrateAddColumnIfMissing($productsTable, 'product_type', "varchar(20) NOT NULL DEFAULT 'event' AFTER category_id");
		$this->migrateAddColumnIfMissing($productsTable, 'tax_rate_id', "bigint(20) unsigned NOT NULL DEFAULT 0 AFTER product_type");
		$this->migrateAddColumnIfMissing($productsTable, 'is_optional', "tinyint(1) unsigned NOT NULL DEFAULT 0 AFTER tax_rate_id");
		$this->migrateAddColumnIfMissing($productsTable, 'auto_add', "tinyint(1) unsigned NOT NULL DEFAULT 0 AFTER is_optional");
		$this->migrateAddColumnIfMissing($listsTable, 'default_tax_rate_id', "bigint(20) unsigned NOT NULL DEFAULT 0 AFTER aktiv");

		// c) legacy backfill: meta.tax_rate > 0 and tax_rate_id = 0 -> rate row + reference
		$pending = $wpdb->get_results("SELECT id, meta FROM {$productsTable} WHERE tax_rate_id = 0", ARRAY_A);
		$rateIdByPercent = []; // percent (2dp string) -> tax_rates.id
		foreach ((array) $pending as $row) {
			$meta = json_decode((string) $row['meta'], true);
			$rate = (is_array($meta) && isset($meta['tax_rate'])) ? floatval($meta['tax_rate']) : 0.0;
			if ($rate <= 0) continue;
			$pctKey = number_format($rate, 2, '.', ''); // exact decimal POINT key, e.g. "19.00"
			if (!isset($rateIdByPercent[$pctKey])) {
				$existing = $wpdb->get_var("SELECT id FROM {$taxRatesTable} WHERE percent = '{$pctKey}' AND is_deleted = 0 ORDER BY id ASC LIMIT 1");
				if ($existing !== null) {
					$rateIdByPercent[$pctKey] = intval($existing);
				} else {
					$label = rtrim(rtrim($pctKey, '0'), '.'); // 19.00 -> "19", 7.50 -> "7.5"
					$rateIdByPercent[$pctKey] = intval($db->insert('tax_rates', [
						'time' => wp_date('Y-m-d H:i:s'),
						'name' => 'Standard ' . $label . '%',
						'percent' => floatval($pctKey),
						'aktiv' => 1,
						'is_deleted' => 0,
						'created_by' => get_current_user_id(),
						'updated_by' => get_current_user_id(),
						'created_at' => wp_date('Y-m-d H:i:s'),
						'updated_at' => wp_date('Y-m-d H:i:s'),
					]));
					$stats['rates_created']++;
				}
			}
			$rateId = $rateIdByPercent[$pctKey];
			if ($rateId > 0) {
				$affected = $wpdb->query($wpdb->prepare(
					"UPDATE {$productsTable} SET tax_rate_id = %d WHERE id = %d AND tax_rate_id = 0",
					$rateId, intval($row['id'])));
				if ($affected > 0) $stats['products_assigned']++;
			}
		}
		return $stats;
	}

	/**
	 * One self-healing ADD COLUMN: checks information_schema first, then adds.
	 * Never drops or modifies an existing column — re-running is a no-op.
	 */
	private function migrateAddColumnIfMissing(string $table, string $column, string $definition): void {
		global $wpdb;
		$exists = $wpdb->get_var($wpdb->prepare(
			"SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = %s AND COLUMN_NAME = %s",
			$table, $column));
		if (!intval($exists)) {
			$wpdb->query("ALTER TABLE {$table} ADD COLUMN {$column} {$definition}");
		}
	}

	/**
	 * Get options change history for DataTable (server-side processing).
	 */
	public function getOptionsHistory(array $data, array $request): array {
		global $wpdb;
		$table = $this->MAIN->getDB()->getTabelle('options_history');
		$usersTable = $wpdb->users;

		$length = isset($request['length']) ? intval($request['length']) : 0;
		$draw = isset($request['draw']) ? intval($request['draw']) : 1;
		$start = isset($request['start']) ? intval($request['start']) : 0;

		$order_column = 'h.changed_at';
		if (isset($request['order'])) {
			$order_columns = ['', 'h.changed_at', 'h.option_key', 'h.old_value', 'h.new_value', 'u.display_name'];
			$colIdx = intval($request['order'][0]['column']);
			if (isset($order_columns[$colIdx]) && $order_columns[$colIdx] !== '') {
				$order_column = $order_columns[$colIdx];
			}
		}
		$order_dir = (isset($request['order'][0]['dir']) && $request['order'][0]['dir'] === 'asc') ? 'asc' : 'desc';

		$search = '';
		if (isset($request['search']['value'])) {
			$search = (string) $request['search']['value'];
		}

		$sql = "SELECT h.*, u.display_name AS changed_by_name FROM {$table} h LEFT JOIN {$usersTable} u ON h.changed_by = u.ID";
		$whereJoin = '';
		$whereCount = '';
		if ($search !== '') {
			// CVE-2026-115870: never concatenate search input into SQL — not
			// slashed raw values, and Core::clearCode() must not sit in an
			// escape chain (its urldecode() re-introduces quotes AFTER
			// escaping). Normalization for the option_key lookup stays, but
			// every value goes through esc_like() + prepare().
			$likeKey = '%' . $wpdb->esc_like($this->MAIN->getCore()->clearCode($search)) . '%';
			$likeRaw = '%' . $wpdb->esc_like($search) . '%';
			$whereJoin = $wpdb->prepare(
				" WHERE h.option_key LIKE %s OR h.old_value LIKE %s OR h.new_value LIKE %s",
				$likeKey, $likeRaw, $likeRaw
			);
			$whereCount = $wpdb->prepare(
				"option_key LIKE %s OR old_value LIKE %s OR new_value LIKE %s",
				$likeKey, $likeRaw, $likeRaw
			);
			$sql .= $whereJoin;
		}
		$sql .= " ORDER BY {$order_column} {$order_dir}";
		if ($length > 0) {
			$sql .= " LIMIT {$start}, {$length}";
		}

		$rows = $this->MAIN->getDB()->_db_datenholen($sql);
		$recordsTotal = $this->MAIN->getDB()->_db_getRecordCountOfTable('options_history');
		$recordsFiltered = $recordsTotal;
		if ($whereCount !== '') {
			$recordsFiltered = $this->MAIN->getDB()->_db_getRecordCountOfTable('options_history', $whereCount);
		}

		return [
			'draw' => $draw,
			'recordsTotal' => intval($recordsTotal),
			'recordsFiltered' => intval($recordsFiltered),
			'data' => $rows,
		];
	}

	/**
	 * Revert an option to a previous value from history.
	 */
	public function revertOption(array $data): array {
		if (!isset($data['history_id'])) {
			throw new Exception('history_id is required');
		}
		global $wpdb;
		$table = $this->MAIN->getDB()->getTabelle('options_history');
		$row = $wpdb->get_row($wpdb->prepare(
			"SELECT option_key, old_value FROM {$table} WHERE id = %d", intval($data['history_id'])
		), ARRAY_A);
		if (!$row) {
			throw new Exception('History entry not found');
		}
		$decoded = json_decode($row['old_value'], true);
		$value = is_array($decoded) ? $decoded : $row['old_value'];
		// shop templates (3.3.0 / premium 1.9.0): a revert is a write like
		// any other — an invalid template stored in history must not come
		// back through the back door
		$this->validateShopTemplateOption((string) $row['option_key'], $value);
		$this->MAIN->getOptions()->changeOption(['key' => $row['option_key'], 'value' => $value]);
		return ['reverted' => true, 'option_key' => $row['option_key']];
	}

	/**
	 * Delete history entries older than 90 days.
	 */
	public function cleanupOptionsHistory(): array {
		global $wpdb;
		$table = $this->MAIN->getDB()->getTabelle('options_history');
		$keep = 10;
		$deleted = 0;
		$keys = $wpdb->get_col("SELECT DISTINCT option_key FROM {$table}");
		foreach ($keys as $key) {
			$minId = $wpdb->get_var($wpdb->prepare(
				"SELECT id FROM {$table} WHERE option_key = %s ORDER BY id DESC LIMIT 1 OFFSET %d",
				$key, $keep
			));
			if ($minId) {
				$deleted += intval($wpdb->query($wpdb->prepare(
					"DELETE FROM {$table} WHERE option_key = %s AND id <= %d",
					$key, $minId
				)));
			}
		}
		return ['deleted' => $deleted];
	}

	function show_user_profile($profileuser) {
		// zeigt infos im user profile an
		$user_id = intval($profileuser->ID);
		if ($this->isOptionCheckboxActive("wcTicketUserProfileDisplayRegisteredNumbers")) {
			echo "<h3>".esc_html__('Event Tickets Registered', 'event-tickets-with-ticket-scanner')."</h3>";
			//print_r($profileuser);
			$ret =  $this->MAIN->getMyCodeText($user_id);
			if (empty($ret)) echo "-";
			else echo $ret; // phpcs:ignore WordPress.Security.EscapeOutput -- trusted internal renderer markup (getMyCodeText: table cells with style attrs)
		}
		if ($this->isOptionCheckboxActive("wcTicketUserProfileDisplayBoughtNumbers")) {
			echo "<h3>".esc_html__('Event Tickets Numbers', 'event-tickets-with-ticket-scanner')."</h3>";
			$sql = "select * from ".$this->MAIN->getDB()->getTabelle("codes")." where
				json_extract(meta, '$.wc_ticket.is_ticket') = 1 and
				json_extract(meta, '$.woocommerce.user_id') = ".$user_id;
			$codes = $this->MAIN->getDB()->_db_datenholen($sql);
			echo $this->MAIN->getCodesTextAsShortList($codes); // phpcs:ignore WordPress.Security.EscapeOutput -- trusted internal renderer markup (table cells with style attrs)
		}
	}

	public function logErrorToDB(Exception $e, $caller_name="", $msg="") {
		$exception_msg = "";
		$trace = [];
		if ($e != null) {
			$exception_msg = $e->getMessage();
		}
		$msg = trim($msg);
		if (count($trace) > 0) {
			//$trace = debug_backtrace();
			$trace = $e->getTrace();
			for($a=0;$a<count($trace);$a++){
				$item = $trace[$a];
				$msg .= "\n";
				if (isset($item["class"])) {
					$msg .= $item["class"]."->";
				}
				if (isset($item["line"])) {
					$msg .= $item["function"]." Line: ".$item["line"];
				}
			}
		}
		if (!is_string($caller_name) || empty($caller_name) || $caller_name == null) {
			$caller_name = "";
			if (count($trace) > 1) {
				$caller_name = $trace[1]["class"]."->".$trace[1]["function"];
			}
		}
		$felder = [
			"time"=>wp_date("y-m-d H:i:s"),
			"exception_msg"=>trim($exception_msg),
			"msg"=>trim($msg),
			"caller_name"=>trim($caller_name)
		];
		$id = $this->MAIN->getDB()->insert("errorlogs", $felder);
	}
	/**
	 * Direct-sales orders for the Kasse DataTable (server-side, mirrors getCodes /
	 * getOptionsHistory). Filters: list_id, status, search; full counts for
	 * paging; totalCount comes from the same WHERE without LIMIT.
	 */
	public function getInternalOrders($data, $request): array {
		$table = $this->MAIN->getDB()->getTabelle("orders");
		$listsTable = $this->MAIN->getDB()->getTabelle("lists");

		$length = isset($request['length']) ? intval($request['length']) : 0;
		$draw = isset($request['draw']) ? intval($request['draw']) : 1;
		$start = isset($request['start']) ? intval($request['start']) : 0;

		$where = "1=1";
		if (isset($data['list_id']) && intval($data['list_id']) > 0) $where .= " and o.list_id = ".intval($data['list_id']);
		if (isset($data['status']) && trim((string)$data['status']) !== '') $where .= " and o.status = '".$this->MAIN->getDB()->reinigen_in(trim((string)$data['status']))."'";

		$search = "";
		if (isset($request['search']['value'])) $search = $this->MAIN->getDB()->reinigen_in($request['search']['value']);

		$columns = ['id', 'list_name', 'status', 'payment_note', 'customer_name', 'time', 'tickets_count'];
		if ($search != "") {
			$where .= " and (cast(o.id as char) like '%".$search."%'";
			$where .= " or l.name like '%".$search."%'";
			$where .= " or o.status like '%".$search."%'";
			$where .= " or o.payment_note like '%".$search."%'";
			$where .= " or o.customer_name like '%".$search."%'";
			$where .= ")";
		}

		$order_column = "o.id";
		$order_dir = "desc";
		if (isset($request['order']) && is_array($request['order']) && count($request['order']) > 0) {
			$col_idx = intval($request['order'][0]['column']);
			if (isset($columns[$col_idx])) $order_column = $columns[$col_idx];
			if (isset($request['order'][0]['dir']) && $request['order'][0]['dir'] == 'asc') $order_dir = "asc";
		}

		// Map aliased select column to its real alias
		$select_order = $order_column;
		if ($order_column == 'list_name') $select_order = 'l.name';
		else if ($order_column == 'tickets_count') $select_order = "(select count(*) from ".$table." where 1=0)"; // computed below

		$count_sql = "select count(*) as anzahl from ".$table." o left join ".$listsTable." l on o.list_id = l.id where ".$where;
		$count_row = $this->MAIN->getDB()->_db_datenholen($count_sql);
		$recordsTotalFilter = is_array($count_row) && count($count_row) > 0 ? intval($count_row[0]['anzahl']) : 0;
		$recordsTotal = $this->MAIN->getDB()->_db_getRecordCountOfTable('orders');

		// Join the tickets count per order via a subquery; cards_count is cheap on the orderless-row table
		$list_sql = "select o.*, l.name as list_name, (select count(*) from ".$table." inner_ where 1=0) as tickets_count_dummy from ".$table." o left join ".$listsTable." l on o.list_id = l.id where ".$where." order by ".$select_order." ".$order_dir;
		if ($length > 0) $list_sql .= " limit ".$start.", ".$length;

		$daten = $this->MAIN->getDB()->_db_datenholen($list_sql);
		if (!is_array($daten)) $daten = [];
		foreach ($daten as &$r) {
			$r['code_ids_arr'] = json_decode($r['code_ids'], true) ?: [];
			$r['tickets_count'] = count($r['code_ids_arr']);
			unset($r['tickets_count_dummy']);
			// Box office QR payment (premium): attach the guarded pay URL to
			// draft rows so the Kasse can offer "pay by QR". Absent = button
			// hidden (option off / no provider / premium not installed).
			if (trim((string)($r['status'] ?? '')) === 'draft'
				&& class_exists('sasoEventtickets_ShopBoxOffice')) {
				try {
					$bo = sasoEventtickets_ShopBoxOffice::instance($this->MAIN);
					if ($bo->isEnabled()) {
						$r['box_office'] = ['pay_url' => $bo->payUrl(intval($r['id']))];
					}
				} catch (Throwable $boEx) { /* never break the Kasse listing */ }
			}
		}
		unset($r);

		return [
			"draw" => $draw,
			"recordsTotal" => $recordsTotal,
			"recordsFiltered" => $recordsTotalFilter,
			"data" => $daten,
		];
	}

	/**
	 * Public API for premium / other surfaces (online shop, Stufe 2): creates
	 * an internal order with optional product lines. Runs the same validation
	 * and code-issuing engine as the admin Kasse path.
	 */
	public function createInternalOrder($data) {
		return $this->addInternalOrder($data);
	}

	/**
	 * Public bridge for the RSVP cancellation (3.5.0 R2): runs the exact
	 * direct-sales storno path the Kasse uses (status validation, code
	 * release, action firing) — no new logic, purely an access bridge for
	 * the one-time-cancel token flow in sasoEventtickets_Rsvp.
	 */
	public function cancelInternalOrder(int $order_id, bool $release_codes_to_pool = true) {
		return $this->setInternalOrderStatus([
			'id' => $order_id,
			'status' => 'cancelled',
			// RSVP: the tickets went to the visitor — void them instead of
			// releasing them back into the pool (finding F-S1).
			'release_codes_to_pool' => $release_codes_to_pool,
		]);
	}

	/**
	 * Complete an internal order's payment (Premium online payment, Stufe 3 —
	 * specs/shop-online-payment). Public wrapper so premium can confirm a PAID
	 * order through the exact path the Kasse uses: same status validation, same
	 * ticket-issuing side effects, and it fires admin_setInternalOrderStatus,
	 * which premium hooks for the one-time ticket delivery. No new logic —
	 * purely an access bridge for the payment webhook return channel.
	 */
	public function confirmInternalOrderPayment($order_id, $data = []) {
		if (!is_array($data)) $data = [];
		$data['id'] = intval($order_id);
		$data['status'] = 'completed';
		return $this->setInternalOrderStatus($data);
	}

	/**
	 * Kasse: create a direct-sales order and issue tickets from a list.
	 *
	 * amount = number of tickets. Creates the order (draft or completed when
	 * 'confirm' is set — the Kasse confirms payment with completed), then draws
	 * tickets from the list via the existing order-less generation path
	 * (generateCode/addCode), stamps internal_order_id + meta and keeps the
	 * ticket-id idcode mechanism of 3.2.0 intact.
	 */
	/**
	 * Expire stale unpaid direct-sale orders: drafts older than the
	 * filterable window (default 48h) are cancelled, which releases their
	 * reserved tickets back into the contingent. Runs from the daily cron.
	 *
	 * Filter: saso_eventtickets_internal_order_expiry_hours (default 48).
	 *
	 * @return int number of expired orders
	 */
	public function expireStaleInternalOrders(): int {
		$hours = max(1, intval(apply_filters($this->MAIN->_add_filter_prefix.'internal_order_expiry_hours', 48)));
		$tbl = $this->MAIN->getDB()->getTabelle('orders');
		$rows = $this->MAIN->getDB()->_db_datenholen(
			"select id from ".$tbl." where status = 'draft' and time < date_sub(now(), interval ".intval($hours)." hour)"
		);
		$expired = 0;
		foreach ((array) $rows as $row) {
			try {
				// full storno path: frees the tickets (internal_order_id reset,
				// redeem/registration/meta cleaned) — same as a Kasse cancel
				$this->setInternalOrderStatus(['id' => intval($row['id']), 'status' => 'cancelled']);
				$expired++;
			} catch (Exception $e) {
				// one broken order must not block the sweep
				$this->logErrorToDB($e, null, "expire stale order #".$row['id']);
			}
		}
		return $expired;
	}

	/**
	 * Sold ticket counts per product for one list. Draft orders count as
	 * reserved (otherwise parallel drafts oversell), cancelled/refunded do
	 * not. WooCommerce sales manage their own stock and are not counted.
	 */
	public function getSoldTicketCountsForList($list_id) {
		$counts = [];
		$rows = $this->MAIN->getDB()->_db_datenholen(
			"select meta from ".$this->MAIN->getDB()->getTabelle('orders').
			" where list_id = ".intval($list_id)." and status in ('draft','completed')"
		);
		foreach ((array) $rows as $row) {
			$meta = json_decode((string) $row['meta'], true);
			if (!is_array($meta) || !is_array($meta['lines'] ?? null)) continue;
			foreach ($meta['lines'] as $l) {
				// fees are money-only lines (3.3.0) — they never consumed
				// a seat and must never count as sold tickets
				if ((string)($l['product_type'] ?? '') === 'fee') continue;
				$pid = isset($l['product_id']) ? intval($l['product_id']) : 0;
				$qty = max(1, intval($l['qty'] ?? 1));
				if ($pid > 0) $counts[$pid] = ($counts[$pid] ?? 0) + $qty;
				// lines without a product (legacy amount-only sales) collect
				// under key 0 — they count towards the list's overall
				// capacity but never match a per-product gate.
				else $counts[0] = ($counts[0] ?? 0) + $qty;
			}
		}
		return $counts;
	}

	private function addInternalOrder($data) {
		$list_id = isset($data['list_id']) ? intval($data['list_id']) : 0;
		if ($list_id < 1) throw new Exception("#9240 list id is missing");
		$amount = isset($data['amount']) ? intval($data['amount']) : 1;
		$listObj = $this->getList(['id'=>$list_id]); // throws #104/#105 when unknown
		$listMeta = $this->MAIN->getCore()->encodeMetaValuesAndFillObjectList($listObj['meta']);
		// Overall capacity shared by every ticket type of the list — the
		// venue's seats. 0 (default) = no overall limit; per-type contingents
		// stay independent on top of it.
		$listMaxTickets = !empty($listMeta['max_tickets']) ? intval($listMeta['max_tickets']) : 0;

		$confirm = !empty($data['confirm']);

		// ── Ticket products (Ticketarten) with prices — product-ticket-entity
		// spec (3.3.0). $data['products'] = [{product_id, qty}, …]. Totals are
		// computed in integer cents; name/price are snapshotted per line so
		// later price changes never rewrite sold orders.
		$lines = [];
		$priceTotalCents = 0;
		$priceCurrency = '';
		$productsInput = (isset($data['products']) && is_array($data['products'])) ? $data['products'] : null;
		if ($productsInput !== null) {
			if (count($productsInput) < 1) throw new Exception("#9254 products array is empty");
			$prodTable = $this->MAIN->getDB()->getTabelle('products');
			// Per-type contingents: draft orders count as reserved, so the
			// check is taken once per sale and again per repeated line below.
			$soldByProduct = $this->getSoldTicketCountsForList($list_id);
			$pendingByProduct = [];
			foreach ($productsInput as $p) {
				$pid = isset($p['product_id']) ? intval($p['product_id']) : 0;
				$qty = isset($p['qty']) ? intval($p['qty']) : 1;
				if ($pid < 1) throw new Exception("#9255 product id missing in products lines");
				if ($qty < 1 || $qty > 100) throw new Exception("#9256 qty must be between 1 and 100");
				$rows = $this->MAIN->getDB()->_db_datenholen("select * from ".$prodTable." where id = ".intval($pid));
				$prod = (is_array($rows) && count($rows) > 0) ? $rows[0] : null;
				if ($prod == null) throw new Exception("#9257 ticket product not found: ".esc_html($pid));
				if (intval($prod['list_id']) != 0 && intval($prod['list_id']) != $list_id) throw new Exception("#9258 ticket product belongs to another list: ".esc_html($pid));
				if (intval($prod['aktiv']) != 1) throw new Exception("#9259 ticket product is not active: ".esc_html($pid));
				$prodMeta = json_decode((string)$prod['meta'], true);
				$line = [
					'product_id' => intval($prod['id']),
					'name' => (string)$prod['name'],
					'price' => self::ticketCentsToPrice(self::ticketPriceToCents($prod['price'])),
					'price_cents' => self::ticketPriceToCents($prod['price']),
					'currency' => strtoupper(substr(trim((string)$prod['currency']), 0, 8)),
					'qty' => $qty,
					'code_ids' => [],
				];
				$line['formatter_values'] = (is_array($prodMeta) && !empty($prodMeta['formatter_values'])) ? stripslashes((string)$prodMeta['formatter_values']) : null;
				$line['proof_required'] = (is_array($prodMeta) && !empty($prodMeta['proof_required'])) ? 1 : 0;
				// tax rate freeze (same principle as the price): the sold
				// order keeps the rate the product had at sale time —
				// resolved per 3.3.0 (product.tax_rate_id > list default,
				// resolveTaxRatePercent). The legacy meta.tax_rate percent
				// only answers when the product has NO rate reference
				// (pre-Slice-A rows keep their documented split).
				$resolvedRate = $this->resolveTaxRatePercent($prod, $listObj);
				if (intval($prod['tax_rate_id'] ?? 0) < 1 && $resolvedRate == 0.0
					&& is_array($prodMeta) && isset($prodMeta['tax_rate']) && floatval($prodMeta['tax_rate']) > 0) {
					$resolvedRate = floatval($prodMeta['tax_rate']);
				}
				$line['tax_rate'] = $resolvedRate;
				// type stamp (3.3.0): drives the money-only fee semantics
				// below and lets order views tell tickets from add-ons
				$line['product_type'] = self::normalizeProductType($prod['product_type'] ?? 'event');
			$line['max_tickets'] = (is_array($prodMeta) && !empty($prodMeta['max_tickets'])) ? intval($prodMeta['max_tickets']) : 0;
			if ($line['max_tickets'] > 0) {
				$taken = intval($soldByProduct[$pid] ?? 0) + intval($pendingByProduct[$pid] ?? 0);
				if ($taken + $qty > $line['max_tickets']) {
					throw new Exception("#9270 sold out — only ".esc_html(max(0, $line['max_tickets'] - $taken))." left for ".esc_html((string)$prod['name']));
				}
			}
			$pendingByProduct[$pid] = intval($pendingByProduct[$pid] ?? 0) + $qty;
				$priceTotalCents += $line['price_cents'] * $qty;
				if ($priceCurrency == '' && $line['currency'] != '') $priceCurrency = $line['currency'];
				$lines[] = $line;
			}

			// ── auto_add fees ride along (3.3.0 Products & Tax) ─────
			// Every active fee (product_type 'fee', auto_add = 1) of this
			// list — or a global one (list_id = 0) — becomes a default
			// order line (system/Vorverkaufsgebuehr): qty 1, money only —
			// no ticket codes, no contingent. A fee the request already
			// includes is never duplicated. Only the products path merges
			// (the legacy amount-only quick sale keeps its exact old shape).
			$chosenIds = [];
			foreach ($lines as $l) { $chosenIds[intval($l['product_id'])] = 1; }
			$feeRows = $this->MAIN->getDB()->_db_datenholen(
				"select * from ".$prodTable." where product_type = 'fee' and auto_add = 1 and aktiv = 1 and list_id in (0, ".intval($list_id).") order by sort asc, name asc"
			);
			foreach ((array) $feeRows as $fee) {
				$fid = intval($fee['id']);
				if (isset($chosenIds[$fid])) continue; // chosen fees never duplicate
				$feeMeta = json_decode((string)$fee['meta'], true);
				$feeLine = [
					'product_id' => $fid,
					'name' => (string)$fee['name'],
					'price' => self::ticketCentsToPrice(self::ticketPriceToCents($fee['price'])),
					'price_cents' => self::ticketPriceToCents($fee['price']),
					'currency' => strtoupper(substr(trim((string)$fee['currency']), 0, 8)),
					'qty' => 1,
					'code_ids' => [],
					'product_type' => 'fee',
					'auto_add' => 1,
				];
				$feeLine['formatter_values'] = (is_array($feeMeta) && !empty($feeMeta['formatter_values'])) ? stripslashes((string)$feeMeta['formatter_values']) : null;
				$feeLine['proof_required'] = (is_array($feeMeta) && !empty($feeMeta['proof_required'])) ? 1 : 0;
				// same freeze rule as every line: resolved rate, legacy fallback
				$feeRate = $this->resolveTaxRatePercent($fee, $listObj);
				if (intval($fee['tax_rate_id'] ?? 0) < 1 && $feeRate == 0.0
					&& is_array($feeMeta) && isset($feeMeta['tax_rate']) && floatval($feeMeta['tax_rate']) > 0) {
					$feeRate = floatval($feeMeta['tax_rate']);
				}
				$feeLine['tax_rate'] = $feeRate;
				$feeLine['max_tickets'] = 0; // fees never consume contingent
				$priceTotalCents += $feeLine['price_cents'];
				if ($priceCurrency == '' && $feeLine['currency'] != '') $priceCurrency = $feeLine['currency'];
				$lines[] = $feeLine;
				$chosenIds[$fid] = 1;
			}
			// ticket amount: fees are money-only lines and never count
			$amount = 0;
			foreach ($lines as $l) {
				if (($l['product_type'] ?? '') === 'fee') continue;
				$amount += intval($l['qty']);
			}
		}
		if ($amount < 1 || $amount > 100) throw new Exception("#9241 amount must be between 1 and 100");

		// Overall capacity: shared pool across every ticket type of the list.
		// Sold + reserved (drafts) + this order must stay within the limit;
		// WooCommerce sales manage their own stock and are not counted.
		if ($listMaxTickets > 0) {
			$soldCounts = $this->getSoldTicketCountsForList($list_id);
			$soldTotal = array_sum($soldCounts);
			$withThisOrder = ($productsInput !== null) ? $soldTotal + array_sum($pendingByProduct ?? []) : $soldTotal + $amount;
			if ($withThisOrder > $listMaxTickets) {
				throw new Exception("#9271 sold out — only ".esc_html(max(0, $listMaxTickets - $soldTotal))." tickets left in total for this list");
			}
		}

		// Bargeld-Back: optional "amount given" — must cover the total; the
		// change is persisted for the cash trail (pure calculator, no drawer).
		$givenCents = null;
		if (isset($data['amount_given']) && trim((string)$data['amount_given']) !== '') {
			$givenCents = self::ticketPriceToCents($data['amount_given']);
			if ($givenCents < $priceTotalCents) throw new Exception("#9260 amount given is less than the total");
		}
		// Payment method whitelist (Saso 2026-10-26): cash is the Kasse
		// default; unknown input NEVER lands raw in the stored meta.
		$paymentMethod = 'cash';
		if (isset($data['payment_method'])) {
			$cand = strtolower(trim(substr((string)$data['payment_method'], 0, 20)));
			if (in_array($cand, ['cash', 'card', 'other'], true)) $paymentMethod = $cand;
		}

		$buyerName = isset($data['customer_name']) ? sanitize_text_field(substr((string) $data['customer_name'], 0, 255)) : '';
		$order_id = $this->MAIN->getDB()->insert("orders", [
			"time"=>current_time('mysql'),
			"list_id"=>$list_id,
			"status"=>$confirm ? "completed" : "draft",
			"payment_note"=>isset($data['payment_note']) ? sanitize_text_field(substr((string) $data['payment_note'], 0, 100)) : "",
			"delivery_state"=>$confirm ? "issued" : "draft",
			"customer_name"=>$buyerName,
			"customer_email"=>isset($data['customer_email']) ? sanitize_email(substr((string)$data['customer_email'], 0, 255)) : "",
			"meta"=>$this->MAIN->getCore()->json_encode_with_error_handling($this->buildInternalOrderMeta($lines, $priceTotalCents, $priceCurrency, $givenCents, $paymentMethod))
		]);

		// formatter from the list (same source addCodeFromListForOrder uses)
		// — $listObj/$listMeta were loaded at the top of addInternalOrder.
		$formatterValues = "";
		if (!empty($listMeta['formatter']['active']) && $listMeta['formatter']['active'] == 1) {
			$formatterValues = stripslashes($listMeta['formatter']['format']);
		}

		// Issuing plan: one entry per ticket. Legacy path (no products) = one
		// implicit line using the list formatter. Product path may override the
		// formatter per line (product meta formatter_values).
		$plan = [];
		if (count($lines) > 0) {
			foreach ($lines as $li => $line) {
				// fees are money-only order lines (3.3.0) — no ticket codes
				if (($line['product_type'] ?? '') === 'fee') continue;
				for ($i = 0; $i < $line['qty']; $i++) {
					$plan[] = [$li, $line['formatter_values'] !== null ? $line['formatter_values'] : $formatterValues];
				}
			}
		} else {
			for ($i = 0; $i < $amount; $i++) $plan[] = [null, $formatterValues];
		}

		$code_ids = [];
		$codes = [];
		$urls = [];
		foreach ($plan as $planEntry) {
			$lineIdx = $planEntry[0];
			$useFormatter = $planEntry[1];
			$counter = 0;
			$id = 0;
			$code = "";
			while($counter < 500) {
				$counter++;
				$code = $this->generateCode($useFormatter);
				try {
					$id = $this->addCode(["code"=>$code, "list_id"=>$list_id]);
					break;
				} catch(Exception $e) {
					if (substr($e->getMessage(), 0, 5) == "#208 ") throw $e; // limit reached
				}
			}
			if ($id == 0) throw new Exception("#9242 could not generate a unique ticket code");
			$this->MAIN->getDB()->update("codes", ["internal_order_id"=>$order_id], ["id"=>$id]);
			$codeObj = $this->MAIN->getCore()->retrieveCodeById($id);
			$metaObj = $this->MAIN->getCore()->encodeMetaValuesAndFillObject($codeObj['meta'], $codeObj);
			$metaObj['internal_order'] = ["id"=>$order_id, "status"=>$confirm ? "completed" : "draft"];
			// Buyer freeze: the scanner's large guest-name display reads the
			// customer name from the ticket itself — one shape for Kasse and
			// online-shop sales alike.
			if ($buyerName !== '') {
				$metaObj['internal_order']['customer_name'] = $buyerName;
			}
			// Ticket-type snapshot (same freeze principle as the price): the
			// order-less ticket PDF and later views show the ticket type it
			// was sold as, independent of the products table.
			if ($lineIdx !== null) {
				$metaObj['internal_order']['product_id'] = intval($lines[$lineIdx]['product_id']);
				$metaObj['internal_order']['product_name'] = (string) $lines[$lineIdx]['name'];
				$metaObj['internal_order']['price_cents'] = intval($lines[$lineIdx]['price_cents']);
				$metaObj['internal_order']['currency'] = (string) $lines[$lineIdx]['currency'];
				// Proof-of-eligibility freeze (discount ticket types): the line
				// flag is snapshotted onto the ticket so the scanner can demand
				// the door check without a live product lookup.
				if (!empty($lines[$lineIdx]['proof_required'])) {
					$metaObj['internal_order']['proof_required'] = 1;
				}
			}
			// ticket marker + list idcode (getTicketId resolves on first read when
			// missing — calling it here warms it so the ticket is scanner-ready)
			$this->MAIN->getCore()->getTicketId($codeObj, $metaObj);
			// getTicketId only persists in the order-less idcode case — write
			// the internal-order snapshot (ticket type, price, proof flag)
			// deterministically for every generated ticket.
			$codeObj = $this->MAIN->getCore()->saveMetaObject($codeObj, $metaObj);
			$code_ids[] = $id;
			$codes[] = $code;
			if ($lineIdx !== null) $lines[$lineIdx]['code_ids'][] = $id;
			// print-preview URL: the ticket page needs the full ticket id
			$urls[] = $this->MAIN->getCore()->getTicketURL($codeObj, $metaObj);
		}
		// second write: flat aggregate + the completed meta (line code_ids are
		// only known after generation — the insert-time meta had them empty)
		$this->MAIN->getDB()->update("orders", [
			"code_ids"=>$this->MAIN->getCore()->json_encode_with_error_handling($code_ids),
			"meta"=>$this->MAIN->getCore()->json_encode_with_error_handling($this->buildInternalOrderMeta($lines, $priceTotalCents, $priceCurrency, $givenCents, $paymentMethod)),
		], ["id"=>$order_id]);

		// direct confirm at the Kasse: the sale is paid immediately — issue
		// the receipt snapshot right away (same path as the later confirm)
		if ($confirm) {
			try {
				$this->ensureInternalOrderReceipt($order_id);
			} catch (Exception $e) {
				$this->logErrorToDB($e, null, "receipt on immediate sale order #".$order_id);
			}
		}

		do_action( $this->MAIN->_do_action_prefix.'admin_addInternalOrder', $order_id, $code_ids, $data );
		$ret = ["order_id"=>$order_id, "code_ids"=>$code_ids, "codes"=>$codes, "urls"=>$urls, "status"=>$confirm ? "completed" : "draft"];
		if (count($lines) > 0) {
			$ret["price_total"] = self::ticketCentsToPrice($priceTotalCents);
			$ret["price_currency"] = $priceCurrency;
			$ret["lines"] = $lines;
			if ($givenCents !== null) {
				$ret["payment_amount_given"] = self::ticketCentsToPrice($givenCents);
				$ret["payment_change_returned"] = self::ticketCentsToPrice($givenCents - $priceTotalCents);
			}
		}
		return $ret;
	}

	/**
	 * orders.meta payload for a direct-sales order: line snapshots + money
	 * fields (product-ticket-entity spec). Legacy orders keep [] (no keys).
	 */
	private function buildInternalOrderMeta(array $lines, int $priceTotalCents, string $priceCurrency, $givenCents, string $paymentMethod = 'cash'): array {
		if (count($lines) == 0) return [];
		// NOTE: the house JSON encoder runs JSON_NUMERIC_CHECK, so decimal
		// strings ("60.00") decode back as floats. The *_cents integers are
		// the authoritative money values; the display strings are for humans.
		$meta = [
			"lines" => $lines,
			"price_total" => self::ticketCentsToPrice($priceTotalCents),
			"price_total_cents" => $priceTotalCents,
			"price_currency" => $priceCurrency,
			// per-rate tax breakdown (3.3.0 Steuersätze) — consumed by the
			// Kassenbeleg, the order detail view and later online views
			"tax" => self::buildTaxBreakdown($lines),
		];
		if ($givenCents !== null) {
			$meta["payment_amount_given"] = self::ticketCentsToPrice($givenCents);
			$meta["payment_amount_given_cents"] = $givenCents;
			$meta["payment_change_returned"] = self::ticketCentsToPrice($givenCents - $priceTotalCents);
			$meta["payment_change_returned_cents"] = $givenCents - $priceTotalCents;
		}
		// Structured payment trail (Saso 2026-10-26): one nested block, kept
		// beside the flat fields for compatibility — future methods (card
		// terminal, vouchers, split payments) extend here without migrations.
		$meta["payment"] = [
			"method" => $paymentMethod,
			"source" => "kasse",
			"currency" => $priceCurrency,
			"given_cents" => ($givenCents !== null) ? $givenCents : null,
			"change_cents" => ($givenCents !== null) ? ($givenCents - $priceTotalCents) : null,
		];
		return $meta;
	}

	/**
	 * Tax rate input normalizer (3.3.0 Steuersätze): accepts "19", "19,5",
	 * "7.5"; empty = 0.0; anything non-numeric or outside 0–100 -> #9278.
	 * Pure helper — shared by addTicketProduct / editTicketProduct.
	 */
	public static function normalizeTaxRate($raw): float {
		$s = trim((string)$raw);
		if ($s === "") return 0.0;
		$normalized = str_replace(",", ".", $s);
		if (!is_numeric($normalized)) throw new Exception("#9278 tax rate must be a number between 0 and 100");
		$rate = round(floatval($normalized), 2);
		if ($rate < 0 || $rate > 100) throw new Exception("#9278 tax rate must be a number between 0 and 100");
		return $rate;
	}

	/**
	 * Per-rate tax breakdown of sold lines (3.3.0 Steuersätze). Prices are
	 * gross-inclusive (German retail model): net = round(gross / (1 + rate/100))
	 * per LINE in cents, tax = gross - net — so net + tax always equals gross
	 * exactly and the totals are float-free sums. Rates DESC (standard rate
	 * first, as German receipts show them). Pure helper, directly testable.
	 */
	public static function buildTaxBreakdown(array $lines): array {
		$byRate = [];
		foreach ($lines as $line) {
			$rate = isset($line['tax_rate']) ? floatval($line['tax_rate']) : 0.0;
			$gross = intval($line['price_cents'] ?? 0) * max(1, intval($line['qty'] ?? 1));
			$net = ($rate > 0) ? intval(round($gross / (1 + $rate / 100))) : $gross;
			$tax = $gross - $net;
			$key = number_format($rate, 2, ".", "");
			if (!isset($byRate[$key])) {
				$byRate[$key] = ["rate" => $rate, "net_cents" => 0, "tax_cents" => 0, "gross_cents" => 0];
			}
			$byRate[$key]['net_cents'] += $net;
			$byRate[$key]['tax_cents'] += $tax;
			$byRate[$key]['gross_cents'] += $gross;
		}
		krsort($byRate); // 19.00 before 7.00 before 0.00
		return [
			"rates" => array_values($byRate),
			"total_net_cents" => array_sum(array_column($byRate, 'net_cents')),
			"total_tax_cents" => array_sum(array_column($byRate, 'tax_cents')),
		];
	}

	/** decimal price string/expression to integer cents (never float-added). */
	public static function ticketPriceToCents($price): int {
		$p = floatval(str_replace(",", ".", (string)$price));
		return (int) round($p * 100);
	}

	/** integer cents to canonical decimal string '12.34'. */
	public static function ticketCentsToPrice(int $cents): string {
		return number_format($cents / 100, 2, ".", "");
	}

	/**
	 * Ticket products (Ticketarten) of a list/event — the Kasse picker source
	 * and the basis for the later online sales surface (no WooCommerce).
	 */
	public function getTicketProducts($data): array {
		$table = $this->MAIN->getDB()->getTabelle('products');
		$where = "1=1";
		if (isset($data['list_id'])) $where .= " and list_id = ".intval($data['list_id']);
		if (isset($data['aktiv'])) $where .= " and aktiv = ".intval($data['aktiv']);
		// 3.3.0 Products & Tax: type filter for the admin section (fail
		// closed on an unknown type — same whitelist as the save path)
		if (isset($data['product_type'])) $where .= " and product_type = '".$this->validateProductType($data['product_type'])."'";
		$daten = $this->MAIN->getDB()->_db_datenholen("select * from ".$table." where ".$where." order by sort asc, name asc");
		if (!is_array($daten)) $daten = [];
		foreach ($daten as &$r) {
			$r['meta_obj'] = json_decode((string)$r['meta'], true) ?: [];
			$r['price_cents'] = self::ticketPriceToCents($r['price']);
			$r['proof_required'] = !empty($r['meta_obj']['proof_required']) ? 1 : 0;
			$r['max_tickets'] = isset($r['meta_obj']['max_tickets']) ? intval($r['meta_obj']['max_tickets']) : 0;
			// flat tax rate (3.3.0) — Kasse dialog + shop front render "inkl. x % MwSt" from it
			$r['tax_rate'] = isset($r['meta_obj']['tax_rate']) ? floatval($r['meta_obj']['tax_rate']) : 0.0;
			// flat type/rate/flags (3.3.0 Slice B — admin section + Kasse/shop
			// behaviour switches; defaults mirror the column defaults so rows
			// from a not-yet-migrated schema behave like legacy products)
			$r['product_type'] = self::normalizeProductType($r['product_type'] ?? 'event');
			$r['tax_rate_id'] = intval($r['tax_rate_id'] ?? 0);
			$r['is_optional'] = !empty($r['is_optional']) ? 1 : 0;
			$r['auto_add'] = !empty($r['auto_add']) ? 1 : 0;
			$r['sold'] = 0;
			unset($r['meta']);
		}
		unset($r); // break the & reference BEFORE any later foreach reuses $r
		// resolve category names in one pass (categories are few — no join)
		$catNames = [];
		foreach ($this->getProductCategories()['categories'] as $c) {
			$catNames[intval($c['id'])] = (string) $c['name'];
		}
		// display_desc — the description to render depends on the product
		// type (Saso 2026-10-27, spec: produkt-desc-typ-abhaengig;
		// priority sharpened 2026-10-28: a product carrying its OWN desc
		// always shows it — the list desc is the FALLBACK, not the override):
		// own desc > list desc (ticket products, list_id > 0) > ''.
		// Global products (list_id = 0, drinks/merch) only ever use their own
		// desc — there is no list to fall back to.
		// One pass over the lists table, same sanitize contract as _getLists.
		$listDescs = [];
		$listIdsForDesc = [];
		foreach ($daten as $r) { if (!empty($r['list_id'])) $listIdsForDesc[intval($r['list_id'])] = 1; }
		if (!empty($listIdsForDesc)) {
			$listsTable = $this->MAIN->getDB()->getTabelle("lists");
			foreach ($this->MAIN->getDB()->_db_datenholen("select id, meta from ".$listsTable." where id in (".implode(",", array_map('intval', array_keys($listIdsForDesc))).")") as $lrow) {
				$lm = json_decode((string) $lrow['meta'], true);
				$listDescs[intval($lrow['id'])] = (is_array($lm) && isset($lm['desc']) && is_string($lm['desc']) && $lm['desc'] !== "")
					? wp_kses_post(wp_unslash($lm['desc']))
					: "";
			}
		}
		foreach ($daten as $i => $r) {
			$daten[$i]['category_id'] = intval($r['category_id'] ?? 0);
			$daten[$i]['category_name'] = $daten[$i]['category_id'] > 0 && isset($catNames[$daten[$i]['category_id']]) ? $catNames[$daten[$i]['category_id']] : '';
			$prodDesc = isset($r['meta_obj']['description']) && is_string($r['meta_obj']['description']) ? trim($r['meta_obj']['description']) : '';
			$lid = intval($r['list_id'] ?? 0);
			$daten[$i]['display_desc'] = $prodDesc !== ''
				? $prodDesc
				: (($lid > 0 && isset($listDescs[$lid]) && $listDescs[$lid] !== '') ? $listDescs[$lid] : '');
		}
		unset($r);
		// sold counts in one pass (per-type contingents display)
		$listIds = [];
		foreach ($daten as $r) { if (!empty($r['list_id'])) $listIds[intval($r['list_id'])] = 1; }
		$soldByList = [];
		foreach (array_keys($listIds) as $lid) { $soldByList[$lid] = $this->getSoldTicketCountsForList($lid); }
		foreach ($daten as $i => $r) {
			$lid = intval($r['list_id'] ?? 0);
			if ($lid > 0) $daten[$i]['sold'] = intval($soldByList[$lid][intval($r['id'])] ?? 0);
		}
		unset($r);
		return ["products" => $daten];
	}

	/**
	 * Admin section payload (3.3.0 Products & Tax Slice B): every product
	 * across all lists + global (list_id = 0) with the flat type/rate/flag
	 * fields from getTicketProducts, plus the display fields the section
	 * table renders — the list NAME and the RESOLVED rate percent
	 * (product rate > list default > 0, resolveTaxRatePercent). Same
	 * filters as getTicketProducts (list_id / aktiv / product_type).
	 * SRP: PHP delivers data, backend.js renders.
	 */
	public function getProductsForAdmin($data = []): array {
		$products = $this->getTicketProducts($data)['products'] ?? [];
		if (!is_array($products)) $products = [];
		$listsTable = $this->MAIN->getDB()->getTabelle('lists');
		$listRows = [];
		foreach ($this->MAIN->getDB()->_db_datenholen("select id, name, default_tax_rate_id from ".$listsTable) as $lrow) {
			$listRows[intval($lrow['id'])] = [
				"name" => (string)$lrow['name'],
				"default_tax_rate_id" => intval($lrow['default_tax_rate_id'] ?? 0),
			];
		}
		foreach ($products as $i => $p) {
			$lid = intval($p['list_id'] ?? 0);
			$list = isset($listRows[$lid]) ? $listRows[$lid] : null;
			$products[$i]['list_name'] = $list !== null ? $list['name'] : '';
			$products[$i]['resolved_tax_rate_percent'] = $this->resolveTaxRatePercent($p, $list);
		}
		return ["products" => $products];
	}

	/**
	 * Public shop catalog (3.3.0 Slice 1, Saso 2026-10-28 "full eigener
	 * Ticket-Shop"): the lists flagged show_in_shop = 1 with their active
	 * products, grouped by category. Opt-in gate — a list WITHOUT the flag
	 * (0 or absent) stays out of the public face (deliberately stricter
	 * than the premium /tickets/ Kasse overview, where absence means
	 * visible; see the editList show_in_shop comment).
	 * $data['only_ids'] optionally scopes the catalog to explicit list
	 * ids (targeted embedding / test scoping on the shared test DB).
	 */
	public function getShopCatalog($data = []): array {
		$listsTable = $this->MAIN->getDB()->getTabelle("lists");
		$daten = $this->MAIN->getDB()->_db_datenholen("select * from ".$listsTable." order by name asc");
		if (!is_array($daten)) $daten = [];
		$onlyIds = [];
		if (isset($data['only_ids']) && is_array($data['only_ids'])) {
			foreach ($data['only_ids'] as $oid) { $onlyIds[intval($oid)] = 1; }
		}
		$categories = $this->getProductCategories()['categories'];
		$catalog = [];
		foreach ($daten as $lrow) {
			if (!empty($onlyIds) && empty($onlyIds[intval($lrow['id'])])) continue;
			$lm = json_decode((string)$lrow['meta'], true);
			$showInShop = (is_array($lm) && isset($lm['show_in_shop'])) ? intval($lm['show_in_shop']) : 0;
			if ($showInShop !== 1) continue; // the gate: 1 = public, 0/absent = hidden
			$products = $this->getTicketProducts(['list_id' => intval($lrow['id']), 'aktiv' => 1])['products'];
			if (!is_array($products)) $products = [];
			// resolved VAT rate per product (3.3.0 Slice C): product rate >
			// list default > legacy meta percent > 0 — the shop front's
			// 'incl. x % VAT' renders THIS, never a stale flat copy
			foreach ($products as $i => $p) {
				$resolved = $this->resolveTaxRatePercent($p, $lrow);
				if (intval($p['tax_rate_id'] ?? 0) < 1 && $resolved == 0.0 && floatval($p['tax_rate'] ?? 0) > 0) {
					$resolved = floatval($p['tax_rate']);
				}
				$products[$i]['resolved_tax_rate_percent'] = $resolved;
			}
			$catalog[] = [
				"id" => intval($lrow['id']),
				"name" => (string)$lrow['name'],
				// event head (Slice 2, additive — Slice 1 consumers see one
				// extra key): stored list-meta strings, sanitized at write
				// time (_setMetaDataForList), rendered esc_html'd
				"event" => self::shopEventMetaOf($lm),
				// products arrive with the full display_desc contract
				// (own desc > list desc > '', kses-sanitized) and the
				// resolved category name — inherited from getTicketProducts
				"groups" => self::groupShopProductsByCategory($products, $categories),
			];
		}
		return ["catalog" => $catalog];
	}

	/**
	 * Event-head fields of a list meta (3.2.9 keys), delivered as plain
	 * strings — '' when absent. Pure helper, no DB access.
	 */
	public static function shopEventMetaOf($listMeta): array {
		$lm = is_array($listMeta) ? $listMeta : [];
		return [
			"event_start_date" => isset($lm['event_start_date']) ? (string)$lm['event_start_date'] : "",
			"event_start_time" => isset($lm['event_start_time']) ? (string)$lm['event_start_time'] : "",
			"event_location" => isset($lm['event_location']) ? (string)$lm['event_location'] : "",
		];
	}

	/**
	 * Public event detail payload (3.3.0 Slice 2): ONE shop list (the
	 * "event") with its event head and product groups. Same gate as the
	 * catalog — show_in_shop = 1; an unknown or hidden list yields []
	 * (the detail page is invisible too). Built ON the catalog scoping,
	 * so grouping/display_desc logic is never copied.
	 */
	public function getShopEvent($data = []): array {
		$listId = isset($data['list_id']) ? intval($data['list_id']) : 0;
		if ($listId < 1) return [];
		$catalog = $this->getShopCatalog(['only_ids' => [$listId]]);
		if (!isset($catalog['catalog'][0]) || !is_array($catalog['catalog'][0])) return [];
		return $catalog['catalog'][0];
	}

	/**
	 * Group catalog products by their category: one group per category
	 * that carries at least one of the products, in the categories' own
	 * order (sort asc, name asc — as getProductCategories delivers).
	 * Products without a usable category (category_id = 0 or a dangling
	 * reference) share the LAST group with an empty name (renders
	 * without a header). Pure helper — no DB access, directly testable.
	 */
	public static function groupShopProductsByCategory(array $products, array $categories): array {
		$catOrder = [];
		$catNames = [];
		foreach ($categories as $c) {
			$cid = intval($c['id']);
			$catOrder[$cid] = count($catOrder);
			$catNames[$cid] = isset($c['name']) ? (string)$c['name'] : "";
		}
		$groups = []; // keyed by category position (uncategorized = PHP_INT_MAX)
		foreach ($products as $p) {
			$cid = isset($p['category_id']) ? intval($p['category_id']) : 0;
			$known = $cid > 0 && isset($catOrder[$cid]);
			$pos = $known ? $catOrder[$cid] : PHP_INT_MAX;
			if (!isset($groups[$pos])) {
				$groups[$pos] = [
					"category_id" => $known ? $cid : 0,
					"category_name" => $known ? $catNames[$cid] : "",
					"products" => [],
				];
			}
			$groups[$pos]['products'][] = $p;
		}
		ksort($groups); // category order asc — the PHP_INT_MAX group lands last
		return array_values($groups);
	}

	public function addTicketProduct($data): array {
		if (!isset($data['name']) || trim((string)$data['name']) == "") throw new Exception("#9250 name parameter missing - cannot add ticket product");
		$list_id = isset($data['list_id']) ? intval($data['list_id']) : 0;
		// list_id = 0 is a VALID scope: global non-event products (drinks,
		// merchandise …) sold at the Kasse or shop without any event
		// (Saso 2026-10-27 "non-event produkte wie trinken").
		if ($list_id < 0) throw new Exception("#9251 list id is missing");
		if ($list_id > 0) $this->getList(['id'=>$list_id]); // throws #104/#105 when unknown
		$priceCents = self::ticketPriceToCents(isset($data['price']) ? $data['price'] : 0);
		if ($priceCents < 0) throw new Exception("#9252 price must not be negative");
		$category_id = $this->validateProductCategoryId(isset($data['category_id']) ? intval($data['category_id']) : 0);
		// Tax rate (Steuersatz, 3.3.0): gross-inclusive price model, so the
		// rate only documents how the price splits into net/tax. Stored on
		// the product meta and frozen into every sold order line.
		$taxRate = 0.0;
		if (isset($data['tax_rate']) && trim((string)$data['tax_rate']) !== '') {
			$taxRate = self::normalizeTaxRate($data['tax_rate']);
		}
		// 3.3.0 Products & Tax Slice B: type + rate reference + flags on the
		// product columns. An explicit tax_rate_id is authoritative — the
		// legacy meta.tax_rate percent is kept in sync from it (old readers
		// — Kasse dialog, receipt, shop front — keep rendering the split).
		$productType = isset($data['product_type']) ? self::validateProductType($data['product_type']) : 'event';
		$taxRateId = $this->validateTaxRateId(isset($data['tax_rate_id']) ? intval($data['tax_rate_id']) : 0);
		if (isset($data['tax_rate_id'])) $taxRate = $this->taxRatePercentOf($taxRateId);
		// plan default: a type 'product' is an optional add-on unless said otherwise
		$isOptional = isset($data['is_optional']) ? (!empty($data['is_optional']) ? 1 : 0) : ($productType === 'product' ? 1 : 0);
		$autoAdd = !empty($data['auto_add']) ? 1 : 0;
		$meta = [
			"description" => isset($data['description']) ? wp_kses_post((string)$data['description']) : "",
			"formatter_values" => isset($data['formatter_values']) ? (string)$data['formatter_values'] : "",
			"proof_required" => !empty($data['proof_required']) ? 1 : 0,
			"max_tickets" => (isset($data['max_tickets']) && intval($data['max_tickets']) > 0) ? intval($data['max_tickets']) : 0,
			"tax_rate" => $taxRate,
		];
		$id = $this->MAIN->getDB()->insert("products", [
			"time"=>wp_date("Y-m-d H:i:s"),
			"list_id"=>$list_id,
			"name"=>sanitize_text_field(substr(trim((string)$data['name']), 0, 255)),
			"price"=>self::ticketCentsToPrice($priceCents),
			"currency"=>strtoupper(substr(sanitize_text_field(isset($data['currency']) ? (string)$data['currency'] : ""), 0, 8)),
			"aktiv"=>isset($data['aktiv']) ? intval($data['aktiv']) : 1,
			"sort"=>isset($data['sort']) ? intval($data['sort']) : 0,
			"category_id"=>$category_id,
			"product_type"=>$productType,
			"tax_rate_id"=>$taxRateId,
			"is_optional"=>$isOptional,
			"auto_add"=>$autoAdd,
			"meta"=>$this->MAIN->getCore()->json_encode_with_error_handling($meta),
		]);
		return ["id"=>$id];
	}

	/**
	 * Product type whitelist + validation for the save path and the
	 * getTicketProducts filter (3.3.0 Products & Tax Slice B):
	 * 'event' (the ticket itself, mandatory), 'product' (optional add-on,
	 * e.g. drinks), 'fee' (auto-added default line when auto_add = 1).
	 * Anything else -> #9282 (fail closed, house style).
	 */
	public static function validateProductType($raw): string {
		$type = trim((string)$raw);
		if (!in_array($type, ['event', 'product', 'fee'], true)) {
			throw new Exception("#9282 invalid product type: ".esc_html($type));
		}
		return $type;
	}

	/** Read-side twin of validateProductType: never throws, defaults legacy/unknown to 'event'. */
	public static function normalizeProductType($raw): string {
		$type = trim((string)$raw);
		return in_array($type, ['event', 'product', 'fee'], true) ? $type : 'event';
	}

	/**
	 * Rate reference check for products (3.3.0 Slice B): 0 = no own rate
	 * (falls through to the list default, resolveTaxRatePercent), anything
	 * else must exist and must not be soft-deleted — fail closed (#9283)
	 * instead of silently storing a dangling reference.
	 */
	private function validateTaxRateId(int $tax_rate_id): int {
		if ($tax_rate_id < 0) throw new Exception("#9283 invalid tax rate id: ".esc_html($tax_rate_id));
		if ($tax_rate_id === 0) return 0;
		$rows = $this->MAIN->getDB()->_db_datenholen("select id from ".$this->MAIN->getDB()->getTabelle('tax_rates')." where id = ".$tax_rate_id." and is_deleted = 0 limit 1");
		if (!is_array($rows) || count($rows) == 0) throw new Exception("#9283 tax rate not found: ".esc_html($tax_rate_id));
		return $tax_rate_id;
	}

	/** Percent of one tax rate row (0.0 when unknown) — for the meta.tax_rate sync. */
	private function taxRatePercentOf(int $tax_rate_id): float {
		if ($tax_rate_id < 1) return 0.0;
		$rows = $this->MAIN->getDB()->_db_datenholen("select percent from ".$this->MAIN->getDB()->getTabelle('tax_rates')." where id = ".$tax_rate_id." and is_deleted = 0 limit 1");
		return (is_array($rows) && count($rows) > 0) ? floatval($rows[0]['percent']) : 0.0;
	}

	/**
	 * Category reference check for products: 0 = no category (always valid),
	 * anything else must exist in product_categories — fail closed on
	 * dangling references instead of silently storing them.
	 */
	private function validateProductCategoryId(int $category_id): int {
		if ($category_id < 1) return 0;
		$table = $this->MAIN->getDB()->getTabelle('product_categories');
		$rows = $this->MAIN->getDB()->_db_datenholen("select id from ".$table." where id = ".intval($category_id)." limit 1");
		if (!is_array($rows) || count($rows) == 0) throw new Exception("#9260 product category not found: ".intval($category_id));
		return intval($category_id);
	}

	public function getProductCategories($data = []): array {
		$table = $this->MAIN->getDB()->getTabelle('product_categories');
		$where = "1=1";
		if (isset($data['aktiv'])) $where .= " and aktiv = ".intval($data['aktiv']);
		$daten = $this->MAIN->getDB()->_db_datenholen("select * from ".$table." where ".$where." order by sort asc, name asc");
		if (!is_array($daten)) $daten = [];
		foreach ($daten as &$r) {
			$r['meta_obj'] = json_decode((string)$r['meta'], true) ?: [];
			unset($r['meta']);
		}
		unset($r);
		return ["categories" => $daten];
	}

	public function addProductCategory($data): array {
		if (!isset($data['name']) || trim((string)$data['name']) == "") throw new Exception("#9261 name parameter missing - cannot add product category");
		$id = $this->MAIN->getDB()->insert("product_categories", [
			"time"=>wp_date("Y-m-d H:i:s"),
			"name"=>sanitize_text_field(substr(trim((string)$data['name']), 0, 255)),
			"aktiv"=>isset($data['aktiv']) ? intval($data['aktiv']) : 1,
			"sort"=>isset($data['sort']) ? intval($data['sort']) : 0,
			"meta"=>$this->MAIN->getCore()->json_encode_with_error_handling(isset($data['meta']) && is_array($data['meta']) ? $data['meta'] : []),
		]);
		return ["id"=>$id];
	}

	public function updateProductCategory($data): array {
		if (!isset($data['id']) || intval($data['id']) == 0) throw new Exception("#9262 product category id missing");
		if (!isset($data['name']) || trim((string)$data['name']) == "") throw new Exception("#9261 name parameter missing");
		$id = intval($data['id']);
		$table = $this->MAIN->getDB()->getTabelle('product_categories');
		$rows = $this->MAIN->getDB()->_db_datenholen("select * from ".$table." where id = ".$id);
		if (!is_array($rows) || count($rows) == 0) throw new Exception("#9263 product category not found: ".esc_html($id));
		$cat = $rows[0];
		$this->MAIN->getDB()->update("product_categories", [
			"name"=>sanitize_text_field(substr(trim((string)$data['name']), 0, 255)),
			"aktiv"=>isset($data['aktiv']) ? intval($data['aktiv']) : intval($cat['aktiv']),
			"sort"=>isset($data['sort']) ? intval($data['sort']) : intval($cat['sort']),
		], ["id"=>$id]);
		return ["id"=>$id];
	}

	public function deleteProductCategory($data): array {
		if (!isset($data['id']) || intval($data['id']) == 0) throw new Exception("#9262 product category id missing");
		$id = intval($data['id']);
		// products survive with category_id = 0 — never cascade-delete products
		$this->MAIN->getDB()->_db_query("update ".$this->MAIN->getDB()->getTabelle('products')." set category_id = 0 where category_id = ".$id);
		$this->MAIN->getDB()->_db_query("delete from ".$this->MAIN->getDB()->getTabelle('product_categories')." where id = ".$id);
		return ["id"=>$id, "removed"=>true];
	}

	public function editTicketProduct($data): array {
		if (!isset($data['id']) || intval($data['id']) == 0) throw new Exception("#9253 ticket product id missing");
		if (!isset($data['name']) || trim((string)$data['name']) == "") throw new Exception("#9250 name parameter missing");
		$id = intval($data['id']);
		$table = $this->MAIN->getDB()->getTabelle('products');
		$rows = $this->MAIN->getDB()->_db_datenholen("select * from ".$table." where id = ".$id);
		if (!is_array($rows) || count($rows) == 0) throw new Exception("#9257 ticket product not found: ".esc_html($id));
		$prod = $rows[0];
		$priceCents = self::ticketPriceToCents(isset($data['price']) ? $data['price'] : $prod['price']);
		if ($priceCents < 0) throw new Exception("#9252 price must not be negative");
		$felder = [
			"name"=>sanitize_text_field(substr(trim((string)$data['name']), 0, 255)),
			"price"=>self::ticketCentsToPrice($priceCents),
			"currency"=>strtoupper(substr(sanitize_text_field(isset($data['currency']) ? (string)$data['currency'] : (string)$prod['currency']), 0, 8)),
			"aktiv"=>isset($data['aktiv']) ? intval($data['aktiv']) : intval($prod['aktiv']),
			"sort"=>isset($data['sort']) ? intval($data['sort']) : intval($prod['sort']),
		];
		if (isset($data['list_id'])) {
			$list_id = intval($data['list_id']);
			if ($list_id < 0) throw new Exception("#9251 list id is missing");
			if ($list_id > 0) $this->getList(['id'=>$list_id]);
			$felder["list_id"] = $list_id;
		}
		if (isset($data['category_id'])) $felder["category_id"] = $this->validateProductCategoryId(intval($data['category_id']));
		// 3.3.0 Products & Tax Slice B: fields not sent keep their current
		// value (backward compat — callers that never heard of the new
		// columns behave exactly as before).
		if (isset($data['product_type'])) $felder["product_type"] = self::validateProductType($data['product_type']);
		if (isset($data['tax_rate_id'])) {
			$taxRateId = $this->validateTaxRateId(intval($data['tax_rate_id']));
			$felder["tax_rate_id"] = $taxRateId;
		}
		if (isset($data['is_optional'])) $felder["is_optional"] = !empty($data['is_optional']) ? 1 : 0;
		if (isset($data['auto_add'])) $felder["auto_add"] = !empty($data['auto_add']) ? 1 : 0;
		$metaObj = json_decode((string)$prod['meta'], true) ?: [];
		if (isset($data['description'])) $metaObj['description'] = wp_kses_post((string)$data['description']);
		if (isset($data['formatter_values'])) $metaObj['formatter_values'] = (string)$data['formatter_values'];
		if (isset($data['proof_required'])) $metaObj['proof_required'] = !empty($data['proof_required']) ? 1 : 0;
		if (isset($data['max_tickets'])) $metaObj['max_tickets'] = intval($data['max_tickets']) > 0 ? intval($data['max_tickets']) : 0;
		if (isset($data['tax_rate'])) $metaObj['tax_rate'] = self::normalizeTaxRate($data['tax_rate']);
		// an explicit tax_rate_id wins over a raw percent: sync the legacy
		// meta.tax_rate from the referenced rate (0 clears it)
		if (isset($data['tax_rate_id'])) $metaObj['tax_rate'] = $this->taxRatePercentOf(intval($data['tax_rate_id']));
		$felder["meta"] = $this->MAIN->getCore()->json_encode_with_error_handling($metaObj);
		$this->MAIN->getDB()->update("products", $felder, ["id"=>$id]);
		return ["id"=>$id];
	}

	public function removeTicketProduct($data): array {
		if (!isset($data['id']) || intval($data['id']) == 0) throw new Exception("#9253 ticket product id missing");
		$id = intval($data['id']);
		$table = $this->MAIN->getDB()->getTabelle('products');
		$rows = $this->MAIN->getDB()->_db_datenholen("select * from ".$table." where id = ".$id);
		if (!is_array($rows) || count($rows) == 0) throw new Exception("#9257 ticket product not found: ".esc_html($id));
		$sql = "delete from ".$this->MAIN->getDB()->getTabelle('products')." where id = ".$id;
		$this->MAIN->getDB()->_db_query($sql); // orders keep their line snapshots
		return ["id"=>$id, "removed"=>true];
	}

	// ── Tax rates CRUD (3.3.0 Products & Tax, vault specs/imported-from-plugin/plan-products-mwst.md) ──
	// Error codes (next free after #9278):
	//   #9279 tax rate name missing
	//   #9280 tax rate id missing
	//   #9281 tax rate not found
	// Percent validation reuses normalizeTaxRate (#9278): comma AND point
	// input, 0–100 only, output always decimal POINT (locale-independent).

	/**
	 * All VAT rates for the dropdowns and the "Products & Tax" section.
	 * Soft-deleted rates are never listed; aktiv=1 filters to active only.
	 */
	public function getTaxRates($data = []): array {
		$table = $this->MAIN->getDB()->getTabelle('tax_rates');
		$where = "is_deleted = 0";
		if (isset($data['aktiv'])) $where .= " and aktiv = ".intval($data['aktiv']);
		$daten = $this->MAIN->getDB()->_db_datenholen("select * from ".$table." where ".$where." order by percent desc, name asc");
		if (!is_array($daten)) $daten = [];
		foreach ($daten as &$r) {
			$r['id'] = intval($r['id']);
			$r['percent'] = floatval($r['percent']);
			$r['aktiv'] = intval($r['aktiv']);
		}
		unset($r);
		return ["tax_rates" => $daten];
	}

	/**
	 * Create (no id) or update (id) one VAT rate. Name is required (#9279),
	 * percent runs through normalizeTaxRate (#9278) when sent; fields not
	 * sent keep their current value.
	 */
	public function saveTaxRate($data): array {
		if (!isset($data['name']) || trim((string)$data['name']) == "") throw new Exception("#9279 tax rate name parameter missing - cannot save tax rate");
		$name = sanitize_text_field(substr(trim((string)$data['name']), 0, 255));
		$percent = null;
		if (isset($data['percent']) && trim((string)$data['percent']) !== '') $percent = self::normalizeTaxRate($data['percent']);
		$now = wp_date("Y-m-d H:i:s");
		$by = get_current_user_id();
		$id = 0;
		if (array_key_exists('id', $data)) {
			// an explicitly sent id must be a positive int — a create never
			// carries one, an update always does (#9280, house style)
			$id = intval($data['id']);
			if ($id < 1) throw new Exception("#9280 tax rate id missing - cannot save tax rate");
		}
		if ($id > 0) {
			$rows = $this->MAIN->getDB()->_db_datenholen("select id from ".$this->MAIN->getDB()->getTabelle('tax_rates')." where id = ".$id." and is_deleted = 0 limit 1");
			if (!is_array($rows) || count($rows) == 0) throw new Exception("#9281 tax rate not found: ".esc_html($id));
			$felder = [
				"name" => $name,
				"updated_by" => $by,
				"updated_at" => $now,
			];
			if ($percent !== null) $felder["percent"] = $percent;
			if (isset($data['aktiv'])) $felder["aktiv"] = !empty($data['aktiv']) ? 1 : 0;
			$this->MAIN->getDB()->update("tax_rates", $felder, ["id" => $id]);
			return ["id" => $id];
		}
		$id = $this->MAIN->getDB()->insert("tax_rates", [
			"time" => $now,
			"name" => $name,
			"percent" => ($percent !== null) ? $percent : 0.0,
			"aktiv" => isset($data['aktiv']) ? (!empty($data['aktiv']) ? 1 : 0) : 1,
			"is_deleted" => 0,
			"created_by" => $by,
			"updated_by" => $by,
			"created_at" => $now,
			"updated_at" => $now,
		]);
		return ["id" => $id, "percent" => ($percent !== null) ? $percent : 0.0];
	}

	/**
	 * SOFT delete (is_deleted = 1 — the row survives for order-line history).
	 * Products keep their tax_rate_id: resolution skips deleted rates and
	 * falls through to the list default (resolveTaxRatePercent). Deleting an
	 * already-deleted rate stays a quiet success (idempotent).
	 */
	public function deleteTaxRate($data): array {
		if (!isset($data['id']) || intval($data['id']) == 0) throw new Exception("#9280 tax rate id missing - cannot delete tax rate");
		$id = intval($data['id']);
		$rows = $this->MAIN->getDB()->_db_datenholen("select id, is_deleted from ".$this->MAIN->getDB()->getTabelle('tax_rates')." where id = ".$id." limit 1");
		if (!is_array($rows) || count($rows) == 0) throw new Exception("#9281 tax rate not found: ".esc_html($id));
		if (intval($rows[0]['is_deleted']) !== 1) {
			$this->MAIN->getDB()->update("tax_rates", [
				"is_deleted" => 1,
				"updated_by" => get_current_user_id(),
				"updated_at" => wp_date("Y-m-d H:i:s"),
			], ["id" => $id]);
		}
		return ["id" => $id, "removed" => true];
	}

	/**
	 * Rate resolution per order line (3.3.0): product.tax_rate_id >
	 * list.default_tax_rate_id > 0. Rows (not ids) so callers resolve from
	 * data they already hold. Soft-deleted rates fall through like absent
	 * ones; a DEACTIVATED rate still resolves — aktiv only hides a rate from
	 * new assignments, it must never silently change an assigned product's
	 * documented split. Public: Slice B/C (shop + Kasse) reuse this.
	 */
	public function resolveTaxRatePercent($product = null, $list = null): float {
		$table = $this->MAIN->getDB()->getTabelle('tax_rates');
		$candidates = [
			is_array($product) && isset($product['tax_rate_id']) ? intval($product['tax_rate_id']) : 0,
			is_array($list) && isset($list['default_tax_rate_id']) ? intval($list['default_tax_rate_id']) : 0,
		];
		foreach ($candidates as $rateId) {
			if ($rateId < 1) continue;
			$rows = $this->MAIN->getDB()->_db_datenholen("select percent from ".$table." where id = ".$rateId." and is_deleted = 0 limit 1");
			if (is_array($rows) && count($rows) > 0) return floatval($rows[0]['percent']);
		}
		return 0.0;
	}

	/**
	 * Kasse / order detail: change the status of an internal order.
	 *
	 * completed = payment confirmed (the redeem gate opens).
	 * cancelled = storno: tickets are freed (redeem info cleared, registration
	 * cleared, aktiv reset) and the order loses its ticket binding (they go back
	 * to the pool semantics of order-less codes).
	 * partially_refunded = selected codes (data.codes) are cancelled, the order
	 * keeps the rest; redeem stays open for the remaining tickets.
	 */
	private function setInternalOrderStatus($data) {
		if (!isset($data['id'])) throw new Exception("#9243 order id parameter is missing");
		$order_id = intval($data['id']);
		$order = $this->MAIN->getCore()->getInternalOrderById($order_id);
		if ($order === null) throw new Exception("#9244 internal order not found");
		$status = isset($data['status']) ? trim((string)$data['status']) : "";
		if (!in_array($status, ["draft", "completed", "cancelled", "partially_refunded"], true)) {
			throw new Exception("#9245 invalid status");
		}

		$felder = ["status"=>$status];
		if ($status == "completed") $felder["delivery_state"] = ($order['delivery_state'] == "draft") ? "issued" : $order['delivery_state'];

		// RSVP (3.5.0): the tickets were handed out (QR + PDF per mail) — a
		// cancellation VOIDS them instead of releasing them back into the
		// pool. Released tickets could be sold a second time while the
		// visitor still holds them (finding F-S1, RSVP review).
		$releaseToPool = !isset($data['release_codes_to_pool']) || (bool) $data['release_codes_to_pool'];
		if ($status == "cancelled" || $status == "partially_refunded") {
			$code_ids = json_decode($order['code_ids'], true) ?: [];
			$only = (isset($data['codes']) && is_array($data['codes']) && count($data['codes']) > 0)
				? array_map('strval', $data['codes'])
				: null;
			$remaining = [];
			foreach ($code_ids as $cid) {
				$cancelThis = ($only === null) || in_array(strval($cid), $only, true);
				if (!$cancelThis) { $remaining[] = $cid; continue; }
				try {
					$codeObj = $this->MAIN->getCore()->retrieveCodeById(intval($cid), false);
					$_code = $codeObj['code'];
					// free the ticket: redeem info + registration + meta mirror
					$this->removeUsedInformationFromCode(['code'=>$_code]);
					$this->removeRedeemWoocommerceTicketForCode(['code'=>$_code], $codeObj);
					$this->removeUserRegistrationFromCode(['code'=>$_code]);
					$this->removeUserRegistrationFromCode(['code'=>$_code]);
					if ($releaseToPool) {
						// free the ticket: redeem info + registration + meta mirror
						$metaObj = $this->MAIN->getCore()->encodeMetaValuesAndFillObject($codeObj['meta'], $codeObj);
						unset($metaObj['internal_order']);
						$codeFields = ["internal_order_id"=>0, "aktiv"=>1, "meta"=>$this->MAIN->getCore()->json_encode_with_error_handling($metaObj)];
					} else {
						// void the ticket: it stays linked to the cancelled order
						// (audit trail) and can no longer be redeemed — the
						// visitor holds the QR code, so it must die.
						$codeFields = ["aktiv"=>0];
					}
					$this->MAIN->getDB()->update("codes", $codeFields, ["id"=>intval($cid)]);
				} catch (Exception $e) {
					// a single broken ticket must not block the storno; log and continue
					$this->logErrorToDB($e, null, "direct-sales storno ticket #".$cid);
				}
			}
			if ($status == "cancelled" && $releaseToPool) {
				$felder["code_ids"] = $this->MAIN->getCore()->json_encode_with_error_handling([]);
			} elseif ($releaseToPool) {
				$felder["code_ids"] = $this->MAIN->getCore()->json_encode_with_error_handling($remaining);
			} else {
				// voided tickets stay documented on the cancelled order
				$felder["code_ids"] = $this->MAIN->getCore()->json_encode_with_error_handling($code_ids);
			}
		}

		$ret = $this->MAIN->getDB()->update("orders", $felder, ["id"=>$order_id]);
		// Kassenbeleg (3.3.0): confirming payment issues the receipt snapshot
		// (idempotent — re-confirms keep their number). A receipt failure
		// must never fail the payment confirmation itself.
		if ($status == "completed") {
			try {
				$this->ensureInternalOrderReceipt($order_id);
			} catch (Exception $e) {
				$this->logErrorToDB($e, null, "receipt on confirm order #".$order_id);
			}
		}
		do_action( $this->MAIN->_do_action_prefix.'admin_setInternalOrderStatus', $order_id, $status, $data );
		return $ret;
	}

	/**
	 * Print-preview URL of a single ticket of a direct sale (ticket page).
	 */
	private function getInternalOrderTicketURL($data) {
		if (!isset($data['code_id'])) throw new Exception("#9246 code id parameter is missing");
		$codeObj = $this->MAIN->getCore()->retrieveCodeById(intval($data['code_id']));
		// Draft (unconfirmed) direct sales must not produce print urls — the
		// Kasse prints after "Confirm payment", same rule as the ticket
		// delivery gate (#8030). Non-direct-sale codes pass unchanged.
		if (!$this->MAIN->getCore()->isInternalOrderRedeemable($codeObj)) {
			throw new Exception("#9276 the sale of this ticket has not been confirmed as paid yet");
		}
		$metaObj = $this->MAIN->getCore()->encodeMetaValuesAndFillObject($codeObj['meta'], $codeObj);
		$url = $this->MAIN->getCore()->getTicketURL($codeObj, $metaObj);
		// ?pdf delivers the ticket PDF inline — the Kasse preview opens the PDF
		return ["url"=>$url.'?pdf'];
	}

	/**
	 * Kassenbeleg snapshot of a direct-sale order (3.3.0, POS-Desk model).
	 * Returns the persisted snapshot; generates + persists one on demand for
	 * confirmed orders that predate the feature. Drafts are refused (#9277) —
	 * a receipt proves a PAID sale, same rule as ticket delivery (#8030/#9276).
	 */
	private function getInternalOrderReceipt($data) {
		if (!isset($data['id'])) throw new Exception("#9243 order id parameter is missing");
		return $this->ensureInternalOrderReceipt(intval($data['id']));
	}

	/**
	 * Idempotent receipt accessor: existing snapshot wins, otherwise a
	 * confirmed order gets its number + html built and written back into
	 * orders.meta. Returns ["number"=>..., "html"=>...].
	 */
	public function ensureInternalOrderReceipt(int $order_id): array {
		$order = $this->MAIN->getCore()->getInternalOrderById($order_id);
		if ($order === null) throw new Exception("#9244 internal order not found");
		if ($order['status'] == "draft") {
			throw new Exception("#9277 the sale has not been confirmed as paid yet — receipts are issued after payment confirmation");
		}
		$meta = json_decode((string)$order['meta'], true);
		if (!is_array($meta)) $meta = [];
		if (isset($meta['receipt']['number']) && isset($meta['receipt']['html'])) {
			return ["number"=>(string)$meta['receipt']['number'], "html"=>(string)$meta['receipt']['html'], "order_id"=>$order_id, "status"=>$order['status']];
		}
		// cancelled orders pre-dating the feature: still a valid (paid then
		// stornoed) sale record — the receipt documents the sale, the order
		// status documents the storno. Partially refunded: same.
		$number = $this->generateInternalReceiptNumber();
		$html = $this->buildInternalReceiptHtml($order, $meta, $number);
		$meta['receipt'] = ["number"=>$number, "html"=>$html, "time"=>wp_date("Y-m-d H:i:s")];
		$this->MAIN->getDB()->update("orders", [
			"meta"=>$this->MAIN->getCore()->json_encode_with_error_handling($meta),
		], ["id"=>$order_id]);
		return ["number"=>$number, "html"=>$html, "order_id"=>$order_id, "status"=>$order['status']];
	}

	/**
	 * Sequential receipt number: prefix option + zero-padded (6) max+1 over
	 * every stored receipt — never reused, monotonic (POS-Desk model, but
	 * stored in orders.meta since the orders table has no receipt column).
	 */
	public function generateInternalReceiptNumber(): string {
		$prefix = (string) $this->getOptionValue('receiptNumberPrefix', '');
		$rows = $this->MAIN->getDB()->_db_datenholen(
			"select meta from ".$this->MAIN->getDB()->getTabelle('orders')." where meta like '%receipt%'"
		);
		$max = 0;
		foreach ((array) $rows as $row) {
			$meta = json_decode((string)$row['meta'], true);
			if (!is_array($meta) || !isset($meta['receipt']['number'])) continue;
			$digits = intval(preg_replace('/[^0-9]/', '', (string)$meta['receipt']['number']));
			if ($digits > $max) $max = $digits;
		}
		return $prefix . str_pad((string)($max + 1), 6, "0", STR_PAD_LEFT);
	}

	/**
	 * Receipt HTML — single source of truth for Beleg rendering, POS-Desk
	 * anatomy (buildReceiptHtml): business header, meta line, items with
	 * per-line tax letters (multi-rate only), per-rate tax breakdown
	 * (net + tax = gross), payment block with cash change, footer with
	 * payment method + receipt number. Self-contained inline styles so the
	 * print window needs no plugin CSS. No TSE block — the ET Kasse has no
	 * KassenSichV signature hardware integration.
	 */
	public function buildInternalReceiptHtml(array $order, array $meta, string $number): string {
		$businessName = trim((string) $this->getOptionValue('receiptBusinessName', ''));
		$businessTaxId = trim((string) $this->getOptionValue('receiptBusinessTaxId', ''));
		$currency = (string) ($meta['price_currency'] ?? '');
		$fmt = function($cents) { return number_format(intval($cents) / 100, 2, '.', ''); };

		$h = '<div class="et-receipt" style="font-family:monospace;font-size:12px;color:#111;max-width:380px;">';

		// Header (POS-Desk: business name + tax id)
		if ($businessName !== '') $h .= '<div style="text-align:center;font-weight:700;">' . esc_html($businessName) . '</div>';
		if ($businessTaxId !== '') $h .= '<div style="text-align:center;font-size:10px;color:#666;margin-bottom:4px;">' . esc_html__('VAT ID', 'event-tickets-with-ticket-scanner') . ': ' . esc_html($businessTaxId) . '</div>';

		// Meta
		$h .= '<div style="margin:4px 0;font-size:10px;color:#444;">';
		$h .= esc_html($order['time'] ?? '');
		if (!empty($order['customer_name'])) $h .= ' &bull; ' . esc_html__('Customer', 'event-tickets-with-ticket-scanner') . ': ' . esc_html($order['customer_name']);
		$h .= '</div>';

		// Items (with tax letter markers when multiple rates are sold)
		$taxBlock = (isset($meta['tax']) && is_array($meta['tax'])) ? $meta['tax'] : null;
		$multiTax = is_array($taxBlock) && count($taxBlock['rates'] ?? []) > 1;
		$letterOf = [];
		if ($multiTax) {
			foreach ($taxBlock['rates'] as $i => $r) $letterOf[number_format((float)$r['rate'], 2, '.', '')] = chr(65 + $i);
		}
		$h .= '<div style="border-top:1px dashed #999;border-bottom:1px dashed #999;padding:4px 0;">';
		$lines = (isset($meta['lines']) && is_array($meta['lines'])) ? $meta['lines'] : [];
		if (count($lines) == 0) {
			// legacy amount-only sale: one synthetic ticket line at the total
			$gross = intval($meta['price_total_cents'] ?? 0);
			$h .= '<div style="display:flex;justify-content:space-between;"><span>' . esc_html__('Ticket', 'event-tickets-with-ticket-scanner') . '</span><span>' . $fmt($gross) . '</span></div>';
		}
		foreach ($lines as $line) {
			$qty = max(1, intval($line['qty'] ?? 1));
			$gross = intval($line['price_cents'] ?? 0) * $qty;
			$rateKey = number_format(floatval($line['tax_rate'] ?? 0), 2, '.', '');
			$letter = ($multiTax && isset($letterOf[$rateKey])) ? ' <span style="color:#94a3b8">' . $letterOf[$rateKey] . '</span>' : '';
			$h .= '<div style="display:flex;justify-content:space-between;"><span>' . $qty . 'x ' . esc_html((string)($line['name'] ?? '')) . $letter . '</span><span>' . $fmt($gross) . '</span></div>';
		}
		$h .= '</div>';

		// Totals: per-rate breakdown (always — required by tax law), then net/VAT/total
		$h .= '<div style="padding:4px 0;">';
		if (is_array($taxBlock)) {
			foreach ($taxBlock['rates'] as $r) {
				$prefix = $multiTax ? ($letterOf[number_format((float)$r['rate'], 2, '.', '')] . ' = ') : '';
				$rateLabel = rtrim(rtrim(number_format((float)$r['rate'], 1, '.', ''), '0'), '.');
				$h .= '<div style="font-size:10px;display:flex;justify-content:space-between;"><span>' . $prefix . esc_html__('VAT', 'event-tickets-with-ticket-scanner') . ' ' . esc_html($rateLabel) . '%: ' . $fmt($r['net_cents']) . ' + ' . $fmt($r['tax_cents']) . '</span><span>' . $fmt($r['gross_cents']) . '</span></div>';
			}
			$h .= '<div style="display:flex;justify-content:space-between;font-size:11px;"><span>' . esc_html__('Net', 'event-tickets-with-ticket-scanner') . '</span><span>' . $fmt($taxBlock['total_net_cents'] ?? 0) . '</span></div>';
			$h .= '<div style="display:flex;justify-content:space-between;font-size:11px;"><span>' . esc_html__('VAT', 'event-tickets-with-ticket-scanner') . '</span><span>' . $fmt($taxBlock['total_tax_cents'] ?? 0) . '</span></div>';
		}
		$h .= '<div style="display:flex;justify-content:space-between;font-weight:700;border-top:1px solid #333;margin-top:2px;padding-top:2px;"><span>' . esc_html__('Total', 'event-tickets-with-ticket-scanner') . '</span><span>' . $fmt($meta['price_total_cents'] ?? 0) . ($currency !== '' ? ' ' . esc_html($currency) : '') . '</span></div>';
		$h .= '</div>';

		// Payment (cash change printed like POS-Desk)
		$pmLabels = ['cash' => __('Cash', 'event-tickets-with-ticket-scanner'), 'card' => __('Card', 'event-tickets-with-ticket-scanner'), 'other' => __('Other', 'event-tickets-with-ticket-scanner')];
		$pm = (string) ($meta['payment']['method'] ?? 'cash');
		$pmLabel = $pmLabels[$pm] ?? esc_html($pm);
		if (isset($meta['payment_amount_given_cents'])) {
			$h .= '<div style="font-size:11px;">';
			$h .= '<div style="display:flex;justify-content:space-between;"><span>' . esc_html__('Given', 'event-tickets-with-ticket-scanner') . '</span><span>' . $fmt($meta['payment_amount_given_cents']) . '</span></div>';
			$h .= '<div style="display:flex;justify-content:space-between;font-weight:700;"><span>' . esc_html__('Change', 'event-tickets-with-ticket-scanner') . '</span><span>' . $fmt($meta['payment_change_returned_cents'] ?? 0) . '</span></div>';
			$h .= '</div>';
		}

		// Footer
		$h .= '<div style="border-top:1px dashed #999;margin-top:4px;padding-top:4px;font-size:10px;color:#444;text-align:center;">' . esc_html($pmLabel) . ' &bull; #' . esc_html($number) . '</div>';
		$h .= '</div>';
		return $h;
	}

	/**
	 * (D) Einheitliche Info-Basis — ONE payload builder for the order detail
	 * (3.3.0): the Kasse detail view consumes it today, the later online/
	 * customer view the same shape ("ein Renderer, ein Payload, ein Flag" —
	 * the context flag lives in the RENDERER, the payload stays identical).
	 * Receipt carries the number only; the html stays on the receipt
	 * endpoint. Drafts show lines/money (the Kasse must see what is pending)
	 * but no receipt and no ticket urls — same gate as #8030/#9276.
	 */
	private function getInternalOrderDetails($data) {
		if (!isset($data['id'])) throw new Exception("#9243 order id parameter is missing");
		$order_id = intval($data['id']);
		$order = $this->MAIN->getCore()->getInternalOrderById($order_id);
		if ($order === null) throw new Exception("#9244 internal order not found");
		$meta = json_decode((string)$order['meta'], true);
		if (!is_array($meta)) $meta = [];

		$isDraft = ($order['status'] == "draft");
		$tickets = [];
		if (!$isDraft) {
			$code_ids = json_decode((string)$order['code_ids'], true) ?: [];
			foreach ($code_ids as $cid) {
				$url = "";
				try {
					$codeObj = $this->MAIN->getCore()->retrieveCodeById(intval($cid));
					$metaObj = $this->MAIN->getCore()->encodeMetaValuesAndFillObject($codeObj['meta'], $codeObj);
					$url = $this->MAIN->getCore()->getTicketURL($codeObj, $metaObj);
				} catch (Exception $e) {
					// a single broken ticket must not kill the detail view
					$this->logErrorToDB($e, null, "details url order #".$order_id." ticket #".$cid);
				}
				$tickets[] = ["code_id"=>intval($cid), "url"=>$url];
			}
		}

		return [
			"id"             => $order_id,
			"status"         => (string) $order['status'],
			"time"           => (string) $order['time'],
			"list_id"        => intval($order['list_id']),
			"customer_name"  => (string) ($order['customer_name'] ?? ''),
			"payment_note"   => (string) ($order['payment_note'] ?? ''),
			"lines"          => (isset($meta['lines']) && is_array($meta['lines'])) ? $meta['lines'] : [],
			"price_total"    => (string) ($meta['price_total'] ?? ''),
			"price_total_cents" => intval($meta['price_total_cents'] ?? 0),
			"price_currency" => (string) ($meta['price_currency'] ?? ''),
			"tax"            => (isset($meta['tax']) && is_array($meta['tax'])) ? $meta['tax'] : null,
			"payment"        => (isset($meta['payment']) && is_array($meta['payment'])) ? $meta['payment'] : null,
			"receipt"        => isset($meta['receipt']['number'])
				? ["number"=>(string)$meta['receipt']['number'], "time"=>(string)($meta['receipt']['time'] ?? '')]
				: null,
			"tickets"        => $tickets,
		];
	}

	private function emptyTableErrorLogs() {
		$sql = "delete from ".$this->MAIN->getDB()->getTabelle("errorlogs");
		$this->MAIN->getDB()->_db_query($sql);
	}
	private function getErrorLogs($data, $request) {
		global $wpdb;
		$sql = "select * from ".$this->MAIN->getDB()->getTabelle("errorlogs");

		// für datatables
		$length = 0; // wieviele pro seite angezeigt werden sollen (limit)
		if (isset($request['length'])) $length = intval($request['length']);
		$draw = 1; // sequenz zähler, also fortlaufend für jede aktion auf der js datentabelle
		if (isset($request['draw'])) $draw = intval($request['draw']);
		$start = 0;
		if (isset($request['start'])) $start = intval($request['start']);
		$order_column = "time";

		if (isset($request['order'])) {
			$order_columns = ['', 'time', 'exception_msg', 'caller_name'];
			$colIdx = intval($request['order'][0]['column']);
			if (isset($order_columns[$colIdx]) && $order_columns[$colIdx] !== '') {
				$order_column = $order_columns[$colIdx];
			}
		}
		$order_dir = "asc";
		if (isset($request['order']) && $request['order'][0]['dir'] == "desc") $order_dir = "desc";
		$search = "";
		if (isset($request['search'])) $search = (string) $request['search']['value'];

		$where = "";
		if ($search != "") {
			// CVE-2026-115870 class fix + repair: the old fragment lacked the
			// WHERE keyword (every error-log search died in a SQL syntax
			// error) and concatenated slashed values into the LIKEs. Now
			// prepare() + esc_like(); clearCode() only normalizes the
			// caller_name lookup.
			$likeCaller = '%' . $wpdb->esc_like($this->MAIN->getCore()->clearCode($search)) . '%';
			$likeMsg    = '%' . $wpdb->esc_like($search) . '%';
			$whereCount = $wpdb->prepare(
				"caller_name like %s or exception_msg like %s ",
				$likeCaller, $likeMsg
			);
			$where = " where " . $whereCount;
			$sql .= $where;
		}

		if ($order_column != "") $sql .= " order by ".$order_column." ".$order_dir;
		if ($length > 0) $sql .= " limit ".$start.", ".$length;

		$daten = $this->MAIN->getDB()->_db_datenholen($sql);
		$recordsTotal = $this->MAIN->getDB()->_db_getRecordCountOfTable('errorlogs');
		$recordsTotalFilter = $recordsTotal;
		if (!empty($where)) {
			$recordsTotalFilter = $this->MAIN->getDB()->_db_getRecordCountOfTable('errorlogs', $whereCount);
		}

		return ["draw"=>$draw,
				"recordsTotal"=>intval($recordsTotal),
				"recordsFiltered"=>intval($recordsTotalFilter),
				"data"=>$daten];
	}

	/**
	 * Expose internal DB table info for support diagnostics.
	 * Returns structured JSON with table names, row counts, and column definitions.
	 */
	private function expose(string $type, $data): array {
		if ($type === "tables") {
			$tables = [];
			foreach ($this->MAIN->getDB()->getTables() as $table) {
				$fullName = $this->MAIN->getDB()->getTabelle($table);
				$columns = $this->MAIN->getDB()->_db_datenholen("DESCRIBE " . $fullName);
				$countResult = $this->MAIN->getDB()->_db_datenholen("SELECT COUNT(*) as cnt FROM " . $fullName);
				$tables[$table] = [
					'full_name' => $fullName,
					'row_count' => intval($countResult[0]['cnt'] ?? 0),
					'columns' => array_map(function($col) {
						return $col['Field'] . ' (' . $col['Type'] . ')';
					}, $columns),
				];
			}
			return ['tables' => $tables];
		}
		return ['error' => 'unknown type: ' . $type];
	}

	private function getTicketsForTesting() {
		$sql = "select distinct order_id, a.* from ".$this->MAIN->getDB()->getTabelle("codes")." a
				where order_id > 0 and json_extract(meta, '$.wc_ticket._public_ticket_id') != '' and aktiv = 1
				limit 10";
		$d = $this->MAIN->getDB()->_db_datenholen($sql);
		$tickets = [];
		foreach($d as $codeObj) {
			$metaObj = $this->MAIN->getCore()->encodeMetaValuesAndFillObject($codeObj['meta'], $codeObj);
			$codeObj["meta"] = $this->MAIN->getCore()->json_encode_with_error_handling($metaObj);
			$codeObj['_PRODUCT_NAME'] = "";
			if (isset($metaObj['woocommerce']['product_id']) && intval($metaObj['woocommerce']['product_id']) > 0) {
				$product = wc_get_product( intval($metaObj['woocommerce']['product_id']) );
				if ($product != null) {
					$codeObj['_PRODUCT_NAME'] = trim($product->get_name());
				}
			}
			$tickets[] = $codeObj;
		}
		return $tickets;
	}

	private function testing($data) {

		/*
		$order_id = 566;
		$order = wc_get_order( $order_id );
		$items = $order->get_items();
		$wc = $this->MAIN->getWC();
		foreach($items as $item_id => $item) {
			$wc->woocommerce_order_item_meta_start($item_id, $item, $order);
		}
		echo "\n\n<br><br>";
		$wc->woocommerce_email_order_meta($order, false, true, ["id"=>"customer_completed_order"]);
		*/

		//var_dump($this->getTicketsForTesting());
		//var_dump($this->MAIN->getOptions()->isOptionCheckboxActive('wcTicketDisplayOrderTicketsViewLinkOnMail'));
		//var_dump($this->MAIN->getOptions()->getOption('wcTicketDisplayOrderTicketsViewLinkOnMail'));
		//var_dump($this->MAIN->getOptions()->isOptionCheckboxActive('wcTicketDisplayDownloadAllTicketsPDFButtonOnMail'));
		//var_dump($this->MAIN->getOptions()->getOption('wcTicketDisplayDownloadAllTicketsPDFButtonOnMail'));

		//print_r($this->MAIN->getOptions()->loadOptionFromWP("wcTicketDontShowRedeemBtnOnTicket"));

		//if ( get_option('permalink_structure') ) { echo 'permalinks enabled'; }

		//echo $this->MAIN->getTicketDesignerHandler()->getTemplate();

		//print_r($this->MAIN->getNewPDFObject()->getPossibleFontFamiles());

		//$this->MAIN->getOptions()->deleteOption("wcTicketCompatibilityModeURLPath");

		//print_r($this->MAIN->getOptions()->getOptions());
		/*
		$options = $this->MAIN->getOptions()->getOptions();
		$out = fopen('php://output', 'w');
		foreach ($options as $option) {
			if ($option["type"] == "heading") {
				continue;
			}
			$list = [$option["key"], $option["label"], $option["desc"]];
			fputcsv($out, $list);
		}
		*/

		//$ticket_id = "1234";
		//$qrHandler = $this->MAIN->getTicketQRHandler();
		//$qrHandler->renderPDF($ticket_id, "I");

		//print_r($data);

		//$ret = $this->MAIN->getOptions()->isOptionCheckboxActive("wcassignmentReuseNotusedCodes");
		//echo $ret;

		//$ret = $this->MAIN->getOptions()->getOption("wcassignmentReuseNotusedCodes");
		//print_r($ret);

		//$ret = $this->getOptionValue("wcTicketAttachTicketToMailOf");
		//print_r($ret);
		//print_r($this->MAIN->getOptions()->get_wcTicketAttachTicketToMailOf());

		//print_r($this->MAIN->getCore()->retrieveCodeByCode("UJDWTMEGC"));

		//$this->performJobsAfterDBUpgraded("1.1", "1.0");

		// formatter vom product
		//$formatter = get_post_meta( 23, 'saso_eventtickets_list_formatter_values', true );

		// formatter von code list
		//$listObj = $this->getList(['id'=>1]);
		//$metaObj = $this->MAIN->getCore()->encodeMetaValuesAndFillObjectList($listObj['meta']);
		//$formatter = stripslashes($metaObj['formatter']['format']);
		//return $metaObj['webhooks'];
		//return $this->generateCode($formatter);

		/*
		$code = $this->addCodeFromListForOrder(2, 1, 2, 3);

		echo esc_html($code);
		echo "<br>Display Code";
		$sql = "select * from ".$this->MAIN->getDB()->getTabelle("codes")." where
				code = '". $this->MAIN->getDB()->reinigen_in($code) ."'";
		$d = $this->MAIN->getDB()->_db_datenholen($sql);
		print_r($d);
		echo "<br>Reverting order setting";
		$this->MAIN->getDB()->update("codes", ['semaphorecode'=>"", "order_id"=>0], ["code"=>$code]);
		*/
	}

	/**
	 * Check if format warning should be saved based on counter threshold
	 * @param int $list_id Ticket list ID
	 * @param int $counter Number of attempts needed to generate code
	 * @param string $warningType 'format_limit_threshold_warning' for 50%, 'format_end_warning' for 100%
	 * @return void
	 */
	private function checkAndSaveFormatWarning($list_id, $counter, $warningType = 'format_limit_threshold_warning') {
		try {
			$listObj = $this->getList(['id' => $list_id]);
			$metaObj = $this->MAIN->getCore()->encodeMetaValuesAndFillObjectList($listObj['meta']);

			// Check if email already sent today
			$lastEmail = $metaObj['messages'][$warningType]['last_email'] ?? '';
			$shouldSendEmail = empty($lastEmail);

			if (!empty($lastEmail)) {
				$lastEmailTime = strtotime($lastEmail);
				$timeDiff = (time() - $lastEmailTime) / 3600; // hours
				if ($timeDiff >= 24) {
					$shouldSendEmail = true;
				}
			}

			// Update warning data
			$metaObj['messages'][$warningType]['attempts'] = max($counter, $metaObj['messages'][$warningType]['attempts']);

			if ($shouldSendEmail) {
				$metaObj['messages'][$warningType]['last_email'] = wp_date("Y-m-d H:i:s");
			}

			// Save updated meta directly to DB (not via editList which would clear warnings)
			$newMeta = $this->MAIN->getCore()->json_encode_with_error_handling($metaObj);
			$this->MAIN->getDB()->update('lists', ['meta' => $newMeta], ['id' => intval($list_id)]);

			if ($shouldSendEmail) {
				$severity = ($warningType === 'format_end_warning') ? 'critical' : 'warning';
				$this->sendFormatWarningEmail($list_id, $severity, $counter);
			}

		} catch (Exception $e) {
			// Log error but don't throw
			$this->logErrorToDB($e, "", "checkAndSaveFormatWarning for list $list_id");
		}
	}

	/**
	 * Send email to admin about format exhaustion
	 * @param int $list_id Ticket list ID
	 * @param string $severity 'warning' or 'critical'
	 * @param int $counter Number of attempts
	 * @return void
	 */
	private function sendFormatWarningEmail($list_id, $severity, $counter) {
		try {
			$listObj = $this->getList(['id' => $list_id]);
			$admin_email = get_option('admin_email');
			$blog_name = get_bloginfo('name');
			$site_url = site_url();

			$subject = '';
			$message = '';

			if ($severity === 'critical') {
				$subject = sprintf(/* translators: 1: blog name 2: ticket list name */__('[%1$s] CRITICAL: Ticket format exhausted for "%2$s"', 'event-tickets-with-ticket-scanner'), $blog_name, $listObj['name']);
				$message = sprintf(
					/* translators: 1: ticket list name 2: generation attempts 3: admin URL */__("WARNING: The ticket number format for list \"%1\$s\" is exhausted!\n\nIt took %2\$d attempts to generate a ticket code.\n\nActions:\n1. Go to: %3\$s\n2. Edit the ticket list\n3. Increase code length or change character set\n\nWithout action, future ticket sales may fail!", 'event-tickets-with-ticket-scanner'),
					$listObj['name'],
					$counter,
					admin_url('admin.php?page=event-tickets-with-ticket-scanner')
				);
			} else {
				$subject = sprintf(/* translators: 1: blog name 2: ticket list name */__('[%1$s] WARNING: Ticket format running out for "%2$s"', 'event-tickets-with-ticket-scanner'), $blog_name, $listObj['name']);
				$message = sprintf(
					/* translators: 1: ticket list name 2: generation attempts 3: admin URL */__("WARNING: The ticket number format for list \"%1\$s\" is running out of combinations!\n\nIt took %2\$d attempts to generate a ticket code.\n\nRecommended action:\n1. Go to: %3\$s\n2. Edit the ticket list\n3. Consider increasing code length or character set\n\nThis is a proactive warning to prevent future issues.", 'event-tickets-with-ticket-scanner'),
					$listObj['name'],
					$counter,
					admin_url('admin.php?page=event-tickets-with-ticket-scanner')
				);
			}

			$headers = ['Content-Type: text/plain; charset=UTF-8'];
			wp_mail($admin_email, $subject, $message, $headers);

		} catch (Exception $e) {
			$this->logErrorToDB($e, "", "sendFormatWarningEmail for list $list_id");
		}
	}

	/**
	 * Get format warning from ticket list meta
	 * @param int $list_id Ticket list ID
	 * @return array|null ['type'=>'...', 'attempts'=>...] or null
	 */
	public function getFormatWarning($list_id) {
		try {
			$listObj = $this->getList(['id' => $list_id]);
			$metaObj = $this->MAIN->getCore()->encodeMetaValuesAndFillObjectList($listObj['meta']);

			// Check for critical warning first
			if (!empty($metaObj['messages']['format_end_warning']['last_email'])) {
				return [
					'type' => 'critical',
					'attempts' => $metaObj['messages']['format_end_warning']['attempts'],
					'list_name' => $listObj['name']
				];
			}

			// Check for threshold warning
			if (!empty($metaObj['messages']['format_limit_threshold_warning']['last_email'])) {
				return [
					'type' => 'warning',
					'attempts' => $metaObj['messages']['format_limit_threshold_warning']['attempts'],
					'list_name' => $listObj['name']
				];
			}

			return null;
		} catch (Exception $e) {
			return null;
		}
	}

	/**
	 * Clear format warning from ticket list meta
	 * @param int $list_id Ticket list ID
	 * @return void
	 */
	public function clearFormatWarning($list_id) {
		try {
			$listObj = $this->getList(['id' => $list_id]);
			$metaObj = $this->MAIN->getCore()->encodeMetaValuesAndFillObjectList($listObj['meta']);

			// Reset warning data
			$metaObj['messages']['format_limit_threshold_warning'] = [
				'attempts' => 0,
				'last_email' => ''
			];
			$metaObj['messages']['format_end_warning'] = [
				'attempts' => 0,
				'last_email' => ''
			];

			$metaJson = $this->MAIN->getCore()->json_encode_with_error_handling($metaObj);
			$this->MAIN->getDB()->update('lists', ['meta' => $metaJson], ['id' => intval($list_id)]);
		} catch (Exception $e) {
			$this->logErrorToDB($e, "", "clearFormatWarning for list $list_id");
		}
	}

	// ── Context-Wizards: dismissed suggestions per user (#232) ──

	/**
	 * Get the list of permanently dismissed suggestion IDs for the current user.
	 *
	 * @return string[]
	 */
	public function getDismissedSuggestions(): array {
		$user_id = get_current_user_id();
		if ($user_id === 0) {
			return [];
		}
		$dismissed = get_user_meta($user_id, 'saso_eventtickets_dismissed_suggestions', true);
		return is_array($dismissed) ? $dismissed : [];
	}

	/**
	 * Permanently dismiss a suggestion for the current user.
	 *
	 * @param array $data Must contain 'suggestion_id'
	 * @return array Updated dismissed list
	 */
	public function dismissSuggestion(array $data): array {
		$user_id = get_current_user_id();
		if ($user_id === 0) {
			throw new \Exception('You must be logged in to dismiss suggestions.');
		}
		$suggestion_id = sanitize_text_field($data['suggestion_id'] ?? '');
		if ($suggestion_id === '') {
			throw new \Exception('Missing suggestion_id parameter.');
		}
		$dismissed = $this->getDismissedSuggestions();
		if (!in_array($suggestion_id, $dismissed, true)) {
			$dismissed[] = $suggestion_id;
			update_user_meta($user_id, 'saso_eventtickets_dismissed_suggestions', $dismissed);
		}
		return ['dismissed' => $dismissed];
	}

}
?>