<?php
if (!defined('ABSPATH')) exit; // direct access protection
include_once(plugin_dir_path(__FILE__)."init_file.php");
// https://twig.symfony.com/doc/3.x/
class sasoEventtickets_TicketDesigner {
    private $MAIN;

    private $codeObj;
    private $variables;

    private $html;

	public static function Instance($main=null, $html="") {
		static $inst = null;
        if ($inst === null) {
            $inst = new self($main, $html);
            if (function_exists("twig_cycle") == false) {
                // Polyfill: other plugins bundling Twig may mark the deprecation-contracts
                // file as loaded in $GLOBALS['__composer_autoload_files'] without defining
                // the function — e.g. older Twig versions or namespace conflicts on PHP 8.2+.
                if (!function_exists('trigger_deprecation')) {
                    function trigger_deprecation(string $package, string $version, string $message, mixed ...$args): void {
                        @trigger_error(($package || $version ? "Since $package $version: " : '') . ($args ? vsprintf($message, $args) : $message), \E_USER_DEPRECATED); // phpcs:ignore WordPress.Security.EscapeOutput -- Twig deprecation polyfill writing to trigger_error (PHP log), not HTML output
                    }
                }
                // Guard: the bundled Twig 3.22 requires PHP 8.1+. In the WEB context
                // the guard turns a raw Composer platform_check 500 into a catchable,
                // actionable Exception. In the CLI context (WP-CLI, cron over CLI,
                // cache builds) Twig is never used to render, so the guard would only
                // trigger a Fatal on split-PHP hosts (IONOS: site=8.3, CLI=8.0) that
                // some host-monitoring then misreads as a broken plugin and
                // auto-deactivates it. Skip the guard in CLI; the autoload is
                // best-effort there (a local CLI Fatal has no effect on the active
                // web plugin, unlike a web-request Exception caught by output()).
                if (self::isCliContext()) {
                    @include_once __DIR__.'/vendors/twig/autoload.php';
                } else {
                    self::assertPhpSupportsTwig();
                    require_once __DIR__.'/vendors/twig/autoload.php';
                }
            }
        }
        return $inst;
	}

	/**
	 * Whether the current request runs in a CLI/non-web SAPI context.
	 *
	 * Used to decide whether the Twig PHP-8.1 guard should fire. In a CLI process
	 * (WP-CLI, cron-over-CLI, composer scripts) no ticket/scanner page is ever
	 * rendered, so the guard only risks a Fatal that split-PHP hosts (IONOS,
	 * cPanel PHP-Selector) then misread as a broken plugin and auto-deactivate.
	 * Only real `cli` / `phpdbg` SAPIs count; cgi/cgi-fcgi/fpm-fcgi are web.
	 *
	 * @param string|null $sapi Defaults to PHP_SAPI; injectable for testing.
	 */
	public static function isCliContext(?string $sapi = null): bool {
		$sapi = $sapi ?? PHP_SAPI;
		return in_array($sapi, ['cli', 'phpdbg'], true);
	}

	/**
	 * The bundled Twig engine (3.22) requires PHP 8.1+. When the ticket / scanner page is
	 * opened as a direct plugin-folder file, some hosts execute it under an older PHP than
	 * the main site, so Composer's platform_check.php aborts with a raw, uncatchable 500.
	 * This guard runs BEFORE the Twig autoload and turns that into a catchable, actionable
	 * Exception (caught by sasoEventtickets_Ticket::output() and shown as a readable page).
	 *
	 * Only invoked in the WEB context (see isCliContext()). In the CLI context Twig is never
	 * rendered and the guard is skipped to avoid a Fatal on split-PHP hosts.
	 *
	 * Threshold mirrors platform_check exactly: PHP_VERSION_ID >= 80100 (8.1.0) passes.
	 *
	 * @param int|null $versionId Defaults to PHP_VERSION_ID; injectable for testing.
	 * @throws Exception when the running PHP is below 8.1.
	 */
	public static function assertPhpSupportsTwig(?int $versionId = null): void {
		$versionId = $versionId ?? PHP_VERSION_ID;
		if ($versionId < 80100) {
			throw new Exception(
				'Event Tickets: rendering the ticket / scanner page requires PHP 8.1 or higher, '
				.'but this request is running PHP '.PHP_VERSION.'. This typically happens when the '
				.'page is opened directly from the plugin folder while your host uses an older PHP '
				.'there than on your main site. To fix it, set the "Ticket detail URL path" option '
				.'so the scanner runs through WordPress, or ask your host to enable PHP 8.1+ for the '
				.'whole hosting account.'
			);
		}
	}

    public function __construct($main=null, $html="") {
        if ($main == null) {
            global $sasoEventtickets;
            $this->MAIN = $sasoEventtickets;
        } else {
            $this->MAIN = $main;
        }
        $this->setTemplate($html);
    }

    public function getVariables() {
        return $this->variables;
    }

    public function setTemplate($html) {
        $this->html = trim($html);
        return $this;
    }

    public function renderHTML($codeObj, $forPDFOutput=false) {
        $this->variables = $this->buildVariables($codeObj, $forPDFOutput);
        $timezone_id = $this->variables['TICKET']['timezone_id'] ?? wp_timezone_string();
        $html = $this->getTemplate();
        $loader = new \Twig\Loader\ArrayLoader(['index' => $html]);
        $twig = new \Twig\Environment($loader);
        $this->configureTwigEnvironment($twig, $timezone_id);
        $output = $twig->render('index', $this->variables);
        return $output;
    }

    public function buildVariables($codeObj, $forPDFOutput=false): array {
        $codeObj = $this->MAIN->getCore()->setMetaObj($codeObj);
		$metaObj = $codeObj['metaObj'];
        $order_id = intval($codeObj['order_id']);

		$isOrderless = $this->MAIN->getCore()->isOrderlessTicketAllowed($codeObj);
		if ($isOrderless) {
			// A ticket without an order has neither order nor order item nor
			// product. Everything derived from them resolves to empty below
			// instead of throwing #7001/#7002 — the switch says that is
			// wanted. Same stand-in pattern as the scanner path
			// (sasoEventtickets_Ticket, rest_helper).
			$order = null;
			$order_item = new WC_Order_Item_Product();
			$product = new WC_Product_Simple();
			$listObj = $this->MAIN->getAdmin()->getList(['id'=>intval($codeObj['list_id'] ?? 0)]);
			// Order-less tickets are sold via Kasse/online shop as ticket
			// types — the frozen product name of the internal order line is
			// the ticket name (falls back to the list/event name).
			$ticketTypeName = '';
			if (!empty($metaObj['internal_order']['product_name'])) {
				$ticketTypeName = (string) $metaObj['internal_order']['product_name'];
			}
			$product->set_name($ticketTypeName !== '' ? $ticketTypeName : (!empty($listObj['name']) ? $listObj['name'] : ''));
		} else {
			$order = wc_get_order($order_id);
			if ($order == null) throw new Exception("#7001 Ticket Designer: Order not available");

			$listObj = $this->MAIN->getAdmin()->getList(['id'=>$codeObj['list_id']]);
			// suche item in der order
			$order_item = $this->MAIN->getTicketHandler()->getOrderItem($order, $metaObj);
			if ($order_item == null) throw new Exception("#7002 Order not found");
			$product = $order_item->get_product();
		}
		$list_metaObj = $this->MAIN->getCore()->encodeMetaValuesAndFillObjectList($listObj['meta']);
        $is_variation = false;
        try {
		    $is_variation = ($product && $product->get_type() == "variation") ? true : false;
        } catch(Exception $e) {
            $this->MAIN->getAdmin()->logErrorToDB($e);
        }
		$product_parent = $product;
		$product_parent_id = $product->get_parent_id();

		if ($is_variation && $product_parent_id > 0) {
			$product_parent = $this->MAIN->getTicketHandler()->get_product( $product_parent_id );
		}

        $product_original = $product;
        $product_parent_original = $product_parent;

        $product_original_id = $this->MAIN->getTicketHandler()->getWPMLProductId($product->get_id());
        if ($product_original_id != $product->get_id()) {
            $product_original = $this->MAIN->getTicketHandler()->get_product($product_original_id);
        }
        if ($product_parent_id > 0) {
            $product_parent_original_id = $this->MAIN->getTicketHandler()->getWPMLProductId($product_parent_id);
            if ($product_parent_original_id != $product_parent_id) {
                $product_parent_original = $this->MAIN->getTicketHandler()->get_product($product_parent_original_id);
            }
        }

		$saso_eventtickets_is_date_for_all_variants = true;
        if ($is_variation && $product_parent_id > 0) {
			$saso_eventtickets_is_date_for_all_variants = get_post_meta( $product_parent_original->get_id(), 'saso_eventtickets_is_date_for_all_variants', true ) == "yes" ? true : false;
		}

        $ticket = [];
        $ticket["public_ticket_number"] = $this->MAIN->getCore()->getTicketId($codeObj, $metaObj);
        $date_time_format = $this->MAIN->getOptions()->getOptionDateTimeFormat();
        // Event location: product meta on the Woo path, the list's event
        // config for order-less tickets (Kasse / online shop).
        $ticket["location"] = $this->MAIN->getTicketHandler()->getEventLocationForCodeObj($codeObj, $product_parent_original->get_id());
		// zeige datum
		$tmp_product = $product_parent_original;
		if (!$saso_eventtickets_is_date_for_all_variants) $tmp_product = $product_original; // unter Umständen die Variante
        $ticket['timezone_id'] = wp_timezone_string();
        $ticket_times = $this->MAIN->getTicketHandler()->calcDateStringAllowedRedeemFrom($tmp_product->get_id(), $codeObj);
        $ticket["start_date"] = $ticket_times["ticket_start_date"];
        $ticket["start_time"] = $ticket_times["ticket_start_time"];
        $ticket['start_date_timestamp'] = $ticket_times["ticket_start_date_timestamp"];
        $ticket["end_date"] = $ticket_times["ticket_end_date"];
        // end_date is never empty: without an entry it carries the start date so
        // the ticket stays valid until the end of the event day. A template that
        // wants to know whether an end was actually entered has to ask this flag
        // instead of testing end_date for emptiness (#014841).
        $ticket["is_end_date_set"] = $ticket_times["is_end_date_set"];
        $ticket["end_time"] = $ticket_times["ticket_end_time"];
        $ticket["is_end_time_set"] = $ticket_times["is_end_time_set"];
        $ticket["end_date_timestamp"] = $ticket_times["ticket_end_date_timestamp"];
        $ticket["redeem_allowed_from"] = $ticket_times["redeem_allowed_from"];
        $ticket["redeem_allowed_from_timestamp"] = $ticket_times["redeem_allowed_from_timestamp"];
        $ticket["redeem_allowed_until"] = $ticket_times["redeem_allowed_until"];
        $ticket["redeem_allowed_until_timestamp"] = $ticket_times["redeem_allowed_until_timestamp"];
        $ticket["redeem_allowed_until"] = $ticket_times["redeem_allowed_until"];
        $ticket["is_event_over"] =  $ticket_times["is_date_set"] && $ticket_times["ticket_end_date_timestamp"] < $ticket_times["server_time_timestamp"];
        $ticket["is_daychooser"] = $ticket_times["is_daychooser"];
        $ticket["is_expired"] = $this->MAIN->getCore()->checkCodeExpired($codeObj); // prem expiration
        // Order-less tickets have no product behind them: the stand-in
        // product carries id 0 and there is no event date to print (the
        // list's event window governs redemption instead). The scanner
        // helper (rest path) guards the same call the same way.
        $ticket["date_as_string"] = ( !$isOrderless && $tmp_product->get_id() > 0 )
            ? $this->MAIN->getTicketHandler()->displayTicketDateAsString($tmp_product->get_id(), $this->MAIN->getOptions()->getOptionDateFormat(), $this->MAIN->getOptions()->getOptionTimeFormat(), $codeObj)
            : '';
        //$ticket["short_desc"] = $is_variation ? $product_parent->get_short_description() : $product->get_short_description();
        $ticket["short_desc"] = $product_parent->get_short_description();
        $ticket["info"] = wp_kses_post(nl2br(trim(get_post_meta( $product_parent_original->get_id(), 'saso_eventtickets_ticket_is_ticket_info', true ))));
        //$ticket["date_time_format"] = str_replace("Y","yyyy", str_replace("i", "mm", str_replace("H", "kk", str_replace("d", "dd", str_replace("m", "MM", $date_time_format)))));
        $ticket["date_time_format"] = $date_time_format;

        // Order-less tickets have no order dates and no item codes — the
        // stand-in order item carries neither meta. Everything order-derived
        // degrades to its empty form instead of fataling.
        $ticket["order_date_paid_text"] = ($order != null && !empty($order->get_date_paid())) ? wp_date($date_time_format, strtotime($order->get_date_paid())) : "-";
        $ticket["order_date_completed_text"] = ($order != null && !empty($order->get_date_completed())) ? wp_date($date_time_format, strtotime($order->get_date_completed())) : "-";
        $ticket["order_item_pos"] = 1;
        $ticket["codes"] = explode(",", (string) $order_item->get_meta('_saso_eventtickets_product_code', true));
        if (count($ticket["codes"]) > 1 && $ticket["codes"][0] !== "") {
            // ermittel ticket pos
            $ticket["order_item_pos"] = $this->MAIN->getTicketHandler()->ermittelCodePosition($codeObj['code_display'], $ticket["codes"]);
        }
        $ticket["text_redeem_amount"] = $this->MAIN->getTicketHandler()->getRedeemAmountText($codeObj, $metaObj, $forPDFOutput);
        $ticket["qrCodeContent"] = $this->MAIN->getCore()->getQRCodeContent($codeObj, $metaObj);

        $label = $this->MAIN->getTicketHandler()->getLabelNamePerTicket($product_parent_original->get_id());
        $ticket["name_per_ticket_pos"] = "";
        if (strpos(" ".$label, "{count}") > 0) {
            // ermittel ticket pos
            $codes = explode(",", $order_item->get_meta("_saso_eventtickets_product_code", true));
            $ticket["name_per_ticket_pos"] = $this->MAIN->getTicketHandler()->ermittelCodePosition($codeObj["code_display"], $codes);
            $label = str_replace("{count}", $ticket["name_per_ticket_pos"], $label);
        }
		$ticket['name_per_ticket_label'] = $label;

        // The attendee name of THIS ticket. The label above is only the
        // configurable "Name per ticket {count}" text - the name itself comes
        // from the ticket meta. It is guest-controlled (posted by the browser)
        // and this template runs inside {% autoescape false %}, so sanitize it
        // here, the same way the seat label is handled.
        $ticket['name_per_ticket'] = sanitize_text_field((string) ($metaObj['wc_ticket']['name_per_ticket'] ?? ''));

        $label = $this->MAIN->getTicketHandler()->getLabelValuePerTicket($product_parent_original->get_id());
        $ticket["value_per_ticket_pos"] = "";
        if (strpos(" ".$label, "{count}") > 0) {
            // ermittel ticket pos
            $codes = explode(",", $order_item->get_meta("_saso_eventtickets_product_code", true));
            $ticket["value_per_ticket_pos"] = $this->MAIN->getTicketHandler()->ermittelCodePosition($codeObj["code_display"], $codes);
            $label = str_replace("{count}", $ticket["value_per_ticket_pos"], $label);
        }
		$ticket['value_per_ticket_label'] = $label;

        $label = $this->MAIN->getTicketHandler()->getLabelDaychooserPerTicket($product_parent_original->get_id());
        $ticket["day_per_ticket_pos"] = "";
        if (strpos(" ".$label, "{count}") > 0) {
            // ermittel ticket pos
            $codes = explode(",", $order_item->get_meta("_saso_eventtickets_product_code", true));
            $ticket["day_per_ticket_pos"] = $this->MAIN->getTicketHandler()->ermittelCodePosition($codeObj["code_display"], $codes);
            $label = str_replace("{count}", $ticket["day_per_ticket_pos"], $label);
        }
		$ticket['day_per_ticket_label'] = $label;

		// Seat information from ticket metadata
		$ticket['seat_id'] = $metaObj['wc_ticket']['seat_id'] ?? null;
		// The seat label / category / identifier are guest-controlled (the seat
		// selection form field is posted by the browser) and this template runs
		// inside {% autoescape false %}. Sanitize here as well, so that tickets
		// stored before the request-boundary fix cannot render markup on the
		// public ticket page. CVE-2026-137139.
		$ticket['seat_identifier'] = sanitize_text_field((string) ($metaObj['wc_ticket']['seat_identifier'] ?? ''));
		$ticket['seat_label'] = sanitize_text_field((string) ($metaObj['wc_ticket']['seat_label'] ?? ''));
		$ticket['seat_category'] = sanitize_text_field((string) ($metaObj['wc_ticket']['seat_category'] ?? ''));
		$ticket['seat_desc'] = '';
		$ticket['has_seat'] = !empty($ticket['seat_id']);
		// Load seat description from DB if option active
		if ($ticket['has_seat'] && $this->MAIN->getOptions()->isOptionCheckboxActive('seatingShowDescOnTicket')) {
			$seat = $this->MAIN->getSeating()->getSeatManager()->getById((int)$ticket['seat_id']);
			if ($seat && !empty($seat['meta'])) {
				$seatMeta = is_array($seat['meta']) ? $seat['meta'] : json_decode($seat['meta'], true);
				$ticket['seat_desc'] = $seatMeta['seat_desc'] ?? '';
			}
		}

        // The per-ticket name/value and the chosen day are guest-controlled
        // (those fields are posted by the browser) and this template runs
        // inside {% autoescape false %}. Sanitize here as well, so that
        // tickets stored before the request-boundary fix cannot render
        // markup on the public ticket page.
        foreach (['name_per_ticket', 'value_per_ticket', 'day_per_ticket'] as $guestKey) {
            if (isset($metaObj['wc_ticket'][$guestKey]) && is_string($metaObj['wc_ticket'][$guestKey])) {
                $metaObj['wc_ticket'][$guestKey] = sanitize_text_field($metaObj['wc_ticket'][$guestKey]);
            }
        }

        $options = [];
        foreach($this->MAIN->getOptions()->getOptionsKeys() as $key) {
            if ($key == "wcTicketDesignerTemplate") continue;
            $options[$key] = $this->MAIN->getOptions()->getOptionValue($key);
        }

        global $wpdb;

        $list_metaObj["desc"] = stripslashes($list_metaObj["desc"]);

        return [
            'PRODUCT' => $product,
            'PRODUCT_PARENT' => $product_parent,
            'PRODUCT_ORIGINAL' => $product_original,
            'PRODUCT_PARENT_ORIGINAL' => $product_parent_original,
            'OPTIONS' => $options,
            'TICKET' => $ticket,
            'ORDER' => $order,
            // order-less tickets have no order and therefore no customer —
            // the empty form is null, templates must treat CUSTOMER as optional
            'CUSTOMER' => ($order != null) ? $order->get_user() : null,
            'ORDER_ITEM' => $order_item,
            'CODEOBJ' => $codeObj,
            'METAOBJ' => $metaObj,
            'LISTOBJ' => $listObj,
            'LIST_METAOBJ' => $list_metaObj,
            'is_variation' => $is_variation,
            'forPDFOutput' => $forPDFOutput,
            'isScanner' => $this->MAIN->getTicketHandler()->isScanner(),
            'SERVER' => [
                "time"=>wp_date("Y-m-d H:i:s"),
                "timestamp"=>time(),
                "timezone"=>wp_timezone()
            ],
            'WPDB' => $wpdb
        ];
    }

    /**
     * Configure a Twig environment with the plugin's escapers, filters, functions and tests.
     * Shared by the ticket-PDF template render and the inline (congress section) render so
     * both expose exactly the same capabilities.
     */
    private function configureTwigEnvironment(\Twig\Environment $twig, string $timezone_id): void {
        $twig->getExtension(\Twig\Extension\CoreExtension::class)->setTimezone($timezone_id);

        $twig->getExtension(\Twig\Extension\EscaperExtension::class)->setEscaper('wp_kses_post', function($twig_env, $value, $charset) {
            return wp_kses_post($value);
        });
        $twig->getExtension(\Twig\Extension\EscaperExtension::class)->setEscaper('wp_filter_nohtml_kses', function ($twig_env, $value, $charset) {
            return wp_filter_nohtml_kses($value);
        });
        $twig->getExtension(\Twig\Extension\EscaperExtension::class)->setEscaper('stripslashes', function ($twig_env, $value, $charset) {
            return stripslashes($value);
        });
        $twig->addFilter(new \Twig\TwigFilter('format_datetime', function ($date, $pattern="", $timezone="") {
            if (empty($pattern)) { $pattern = $this->MAIN->getOptions()->getOptionDateTimeFormat(); }
            if (is_object($date)) {
                if (!empty($timezone)) { $date->setTimezone($timezone); }
                return $date->format($pattern);
            } else if (is_int($date)) {
                return date_i18n($pattern, $date, true);
            }
            return date_i18n($pattern, strtotime($date), true);
        }));
        $twig->addFilter(new \Twig\TwigFilter('stripslashes', function ($text) { return stripslashes($text); }));
        $twig->addFunction(new \Twig\TwigFunction('wc_price', function ($value) { return wc_price($value, ['decimals'=>2]); }));
        $twig->addFunction(new \Twig\TwigFunction('getMediaData', function ($media_id) { return SASO_EVENTTICKETS::getMediaData($media_id); }));
        if (function_exists("wc_product_addons_get_product_addons")) {
            $twig->addFunction(new \Twig\TwigFunction('wc_product_addons_get_product_addons', function ($product) { return wc_product_addons_get_product_addons($product); }));
        } else {
            $twig->addFunction(new \Twig\TwigFunction('wc_product_addons_get_product_addons', function ($product) { return []; }));
        }
        if (function_exists("get_field")) {
            $twig->addFunction(new \Twig\TwigFunction('get_field', function ($field_name, $product_id, array $options = []) { return get_field($field_name, $product_id, ...$options); }, ['is_variadic' => true]));
        }
        $twig->addTest(new \Twig\TwigTest('object',  function ($object){ return is_object($object); }));
        $twig->addTest(new \Twig\TwigTest('array',   function ($value){ return is_array($value); }));
        $twig->addTest(new \Twig\TwigTest('numeric', function ($value){ return is_numeric($value); }));
        $twig->addTest(new \Twig\TwigTest('string',  function ($value){ return is_string($value); }));
    }

    /**
     * Render an arbitrary Twig string with the plugin's full filter/function set.
     * Used for congress section text (info/custom). $vars is the variable map
     * (e.g. from buildVariables()). $timezone_id falls back to the site timezone.
     */
    public function renderInlineString(string $source, array $vars, string $timezone_id = ''): string {
        if ($timezone_id === '') { $timezone_id = wp_timezone_string(); }
        $loader = new \Twig\Loader\ArrayLoader(['index' => $source]);
        $twig   = new \Twig\Environment($loader);
        $this->configureTwigEnvironment($twig, $timezone_id);
        return $twig->render('index', $vars);
    }

    public function getTemplate() {
        if (empty($this->html)) {
            return $this->getDefaultTemplate();
        }
        return $this->html;
    }

    public function getTemplateList() {
        $ret = [];
        $methods = get_class_methods($this);
        foreach ($methods as $method) {
            if (strlen($method) > 12 && "getTicketTemplate_" == substr($method, 0, 18)) {
                $ret[] = array_merge(["template"=>$method], $this->$method());
            }
        }
        return $ret;
    }

    private function getTicketTemplate_0() {
        return ["image_url"=>"ticket_template_0.jpg",
            "wcTicketPDFisRTLTest"=>false, "wcTicketSizeWidthTest"=>210, "wcTicketSizeHeightTest"=>297, "wcTicketQRSizeTest"=>50, "wcTicketPDFZeroMarginTest"=>false,
            "wcTicketDesignerTemplateTest"=>'{% apply spaceless %}{% autoescape false %}
            {%- if not forPDFOutput -%}
                <h3 style="color:black;text-align:center;">{{ OPTIONS.wcTicketHeading|escape(\'wp_kses_post\')|raw }}</h3>
            {% else %}
                <style>h4{font-size:16pt;} table.ticket_content_upper {width:14cm;padding-top:10pt;} table.ticket_content_upper td {height:5cm;}</style>
                <h1 style="font-size:20pt;text-align:center;">{{ OPTIONS.wcTicketHeading|escape|raw }}</h1>
            {%- endif -%}

            <h4 style="color:black;">{{ PRODUCT.get_name|escape }}</h4>

            <table style="width:100%;padding:0;margin:0;" class="ticket_content_upper">
                <tr valign="top">
                    <td style="{% if forPDFOutput %}width:70%;{% endif %}padding:0;margin:0;{% if not forPDFOutput %}background-color:white;border:0;{% endif %}">
                        {%- if OPTIONS.wcTicketPDFDisplayVariantName and is_variation and PRODUCT.get_attributes|length > 0 -%}
                            <p>
                            {%- for item in PRODUCT.get_attributes -%}
                                {%- if item is not empty -%}
                                    {%- if item is string -%}
                                        {{- item|striptags -}}&nbsp;
                                    {%- else -%}
                                        {{- item|json_encode() -}}
                                    {% endif %}
                                {%- endif -%}
                            {%- endfor -%}
                            </p>
                        {%- endif -%}

                        {%- if not OPTIONS.wcTicketHideDateOnPDF and TICKET.start_date is not empty -%}
                            <p>{{- TICKET.date_as_string -}}
                            {%- if TICKET.end_date is not empty and TICKET.is_event_over -%}
                                <span style="color:red;"> {{ OPTIONS.wcTicketTransExpired }}</span>
                            {%- endif -%}
                            {%- if TICKET.location is not empty -%}
                                <br>{{ OPTIONS.wcTicketTransLocation }} <b>{{ TICKET.location|escape(\'wp_kses_post\') }}</b>
                            {%- endif -%}
                            </p>
                        {%- else -%}
                            {%- if TICKET.location is not empty -%}
                                <p>{{ OPTIONS.wcTicketTransLocation }} <b>{{ TICKET.location|escape(\'wp_kses_post\') }}</b></p>
                            {%- endif -%}
                        {%- endif -%}

                        {%- if OPTIONS.wcTicketDisplayShortDesc -%}
                            <p>
                            {%- if OPTIONS.wcTicketPDFStripHTML == 3 -%}
                                {{- TICKET.short_desc|escape -}}
                            {% endif %}
                            {%- if OPTIONS.wcTicketPDFStripHTML == 2 -%}
                                {{- TICKET.short_desc|escape(\'wp_filter_nohtml_kses\')|stripslashes -}}
                            {%- else -%}
                                {{- TICKET.short_desc|escape(\'wp_kses_post\') -}}
                            {% endif %}
                            </p>
                        {% endif %}

                        {%- if TICKET.info is not empty -%}
                            <p>
                            {%- if OPTIONS.wcTicketPDFStripHTML == 3 -%}
                                {{- TICKET.info|escape -}}
                            {% endif %}
                            {%- if OPTIONS.wcTicketPDFStripHTML == 2 -%}
                                {{- TICKET.info|escape(\'wp_filter_nohtml_kses\')|stripslashes -}}
                            {%- else -%}
                                {{- TICKET.info|escape(\'wp_kses_post\') -}}
                            {%- endif -%}
                            </p>
                        {%- endif -%}
                    </td>
                    {% if forPDFOutput %}<td style="width:30%";>{QRCODE_INLINE}</td>{% endif %}
                </tr>
            </table>
            {%- if forPDFOutput -%}<br><br>{% endif %}

            <table style="width:100%;padding:0;margin:0;">
                <tr valign="top">
                    <td style="color:black;width:50%;padding:0;padding-right:5px;margin:0;{% if not forPDFOutput %}background-color:white;border:0;{% endif %}">
                        {%- if not OPTIONS.wcTicketDontDisplayCustomer -%}
                            <p><b>{{ OPTIONS.wcTicketTransCustomer|escape(\'wp_kses_post\') }}</b>
                            <br>{{ ORDER.get_formatted_billing_address|trim|escape(\'wp_kses_post\') }}
                            </p>
                        {% endif %}
                    </td>
                    <td style="color:black;width:50%;padding:0;margin:0;{% if not forPDFOutput %}background-color:white;border:0;{% endif %}">
                        {%- if not OPTIONS.wcTicketDontDisplayPayment -%}
                            <p><b>{{ OPTIONS.wcTicketTransPaymentDetail|escape(\'wp_kses_post\') }}</b>
                            <br>{{ OPTIONS.wcTicketTransPaymentDetailPaidAt|escape(\'wp_kses_post\') }} <b>{{ TICKET.order_date_paid_text|escape }}</b>
                            <br>{{ OPTIONS.wcTicketTransPaymentDetailCompletedAt|escape(\'wp_kses_post\') }} <b>{{ TICKET.order_date_completed_text|escape }}</b>
                            {%- if ORDER.get_payment_method_title is empty %}
                                <br>{{ OPTIONS.wcTicketTransPaymentDetailFreeTicket|escape(\'wp_kses_post\') }}
                            {% else %}
                                <br>{{ OPTIONS.wcTicketTransPaymentDetailPaidVia|escape(\'wp_kses_post\') }} <b>{{ ORDER.get_payment_method_title|escape }} (#{{ ORDER.get_transaction_id|escape }})</b>
                            {% endif %}
                            {%- if ORDER.get_coupon_codes -%}
                                <br>{{ OPTIONS.wcTicketTransPaymentDetailCouponUsed|escape(\'wp_kses_post\') }} <b>{{ ORDER.get_coupon_codes|join(", ")|escape }}</b><br>
                            {% endif %}
                            </p>
                        {% endif %}
                    </td>
                </tr>
            </table>

            {%- if METAOBJ.user.value is not empty and OPTIONS.wcTicketDisplayTicketUserValue -%}
                <p>{{ OPTIONS.wcTicketTransDisplayTicketUserValue|escape(\'wp_kses_post\') }} {{ METAOBJ.user.value|escape }}</p>
            {%- endif -%}

            {%- if METAOBJ.wc_ticket.is_daychooser == 1 and METAOBJ.wc_ticket.day_per_ticket is not empty -%}
                <p>{{ TICKET.day_per_ticket_label ~ " " ~ (METAOBJ.wc_ticket.day_per_ticket|escape) }}</p>
            {%- endif -%}

            {%- if METAOBJ.wc_ticket.name_per_ticket is not empty -%}
                <p>{{ TICKET.name_per_ticket_label ~ " " ~ (METAOBJ.wc_ticket.name_per_ticket|escape) }}</p>
            {%- endif -%}

            {%- if METAOBJ.wc_ticket.value_per_ticket is not empty -%}
                <p>{{ TICKET.value_per_ticket_label ~ " " ~ (METAOBJ.wc_ticket.value_per_ticket|escape) }}</p>
            {%- endif -%}

            {%- if TICKET.has_seat and not OPTIONS.wcTicketHideSeatOnPDF -%}
                <p>{{ OPTIONS.wcTicketTransSeat }} <b>{{ TICKET.seat_label|escape }}{% if TICKET.seat_category %} ({{ TICKET.seat_category|escape }}){% endif %}</b></p>
            {%- endif -%}

            {%- if OPTIONS.wcTicketDisplayPurchasedItemFromOrderOnTicket and ORDER.get_items|length > 1 %}
                <br><b>Additional order items</b>
                {% for item_id, item in ORDER.get_items %}
                    {%- if item_id != METAOBJ.woocommerce.item_id -%}
                        <br>{{ item.get_quantity }}x {{ item.get_name|escape }}
                    {%- endif -%}
                {% endfor %}
            {%- endif -%}

            {%- if OPTIONS.wcTicketDisplayProductAddons %}
                {% set addOns = PRODUCT.get_meta("_product_addons", true) %}
                {%- if addOns is not empty %}
                    <br><b>Add-ons</b>
                    {% for item in addOns %}
                        <br>{{ item["name"]|escape }}
                    {% endfor %}
                {%- endif -%}
            {%- endif -%}

            {%- if OPTIONS.wcTicketDisplayCustomerNote and ORDER.get_customer_note is not empty -%}
                <p><i>"{{ ORDER.get_customer_note|escape }}"</i></p>
            {% endif %}

            {%- if OPTIONS.wcTicketDisplayPurchasedTicketQuantity -%}
                {% if forPDFOutput %}<br>{% endif %}
                <br>{{ OPTIONS.wcTicketPrefixTextTicketQuantity|escape(\'wp_kses_post\')|replace({\'{TICKET_POSITION}\': TICKET.order_item_pos, \'{TICKET_TOTAL_AMOUNT}\': TICKET.codes|length}) }}
            {% endif %}

            {%- if TICKET.text_redeem_amount is not empty -%}
                <br>{{ TICKET.text_redeem_amount }}
            {% endif %}

            <br><br>
            <table style="width:100%;padding:0;margin:0;">
                <tr valign="top">
                    <td style="color:black;width:50%;padding:0;padding-right:5px;margin:0;{% if not forPDFOutput %}background-color:white;border:0;{% endif %}">{{ OPTIONS.wcTicketTransTicket|escape(\'wp_kses_post\') }} <b>{{ CODEOBJ.code_display }}</b>
                        {%- if not OPTIONS.wcTicketDontDisplayPrice -%}
                            <br>{{ OPTIONS.wcTicketTransPrice|escape(\'wp_kses_post\') }}
                            <b>{{ wc_price((ORDER_ITEM.get_subtotal + ORDER_ITEM.get_subtotal_tax) / ORDER_ITEM.get_quantity) }}</b>
                            {% if PRODUCT.get_price != ORDER_ITEM.get_subtotal %}
                            <br>{{ OPTIONS.wcTicketTransProductPrice|escape(\'wp_kses_post\') }} {{ wc_price(PRODUCT.get_price) }}
                            {% endif %}
                        {% endif %}
                    </td>
                    <td style="color:black;width:50%;padding:0;margin:0;{% if not forPDFOutput %}background-color:white;border:0;{% endif %}">
                        {%- if OPTIONS.wcTicketDisplayTicketListName -%}
                            {{ LISTOBJ.name|escape(\'wp_kses_post\')|raw|nl2br }}
                        {% endif %}
                        {%- if OPTIONS.wcTicketDisplayTicketListDesc -%}
                            {%- if OPTIONS.wcTicketDisplayTicketListName -%}<br>{% endif %}{{ LIST_METAOBJ.desc|escape(\'wp_kses_post\')|raw|nl2br }}<br>
                        {% endif %}
                    </td>
                </tr>
            </table>

            {%- if not forPDFOutput -%}
                {%- if not isScanner -%}
                    <div id="qrcode" style="background-color:white !important;padding:15px;margin-top:3em;text-align:center;"></div>
                    <script>jQuery("#qrcode").qrcode("{{ TICKET.qrCodeContent|raw }}");</script>
                {% endif %}

                <p style="text-align:center;">{{ TICKET.public_ticket_number }}</p>
            {% else %}
                <br><br><p style="text-align:center;">{{ TICKET.public_ticket_number }}</p>
                {%- if OPTIONS.wcTicketAdditionalTextBottom is not empty -%}
                    {{ OPTIONS.wcTicketAdditionalTextBottom|raw|nl2br }}
                {%- endif -%}
            {% endif %}

            {% endautoescape %}{% endapply %}'];
    }

    private function getTicketTemplate_1() {
        return ["image_url"=>"ticket_template_1.jpg",
            "wcTicketPDFisRTLTest"=>false, "wcTicketSizeWidthTest"=>210, "wcTicketSizeHeightTest"=>90, "wcTicketQRSizeTest"=>50, "wcTicketPDFZeroMarginTest"=>true,
            "wcTicketDesignerTemplateTest"=>'{% apply spaceless %}{% autoescape false %}
        {%- if forPDFOutput -%}
            <table style="width:100%;padding:0;margin:0;">
                <tr>
                    <td style="width:33%;"><img width="70mm" src="{{ getMediaData(PRODUCT.get_image_id).url }}"></td>
                    <td style="width:34%;font-size:10pt;">
                        <div style="color:black;text-align:center;font-size:14pt;font-weight:bold;">{{ PRODUCT.get_name|escape }}</div>

                        {%- if not OPTIONS.wcTicketHideDateOnPDF and TICKET.start_date is not empty -%}
                        <table style="font-size:9p;"><tr>
                            <td style="border-top:1px solid black;border-bottom:1px solid black;">{{ TICKET.start_date_timestamp|date("l")|upper }}</td>
                            <td style="border-top:1px solid black;border-bottom:1px solid black;text-align:center;color:#d83565;"><b>{{ TICKET.start_date_timestamp|date("M jS")|upper }}</b></td>
                            <td style="border-top:1px solid black;border-bottom:1px solid black;text-align:right;">{{ TICKET.start_date_timestamp|date("Y")|upper }}</td>
                        </tr></table>
                        {%- endif -%}

                        {%- if OPTIONS.wcTicketDisplayShortDesc -%}
                            <div>
                            {%- if OPTIONS.wcTicketPDFStripHTML == 3 -%}
                                {{- TICKET.short_desc|escape -}}
                            {% endif %}
                            {%- if OPTIONS.wcTicketPDFStripHTML == 2 -%}
                                {{- TICKET.short_desc|escape(\'wp_filter_nohtml_kses\')|stripslashes -}}
                            {%- else -%}
                                {{- TICKET.short_desc|escape(\'wp_kses_post\')|raw|nl2br -}}
                            {% endif %}
                            </div>
                        {% endif %}

                        {%- if not OPTIONS.wcTicketDontDisplayPrice -%}
                            <div style="text-align:center;">
                            <br><b>{{ wc_price((ORDER_ITEM.get_subtotal + ORDER_ITEM.get_subtotal_tax) / ORDER_ITEM.get_quantity) }}</b>
                            </div>
                        {% endif %}

                        {%- if TICKET.location is not empty -%}
                            <div style="text-align:center;font-size:9pt;border-top:1px solid black;">{{ TICKET.location|escape(\'wp_kses_post\') }}</div>
                        {%- endif -%}

                        <div style="text-align:center;font-size:8pt;">{{ TICKET.public_ticket_number }}</div>
                    </td>
                    <td style="width:33%;text-align:center;">
                        <br>
                        {%- if TICKET.info is not empty -%}
                            <p>
                            {%- if OPTIONS.wcTicketPDFStripHTML == 3 -%}
                                {{- TICKET.info|escape -}}
                            {% endif %}
                            {%- if OPTIONS.wcTicketPDFStripHTML == 2 -%}
                                {{- TICKET.info|escape(\'wp_filter_nohtml_kses\')|stripslashes -}}
                            {%- else -%}
                                {{- TICKET.info|escape(\'wp_kses_post\')|raw|nl2br -}}
                            {%- endif -%}
                            </p>
                        {%- endif -%}
                        {QRCODE_INLINE}
                    </td>
                </tr>
            </table>
        {% else %}
            <!-- screen -->
            <h3 style="color:black;text-align:center;">{{ OPTIONS.wcTicketHeading|escape(\'wp_kses_post\')|raw }}</h3>
            <h4 style="color:black;">{{ PRODUCT.get_name|escape }}</h4>

            <table style="width:100%;padding:0;margin:0;" class="ticket_content_upper">
                <tr valign="top">
                    <td style="padding:0;margin:0;background-color:white;">
                        {%- if OPTIONS.wcTicketPDFDisplayVariantName and PRODUCT.get_attributes|length > 0 -%}
                            <p>
                            {%- for item in PRODUCT.get_attributes -%}
                                {#- #18147: Woo returns WC_Product_Attribute OBJECTS for plain
                                    product attributes (only variations resolve to strings) —
                                    |striptags on an object is a fatal TypeError on PHP 8,
                                    which got injected into the ticket PDF. Same string guard
                                    as template 0. -#}
                                {%- if item is string -%}
                                    {{- item|striptags -}}&nbsp;
                                {%- endif -%}
                            {%- endfor -%}
                            </p>
                        {%- endif -%}

                        {%- if not OPTIONS.wcTicketHideDateOnPDF and TICKET.start_date is not empty -%}
                            <p>{{- TICKET.date_as_string -}}
                            {%- if TICKET.end_date is not empty and TICKET.is_event_over -%}
                                <span style="color:red;"> {{ OPTIONS.wcTicketTransExpired }}</span>
                            {%- endif -%}
                            {%- if TICKET.location is not empty -%}
                                <br>{{ OPTIONS.wcTicketTransLocation }} <b>{{ TICKET.location|escape(\'wp_kses_post\') }}</b>
                            {%- endif -%}
                            </p>
                        {%- else -%}
                            {%- if TICKET.location is not empty -%}
                                <p>{{ OPTIONS.wcTicketTransLocation }} <b>{{ TICKET.location|escape(\'wp_kses_post\') }}</b></p>
                            {%- endif -%}
                        {%- endif -%}

                        {%- if OPTIONS.wcTicketDisplayShortDesc -%}
                            <p>
                            {%- if OPTIONS.wcTicketPDFStripHTML == 3 -%}
                                {{- TICKET.short_desc|escape -}}
                            {% endif %}
                            {%- if OPTIONS.wcTicketPDFStripHTML == 2 -%}
                                {{- TICKET.short_desc|escape(\'wp_filter_nohtml_kses\')|stripslashes -}}
                            {%- else -%}
                                {{- TICKET.short_desc|escape(\'wp_kses_post\') -}}
                            {% endif %}
                            </p>
                        {% endif %}

                        {%- if TICKET.info is not empty -%}
                            <p>
                            {%- if OPTIONS.wcTicketPDFStripHTML == 3 -%}
                                {{- TICKET.info|escape -}}
                            {% endif %}
                            {%- if OPTIONS.wcTicketPDFStripHTML == 2 -%}
                                {{- TICKET.info|escape(\'wp_filter_nohtml_kses\')|stripslashes -}}
                            {%- else -%}
                                {{- TICKET.info|escape(\'wp_kses_post\') -}}
                            {%- endif -%}
                            </p>
                        {%- endif -%}
                    </td>
                </tr>
            </table>

            <table style="width:100%;padding:0;margin:0;">
                <tr valign="top">
                    <td style="color:black;width:50%;padding:0;padding-right:5px;margin:0;background-color:white;border:0;">
                        {%- if not OPTIONS.wcTicketDontDisplayCustomer -%}
                            <p><b>{{ OPTIONS.wcTicketTransCustomer|escape(\'wp_kses_post\') }}</b>
                            <br>{{ ORDER.get_formatted_billing_address|trim|escape(\'wp_kses_post\') }}
                            </p>
                        {% endif %}
                    </td>
                    <td style="color:black;width:50%;padding:0;margin:0;background-color:white;border:0;">
                        {%- if not OPTIONS.wcTicketDontDisplayPayment -%}
                            <p><b>{{ OPTIONS.wcTicketTransPaymentDetail|escape(\'wp_kses_post\') }}</b>
                            <br>{{ OPTIONS.wcTicketTransPaymentDetailPaidAt|escape(\'wp_kses_post\') }} <b>{{ TICKET.order_date_paid_text|escape }}</b>
                            <br>{{ OPTIONS.wcTicketTransPaymentDetailCompletedAt|escape(\'wp_kses_post\') }} <b>{{ TICKET.order_date_completed_text|escape }}</b>
                            {%- if ORDER.get_payment_method_title is empty %}
                                <br>{{ OPTIONS.wcTicketTransPaymentDetailFreeTicket|escape(\'wp_kses_post\') }}
                            {% else %}
                                <br>{{ OPTIONS.wcTicketTransPaymentDetailPaidVia|escape(\'wp_kses_post\') }} <b>{{ ORDER.get_payment_method_title|escape }} (#{{ ORDER.get_transaction_id|escape }})</b>
                            {% endif %}
                            {%- if ORDER.get_coupon_codes -%}
                                <br>{{ OPTIONS.wcTicketTransPaymentDetailCouponUsed|escape(\'wp_kses_post\') }} <b>{{ ORDER.get_coupon_codes|join(", ")|escape }}</b><br>
                            {% endif %}
                            </p>
                        {% endif %}
                    </td>
                </tr>
            </table>

            {%- if METAOBJ.user.value is not empty and OPTIONS.wcTicketDisplayTicketUserValue -%}
                <p>{{ OPTIONS.wcTicketTransDisplayTicketUserValue|escape(\'wp_kses_post\') }} {{ METAOBJ.user.value|escape }}</p>
            {%- endif -%}

            {%- if METAOBJ.wc_ticket.name_per_ticket is not empty -%}
                <p>{{ TICKET.name_per_ticket_label ~ " " ~ (METAOBJ.wc_ticket.name_per_ticket|escape) }}</p>
            {%- endif -%}

            {%- if METAOBJ.wc_ticket.value_per_ticket is not empty -%}
                <p>{{ TICKET.value_per_ticket_label ~ " " ~ (METAOBJ.wc_ticket.value_per_ticket|escape) }}</p>
            {%- endif -%}

            {%- if TICKET.has_seat and not OPTIONS.wcTicketHideSeatOnPDF -%}
                <p>{{ OPTIONS.wcTicketTransSeat }} <b>{{ TICKET.seat_label|escape }}{% if TICKET.seat_category %} ({{ TICKET.seat_category|escape }}){% endif %}</b></p>
            {%- endif -%}

            {%- if OPTIONS.wcTicketDisplayPurchasedItemFromOrderOnTicket and ORDER.get_items|length > 1 %}
                <br><b>Additional order items</b>
                {% for item_id, item in ORDER.get_items %}
                    {%- if item_id != METAOBJ.woocommerce.item_id -%}
                        <br>{{ item.get_quantity }}x {{ item.get_name|escape }}
                    {%- endif -%}
                {% endfor %}
            {%- endif -%}

            {%- if OPTIONS.wcTicketDisplayCustomerNote and ORDER.get_customer_note is not empty -%}
                <p><i>"{{ ORDER.get_customer_note|escape }}"</i></p>
            {% endif %}

            {%- if OPTIONS.wcTicketDisplayPurchasedTicketQuantity -%}
                {% if forPDFOutput %}<br>{% endif %}
                <br>{{ OPTIONS.wcTicketPrefixTextTicketQuantity|escape(\'wp_kses_post\')|replace({\'{TICKET_POSITION}\': TICKET.order_item_pos, \'{TICKET_TOTAL_AMOUNT}\': TICKET.codes|length}) }}
            {% endif %}

            {%- if TICKET.text_redeem_amount is not empty -%}
                <br>{{ TICKET.text_redeem_amount }}
            {% endif %}

            <br><br>
            <table style="width:100%;padding:0;margin:0;">
                <tr valign="top">
                    <td style="color:black;width:50%;padding:0;padding-right:5px;margin:0;background-color:white;border:0;">{{ OPTIONS.wcTicketTransTicket|escape(\'wp_kses_post\') }} <b>{{ CODEOBJ.code_display }}</b>
                        {%- if not OPTIONS.wcTicketDontDisplayPrice -%}
                            <br>{{ OPTIONS.wcTicketTransPrice|escape(\'wp_kses_post\') }}
                            <b>{{ wc_price(ORDER_ITEM.get_subtotal + ORDER_ITEM.get_subtotal_tax) }}</b>
                            {% if PRODUCT.get_price != ORDER_ITEM.get_subtotal %}
                            <br>{{ OPTIONS.wcTicketTransProductPrice|escape(\'wp_kses_post\') }} {{ wc_price(PRODUCT.get_price) }}
                            {% endif %}
                        {% endif %}
                    </td>
                    <td style="color:black;width:50%;padding:0;margin:0;background-color:white;border:0;">
                        {%- if OPTIONS.wcTicketDisplayTicketListName -%}
                            {{ LISTOBJ.name|escape(\'wp_kses_post\')|raw|nl2br }}
                        {% endif %}
                        {%- if OPTIONS.wcTicketDisplayTicketListDesc -%}
                            {%- if OPTIONS.wcTicketDisplayTicketListName -%}<br>{% endif %}{{ LIST_METAOBJ.desc|escape(\'wp_kses_post\')|raw|nl2br }}<br>
                        {% endif %}
                    </td>
                </tr>
            </table>

            {%- if not isScanner -%}
                <div id="qrcode" style="background-color:white !important;padding:15px;margin-top:3em;text-align:center;"></div>
                <script>jQuery("#qrcode").qrcode("{{ TICKET.qrCodeContent|raw }}");</script>
            {% endif %}
            <p style="text-align:center;">{{ TICKET.public_ticket_number }}</p>

        {%- endif -%}
        {% endautoescape %}{% endapply %}'];
    }

    public function getDefaultTemplate() {
        $template = $this->getTicketTemplate_0();
        return $template["wcTicketDesignerTemplateTest"];
    }
}
?>
