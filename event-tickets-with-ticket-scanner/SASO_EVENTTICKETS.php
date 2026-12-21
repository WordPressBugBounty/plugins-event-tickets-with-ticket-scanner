<?php
include_once(plugin_dir_path(__FILE__)."init_file.php");
if (!class_exists('SASO_EVENTTICKETS', false)) {
    class SASO_EVENTTICKETS {
		static $DB;
		static $REQUEST_DATA;
		/**
		 * @param $plugin_dir_path plugin_dir_path(__FILE__)
		 */
		public static function getDB($plugin_dir_path, $className, $MAIN) {
			if (self::$DB == null) {
				if (!class_exists($className)) {
					include_once $plugin_dir_path."db.php";
				}
				self::$DB = new $className($MAIN);
				self::$DB->installiereTabellen(); // schützt sich selbst mit eigener option-var
			}
			return self::$DB;
		}
		public static function getMediaData($mediaid) {
			$mediaid = intval($mediaid);
			$filelocation = wp_get_original_image_path($mediaid, true);
			$meta = wp_get_attachment_metadata( $mediaid );
			$url = wp_get_attachment_url($mediaid);
			$titel = get_the_title($mediaid);
			$suffix = strtolower(substr(strrchr($url, '.'),1));
			if ($suffix == "pdf") {
				$filelocation = get_attached_file($mediaid);
			}
			// check file location
			$for_pdf = $filelocation;
			if (empty($for_pdf) || !file_exists($for_pdf)) {
				$for_pdf = $url;
			}
			return ['title'=>$titel,'location'=>$filelocation,'meta'=>$meta,'url'=>$url, "suffix"=>$suffix, "for_pdf"=>$for_pdf];
		}
		public static function getRESTPrefixURL() {
			return basename(dirname(__FILE__));
		}
		/**
		 * Sanitize guest-supplied per-ticket name/value as plain text.
		 *
		 * The per-ticket fields are typed by the buyer and posted by the
		 * browser, so they are untrusted: they end up in the ticket meta and are
		 * rendered inside a {% autoescape false %} block on the public ticket
		 * page. Every write path runs the value through this helper first.
		 *
		 * @param mixed $value Raw request value (string or list of strings)
		 * @return mixed Plain-text value, same shape as the input
		 */
		public static function sanitizePerTicketValues($value) {
			if (is_array($value)) {
				$clean = [];
				foreach ($value as $k => $v) {
					$clean[$k] = self::sanitizePerTicketValues($v);
				}
				return $clean;
			}
			// wp_unslash first: WordPress slashes the request data and
			// sanitize_text_field() does not remove those slashes.
			return sanitize_text_field(wp_unslash((string) $value));
		}

		// use SASO_EVENTTICKETS::getRequestPara(
		public static function getRequestPara($name, $def=null) {
			$request = self::getRequest();
			return isset($request[$name]) ? $request[$name] : $def;
		}
		public static function getRequest() {
			if (self::$REQUEST_DATA == null) {
				$ret = null;
				switch ($_SERVER['REQUEST_METHOD'] ?? 'GET') {
					case 'POST':
						$ret = $_POST;
						if (empty($ret)) {
							$ret = $_GET;
						} else {
							$ret = array_merge($ret, $_GET);
						}
						break;
					case 'GET':
						$ret = $_GET;
						break;
					case 'PUT':
						$putdata = file_get_contents("php://input");
						parse_str($putdata, $ret);
						break;
				}
				self::$REQUEST_DATA = $ret;
			}
			return self::$REQUEST_DATA;
		}
		// use SASO_EVENTTICKETS::issetRPara(
		public static function issetRPara($name) {
			$method = $_SERVER['REQUEST_METHOD'] ?? '';
			if ($method === 'POST') {
				if (isset($_POST[$name])) return true;
				if (isset($_GET[$name])) return true;
				return false;
			}
			if ($method === 'GET') {
				if (isset($_GET[$name])) return true;
				return false;
			}
			return false;
		}
		public static function PasswortGenerieren($anzahl=8) {
			$werte = array_merge(array(2,3,4,5,6,7,8,9), array("a","b","c","d","e","f","g","h","j","k","m","n","p","q","r","s","t","w","x","y","z"));
			$pw = "";
			for ($a=0;$a<$anzahl;$a++):
				shuffle($werte);
				// wp_rand: these passwords protect ticket PDFs — rand() is predictable.
				$zufallszahl = wp_rand(0, count($werte)-1);
				$buchstabe = $werte[$zufallszahl];
				if ($a == 0 && $buchstabe == ".")
					$buchstabe = "a"; // weil man den Punkt am Anfang nicht sieht
				$pw .= $buchstabe;
			endfor;
			return $pw;
		}
		/**
		 * Neutralise formula cells before they go into a CSV export (CWE-1236).
		 *
		 * A guest can put a value like "=HYPERLINK(...)" into a ticket name.
		 * When the shop owner opens the export in Excel or LibreOffice, the
		 * formula is executed. A leading apostrophe turns the cell into text.
		 * Plain numbers (including negative ones) stay numbers.
		 *
		 * @param array $row Row values
		 * @return array Row values with formula cells neutralised
		 */
		public static function _basics_csvSicherZellen($row) {
			if (!is_array($row)) {
				return $row;
			}
			foreach ($row as $k => $v) {
				if (!is_string($v)) {
					continue;
				}
				$trimmed = ltrim($v, " \t\r\n");
				if ($trimmed === "") {
					continue;
				}
				if (substr($trimmed, 0, 1) === "-" && is_numeric($trimmed)) {
					continue; // negative numbers stay numbers
				}
				if (in_array(substr($trimmed, 0, 1), ['=', '+', '-', '@'], true)) {
					$row[$k] = "'" . $v;
				}
			}
			return $row;
		}

		public static function _basics_sendeDateiCSVvonDBdaten($daten, $filename, $delimiter=";") {
			header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
			header('Content-Description: File Transfer');
			header('Content-type: text/csv');
			header('Content-Disposition: attachment; filename="'.$filename.'"');
			header('Expires: 0');
			header('Pragma: public');

			ob_end_clean();
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- php://output is a write stream to the client, WP_Filesystem has no CSV writer
			$out = fopen('php://output', 'w');

			if (count($daten) > 0) {
				fputcsv($out, array_keys($daten[0]), $delimiter);
				foreach($daten as $value) {
					fputcsv($out, self::_basics_csvSicherZellen(array_values($value)), $delimiter);
				}
			} else {
				fputcsv($out, array("no data"), $delimiter);
			}
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- closing the php://output client stream
			fclose($out);
		}
		public static function sendeDaten($daten, $name, $type)
		{
			header('Content-type: '.$type);
			header('Content-Disposition: inline; filename="'.$name.'"');
			header('Expires: 0');
			header('Pragma: public');
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSV file download, not HTML output
			echo $daten;
		}
		public static function sendeDatei($datei, $bandbreitekontrolle=1, $bandbreite=256, $contenttype=false, $range_start=0, $range_stop=0) {
			if (!file_exists($datei)) {
				return false;
			}

			header("Accept-Ranges: bytes");

			if (is_array($contenttype)) {
				if (isset($contenttype['Content-Type'])) {
					header ("Content-Type: ".$contenttype['Content-Type']);
				}
			} else if ($contenttype) {
				$vdatei = $datei;
				switch(substr($vdatei,0,1)){
					case "/":
					case "\\":
						break;
					default:
						switch(substr($vdatei,0,2)){
							case "./":
							case ".\\":
								$vdatei = substr($vdatei,1);
						}
						$vdatei = dirslash(dirname(__FILE__)).$vdatei;
				}

				if (function_exists("finfo_open")){
					$finfo = finfo_open(FILEINFO_MIME_TYPE);
					$mime = finfo_file($finfo, $vdatei);
				} else {
				   $mime = "application/octet-stream";
				}
				header ("Content-Type: ".$mime);
			}

			// range_start und range_stop legen die virtuelle dateigrösse fest
			$von = 0;
			  $size = filesize($datei);
			  if ($range_start > 0)
				   $size -= $range_start;
			  if ($range_stop > $size)
				  $range_stop = 0;
			  if ($range_stop > 0)
				   $size = $range_stop-$range_start + 1;

			//check if http_range is sent by browser (or download manager)
			if(isset($_SERVER['HTTP_RANGE'])) {
				list($a, $range)=explode("=",$_SERVER['HTTP_RANGE']);
				//if yes, download missing part
				list($von,$bis)=explode("-",$range);
				$bis = intval($bis);
				$von = intval($von);
				if ($bis == 0 || $bis < $von || $bis > $size)
					$bis = $size - 1; // bis zum ende
				$range_stop = $bis;
				$new_length = $bis - $von + 1;
				header("HTTP/1.1 206 Partial Content");
				header("Content-Length: $new_length");
				header("Content-Range: bytes ".$von."-".$bis."/".$size);
			} else {
				 $size2=$size;
				 $range_stop = $size - 1;
				 //header("Content-Range: bytes 0-".$size2."/".$size);
				 header("Content-Length: ".$size2);
			}
			header("Content-Transfer-Encoding: binary");
			//open the file
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- HTTP range streaming with fseek/bandwidth control; WP_Filesystem cannot stream partial content
			$fp=fopen($datei,"rb");
			if (!$fp)
				return false;

			if ($range_start > 0)
				$von += $range_start;

			fseek($fp,$von);

			//start buffered download
			$a=0;
			$buffersize = 4096;
			$bandbreite = intval($bandbreite);
			if ($bandbreite < 1)
				$bandbreite = 128; // 32*4*1024 = 128kb
			$wartezeit = $bandbreite * 1000 / $buffersize;

			$gesendetbytes = 0;
			while(!feof($fp)) {
				if (connection_aborted()) {
					// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- closing the range-download stream
					fclose($fp);
					return false;
				}
				//reset time limit for big files
				@set_time_limit(0);
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread, WordPress.Security.EscapeOutput.OutputNotEscaped -- buffered range streaming of a binary file, not HTML output
				echo (fread($fp, $buffersize));
				$gesendetbytes += $buffersize;
				if ($range_stop > 0 && $gesendetbytes >= $size)
				  break; // vorzeitig fertig;
				if ($bandbreitekontrolle == 1):
					if ($a<1):
						sleep(1);
						$a=$wartezeit; // wartezeit bevor ich wieder ne sekunde warte
					endif;
					$a--;
				endif;
			}
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- closing the range-download stream
			fclose($fp);
			return true;
		}

		public static function setRestRoutesTicket() {
			$prefix = SASO_EVENTTICKETS::getRESTPrefixURL();
			register_rest_route($prefix.'/ticket/scanner', '/pwa-manifest', [
				['methods'=>WP_REST_SERVER::READABLE, 'callback'=>'SASO_EVENTTICKETS::rest_pwa_manifest', 'permission_callback'=>function(){return true;}]
			]);
			register_rest_route($prefix.'/ticket/scanner', '/pwa-sw', [
				['methods'=>WP_REST_SERVER::READABLE, 'callback'=>'SASO_EVENTTICKETS::rest_pwa_sw', 'permission_callback'=>function(){return true;}]
			]);
			register_rest_route($prefix.'/ticket/scanner', '/ping', [
				['methods'=>WP_REST_SERVER::READABLE, 'callback'=>'SASO_EVENTTICKETS::rest_ping', 'permission_callback'=>function(){return true;}]
			]);
			register_rest_route($prefix.'/ticket/scanner', '/retrieve_ticket', [
				['methods'=>WP_REST_SERVER::READABLE, 'callback'=>'SASO_EVENTTICKETS::rest_retrieve_ticket', 'args'=>['code'=>['required'=>true]], 'permission_callback'=>'SASO_EVENTTICKETS::rest_permission_callback']
			]);
			register_rest_route($prefix.'/ticket/scanner', '/redeem_ticket', [
				['methods'=>WP_REST_SERVER::READABLE, 'callback'=>'SASO_EVENTTICKETS::rest_redeem_ticket', 'args'=>['code'=>['required'=>true]], 'permission_callback'=>'SASO_EVENTTICKETS::rest_permission_callback']
			]);
			register_rest_route($prefix.'/ticket/scanner', '/downloadPDFTicketBadge', [
				['methods'=>WP_REST_SERVER::READABLE, 'callback'=>'SASO_EVENTTICKETS::rest_downloadPDFTicketBadge', 'args'=>['code'=>['required'=>true]], 'permission_callback'=>'SASO_EVENTTICKETS::rest_permission_callback']
			]);
			register_rest_route($prefix.'/ticket/scanner', '/seating_plan', [
				['methods'=>WP_REST_Server::READABLE, 'callback'=>'SASO_EVENTTICKETS::rest_seating_plan', 'args'=>['plan_id'=>['required'=>true], 'seat_id'=>['required'=>false]], 'permission_callback'=>'SASO_EVENTTICKETS::rest_permission_callback']
			]);
			// offline scanning (token-controlled): config echo, ticket pack,
			register_rest_route($prefix.'/ticket/scanner', '/offline_config', [
				['methods'=>WP_REST_Server::READABLE, 'callback'=>'SASO_EVENTTICKETS::rest_offline_config', 'permission_callback'=>'SASO_EVENTTICKETS::rest_permission_callback_offline_config']
			]);
			register_rest_route($prefix.'/ticket/scanner', '/offline_pack', [
				['methods'=>WP_REST_Server::READABLE, 'callback'=>'SASO_EVENTTICKETS::rest_offline_pack', 'permission_callback'=>'SASO_EVENTTICKETS::rest_permission_callback']
			]);
			register_rest_route($prefix.'/ticket/scanner', '/offline_sync', [
				['methods'=>WP_REST_Server::CREATABLE, 'callback'=>'SASO_EVENTTICKETS::rest_offline_sync', 'permission_callback'=>'SASO_EVENTTICKETS::rest_permission_callback']
			]);
			}
			public static function rest_permission_callback_offline_config($web_request) {
				try {
					include_once plugin_dir_path(__FILE__)."sasoEventtickets_Ticket.php";
					$ticket = sasoEventtickets_Ticket::Instance($_SERVER["REQUEST_URI"]);
					return $ticket->rest_permission_callback_offline_config($web_request);
				} catch (Exception $e) {
					wp_send_json_error($e->getMessage());
				}
				return false;
			}
			public static function rest_offline_config($web_request) {
			try {
				include_once plugin_dir_path(__FILE__)."sasoEventtickets_Ticket.php";
				$ticket = sasoEventtickets_Ticket::Instance($_SERVER["REQUEST_URI"]);
				wp_send_json_success($ticket->rest_offline_config($web_request));
			} catch (Exception $e) {
				wp_send_json_error($e->getMessage());
			}
			}
			public static function rest_offline_pack($web_request) {
			try {
				include_once plugin_dir_path(__FILE__)."sasoEventtickets_Ticket.php";
				$ticket = sasoEventtickets_Ticket::Instance($_SERVER["REQUEST_URI"]);
				wp_send_json_success($ticket->rest_offline_pack($web_request));
			} catch (Exception $e) {
				wp_send_json_error($e->getMessage());
			}
			}
			public static function rest_offline_sync($web_request) {
			try {
				include_once plugin_dir_path(__FILE__)."sasoEventtickets_Ticket.php";
				$ticket = sasoEventtickets_Ticket::Instance($_SERVER["REQUEST_URI"]);
				wp_send_json_success($ticket->rest_offline_sync($web_request));
			} catch (Exception $e) {
				wp_send_json_error($e->getMessage());
			}
			}
		public static function rest_permission_callback($web_request) {
			try {
				include_once plugin_dir_path(__FILE__)."sasoEventtickets_Ticket.php";
				$ticket = sasoEventtickets_Ticket::Instance($_SERVER["REQUEST_URI"]);
				wp_create_nonce( 'wp_rest' );
				return $ticket->rest_permission_callback($web_request);
			} catch (Exception $e) {
				wp_send_json_error($e->getMessage());
			}
			return false;
		}
		public static function rest_ping($web_request) {
			try {
				include_once plugin_dir_path(__FILE__)."sasoEventtickets_Ticket.php";
				$ticket = sasoEventtickets_Ticket::Instance($_SERVER["REQUEST_URI"]);
				$ret = $ticket->rest_ping($web_request);
				$ret['nonce'] = wp_create_nonce( 'wp_rest' );
				wp_send_json_success($ret);
			} catch (Exception $e) {
				wp_send_json_error($e->getMessage());
			}
		}
		public static function rest_retrieve_ticket($web_request) {
			try {
				include_once plugin_dir_path(__FILE__)."sasoEventtickets_Ticket.php";
				$ticket = sasoEventtickets_Ticket::Instance($_SERVER["REQUEST_URI"]);
				$ret = $ticket->rest_retrieve_ticket($web_request);
				$ret['nonce'] = wp_create_nonce( 'wp_rest' );
				wp_send_json_success($ret);
			} catch (Exception $e) {
				wp_send_json_error($e->getMessage());
			}
		}
		public static function rest_redeem_ticket($web_request) {
			try {
				include_once plugin_dir_path(__FILE__)."sasoEventtickets_Ticket.php";
				$ticket = sasoEventtickets_Ticket::Instance($_SERVER["REQUEST_URI"]);
				$ret = $ticket->rest_redeem_ticket($web_request);
				$ret['nonce'] = wp_create_nonce( 'wp_rest' );
				wp_send_json_success($ret);
			} catch (Exception $e) {
				wp_send_json_error($e->getMessage());
			}
		}
		public static function rest_downloadPDFTicketBadge($web_request) {
			try {
				global $sasoEventtickets;
				$code = $web_request->get_param('code');
				if (empty($code)) {
					throw new Exception("#6100 ticket code parameter is missing");
				}
				$codeObj = $sasoEventtickets->getCore()->retrieveCodeByCode($code);
				if (empty($codeObj)) {
					throw new Exception("#6101 ticket code not found");
				}
				$badgeHandler = $sasoEventtickets->getTicketBadgeHandler();
				$badgeHandler->downloadPDFTicketBadge($codeObj);
				exit;
			} catch (Exception $e) {
				wp_send_json_error($e->getMessage());
			}
		}
		public static function rest_seating_plan($web_request) {
			try {
				include_once plugin_dir_path(__FILE__)."sasoEventtickets_Ticket.php";
				$ticket = sasoEventtickets_Ticket::Instance($_SERVER["REQUEST_URI"]);
				$ret = $ticket->rest_seating_plan($web_request);
				$ret['nonce'] = wp_create_nonce( 'wp_rest' );
				wp_send_json_success($ret);
			} catch (Exception $e) {
				wp_send_json_error($e->getMessage());
			}
		}
		public static function rest_pwa_manifest($web_request) {
			global $sasoEventtickets;
			$scannerUrl = $sasoEventtickets->getCore()->getTicketURLBase() . 'scanner/';
			$scope = wp_parse_url($scannerUrl, PHP_URL_PATH);
			$iconBase = plugins_url('img/', __FILE__);
			$themeColor = $sasoEventtickets->getOptions()->getOptionValue('ticketScannerThemeColor', '#2e74b5');
			if (empty($themeColor)) $themeColor = '#2e74b5';
			$manifest = [
				'name'             => 'Ticket Scanner',
				'short_name'       => 'Scanner',
				'display'          => 'standalone',
				'orientation'      => 'portrait',
				'theme_color'      => $themeColor,
				'background_color' => '#ffffff',
				'start_url'        => $scannerUrl,
				'scope'            => $scope,
				'icons'            => [
					['src' => $iconBase . 'pwa-icon-192.png', 'sizes' => '192x192', 'type' => 'image/png'],
					['src' => $iconBase . 'pwa-icon-512.png', 'sizes' => '512x512', 'type' => 'image/png'],
				],
			];
			return new WP_REST_Response($manifest, 200, ['Content-Type' => 'application/manifest+json']);
		}

		public static function rest_pwa_sw($web_request) {
			global $sasoEventtickets;
			$swFile = plugin_dir_path(__FILE__) . 'pwa-sw.js';
			if (!file_exists($swFile)) {
				return new WP_Error('not_found', 'Service worker not found', ['status' => 404]);
			}
			$js = file_get_contents($swFile);
			$version = defined('SASO_EVENTTICKETS_PLUGIN_VERSION') ? SASO_EVENTTICKETS_PLUGIN_VERSION : '1';
			$js = str_replace('ticket-scanner-v1', 'ticket-scanner-' . $version, $js);
			$scannerUrl = $sasoEventtickets->getCore()->getTicketURLBase() . 'scanner/';
			$scope = wp_parse_url($scannerUrl, PHP_URL_PATH);
			header('Content-Type: application/javascript');
			header('Service-Worker-Allowed: ' . $scope);
			header('Cache-Control: no-cache');
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the scanner JavaScript file is served as-is, not HTML output
			echo $js;
			exit;
		}

		public static function isOrderPaid($order) {
			if ($order === null || !is_object($order) || !is_a($order, 'WC_Order')) {
				return false;
			}
			$order_status = $order->get_status();
			$ok_order_statuses = wc_get_is_paid_statuses(); // array( 'processing', 'completed' )
			return in_array($order_status, $ok_order_statuses);
		}

		/**
		 * @deprecated Since 2.8.0 - Use current_time('timestamp') or time() instead
		 * Kept for backward compatibility with older premium plugin versions
		 */
		public static function time(): int {
			return current_time('timestamp');
		}

		/**
		 * @deprecated Since 2.8.0 - Use wp_date() instead
		 * Kept for backward compatibility with older premium plugin versions
		 */
		public static function date(string $format, int $timestamp = 0, ?\DateTimeZone $timezone = null): string {
			if (empty($timezone)) {
				$timezone = wp_timezone();
			}
			$datetime = new DateTime('now', $timezone);
			if ($timestamp > 0) {
				$datetime->setTimestamp($timestamp);
			}
			return $datetime->format($format);
		}

		public static function is_assoc_array($array) {
			if (!is_array($array)) {
				return false;
			}
			if ($array === []) {
				return true;
			}
			if (function_exists('array_is_list')) {
				// PHP 8.1+
				return !array_is_list($array);
			} else {
				return count(array_filter(array_keys($array), 'is_string')) > 0;
				/*
				return array_keys($array) === range(0, count($array) - 1);
				*/
			}
		}

		/** Sichere Sanitisierung: nur YYYY-MM-DD zulassen */
		public static function sanitize_date_from_datepicker($date) {
			$date = substr((string)$date, 0, 10);
			return preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? $date : '';
		}

	}
}
?>