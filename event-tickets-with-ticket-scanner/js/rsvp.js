/**
 * Event Tickets — RSVP registration submit (free 3.5.0 R1).
 * Vanilla JS, no dependencies. Reads window.SASO_ET_RSVP = { ajaxUrl,
 * action, i18n }. Posts a_sngmbh=rsvpSubmit through the free public
 * frontend endpoint; success replaces the form with the confirmation,
 * errors show inline (validation / rate limit messages come from the
 * server). Mirrors the premium shop submit (js/shop.js) minus every
 * payment step — an RSVP registration never redirects anywhere.
 */
(function () {
	'use strict';

	/**
	 * Build the URL-encoded submit params of one form. Pure function so
	 * the payload contract is testable without a DOM: qty[123] becomes
	 * data[qty][123] (TWO bracket groups — PHP only nests separate
	 * groups, a single data[qty[123]] group would arrive as the flat
	 * key 'qty[123]'), every other field rides data[<name>], and the
	 * event id from the wrapper lands in data[list_id].
	 */
	function rsvpBuildParams(fd, listId, cfg) {
		var params = new URLSearchParams();
		params.append('action', cfg.action);
		params.append('a_sngmbh', 'rsvpSubmit');
		// Top-level like the shop submit (js/shop.js): the executeFrontend
		// gate reads the nonce via getRequestPara('nonce') BEFORE any
		// handler runs — without it every RSVP submit gets a 403.
		params.append('nonce', (cfg && cfg.nonce) || '');
		fd.forEach(function (v, k) {
			var qty = /^qty\[(\d+)\]$/.exec(k);
			params.append(qty ? 'data[qty][' + qty[1] + ']' : 'data[' + k + ']', v);
		});
		params.append('data[list_id]', listId || '');
		return params;
	}

	function init(root) {
		var forms = (root || document).querySelectorAll('.et-rsvp__form');
		forms.forEach(function (form) {
			if (form.dataset.etRsvpBound) return;
			form.dataset.etRsvpBound = '1';
			form.addEventListener('submit', function (e) {
				e.preventDefault();
				var wrap = form.closest('.et-rsvp');
				var msg = wrap ? wrap.querySelector('.et-rsvp__msg') : null;
				var btn = form.querySelector('.et-rsvp__submit');
				if (!msg || !window.SASO_ET_RSVP || !window.SASO_ET_RSVP.ajaxUrl) return;

				msg.className = 'et-rsvp__msg';
				msg.textContent = '';
				if (btn) btn.disabled = true;

				var params = rsvpBuildParams(new FormData(form), wrap ? wrap.getAttribute('data-et-rsvp-list') : '', window.SASO_ET_RSVP);

				fetch(window.SASO_ET_RSVP.ajaxUrl, {
					method: 'POST',
					credentials: 'same-origin',
					headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
					body: params.toString()
				}).then(function (r) { return r.json(); }).then(function (res) {
					if (btn) btn.disabled = false;
					// R3: 'waitlisted' (the premium waiting-list answer) is a
					// terminal success exactly like 'complete' — the form
					// collapses, the queue confirmation shows.
					var i18n = window.SASO_ET_RSVP.i18n || {};
					var okStatus = (res && res.data && (res.data.status === 'validated' || res.data.status === 'complete' || res.data.status === 'waitlisted'));
					if (okStatus) {
						msg.className = 'et-rsvp__msg et-rsvp__msg--ok';
						msg.textContent = (res.data.msg)
							|| (res.data.status === 'waitlisted' ? (i18n.waitlist || i18n.thanks) : i18n.thanks)
							|| 'Thank you! Your registration has been received.';
						form.style.display = 'none';
					} else {
						msg.className = 'et-rsvp__msg et-rsvp__msg--err';
						msg.textContent = (res && res.data && res.data.msg)
							? String(res.data.msg).replace(/^#\d+[a-z]?\s*/, '')
							: (window.SASO_ET_RSVP.i18n && window.SASO_ET_RSVP.i18n.error)
								|| 'The registration could not be submitted. Please try again.';
					}
				}).catch(function () {
					if (btn) btn.disabled = false;
					msg.className = 'et-rsvp__msg et-rsvp__msg--err';
					msg.textContent = (window.SASO_ET_RSVP.i18n && window.SASO_ET_RSVP.i18n.error)
						|| 'The registration could not be submitted. Please try again.';
				});
			});
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', function () { init(document); });
	} else {
		init(document);
	}
})();
