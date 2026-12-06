<?php
if (!defined('ABSPATH')) exit; // direct access protection
include_once(plugin_dir_path(__FILE__)."init_file.php");
class sasoEventtickets_Frontend {
	private $MAIN;

	public function __construct($MAIN) {
		$this->MAIN = $MAIN;
	}

	public function executeJSON($a, $data=[]) {
		try {
			switch (trim($a)) {
				case "checkCode":
					$ret = $this->checkCode($data);
					break;
				case "getOptions":
					$ret = $this->getOptions();
					break;
				case "registerToCode":
					// Security (26.11.2026, Security-Sweep): the feature is opt-in
					// (option allowUserRegisterCode, default OFF). The endpoint was
					// reachable regardless of the option — anyone could claim a
					// ticket code for an arbitrary value on every installation.
					if (!$this->MAIN->getOptions()->isOptionCheckboxActive('allowUserRegisterCode')) {
						throw new Exception(__('#9200 code registration is not enabled', 'event-tickets-with-ticket-scanner'));
					}
					$ret = $this->registerToCode($data);
					break;
				case "rsvpSubmit":
					// RSVP registration (3.5.0): public payment-free
					// submission — validation + R2 completion (real
					// tickets through the internal-order engine, no
					// payment provider, confirmation mail + one-time
					// cancel token)
					$ret = $this->MAIN->getRsvpHandler()->submitRegistration($data);
					break;
				case "rsvpCancel":
					// RSVP cancellation (3.5.0 R2): the one-time token of
					// the confirmation mail — same gated endpoint as the
					// submit (executeFrontend_a checks the nonce before
					// this case runs); reuses the direct-sales storno.
					$ret = $this->MAIN->getRsvpHandler()->cancelRegistration($data);
					break;
				case "premium":
					$ret = $this->executeJSONPremium($data);
					break;
				default:
					/* translators: %s: the name of the requested frontend action. */
					throw new Exception(sprintf(esc_html__('function "%s" not implemented', 'event-tickets-with-ticket-scanner'), esc_html($a)));
			}
		} catch(Exception $e) {
			return wp_send_json_error(['msg'=>$e->getMessage()]);
		}
		return wp_send_json_success($ret);
	}

	/**
	 * Security (26.11.2026, Security-Sweep): cheap per-IP rate limit for the
	 * public (nopriv) frontend actions. Same pattern as the wallet REST API
	 * (includes/wallet/class-wallet-rest.php): a transient counter per IP.
	 * getRealIpAddr() only trusts proxy headers when the shop explicitly
	 * opted in ('trustProxyIpHeaders'), so the limit cannot be spoofed by
	 * default.
	 *
	 * @param string $bucket  Action bucket (e.g. 'check', 'register')
	 * @param int    $limit   Requests allowed per window
	 * @param int    $window  Window in seconds
	 */
	private function enforcePublicRateLimit(string $bucket, int $limit = 60, int $window = 300): void {
		$ip = $this->MAIN->getCore()->getRealIpAddr();
		if ($ip === '') return;
		$key = 'saso_et_fe_rl_' . $bucket . '_' . md5($ip);
		$count = intval(get_transient($key));
		if ($count >= $limit) {
			wp_send_json_error(['code' => 'rate_limited', 'msg' => __('Too many requests. Please try again later.', 'event-tickets-with-ticket-scanner')], 429);
		}
		set_transient($key, $count + 1, $window);
	}

	private function executeJSONPremium($data) {
		if (!$this->MAIN->isPremium() || !method_exists($this->MAIN->getPremiumFunctions(), 'executeFrontendJSON')) {
			throw new Exception("#9001a premium is not active");
		}
		if (!isset($data['d'])) throw new Exception("#9002a premium action is missing");
		return $this->MAIN->getPremiumFunctions()->executeFrontendJSON($data['d'], $data);
	}

	private function checkIfOnlyLoggedInIsAffected($data) {
		if ($this->MAIN->getOptions()->isOptionCheckboxActive('onlyForLoggedInWPuser') && !is_user_logged_in()) {
			$v = trim($this->MAIN->getOptions()->getOptionValue('onlyForLoggedInWPuserMessage'));
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- the message is written by the shop owner (admin-controlled) and delivered as JSON (wp_send_json_error), not into an HTML sink; escaping here would corrupt the merchant's own text
			throw new Exception($v);
		}
		return $data;
	}

	public function isUsed($codeObj) {
		$ret = false;
		$metaObj = $this->MAIN->getCore()->encodeMetaValuesAndFillObject($codeObj['meta'], $codeObj);
		if (!empty($metaObj['used']['reg_request'])) {
			$ret = true;
		}
		$ret = apply_filters( $this->MAIN->_add_filter_prefix.'frontend_isUsed', $ret );
		return $ret;
	}
	public function markAsUsed($codeObj, $force=false) {
		if ($force || $this->MAIN->getOptions()->isOptionCheckboxActive('oneTimeUseOfRegisterCode')) {
			if ($codeObj['aktiv'] == 1) {
				$metaObj = $this->MAIN->getCore()->encodeMetaValuesAndFillObject($codeObj['meta'], $codeObj);
				// check ob nicht schon used
				if (!empty($metaObj['used']['reg_request'])) {
					$codeObj['_valid'] = 5; // used
				} else {
					$confirmedCount = isset($metaObj['confirmedCount']) ? intval($metaObj['confirmedCount']) : 0;
					$confirmedCount++; // da erst am ende der Count erhöht wird, hier schon +1 machen
					if ($force) {
						$optionCount = 1;
					} else {
						// setze als used
						$optionCount = intval($this->MAIN->getOptions()->getOptionValue('oneTimeUseOfRegisterAmount'));
						if ($optionCount < 1) $optionCount = 1;
						// check if code has list
						if ($codeObj['list_id'] > 0) {
							// lade liste , um auf code list ebene einen abweichenden Wert zu prüfen
							$listObj = $this->MAIN->getCore()->getListById($codeObj['list_id']);
							$listObjMeta = [];
							// check if code has in metaObj a value set and if it is > 0
							if (isset($listObj["meta"]) && $listObj["meta"] != "")  {
								$listObjMeta = array_replace_recursive($listObjMeta, json_decode($listObj['meta'], true));
								if (isset($listObjMeta['oneTimeUseOfRegisterAmount'])) {
									$_optionCount = intval($listObjMeta['oneTimeUseOfRegisterAmount']);
									if ($_optionCount > 0) $optionCount = $_optionCount;
								}
							}
						}
					}
					if ($optionCount <= $confirmedCount) {
						$metaObj = $this->addNewUsedEntryToMetaObject($metaObj);
						$codeObj['meta'] = $this->MAIN->getCore()->json_encode_with_error_handling($metaObj);
						$this->MAIN->getDB()->update("codes", ["meta"=>$codeObj['meta']], ['id'=>$codeObj['id']]);
						$this->MAIN->getCore()->triggerWebhooks(6, $codeObj);
					}
				}
			}
		}
		do_action( $this->MAIN->_do_action_prefix.'frontend_markAsUsed', $codeObj );
		return $codeObj;
	}

	private function checkTicket($codeObj) {
		if ($codeObj != null && isset($codeObj['order_id']) && $codeObj['order_id'] > 0) {
			$metaObj = $this->MAIN->getCore()->encodeMetaValuesAndFillObject($codeObj['meta'], $codeObj);
			if (isset($metaObj['woocommerce'])
				&& $metaObj['woocommerce']['order_id'] > 0
				&& isset($metaObj['wc_ticket'])
				&& $metaObj['wc_ticket']['is_ticket'] == 1) {
				if ($metaObj['wc_ticket']['redeemed_date'] != "") {
					$codeObj['_valid'] = 8; // ticket redeemed
				}
			}
		}
		$codeObj = apply_filters( $this->MAIN->_add_filter_prefix.'frontend_checkTicket', $codeObj );
		return $codeObj;
	}

	private function addNewUsedEntryToMetaObject($metaObj) {
		// darf auf used setzen, die letzte IP wird genutzt.
		if (!isset($metaObj['used'])) $metaObj['used'] = [];
		$metaObj['used']['reg_request'] = wp_date("Y-m-d H:i:s");
		$metaObj['used']['reg_request_tz'] = wp_timezone_string();
		$metaObj['used']['reg_ip'] = $this->MAIN->getCore()->getRealIpAddr();
		if ($this->MAIN->getOptions()->isOptionCheckboxActive('oneTimeUseOfRegisterCodeWPuser')) {
			$metaObj['used']['reg_userid'] = get_current_user_id();
		}
		$metaObj = apply_filters( $this->MAIN->_add_filter_prefix.'frontend_addNewUsedEntryToMetaObject', $metaObj );
		return $metaObj;
	}

	private function addJSRedirectToObject($codeObj) {
		$url = $this->MAIN->getTicketHandler()->getUserRedirectURLForCode($codeObj);

		// füge die in das codeobj ein
		if (!empty($url)) {
			$optionBtnLabel = esc_attr($this->MAIN->getOptions()->getOptionValue('userJSRedirectBtnLabel'));
			if(!isset($codeObj['_retObject'])) $codeObj['_retObject'] = [];
			$codeObj['_retObject']['userJSRedirect'] = ['url'=>$url, 'btnlabel'=>$optionBtnLabel];
		}

		return $codeObj;
	}

	private function getJSRedirect($codeObj) {
		if ($this->MAIN->getOptions()->isOptionCheckboxActive('userJSRedirectActiv')) {
			if ($codeObj['_valid'] == 1) {
				$codeObj = $this->addJSRedirectToObject($codeObj);
			} else if ($codeObj['_valid'] == 3) { // is registered already
				if ($this->MAIN->getOptions()->isOptionCheckboxActive('userJSRedirectIfSameUserRegistered')) {					//
					$codeObj = $this->addJSRedirectToObject($codeObj);
				}
			}
		}
		return $codeObj;
	}

	public function countConfirmedStatus($codeObj, $force=false) {
		if (isset($codeObj['aktiv']) && $codeObj['aktiv'] == 1) {
			if ((isset($codeObj['_valid']) && $codeObj['_valid'] == 1) || $force) {
				$metaObj = [];
				if (isset($codeObj["metaObj"])) {
					$metaObj = $codeObj["metaObj"];
				} else {
					$metaObj = $this->MAIN->getCore()->encodeMetaValuesAndFillObject($codeObj['meta'], $codeObj);
				}
				$confirmedCount = isset($metaObj['confirmedCount']) ? intval($metaObj['confirmedCount']) : 0;
				if ($confirmedCount == 0) {
					$metaObj['validation']['first_success'] = wp_date("Y-m-d H:i:s");
					$metaObj['validation']['first_success_tz'] = wp_timezone_string();
					$metaObj['validation']['first_ip'] = $this->MAIN->getCore()->getRealIpAddr();
				}
				$metaObj['validation']['last_success'] = wp_date("Y-m-d H:i:s");
				$metaObj['validation']['last_success_tz'] = wp_timezone_string();

				$metaObj['confirmedCount'] = $confirmedCount + 1;
				$codeObj['meta'] = $this->MAIN->getCore()->json_encode_with_error_handling($metaObj);
				$this->MAIN->getDB()->update("codes", ["meta"=>$codeObj['meta']], ['id'=>$codeObj['id']]);
				if (isset($codeObj["metaObj"])) {
					$codeObj["metaObj"] = $metaObj;
				}
			}
		}
		do_action( $this->MAIN->_do_action_prefix.'frontend_countConfirmedStatus', $codeObj, $force );
		return $codeObj;
	}

	private function setStatusMessages($codeObj) {
		if(!isset($codeObj['_retObject'])) $codeObj['_retObject'] = [];
		// Success states: 1=valid, 3=registered, 4=expired(info), 5=used
		$successStates = [1, 3, 4, 5];
		$isSuccess = in_array($codeObj['_valid'], $successStates);

		$codeObj['_retObject']['message'] = [
			'ok' => $isSuccess,
			'text' => $this->MAIN->getOptions()->getOptionValue('textValidationMessage' . $codeObj['_valid'])
		];
		if (isset($codeObj['_retObject']['message']['text']) && !empty($codeObj['_retObject']['message']['text'])) {
			$codeObj['_retObject']['message']['text'] = $this->MAIN->getCore()->replaceURLParameters($codeObj['_retObject']['message']['text'], $codeObj);
		}
		$codeObj = apply_filters( $this->MAIN->_add_filter_prefix.'frontend_setStatusMessages', $codeObj );
		return $codeObj;
	}

	private function displayMessageValue($codeObj) {
		if ($this->MAIN->getOptions()->isOptionCheckboxActive('displayUserRegistrationOfCode')) {
			if ($codeObj['_valid'] == 3) {
				$metaObj = $this->MAIN->getCore()->encodeMetaValuesAndFillObject($codeObj['meta'], $codeObj);
				if (isset($metaObj['user']) && isset($metaObj['user']['value'])) {
					if(!isset($codeObj['_retObject'])) $codeObj['_retObject'] = [];
					$text = "";
					if (isset($codeObj['_retObject']['message']) && !empty($codeObj['_retObject']['message']['text'])) $text = $codeObj['_retObject']['message']['text']."<br>";
					$preText = $this->MAIN->getOptions()->getOptionValue('displayUserRegistrationPreText');
					$afterText = $this->MAIN->getOptions()->getOptionValue('displayUserRegistrationAfterText');
					if (!empty($preText)) $text .= $preText."<br>";
					$text .= htmlentities($metaObj['user']['value']);
					if (!empty($afterText)) $text .= "<br>".$afterText;
					$codeObj['_retObject']['message'] = ['ok'=>true, 'text'=>$text];
				}
			}
		}

		if ($codeObj['_valid'] == 1) {
			$metaObj = $this->MAIN->getCore()->encodeMetaValuesAndFillObject($codeObj['meta'], $codeObj);

			$date_format = $this->MAIN->getOptions()->getOptionDateFormat();

			if ($codeObj['list_id'] != 0) {
				if ($this->MAIN->getOptions()->isOptionCheckboxActive('displayCodeListDescriptionIfValid')) {
					// hole code list
					$listObj = $this->MAIN->getCore()->getListById($codeObj['list_id']);
					$metaObj = $this->MAIN->getCore()->encodeMetaValuesAndFillObjectList($listObj['meta']);
					// setze message
					if (isset($metaObj['desc']) && !empty($metaObj['desc'])) {
						if(!isset($codeObj['_retObject'])) $codeObj['_retObject'] = [];
						$text = "";
						if (isset($codeObj['_retObject']['message']) && !empty($codeObj['_retObject']['message']['text'])) $text = $codeObj['_retObject']['message']['text']."<br>";
						// The list description is operator-authored rich text. PHP
						// only sanitizes the DATA (wp_kses_post strips disallowed
						// tags); the frontend renders it as HTML (validator.js
						// displayCheckResult). Rows saved before the wp_unslash
						// fix carry literal backslashes — repair them so operators
						// do not have to re-save every list.
						$text .= wp_kses_post(wp_unslash($metaObj['desc']));
						$codeObj['_retObject']['message'] = ['ok'=>true, 'text'=>$text, 'color'=>'', 'weight'=>'normal']; // normale schriftfarbe
					}
				}
			}

			if ($this->MAIN->getOptions()->isOptionCheckboxActive('displayCodeInfoFirstCheck')) {
				$label = $this->MAIN->getOptions()->getOptionValue('displayCodeInfoFirstCheckLabel');
				if (!empty($label) && strpos($label, '{VALIDATION-FIRST_SUCCESS}') === false ) {
					$label .= " {VALIDATION-FIRST_SUCCESS}";
				}
				// Use date_i18n with gmt=true - first_success is stored in local time, gmt=true prevents timezone conversion but still translates month/day names
			$label = str_replace('{VALIDATION-FIRST_SUCCESS}', date_i18n($date_format, strtotime($metaObj['validation']['first_success']), true), $label);
				$label = str_replace('{VALIDATION-FIRST_SUCCESS_TZ}', $metaObj['validation']['first_success_tz'], $label);
				$codeObj['_retObject']['message']['text'] .= "<br>".$label;
			}

			if ($this->MAIN->getOptions()->isOptionCheckboxActive('displayCodeInfoLastCheck')) {
				$label = $this->MAIN->getOptions()->getOptionValue('displayCodeInfoLastCheckLabel');
				if (!empty($label) && strpos($label, '{VALIDATION-LAST_SUCCESS}') === false ) {
					$label .= " {VALIDATION-LAST_SUCCESS}";
				}
				// Use date_i18n with gmt=true - last_success is stored in local time, gmt=true prevents timezone conversion but still translates month/day names
			$label = str_replace('{VALIDATION-LAST_SUCCESS}', date_i18n($date_format, strtotime($metaObj['validation']['last_success']), true), $label);
				$label = str_replace('{VALIDATION-LAST_SUCCESS_TZ}', $metaObj['validation']['last_success_tz'], $label);
				$codeObj['_retObject']['message']['text'] .= "<br>".$label;
			}

			if ($this->MAIN->getOptions()->isOptionCheckboxActive('displayCodeInfoConfirmedCount')) {
				$label = $this->MAIN->getOptions()->getOptionValue('displayCodeInfoConfirmedCountLabel');
				if (!empty($label) && strpos($label, '{CONFIRMEDCOUNT}') === false ) {
					$label .= " {CONFIRMEDCOUNT}";
				}
				$label = str_replace('{CONFIRMEDCOUNT}', intval($metaObj['confirmedCount']), $label);
				$codeObj['_retObject']['message']['text'] .= "<br>".$label;
			}
		}

		if ($codeObj['_valid'] == 7) {
			$codeObj['_retObject']['message'] = ['ok'=>false, 'text'=>$this->MAIN->getOptions()->getOptionValue('textValidationMessage7')];
		}

		if (isset($codeObj['_retObject']['message']['text']) && !empty($codeObj['_retObject']['message']['text'])) {
			$codeObj['_retObject']['message']['text'] = $this->MAIN->getCore()->replaceURLParameters($codeObj['_retObject']['message']['text'], $codeObj);
		}
		$codeObj = apply_filters( $this->MAIN->_add_filter_prefix.'frontend_displayMessageValue', $codeObj );
		return $codeObj;
	}

	public function checkCode($data) {
		// Security (26.11.2026, Security-Sweep): checkCode is a public endpoint
		// (nopriv) that answers "is this ticket code valid / registered / expired".
		// Unthrottled, that is a brute-force oracle for customer-chosen codes
		// (many are short, e.g. "MUSTERMANN") — and combined with the
		// registerToCode path it is a ticket-takeover chain.
		$this->enforcePublicRateLimit('check', 60, 5 * MINUTE_IN_SECONDS);
		if (!isset($data['code']) || trim($data['code']) == "") throw new Exception("#1001 code parameter is missing");

		$data = apply_filters($this->MAIN->_add_filter_prefix.'beforeCheckCodePre', $data);
		if ($this->MAIN->isPremium() && method_exists($this->MAIN->getPremiumFunctions(), 'beforeCheckCodePre')) {
			 $data = $this->MAIN->getPremiumFunctions()->beforeCheckCodePre($data);
		}

		$data = $this->checkIfOnlyLoggedInIsAffected($data);

		if ($this->MAIN->isPremium() && method_exists($this->MAIN->getPremiumFunctions(), 'beforeCheckCode')) {
			$data = $this->MAIN->getPremiumFunctions()->beforeCheckCode($data);
		}
		$data = apply_filters($this->MAIN->_add_filter_prefix.'beforeCheckCode', $data);

		$valid = 1;
		$codeObj = [];
		try {
			$codeObj = $this->MAIN->getCore()->retrieveCodeByCode($data['code'], false);
			$codeObj['_data_code'] = urlencode(trim($data['code']));
			if ($codeObj['aktiv'] != 1) $valid = 2;
			if ($codeObj['aktiv'] == 2) $valid = 7; // stolen

			if ($valid == 1 && $codeObj['cvv'] != "") {
				$valid = 6; // ask for CVV
				if (isset($data['cvv']) && $data['cvv'] != "") {
					if (strtoupper($data['cvv']) == strtoupper($codeObj['cvv'])) {
						$valid = 1;
					}
				}
			}

			if ($valid == 1) {
				if($this->MAIN->getCore()->checkCodeExpired($codeObj)) {
					$valid = 4;
				} else if($this->MAIN->getCore()->isCodeIsRegistered($codeObj)) {
					$valid = 3;
				}
			}
		} catch (Exception $e) {
			$valid = 0; // not found
		}
		$codeObj['_valid'] = $valid;
		$codeObj['_data_code'] = urlencode(trim($data['code']));

		$codeObj = $this->setStatusMessages($codeObj); // muss später nochmal ausgeführt werden, falls sich das valid nochmal ändert

		if ($this->MAIN->isPremium() && method_exists($this->MAIN->getPremiumFunctions(), 'afterCheckCodePre')) {
			$codeObj = $this->MAIN->getPremiumFunctions()->afterCheckCodePre($codeObj);
		}
		$codeObj = apply_filters($this->MAIN->_add_filter_prefix.'afterCheckCodePre', $codeObj);

		if (count($codeObj) > 1 && isset($codeObj['id']) && !empty($codeObj['id'])) {
			if ($codeObj['_valid'] != 6) { // cvv check request
				// codeObj is found
				$codeObj = $this->markAsUsed($codeObj);
				$codeObj = $this->checkTicket($codeObj);
				$codeObj = $this->getJSRedirect($codeObj);
				$codeObj = $this->countConfirmedStatus($codeObj);
				$codeObj = $this->setStatusMessages($codeObj); // nochmal, falls sich das valid nochmal geändert hat
				$codeObj = $this->displayMessageValue($codeObj);
			}
		}

		$this->MAIN->getCore()->triggerWebhooks($codeObj['_valid'], $codeObj);

		if ($this->MAIN->isPremium() && method_exists($this->MAIN->getPremiumFunctions(), 'afterCheckCode')) {
			$codeObj = $this->MAIN->getPremiumFunctions()->afterCheckCode($codeObj);
		}
		$codeObj = apply_filters($this->MAIN->_add_filter_prefix.'afterCheckCode', $codeObj);

		$ret = ['valid'=>$codeObj['_valid']];
		if (isset($codeObj['_retObject'])) $ret['retObject'] = $codeObj['_retObject'];
		return $ret;
	}

	public function getOptions() {
		return $this->MAIN->getOptions()->getOptionsOnlyPublic();
	}

	private function registerToCode($data) {
		// Security (26.11.2026, Security-Sweep): registration writes to the code
		// (claims the ticket) — tighter budget than the read-only check.
		$this->enforcePublicRateLimit('register', 20, 5 * MINUTE_IN_SECONDS);
		// Security (26.11.2026, Security-Sweep): the operator option
		// "onlyForLoggedInWPuser" is meant to restrict the ticket code to
		// logged-in users — but the gate was only applied to checkCode, not to
		// registerToCode. An anonymous visitor could therefore claim a code
		// that the operator wanted to restrict to registered customers.
		$data = $this->checkIfOnlyLoggedInIsAffected($data);
		if(!isset($data['code'])) throw new Exception("#9201 code parameter missing");
		if(!isset($data['value'])) throw new Exception("#9202 value parameter missing");
		// Security (26.11.2026, Security-Sweep): the frontend sends code and CVV in
		// ONE field ("CODE:CVV"). It is split here, so the lookup gets the code
		// only (clearCode() strips the colon) and the CVV can be verified.
		$codeInput = trim((string)$data['code']);
		$cvvGiven = '';
		if (strpos($codeInput, ':') !== false) {
			$parts = explode(':', $codeInput, 2);
			$codeInput = trim($parts[0]);
			$cvvGiven = trim($parts[1]);
		}
		if (isset($data['cvv']) && trim((string)$data['cvv']) !== '') {
			$cvvGiven = trim((string)$data['cvv']);
		}
		$data['code'] = $codeInput;
		$codeObj = $this->MAIN->getCore()->retrieveCodeByCode($codeInput);
		if ($codeObj['aktiv'] != 1) throw new Exception("#9205 ticket number not correct");
		if ($this->MAIN->getCore()->checkCodeExpired($codeObj)) throw new Exception("#9206 ticket expired");
		if ($this->MAIN->getCore()->isCodeIsRegistered($codeObj)) throw new Exception("#9207 ticket already taken - cannot register user to this ticket");
		// Security (26.11.2026, Security-Sweep): a code that carries a CVV must
		// prove knowledge of it. checkCode already asks for the CVV — the
		// registration path skipped it, so the CVV was no protection at all
		// against claiming someone else's ticket.
		if (!empty($codeObj['cvv'])) {
			if ($cvvGiven === '' || strtoupper($cvvGiven) != strtoupper($codeObj['cvv'])) {
				throw new Exception("#9208 cvv required for this ticket");
			}
		}
		// speicher registrierung
		$metaObj = $this->MAIN->getCore()->encodeMetaValuesAndFillObject($codeObj['meta'], $codeObj);
		$metaObj['user']['value'] = htmlentities($data['value']);
		$metaObj['user']['reg_ip'] = $this->MAIN->getCore()->getRealIpAddr();
		$metaObj['user']['reg_approved'] = 1; // auto approval
		$metaObj['user']['reg_request'] = wp_date("Y-m-d H:i:s");
		$metaObj['user']['reg_request_tz'] = wp_timezone_string();
		$metaObj['user']['reg_userid'] = 0;
		if ($this->MAIN->getOptions()->isOptionCheckboxActive('allowUserRegisterCodeWPuserid')) {
			$metaObj['user']['reg_userid'] = get_current_user_id();
		}
		$codeObj['meta'] = $this->MAIN->getCore()->json_encode_with_error_handling($metaObj);
		$this->MAIN->getDB()->update("codes", ["meta"=>$codeObj['meta'], "user_id"=>$metaObj['user']['reg_userid']], ['id'=>$codeObj['id']]);
		// send webhook if activated
		$this->MAIN->getCore()->triggerWebhooks(7, $codeObj);
		do_action( $this->MAIN->_do_action_prefix.'frontend_registerToCode', $data, $codeObj );
		// Security (26.11.2026, Security-Sweep): the method returned the whole
		// $metaObj, which the JSON response hands to the (unauthenticated)
		// caller. It contains wc_ticket.idcode and order_id — together with the
		// code that is public on the printed ticket, that is enough to build
		// the ticket URL {idcode}-{order}-{code} and open someone else's
		// ticket. The frontend (validator.js) ignores the response payload and
		// only shows a confirmation, so the data is not needed here.
		return ["status" => "ok"];
	}
}
?>