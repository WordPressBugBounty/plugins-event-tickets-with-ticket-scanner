<?php
if (!defined('ABSPATH')) exit; // direct access protection
include_once(plugin_dir_path(__FILE__)."init_file.php");
/**
 * RSVP registration mode (free 3.5.0 R1, plan 2026-11-13 "RSVP-Welle"):
 * an EVENT (ticket list) can switch from ticket sales to free visitor
 * registration ("Anmeldung"). The mode, the capacity and the registration
 * types are settings ON the event — NO new post type:
 *
 *  - mode:      list meta event_mode = 'rsvp' ('sales'/absent = default),
 *               edited in the list dialog next to "Show in shop catalog"
 *  - capacity:  the EXISTING list meta max_tickets (overall pool) plus
 *               each ticket product's own contingent (max_tickets) —
 *               the same two knobs the shop kasse already enforces
 *  - types:     the list's ticket products BECOME the registration types
 *               (Mitglied/Gast/…) — ~70% reuse of the direct-sales infra,
 *               the payment leg is simply never entered (R2 wires the
 *               ticket generation, R3 the premium extras).
 *
 * Rendering: the built-in base form is FREE (BEM et-rsvp__, mirrors the
 * premium shop kasse minus payment: type table with seat qty inputs,
 * buyer row, DSGVO consent row patterned after the shop's #9811p gate,
 * honeypot, submit). The PRESENTATION region (event head, capacity
 * banner, type table) can be taken over by an admin-authored Twig
 * template through the shop-template engine surface 'rsvp_form'
 * (option shopTemplateRsvpForm, premium) — the form scaffolding
 * (buyer/consent/honeypot/submit) stays PHP-built so the rsvp.js AJAX
 * contract cannot be broken by template code, exactly like the shop
 * page template.
 *
 * Submission: public AJAX a_sngmbh=rsvpSubmit through the free frontend
 * dispatcher (sasoEventtickets_Frontend::executeJSON). Guards mirror
 * the shop submit (honeypot, IP rate limit, strict validation) with the
 * RSVP error-code range #9501–#9513. NO order is created and NO payment
 * provider is touched by the VALIDATION — the
 * 'saso_eventtickets_rsvp_complete_registration' filter is the seam
 * where this class itself hooks in as the R2 owner (ticket generation
 * without payment); the validated-only answer stays as the fallback
 * when no listener is registered (version-mix safety net).
 *
 * R2 completion (plan Kernidee 3+4): every registrant gets REAL tickets
 * (QR + PDF + number) through the SAME internal-order engine the Kasse
 * uses (createInternalOrder) — only the payment leg never runs: the
 * order is created as a draft (no receipt: a receipt proves a PAID
 * sale), then stamped as an RSVP order (money zeroed, fees dropped,
 * status completed so the ticket pages/PDFs work exactly like a paid
 * direct sale's). Capacity is re-checked at the seam by the engine
 * itself (#9270/#9271 mapped back to the RSVP codes #9512/#9513 —
 * the TOCTOU window between validation and completion). The
 * registration row is persisted (rsvps table) BEFORE the confirmation
 * mail is sent; the mail carries the ticket links, the ticket PDFs
 * (≤10, like the shop delivery) and the ONE-TIME cancel link
 * (32-char token, emptied on use — the shop-storno pattern). Cancellation
 * runs through the same gated public frontend endpoint (rsvpCancel,
 * nonce-checked by executeFrontend_a) and reuses the direct-sales
 * storno: the order goes to 'cancelled' (frees the seats back to the
 * pool, strips the ticket pages via isInternalOrderRedeemable).
 *
 * Admin integration (plan Kernidee 5): manual registration (addRsvp
 * admin action — same completion core minus the public guards) and the
 * RSVP: filter of the ticket overview (registered / came / not came).
 *
 * R3 premium seams (license-gated #9801p in the premium plugin — this
 * class stays the mechanics owner, the POLICY belongs to the premium
 * listeners; without premium every seam below keeps the built-in
 * behavior byte-identical):
 *  - 'rsvp_waitlist_available' (filter): sold-out registrations may
 *    join a waiting list (rows with status 'waitlisted', no order);
 *    the form shows the waitlist mode instead of "fully booked".
 *  - 'rsvp_capacity_exceeded' (filter): #9512/#9513 answers may be
 *    replaced with a waiting-list enrollment (array return).
 *  - 'rsvp_places_released' (action): fired after a REAL seat release
 *    (successful storno, $stornoOk) — the premium listener promotes
 *    waiting-list rows through promoteWaitlistedRegistration().
 *  - 'rsvp_custom_fields_html' (filter): custom form fields between
 *    the type table and the buyer row (premium field definitions).
 *  - 'rsvp_submission_payload' (filter): validated custom fields ride
 *    the payload as 'custom_fields' and are stored with the row.
 *  - 'rsvp_type_availability' (filter): per-type RSVP capacity below
 *    the sales contingent (premium caps).
 */
class sasoEventtickets_Rsvp {
	/** List meta key holding the event mode ('sales'|'rsvp'). */
	public const META_KEY = 'event_mode';

	/** Default mode: ticket sales (existing behavior, byte-identical). */
	public const MODE_SALES = 'sales';

	/** Registration mode: free visitor signup instead of sales. */
	public const MODE_RSVP = 'rsvp';

	/** Seat limits per submission — same corridor as the shop qty rules. */
	public const MAX_SEATS_PER_TYPE = 10;
	public const MAX_SEATS_PER_SUBMISSION = 20;

	/** RSVP row states (rsvps.status). */
	public const STATUS_REGISTERED = 'registered';
	public const STATUS_WAITLISTED = 'waitlisted';
	public const STATUS_CANCELLED = 'cancelled';

	/**
	 * One-time cancel token: 32 hex chars (random_bytes(16), the
	 * CWE-338 pattern). The token IS the capability of the mail link —
	 * emptied in the same write that flips the status, so a second use
	 * of the link cannot cancel anything.
	 */
	public const CANCEL_TOKEN_HEXLEN = 32;

	/** Public query param of the cancel link in the confirmation mail. */
	public const CANCEL_QUERY_PARAM = 'et_rsvp_cancel';

	private $MAIN;

	public static function Instance($main = null) {
		static $inst = null;
		if ($inst === null) {
			$inst = new self($main);
		}
		return $inst;
	}

	public function __construct($main = null) {
		if ($main == null) {
			global $sasoEventtickets;
			$this->MAIN = $sasoEventtickets;
		} else {
			$this->MAIN = $main;
		}
		// R2 (3.5.0): this class is the owner of its own completion seam —
		// the listener is registered by the FIRST construction (the singleton
		// guarantees the form render / the submit dispatch construct it before
		// submitRegistration runs). Premium or other surfaces can hook in
		// AFTER (priority > 10) to enrich the completion, but the fallback
		// 'validated' answer only survives when no listener exists at all.
		add_filter($this->MAIN->_add_filter_prefix . 'rsvp_complete_registration', [$this, 'completeRegistration'], 10, 2);
	}

	/**
	 * Mode of a list row (decoded meta). Absent key or anything unknown
	 * is sales — an RSVP form must never appear for a list that was not
	 * explicitly switched.
	 */
	public function eventModeOfListObj(array $listObj): string {
		$meta = !empty($listObj['meta']) ? json_decode((string)$listObj['meta'], true) : [];
		$mode = is_array($meta) ? trim((string)($meta[self::META_KEY] ?? '')) : '';
		return ($mode === self::MODE_RSVP) ? self::MODE_RSVP : self::MODE_SALES;
	}

	public function isRsvpList(int $list_id): bool {
		if ($list_id < 1) return false;
		try {
			$listObj = $this->MAIN->getAdmin()->getList(['id' => $list_id]);
		} catch (Exception $e) {
			return false;
		}
		return $this->eventModeOfListObj($listObj) === self::MODE_RSVP;
	}

	/**
	 * The RSVP context of one event: event head (list meta), overall
	 * capacity (list meta max_tickets) and the registration types (the
	 * list's active event-type products with the shop's availability
	 * math: type contingent capped by the shared overall pool). null =
	 * unknown/inactive list or no registration types (nothing to render,
	 * same contract as the premium buildShopHtml).
	 *
	 * Availability scalars mirror the shop section payload 1:1
	 * (-1 = unlimited) so the rsvp_form template variables and the shop
	 * templates read the same way.
	 */
	public function buildRsvpContext(int $list_id): ?array {
		if ($list_id < 1) return null;
		try {
			$listObj = $this->MAIN->getAdmin()->getList(['id' => $list_id]);
		} catch (Exception $e) {
			return null;
		}
		if (empty($listObj['aktiv'])) return null; // event over/archived

		$ret = $this->MAIN->getAdmin()->getTicketProducts(['list_id' => $list_id, 'aktiv' => 1]);
		$products = (is_array($ret) && isset($ret['products'])) ? $ret['products'] : [];

		// Overall capacity of the list: shared pool across ALL types
		// (the venue's seats). Same read as the shop section payload.
		$overallMeta = !empty($listObj['meta']) ? json_decode((string)$listObj['meta'], true) : [];
		$overallMax = (is_array($overallMeta) && !empty($overallMeta['max_tickets'])) ? intval($overallMeta['max_tickets']) : 0;
		$overallAvail = -1; // -1 = no overall limit
		if ($overallMax > 0) {
			$overallSold = 0;
			if (method_exists($this->MAIN->getAdmin(), 'getSoldTicketCountsForList')) {
				$overallSold = array_sum($this->MAIN->getAdmin()->getSoldTicketCountsForList($list_id));
			}
			$overallAvail = max(0, $overallMax - $overallSold);
		}

		$types = [];
		foreach ($products as $p) {
			// registration types are the event-type products; fees and
			// add-on products are sales concepts and stay off the form
			if (sasoEventtickets_AdminSettings::normalizeProductType($p['product_type'] ?? 'event') !== 'event') continue;
			$maxT = isset($p['max_tickets']) ? intval($p['max_tickets']) : 0;
			$soldT = isset($p['sold']) ? intval($p['sold']) : 0;
			$available = ($maxT > 0) ? max(0, $maxT - $soldT) : -1; // -1 = unlimited
			if ($overallAvail === 0) $available = 0;
			elseif ($overallAvail > 0 && $available > $overallAvail) $available = $overallAvail;
			// R3 premium seam: a listener may cap this type below the
			// sales contingent (RSVP-specific per-type capacity,
			// license-gated #9801p there). The default answer keeps the
			// shop math untouched (-1 = unlimited stays -1).
			$available = intval(apply_filters($this->MAIN->_add_filter_prefix . 'rsvp_type_availability', $available, [
				'list_id' => intval($listObj['id']),
				'product_id' => intval($p['id']),
				'max' => $maxT,
				'sold' => $soldT,
			]));
			$types[] = [
				'id' => intval($p['id']),
				'name' => (string)$p['name'],
				'description' => (string)($p['meta_obj']['description'] ?? ''),
				'max' => $maxT,
				'sold' => $soldT,
				'available' => $available,
				'sold_out' => ($available === 0),
			];
		}
		if (count($types) == 0) return null;

		return [
			'list_id' => intval($listObj['id']),
			'name' => (string)$listObj['name'],
			'meta' => is_array($overallMeta) ? $overallMeta : [],
			'overall' => [
				'limit_set' => ($overallMax > 0),
				'max' => $overallMax,
				'available' => $overallAvail,
				'sold_out' => ($overallMax > 0 && $overallAvail === 0),
			],
			'types' => $types,
			'consent_required' => $this->consentRequired(),
			// R3 premium seam: a listener (license-gated #9801p) answers
			// whether sold-out registrations join a waiting list — the
			// form then stays open for waitlist requests. false keeps
			// the built-in "fully booked" behavior.
			'waitlist' => boolval(apply_filters($this->MAIN->_add_filter_prefix . 'rsvp_waitlist_available', false, intval($listObj['id']))),
		];
	}

	/**
	 * DSGVO consent gate — the free twin of the shop's #9811p gate
	 * (premium 1.9.3): default ON, organizers with their own consent
	 * solution switch the option off. Rejection code #9511.
	 */
	public function consentRequired(): bool {
		return $this->MAIN->getOptions()->isOptionCheckboxActive('rsvpConsentRequired');
	}

	/**
	 * The RSVP registration form for one event (free base rendering,
	 * premium template override on the presentation region). '' when
	 * there is nothing to register (unknown list / no types).
	 */
	public function renderRsvpFormHtml(int $list_id): string {
		$ctx = $this->buildRsvpContext($list_id);
		if ($ctx === null) return '';
		$this->enqueueRsvpAssets();

		// Template override (rsvp_form surface): takes over ONLY the
		// presentation region — event head, capacity banner, type table.
		// null (no engine / no template) keeps the built-in base form;
		// a render error also degrades to null (a registration face must
		// never disappear — unlike the catalog faces, which degrade '').
		$templated = null;
		try {
			$templated = $this->MAIN->getShopTemplatesHandler()->renderRsvpForm($this->buildTemplatePayload($ctx));
		} catch (\Throwable $e) {
			error_log('[eventtickets] rsvp form template render failed, falling back to built-in: ' . $e->getMessage());
			$templated = null;
		}

		$out = '<div class="et-rsvp" data-et-rsvp-list="' . intval($list_id) . '">';
		if (is_string($templated)) {
			$out .= '<form class="et-rsvp__form" autocomplete="on">';
			$out .= $templated;
			$out .= $this->customFieldsRowHtml(intval($list_id));
			$out .= $this->buyerRowHtml();
			$out .= $this->honeypotRowHtml();
			$out .= $this->submitRowHtml();
			$out .= '</form><div class="et-rsvp__msg" aria-live="polite"></div>';
			$out .= '<style>' . $this->rsvpSectionStyle() . '</style>';
			$out .= '</div>';
			return $out;
		}

		// built-in base form (free default; same scalars as the payload)
		$out .= $this->renderEventHeadHtml($ctx);
		$overall = $ctx['overall'];
		$waitlist = !empty($ctx['waitlist']);
		if ($overall['limit_set']) {
			if ($overall['sold_out']) {
				$out .= '<p class="et-rsvp__overall et-rsvp__overall--full">' . ($waitlist
					? esc_html__('Fully booked — registrations join the waiting list', 'event-tickets-with-ticket-scanner')
					: esc_html__('Fully booked', 'event-tickets-with-ticket-scanner')) . '</p>';
			} else {
				$out .= '<p class="et-rsvp__overall">'
					/* translators: 1: number of places still available, 2: total number of places */
					. esc_html(sprintf(_n('%1$d of %2$d place still available in total', '%1$d of %2$d places still available in total', $overall['available'], 'event-tickets-with-ticket-scanner'), $overall['available'], $overall['max']))
					. '</p>';
			}
		}
		$out .= '<form class="et-rsvp__form" autocomplete="on">';
		$out .= '<table class="et-rsvp__table"><thead><tr>'
			. '<th class="et-rsvp__th-name">' . esc_html__('Registration type', 'event-tickets-with-ticket-scanner') . '</th>'
			. '<th class="et-rsvp__th-qty">' . esc_html__('Places', 'event-tickets-with-ticket-scanner') . '</th>'
			. '</tr></thead><tbody>';
		foreach ($ctx['types'] as $t) {
			$qtyInput = $this->typeQtyInputHtml($t, $waitlist);
			$availNote = $this->typeAvailNoteHtml($t, $waitlist);
			$out .= '<tr class="et-rsvp__row' . ($t['sold_out'] && !$waitlist ? ' et-rsvp__row--full' : '') . '">'
				. '<td class="et-rsvp__name">' . esc_html($t['name'])
				. (!empty($t['description']) ? '<div class="et-rsvp__desc">' . wp_kses_post($t['description']) . '</div>' : '')
				. $availNote
				. '</td>'
				. '<td class="et-rsvp__qtycell">' . $qtyInput . '</td>'
				. '</tr>';
		}
		$out .= '</tbody></table>';
		$out .= $this->customFieldsRowHtml(intval($list_id));
		$out .= $this->buyerRowHtml();
		$out .= $this->honeypotRowHtml();
		$out .= $this->submitRowHtml();
		$out .= '</form><div class="et-rsvp__msg" aria-live="polite"></div>';
		$out .= '<style>' . $this->rsvpSectionStyle() . '</style>';
		$out .= '</div>';
		return $out;
	}

	/**
	 * Event head of the base form: event name + the list-meta date/time/
	 * location line, human-readable like the event detail page renders
	 * it (same shopFormattedEventMeta contract).
	 */
	private function renderEventHeadHtml(array $ctx): string {
		$out = '<p class="et-rsvp__event"><span class="et-rsvp__event-name">' . esc_html($ctx['name']) . '</span>';
		$fmt = $this->MAIN->getShopTemplatesHandler()->shopFormattedEventMeta($ctx['meta']);
		$bits = [];
		$rawDate = trim((string)($ctx['meta']['event_start_date'] ?? ''));
		$rawTime = trim((string)($ctx['meta']['event_start_time'] ?? ''));
		$rawLocation = trim((string)($ctx['meta']['event_location'] ?? ''));
		if ($rawDate != '') {
			$bits[] = ($fmt['event_start_date_human'] ?? '') != '' ? $fmt['event_start_date_human'] : $rawDate;
		}
		if ($rawTime != '') {
			$bits[] = ($fmt['event_start_time_formatted'] ?? '') != '' ? $fmt['event_start_time_formatted'] : $rawTime;
		}
		if ($rawLocation != '') $bits[] = $rawLocation;
		if (count($bits) > 0) {
			$out .= ' — ' . esc_html(implode(' · ', $bits));
		}
		$out .= '</p>';
		return $out;
	}

	/**
	 * Seat qty input of one type — the shop qty contract (name qty[<id>],
	 * max capped at what is left, min(10, available) like the kasse rows,
	 * disabled when nothing is left). rsvp.js forwards it as data[qty][<id>].
	 * In waitlist mode (R3 premium seam) a SOLD-OUT type keeps an enabled
	 * input — the requested places become the waiting-list request (the
	 * #9512 capacity answer then goes through the waitlist seam).
	 */
	private function typeQtyInputHtml(array $t, bool $waitlist = false): string {
		if ($t['available'] === 0 && !$waitlist) {
			return '<input type="number" class="et-rsvp__qty" name="qty[' . intval($t['id']) . ']" value="0" min="0" max="0" inputmode="numeric" disabled>';
		}
		$max = ($t['available'] > 0) ? min(self::MAX_SEATS_PER_TYPE, $t['available']) : self::MAX_SEATS_PER_TYPE;
		return '<input type="number" class="et-rsvp__qty" name="qty[' . intval($t['id']) . ']" value="0" min="0" max="' . intval($max) . '" inputmode="numeric">';
	}

	private function typeAvailNoteHtml(array $t, bool $waitlist = false): string {
		if ($t['available'] === 0) {
			return '<div class="et-rsvp__full">' . ($waitlist
				? esc_html__('Fully booked — your request joins the waiting list', 'event-tickets-with-ticket-scanner')
				: esc_html__('Fully booked', 'event-tickets-with-ticket-scanner')) . '</div>';
		}
		if ($t['available'] > 0) {
			return '<div class="et-rsvp__avail">'
				/* translators: number of places still available for this registration type */
			. esc_html(sprintf(_n('%d place available', '%d places available', $t['available'], 'event-tickets-with-ticket-scanner'), $t['available']))
				. '</div>';
		}
		return '';
	}

	/** Buyer row (name + email) — identical in both render paths (form contract, mirrors the shop buyer row). */
	private function buyerRowHtml(): string {
		return '<p class="et-rsvp__buyer">'
			. '<input type="text" class="et-rsvp__name" name="name" placeholder="' . esc_attr__('Your name', 'event-tickets-with-ticket-scanner') . '" maxlength="255" required>'
			. '<input type="email" class="et-rsvp__email" name="email" placeholder="' . esc_attr__('Your email address', 'event-tickets-with-ticket-scanner') . '" maxlength="255" required>'
			. '</p>'
			. $this->consentRowHtml();
	}

	/**
	 * Consent row: checkbox for terms + privacy policy, patterned after
	 * the shop's #9811p gate (premium 1.9.3). Rendered only while the
	 * free consent gate is on; links the site's privacy policy page when
	 * one is set. name="consent" rides the normal form payload — rsvp.js
	 * forwards every field automatically.
	 */
	private function consentRowHtml(): string {
		if (!$this->consentRequired()) return '';
		$label = esc_html__('I accept the terms and the privacy policy', 'event-tickets-with-ticket-scanner');
		$privacyUrl = function_exists('get_privacy_policy_url') ? trim((string)get_privacy_policy_url()) : '';
		if ($privacyUrl !== '') {
			$label .= ' (<a href="' . esc_url($privacyUrl) . '" target="_blank" rel="noopener">' . esc_html__('Privacy policy', 'event-tickets-with-ticket-scanner') . '</a>)';
		}
		return '<p class="et-rsvp__consent"><label><input type="checkbox" name="consent" value="1" required> ' . $label . '</label></p>';
	}

	/** Honeypot row — hidden field a human never fills (mirrors the shop). */
	private function honeypotRowHtml(): string {
		return '<p class="et-rsvp__hp" aria-hidden="true"><label>' . esc_html__('Leave this field empty', 'event-tickets-with-ticket-scanner') . '<input type="text" name="hp" value="" tabindex="-1" autocomplete="off"></label></p>';
	}

	/**
	 * R3 premium seam: custom registration fields (premium field
	 * definitions, license-gated #9801p there). A listener returns the
	 * field rows' HTML — inputs named <key> ride the form payload
	 * automatically (rsvp.js forwards every field). '' (the default)
	 * keeps the free form untouched. Rendered in BOTH form paths
	 * between the type table and the buyer row (form contract).
	 */
	private function customFieldsRowHtml(int $list_id): string {
		$html = apply_filters($this->MAIN->_add_filter_prefix . 'rsvp_custom_fields_html', '', intval($list_id));
		return is_string($html) ? $html : '';
	}

	private function submitRowHtml(): string {
		return '<p class="et-rsvp__submitrow"><button type="submit" class="et-rsvp__submit">' . esc_html__('Register', 'event-tickets-with-ticket-scanner') . '</button></p>';
	}

	/** The form's inline styles — shared by both render paths (mirrors the shop section style). */
	private function rsvpSectionStyle(): string {
		return '.et-rsvp{max-width:560px;font:inherit}'
			. '.et-rsvp__event{font-weight:600;margin:0 0 6px}'
			. '.et-rsvp__table{width:100%;border-collapse:collapse;margin-bottom:12px}'
			. '.et-rsvp__table th,.et-rsvp__table td{padding:8px 6px;border-bottom:1px solid #e2e2e2;text-align:left;vertical-align:top}'
			. '.et-rsvp__th-qty,.et-rsvp__qtycell{text-align:right}.et-rsvp__qty{width:70px}'
			. '.et-rsvp__desc{color:#666;font-size:0.9em;margin-top:2px}'
			. '.et-rsvp__buyer{display:flex;gap:8px;flex-wrap:wrap}.et-rsvp__buyer input{flex:1;min-width:200px}'
			. '.et-rsvp__full{color:#b32d2e;font-weight:600}.et-rsvp__avail{color:#666;font-size:.92em}'
			. '.et-rsvp__overall{color:#666;font-size:.92em}.et-rsvp__overall--full{color:#b32d2e;font-weight:600}'
			. '.et-rsvp__row--full .et-rsvp__name{opacity:.55}'
			. '.et-rsvp__hp{position:absolute;left:-9999px;height:0;overflow:hidden}'
			. '.et-rsvp__submit{cursor:pointer}.et-rsvp__msg{margin-top:10px}'
			. '.et-rsvp__msg--err{color:#b32d2e}.et-rsvp__msg--ok{color:#1a7f37}';
	}

	/**
	 * Submit script + endpoint config — idempotent. The inline object is
	 * the whole rsvp.js contract (ajaxUrl, action, i18n).
	 */
	public function enqueueRsvpAssets(): void {
		wp_enqueue_script('saso-et-rsvp', plugins_url('js/rsvp.js', __FILE__), [], $this->MAIN->getPluginVersion(), true);
		wp_add_inline_script('saso-et-rsvp', 'window.SASO_ET_RSVP = ' . wp_json_encode([
			'ajaxUrl' => admin_url('admin-ajax.php'),
			'action' => $this->MAIN->getPrefix() . '_executeFrontend',
			// The 3.4.2 security gate on _executeFrontend rejects every
			// submit without a valid nonce (403 "Security check failed") —
			// the RSVP form has to send the same nonce the shop sends.
			'nonce' => wp_create_nonce($this->MAIN->_js_nonce),
			'i18n' => [
				'thanks' => __('Thank you! Your registration has been received. Please check your email inbox.', 'event-tickets-with-ticket-scanner'),
				'error' => __('The registration could not be submitted. Please try again.', 'event-tickets-with-ticket-scanner'),
				// R3: fallback text for status 'waitlisted' answers (the
				// server answer normally carries its own msg)
				'waitlist' => __('You are on the waiting list. We will email you as soon as places become free.', 'event-tickets-with-ticket-scanner'),
			],
		]) . ';', 'before');
	}

	/**
	 * The payload for the rsvp_form template surface — documented
	 * variable shape (see the shopTemplateRsvpForm option desc):
	 * list{id,name,name_html}, event{bits,line_html,location,start_date,
	 * start_time,date_formatted,time}, overall{limit_set,max,available,
	 * sold_out,text_html}, types[]{id,name,description,description_html,
	 * max,sold,available,sold_out,qty,qty_max,qty_input,avail_note,
	 * row_class}, consent_required. Buyer/consent/honeypot/submit stay
	 * PHP-built (form contract) — only the flag is exposed.
	 */
	public function buildTemplatePayload(array $ctx): array {
		$fmt = $this->MAIN->getShopTemplatesHandler()->shopFormattedEventMeta($ctx['meta']);
		$bits = [];
		$rawDate = trim((string)($ctx['meta']['event_start_date'] ?? ''));
		$rawTime = trim((string)($ctx['meta']['event_start_time'] ?? ''));
		$rawLocation = trim((string)($ctx['meta']['event_location'] ?? ''));
		if ($rawDate != '') $bits[] = ($fmt['event_start_date_human'] ?? '') != '' ? $fmt['event_start_date_human'] : $rawDate;
		if ($rawTime != '') $bits[] = ($fmt['event_start_time_formatted'] ?? '') != '' ? $fmt['event_start_time_formatted'] : $rawTime;
		if ($rawLocation != '') $bits[] = $rawLocation;

		$overall = $ctx['overall'];
		$waitlist = !empty($ctx['waitlist']);
		if (!$overall['limit_set']) {
			$overallText = '';
		} elseif ($overall['sold_out']) {
			$overallText = $waitlist
				? esc_html__('Fully booked — registrations join the waiting list', 'event-tickets-with-ticket-scanner')
				: esc_html__('Fully booked', 'event-tickets-with-ticket-scanner');
		} else {
			/* translators: 1: number of places still available, 2: total number of places */
			$overallText = esc_html(sprintf(_n('%1$d of %2$d place still available in total', '%1$d of %2$d places still available in total', $overall['available'], 'event-tickets-with-ticket-scanner'), $overall['available'], $overall['max']));
		}

		$rows = [];
		foreach ($ctx['types'] as $t) {
			$rows[] = [
				'id' => intval($t['id']),
				'name' => (string)$t['name'],
				'description' => (string)$t['description'],
				'description_html' => !empty($t['description']) ? wp_kses_post($t['description']) : '',
				'max' => intval($t['max']),
				'sold' => intval($t['sold']),
				'available' => $t['available'],
				'sold_out' => !empty($t['sold_out']),
				'qty' => 0,
				'qty_max' => ($t['available'] > 0) ? min(self::MAX_SEATS_PER_TYPE, $t['available']) : self::MAX_SEATS_PER_TYPE,
				'qty_input' => $this->typeQtyInputHtml($t, $waitlist),
				'avail_note' => $this->typeAvailNoteHtml($t, $waitlist),
				'row_class' => 'et-rsvp__row' . (!empty($t['sold_out']) && !$waitlist ? ' et-rsvp__row--full' : ''),
			];
		}

		return [
			'list' => [
				'id' => intval($ctx['list_id']),
				'name' => (string)$ctx['name'],
				'name_html' => esc_html($ctx['name']),
			],
			'event' => [
				'bits' => $bits,
				'line_html' => esc_html(implode(' · ', $bits)),
				'location' => $rawLocation,
				'start_date' => $rawDate,
				'start_time' => $rawTime,
				'date_formatted' => ($fmt['event_start_date_human'] ?? '') != '' ? $fmt['event_start_date_human'] : $rawDate,
				'time' => ($fmt['event_start_time_formatted'] ?? '') != '' ? $fmt['event_start_time_formatted'] : $rawTime,
			],
			'overall' => [
				'limit_set' => (bool)$overall['limit_set'],
				'max' => intval($overall['max']),
				'available' => $overall['available'],
				'sold_out' => (bool)$overall['sold_out'],
				'text_html' => $overallText,
			],
			'types' => $rows,
			'consent_required' => (bool)$ctx['consent_required'],
			// R3 premium seam: waitlist mode of this event (false = the
			// built-in sold-out behavior) — template authors render the
			// queue state from it.
			'waitlist' => $waitlist,
		];
	}

	/**
	 * Public RSVP submission (a_sngmbh=rsvpSubmit through the free
	 * frontend dispatcher). Guards: honeypot, IP rate limit (10 per
	 * 10 min), strict validation against the event's types and capacity.
	 * NO order, NO payment in the validation itself — the completion seam
	 * 'saso_eventtickets_rsvp_complete_registration' is owned by this
	 * class since R2 (see completeRegistration); without any listener a
	 * validated submission still answers status 'validated' (the
	 * version-mix fallback). Error codes #9501–#9513.
	 */
	public function submitRegistration($data): array {
		if (!empty($data['hp'])) throw new Exception("#9501 " . esc_html__("submission rejected", 'event-tickets-with-ticket-scanner'));

		$ip = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field($_SERVER['REMOTE_ADDR']) : '';
		$rlKey = 'saso_et_rsvp_rl_' . md5($ip);
		$rlCount = intval(get_transient($rlKey));
		if ($rlCount >= 10) throw new Exception("#9502 " . esc_html__("too many registrations from your address — please try again later", 'event-tickets-with-ticket-scanner'));
		set_transient($rlKey, $rlCount + 1, 10 * MINUTE_IN_SECONDS);

		try {
			$payload = $this->buildValidatedPayload($data, true);
		} catch (Exception $e) {
			// R3 premium seam: capacity-exhausted submissions (#9512 per
			// type / #9513 overall pool) may be answered with a
			// waiting-list enrollment by a listener — null keeps the
			// public error (byte-identical free behavior).
			$wl = $this->askWaitlistListener($e, $data, null);
			if (is_array($wl)) return $wl;
			throw $e;
		}
		// R3 premium seam: a listener (license-gated there) may enrich
		// the payload with VALIDATED custom registration fields (they
		// ride the payload as 'custom_fields' and are stored with the
		// row) — and may reject invalid input with its own #98xxp error
		// family BEFORE any ticket is generated.
		$payload = apply_filters($this->MAIN->_add_filter_prefix . 'rsvp_submission_payload', $payload, $data);
		// R2 seam: ticket generation without payment hooks here (return an
		// array to complete the registration — order_id/tickets land in the
		// response; null keeps the validated-only answer below).
		$completed = apply_filters($this->MAIN->_add_filter_prefix . 'rsvp_complete_registration', null, $payload);
		if (is_array($completed)) {
			// R3: a waiting-list answer (status 'waitlisted') is terminal —
			// it must not be merged into the completion shape.
			if (isset($completed['status']) && $completed['status'] === 'waitlisted') return $completed;
			return array_merge(['status' => 'complete', 'complete' => true, 'seats' => $payload['seats']], $completed);
		}
		return [
			'status' => 'validated',
			'complete' => false,
			'seats' => $payload['seats'],
			'msg' => __("Thank you! Your registration has been received. Please check your email inbox.", 'event-tickets-with-ticket-scanner'),
		];
	}

	/**
	 * R3 premium seam core: forward a #9512/#9513 capacity rejection to
	 * the 'rsvp_capacity_exceeded' filter (the premium waiting-list
	 * listener answers with an enrollment array). $data = the raw public
	 * input (validation phase), $payload = the validated payload (the
	 * engine TOCTOU phase). null = no listener took it.
	 */
	private function askWaitlistListener(Exception $e, array $data, ?array $payload): ?array {
		$msg = $e->getMessage();
		if (strpos($msg, '#9512') !== 0 && strpos($msg, '#9513') !== 0) return null;
		$ret = apply_filters($this->MAIN->_add_filter_prefix . 'rsvp_capacity_exceeded', null, [
			'code' => (strpos($msg, '#9513') === 0) ? '#9513' : '#9512',
			'data' => $data,
			'payload' => $payload,
		]);
		return is_array($ret) ? $ret : null;
	}

	/**
	 * Shared validation core of the public submission and the manual
	 * admin registration (R2): list + mode + buyer + type membership +
	 * per-type contingent + per-submission cap + overall pool, returning
	 * the completion payload. $requireConsent=false is the admin path —
	 * the operator who adds a registration by hand attests the consent.
	 * Error codes are the public #9501–#9513 family so both callers
	 * surface the same answers.
	 */
	private function buildValidatedPayload(array $data, bool $requireConsent): array {
		$list_id = isset($data['list_id']) ? intval($data['list_id']) : 0;
		if ($list_id < 1) throw new Exception("#9503 " . esc_html__("ticket list is missing", 'event-tickets-with-ticket-scanner'));

		$ctx = $this->buildRsvpContext($list_id);
		if ($ctx === null || !$this->isRsvpList($list_id)) throw new Exception("#9504 " . esc_html__("this event is not in registration mode", 'event-tickets-with-ticket-scanner'));

		$name = isset($data['name']) ? sanitize_text_field(substr((string)$data['name'], 0, 255)) : '';
		$email = isset($data['email']) ? sanitize_email((string)$data['email']) : '';
		if (mb_strlen($name) < 2) throw new Exception("#9505 " . esc_html__("please enter your name", 'event-tickets-with-ticket-scanner'));
		if (!is_email($email)) throw new Exception("#9506 " . esc_html__("please enter a valid email address", 'event-tickets-with-ticket-scanner'));
		// DSGVO consent gate — the free twin of the shop's #9811p gate:
		// a registration must not exist without the terms/privacy consent.
		$consentGiven = !empty($data['consent']) ? 1 : 0;
		if ($requireConsent && $this->consentRequired() && !$consentGiven) {
			throw new Exception("#9511 " . esc_html__("please accept the terms and privacy policy to continue", 'event-tickets-with-ticket-scanner'));
		}

		$typesById = [];
		foreach ($ctx['types'] as $t) $typesById[intval($t['id'])] = $t;

		$qtyIn = (isset($data['qty']) && is_array($data['qty'])) ? $data['qty'] : [];
		$lines = [];
		$totalSeats = 0;
		foreach ($qtyIn as $pid => $q) {
			$q = intval($q);
			if ($q < 1) continue;
			if (!isset($typesById[intval($pid)])) throw new Exception("#9510 " . esc_html__("this registration type does not belong to the event", 'event-tickets-with-ticket-scanner'));
			/* translators: %d: maximum number of places per registration type. */
			if ($q > self::MAX_SEATS_PER_TYPE) throw new Exception("#9507 " . sprintf(esc_html__("maximum %d places per registration type", 'event-tickets-with-ticket-scanner'), self::MAX_SEATS_PER_TYPE)); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- server-side constant, no user input in the message
			$totalSeats += $q;
			$lines[] = ['product_id' => intval($pid), 'qty' => $q];
		}
		if (count($lines) == 0) throw new Exception("#9508 " . esc_html__("please choose at least one place", 'event-tickets-with-ticket-scanner'));
		/* translators: %d: maximum number of places per registration. */
		if ($totalSeats > self::MAX_SEATS_PER_SUBMISSION) throw new Exception("#9509 " . sprintf(esc_html__("maximum %d places per registration", 'event-tickets-with-ticket-scanner'), self::MAX_SEATS_PER_SUBMISSION)); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- server-side constant, no user input in the message

		// overall capacity (the venue's shared pool) FIRST — the hard gate
		// the shop enforces via the internal-order engine (#9271); without
		// an order the RSVP path enforces it here (and the engine re-checks
		// it at the completion seam — the R2 TOCTOU answer). A full event
		// answers "fully booked" (#9513) before any per-type math — the
		// family order the engine error mapping answers with, too.
		if ($ctx['overall']['limit_set'] && $totalSeats > $ctx['overall']['available']) {
			throw new Exception("#9513 " . esc_html__("the event is fully booked", 'event-tickets-with-ticket-scanner'));
		}

		// per-type contingent — only reachable when the pool still has room
		foreach ($lines as $line) {
			$t = $typesById[$line['product_id']];
			if ($t['available'] !== -1 && $line['qty'] > $t['available']) {
				throw new Exception("#9512 " . esc_html__("not enough places left for this registration type", 'event-tickets-with-ticket-scanner'));
			}
		}

		return [
			'list_id' => $list_id,
			'name' => $name,
			'email' => $email,
			'lines' => $lines,
			'seats' => $totalSeats,
			'consent' => $consentGiven,
		];
	}

	// =====================================================================
	// R2 (3.5.0): completion — real tickets without a payment leg.
	// =====================================================================

	/**
	 * Listener of the 'saso_eventtickets_rsvp_complete_registration' seam
	 * (registered in the constructor since R2 — this class is the seam's
	 * owner). Generates the real tickets (QR + PDF + number) through the
	 * SAME internal-order engine the Kasse uses, persists the
	 * registration row BEFORE the confirmation mail is sent and returns
	 * the completion facts for the submit response.
	 */
	public function completeRegistration($ignored, array $payload): array {
		return $this->persistRegistration($payload, 'form');
	}

	/**
	 * Shared completion core of the public submission and the manual
	 * admin registration. Money never moves here: the order is created
	 * as a draft (a receipt proves a PAID sale — a registration is
	 * issued, not sold), then stamped into the RSVP shape (fees dropped,
	 * money zeroed, status completed) so the ticket pages, the PDFs, the
	 * scanner and the box office treat an RSVP ticket EXACTLY like a
	 * paid direct-sale ticket. Order of operations (plan Kernidee 4):
	 * tickets + registration row first, THEN the mail — a mail failure
	 * must never lose a registration. $sendMail=false (manual admin add)
	 * cuts only the mail leg: the delivery_state stays 'issued' (tickets
	 * issued, not mailed) and the response carries the cancel link so
	 * the operator can hand it to the guest.
	 */
	private function persistRegistration(array $payload, string $source, bool $sendMail = true): array {
		$list_id = intval($payload['list_id'] ?? 0);
		$name = trim((string)($payload['name'] ?? ''));
		$email = trim((string)($payload['email'] ?? ''));
		$lines = (isset($payload['lines']) && is_array($payload['lines'])) ? $payload['lines'] : [];
		$seats = intval($payload['seats'] ?? 0);
		$consent = !empty($payload['consent']) ? 1 : 0;
		if ($list_id < 1 || $seats < 1 || count($lines) == 0) throw new Exception("#9514 " . esc_html__("incomplete registration payload", 'event-tickets-with-ticket-scanner'));

		// B8 (R1 review): the capacity gates ran at VALIDATION time; the
		// engine re-checks them AT THE SEAM, closing the TOCTOU window. A
		// race surfaces as the engine's own codes — mapped back into the
		// RSVP range so the visitor sees the same family of answers.
		// R3 premium seam: on the PUBLIC path a capacity answer goes
		// through the waiting-list listener instead of the error — the
		// order was NOT created yet, so the enrollment is side-effect free.
		try {
			[$order_id, $codeIds] = $this->createRsvpTicketOrder($list_id, $name, $email, $lines, $seats);
		} catch (Exception $e) {
			if ($source === 'form') {
				$wl = $this->askWaitlistListener($e, [], $payload);
				if (is_array($wl)) return $wl;
			}
			throw $e;
		}

		// Persist the registration row (and the one-time cancel token)
		// BEFORE any mail leaves the building.
		$token = bin2hex(random_bytes(16)); // CWE-338: CSPRNG, 128 bit
		$meta = [
			'source' => $source,
			'consent' => ($source === 'admin'
				? ['accepted' => $consent, 'time' => wp_date('Y-m-d H:i:s'), 'attested_by' => 'admin']
				: ['accepted' => $consent, 'time' => wp_date('Y-m-d H:i:s')]),
			'lines' => $lines,
		];
		// R3 premium seam: validated custom registration fields ride the
		// payload as 'custom_fields' (the premium listener contract —
		// stored verbatim with the registration row).
		if (isset($payload['custom_fields']) && is_array($payload['custom_fields'])) {
			$meta['custom_fields'] = $payload['custom_fields'];
		}
		if (!$sendMail) $meta['mail_suppressed'] = 1;
		$rsvp_id = $this->MAIN->getDB()->insert("rsvps", [
			"time" => wp_date('Y-m-d H:i:s'),
			"list_id" => $list_id,
			"order_id" => $order_id,
			"name" => $name,
			"email" => $email,
			"seats" => $seats,
			"status" => self::STATUS_REGISTERED,
			"cancel_token" => $token,
			"meta" => json_encode($meta),
		]);

		$ret = [
			'order_id' => $order_id,
			'tickets' => count($codeIds),
		];

		if ($sendMail) {
			// Confirmation mail (RSVP variant — no payment wording, no
			// receipt): ticket links + PDFs (≤10, the shop delivery
			// corridor) + the one-time cancel link. Best effort by
			// contract — the registration is already saved; a delivery
			// failure is logged, not thrown.
			$sent = $this->sendConfirmationMail(intval($rsvp_id), $codeIds, $this->buildCancelUrl($token));
			if ($sent) {
				$this->MAIN->getDB()->update("orders", [
					"delivery_state" => "sent",
					"sent_at" => wp_date('Y-m-d H:i:s'),
				], ["id" => $order_id]);
			}
			$ret['msg'] = __("Thank you! Your registration is confirmed — your tickets and the cancellation link are on their way to your email inbox.", 'event-tickets-with-ticket-scanner');
		} else {
			// mail suppressed (manual admin add): hand the cancel link to
			// the operator instead — the token works exactly the same.
			$ret['cancel_url'] = $this->buildCancelUrl($token);
			$ret['rsvp_id'] = intval($rsvp_id);
		}
		return $ret;
	}

	/**
	 * The order + ticket leg of the completion (R2's
	 * persistRegistration core, R3-extracted so the waiting-list
	 * promotion runs the SAME engine): createInternalOrder (the engine
	 * re-checks both capacity gates — the TOCTOU answer), then the RSVP
	 * stamps. Fees dropped, money zeroed, order completed WITHOUT the
	 * payment action. Engine capacity rejections leave nothing behind.
	 * @return array{0:int,1:int[]} [order_id, code_ids]
	 */
	private function createRsvpTicketOrder(int $list_id, string $name, string $email, array $lines, int $seats): array {
		try {
			$order = $this->MAIN->getAdmin()->createInternalOrder([
				'list_id' => $list_id,
				'products' => $lines,
				'confirm' => 0,
				'payment_note' => 'rsvp',
				'customer_name' => $name,
				'customer_email' => $email,
			]);
		} catch (Exception $e) {
			// Engine-Fehler auf die RSVP-Codes ummappen und die Meldung
			// escaped weitergeben (Plugin-Check-Regel
			// WordPress.Security.EscapeOutput.ExceptionNotEscaped verlangt einen
			// direkten Escaping-Aufruf im throw).
			$mappedError = $this->mapEngineCapacityError($e);
			throw new Exception(esc_html($mappedError->getMessage()));
		}
		$order_id = intval($order['order_id']);
		$codeIds = (isset($order['code_ids']) && is_array($order['code_ids'])) ? $order['code_ids'] : [];
		if ($order_id < 1 || count($codeIds) == 0) throw new Exception("#9515 " . esc_html__("ticket generation failed — please contact the organizer", 'event-tickets-with-ticket-scanner'));

		// RSVP stamp on the ORDER: drop the auto-added sales fees (money-only
		// lines never travel with a free registration), zero the money
		// snapshot (stats/exports must not count RSVP places as revenue) and
		// complete the order WITHOUT the payment action — no provider, no
		// receipt, no premium delivery mail: the RSVP confirmation below is
		// the only mail this order ever triggers.
		$rsvpMeta = $this->buildRsvpOrderMeta($order, $seats);
		$this->MAIN->getDB()->update("orders", [
			"status" => "completed",
			"delivery_state" => "issued",
			"meta" => json_encode($rsvpMeta),
		], ["id" => $order_id]);

		// RSVP stamp on the TICKETS: the internal-order meta snapshot must
		// match the real (completed) state and carry the rsvp flag — the
		// ticket overview's RSVP: filter and the CSV export read it.
		$this->stampCodesAsRsvp($codeIds);

		return [$order_id, $codeIds];
	}

	/**
	 * Engine error codes mapped back into the public RSVP range (the
	 * seam re-check is the R2 TOCTOU answer of R1 review B8): the type
	 * contingent #9270 → #9512, the overall pool #9271 → #9513, engine
	 * product rejections (#9255–#9259) → #9510. Everything else passes
	 * through untouched — a wrapped exception keeps the original as its
	 * previous so the log keeps the full story.
	 */
	private function mapEngineCapacityError(Exception $e): Exception {
		$msg = $e->getMessage();
		$map = [
			'#9270' => '#9512',
			'#9271' => '#9513',
			'#9255' => '#9510',
			'#9256' => '#9510',
			'#9257' => '#9510',
			'#9258' => '#9510',
			'#9259' => '#9510',
		];
		foreach ($map as $engineCode => $rsvpCode) {
			if (strpos($msg, $engineCode . ' ') === 0 || strpos($msg, $engineCode . ' ') !== false) {
				return new Exception($rsvpCode . ' ' . substr($msg, strlen($engineCode) + 1), 0, $e);
			}
		}
		return $e;
	}

	/**
	 * The RSVP flavor of an internal-order meta: the ticket-relevant
	 * lines (type + qty — fees dropped, a free registration never
	 * travels with sales fees), money zeroed (price_* = 0 so revenue
	 * stats and CSV exports count no RSVP place as income) and the rsvp
	 * marker the admin surfaces (ticket overview filter, CSV columns)
	 * and the premium mail template read.
	 */
	private function buildRsvpOrderMeta(array $order, int $seats): array {
		$lines = [];
		$sourceLines = (isset($order['lines']) && is_array($order['lines'])) ? $order['lines'] : [];
		foreach ($sourceLines as $l) {
			// fee lines (auto_add) have product_id 0 and no codes — drop
			if (empty($l['product_id'])) continue;
			$lines[] = [
				'product_id' => intval($l['product_id']),
				'name' => (string)($l['name'] ?? ''),
				'qty' => intval($l['qty'] ?? 1),
				'price' => '0.00',
				'price_cents' => 0,
			];
		}
		return [
			'rsvp' => 1,
			'seats' => $seats,
			'lines' => $lines,
			'price_total' => '0.00',
			'price_total_cents' => 0,
			'price_currency' => (string)($order['price_currency'] ?? ''),
		];
	}

	/**
	 * Stamp the generated tickets as RSVP tickets: refresh the
	 * internal-order snapshot (status completed + rsvp flag + zeroed
	 * price) on each code — created in the DRAFT state by
	 * createInternalOrder(confirm=0) and completed by the RSVP stamp
	 * one write later.
	 */
	private function stampCodesAsRsvp(array $codeIds): void {
		foreach ($codeIds as $cid) {
			try {
				$codeObj = $this->MAIN->getCore()->retrieveCodeById(intval($cid));
				if (!is_array($codeObj)) continue;
				$metaObj = $this->MAIN->getCore()->encodeMetaValuesAndFillObject($codeObj['meta'], $codeObj);
				if (!is_array($metaObj)) $metaObj = [];
				if (!is_array($metaObj['internal_order'] ?? null)) $metaObj['internal_order'] = [];
				$metaObj['internal_order']['status'] = 'completed';
				$metaObj['internal_order']['rsvp'] = 1;
				if (isset($metaObj['internal_order']['price_cents'])) $metaObj['internal_order']['price_cents'] = 0;
				if (isset($metaObj['internal_order']['price'])) $metaObj['internal_order']['price'] = '0.00';
				$this->MAIN->getCore()->saveMetaObject($codeObj, $metaObj);
			} catch (Exception $e) {
				// a single broken stamp must not kill the registration —
				// log and continue (the same best-effort contract as the
				// direct-sales storno loop)
				$this->MAIN->getAdmin()->logErrorToDB($e, null, 'rsvp stamp ticket #' . intval($cid));
			}
		}
	}

	/**
	 * Confirmation mail (the RSVP variant of the shop's ticket delivery):
	 * plain text by default (free), rendered through the
	 * 'saso_eventtickets_rsvp_mail_template' filter when a surface
	 * returns HTML (premium's mail_rsvp template). Attachments: the
	 * ticket PDFs (≤10, mailbox sanity — above that links only), links
	 * to the ticket pages (the ?pdf convention stays: each link opens
	 * the ticket, ?pdf appended returns the PDF). No payment wording, no
	 * receipt — nothing was sold.
	 */
	private function sendConfirmationMail(int $rsvpId, array $codeIds, string $cancelUrl): bool {
		$rsvp = $this->getRsvpById($rsvpId);
		if ($rsvp === null) return false;
		$email = sanitize_email((string)$rsvp['email']);
		if ($email === '') return false;

		$listObj = null;
		try { $listObj = $this->MAIN->getAdmin()->getList(['id' => intval($rsvp['list_id'])]); } catch (Exception $e) { /* event name falls back */ }
		$eventName = ($listObj !== null && isset($listObj['name'])) ? (string)$listObj['name'] : '';

		$ticketLinks = [];
		foreach ($codeIds as $cid) {
			try {
				$codeObj = $this->MAIN->getCore()->retrieveCodeById(intval($cid));
				$metaObj = $this->MAIN->getCore()->encodeMetaValuesAndFillObject($codeObj['meta'], $codeObj);
				$url = $this->MAIN->getCore()->getTicketURL($codeObj, $metaObj);
				if ($url) $ticketLinks[] = $url;
			} catch (Exception $e) {
				$this->MAIN->getAdmin()->logErrorToDB($e, null, 'rsvp confirmation ticket link');
			}
		}
		if (count($ticketLinks) == 0) return false;

		// ticket PDFs as attachments — the same engine the shop delivery
		// uses; best effort, a PDF failure must never swallow the mail
		$attachments = [];
		if (count($codeIds) <= 10) {
			if (!class_exists("sasoEventtickets_Ticket", false)) {
				global $sasoEventtickets;
				if ($sasoEventtickets) $sasoEventtickets->getTicketHandler();
			}
			if (class_exists("sasoEventtickets_Ticket", false)) {
				$ticketHandler = sasoEventtickets_Ticket::Instance($_SERVER["REQUEST_URI"] ?? '/');
				foreach ($codeIds as $cid) {
					try {
						$co = $this->MAIN->getCore()->retrieveCodeById(intval($cid));
						$ticketHandler->setCodeObj($co);
						$attachments[] = $ticketHandler->outputPDF("F");
					} catch (Exception $e) {
						$this->MAIN->getAdmin()->logErrorToDB($e, null, 'rsvp confirmation PDF attachment');
					}
				}
				$attachments = array_values(array_filter($attachments, function ($f) { return is_string($f) && $f !== '' && file_exists($f); }));
			}
		}

		$blogname = wp_specialchars_decode(get_option('blogname'), ENT_QUOTES);
		/* translators: %1$s = site name, %2$s = event title, %3$d = registration (order) number. */
		$subj = sprintf(__('[%1$s] Your ticket registration for %2$s (#%3$d)', 'event-tickets-with-ticket-scanner'), $blogname, ($eventName !== '' ? $eventName : __('your event', 'event-tickets-with-ticket-scanner')), intval($rsvp['order_id']));

		$vars = $this->rsvpMailTemplateVars($rsvp, $eventName, $ticketLinks, $cancelUrl);
		$htmlBody = apply_filters($this->MAIN->_add_filter_prefix . 'rsvp_mail_template', null, $vars);
		if (is_string($htmlBody) && trim($htmlBody) !== '') {
			return $this->wpMailHtml($email, $subj, $htmlBody, $attachments);
		}

		$linksTxt = '';
		foreach ($ticketLinks as $url) $linksTxt .= '  - ' . $url . "\n";
		/* translators: %1$s = visitor name, %2$s = event title, %3$d = registration (order) number, %4$d = number of places, %5$s = list of ticket links, %6$s = cancellation link. */
		$body = sprintf(
			__("Hello %1\$s,\n\nthank you! Your registration for %2\$s is confirmed.\n\nRegistration number: #%3\$d\nPlaces: %4\$d\n\nYour tickets (QR code + PDF) — please show them at the entrance:\n%5\$s\nEach link opens the ticket; add \"?pdf\" to the URL for the PDF version.\n\nCancel or change your registration (the link works once):\n%6\$s\n\nTo change the number of places, cancel the registration and register again on the event page.\n\nSee you at the event!", 'event-tickets-with-ticket-scanner'),
			(string)$rsvp['name'],
			($eventName !== '' ? $eventName : __('your event', 'event-tickets-with-ticket-scanner')),
			intval($rsvp['order_id']),
			intval($rsvp['seats']),
			$linksTxt,
			$cancelUrl
		);
		return wp_mail($email, $subj, $body, [], $attachments);
	}

	/** Template vars of the confirmation mail (documented in the premium option). */
	private function rsvpMailTemplateVars(array $rsvp, string $eventName, array $ticketLinks, string $cancelUrl): array {
		$lines = [];
		$meta = !empty($rsvp['meta']) ? json_decode((string)$rsvp['meta'], true) : [];
		if (is_array($meta) && isset($meta['lines']) && is_array($meta['lines'])) {
			foreach ($meta['lines'] as $l) {
				$lines[] = [
					'product_id' => isset($l['product_id']) ? intval($l['product_id']) : 0,
					'name' => isset($l['name']) ? (string)$l['name'] : '',
					'qty' => isset($l['qty']) ? intval($l['qty']) : 1,
				];
			}
		}
		return [
			'rsvp_id' => intval($rsvp['id'] ?? 0),
			'order_id' => intval($rsvp['order_id'] ?? 0),
			'event_name' => $eventName,
			'customer_name' => (string)($rsvp['name'] ?? ''),
			'customer_email' => (string)($rsvp['email'] ?? ''),
			'seats' => intval($rsvp['seats'] ?? 0),
			'lines' => $lines,
			'ticket_links' => $ticketLinks,
			'cancel_url' => $cancelUrl,
			'blog_name' => wp_specialchars_decode(get_option('blogname'), ENT_QUOTES),
			'site_url' => home_url('/'),
			// R3 premium seam: custom registration fields (premium) —
			// template authors may print them; empty array without.
			'custom_fields' => (is_array($meta) && isset($meta['custom_fields']) && is_array($meta['custom_fields'])) ? $meta['custom_fields'] : [],
		];
	}

	/** wp_mail with a temporary text/html content type (the shop's pattern). */
	private function wpMailHtml($to, $subj, $htmlBody, array $attachments = []) {
		$setHtml = function () { return 'text/html'; };
		add_filter('wp_mail_content_type', $setHtml);
		try {
			return wp_mail($to, $subj, $htmlBody, [], $attachments);
		} finally {
			remove_filter('wp_mail_content_type', $setHtml);
		}
	}

	/**
	 * Public cancellation (a_sngmbh=rsvpCancel through the same gated
	 * frontend dispatcher as the submission — executeFrontend_a checks
	 * the nonce). The token IS the capability: it is looked up while it
	 * is still attached to a LIVE row (registered or waitlisted) and
	 * emptied in the same guarded write that flips the status — a second
	 * request with the same mail link finds neither the token nor the
	 * live state (the one-time contract of plan Kernidee 3). A
	 * registered row goes through the EXISTING direct-sales storno:
	 * 'cancelled' frees the seats back to the pool
	 * (getSoldTicketCountsForList) and strips the ticket pages
	 * (isInternalOrderRedeemable refuses) — no payment provider is
	 * involved anywhere. A waitlisted row (R3 premium) simply leaves
	 * the queue — no order, no seats held, so the leave must NOT fire
	 * the places-released promotion.
	 */
	public function cancelRegistration($data): array {
		$token = isset($data['token']) ? strtolower(preg_replace('/[^a-fA-F0-9]/', '', (string)$data['token'])) : '';
		if (strlen($token) !== self::CANCEL_TOKEN_HEXLEN) throw new Exception("#9601 " . esc_html__("this cancellation link is not valid", 'event-tickets-with-ticket-scanner'));
		$rsvp = $this->getRsvpByToken($token);
		if ($rsvp === null) throw new Exception("#9601 " . esc_html__("this cancellation link is not valid", 'event-tickets-with-ticket-scanner'));
		$status = (string)$rsvp['status'];
		if ($status !== self::STATUS_REGISTERED && $status !== self::STATUS_WAITLISTED) throw new Exception("#9602 " . esc_html__("this registration is already cancelled", 'event-tickets-with-ticket-scanner'));
		$wasWaitlisted = ($status === self::STATUS_WAITLISTED);

		// one-time: the guard (status still the one we just read) makes
		// the flip itself the serialization point — a racing second
		// request gets 0 rows and surfaces #9602
		$changed = $this->MAIN->getDB()->update("rsvps", [
			"status" => self::STATUS_CANCELLED,
			"cancel_token" => null,
			"cancelled_at" => wp_date('Y-m-d H:i:s'),
		], ["id" => intval($rsvp['id']), "status" => $status]);
		if (!$changed) throw new Exception("#9602 " . esc_html__("this registration is already cancelled", 'event-tickets-with-ticket-scanner'));

		// free the seats and kill the tickets — the existing storno engine.
		// B-R6 (R2 review rider): the row flip and the engine are two steps
		// — when the engine fails (a DB anomaly; it is logged), the answer
		// must not claim the places were released.
		$stornoOk = true;
		if (!$wasWaitlisted && intval($rsvp['order_id']) > 0) {
			try {
				// The RSVP tickets were mailed to the visitor — they must be
				// voided, not released back into the pool (finding F-S1).
				$this->MAIN->getAdmin()->cancelInternalOrder(intval($rsvp['order_id']), false);
			} catch (Exception $e) {
				$stornoOk = false;
				$this->MAIN->getAdmin()->logErrorToDB($e, null, 'rsvp cancel order #' . intval($rsvp['order_id']));
			}
		}

		// R3 premium seam: REAL seats back in the pool — a listener
		// (license-gated #9801p there) moves waiting-list registrations
		// up (plan Kernidee: nachruecken bei Storno). Fired only when
		// the storno engine actually succeeded ($stornoOk) — never for
		// a waitlist leave (a queue slot holds no seat) and never for
		// a failed release (B-R6: no dishonest promotions).
		if (!$wasWaitlisted && $stornoOk) {
			do_action($this->MAIN->_do_action_prefix . 'rsvp_places_released', [
				'list_id' => intval($rsvp['list_id']),
				'freed_seats' => intval($rsvp['seats']),
				'rsvp_id' => intval($rsvp['id']),
				'order_id' => intval($rsvp['order_id']),
			]);
		}

		if ($wasWaitlisted) {
			return [
				'status' => 'cancelled',
				'msg' => __("You have been removed from the waiting list.", 'event-tickets-with-ticket-scanner'),
			];
		}
		return [
			'status' => 'cancelled',
			'msg' => $stornoOk
				? __("Your registration has been cancelled and the places were released. You can register again on the event page while places are available.", 'event-tickets-with-ticket-scanner')
				: __("Your registration was cancelled, but releasing the places failed. Please contact the organizer about your places and tickets.", 'event-tickets-with-ticket-scanner'),
		];
	}

	/**
	 * Manual registration by the organizer (admin AJAX a_sngmbh=addRsvp
	 * in the ticket overview — plan Kernidee 5): same validation core
	 * (mode, membership, contingent, pool) and the same completion
	 * engine, minus the public guards (honeypot / IP rate limit) and
	 * without the consent gate — the operator who registers a person
	 * by hand attests the consent. send_mail=0 suppresses the
	 * confirmation mail (the tickets still land in the overview).
	 */
	public function adminAddRsvp($data): array {
		$payload = $this->buildValidatedPayload($data, false);
		$sendMail = !isset($data['send_mail']) || !empty($data['send_mail']);
		$result = $this->persistRegistration($payload, 'admin', $sendMail);
		$result['msg'] = $sendMail
			? __("Registration added and the confirmation mail with the tickets was sent.", 'event-tickets-with-ticket-scanner')
			: __("Registration added. The tickets are in the ticket overview; no confirmation mail was sent.", 'event-tickets-with-ticket-scanner');
		return $result;
	}

	// =====================================================================
	// R3 (3.5.0): waiting-list promotion — the mechanics half of the
	// premium waiting list (the POLICY — who and when — lives in the
	// premium listener behind the #9801p license gate).
	// =====================================================================

	/**
	 * Promote ONE waiting-list row into a real registration: the same
	 * completion engine as a fresh submission (createRsvpTicketOrder
	 * re-checks both capacity gates — a stale queue request that no
	 * longer fits throws #9512/#9513 and the row simply stays
	 * waitlisted), then the guarded row flip (status 'waitlisted' →
	 * 'registered', order linked). The flip is the serialization point:
	 * a racing second promoter creates its order but loses the flip and
	 * rolls the order back through the storno engine — seats are never
	 * double-booked (the engine capacity math is the real safety net).
	 * The row keeps its one-time cancel token: the link that served as
	 * "leave the waiting list" before the promotion now cancels the
	 * CONFIRMED registration (mail wording covers both phases).
	 * Finally the confirmation mail (tickets + PDFs + cancel link) goes
	 * out — the same mail a fresh registrant gets.
	 * @return array completion facts (rsvp_id, order_id, tickets, msg)
	 */
	public function promoteWaitlistedRegistration(int $rsvpId): array {
		if ($rsvpId < 1) throw new Exception("#9516 " . esc_html__("unknown waiting-list entry", 'event-tickets-with-ticket-scanner'));
		$rsvp = $this->getRsvpById($rsvpId);
		if ($rsvp !== null && (string)$rsvp['status'] === self::STATUS_REGISTERED) {
			// a promoted row (or a plain registration) is never promotable
			// twice — answer the honest "already promoted" instead of the
			// generic "unknown entry"
			throw new Exception("#9603 " . esc_html__("this waiting-list entry was already promoted", 'event-tickets-with-ticket-scanner'));
		}
		if ($rsvp === null || (string)$rsvp['status'] !== self::STATUS_WAITLISTED) {
			throw new Exception("#9516 " . esc_html__("unknown waiting-list entry", 'event-tickets-with-ticket-scanner'));
		}
		$list_id = intval($rsvp['list_id']);
		$seats = intval($rsvp['seats']);
		$name = trim((string)$rsvp['name']);
		$email = trim((string)$rsvp['email']);
		$meta = !empty($rsvp['meta']) ? json_decode((string)$rsvp['meta'], true) : [];
		$lines = (is_array($meta) && isset($meta['lines']) && is_array($meta['lines'])) ? $meta['lines'] : [];
		if ($list_id < 1 || $seats < 1 || count($lines) == 0 || $name === '') {
			throw new Exception("#9514 " . esc_html__("incomplete registration payload", 'event-tickets-with-ticket-scanner'));
		}

		[$order_id, $codeIds] = $this->createRsvpTicketOrder($list_id, $name, $email, $lines, $seats);

		// guarded claim — exactly ONE promoter wins
		$changed = $this->MAIN->getDB()->update("rsvps", [
			"order_id" => $order_id,
			"status" => self::STATUS_REGISTERED,
		], ["id" => intval($rsvp['id']), "status" => self::STATUS_WAITLISTED]);
		if (!$changed) {
			// lost the race: give the just-created order back (seats
			// return to the pool, the other promoter's result stands)
			try {
				$this->MAIN->getAdmin()->cancelInternalOrder($order_id);
			} catch (Exception $e) {
				$this->MAIN->getAdmin()->logErrorToDB($e, null, 'rsvp waitlist promotion rollback #' . $order_id);
			}
			throw new Exception("#9603 " . esc_html__("this waiting-list entry was already promoted", 'event-tickets-with-ticket-scanner'));
		}

		// history marker (audit/export: when the queue answered)
		$meta = is_array($meta) ? $meta : [];
		$meta['promoted_at'] = wp_date('Y-m-d H:i:s');
		$this->MAIN->getDB()->update("rsvps", [
			"meta" => json_encode($meta),
		], ["id" => intval($rsvp['id'])]);

		// the confirmation mail — the same contract as a fresh
		// registration (tickets, PDFs, the one-time cancel link)
		$token = (string)$rsvp['cancel_token'];
		$sent = $this->sendConfirmationMail(intval($rsvp['id']), $codeIds, $this->buildCancelUrl($token));
		if ($sent) {
			$this->MAIN->getDB()->update("orders", [
				"delivery_state" => "sent",
				"sent_at" => wp_date('Y-m-d H:i:s'),
			], ["id" => $order_id]);
		}

		return [
			'rsvp_id' => intval($rsvp['id']),
			'order_id' => $order_id,
			'tickets' => count($codeIds),
			'msg' => __("A place became free — your registration is confirmed. Your tickets and the cancellation link are on their way to your email inbox.", 'event-tickets-with-ticket-scanner'),
		];
	}

	// ---------------------------------------------------------------------
	// small data access helpers (rsvps table)
	// ---------------------------------------------------------------------

	public function getRsvpByToken(string $token): ?array {
		if ($token === '') return null;
		$sql = "select * from " . $this->MAIN->getDB()->getTabelle("rsvps") . " where cancel_token = '" . esc_sql($token) . "'";
		$d = $this->MAIN->getDB()->_db_datenholen($sql);
		return (is_array($d) && count($d) > 0) ? $d[0] : null;
	}

	public function getRsvpById(int $rsvpId): ?array {
		if ($rsvpId < 1) return null;
		$sql = "select * from " . $this->MAIN->getDB()->getTabelle("rsvps") . " where id = " . intval($rsvpId);
		$d = $this->MAIN->getDB()->_db_datenholen($sql);
		return (is_array($d) && count($d) > 0) ? $d[0] : null;
	}

	/**
	 * RSVP registrations by order id (the CSV export of the ticket
	 * overview joins the registration facts onto the ticket rows).
	 * @return array<int, array> order_id => rsvp row
	 */
	public function getRsvpsByOrderIds(array $orderIds): array {
		$ids = [];
		foreach ($orderIds as $oid) {
			$oid = intval($oid);
			if ($oid > 0) $ids[] = $oid;
		}
		if (count($ids) == 0) return [];
		$sql = "select * from " . $this->MAIN->getDB()->getTabelle("rsvps") . " where order_id in (" . implode(',', array_unique($ids)) . ")";
		$rows = $this->MAIN->getDB()->_db_datenholen($sql);
		$map = [];
		foreach ((array)$rows as $r) {
			if (is_array($r)) $map[intval($r['order_id'])] = $r;
		}
		return $map;
	}

	/** The public one-time cancel link of the confirmation mail. */
	public function buildCancelUrl(string $token): string {
		$token = strtolower(preg_replace('/[^a-fA-F0-9]/', '', $token));
		if (strlen($token) !== self::CANCEL_TOKEN_HEXLEN) return '';
		return add_query_arg(self::CANCEL_QUERY_PARAM, $token, home_url('/'));
	}

	// ---------------------------------------------------------------------
	// public cancel page (the mail link's landing page)
	// ---------------------------------------------------------------------

	/**
	 * Landing page of the mail's cancel link (template_redirect): a
	 * self-contained shell (no theme dependencies — the box-office
	 * pattern) showing the registration state; the actual cancellation
	 * runs through the gated rsvpCancel endpoint (nonce + one-time
	 * token) so the link alone can never do a state change on a GET.
	 */
	public function maybeRenderCancelPage(): void {
		$token = isset($_GET[self::CANCEL_QUERY_PARAM]) ? strtolower(preg_replace('/[^a-fA-F0-9]/', '', (string)wp_unslash($_GET[self::CANCEL_QUERY_PARAM]))) : '';
		if ($token === '') return;
		$rsvp = (strlen($token) === self::CANCEL_TOKEN_HEXLEN) ? $this->getRsvpByToken($token) : null;

		$cancelled = ($rsvp !== null && (string)$rsvp['status'] === self::STATUS_CANCELLED);
		$invalid = ($rsvp === null);
		// R3: a waitlisted row shows the queue state — the button leaves
		// the waiting list instead of cancelling a registration.
		$waitlisted = ($rsvp !== null && (string)$rsvp['status'] === self::STATUS_WAITLISTED);
		$eventName = '';
		if ($rsvp !== null) {
			try {
				$listObj = $this->MAIN->getAdmin()->getList(['id' => intval($rsvp['list_id'])]);
				if (is_array($listObj) && isset($listObj['name'])) $eventName = (string)$listObj['name'];
			} catch (Exception $e) { /* name falls back */ }
		}

		$ajaxUrl = esc_url(admin_url('admin-ajax.php'));
		$nonce = esc_js(wp_create_nonce($this->MAIN->_js_nonce));
		$tokenJs = esc_js($token);
		$emailHint = ($rsvp !== null) ? esc_html((string)$rsvp['email']) : '';
		$seats = ($rsvp !== null) ? intval($rsvp['seats']) : 0;
		$orderNo = ($rsvp !== null) ? intval($rsvp['order_id']) : 0;

		$heading = $invalid ? __("Registration link", 'event-tickets-with-ticket-scanner')
			: ($cancelled ? __("Registration cancelled", 'event-tickets-with-ticket-scanner')
			: ($waitlisted ? __("On the waiting list", 'event-tickets-with-ticket-scanner')
			: __("Cancel your registration", 'event-tickets-with-ticket-scanner')));
		$intro = $invalid
			? __("This link is not valid — it may have been used already or the registration was cancelled earlier.", 'event-tickets-with-ticket-scanner')
			: ($cancelled
				? __("This registration is already cancelled. To register again, use the event page.", 'event-tickets-with-ticket-scanner')
				: ($waitlisted
					/* translators: %1$d = number of places the visitor waits for. */
					? sprintf(__('You are on the waiting list for this event with %1$d place(s). If places become free, your tickets arrive by email. Leaving the waiting list is immediate and works once.', 'event-tickets-with-ticket-scanner'), $seats)
					/* translators: %1$d = number of places, %2$d = registration (order) number. */
					: sprintf(__('You are registered with %1$d place(s) (order #%2$d). Cancelling releases the places immediately; the tickets become invalid.', 'event-tickets-with-ticket-scanner'), $seats, $orderNo)));
		$buttonLabel = $waitlisted
			? __("Remove me from the waiting list", 'event-tickets-with-ticket-scanner')
			: __("Cancel my registration now", 'event-tickets-with-ticket-scanner');

		status_header(200);
		nocache_headers();
		header('Content-Type: text/html; charset=utf-8');
		echo '<!DOCTYPE html><html lang="' . esc_attr(get_bloginfo('language')) . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>' . esc_html($heading) . '</title><style>';
		echo 'body{margin:0;font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif;background:#f3f4f6;color:#111827;display:flex;min-height:100vh;align-items:center;justify-content:center}main{background:#fff;border:1px solid #e5e7eb;border-radius:12px;max-width:480px;width:90%;padding:28px 26px;box-shadow:0 10px 30px rgba(0,0,0,.06)}h1{font-size:1.35rem;margin:0 0 12px}p{line-height:1.5;color:#374151;margin:0 0 18px}.et-rsvp-meta{font-size:.85rem;color:#6b7280;margin:0 0 16px}.et-rsvp-btn{display:inline-block;border:0;border-radius:8px;background:#b91c1c;color:#fff;font-size:1rem;font-weight:600;padding:12px 18px;cursor:pointer}.et-rsvp-btn:disabled{opacity:.6;cursor:default}.et-rsvp-msg{margin-top:14px;font-size:.95rem;min-height:1.2em}.et-rsvp-msg--ok{color:#15803d}.et-rsvp-msg--err{color:#b91c1c}';
		echo '</style></head><body><main>';
		echo '<h1>' . esc_html($heading) . '</h1>';
		/* translators: %d = number of places the visitor booked. */
		$placesText = sprintf(_n('%d place', '%d places', $seats, 'event-tickets-with-ticket-scanner'), $seats);
		if ($rsvp !== null) echo '<p class="et-rsvp-meta">' . esc_html(($eventName !== '' ? $eventName . ' · ' : '') . $emailHint . ' · ' . $placesText) . '</p>';
		echo '<p>' . esc_html($intro) . '</p>';
		if ($rsvp !== null && !$cancelled) {
			echo '<button type="button" class="et-rsvp-btn" id="et-rsvp-cancel">' . esc_html($buttonLabel) . '</button>';
			echo '<p class="et-rsvp-msg" id="et-rsvp-msg" role="status"></p>';
			echo '<script>(function(){var b=document.getElementById("et-rsvp-cancel"),m=document.getElementById("et-rsvp-msg");if(!b)return;b.addEventListener("click",function(){b.disabled=true;m.className="et-rsvp-msg";m.textContent="";var fd=new URLSearchParams();fd.append("action","' . esc_js($this->MAIN->getPrefix() . '_executeFrontend') . '");fd.append("a_sngmbh","rsvpCancel");fd.append("nonce","' . esc_js($nonce) . '");fd.append("data[token]","' . esc_js($tokenJs) . '");fetch("' . esc_url($ajaxUrl) . '",{method:"POST",credentials:"same-origin",headers:{"Content-Type":"application/x-www-form-urlencoded; charset=UTF-8"},body:fd.toString()}).then(function(r){return r.json()}).then(function(j){if(j&&j.data&&j.data.status==="cancelled"){m.className="et-rsvp-msg et-rsvp-msg--ok";m.textContent=j.data.msg||"";b.textContent=' . json_encode(__("Registration cancelled", 'event-tickets-with-ticket-scanner')) . ';}else{b.disabled=false;m.className="et-rsvp-msg et-rsvp-msg--err";m.textContent=(j&&j.data&&j.data.msg)?j.data.msg:' . json_encode(__("The cancellation failed — please try again.", 'event-tickets-with-ticket-scanner')) . ';}}).catch(function(){b.disabled=false;m.className="et-rsvp-msg et-rsvp-msg--err";m.textContent=' . json_encode(__("The cancellation failed — please try again.", 'event-tickets-with-ticket-scanner')) . ';});});})();</script>';
		}
		echo '</main></body></html>';
		exit;
	}
}
