function sasoEventtickets(_myAjaxVar, doNotInit) {

	// ── Central Style Injection ─────────────────────────────────────────
	// Ein einziger addStyleCode-Aufruf fuer alle dynamischen Inline-Styles.
	// Vorher: 4 verstreute $('<style>').text() Calls in den Render-Funktionen.
	// Saso 2026-08-13: 'es sollte nur ein style form in backend geben.'
	addStyleCode('.saso-context-suggestions{margin:15px 0 20px 0;}' +
				'.saso-ctx-card{background:#fff;border:1px solid #c3c4c7;border-left:4px solid #dba617;padding:14px 18px;margin-bottom:10px;border-radius:4px;box-shadow:0 1px 1px rgba(0,0,0,.04);}' +
				'.saso-ctx-body{display:flex;align-items:flex-start;gap:10px;margin-bottom:10px;}' +
				'.saso-ctx-icon{color:#dba617;font-size:22px;flex-shrink:0;margin-top:2px;}' +
				'.saso-ctx-text{flex:1;}' +
				'.saso-ctx-context{font-size:13px;color:#646970;margin-bottom:3px;}' +
				'.saso-ctx-question{font-size:14px;color:#1d2327;font-weight:500;}' +
				'.saso-ctx-buttons{display:flex;gap:8px;align-items:center;}' +
				'.saso-ctx-btn-dismiss{color:#646970!important;text-decoration:none!important;}');
	addStyleCode('.et-version-notices{margin:15px 0 20px 0;}' +
				'.et-vn-card{background:#fff;border:1px solid #c3c4c7;padding:16px 20px;margin-bottom:10px;border-radius:6px;box-shadow:0 1px 1px rgba(0,0,0,.04);}' +
				'.et-vn-body{display:flex;align-items:flex-start;gap:12px;}' +
				'.et-vn-icon{font-size:20px;flex-shrink:0;margin-top:1px;}' +
				'.et-vn-text{flex:1;}' +
				'.et-vn-title{font-size:14px;font-weight:600;color:#1d2327;margin-bottom:3px;}' +
				'.et-vn-msg{font-size:13px;color:#50575e;line-height:1.5;}' +
				'.et-vn-link{font-size:13px;margin-left:4px;}' +
				'.et-vn-dismiss{margin-top:10px;text-align:right;}' +
				'.et-vn-dismiss-btn{display:inline-block;padding:5px 14px;border:1px solid #c3c4c7;border-radius:5px;background:#f6f7f7;color:#1d2327!important;text-decoration:none!important;font-size:13px;line-height:1.6;cursor:pointer;}' +
				'.et-vn-dismiss-btn:hover{background:#fff;border-color:#8c8f94;}');
	addStyleCode('.saso-first-steps-card{background:#fff;border:1px solid #c3c4c7;border-left:4px solid #2271b1;padding:20px 24px;margin:20px 0;border-radius:4px;box-shadow:0 1px 1px rgba(0,0,0,.04);}' +
				'.saso-first-steps-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;}' +
				'.saso-first-steps-header h3{margin:0;font-size:16px;color:#1d2327;}' +
				'.saso-first-steps-progress{display:flex;align-items:center;gap:10px;}' +
				'.saso-first-steps-bar-outer{width:120px;height:8px;background:#dcdcde;border-radius:4px;overflow:hidden;}' +
				'.saso-first-steps-bar-inner{height:100%;background:#2271b1;border-radius:4px;transition:width .4s ease;}' +
				'.saso-first-steps-progress-label{font-size:13px;color:#646970;font-weight:500;}' +
				'.saso-first-steps-list{display:flex;flex-direction:column;gap:2px;}' +
				'.saso-first-steps-step{display:flex;align-items:flex-start;gap:14px;padding:12px 14px;border-radius:4px;transition:background .15s;}' +
				'.saso-first-steps-step:hover{background:#f6f7f7;}' +
				'.saso-first-steps-icon{flex-shrink:0;width:28px;height:28px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:600;background:#dcdcde;color:#50575e;}' +
				'.saso-first-steps-step.done .saso-first-steps-icon{background:#00a32a;color:#fff;}' +
				'.saso-first-steps-content{flex:1;min-width:0;}' +
				'.saso-first-steps-content strong{display:block;font-size:14px;color:#1d2327;margin-bottom:2px;}' +
				'.saso-first-steps-step.done .saso-first-steps-content strong{color:#646970;text-decoration:line-through;}' +
				'.saso-first-steps-desc{font-size:13px;color:#646970;margin-bottom:6px;}' +
				'.saso-first-steps-content .button{margin-top:2px;}' +
				'.saso-first-steps-videos{margin-top:14px;padding-top:14px;border-top:1px solid #dcdcde;}' +
				'.saso-first-steps-videos h3{font-size:14px;margin:0 0 6px;}' +
				'.saso-first-steps-videos ul{margin:0 0 0 18px;}' +
				'.saso-first-steps-videos li{margin-bottom:4px;}' +
				'.saso-first-steps-footer{margin-top:14px;padding-top:14px;border-top:1px solid #dcdcde;display:flex;align-items:center;justify-content:space-between;gap:12px;}' +
				'.saso-first-steps-footer p{margin:0;font-size:13px;color:#646970;}');
	addStyleCode('.saso-wizard-dialog .ui-dialog-titlebar{background:var(--et-primary);color:#fff;border:none;border-radius:4px 4px 0 0;padding:12px 16px;}' +
				'.saso-wizard-dialog .ui-dialog-titlebar-close{display:none;}' +
				'.saso-wizard-dialog .ui-dialog-buttonpane{border-top:1px solid #dcdcde;padding:12px 16px;}' +
				'.saso-wizard-dialog .ui-dialog-buttonpane button{margin-left:8px;}' +
				'.saso-wizard{padding:8px 0;min-height:250px;}' +
				'.saso-wizard-steps{display:flex;justify-content:center;gap:8px;margin-bottom:20px;}' +
				'.saso-wizard-step-dot{width:10px;height:10px;border-radius:50%;background:#dcdcde;transition:background .2s;}' +
				'.saso-wizard-step-dot.active{background:var(--et-primary);}' +
				'.saso-wizard-step-dot.done{background:#00a32a;}' +
				'.saso-wizard-welcome{text-align:center;padding:20px 0;}' +
				'.saso-wizard-welcome h2{font-size:20px;margin:0 0 10px;color:#1d2327;}' +
				'.saso-wizard-welcome p{font-size:14px;color:#646970;margin:0 0 6px;}' +
				'.saso-wizard-usecases{display:grid;grid-template-columns:1fr 1fr;gap:12px;padding:0 4px;}' +
				'.saso-wizard-usecase{border:2px solid #dcdcde;border-radius:8px;padding:16px;cursor:pointer;transition:border-color .15s,background .15s;text-align:center;}' +
				'.saso-wizard-usecase:hover{border-color:var(--et-primary);background:#f0f6fc;}' +
				'.saso-wizard-usecase.selected{border-color:var(--et-primary);background:#e7f0f9;}' +
				'.saso-wizard-usecase-icon{font-size:28px;display:block;margin-bottom:6px;}' +
				'.saso-wizard-usecase-label{font-size:14px;font-weight:600;color:#1d2327;display:block;}' +
				'.saso-wizard-usecase-desc{font-size:12px;color:#646970;display:block;margin-top:2px;}' +
				'.saso-wizard-questions{display:flex;flex-direction:column;gap:14px;padding:0 4px;}' +
				'.saso-wizard-question{display:flex;align-items:center;justify-content:space-between;padding:14px 16px;border:1px solid #dcdcde;border-radius:6px;background:#fff;}' +
				'.saso-wizard-question-label{font-size:14px;color:#1d2327;flex:1;padding-right:12px;}' +
				'.saso-wizard-toggle{position:relative;width:44px;height:24px;flex-shrink:0;}' +
				'.saso-wizard-toggle input{opacity:0;width:0;height:0;}' +
				'.saso-wizard-toggle .slider{position:absolute;cursor:pointer;top:0;left:0;right:0;bottom:0;background:#ccc;border-radius:24px;transition:.2s;}' +
				'.saso-wizard-toggle .slider:before{content:"";position:absolute;height:18px;width:18px;left:3px;bottom:3px;background:#fff;border-radius:50%;transition:.2s;}' +
				'.saso-wizard-toggle input:checked + .slider{background:var(--et-primary);}' +
				'.saso-wizard-toggle input:checked + .slider:before{transform:translateX(20px);}' +
				'.saso-wizard-done{text-align:center;padding:20px 0;}' +
				'.saso-wizard-done-icon{font-size:48px;color:#00a32a;display:block;margin-bottom:10px;}' +
				'.saso-wizard-done h2{font-size:20px;margin:0 0 10px;color:#1d2327;}' +
				'.saso-wizard-done p{font-size:14px;color:#646970;margin:0 0 6px;}' +
				'.saso-wizard-done-steps{text-align:left;margin:16px auto;max-width:320px;}' +
				'.saso-wizard-done-steps li{font-size:13px;color:#1d2327;margin-bottom:4px;}' +
				'.saso-wizard-tip{margin-top:14px;padding:12px 14px;background:#f0f6fc;border:1px solid #c3c4c7;border-left:3px solid var(--et-primary);border-radius:4px;font-size:13px;color:#1d2327;}' +
				'.saso-wizard-tip strong{display:block;margin-bottom:4px;}' +
				'.saso-wizard-tip span{color:#646970;}');
	

	const { __, _x, _n, sprintf } = wp.i18n;
	let myAjax = _myAjaxVar;
	let self = this;
	let PREMIUM = null;
	var $ = jQuery;
	var PARAS = basics_ermittelURLParameter();
	var DATA = {
        /*action: '',*/
        nonce: myAjax.nonce,
		last_nonce_check: 0
    };

	var system = {is_debug:false, DYNJS:{}, DYNJS_CACHE:{}};
	var FATAL_ERROR = false;

	// ── expired security session (admin ajax nonce) ─────────────────────
	// After a long idle time the nonce is stale and EVERY admin action
	// answers "Security check failed". Show ONE dialog and reload on OK —
	// instead of an error window per action.
	var SECURITY_SESSION_HANDLED = false;
	function _isSecuritySessionError(payload) {
		// exact text of the nonce gate in sasoEventtickets_AdminSettings.php
		return typeof payload === 'string' && payload.trim() === 'Security check failed';
	}
	function _handleSecuritySessionExpired() {
		if (SECURITY_SESSION_HANDLED) return true;
		SECURITY_SESSION_HANDLED = true;
		FATAL_ERROR = true; // stop all further admin calls until the reload
		var $backdrop = $('<div>').css({position:'fixed', top:0, left:0, right:0, bottom:0, background:'rgba(0,0,0,.45)', zIndex:999998});
		var $box = $('<div>').css({position:'fixed', top:'50%', left:'50%', transform:'translate(-50%,-50%)',
			background:'#fff', borderRadius:'6px', boxShadow:'0 5px 30px rgba(0,0,0,.25)', padding:'24px 28px',
			maxWidth:'380px', zIndex:999999, textAlign:'center'});
		$box.append($('<h3 style="margin:0 0 10px;">').text(__('Security session expired', 'event-tickets-with-ticket-scanner')));
		$box.append($('<p style="margin:0 0 16px;">').text(__('Your security session has expired after a long idle time. The page reloads to restore it — nothing was lost.', 'event-tickets-with-ticket-scanner')));
		$box.append($('<button type="button" class="button button-primary">').text(__('OK — reload page', 'event-tickets-with-ticket-scanner')).on('click', function(){ window.location.reload(); }));
		$('body').append($backdrop).append($box);
		return true;
	}
    var DIV = null;
    var LAYOUT = null;
    var DATA_LISTS = null;
	var DATA_AUTHTOKENS = null;
    var OPTIONS = {
		list:[], mapKeys:{},
		versions:{mapKeys:{}},
		meta_tags_keys:{list:[], mapKeys:{}},
		infos:{},
		tickets_for_testing:[],
		options_special:{},
		dismissed_suggestions:[]
	};

	var STATE = null;

    if (_myAjaxVar._doNotInit) doNotInit = true;

	function time() {
		return new Date().getTime();
	}

	// Format activation timestamp ("YYYY-MM-DD HH:MM:SS" or with trailing "~" for estimate)
	// to a localized date. The "~" suffix marks values derived from filesystem mtime
	// rather than a real activation event — they're shown with "(estimate)" hint.
	function _formatActivationDate(s) {
		if (!s) return '';
		var isEstimate = s.slice(-1) === '~';
		if (isEstimate) s = s.slice(0, -1);
		var d = new Date(s.replace(' ', 'T') + 'Z');
		if (isNaN(d.getTime())) return s + (isEstimate ? ' (estimate)' : '');
		var dateStr = d.toLocaleDateString();
		return dateStr + (isEstimate ? ' (estimate)' : '');
	}

		// Security (26.11.2026, Security-Sweep): central HTML escaper. DataTables 1.x
	// renders a column without a render callback as raw HTML, and the billing
	// name/company are guest-controlled at checkout -> stored XSS in the admin.
	// Escapes all five characters (reference: scanner-offline.js).
	function escapeHtml(s) {
		return String(s == null ? "" : s).replace(/[&<>"']/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
		});
	}

function destroy_tags(t) {
		// Security (26.11.2026, Security-Sweep): the single .replace() only hit the
		// FIRST "<" and ">" — "<<img src=x onerror=…>" still left a live tag behind.
		// The global flag closes that hole.
		if (t != null) {
			t = String(t).replace(/</g, "").replace(/>/g, "");
		}
		return t;
	}

	function _requestURL(action, myData) {
		let paras = '?action='+myAjax._action+'&a_sngmbh='+action+'&nonce='+ DATA.nonce+'&t='+time();
		if (myData) {
			for(let key in myData) paras += '&data['+key+']='+encodeURIComponent(myData[key]);
		}
		for(let key in DATA) paras += '&'+key+'='+encodeURIComponent(DATA[key]);
		return myAjax.url + paras;
	}

	function _makePost(action, myData, cbf, ecbf, pcbf) {
		if (FATAL_ERROR) return;
		let _data = Object.assign({}, DATA);
		_data.action = myAjax._action;
		_data.a_sngmbh = action;
		_data.t = new Date().getTime();
		_data.nonce = DATA.nonce;
		pcbf && pcbf();
		for(var key in myData) _data['data['+key+']'] = myData[key];
		// Pass through debug parameter if set in URL
		var urlParams = new URLSearchParams(window.location.search);
		if (urlParams.has('VollstartValidatorDebug')) {
			_data['VollstartValidatorDebug'] = urlParams.get('VollstartValidatorDebug') || '1';
		}
        $.post( myAjax.url, _data, function( response ) {
			if (response && response.data && response.data.nonce) {
                DATA.last_nonce_check = new Date().getTime();
                DATA.nonce = response.data.nonce;
            }
            if (!response.success) {
            	if (_isSecuritySessionError(response.data) && _handleSecuritySessionExpired()) return;
            	if (ecbf) ecbf(response);
            	else LAYOUT.renderFatalError(response.data);
            } else {
            	cbf && cbf(response.data);
            }
        }).fail(function(jqXHR, textStatus) {
			if (ecbf) ecbf({success:false, data:textStatus});
			else LAYOUT.renderFatalError(textStatus);
		});
	}

	function _makeGet(action, myData, cbf, ecbf, pcbf) {
		if (FATAL_ERROR) return;
		let _data = Object.assign({}, DATA);
		_data.action = myAjax._action;
		_data.a_sngmbh = action;
		_data.t = new Date().getTime();
		_data.nonce = DATA.nonce;
		pcbf && pcbf();
		for(var key in myData) _data['data['+key+']'] = myData[key];
		// Pass through debug parameter if set in URL
		var urlParams = new URLSearchParams(window.location.search);
		if (urlParams.has('VollstartValidatorDebug')) {
			_data['VollstartValidatorDebug'] = urlParams.get('VollstartValidatorDebug') || '1';
		}
        $.get( myAjax.url, _data, function( response ) {
			if (response && response.data && response.data.nonce) {
                DATA.last_nonce_check = new Date().getTime();
                DATA.nonce = response.data.nonce;
            }
            if (!response.success) {
            	if (_isSecuritySessionError(response.data) && _handleSecuritySessionExpired()) return;
            	if (ecbf) ecbf(response);
            	else LAYOUT.renderFatalError(response.data);
            } else {
            	cbf && cbf(response.data);
            }
        }).fail(function(jqXHR, textStatus) {
			if (ecbf) ecbf({success:false, data:textStatus});
			else LAYOUT.renderFatalError(textStatus);
		});
	}

	function getOptionsFromServer(cbf, ecbf, pcbf) {
		_makeGet('getOptions', {}, options=>{
			_setOptions(options);
			cbf && cbf(options);
		}, ecbf, pcbf);
	}

	function _downloadFile(action, myData, filenameToStore, cbf, ecbf, pcbf) {
		let _data = Object.assign({}, DATA);
		_data.action = myAjax._action;
		_data.a_sngmbh = action;
		_data.t = new Date().getTime();
		_data.nonce = DATA.nonce;
		pcbf && pcbf();
		for(var key in myData) _data['data['+key+']'] = myData[key];
		let params = "";
		for(var key in _data) params += key+"="+_data[key]+"&";
		let url = myAjax.url+'?'+params;
		let window_name = myData.code ? myData.code : '_blank';
		let new_window = window.open(url, window_name);
		//window.location.href = url;
		//ajax_downloadFile(url, filenameToStore, cbf);
	}
	function ajax_downloadFile(urlToSend, fileName, cbf) {
		var req = new XMLHttpRequest();
		req.open("GET", urlToSend, true);
		req.responseType = "blob";
		req.onload = function (event) {
			var blob = req.response;
			//var fileName = req.getResponseHeader("X-fileName") //if you have the fileName header available
			var link=document.createElement('a');
			link.href=window.URL.createObjectURL(blob);
			link.download=fileName;
			link.click();
			cbf && cbf();
		};

		req.send();
	}

	function speakOutLoud(v, display) {
		if ('speechSynthesis' in window) {
			var t = typeof v === 'object' ? 'Value is an object.' : v;
			if (t.trim() == "") t = 'Value is empty';
			var msg = new SpeechSynthesisUtterance(t);
			msg.lang = "en-US";
			window.speechSynthesis.speak(msg);
			if (display) console.log("Speak:", v);
		} else {
			console.log(v);
		}
	}
	function _saveOptionValue(key, value, cbf, pcbf) {
		_makePost('changeOption', {'key':key, 'value':value},
		()=>{
			cbf && cbf();
			if (key == "wcTicketDesignerTemplateTest") {
				$("#wcTicketDesignerTemplateTest_button_PDF").prop("disabled", false).text(__('Preview Test Template Code as PDF', 'event-tickets-with-ticket-scanner'));
			}
			if (key == "serial") {
				// Hide license-related admin banners immediately — server has suppressed
				// them for 60s via transient, but JS fadeOut gives instant visual feedback
				// without waiting for page reload.
				let $serialValue = typeof value === 'string' ? value.trim() : '';
				if ($serialValue !== '') {
					$('.saso-license-banner').fadeOut(400);
				}

				// Immediately recheck license after serial change
				let $statusEl = $('[data-key="serial"]').parent().find('.saso-license-inline-status');
				if ($statusEl.length === 0) {
					$statusEl = $('<span class="saso-license-inline-status">');
					$('[data-key="serial"]').after($statusEl);
				}
				$statusEl.html(_buildLicenseStatusBadge(null, { pending: true }));
				_makePost('recheckLicense', {}, function(result) {
					if (result) {
						$statusEl.html(_buildLicenseStatusBadge(result));
					}
					// ALWAYS reload after a serial save — the backend may have swapped
					// Starter → Premium during save, and the page state needs to refresh
					// to reflect the new plugin. Reloading regardless of active/inactive
					// ensures users never get stuck with a stale banner.
					if ($serialValue !== '') {
						setTimeout(function() { location.reload(); }, 2000);
					}
				}, function() {
					$statusEl.html(_buildLicenseStatusBadge(null));
					// Reload anyway — save succeeded, recheck just failed (network/server)
					if ($serialValue !== '') {
						setTimeout(function() { location.reload(); }, 3000);
					}
				});
			}
		}, null,
		()=>{
			pcbf && pcbf();
			if (key == "wcTicketDesignerTemplateTest") {
				$("#wcTicketDesignerTemplateTest_button_PDF").prop("disabled", true).text(__('saving...', 'event-tickets-with-ticket-scanner'));
			}
		});

	}

	// ── License Status Helper (SRP) ─────────────────────────────────────────
	// Konsolidiert das Rendering von License-State in Badge/CSS-Klassen.
	// Vorher: 3 verstreute Call-Sites mit direktem 'color:green|red'/'#xxx'
	// inline-Style. Saso 2026-08-13: 'die müssten wir irgendwie srp oder so
	// hinbekommen'.
	// NOTE: Must live at the top level of sasoEventtickets() so ALL call-sites
	// see it (_saveOptionValue, _displayOptionsArea). It was originally placed
	// inside a callback of _setOptions (3.1.6, commit ac4e161) which made every
	// other caller crash with ReferenceError BEFORE firing the AJAX request
	// ("Check License" button spun forever, no network traffic). Fixed 3.1.9.
	function _buildLicenseStatusBadge(result, opts) {
		let label;
		let variantClass;
		let failures = '';
		if (opts && opts.pending) {
			label = opts.pendingLabel || __('Checking license...', 'event-tickets-with-ticket-scanner');
			variantClass = 'saso-license-status--pending';
		} else if (result && result.active) {
			label = __('Active', 'event-tickets-with-ticket-scanner');
			if (result.subscription_type === 'lifetime') label += ' (Lifetime)';
			variantClass = 'saso-license-status--active';
			if (result.consecutive_failures > 0) {
				failures = '<span class="saso-license-status-failures">— ' + result.consecutive_failures + ' ' + __('failures', 'event-tickets-with-ticket-scanner') + '</span>';
			}
		} else if (result) {
			label = __('Inactive', 'event-tickets-with-ticket-scanner');
			variantClass = 'saso-license-status--inactive';
			if (result.consecutive_failures > 0) {
				failures = '<span class="saso-license-status-failures">— ' + result.consecutive_failures + ' ' + __('failures', 'event-tickets-with-ticket-scanner') + '</span>';
			}
		} else {
			label = __('Check failed', 'event-tickets-with-ticket-scanner');
			variantClass = 'saso-license-status--error';
		}
		return '<span class="saso-license-status ' + variantClass + '">' + label + '</span>' + failures;
	}

	function _setOptions(optionData) {
		OPTIONS.list = optionData.options;
		for (let a=0;a<OPTIONS.list.length;a++) {
			let item = OPTIONS.list[a];
			OPTIONS.mapKeys[item.key] = item;
			OPTIONS.mapKeys[item.key].getValue = function(key) {
				return function() {return _getOptions_getValByKey(key);};
			}(item.key);
		}
		if (optionData.versions) {
			// Die Permalink-Warnung war ein Modal bei JEDEM Seitenaufruf, ohne
			// Weg zur Loesung. Sie ist jetzt der erste Schritt im Setup-Check
			// oben auf der Seite - mit Knopf direkt in die Permalink-Einstellungen.
			OPTIONS.versions.mapKeys = optionData.versions;
		}
		system.is_debug = typeof optionData.versions.is_debug != "undefined" && optionData.versions.is_debug == 1 ? true : false;
		if (optionData.meta_tags_keys) {
			OPTIONS.meta_tags_keys.list = optionData.meta_tags_keys;
			OPTIONS.meta_tags_keys.mapKeys = {};
			for (let a=0;a<OPTIONS.meta_tags_keys.list.length;a++) {
				let item = OPTIONS.meta_tags_keys.list[a];
				OPTIONS.meta_tags_keys.mapKeys[item.key] = item;
				OPTIONS.meta_tags_keys.mapKeys[item.key].getValue = function(key) {
					return function() {return _getOptions_Meta_getValByKey(key);};
				}(item.key);
			}
		}
		if (optionData.infos) {
			OPTIONS.infos = optionData.infos;
		}
		if (optionData.tickets_for_testing) {
			OPTIONS.tickets_for_testing = optionData.tickets_for_testing;
		}
		if (optionData.options_special) {
			OPTIONS.options_special = optionData.options_special;
		}
		OPTIONS.dismissed_suggestions = optionData.dismissed_suggestions || [];
		OPTIONS.setup_status = optionData.setup_status || null;

		// _getOptions_Versions_getByKey() liefert null, wenn der Wert leer ist -
		// und null != '' ist in JavaScript wahr. Ein direkter Vergleich mit ''
		// hielt deshalb jede Installation OHNE Premium fuer eine Premium-
		// Installation ohne Lizenzschluessel und fragte den Free-Nutzer nach
		// einem Schluessel, den er nie hatte.
		let _premiumVersion = _getOptions_Versions_getByKey('premium');
		let _hasPremiumVersion = _premiumVersion !== null && ('' + _premiumVersion).trim() !== '';
		if (_hasPremiumVersion) {
			let serial = _getOptions_getValByKey('serial');
			// 24h dismiss: clicking "Later" stores a localStorage timestamp
			// so the modal stays quiet for a day instead of nagging on every
			// admin page load. Customer can still enter the key on the
			// Options page anytime — the field is rendered there.
			let licenseDismissedUntil = 0;
			try {
				licenseDismissedUntil = parseInt(localStorage.getItem('saso_et_license_modal_dismissed_until') || '0', 10) || 0;
			} catch (e) { /* private mode, no localStorage — fall through */ }
			let dismissNow = Date.now();
			if (serial == '' && licenseDismissedUntil > dismissNow) {
				// quiet — fall through
			} else if (serial == '') {
				if (STATE != "options") {
					let dlgContent = $('<div/>');
					dlgContent.append('<p>'+__('Thank you for using the Premium version!', 'event-tickets-with-ticket-scanner')+'</p>');
					dlgContent.append('<p>'+__('Please enter your license key to activate updates and premium features.', 'event-tickets-with-ticket-scanner')+'</p>');
					let serialInput = $('<input type="text" style="width:100%;padding:8px;font-size:14px;border:1px solid #ccc;border-radius:4px;" placeholder="XXXX-XXXX-XXXX-XXXX"/>');
					dlgContent.append(serialInput);
					let statusDiv = $('<div/>').css({"margin-top":"10px","display":"none"});
					dlgContent.append(statusDiv);
					dlgContent.dialog({
						title: __('Premium License Key', 'event-tickets-with-ticket-scanner'),
						modal: true,
						width: 450,
						dialogClass: "no-close",
						open: function() { setTimeout(function(){ serialInput.focus(); }, 100); },
						buttons: [
							{
								text: __('Activate', 'event-tickets-with-ticket-scanner'),
								class: "button-primary",
								click: function() {
									let $dlg = $(this);
									let key = serialInput.val().trim();
									if (key === '') {
										statusDiv.html('<span style="color:red;">'+__('Please enter a license key.', 'event-tickets-with-ticket-scanner')+'</span>').show();
										return;
									}
									// Lock UI — big spinner, disable everything so user waits
									$dlg.parent().find('.ui-dialog-buttonpane button').prop('disabled', true).css({opacity: 0.5, cursor: 'not-allowed'});
									$dlg.parent().find('.ui-dialog-buttonpane button.button-primary').text(__('Checking...', 'event-tickets-with-ticket-scanner'));
									serialInput.prop('disabled', true).css('opacity', 0.5);
									statusDiv.html(
										'<div style="display:flex;align-items:center;justify-content:center;gap:10px;padding:14px;background:#f8fafc;border-radius:8px;border:1px solid #e2e8f0">'
										+ '<span class="spinner is-active" style="float:none;margin:0;visibility:visible"></span>'
										+ '<span style="color:#334155;font-weight:500">'+__('Validating license — please wait…', 'event-tickets-with-ticket-scanner')+'</span>'
										+ '</div>'
									).show();
									_makePost('changeOption', {key:'serial', value:key}, function() {
										statusDiv.html(
											'<div style="padding:14px;background:#ecfdf5;border-radius:8px;border:1px solid #a7f3d0;color:#065f46;font-weight:600;text-align:center">'
											+ '&#10003; '+__('License key saved. Reloading…', 'event-tickets-with-ticket-scanner')
											+ '</div>'
										);
	

				setTimeout(function(){ location.reload(); }, 1500);
					}, function(err) {
						$dlg.parent().find('.ui-dialog-buttonpane button').prop('disabled', false).css({opacity: 1, cursor: 'pointer'});
										$dlg.parent().find('.ui-dialog-buttonpane button.button-primary').text(__('Activate', 'event-tickets-with-ticket-scanner'));
										serialInput.prop('disabled', false).css('opacity', 1);
										statusDiv.html('<span style="color:red;">'+__('Error:', 'event-tickets-with-ticket-scanner')+' '+(err && err.data ? err.data : 'unknown')+'</span>').show();
									});
								}
							},
							{
								text: __('Later', 'event-tickets-with-ticket-scanner'),
								class: "button-secondary",
								click: function() {
									try {
										localStorage.setItem('saso_et_license_modal_dismissed_until', String(Date.now() + 24*60*60*1000));
									} catch (e) { /* ignore */ }
									$(this).dialog("close");
								}
							}
						]
					});
				}
			}
			if (serial != "" && typeof OPTIONS.infos.premium_expiration !== "undefined") {
				let expiration = OPTIONS.infos.premium_expiration;
				if (expiration.last_run != 0 && expiration.timestamp > 0) {
					let expirationDate = new Date(expiration.timestamp * 1000);
					let toCheck = new Date();
					toCheck.setDate(toCheck.getDate() + 21);
					let today = new Date();
					if (expirationDate <= today || toCheck >= expirationDate) {
						let msg = typeof expiration.message !== "undefined" && expiration.message != "" ? '<br>'+expiration.message : '';

						// Only warn for subscriptions, NOT for lifetime/onetime licenses
						// Lifetime licenses continue working with Basic < 2.8.0
						let subType = expiration.subscription_type || '';
						let isLifetime = subType === 'lifetime' || subType === 'onetime' || !subType;

						if (!isLifetime) {
							// Monthly or Yearly subscription - Premium will STOP
							let isMonthly = subType.toLowerCase().includes('month');
							let title, bodyText;

							if (isMonthly) {
								title = "Your monthly subscription payment is due soon!";
								bodyText = "Your premium license will be <strong>disabled</strong> if the payment fails on "+expiration.expiration_date+ ' '+expiration.timezone+'.<br>Please ensure your payment method is up to date.<br>'+msg+'After payment failure, the plugin will revert to Basic features only.<br>You can manage your subscription in your <a target=\"_blank\" style=\"color:white;font-weight:bold;\" href=\"https://vollstart.com/event-tickets-with-ticket-scanner/\">account settings</a>.';
							} else {
								title = "Your premium license expires soon!";
								bodyText = "Your premium license will be <strong>disabled</strong> on "+expiration.expiration_date+ ' '+expiration.timezone+'.<br>It will revert to Basic features only after expiration.<br>'+msg+'You can <a target=\"_blank\" style=\"color:white;font-weight:bold;\" href=\"https://vollstart.com/event-tickets-with-ticket-scanner/\">renew your premium license here</a>.';
							}

							let info_box = $('<div style="background-color:#dc3232;color:white;padding:10px;border-left:4px solid #dc3232;">').html("<strong>"+title+"</strong><br>"+bodyText);
							$('body').find('div[data-id="plugin_info_area"]').html(info_box);
						}
					}
				}
			}
		}
	}

	function _getOptions_getByKey(key) {
		if (OPTIONS.mapKeys[key]) return OPTIONS.mapKeys[key];
		return null;
	}
	function _getOptions_Meta_getByKey(key) {
		if (OPTIONS.meta_tags_keys.mapKeys[key]) return OPTIONS.meta_tags_keys.mapKeys[key];
		return null;
	}
	function _getOptions_Versions_getByKey(key) {
		if (OPTIONS.versions.mapKeys[key]) return OPTIONS.versions.mapKeys[key];
		return null;
	}
	function _getOptions_Infos_getByKey(key) {
		if (OPTIONS.infos[key]) return OPTIONS.infos[key];
		return null;
	}
	function _getOptions_isActivatedByKey(key) {
		let po = _getOptions_getByKey(key);
		if (po == null) return false;
		return po.value == 1;
	}
	function _getOptions_Versions_isActivatedByKey(key) {
		let po = _getOptions_Versions_getByKey(key);
		if (po == null) return false;
		return po == 1;
	}
	function _getOptions_getLabelByKey(key) {
		let po = _getOptions_getByKey(key);
		if (po == null) return "";
		return po.label;
	}
	function _getOptions_Meta_getLabelByKey(key) {
		let po = _getOptions_Meta_getByKey(key);
		if (po == null) return "";
		return po.label;
	}
	function _getOptions_getValByKey(key) {
		let po = _getOptions_getByKey(key);
		if (po == null) return "";
		return po.value == "" ? po['default'] : po.value;
	}
	function _getOptions_Versions_getValByKey(key) {
		let po = _getOptions_Versions_getByKey(key);
		if (po == null) return "";
		return po;
	}

	function basics_ermittelURLParameter() {
		var parawerte = {};
	    var teile;
	    if (window.location.search !== "") {
	        teile = window.location.search.substring(1).split("&");
	        for (var a=0;a<teile.length;a++)
	        {
	            var pos = teile[a].indexOf("=");
	            if (pos < 0) {
	                parawerte[teile[a]] = true;
	            } else {
	                var key = teile[a].substring(0,pos);
	                parawerte[key] = decodeURIComponent(teile[a].substring(pos+1));
	            }
	        }
	    }
	    return parawerte;
	}

	function intval(v) {
		let retv = parseInt(v,10);
		if (isNaN(retv)) retv = 0;
		return retv;
	}

	function getDefaultDateFormat() {
		return (OPTIONS?.options_special?.format_date) ? OPTIONS.options_special.format_date : "d.m.Y";
	}
	function getDefaultDateTimeFormat() {
		return OPTIONS.options_special.format_datetime ? OPTIONS.options_special.format_datetime : "d.m.Y H:i";
	}
	function DateTime2Text(millisek) {
		return Date2Text(millisek, getDefaultDateTimeFormat());
	}
	/*
	function Date2Text(millisek, format, timezone_id) {
		if (!timezone_id) timezone_id =  _getOptions_Versions_getByKey("date_WP_timezone");
		if (!millisek)
			millisek = time(timezone_id);
		var d = new Date(millisek);
		if (!format)
			//format = system.format_date ? system.format_date : "%d.%m.%Y";
            format = getDefaultDateFormat();
			//format = "%d.%m.%Y %H:%i";
		var tage = [
            _x('Sun', 'cal', 'event-tickets-with-ticket-scanner'),
            _x('Mon', 'cal', 'event-tickets-with-ticket-scanner'),
            _x('Tue', 'cal', 'event-tickets-with-ticket-scanner'),
            _x('Wed', 'cal', 'event-tickets-with-ticket-scanner'),
            _x('Thu', 'cal', 'event-tickets-with-ticket-scanner'),
            _x('Fri', 'cal', 'event-tickets-with-ticket-scanner'),
            _x('Sat', 'cal', 'event-tickets-with-ticket-scanner')
        ];
		var monate = [
            _x('Jan', 'cal', 'event-tickets-with-ticket-scanner'),
            _x('Feb', 'cal', 'event-tickets-with-ticket-scanner'),
            _x('Mar', 'cal', 'event-tickets-with-ticket-scanner'),
            _x('Apr', 'cal', 'event-tickets-with-ticket-scanner'),
            _x('May', 'cal', 'event-tickets-with-ticket-scanner'),
            _x('Jun', 'cal', 'event-tickets-with-ticket-scanner'),
            _x('Jul', 'cal', 'event-tickets-with-ticket-scanner'),
            _x('Aug', 'cal', 'event-tickets-with-ticket-scanner'),
            _x('Sep', 'cal', 'event-tickets-with-ticket-scanner'),
            _x('Oct', 'cal', 'event-tickets-with-ticket-scanner'),
            _x('Nov', 'cal', 'event-tickets-with-ticket-scanner'),
            _x('Dec', 'cal', 'event-tickets-with-ticket-scanner')
        ];
		var formate = {'d':d.getDate()<10?'0'+d.getDate():d.getDate(),
				'j':d.getDate(),'D':tage[d.getDay()],'w':d.getDate(),'m':d.getMonth()+1<10?'0'+(d.getMonth()+1):d.getMonth()+1,'M':monate[d.getMonth()],
				'n':d.getMonth()+1,'Y':d.getFullYear(),'y':d.getYear()>100?d.getYear().toString().substring(d.getYear().toString().length-2):d.getYear(),
				'H':d.getHours()<10?'0'+d.getHours():d.getHours(),'h':d.getHours()>12?d.getHours()-12:d.getHours(),
				'i':d.getMinutes()<10?'0'+d.getMinutes():d.getMinutes(),'s':d.getSeconds()<10?'0'+d.getSeconds():d.getSeconds()
				};
        for (var akey in formate) {
            //var rg = new RegExp('%'+akey, "g");
            var rg = new RegExp(akey, "g");
            format = format.replace(rg, formate[akey]);
        }
		return format;
	}
	*/

	function DateFormatStringToDateTimeText(datestring, format, timezone_id) {
		if (!format) format = getDefaultDateTimeFormat();
		let millisek = parseToMillis(datestring, timezone_id);
		return Date2Text(millisek, format, timezone_id);
	}
	function DateFormatStringToDateText(datestring, format, timezone_id) {
		let millisek = parseToMillis(datestring, timezone_id);
		return Date2Text(millisek, format, timezone_id);
	}

	function Date2Text(millisek, format, timezone_id) {
		// 1) Timezone bestimmen (Fallback: UTC)
		if (!timezone_id) {
			timezone_id = _getOptions_Versions_getByKey("date_WP_timezone") || "UTC";
		}

		// 2) Timestamp normalisieren (PHP liefert oft Sekunden; JS braucht Millisekunden)
		if (typeof millisek === "string") millisek = Number(millisek);
		if (!millisek) {
			// Deine bestehende Logik – falls du hier einen Unix-TS in Sekunden bekommst, bitte ggf. *1000 ergänzen
			millisek = time(timezone_id);
		}
		if (String(Math.trunc(millisek)).length === 10) {
			millisek = millisek * 1000;
		}
		const date = new Date(Number(millisek));

		// 3) Defaults für Format
		if (!format) {
			format = getDefaultDateFormat();
		}

		// 4) Lokalisierte Kurzformen (nutzt deine _x-Übersetzungen)
		const tage = [
			_x('Sun', 'cal', 'event-tickets-with-ticket-scanner'),
			_x('Mon', 'cal', 'event-tickets-with-ticket-scanner'),
			_x('Tue', 'cal', 'event-tickets-with-ticket-scanner'),
			_x('Wed', 'cal', 'event-tickets-with-ticket-scanner'),
			_x('Thu', 'cal', 'event-tickets-with-ticket-scanner'),
			_x('Fri', 'cal', 'event-tickets-with-ticket-scanner'),
			_x('Sat', 'cal', 'event-tickets-with-ticket-scanner')
		];
		const monate = [
			_x('Jan', 'cal', 'event-tickets-with-ticket-scanner'),
			_x('Feb', 'cal', 'event-tickets-with-ticket-scanner'),
			_x('Mar', 'cal', 'event-tickets-with-ticket-scanner'),
			_x('Apr', 'cal', 'event-tickets-with-ticket-scanner'),
			_x('May', 'cal', 'event-tickets-with-ticket-scanner'),
			_x('Jun', 'cal', 'event-tickets-with-ticket-scanner'),
			_x('Jul', 'cal', 'event-tickets-with-ticket-scanner'),
			_x('Aug', 'cal', 'event-tickets-with-ticket-scanner'),
			_x('Sep', 'cal', 'event-tickets-with-ticket-scanner'),
			_x('Oct', 'cal', 'event-tickets-with-ticket-scanner'),
			_x('Nov', 'cal', 'event-tickets-with-ticket-scanner'),
			_x('Dec', 'cal', 'event-tickets-with-ticket-scanner')
		];

		// 5) Teile in gewünschter Timezone extrahieren
		const dtf = new Intl.DateTimeFormat("de-CH", {
			timeZone: timezone_id,
			year: "numeric",
			month: "2-digit",
			day: "2-digit",
			hour: "2-digit",
			minute: "2-digit",
			second: "2-digit",
			weekday: "short",
			hour12: false
		});
		const parts = Object.fromEntries(dtf.formatToParts(date).map(p => [p.type, p.value]));

		const monthNum = Number(parts.month);     // 1..12 (als "01".."12")
		const dayNum   = Number(parts.day);       // 1..31
		const hourNum  = Number(parts.hour);      // 0..23

		// Wochentag-Index (0=Sun..6=Sat) in der angegebenen Timezone
		const weekdayEn = new Intl.DateTimeFormat("en-US", { timeZone: timezone_id, weekday: "short" }).format(date);
		const weekdayIndex = ["Sun","Mon","Tue","Wed","Thu","Fri","Sat"].indexOf(weekdayEn);

		// 6) Token-Mapping (PHP-ähnlich)
		const formate = {
			'd': parts.day,                                   // 01..31
			'j': String(dayNum),                              // 1..31
			'D': tage[weekdayIndex],                          // So/Mo/... (aus _x oben, hier auf 'Sun'.. gemappt)
			'w': String(weekdayIndex),                        // 0..6 (So=0)
			'm': parts.month,                                 // 01..12
			'M': monate[monthNum - 1],                        // Jan..Dec (aus _x oben)
			'n': String(monthNum),                            // 1..12
			'Y': parts.year,                                  // 2025
			'y': parts.year.slice(-2),                        // 25
			'H': parts.hour,                                  // 00..23
			'h': String(((hourNum % 12) || 12)).padStart(2,'0'), // 01..12
			'i': parts.minute,                                // 00..59
			's': parts.second                                 // 00..59
		};

		// 7) Token ersetzen (ohne %; entspricht deiner aktuellen Logik)
		for (const akey in formate) {
			const rg = new RegExp(akey, "g");
			format = format.replace(rg, formate[akey]);
		}
		return format;
	}

	// Hilfsfunktion: Offset-Minuten einer IANA-Zeitzone für einen UTC-Instant ermitteln.
	// Nutzt Intl.DateTimeFormat mit timeZoneName:'shortOffset' (z.B. "GMT+2").
	function _getTzOffsetMinutes(utcDate, timezone_id) {
		const fmt = new Intl.DateTimeFormat('en-US', {
			timeZone: timezone_id,
			timeZoneName: 'shortOffset',
			year: 'numeric', month: '2-digit', day: '2-digit',
			hour: '2-digit', minute: '2-digit', second: '2-digit',
			hour12: false
		});
		const parts = fmt.formatToParts(utcDate);
		const z = parts.find(p => p.type === 'timeZoneName')?.value || 'GMT+0';
		// Erwartete Form: "GMT+2" oder "GMT+02:00"
		const m = z.match(/GMT([+-])(\d{1,2})(?::?(\d{2}))?/i);
		if (!m) return 0;
		const sign = m[1] === '-' ? -1 : 1;
		const hours = parseInt(m[2], 10);
		const mins  = m[3] ? parseInt(m[3], 10) : 0;
		return sign * (hours * 60 + mins);
	}

	// Wandelt verschiedenste Eingaben in einen UTC-Millis-Timestamp.
	// - Zahlen (Sekunden/Millis) -> normalisiert
	// - ISO-Strings mit Z/±hh:mm -> nativ geparst
	// - Naive Strings (z.B. "YYYY-MM-DD HH:mm:ss") -> als timezone_id-Wandzeit interpretiert
	function parseToMillis(input, timezone_id) {
		timezone_id = timezone_id || (typeof _getOptions_Versions_getByKey === 'function'
			? _getOptions_Versions_getByKey("date_WP_timezone") : "UTC");

		// 1) Direkt Number?
		if (typeof input === 'number') {
			// 10-stellige Sekunden -> *1000
			if (String(Math.trunc(input)).length === 10) return input * 1000;
			return input; // bereits Millisekunden
		}

		// 2) String -> trim
		if (typeof input === 'string') {
			const s = input.trim();

			// 2a) Reine Ziffern -> Sekunden/Millis
			if (/^\d+$/.test(s)) {
				const n = Number(s);
				return (s.length === 10) ? n * 1000 : n;
			}

			// 2b) ISO mit Z / Offset -> nativ (sicher)
			if (/T.*(Z|[+-]\d{2}:\d{2})$/.test(s)) {
				const d = new Date(s);
				if (!isNaN(d)) return d.getTime();
			}

			// 2c) Naive Formate: "YYYY-MM-DD HH:mm:ss" | "YYYY/MM/DD HH:mm" | "YYYY-MM-DD"
			// Wir parsen Komponenten und interpretieren sie als Wandzeit in timezone_id.
			const m = s.match(
				/^(\d{4})[-\/](\d{2})[-\/](\d{2})(?:[ T](\d{2}):(\d{2})(?::(\d{2}))?)?$/
			);
			if (m) {
				const Y = parseInt(m[1], 10);
				const Mo = parseInt(m[2], 10);
				const D = parseInt(m[3], 10);
				const H = m[4] ? parseInt(m[4], 10) : 0;
				const I = m[5] ? parseInt(m[5], 10) : 0;
				const S = m[6] ? parseInt(m[6], 10) : 0;

				// Instant-Kandidat in UTC aus den "lokalen" Komponenten
				// Idee: Komponenten als UTC annehmen -> Offset der Ziel-Zeitzone abziehen.
				const utcGuess = new Date(Date.UTC(Y, Mo - 1, D, H, I, S));

				// Offset der Ziel-Zone zum angegebenen Zeitpunkt holen (inkl. DST)
				const offMin = _getTzOffsetMinutes(utcGuess, timezone_id);

				// Echte UTC-Millis, wenn Y-M-D H:I:S die Wandzeit in timezone_id ist:
				return utcGuess.getTime() - offMin * 60 * 1000;
			}

			// 2d) Fallback: Versuch natives Date (Browser-lokal) – nicht ideal, aber besser als NaN
			const d = new Date(s.replace(' ', 'T'));
			if (!isNaN(d)) return d.getTime();
		}

		// 3) Wenn alles fehlschlägt -> NaN (oder wirf Fehler je nach Policy)
		return NaN;
	}
	function _getMediaData(mediaid, cbf) {
		_makeGet('getMediaData', {'mediaid':mediaid}, (ret)=>{
			cbf && cbf(ret);
		});
	}

	function getDataLists(cbf) {
		let fired = false;
		if (DATA_LISTS !== null) { fired = true; cbf && cbf(); } // sofort rendern (Cache)
		_makeGet('getLists', {}, data=>{
			DATA_LISTS = data;
			__updateFirstStepsProgress();
			// Bei Cache-Treffer wurde bereits gerendert — der Hintergrund-Refetch
			// aktualisiert nur still den Cache (Frische), feuert cbf NICHT erneut.
			// Vorher: doppelter Render => doppelte getInternalOrders-Anfrage (2x draw=1).
			if (!fired) cbf && cbf(DATA_LISTS);
		});
	}

	function getCodeObjectMeta(codeObj) {
		if (codeObj.metaObj) return codeObj.metaObj;
		try {
			if (typeof codeObj.meta == "undefined" || codeObj.meta == "") {
				codeObj.metaObj = null;
			} else {
				codeObj.metaObj = JSON.parse(codeObj.meta);
			}
		} catch(e) {
			// new empty tickets have no meta
			//console.log("Error should not happen. Meta is broken. ", codeObj);
			codeObj.metaObj = null;
		}
		return codeObj.metaObj;
	}

	function updateCodeObject(codeObj, newCodeObj) {
		for(var prop in newCodeObj) {
			codeObj[prop] = newCodeObj[prop];
		}
		codeObj.metaObj = null;
	}

	function closeDialog(dlg) {
		try {
			$(dlg).dialog("close");
		} catch(e) {}
		$(dlg).html('');
		try {
			$(dlg).dialog("destroy");
		} catch(e) {}
		$(dlg).remove();
	}

	function getUseFulVideosHTML() {
		return '<h3>Useful videos</h3><ul><li><span class="dashicons dashicons-external"></span><a href="https://youtu.be/yJcHMV7oAFc" target="_blank">Setup for use case Event Organizer (Youtube)</a></li><li><span class="dashicons dashicons-external"></span><a href="https://www.youtube.com/watch?v=TDMWI0R_HXQ" target="_blank">Setup for use case Club, Spa and Fitness clubs (Youtube)</a></li></ul>';
	}

	function getAuthtokens(cbf) {
		if (DATA_AUTHTOKENS !== null) cbf && cbf();
		_makeGet('getAuthtokens', {}, data=>{
			DATA_AUTHTOKENS = data;
			cbf && cbf(DATA_AUTHTOKENS);
		});
	}

	function _displayAuthTokensArea() {
		STATE = 'authtokens';
		DIV.html('');
		DIV.append(getBackButtonDiv());

		DIV.append('<h3>'+_x('Auth Token', 'label', 'event-tickets-with-ticket-scanner')+'</h3>');
		$('<p>').html(__('You can add auth tokens, that can be used to access your ticket scanner. Create an auth token and pass the QR code to the user or let the user scan it from your admin area. The used auth token will bypass any access restriction settings for the ticket scanner that are set in the options.', 'event-tickets-with-ticket-scanner')).appendTo(DIV);
		$('<p>').html(__('The user scan the QR code for the auth token with the ticket scanner. Just like a normal ticket. The system will store the auth token to the browser.', 'event-tickets-with-ticket-scanner')).appendTo(DIV);
		let loading = $('<div/>').html(_getSpinnerHTML()).appendTo(DIV);
		let div2 = $('<div class="et-card">').appendTo(DIV);
		let tplace = $('<div class="et-card"/>');

		getOptionsFromServer(reply=>{
			let tabelle_authtokens_datatable;
			let btn_new = $('<button/>').addClass("button-primary").html(_x('Add', 'label', 'event-tickets-with-ticket-scanner')).on("click", ()=>{
				__showMaskAuthtoken(null);
			});
			$('<div class="et-toolbar">').css('margin-bottom','10px').append(btn_new).appendTo(div2);
			let div_tabelle = $('<div>');
			loading.html("");
			tplace.html("").append(div_tabelle).appendTo(div2);

			function __showMaskAuthtoken(editValues) {
				let _options = {
					title: editValues !== null ? _x('Edit Auth Token', 'title', 'event-tickets-with-ticket-scanner') : _x('Add Auth Token', 'title', 'event-tickets-with-ticket-scanner'),
					modal: true,
					minWidth: 600,
					minHeight: 400,
					buttons: [
						  {
							  text: _x('Ok', 'label', 'event-tickets-with-ticket-scanner'),
							  click: function() {
								___submitForm();
							  }
						  },
						  {
							  text: _x('Cancel', 'label', 'event-tickets-with-ticket-scanner'),
							  click: function() {
								  closeDialog(this);
							  }
						  }
					  ]
				};
				let dlg = $('<div/>').html('<form>'+_x('Name', 'label', 'event-tickets-with-ticket-scanner')+'<br><input name="inputName" type="text" style="width:100%;" required></form>');
				dlg.dialog(_options);

				dlg.find("form").append('<p>'+_x('Bound to product(s)', 'label', 'event-tickets-with-ticket-scanner')+'<br><input name="inputBoundToProducts" type="text" placeholder="'+_x('all products allowed to be redeemed', 'label', 'event-tickets-with-ticket-scanner')+'" style="width:100%;"><br>'+__('You can add comma separated "," product ids. This will limit the user to redeem tickets only of products listed here. If left empty, all are allowed.', 'event-tickets-with-ticket-scanner')+'</p>');
				dlg.find("form").append('<p>'+_x('Bound to ticket list(s)', 'label', 'event-tickets-with-ticket-scanner')+'<br><input name="inputBoundToLists" type="text" placeholder="'+_x('all ticket lists allowed to be redeemed', 'label', 'event-tickets-with-ticket-scanner')+'" style="width:100%;"><br>'+__('You can add comma separated "," ticket list ids. This will limit the user to redeem tickets of these lists only. If left empty, all are allowed. This is the only restriction that works for tickets without an order, because those have no product.', 'event-tickets-with-ticket-scanner')+'</p>');
				if (isPremium()) {
					dlg.find("form").append('<p><input type="checkbox" name="inputOfflineEnabled"> '+_x('Offline scanning', 'label', 'event-tickets-with-ticket-scanner')+'<br>'+__('The scanner of this token preloads its ticket lists and keeps scanning when the connection drops: scans are validated locally, queued and synced automatically once the network returns (also periodically and via a sync button). Multiple scanners are safe — the server keeps the final say and reports conflicts.', 'event-tickets-with-ticket-scanner')+'</p>');
					dlg.find("form").append('<p>'+_x('Preload ticket list(s)', 'label', 'event-tickets-with-ticket-scanner')+'<br><input name="inputOfflineLists" type="text" placeholder="'+_x('all accessible ticket lists', 'label', 'event-tickets-with-ticket-scanner')+'" style="width:100%;"><br>'+__('Comma separated ticket list ids the scanner preloads, or leave empty for every list this token may access. Keep the pack small if you have many tickets.', 'event-tickets-with-ticket-scanner')+'</p>');
				}
				dlg.dialog(_options);

				dlg.find("form").append($('<p>'+_x('Description', 'label', 'event-tickets-with-ticket-scanner')+'<br><textarea name="desc" style="width:100%;"></textarea></p>'));
				if (isPremium() && typeof PREMIUM.addAuthtokenMaskEditFields != "undefined") PREMIUM.addAuthtokenMaskEditFields(dlg, editValues);
				dlg.find("form").append($('<p><input type="checkbox" name="aktiv">'+_x('is active', 'label', 'event-tickets-with-ticket-scanner')+'</p>'));

				let form = dlg.find("form").on("submit", event=>{
					event.preventDefault();
					___submitForm();
				});

				let metaObj = [];
				if (editValues && typeof editValues.meta !== "undefined" && editValues.meta != "") {
					try {
						metaObj = JSON.parse(editValues.meta);
					} catch(e) {}
				}

				if (editValues) {
					form[0].elements['inputName'].value = editValues.name;
					form[0].elements['inputName'].select();
					form[0].elements['inputBoundToProducts'].value = editValues.metaObj.ticketscanner.bound_to_products;
					form[0].elements['inputBoundToLists'].value = editValues.metaObj.ticketscanner.bound_to_lists || "";
					if (form[0].elements['inputOfflineEnabled']) {
						form[0].elements['inputOfflineEnabled'].checked = (parseInt(editValues.metaObj.ticketscanner.offline_enabled, 10) === 1);
						form[0].elements['inputOfflineLists'].value = editValues.metaObj.ticketscanner.offline_lists || "";
					}
					form[0].elements['aktiv'].checked = editValues.aktiv == 1 ? true : false;
					if (typeof metaObj.desc !== "undefined") {
						form[0].elements['desc'].value = metaObj.desc;
					}
				}

				function ___submitForm() {
					let inputName = form[0].elements['inputName'].value.trim();
					if (inputName === "") return;

					dlg.html(_getSpinnerHTML());
					let _data = {"name":inputName};
					_data['aktiv'] = form[0].elements['aktiv'].checked ? 1 : 0;
					_data['meta'] = {"desc":"", "ticketscanner":{"bound_to_products":"", "bound_to_lists":""}};
					_data['meta']['desc'] = form[0].elements['desc'].value.trim();
					_data['meta']['ticketscanner']['bound_to_products'] = form[0].elements['inputBoundToProducts'].value.trim();
					_data['meta']['ticketscanner']['bound_to_lists'] = form[0].elements['inputBoundToLists'].value.trim();
					if (form[0].elements['inputOfflineEnabled']) {
						_data['meta']['ticketscanner']['offline_enabled'] = form[0].elements['inputOfflineEnabled'].checked ? 1 : 0;
						_data['meta']['ticketscanner']['offline_lists'] = form[0].elements['inputOfflineLists'].value.trim();
					}
					if (isPremium() && typeof PREMIUM.addAuthtokenMaskEditFieldsData != "undefined") PREMIUM.addAuthtokenMaskEditFieldsData(_data, form[0], editValues);

					form[0].reset();
					if (editValues) {
						_data.id = editValues.id;
						_makePost('editAuthtoken', _data, result=>{
							DATA_AUTHTOKENS = null;
							__renderTabelleAuthtokens();
							//tabelle_authtokens_datatable.ajax.reload();
							setTimeout(function(){closeDialog(dlg);},250);
						}, ()=>{
							closeDialog(dlg);
						});
					} else {
						_makePost('addAuthtoken', _data, result=>{
							DATA_AUTHTOKENS = null;
							__renderTabelleAuthtokens();
							closeDialog(dlg);
						}, response=>{
							closeDialog(dlg);
							if (response.data.slice(0,1) === "#") {
								FATAL_ERROR === false && LAYOUT.renderFatalError(response.data);
								//FATAL_ERROR = true;
							}
						});
					}
				}
			} // end __showMaskAuthtoken

			function __renderTabelleAuthtokens() {
				div_tabelle.html(_getSpinnerHTML());
				getAuthtokens(()=>{
					let table_id = myAjax.divPrefix+'_tabelle_authtokens';
					let tabelle = $('<table/>').attr("id", table_id);
					tabelle.html('<thead><tr><th></th><th align="left">'+_x('Name', 'label', 'event-tickets-with-ticket-scanner')+'</th><th align="left">'+_x('Created', 'label', 'event-tickets-with-ticket-scanner')+'</th><th>'+_x('Area', 'label', 'event-tickets-with-ticket-scanner')+'</th><th>'+_x('Status', 'label', 'event-tickets-with-ticket-scanner')+'</th><th></th></tr></thead>');
					div_tabelle.html(tabelle);

					let table = $('#'+table_id);
					$(table).DataTable().clear().destroy();
					tabelle_authtokens_datatable = $(table).DataTable({
						"responsive": true,
						"visible": true,
						"searching": true,
						"ordering": true,
						"processing": true,
						"serverSide": false,
						"stateSave": true,
						"data": DATA_AUTHTOKENS,
						"order": [[ 1, "asc" ]],
						"columns":[
							{"data":null,"className":'details-control',"orderable":false,"defaultContent":'', "width":10},
							{"data":"name", "orderable":true,
								// #015783: der Name war in der Liste URL-encoded sichtbar
								// (die alte Version nutzte hier URL-Kodierung statt
								// HTML-Escaping). Fuer die Anzeige HTML-escapen, fuer
								// Sortierung/Filter den Rohwert lassen.
								"render": ( data, type, row )=>{
									if (type === 'display') return $('<div/>').text(data == null ? '' : String(data)).html();
									return data;
								}
							},
							{"data":"time", "orderable":true, "width":80,
								"render":function (data, type, row) {
									return '<span style="display:none;">'+data+'</span>'+DateFormatStringToDateTimeText(data);
								}
							},
							{"data":"areacode", "orderable":true, "className":"dt-center", "width":80},
							{"data":"aktiv", "orderable":true, "width":50, "className":"dt-center", "render":(data, type, row)=>{
								return data == 1 ? 'active' : 'inactive';
							}},
							{"data":null,"orderable":false,"defaultContent":'',"className":"buttons dt-right","width":100,
								"render": ( data, type, row )=>{
									return '<div class="et-btn-group"><button class="et-btn-action" data-type="edit">'+_x('Edit', 'label', 'event-tickets-with-ticket-scanner')+'</button></div><div class="et-btn-group et-btn-group--danger"><button class="et-btn-action et-btn-action--danger" data-type="delete">'+_x('Delete', 'label', 'event-tickets-with-ticket-scanner')+'</button></div>';
								}
							}
						]
					});
					tabelle.css("width", "100%");
					table.on('click', 'button[data-type="edit"]', e=>{
						let data = tabelle_authtokens_datatable.row( $(e.target).parents('tr') ).data();
						__showMaskAuthtoken(data);
					});
					table.on('click', 'button[data-type="delete"]', e=>{
						let data = tabelle_authtokens_datatable.row( $(e.target).parents('tr') ).data();
						LAYOUT.renderYesNo(_x('Do you want to delete?', 'title', 'event-tickets-with-ticket-scanner'), __('Are you sure, you want to delete this auth token?', 'event-tickets-with-ticket-scanner')+'<br><p><b>'+data.name+'</b></p>'+__('The user with this auth token will not be able to use the server anymore. The user will need to add a new auth token from you.<p>The effect will be immediately.</p>', 'event-tickets-with-ticket-scanner'), ()=>{
							let _data = {'id':data.id};
							div_tabelle.html(_getSpinnerHTML());
							_makePost('removeAuthtoken', _data, result=>{
								DATA_AUTHTOKENS = null;
								__renderTabelleAuthtokens();
								//tabelle_authtokens_datatable.ajax.reload();
							});
						});
					});
					$('#'+table_id+' tbody').on('click', 'td.details-control', e=>{
						function ___format(d) {
							let metaObj = {};
							if (d.metaObj) metaObj = d.metaObj;
							if (d.meta && !d.metaObj) {
								metaObj = JSON.parse(d.meta);
							}
							let id = 'qrcode_'+d.id+'_'+time();
							let content = JSON.stringify({"type":"auth", "time":d.time, "name":d.name, "code":d.code, "areacode":d.areacode, "url":OPTIONS.infos.site.site_url});
							let content2 = _getTicketScannerURL()+'&auth='+encodeURIComponent(content);

							let div = $('<div/>');
							$('<div>').html("<b>ID: </b>#"+d.id).appendTo(div);
							$('<div>').html("<b>Authcode: </b>"+d.code).appendTo(div);
							let div_wrapper = $('<div style="padding-top:10px;">').appendTo(div);

							$('<div style="width:256px;float:left;text-align:center">').html('<b>Only Auth Token</b><div id="'+id+'" style="text-align:center;"></div><script>jQuery("#'+id+'").qrcode(\''+content+'\');</script>').appendTo(div_wrapper);
							$('<div style="margin-left:20px;width:256px;float:left;text-align:center">').html('<b>With Ticket Scanner URL</b><div id="'+id+'2" style="text-align:center;"></div><script>jQuery("#'+id+'2").qrcode(\''+content2+'\');</script>').appendTo(div_wrapper);

							let div_inner = $('<div style="float:left;padding-left:10px;">').appendTo(div_wrapper);
							let _desc = metaObj.desc == "" ? "-" : metaObj.desc;
							$('<div>').html('<b><a href="'+content2+'" target="_blank">Open Ticket Scanner with Auth Token</a></b>').appendTo(div_inner);
							$('<div>').html('<b>Desc:</b> ').append($('<span>').text(_desc)).appendTo(div_inner);

							let bound_to_products = metaObj.ticketscanner.bound_to_products == "" ? [] : metaObj.ticketscanner.bound_to_products.toString().split(",");
							$("<div>").html("<b>Bound to product:</b> "+(bound_to_products.length == 0 ? "all products": bound_to_products.join(", "))).appendTo(div_inner);
							let bound_to_lists = !metaObj.ticketscanner.bound_to_lists ? [] : metaObj.ticketscanner.bound_to_lists.toString().split(",");
							$("<div>").html("<b>"+_x('Bound to ticket list', 'label', 'event-tickets-with-ticket-scanner')+":</b> "+(bound_to_lists.length == 0 || metaObj.ticketscanner.bound_to_lists == "" ? _x('all ticket lists', 'label', 'event-tickets-with-ticket-scanner') : bound_to_lists.join(", "))).appendTo(div_inner);
							if (isPremium() && parseInt(metaObj.ticketscanner.offline_enabled, 10) === 1) {
								let offline_lists = !metaObj.ticketscanner.offline_lists || metaObj.ticketscanner.offline_lists == "all" ? [] : metaObj.ticketscanner.offline_lists.toString().split(",");
								$("<div>").html("<b>"+_x('Offline scanning', 'label', 'event-tickets-with-ticket-scanner')+":</b> "+(offline_lists.length == 0 ? _x('all accessible ticket lists', 'label', 'event-tickets-with-ticket-scanner') : offline_lists.join(", "))).appendTo(div_inner);
							}

							return div;
						}

						var tr = $(e.target).parents('tr');
						var row = tabelle_authtokens_datatable.row( tr );
						if ( row.child.isShown() ) {
							// This row is already open - close it
							row.child.hide();
							tr.removeClass('shown');
						} else {
							// Open this row
							row.child( ___format(row.data()) ).show();
							tr.addClass('shown');
						}

					});
				});
			}
			__renderTabelleAuthtokens();
		});
	}

	let KASSE_DIV = null;
	let tabelle_orders_datatable = null;
	let __kasseAutoRefreshTimer = null;
	const KASSE_AUTOREFRESH_KEY = 'saso_et_kasse_autorefresh';
	const KASSE_AUTOREFRESH_MS = 30000;

	// Auto-Refresh der Kasse-Tabelle (Mehrkassen-Betrieb): Ein/Aus wird pro
	// Browser persistiert (Scanner-Options-Pattern). start(false) stoppt und
	// räumt den Timer ab — wird beim Verlassen des Kasse-Bereichs gerufen.
	function __kasseAutoRefresh(on) {
		if (__kasseAutoRefreshTimer !== null) {
			clearInterval(__kasseAutoRefreshTimer);
			__kasseAutoRefreshTimer = null;
		}
		try {
			if (on) localStorage.setItem(KASSE_AUTOREFRESH_KEY, '1');
			else localStorage.setItem(KASSE_AUTOREFRESH_KEY, '0');
		} catch (e) { /* private mode — nicht gespeichert, gilt für diese Session */ }
		if (on) {
			__kasseAutoRefreshTimer = setInterval(()=>{ __kasseReload(); }, KASSE_AUTOREFRESH_MS);
		}
	}
	function __kasseAutoRefreshActive() {
		try {
			return localStorage.getItem(KASSE_AUTOREFRESH_KEY) === '1';
		} catch (e) { return false; }
	}
	function __kasseAutoRefreshStop() {
		if (__kasseAutoRefreshTimer !== null) {
			clearInterval(__kasseAutoRefreshTimer);
			__kasseAutoRefreshTimer = null;
		}
	}

	// ── Kasse product cache (Saso 2026-10-26: "ticketliste nur einmal laden,
	// wenn man kasse betritt — ein klick auf button kasse laedt neu") ──
	// Filled once per Kasse entry (parallel silent prefetch over all lists);
	// the sell dialog renders cache-first and never blocks on an AJAX call.
	let KASSE_PRODUCTS_CACHE = null;
	function __kassePrefetchProducts() {
		KASSE_PRODUCTS_CACHE = {};
		(DATA_LISTS || []).forEach(l => {
			_makePost('getTicketProducts', {list_id: l.id, aktiv: 1}, ret => {
				if (KASSE_PRODUCTS_CACHE !== null) KASSE_PRODUCTS_CACHE[l.id] = (ret && ret.products) || [];
			}, ()=>{ /* silent — dialog falls back to lazy load */ });
		});
		// global non-event products (drinks, merch …) ride along on every
		// Kasse entry (Saso 2026-10-27 "non-event produkte wie trinken")
		_makePost('getTicketProducts', {list_id: 0, aktiv: 1}, ret => {
			if (KASSE_PRODUCTS_CACHE !== null) KASSE_PRODUCTS_CACHE[0] = (ret && ret.products) || [];
		}, ()=>{});
	}

	/**
	 * Pure keypad state machine for the Kasse change calculator (cash given).
	 * state = {major:'12', minor:'5', dec:true, fresh:true}
	 * keys: '0'–'9', ',' decimal separator, 'C' clear. fresh=true means the
	 * buffer is empty (display may still show a quick-button sum).
	 */
	function kasseKeypadKey(state, key) {
		if (!state || typeof state !== 'object') state = {major:'', minor:'', dec:false, fresh:true};
		if (key === 'C') return {major:'', minor:'', dec:false, fresh:true};
		if (key === 'back') {
			// calculator back-delete (Saso 2026-10-27): drop the last entered
			// character — decimal digit first, then the comma, then euros.
			if (state.dec) {
				if ((state.minor || '') !== '') return {major: state.major, minor: state.minor.slice(0, -1), dec:true, fresh:false};
				return {major: state.major, minor:'', dec:false, fresh:false}; // dangling comma
			}
			return {major: (state.major || '').slice(0, -1), minor:'', dec:false, fresh:false};
		}
		if (key === ',') {
			if (state.dec) return state;
			return {major: state.major === '' ? '0' : state.major, minor:'', dec:true, fresh:false};
		}
		if (key < '0' || key > '9' || key.length !== 1) return state;
		if (state.dec) {
				if ((state.minor || '').length >= 2) return state; // max 2 decimals
				return {major: state.major, minor: (state.minor || '') + key, dec:true, fresh:false};
		}
		let major = state.major || '';
		if (major.replace(/^0+/, '').length >= 6) return state; // <= 999999
		major = (major === '0' ? '' : major) + key;
		return {major: major, minor:'', dec:false, fresh:false};
	}

	/** keypad state → integer cents (pure) */
	function kasseKeypadCents(state) {
		if (!state) return 0;
		let major = parseInt(state.major || '0', 10) || 0;
		let minor = state.minor || '';
		minor = (minor + '00').slice(0, 2);
		return major * 100 + (parseInt(minor, 10) || 0);
	}

	/** quick buttons add up: 2x 50 = 100 (pure) */
	function kasseQuickAddCents(cents, addCents) {
		let sum = (parseInt(cents, 10) || 0) + (parseInt(addCents, 10) || 0);
		return sum > 99999999 ? 99999999 : sum;
	}

	/**
	 * Calculator quick button (Saso 2026-10-27): ADD the quick value to the
	 * current buffer and return the SUM as the new keypad state, so a digit
	 * typed afterwards APPENDS to the sum instead of replacing it
	 * ("klick 10 → 10, dann Zahl → hinten anhängen").
	 */
	function kasseQuickApply(state, addCents) {
		let total = kasseQuickAddCents(kasseKeypadCents(state), addCents);
		let major = Math.floor(total / 100);
		let minor = total % 100;
		if (minor === 0) return {major: String(major), minor:'', dec:false, fresh:false};
		let minorStr = String(minor);
		if (minorStr.length < 2) minorStr = '0' + minorStr; // 5 → "05"
		return {major: String(major), minor: minorStr, dec:true, fresh:false};
	}

	/**
	 * Starting qty for a Kasse product row (Saso 2026-11-01: "an auto added
	 * product should have 1 as a starting amount if sale is started") —
	 * auto-add fees sit on every order by default (server adds them, 3.3.0),
	 * so their row starts at 1 and the live total includes them from the
	 * first render. Tickets, optional add-ons and merch keep starting at 0.
	 */
	function kasseInitialQty(p) {
		return (p && parseInt(p.auto_add, 10) === 1) ? 1 : 0;
	}

	function _displayKasseArea() {
		STATE = 'kasse';
		__kasseAutoRefreshStop(); // falls noch ein Timer einer vorherigen Session läuft
		DIV.html('');
		// Kanonisches Sektions-Muster: Back-Button + komplettes Topmenü (wie authtokens/faq/…)
		DIV.append(getBackButtonDiv());

		KASSE_DIV = $('<div/>').html(_getSpinnerHTML()).appendTo(DIV);
		getDataLists(()=>{
			__kassePrefetchProducts(); // one silent parallel sweep per Kasse entry
			__renderKasse();
		});
	}

	function __kasseOrderRow(order) {
		let div = $('<div class="et-kasse-order"/>');
		let head = $('<div class="et-kasse-order__head"/>').appendTo(div);
		head.append($('<span class="et-kasse-order__id"/>').text('#'+order.id));
		head.append($('<span class="et-kasse-order__list"/>').text(__kasseListName(order.list_id)));
		head.append($('<span class="et-kasse-order__status"/>').text(order.status));
		head.append($('<span class="et-kasse-order__count"/>').text(order.tickets_count+' '+_x('tickets', 'label', 'event-tickets-with-ticket-scanner')));
		if (order.payment_note) head.append($('<span class="et-kasse-order__note"/>').text(order.payment_note));
		if (order.customer_name) head.append($('<span class="et-kasse-order__customer"/>').text(order.customer_name));
		let btns = $('<div class="et-btn-group"/>').appendTo(head);
		// (D) Einheitliche Info-Basis: every order gets a detail view built by
		// the ONE shared renderer (__kasseRenderOrderDetail) — lazy fetch of
		// the single payload, toggled in place.
		btns.append($('<button class="et-btn-action et-kasse-order__details-toggle"/>').text(_x('Details', 'label', 'event-tickets-with-ticket-scanner')).on('click', e=>{
			let box = div.find('.et-kasse-order__details');
			if (box.length) { box.toggle(); return; }
			box = $('<div class="et-kasse-order__details"/>').appendTo(div);
			_makeGet('getInternalOrderDetails', {id:order.id}, (payload)=>{
				box.append(__kasseRenderOrderDetail(payload, 'kasse'));
			}, (err)=>{
				box.remove();
				LAYOUT.renderFatalError(err.data || 'error');
			});
		}));
		if (order.status == 'draft') {
			btns.append($('<button class="et-btn-action"/>').text(_x('Confirm payment', 'label', 'event-tickets-with-ticket-scanner')).on('click', e=>{
				__kasseSetStatus(order, 'completed');
			}));
			btns.append($('<button class="et-btn-action et-btn-action--danger"/>').text(_x('Cancel', 'label', 'event-tickets-with-ticket-scanner')).on('click', e=>{
				__kasseSetStatus(order, 'cancelled');
			}));
		} else if (order.status == 'completed' || order.status == 'partially_refunded') {
			btns.append($('<button class="et-btn-action et-btn-action--danger"/>').text(_x('Refund', 'label', 'event-tickets-with-ticket-scanner')).on('click', e=>{
				__kasseSetStatus(order, 'cancelled');
			}));
			btns.append($('<button class="et-btn-action"/>').text(_x('Partial refund', 'label', 'event-tickets-with-ticket-scanner')).on('click', e=>{
				__kassePartialRefund(order);
			}));
			// Kassenbeleg (3.3.0): receipt of a paid sale — drafts have none
			// (endpoint refuses #9277), so the button only exists here.
			btns.append($('<button class="et-btn-action"/>').text(_x('Receipt', 'label', 'event-tickets-with-ticket-scanner')).on('click', e=>{
				_makeGet('getInternalOrderReceipt', {id:order.id}, (ret)=>{
					if (!ret || !ret.html) { LAYOUT.renderFatalError('no receipt'); return; }
					let w = window.open('', '_blank');
					if (!w) { LAYOUT.renderFatalError('popup blocked'); return; }
					w.document.write('<html><head><title>'+_x('Receipt', 'label', 'event-tickets-with-ticket-scanner')+' #'+(ret.number||'')+'</title></head><body style="margin:16px;background:#fff;">'+ret.html+'<script>window.onload=function(){window.print();}<\/script></body></html>');
					w.document.close();
				}, (err)=>{
					LAYOUT.renderFatalError(err.data || 'error');
				});
			}));
		}
		let codes = $('<div class="et-kasse-order__codes"/>').appendTo(div);
		// Draft (unconfirmed) sales show no print chips — the Kasse prints
		// after "Confirm payment"; the endpoint refuses drafts as well.
		if (order.status != 'draft') {
			(order.code_ids_arr || []).forEach(cid=>{
			let chip = $('<div class="et-kasse-card"/>').appendTo(codes);
			$('<div class="et-kasse-card__code"/>').text('#'+cid).appendTo(chip);
			$('<div class="et-kasse-card__actions"/>')
				.append($('<button class="et-btn-action"/>').text(_x('Print preview', 'label', 'event-tickets-with-ticket-scanner')).on('click', e=>{
					_makeGet('getInternalOrderTicketURL', {code_id:cid}, (ret)=>{
						if (ret && ret.url) window.open(ret.url, '_blank');
						else LAYOUT.renderFatalError('no url');
					}, (err)=>{
						LAYOUT.renderFatalError(err.data || 'error');
					});
				}))
				.appendTo(chip);
			});
		}
		return div;
	}

	/**
	 * (D) Einheitliche Info-Basis — THE one order-detail renderer (3.3.0).
	 * One payload (getInternalOrderDetails), one renderer, one context flag:
	 * 'kasse' = internal view (payment trail incl. cash given/change,
	 * payment note); 'online' = customer view (lines, tax, total, receipt
	 * number — no payment internals). Later customer-facing views reuse this
	 * renderer with context 'online'; the payload stays identical.
	 */
	function __kasseRenderOrderDetail(payload, context) {
		context = context || 'kasse';
		let d = $('<div class="et-order-detail"/>');
		let fmt = c => (parseInt(c, 10) || 0) / 100;
		let cur = payload.price_currency || '';
		let money = c => fmt(c).toFixed(2) + (cur ? ' ' + cur : '');

		let head = $('<div class="et-order-detail__head"/>').appendTo(d);
		head.append($('<span class="et-order-detail__status"/>').text(payload.status));
		if (payload.time) head.append($('<span class="et-order-detail__time"/>').text(payload.time));

		let lines = $('<div class="et-order-detail__lines"/>').appendTo(d);
		(payload.lines || []).forEach(line=>{
			let qty = Math.max(1, parseInt(line.qty, 10) || 1);
			let row = $('<div class="et-order-detail__line"/>').appendTo(lines);
			row.append($('<span class="et-order-detail__line-name"/>').text(qty + 'x ' + (line.name || '')));
			row.append($('<span class="et-order-detail__line-price"/>').text(money((parseInt(line.price_cents, 10) || 0) * qty)));
		});

		if (payload.tax && payload.tax.rates && payload.tax.rates.length) {
			let tax = $('<div class="et-order-detail__tax"/>').appendTo(d);
			payload.tax.rates.forEach(r=>{
				let label = (parseFloat(r.rate) || 0);
				label = String(label).replace(/\.0+$/, '');
				let row = $('<div class="et-order-detail__tax-row"/>').appendTo(tax);
				row.append($('<span/>').text(_x('VAT', 'label', 'event-tickets-with-ticket-scanner') + ' ' + label + '%: ' + fmt(r.net_cents).toFixed(2) + ' + ' + fmt(r.tax_cents).toFixed(2)));
				row.append($('<span/>').text(fmt(r.gross_cents).toFixed(2)));
			});
			let netRow = $('<div class="et-order-detail__tax-row"/>').appendTo(tax);
			netRow.append($('<span/>').text(_x('Net', 'label', 'event-tickets-with-ticket-scanner')));
			netRow.append($('<span/>').text(fmt(payload.tax.total_net_cents).toFixed(2)));
		}

		let totalRow = $('<div class="et-order-detail__total"/>').appendTo(d);
		totalRow.append($('<span/>').text(_x('Total', 'label', 'event-tickets-with-ticket-scanner')));
		totalRow.append($('<span/>').text(money(payload.price_total_cents)));

		// context flag: the only branch that differs between kasse and online
		if (context == 'kasse') {
			if (payload.payment && payload.payment.method) {
				let pay = $('<div class="et-order-detail__payment"/>').appendTo(d);
				pay.append($('<span class="et-order-detail__pay-method"/>').text(payload.payment.method));
				if (payload.payment.source) pay.append($('<span class="et-order-detail__pay-source"/>').text(payload.payment.source));
				if (payload.payment.given_cents !== null && payload.payment.given_cents !== undefined) {
					pay.append($('<span class="et-order-detail__pay-cash"/>').text(_x('Given', 'label', 'event-tickets-with-ticket-scanner') + ' ' + fmt(payload.payment.given_cents).toFixed(2)));
					pay.append($('<span class="et-order-detail__pay-cash"/>').text(_x('Change', 'label', 'event-tickets-with-ticket-scanner') + ' ' + fmt(payload.payment.change_cents || 0).toFixed(2)));
				}
			}
			if (payload.payment_note) d.append($('<div class="et-order-detail__note"/>').text(payload.payment_note));
		}

		if (payload.receipt && payload.receipt.number) {
			d.append($('<div class="et-order-detail__receipt"/>').text(_x('Receipt', 'label', 'event-tickets-with-ticket-scanner') + ' #' + payload.receipt.number));
		}

		let tickets = $('<div class="et-order-detail__tickets"/>').appendTo(d);
		(payload.tickets || []).forEach(t=>{
			if (t.url) tickets.append($('<a class="et-order-detail__ticket" target="_blank"/>').attr('href', t.url).text('#' + t.code_id));
			else tickets.append($('<span class="et-order-detail__ticket et-order-detail__ticket--nourl"/>').text('#' + t.code_id));
		});
		return d;
	}

	function __kasseListMeta(l) {
		try {
			if (l && typeof l.meta == "string" && l.meta != "") return JSON.parse(l.meta);
			if (l && l.meta && typeof l.meta == "object") return l.meta;
		} catch(e) {}
		return {};
	}
	function __kasseListDesc(l) {
		let m = __kasseListMeta(l);
		return (m.desc || "").toString().trim();
	}
	function __kasseListEventLine(l) {
		let m = __kasseListMeta(l);
		let s = (m.event_start_date || "").toString().trim();
		let e = (m.event_end_date || "").toString().trim();
		if (s == "" && e == "") return "";
		if (e == "" || e == s) return s;
		return s + ' – ' + e;
	}

	function __kasseListName(listId) {
		if (!DATA_LISTS) return _x('List', 'label', 'event-tickets-with-ticket-scanner')+' '+listId;
		let l = DATA_LISTS.find(x=>parseInt(x.id,10) === parseInt(listId,10));
		return l ? l.name : (_x('List', 'label', 'event-tickets-with-ticket-scanner')+' '+listId);
	}

	function __kasseSetStatus(order, status, codes) {
		let payload = {id: order.id, status: status};
		if (codes) payload.codes = codes;
		_makePost('setInternalOrderStatus', payload, ()=>{
			__kasseReload();
		}, (err)=>{
			LAYOUT.renderFatalError(err.data || 'error');
		});
	}

	function __kassePartialRefund(order) {
		let dlg = $('<div/>');
		let list = $('<div/>').appendTo(dlg);
		(order.code_ids_arr || []).forEach(cid=>{
			let row = $('<label style="display:block;margin:2px 0;"/>').appendTo(list);
			row.append($('<input type="checkbox" class="et-kasse-refund-code" />').val(cid));
			row.append($('<span/>').text(' #'+cid));
		});
		dlg.dialog({
			modal: true,
			title: _x('Partial refund — choose tickets', 'label', 'event-tickets-with-ticket-scanner'),
			buttons: [
				{text: _x('Cancel tickets', 'label', 'event-tickets-with-ticket-scanner'), click: function(){
					let sel = dlg.find('.et-kasse-refund-code:checked').map((i,el)=>$(el).val()).get();
					if (sel.length == 0) return;
					let _dlg = this;
					__kasseSetStatus(order, 'partially_refunded', sel);
					closeDialog(_dlg);
				}},
				{text: _x('Close', 'label', 'event-tickets-with-ticket-scanner'), click: function(){ closeDialog(this); }}
			]
		});
	}

	function __kasseReload() {
		if (tabelle_orders_datatable) { tabelle_orders_datatable.ajax.reload(null, false); return; }
		__renderKasse();
	}

	// Print ALL tickets of an order: dialog with all code_ids as PDF cards
	function __kassePrintAll(order) {
		let ids = (order.code_ids_arr || []).slice();
		if (ids.length == 0) return;
		let dlg = $('<div class="et-kasse-printall"/>');
		let cards = $('<div class="et-kasse-cards"/>').appendTo(dlg);
		let fetched = 0;
		ids.forEach(cid=>{
			_makeGet('getInternalOrderTicketURL', {code_id:cid}, (ret)=>{
				let card = $('<div class="et-kasse-card"/>').appendTo(cards);
				$('<div class="et-kasse-card__code"/>').text('#'+cid).appendTo(card);
				$('<div class="et-kasse-card__actions"/>').append(
					$('<button class="et-btn-action"/>').text(_x('Print preview','label','event-tickets-with-ticket-scanner')).on('click', e=>{
						window.open(ret.url, '_blank');
					})
				).appendTo(card);
				fetched++;
				if (fetched == ids.length) {
					dlg.dialog({modal:true, width:520, title:_x('Print tickets — order #','label','event-tickets-with-ticket-scanner')+order.id, buttons:[{text:_x('Close','label','event-tickets-with-ticket-scanner'), click:function(){ closeDialog(this); }}]});
				}
			}, ()=>{ fetched++; });
		});
	}

	function __renderKasse() {
		if (!KASSE_DIV) return;
		let wrap = $('<div/>');
		wrap.append('<h3>'+_x('Kasse — sell tickets directly', 'title', 'event-tickets-with-ticket-scanner')+'</h3>');
		// Direct: skip the tile overview when the option is off — useful on
		// touch screens where one list is sold at a time. Without options
		// loaded yet (default on), still show the tiles.
		let showOverview = _getOptions_isActivatedByKey('wcTicketKasseShowListOverview');
		if (showOverview === undefined) showOverview = true;
		if (showOverview) {
			let tiles = $('<div class="et-kasse-tiles"/>').appendTo(wrap);
			(DATA_LISTS || []).forEach(l=>{
				let tile = $('<button class="et-kasse-tile"/>').appendTo(tiles).on('click', e=>{
					__kasseSellDialog(l.id);
				});
				$('<span class="et-kasse-tile__name"/>').text(l.name).appendTo(tile);
				let desc = __kasseListDesc(l);
				if (desc) $('<span class="et-kasse-tile__desc"/>').html(desc).appendTo(tile);
				let ev = __kasseListEventLine(l);
				if (ev) $('<span class="et-kasse-tile__meta"/>').text(ev).appendTo(tile);
			});
			if ((DATA_LISTS || []).length == 0) {
				wrap.append($('<p/>').text(_x('No ticket lists yet.', 'label', 'event-tickets-with-ticket-scanner')));
			}
		} else {
			// one-shot sell popup (first list or none). If multiple lists exist,
			// a small picker stays open; if only one, it auto-opens for it.
			if ((DATA_LISTS || []).length == 1) {
				__kasseSellDialog(DATA_LISTS[0].id);
			} else if ((DATA_LISTS || []).length > 1) {
				let tiles = $('<div class="et-kasse-tiles"/>').appendTo(wrap);
				DATA_LISTS.forEach(l=>{
					let tile = $('<button class="et-kasse-tile"/>').appendTo(tiles).on('click', e=>{
						__kasseSellDialog(l.id);
					});
					$('<span class="et-kasse-tile__name"/>').text(l.name).appendTo(tile);
				});
			} else {
				wrap.append($('<p/>').text(_x('No ticket lists yet.', 'label', 'event-tickets-with-ticket-scanner')));
			}
		}
		let listDiv = $('<div class="et-kasse-list"/>').appendTo(wrap);
		// Toolbar over the orders table: with several kassen selling in
		// parallel, the table runs behind — a manual refresh pulls the
		// current rows without losing pagination/filter (ajax.reload).
		let listBar = $('<div class="et-kasse-toolbar"/>').appendTo(listDiv);
		listBar.append($('<button type="button" class="et-btn-action et-kasse-toolbar__refresh"/>')
			.text(_x('Refresh','label','event-tickets-with-ticket-scanner'))
			.on('click', e=>{ e.preventDefault(); __kasseReload(); }));
		// Auto-Refresh (30s) für Mehrkassen-Betrieb; pro Browser persistiert.
		let arLabel = $('<label class="et-kasse-toolbar__autorefresh"/>').appendTo(listBar);
		let arCheck = $('<input type="checkbox"/>').prop('checked', __kasseAutoRefreshActive()).prependTo(arLabel)
			.on('change', e=>{ __kasseAutoRefresh($(e.target).prop('checked')); });
		arLabel.append($('<span/>').text(_x('Auto refresh','label','event-tickets-with-ticket-scanner')));
		if (__kasseAutoRefreshActive()) __kasseAutoRefresh(true); // Timer starten (persistiert = an)
		tabelle_orders_datatable = null;
		let tabelle_orders = $('<table/>').attr('id', myAjax.divPrefix+'_tabelle_orders');
		listDiv.append(tabelle_orders);
		KASSE_DIV.html(wrap);
		let table = $('#'+myAjax.divPrefix+'_tabelle_orders');
		tabelle_orders_datatable = table.DataTable({
			language: {
				emptyTable: '<b>'+_x('No direct sales yet.', 'label', 'event-tickets-with-ticket-scanner')+'</b>'
			},
			"responsive": true,
			"searching": true,
			"ordering": true,
			"processing": true,
			"serverSide": true,
			"stateSave": false,
			"ajax": {
				url: _requestURL('getInternalOrders'),
				type: 'GET'
			},
			"order": [[0, 'desc']],
			"columns": [
				{"data":"id", "width":70},
				{"data":"list_name", "render": (d)=> d == null ? '—' : d},
				{"data":"status", "width":110, "render": (d)=> '<span class="et-kasse-status et-kasse-status--'+d+'">'+d+'</span>'},
				{"data":"tickets_count", "width":80, "className":"dt-center"},
				{"data":"customer_name", "render": (d)=> (d==null||d=='') ? '—' : d},
				{"data":"payment_note", "render": (d)=> (d==null||d=='') ? '—' : d},
				{"data":"time", "render": (d)=> d==null ? '' : DateFormatStringToDateTimeText(d)},
				{"data":null, "orderable":false, "width":260, "render": (d, t, row)=> {
					let html = '<div class="et-btn-group">';
					if (row.status == 'draft') {
						html += '<button class="et-btn-action" data-type="confirm">'+_x('Confirm payment','label','event-tickets-with-ticket-scanner')+'</button>';
						if (row.box_office && row.box_office.pay_url) {
							html += '<button class="et-btn-action et-btn-action--qr" data-type="qr">'+_x('Pay by QR','label','event-tickets-with-ticket-scanner')+'</button>';
						}
						html += '<button class="et-btn-action et-btn-action--danger" data-type="cancel">'+_x('Cancel','label','event-tickets-with-ticket-scanner')+'</button>';
					} else if (row.status == 'completed' || row.status == 'partially_refunded') {
						html += '<button class="et-btn-action et-btn-action--danger" data-type="refund">'+_x('Refund','label','event-tickets-with-ticket-scanner')+'</button>';
						html += '<button class="et-btn-action" data-type="partial">'+_x('Partial refund','label','event-tickets-with-ticket-scanner')+'</button>';
					}
					if (row.tickets_count > 0 && row.status != 'draft') {
						html += '<button class="et-btn-action" data-type="print">'+_x('Print tickets','label','event-tickets-with-ticket-scanner')+'</button>';
					}
					html += '</div>';
					return html;
				}}
			],
			"initComplete": function() { LAYOUT.renderSpinnerHide(); },
			"autowidth": true
		});
		table.on('click', 'button[data-type="confirm"]', e=>{
			let data = tabelle_orders_datatable.row($(e.target).parents('tr')).data();
			__kasseSetStatus(data, 'completed');
		});
		table.on('click', 'button[data-type="qr"]', e=>{
			let data = tabelle_orders_datatable.row($(e.target).parents('tr')).data();
			__kasseShowQr(data);
		});
		table.on('click', 'button[data-type="cancel"]', e=>{
			let data = tabelle_orders_datatable.row($(e.target).parents('tr')).data();
			__kasseSetStatus(data, 'cancelled');
		});
		table.on('click', 'button[data-type="refund"]', e=>{
			let data = tabelle_orders_datatable.row($(e.target).parents('tr')).data();
			__kasseSetStatus(data, 'cancelled');
		});
		table.on('click', 'button[data-type="partial"]', e=>{
			let data = tabelle_orders_datatable.row($(e.target).parents('tr')).data();
			__kassePartialRefund(data);
		});
		table.on('click', 'button[data-type="print"]', e=>{
			let data = tabelle_orders_datatable.row($(e.target).parents('tr')).data();
			__kassePrintAll(data);
		});
	}

	// ── Box office QR payment (premium): show the token-guarded pay URL as a
	// QR code. The customer scans, pays on the provider page; the webhook
	// completes the order — this dialog watches the status and refreshes the
	// Kasse table when the payment lands.
	function __kasseShowQr(row) {
		if (!row || !row.box_office || !row.box_office.pay_url) return;
		let url = row.box_office.pay_url;
		let qrId = 'et_kasse_qr_' + row.id + '_' + Date.now();
		let statusId = qrId + '_status';
		let $dlg = $('<div/>').html(
			'<div style="text-align:center">'
			+ '<div id="'+qrId+'" style="margin:0 auto 12px auto;width:fit-content;padding:12px;background:#fff;border:1px solid #ddd;border-radius:8px"></div>'
			+ '<div style="font-size:13px;color:#667085;margin-bottom:6px">'+_x('Customer scans → chooses payment method → pays. This dialog updates automatically.','label','event-tickets-with-ticket-scanner')+'</div>'
			+ '<div id="'+statusId+'" style="font-size:14px;font-weight:600;color:#667085">'+_x('Waiting for payment…','label','event-tickets-with-ticket-scanner')+'</div>'
			+ '<div style="margin-top:10px"><a href="'+url+'" target="_blank" rel="noopener" style="font-size:12px">'+_x('Open pay page instead','label','event-tickets-with-ticket-scanner')+'</a></div>'
			+ '</div>');
		$dlg.dialog({
			title: _x('Box office payment','label','event-tickets-with-ticket-scanner') + ' — ' + _x('Order','label','event-tickets-with-ticket-scanner') + ' #' + row.id,
			width: 360, modal: true,
			close: function(){ $dlg.dialog('destroy'); if (__kasseQrTimer) { clearInterval(__kasseQrTimer); __kasseQrTimer = null; } }
		});
		jQuery('#'+qrId).qrcode({ text: url, width: 232, height: 232 });
		__kasseQrTimer = setInterval(()=>{
			fetch(url + (url.indexOf('?') > -1 ? '&' : '?') + 'format=json')
				.then(r=>r.json())
				.then(d=>{
					if (d && d.paid) {
						clearInterval(__kasseQrTimer); __kasseQrTimer = null;
						jQuery('#'+statusId).html('&#10003; ' + _x('Paid — order completed','label','event-tickets-with-ticket-scanner')).css('color', '#1a7f37');
						if (tabelle_orders_datatable) tabelle_orders_datatable.ajax.reload(null, false);
					}
				})
				.catch(()=>{ /* transient — keep polling until the dialog closes */ });
		}, 4000);
	}
	let __kasseQrTimer = null;

	function __kasseSell(confirm, ctx) {
		let $ctx = ctx || $(document);
		let listId = $ctx.find('.et-kasse-form__list').val();
		let amount = parseInt($ctx.find('.et-kasse-form__amount').val(), 10) || 1;
		let note = $ctx.find('.et-kasse-form__note').val() || '';
		let cname = $ctx.find('.et-kasse-form__cname').val() || '';
		if (!listId) return;
		// ticket products: lines win over the plain amount; money in cents
		let prods = [];
		let totalC = 0;
		$ctx.find('.et-kasse-prod').each(function(){
			let q = parseInt($(this).find('.et-kasse-prod__qty').val(), 10) || 0;
			if (q > 0) {
				prods.push({product_id: parseInt($(this).find('.et-kasse-prod__qty').data('product-id'), 10), qty: q});
				totalC += (parseInt($(this).data('price-cents'), 10) || 0) * q;
			}
		});
		let payload = {list_id:listId, payment_note:note, customer_name:cname, confirm:confirm?1:0};
		if (prods.length > 0) {
			payload.products = prods;
			let g = $.trim($ctx.find('.et-kasse-form__given').val() || '');
			if (g !== '') {
				let gc = Math.round(parseFloat(g.replace(',', '.')) * 100);
				if (isNaN(gc) || gc < totalC) return; // client gate; server re-validates (#9260)
				payload.amount_given = g;
			}
		} else {
			payload.amount = amount;
		}
		_makePost('addInternalOrder', payload, (ret)=>{
			let dlg = $('<div/>');
			dlg.append($('<p/>').text(_x('Direct sale stored.', 'label', 'event-tickets-with-ticket-scanner')+' #'+ret.order_id+' — '+ret.status));
			if (typeof ret.price_total !== 'undefined') {
				let money = $('<p/>').appendTo(dlg);
				money.append($('<b/>').text(_x('Total', 'label', 'event-tickets-with-ticket-scanner')+': '+ret.price_total+(ret.price_currency ? ' '+ret.price_currency : '')));
				if (typeof ret.payment_change_returned !== 'undefined') {
					money.append('<br>');
					money.append(_x('Given', 'label', 'event-tickets-with-ticket-scanner')+': '+ret.payment_amount_given+' → '+_x('Change', 'label', 'event-tickets-with-ticket-scanner')+': <b>'+ret.payment_change_returned+'</b>');
				}
			}
			let cards = $('<div class="et-kasse-cards"/>').appendTo(dlg);
			(ret.codes || []).forEach((c, i)=>{
				let card = $('<div class="et-kasse-card"/>').appendTo(cards);
				$('<div class="et-kasse-card__code"/>').text(c).appendTo(card);
				$('<div class="et-kasse-card__actions"/>')
					.append($('<button class="et-btn-action"/>').text(_x('Print preview', 'label', 'event-tickets-with-ticket-scanner')).on('click', e=>{
						// The ticket URL with ?pdf delivers the ticket PDF inline
						window.open(((ret.urls || [])[i] || '') + '?pdf', '_blank');
					}))
					.appendTo(card);
			});
			dlg.dialog({modal:true, width:520, title:_x('Tickets issued', 'label', 'event-tickets-with-ticket-scanner'),
				buttons:[{text:_x('Close', 'label', 'event-tickets-with-ticket-scanner'), click:function(){ closeDialog(this); }}]});
			if (ctx) closeDialog(ctx); // close the sell popup, result dialog takes over
			__kasseReload();
		}, (err)=>{
			LAYOUT.renderFatalError(err.data || 'error');
		});
	}

	function __kasseSellDialog(listId) {
		// Sell popup: list (switchable), amount, note, customer — one click per
		// fast button opens this with the list preselected (Saso 2026-09-14).
		let dlg = $('<div class="et-kasse-sell"/>');
		let row1 = $('<div style="display:flex;gap:8px;align-items:center;margin-bottom:8px;"/>').appendTo(dlg);
		row1.append($('<label/>').text(_x('Ticket list', 'label', 'event-tickets-with-ticket-scanner')));
		let sel = $('<select class="et-kasse-form__list"/>').appendTo(row1);
		(DATA_LISTS || []).forEach(l=>{
			sel.append($('<option/>').val(l.id).text(l.name));
		});
		if (listId) sel.val(String(listId));
		// ── Ticket products (Ticketarten) with prices — product-ticket-entity
		// spec. When the selected list has active products they replace the
		// plain amount field; total + change (Bargeld-Back) update live.
		let prodWrap = $('<div style="margin-bottom:8px;"/>').insertAfter(row1).hide();
		let totalDiv = $('<div style="margin-bottom:8px;font-weight:600;"/>').insertAfter(prodWrap).hide();
		// ── Change calculator (Geld-zurück-Rechner, Saso 2026-10-26): keypad
		// + additive quick buttons (2x 50 = 100) + big live change display.
		// Only rendered when priced products are present; the amount flows
		// through the hidden input the sell logic already reads.
		let cashDiv = $('<div class="et-kasse-cash" style="margin-bottom:8px;"/>').insertAfter(totalDiv).hide();
		let givenInput = $('<input type="hidden" class="et-kasse-form__given"/>').appendTo(cashDiv);
		let kpState = kasseKeypadKey(null, 'C');
		let givenCents = 0;
		let givenDisp = $('<div/>').css({'font-size':'22px','font-weight':'700','text-align':'right','font-family':'monospace'}).text('0.00');
		let dispRow = $('<div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:4px;"/>').appendTo(cashDiv);
		dispRow.append($('<label/>').text(_x('Given', 'label', 'event-tickets-with-ticket-scanner')));
		dispRow.append(givenDisp);
		let quickRow = $('<div style="display:flex;gap:4px;margin-bottom:6px;"/>').appendTo(cashDiv);
		// NOTE: static labels — __kassePrice is a let declared further down
		// the dialog; calling it here at build time crashed with a TDZ
		// ReferenceError and the sell popup never opened (Saso 2026-10-26).
		[500, 1000, 2000, 5000, 10000].forEach((c, qi)=>{
			$('<button type="button" class="et-btn-action" style="flex:1;padding:10px 0;font-size:15px;font-weight:600;"/>').text(['5','10','20','50','100'][qi]).on('click', e=>{
				e.preventDefault();
				// calculator (Saso 2026-10-27): the sum becomes the new buffer,
				// so following digits APPEND instead of wiping the amount
				kpState = kasseQuickApply(kpState, c);
				givenCents = kasseKeypadCents(kpState);
				__kasseCashSync();
			}).appendTo(quickRow);
		});
		let pad = $('<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:4px;max-width:220px;margin-bottom:4px;"/>').appendTo(cashDiv);
		['7','8','9','4','5','6','1','2','3'].forEach(k=>{
			$('<button type="button" class="et-btn-action" style="padding:10px 0;font-size:16px;"/>').text(k).on('click', e=>{
				e.preventDefault();
				kpState = kasseKeypadKey(kpState, k);
				givenCents = kasseKeypadCents(kpState);
				__kasseCashSync();
			}).appendTo(pad);
		});
		// function row: clear, back-delete, zero, decimal (Saso 2026-10-27)
		let fnRow = $('<div style="display:flex;gap:4px;max-width:220px;margin-bottom:6px;"/>').appendTo(cashDiv);
		[['C','AC'], ['back','⌫'], ['0','0'], [',',',']].forEach(p=>{
			let isBack = p[0] === 'back';
			let isClear = p[0] === 'C';
			$('<button type="button" class="et-btn-action" style="flex:1;padding:10px 0;font-size:16px;'+(p[0]===','?'font-weight:700;':'')+'"'+(isBack?' aria-label="'+_x('Delete last digit', 'kasse keypad', 'event-tickets-with-ticket-scanner')+'"':'')+(isClear?' aria-label="'+_x('Clear amount', 'kasse keypad', 'event-tickets-with-ticket-scanner')+'"':'')+'/>').text(p[1]).on('click', e=>{
				e.preventDefault();
				kpState = kasseKeypadKey(kpState, p[0]);
				givenCents = kasseKeypadCents(kpState);
				__kasseCashSync();
			}).appendTo(fnRow);
		});
		let bigChange = $('<div/>').css({'font-size':'26px','font-weight':'800','text-align':'right','font-family':'monospace','margin-top':'4px'});
		$('<div style="border-top:1px solid #dcdcde;padding-top:6px;"/>').appendTo(cashDiv).append(bigChange);
		let __kasseCashSync = () => {
			let cur = '';
			prodWrap.find('.et-kasse-prod').each(function(){
				if (!cur && $(this).data('currency')) cur = String($(this).data('currency'));
			});
			givenDisp.text(__kassePrice(givenCents)+(cur ? ' '+cur : ''));
			givenInput.val(givenCents > 0 ? __kassePrice(givenCents) : '');
			__updateKasseTotals();
		};
		let __kassePrice = c => (c/100).toFixed(2);
		let __updateKasseTotals = () => {
			if (!prodWrap.is(':visible')) return;
			let total = 0, cur = '';
			prodWrap.find('.et-kasse-prod').each(function(){
				let q = parseInt($(this).find('.et-kasse-prod__qty').val(), 10) || 0;
				total += (parseInt($(this).data('price-cents'), 10) || 0) * q;
				if (!cur && $(this).data('currency')) cur = String($(this).data('currency'));
			});
			totalDiv.text(_x('Total', 'label', 'event-tickets-with-ticket-scanner')+': '+__kassePrice(total)+(cur ? ' '+cur : '')).show();
			// big change line: only when there is a priced total
			let g = $.trim(givenInput.val());
			if (g === '' || total <= 0) {
				bigChange.text('').css('color', '');
			} else {
				let gc = Math.round(parseFloat(g.replace(',', '.')) * 100);
				if (isNaN(gc)) { bigChange.text('').css('color', ''); return; }
				if (gc < total) {
					bigChange.text(_x('Still open', 'label', 'event-tickets-with-ticket-scanner')+': '+__kassePrice(total - gc)+(cur ? ' '+cur : '')).css('color', '#b32d2e');
				} else {
					bigChange.text(_x('Change', 'label', 'event-tickets-with-ticket-scanner')+': '+__kassePrice(gc - total)+(cur ? ' '+cur : '')).css('color', '#1a7f37');
				}
			}
		};
		prodWrap.on('input change', '.et-kasse-prod__qty', __updateKasseTotals);
		// touch steppers: delegated once per dialog, then trigger the same
		// change pipeline (totals + big change line) as manual typing
		prodWrap.on('click', '.et-kasse-prod__minus, .et-kasse-prod__plus', function(e){
			e.preventDefault();
			let inp = $(this).siblings('.et-kasse-prod__qty');
			let v = parseInt(inp.val(), 10);
			if (isNaN(v)) v = 0;
			v = v + ($(this).hasClass('et-kasse-prod__plus') ? 1 : -1);
			if (v < 0) v = 0;
			if (v > 100) v = 100;
			inp.val(v).trigger('change');
		});
		givenInput.on('input change', __updateKasseTotals);
		let __renderKasseProducts = prods => {
			if (prods.length == 0) {
				prodWrap.hide().empty();
				totalDiv.hide();
				cashDiv.hide();
				row2.show();
				return;
			}
			row2.hide();
			prodWrap.empty().show();
			// payment panel becomes visible together with the priced
			// products — was missing (the given field was never shown)
			totalDiv.show();
			cashDiv.show();
			// category headers for grouped products (Saso 2026-10-27):
			// ticket types of the event render ungrouped as before,
			// global products show their category (Getränke, Speisen …)
			let lastCat = null;
			prods.forEach(p=>{
				let cat = (p.category_name && p.category_name !== '') ? p.category_name : null;
				if (cat !== lastCat) {
					lastCat = cat;
					if (cat !== null) {
						$('<div class="et-kasse-cat" style="margin:10px 0 4px;font-weight:700;font-size:13px;text-transform:uppercase;letter-spacing:.04em;color:#50575e;"/>').text(cat).appendTo(prodWrap);
					}
				}
				let row = $('<div class="et-kasse-prod" style="display:flex;gap:8px;align-items:center;margin-bottom:4px;"/>')
					.data('price-cents', parseInt(p.price_cents, 10) || 0)
					.data('currency', p.currency || '')
					.appendTo(prodWrap);
				let nameWrap = $('<span style="flex:1;"/>').appendTo(row);
				$('<span/>').text(p.name).appendTo(nameWrap);
				// display_desc (Saso 2026-10-27): type-aware description from
				// the server — list desc for ticket products, own desc for
				// global drinks/merch. Server already sanitized (wp_kses_post).
				if (p.display_desc && $.trim(p.display_desc) !== '') {
					$('<span class="et-kasse-prod__desc" style="display:block;font-size:11px;color:#50575e;"/>').html(p.display_desc).appendTo(nameWrap);
				}
				$('<span/>').text(__kassePrice(parseInt(p.price_cents, 10) || 0)+(p.currency ? ' '+p.currency : '')).appendTo(row);
				// touch steppers (Saso 2026-10-26): minus/plus around the qty
				// field beats fiddling with a spin-less number input on
				// phones/tablets — one tap = one ticket
				let qtyWrap = $('<div class="et-btn-group" style="align-items:stretch;"/>').appendTo(row);
				$('<button type="button" class="et-btn-action et-kasse-prod__minus" aria-label="'+_x('Decrease quantity', 'label', 'event-tickets-with-ticket-scanner')+'" style="width:44px;height:40px;font-size:20px;line-height:1;padding:0;">&minus;</button>').appendTo(qtyWrap);
				$('<input type="number" class="et-kasse-prod__qty" min="0" max="100" value="' + kasseInitialQty(p) + '" data-product-id="'+parseInt(p.id, 10)+'" style="width:64px;text-align:center;border:none;box-shadow:none;background:#fff;height:40px;">').appendTo(qtyWrap);
				$('<button type="button" class="et-btn-action et-kasse-prod__plus" aria-label="'+_x('Increase quantity', 'label', 'event-tickets-with-ticket-scanner')+'" style="width:44px;height:40px;font-size:20px;line-height:1;padding:0;">+</button>').appendTo(qtyWrap);
			});
			__updateKasseTotals();
		};
		let __loadKasseProducts = lid => {
			if (!lid) {
				prodWrap.hide().empty();
				totalDiv.hide();
				cashDiv.hide();
				row2.show();
				return;
			}
			// cache-first: prefetched on Kasse entry — instant, no AJAX wait
			let cached = (KASSE_PRODUCTS_CACHE || {})[lid];
			let globals = (KASSE_PRODUCTS_CACHE || {})[0];
			if (typeof cached !== 'undefined' && typeof globals !== 'undefined') { __renderKasseProducts(cached.concat(globals)); return; }
			// race (dialog opened before the prefetch landed): show where the
			// products will appear, load once, then cache
			prodWrap.empty().show().append(_getSpinnerHTML());
			let done = 0, list = null, glob = [];
			let __merge = () => {
				if (done < 2) return;
				if (KASSE_PRODUCTS_CACHE !== null) {
					KASSE_PRODUCTS_CACHE[lid] = list || [];
					KASSE_PRODUCTS_CACHE[0] = glob;
				}
				__renderKasseProducts((list || []).concat(glob));
			};
			_makePost('getTicketProducts', {list_id: lid, aktiv: 1}, ret=>{
				list = (ret && ret.products) || []; done++; __merge();
			}, ()=>{
				done++; list = []; __merge(); // list failed → still show globals
			});
			_makePost('getTicketProducts', {list_id: 0, aktiv: 1}, ret=>{
				glob = (ret && ret.products) || []; done++; __merge();
			}, ()=>{
				done++; glob = []; __merge();
			});
			};
		let row2 = $('<div style="display:flex;gap:8px;align-items:center;margin-bottom:8px;"/>').appendTo(dlg);
		row2.append($('<label/>').text(_x('Amount', 'label', 'event-tickets-with-ticket-scanner')));
		$('<input type="number" class="et-kasse-form__amount" min="1" max="100" value="1" style="width:80px;"/>').appendTo(row2);
		let row3 = $('<div style="display:flex;gap:8px;align-items:center;margin-bottom:8px;"/>').appendTo(dlg);
		$('<input type="text" class="et-kasse-form__note" placeholder="'+_x('Payment note (cash, card, invoice)', 'label', 'event-tickets-with-ticket-scanner')+'" style="flex:1;"/>').appendTo(row3);
		let row4 = $('<div style="display:flex;gap:8px;align-items:center;"/>').appendTo(dlg);
		$('<input type="text" class="et-kasse-form__cname" placeholder="'+_x('Customer name (optional)', 'label', 'event-tickets-with-ticket-scanner')+'" style="flex:1;"/>').appendTo(row4);
		// products loader hooks in only now — row2/row4 exist (TDZ safety)
		sel.on('change', ()=>{ __loadKasseProducts(sel.val()); });
		__loadKasseProducts(sel.val());
		dlg.dialog({
			modal: true,
			width: 480,
			title: _x('Sell tickets', 'label', 'event-tickets-with-ticket-scanner'),
			buttons: [
				{text: _x('Sell — issue tickets (draft)', 'label', 'event-tickets-with-ticket-scanner'), click: function(){
					let _dlg = this;
					__kasseSell(false, $(_dlg));
				}},
				{text: _x('Sell & confirm payment', 'label', 'event-tickets-with-ticket-scanner'), click: function(){
					let _dlg = this;
					__kasseSell(true, $(_dlg));
				}},
				{text: _x('Close', 'label', 'event-tickets-with-ticket-scanner'), click: function(){ closeDialog(this); }}
			]
		});
	}

	function _displayFAQArea() {
		STATE = 'faq';
		DIV.html(_getSpinnerHTML());

		let questions = [
			{
				cat: "Getting Started",
				items: [
					{
						q: "How do I create my first ticket product?",
						t: '<p>In WooCommerce, create or edit a product. In the <b>Product data</b> panel you will find the <b>Event Ticket</b> tab. Check <b>This is a ticket</b> and assign a ticket list. Save the product. When a customer purchases this product and the order reaches the status "completed", a ticket with a unique QR code is generated automatically.</p><p>You can also check out <a href="https://youtu.be/yJcHMV7oAFc" target="_blank">this setup video</a> for a walkthrough.</p>'
					},
					{
						q: "What is the difference between free and premium?",
						t: '<p>The free version supports up to 32 tickets per product and includes the full ticket scanner, QR codes, PDF tickets, and WooCommerce integration.</p><p>The <b>premium version</b> removes the ticket limit and adds features like the visual ticket template designer (TWIG), ticket badges, seating plans, custom fields per ticket, and more.</p>'
					}
				]
			},
			{
				cat: "Ticket Scanner",
				items: [
					{
						q: "How do I share scanner access with my event staff?",
						t: '<p>Go to the plugin admin and click <b>Auth Tokens</b>. Create a new token and optionally restrict it to specific products. Your staff can scan the auth token QR code with the ticket scanner on their phone &mdash; it grants scanner access without needing a WordPress login.</p>'
					},
					{
						q: "How do I install the scanner as an app on my phone?",
						t: '<p>The ticket scanner supports <b>PWA</b> (Progressive Web App). Enable the option <b>ticketScannerPWA</b> in the plugin settings. Then open the scanner URL in Chrome or Safari and use "Add to Home Screen". It will behave like a native app with its own icon and fullscreen mode.</p>'
					},
					{
						q: "What are scanner presets and which should I use?",
						t: '<p>Scanner presets are quick-access buttons at the top of the scanner that configure multiple options at once. The most popular presets:</p><ul><li><b>Fast Mode</b> &mdash; enables <b>ticketScannerScanAndRedeemImmediately</b> and <b>ticketScannerStartCamWithoutButtonClicked</b> so scanning and redeeming happens in one step without extra taps.</li><li><b>Info Mode</b> &mdash; shows full ticket details before redeeming, useful for checking names or seat numbers.</li></ul><p>You can also toggle <b>ticketScannerHideTicketInformation</b> and <b>ticketScannerVibrate</b> (haptic feedback) individually.</p>'
					},
					{
						q: "Can I use a hardware barcode scanner?",
						t: '<p>Yes. The ticket scanner page has a text input field. Any USB or Bluetooth barcode/QR scanner that acts as a keyboard input device will work. Simply focus the input field and scan &mdash; the code is entered and submitted automatically.</p>'
					}
				]
			},
			{
				cat: "Tickets & PDF",
				items: [
					{
						q: "How do I customize the ticket PDF design?",
						t: '<p>The plugin uses <b>TWIG templates</b> for PDF rendering. In the plugin options, you can find the <b>Ticket Template Designer</b> section. Use the test designer to preview changes live. You have access to variables like <code>TICKET</code>, <code>ORDER</code>, <code>PRODUCT</code>, and <code>METAOBJ</code>.</p><p>Options like <b>wcTicketSizeWidth</b>, <b>wcTicketSizeHeight</b>, <b>wcTicketPDFBackgroundColor</b>, and <b>wcTicketPDFFullBleed</b> let you control the page layout. The premium version includes the visual template designer.</p>'
					},
					{
						q: "How do I let customers download all tickets as one PDF?",
						t: '<p>Enable one or more of these options to show a "Download all tickets" button:</p><ul><li><b>wcTicketDisplayDownloadAllTicketsPDFButtonOnMail</b> &mdash; link in the order confirmation email</li><li><b>wcTicketDisplayDownloadAllTicketsPDFButtonOnCheckout</b> &mdash; on the checkout thank-you page</li><li><b>wcTicketDisplayDownloadAllTicketsPDFButtonOnOrderdetail</b> &mdash; on the "My Account" order detail page</li></ul><p>The customer can then download a single PDF containing all tickets from the order.</p>'
					}
				]
			},
			{
				cat: "WooCommerce",
				items: [
					{
						q: "How do I let customers choose their event date?",
						t: '<p>Edit your ticket product and enable the <b>Day Chooser</b> checkbox in the Event Ticket tab. Configure the start/end date range and optionally exclude specific weekdays. The customer will see a date picker on the product page and must choose a date before adding to cart.</p><p>Use <b>wcTicketLabelCartForDaychooser</b> to customize the label shown in the cart.</p>'
					},
					{
						q: "How do I handle refunds &mdash; what happens to the ticket?",
						t: '<p>Two options control this:</p><ul><li><b>wcRestrictFreeCodeByOrderRefund</b> &mdash; clears the ticket when the entire order is refunded or deleted</li><li><b>wcassignmentOrderItemRefund</b> &mdash; clears the ticket when an individual line item is refunded</li></ul><p>When a ticket is "cleared", it becomes invalid and cannot be scanned anymore. The ticket code is released back to the pool.</p>'
					},
					{
						q: "Can I auto-complete orders that only contain tickets?",
						t: '<p>Yes. Enable the option <b>wcTicketSetOrderToCompleteIfAllOrderItemsAreTickets</b>. When all items in the order are ticket products and the order reaches "processing" status (payment received), it is automatically set to "completed". This triggers ticket generation without manual intervention. Unpaid orders are not affected.</p>'
					},
					{
						q: "Can customers redeem their own ticket?",
						t: '<p>Yes. Enable the option <b>wcTicketShowRedeemBtnOnTicket</b> to show a redeem button on the ticket detail page. This is useful for self-check-in scenarios. You can also set <b>wcTicketRedirectUser</b> and <b>wcTicketRedirectUserURL</b> to redirect the customer to a specific page after redemption.</p>'
					}
				]
			},
			{
				cat: "Validation & Security",
				items: [
					{
						q: "How do I prevent tickets from being scanned too early or too late?",
						t: '<p>Set event start and end dates on your ticket product. Then configure these options:</p><ul><li><b>wcTicketDontAllowRedeemTicketBeforeStart</b> &mdash; blocks scanning before the event starts</li><li><b>wcTicketOffsetAllowRedeemTicketBeforeStart</b> &mdash; allow scanning X hours before start (e.g. 2 hours early for entry)</li><li><b>wcTicketAllowRedeemTicketAfterEnd</b> &mdash; allow or block scanning after the event ends</li></ul><p>You can customize the error messages shown via <b>wcTicketTransTicketNotValidToEarly</b> and <b>wcTicketTransTicketNotValidToLate</b>.</p>'
					},
					{
						q: "How do I allow multi-use tickets (day passes, memberships)?",
						t: '<p>Edit your ticket product and set the <b>Max redeem amount</b> field in the Event Ticket tab. Set it to the number of times a ticket can be scanned (e.g. 30 for a monthly pass). Set it to <b>0</b> for unlimited scans.</p><p>The scanner will show how many times the ticket has been used (e.g. "Used 5 of 30").</p>'
					}
				]
			},
			{
				cat: "Advanced",
				items: [
					{
						q: "How do I use webhooks to connect to external systems?",
						t: '<p>Enable <b>webhooksActiv</b> in the plugin options. Then configure URLs for the events you want to be notified about:</p><ul><li><b>webhookURLsetused</b> &mdash; ticket redeemed for the first time</li><li><b>webhookURLaddwcticketsold</b> &mdash; new ticket sold via WooCommerce</li><li><b>webhookURLaddwcticketredeemed</b> / <b>webhookURLaddwcticketunredeemed</b> &mdash; ticket redeemed or unredeemed</li></ul><p>The plugin sends a POST request with ticket data as JSON to the configured URL. You can use this to sync with CRM systems, access control, or analytics tools.</p>'
					},
					{
						q: "How to use own page with ticket scanner and have the QR code redirect to it?",
						t: "<p>You set up a page with the ticket scanner shortcode 'sasoEventTicketsValidator_ticket_scanner'.<br>Then adjust the URL for your tickets (scanner is included). The only option for now is the wcTicketCompatibilityModeURLPath. But this also changes the detail page of the ticket. Basically the system is adding to this URL just the '/scanner/?code='.</p><p>If you do not want this, you can adjust the QR content with the option <b>qrOwnQRContent</b>.</p><p>Set it to have the content:<br>https://domain-and-path/scanner/?code={WC_TICKET__PUBLIC_TICKET_ID}</p>"
					},
					{
						q: "How to display meta information of the purchased item?",
						t: 'You can display the meta information of the item with TWIG.<br>Try TWIG code in the ticket template test designer, to see if this helps. First it is a good idea to check the whole meta values. You can achieve this, by displaying the values as JSON with this code.<p><b>{% for item_id, item in ORDER.get_items %}<br>{{ item.get_meta_data|json_encode() }}<br>{% endfor %}</b></p><p>You will see the key value pairs. Then grab your values. E.g.</p><p><b>{%- for item_id, item in ORDER.get_items -%}<br>{%- if item_id == METAOBJ.woocommerce.item_id -%}<br>&lt;br&gt;Date: {{ item.get_meta("Booked From", true) }} - {{ item.get_meta("Booked To", true) }}<br>{%- endif -%}<br>{%- endfor -%}</b></p>'
					}
				]
			},
			{
				cat: "Troubleshooting",
				items: [
					{
						q: "PDF is not rendering - critical error",
						t: '<p>The used PDF library cannot handle all the fancy HTML and CSS. Using these in the product description can lead to an error. If the ticket detail page is working, but the PDF not then you can try to remove the HTML tags or use the option to not print the product description to the ticket.<br>Please set the option <b>wcTicketPDFStripHTML</b> to remove the HTML and retry the PDF by reloading the browser or click again.</p><p>If your system is not live yet, you can use the debug mode first to see which HTML tags are used. The basics HTML tags are working well.</p><p>Try the option to remove the not supported HTML tags - this is not always great, because it removes the HTML tags that Wordpress is not supporting and could still lead to PDF issues, but a great start.<br>If this was not helping, then remove please the HTML tags in your product description for a test. You can also just deactivate the option <b>wcTicketDisplayShortDesc</b> to not use the short description of the product for a test.</p>'
					},
					{
						q: "Receiving 404 error page if calling the ticket view and/or PDF",
						t: '<p>Some installations have issues to open the ticket details view and/or the ticket scanner.<br>This could be because of your theme, other plugins or more stricter security settings.</p><p>If you experience to see the "file not found" page (404), then it could help if your activate the compatibility mode in the options.</p><p>For this configure the option <b>wcTicketCompatibilityModeURLPath</b> and/or <b>wcTicketCompatibilityMode</b>.</p><p>If this do not help, then the plugin will not work with your installation for now.</p>'
					},
					{
						q: "How to ask for a value of your ticket?",
						t: '<p>You can setup your product to ask your customer for up to 2 values. Free text and a value chosen from a dropdown.<br>You can checkout how it is done with <a href="https://youtu.be/2vTV39wgWNE" target="_blank">this video</a>.</p>'
					},
					{
						q: "(Pre)Create order with tickets in the backend",
						t: '<p>You can also checkout <a href="https://youtu.be/VxUV-s-SIpA" target="_blank">this video here</a>.<br>This video shows how to create an order from the backend and generate the tickets.<br>This approach is also good for free tickets. So you can create the order and have valid tickets. Do not forget to set the order to a redeemable status. The default is "completed".</p>'
					}
				]
			}
		];

		let div = $('<div>');
		div.append("<h2>FAQ</h2>");
		let div2 = $('<div class="et-card">').appendTo(div);
		div2.append(getUseFulVideosHTML()+'<br><br>');

		questions.forEach(cat => {
			div2.append($('<h2 style="margin:25px 0 10px 0;padding-bottom:5px;border-bottom:2px solid #ddd;">').text(cat.cat));
			cat.items.forEach(v => {
				let clicked = false;
				div2.append($('<h3 style="cursor:pointer;margin:5px 0;">').html("+ "+v.q).on("click",e=>{
					f1.css("display", clicked ? "none" : "block");
					clicked = !clicked;
				}));
				let f1 = $('<div style="display:none;padding:0 0 15px 15px;">').html(v.t).appendTo(div2);
			});
		});

		DIV.html(getBackButtonDiv());
		DIV.append(div);
	}

	function _displaySeatingplanArea() {
		STATE = 'seatingplan';
		let div = $('<div>').html(_getSpinnerHTML());
		const version = system.is_debug ? new Date().getTime() : myAjax._plugin_version;
		const jsFile = 'js/seating_admin.js?v=' + version;
		const cssFile = 'css/seating_admin';

		addStyleTag(myAjax._plugin_home_url + '/' + cssFile + '.css?v=' + version, 'saso_seating_admin_css');

		// Load JS if not already loaded (or always in debug mode)
		if (!system.is_debug && system.DYNJS[jsFile]) {
			sasoEventtickets_js_seating_admin(myAjax, getHelperFunktions()).initAdmin(div);
		} else {
			console.log('Loading seating admin JS: ' + jsFile);
			$.getScript(myAjax._plugin_home_url + '/' + jsFile, (data) => {
				system.DYNJS[jsFile] = data;
				sasoEventtickets_js_seating_admin(myAjax, getHelperFunktions()).initAdmin(div);
			});
		}

		return div;
	}
	function _renderLicenseStatus(container, info) {
		container.html('');
		if (!info || typeof info === 'undefined') {
			container.append('<div class="et-kv-row"><span class="et-kv-label">'+__('Status', 'event-tickets-with-ticket-scanner')+'</span><span class="et-badge" style="background:#f3f4f6;color:#6b7280;">'+__('Not checked yet', 'event-tickets-with-ticket-scanner')+'</span></div>');
			return;
		}
		let statusLabel, badgeClass;
		if (typeof info.active !== 'undefined') {
			statusLabel = info.active ? __('Active', 'event-tickets-with-ticket-scanner') : __('Inactive', 'event-tickets-with-ticket-scanner');
			badgeClass = info.active ? 'et-badge-success' : 'et-badge-danger';
		} else if (info.subscription_type === 'lifetime' || info.timestamp == -1) {
			statusLabel = __('Active', 'event-tickets-with-ticket-scanner') + ' (Lifetime)';
			badgeClass = 'et-badge-success';
		} else if (info.timestamp > 0 && info.timestamp * 1000 > Date.now()) {
			statusLabel = __('Active', 'event-tickets-with-ticket-scanner');
			badgeClass = 'et-badge-success';
		} else if (info.timestamp > 0) {
			statusLabel = __('Expired', 'event-tickets-with-ticket-scanner');
			badgeClass = 'et-badge-danger';
		} else {
			statusLabel = __('Not checked yet', 'event-tickets-with-ticket-scanner');
			badgeClass = '';
		}
		container.append('<div class="et-kv-row"><span class="et-kv-label">'+__('Status', 'event-tickets-with-ticket-scanner')+'</span><span class="et-badge '+badgeClass+'">'+statusLabel+'</span></div>');
		if (info.last_success && parseInt(info.last_success) > 0) {
			let lastDate = new Date(parseInt(info.last_success) * 1000);
			container.append('<div class="et-kv-row"><span class="et-kv-label">'+__('Last successful check', 'event-tickets-with-ticket-scanner')+'</span><span class="et-kv-value">'+lastDate.toLocaleString()+'</span></div>');
		}
		if (info.expiration_date && info.expiration_date !== '') {
			container.append('<div class="et-kv-row"><span class="et-kv-label">'+__('Expiration date', 'event-tickets-with-ticket-scanner')+'</span><span class="et-kv-value">'+info.expiration_date+'</span></div>');
		}
		if (info.subscription_type && info.subscription_type !== '') {
			container.append('<div class="et-kv-row"><span class="et-kv-label">'+__('Subscription type', 'event-tickets-with-ticket-scanner')+'</span><span class="et-kv-value" style="text-transform:capitalize;">'+info.subscription_type+'</span></div>');
		}
		let failures = parseInt(info.consecutive_failures || 0);
		if (failures > 0) {
			container.append('<div class="et-kv-row"><span class="et-kv-label">'+__('Consecutive failures', 'event-tickets-with-ticket-scanner')+'</span><span class="et-badge et-badge-danger">'+failures+'</span></div>');
		}
		if (parseInt(info.notvalid || 0) > 0) {
			container.append('<div class="et-kv-row"><span class="et-kv-label">'+__('Server flagged as not valid', 'event-tickets-with-ticket-scanner')+'</span><span class="et-badge et-badge-danger">'+__('Yes', 'event-tickets-with-ticket-scanner')+'</span></div>');
		}
	}

	function _displaySupportInfoArea() {
		STATE = 'support';
		DIV.html(_getSpinnerHTML());
		getOptionsFromServer(reply=>{
			let newline = '<br>';
			let div_stats = $('<div/>').html(_getSpinnerHTML());
			let statsData = null;

			_makeGet('getSupportInfos', {}, infos=>{
				statsData = infos.amount;
				let statsRows = '';
				statsRows += '<div class="et-kv-row"><span class="et-kv-label">Ticket Counter</span><span class="et-kv-value">'+reply.infos.ticket.counter+'</span></div>';
				statsRows += '<div class="et-kv-row"><span class="et-kv-label">Codes</span><span class="et-kv-value">'+infos.amount.codes+'</span></div>';
				statsRows += '<div class="et-kv-row"><span class="et-kv-label">Lists</span><span class="et-kv-value">'+infos.amount.lists+'</span></div>';
				statsRows += '<div class="et-kv-row"><span class="et-kv-label">IPs</span><span class="et-kv-value">'+infos.amount.ips+'</span></div>';
				div_stats.html('<div class="et-kv-table">'+statsRows+'</div>');
				// Update textarea with stats
				if (typeof supportTextarea !== 'undefined') {
					supportTextarea.val(_buildSupportText());
				}
			});

			let data = reply.options; // options values
			let versions = reply.versions;

			DIV.html(getBackButtonDiv());

			// ── Quick Links row ──
			let quickLinks = $('<div class="et-support-quicklinks">').appendTo(DIV);
			$('<a class="et-card et-support-link" href="https://vollstart.com/event-tickets-with-ticket-scanner/docs/" target="_blank"><span class="dashicons dashicons-book" ></span><div><strong>Documentation</strong><span>'+__('Visit the full plugin docs', 'event-tickets-with-ticket-scanner')+'</span></div></a>').appendTo(quickLinks);
			// Der AI-Support-Bot ist ausgeblendet, solange der GPT nicht gepflegt wird -
			// eine veraltete Auskunft ist schlechter als gar keine. Wieder einblenden:
			// https://chatgpt.com/g/g-6819d8f68338819193a4be7e7973cce0-event-tickets-support-gpt
			$('<a class="et-card et-support-link" href="https://vollstart.com/posts/category/eventticketupdates/" target="_blank"><span class="dashicons dashicons-megaphone" ></span><div><strong>Release Notes</strong><span>'+__('See latest updates', 'event-tickets-with-ticket-scanner')+'</span></div></a>').appendTo(quickLinks);
			$('<div class="et-card et-support-link" style="cursor:default;"><span class="dashicons dashicons-email" ></span><div><strong>Support Email</strong><span>support@vollstart.com</span></div></div>').appendTo(quickLinks);
			$('<a class="et-card et-support-link" href="https://wordpress.org/support/plugin/event-tickets-with-ticket-scanner/reviews?rate=5#new-post" target="_blank"><span class="dashicons dashicons-star-filled"></span><div><strong>Rate this Plugin</strong><span>'+__('Help us with a 5-star review on WordPress.org', 'event-tickets-with-ticket-scanner')+'</span></div></a>').appendTo(quickLinks);

			// ── Useful Videos ──
			DIV.append(getUseFulVideosHTML);

			// ── Two-column layout: left = System Info, right = License + Date + Stats ──
			let row1 = $('<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;align-items:start;">').appendTo(DIV);
			let row1Right = $('<div style="display:flex;flex-direction:column;gap:16px;">').appendTo(row1);

			// ── System Info Card (left) ──
			let sysCard = $('<div class="et-card">').appendTo(row1);
			sysCard.append('<div class="et-card-header"><span class="dashicons dashicons-info-outline" style="margin-right:6px;"></span>'+__('Support Context Information', 'event-tickets-with-ticket-scanner')+'</div>');
			sysCard.append('<p style="color:var(--et-text-secondary);font-size:13px;margin-bottom:12px;">'+__('Please copy the following information, so that we can support you better and faster. Remove any critical information if needed.', 'event-tickets-with-ticket-scanner')+'</p>');

			// ── License Card (right) — status only; the premium plugin owns the
			// license check itself (basic is on WordPress.org and stays offline).
			if (versions.premium != "" || isPremium() || _getOptions_Versions_getByKey('isOldPremiumDetected')) {
				let licenseCard = $('<div class="et-card">').appendTo(row1Right);
				licenseCard.append('<div class="et-card-header"><span class="dashicons dashicons-admin-network" style="margin-right:6px;"></span>'+__('License Status', 'event-tickets-with-ticket-scanner')+'</div>');
				let licenseStatusDiv = $('<div>').appendTo(licenseCard);
				_renderLicenseStatus(licenseStatusDiv, reply.infos.premium_expiration);
				let licenseBtnRow = $('<div style="display:flex;gap:8px;align-items:center;margin-top:12px;">').appendTo(licenseCard);
				let recheckBtn = $('<button class="button button-secondary">').html(__('Refresh Status', 'event-tickets-with-ticket-scanner'));
				recheckBtn.on('click', function() {
					recheckBtn.prop('disabled', true).html(__('Checking...', 'event-tickets-with-ticket-scanner'));
					_makePost('recheckLicense', {}, function(result) {
						recheckBtn.prop('disabled', false).html(__('Refresh Status', 'event-tickets-with-ticket-scanner'));
						if (result) _renderLicenseStatus(licenseStatusDiv, result);
					}, function() {
						recheckBtn.prop('disabled', false).html(__('Refresh Status', 'event-tickets-with-ticket-scanner'));
					});
				});
				licenseBtnRow.append(recheckBtn);
			}

			// System info table (appended to sysCard defined above)
			let sysRows = '';
			sysRows += '<div class="et-kv-row"><span class="et-kv-label">WordPress</span><span class="et-kv-value">'+versions.wp+'</span></div>';
			sysRows += '<div class="et-kv-row"><span class="et-kv-label">Requires WP</span><span class="et-kv-value">'+versions.requires_wp+'</span></div>';
			sysRows += '<div class="et-kv-row"><span class="et-kv-label">Tested up to</span><span class="et-kv-value">'+versions.tested_up_to+'</span></div>';
			sysRows += '<div class="et-kv-row"><span class="et-kv-label">PHP</span><span class="et-kv-value">'+versions.php+'</span></div>';
			sysRows += '<div class="et-kv-row"><span class="et-kv-label">Requires PHP</span><span class="et-kv-value">'+versions.requires_php+'</span></div>';
			sysRows += '<div class="et-kv-row"><span class="et-kv-label">MySQL/MariaDB</span><span class="et-kv-value">'+versions.mysql+'</span></div>';
			if (versions.sql_mode) {
				sysRows += '<div class="et-kv-row"><span class="et-kv-label">SQL Mode</span><span class="et-kv-value" style="font-family:monospace;font-size:12px;">'+versions.sql_mode+'</span></div>';
			}
			sysRows += '<div class="et-kv-row"><span class="et-kv-label">Basic Plugin</span><span class="et-kv-value">'+versions.basic+'</span></div>';
			sysRows += '<div class="et-kv-row"><span class="et-kv-label">Basic DB</span><span class="et-kv-value">'+versions.db+'</span></div>';
			if (versions.first_activated_at) {
				sysRows += '<div class="et-kv-row"><span class="et-kv-label">First Activated</span><span class="et-kv-value">'+_formatActivationDate(versions.first_activated_at)+'</span></div>';
			}
			if (versions.premium != "") {
				sysRows += '<div class="et-kv-row"><span class="et-kv-label">Premium License Key</span><span class="et-kv-value" style="font-family:monospace;font-size:12px;">'+versions.premium_serial+'</span></div>';
				sysRows += '<div class="et-kv-row"><span class="et-kv-label">Premium Plugin</span><span class="et-kv-value">'+versions.premium+'</span></div>';
				sysRows += '<div class="et-kv-row"><span class="et-kv-label">Premium DB</span><span class="et-kv-value">'+versions.premium_db+'</span></div>';
			}
			sysCard.append('<div class="et-kv-table">'+sysRows+'</div>');

			// ── Copy-able Support Text ──
			// Build plain-text version of ALL support info for easy copy-paste
			function _buildSupportText() {
				let lines = [];
				lines.push('=== Support Context Information ===');
				lines.push('WordPress Version: '+versions.wp);
				lines.push('Requires WP: '+versions.requires_wp);
				lines.push('Tested up to: '+versions.tested_up_to);
				lines.push('PHP Version: '+versions.php);
				lines.push('Requires PHP: '+versions.requires_php);
				lines.push('MySQL/MariaDB Version: '+versions.mysql);
				if (versions.sql_mode) {
					lines.push('SQL Mode: '+versions.sql_mode);
				}
				lines.push('Product: Event Tickets with WooCommerce');
				lines.push('Basic Plugin Version: '+versions.basic);
				lines.push('Basic DB Version: '+versions.db);
				if (versions.first_activated_at) {
					lines.push('First Activated: '+_formatActivationDate(versions.first_activated_at));
				}
				if (versions.premium != "") {
					lines.push('Premium License Key: '+versions.premium_serial);
					lines.push('Premium Plugin Version: '+versions.premium);
					lines.push('Premium DB Version: '+versions.premium_db);
				}
				lines.push('');
				lines.push('=== Date & Timezone ===');
				lines.push('Default Timezone: '+versions.date_default_timezone);
				lines.push('WP Timezone: '+versions.date_WP_timezone);
				lines.push('WP Timezone Full: '+versions.date_WP_timezone_time);
				lines.push('Your Date: '+versions.date_default_timezone_time);
				lines.push('UTC Date: '+versions.date_UTC_timezone_time);
				lines.push('');
				lines.push('=== Stats ===');
				lines.push('Ticket Counter: '+reply.infos.ticket.counter);
				if (statsData) {
					lines.push('Codes: '+statsData.codes);
					lines.push('Lists: '+statsData.lists);
					lines.push('IPs: '+statsData.ips);
				}
				lines.push('');
				lines.push('=== URLs ===');
				lines.push('Multisite: '+reply.infos.site.is_multisite);
				lines.push('Home: '+reply.infos.site.home);
				lines.push('Network Home: '+reply.infos.site.network_home);
				lines.push('Site URL: '+reply.infos.site.site_url);
				lines.push('');
				lines.push('=== Ticket URLs ===');
				var _ownPath = (_getOptions_getValByKey("wcTicketCompatibilityModeURLPath")||'').replace(/^\/+|\/+$/g,'');
				lines.push('Detail Own URL: '+(_ownPath ? reply.infos.site.home+'/'+_ownPath : '(not set — "Ticket detail URL path" option is empty, compatibility mode off)'));
				lines.push('Scanner Own URL: '+(_ownPath ? reply.infos.site.home+'/'+_ownPath+'/scanner/' : '(not set — "Ticket detail URL path" option is empty, compatibility mode off)'));
				lines.push('Detail Default URL: '+reply.infos.ticket.ticket_base_url);
				lines.push('Scanner Default: '+reply.infos.ticket.ticket_scanner_path);
				lines.push('Detail Plugin Path: '+reply.infos.ticket.ticket_detail_path);
				lines.push('Scanner Plugin Path: '+reply.infos.ticket.ticket_detail_path+'scanner/');
				return lines.join('\n');
			}
			let supportText = _buildSupportText();
			let copyArea = $('<div style="margin-top:16px;">').appendTo(sysCard);
			let copyBtnRow = $('<div style="display:flex;gap:8px;align-items:center;margin-bottom:8px;">').appendTo(copyArea);
			let copyBtn = $('<button class="button button-secondary">').html('<span class="dashicons dashicons-clipboard" style="vertical-align:middle;margin-right:4px;font-size:16px;"></span>'+__('Copy to clipboard', 'event-tickets-with-ticket-scanner'));
			let copyStatus = $('<span style="font-size:13px;">');
			copyBtnRow.append(copyBtn).append(copyStatus);
			copyBtn.on('click', function() {
				supportTextarea[0].select();
				if (navigator.clipboard) {
					navigator.clipboard.writeText(supportTextarea.val()).then(()=>{
						copyStatus.html('<span class="et-badge et-badge-success">Copied!</span>');
						setTimeout(()=>{ copyStatus.html(''); }, 2000);
					});
				} else {
					document.execCommand('copy');
					copyStatus.html('<span class="et-badge et-badge-success">Copied!</span>');
					setTimeout(()=>{ copyStatus.html(''); }, 2000);
				}
			});
			let supportTextarea = $('<textarea readonly class="et-support-textarea">').val(supportText).appendTo(copyArea);

			// ── Date & Timezone Card ──
			let dateCard = $('<div class="et-card">').appendTo(row1Right);
			dateCard.append('<div class="et-card-header"><span class="dashicons dashicons-clock" style="margin-right:6px;"></span>Date &amp; Timezone</div>');
			let dateRows = '';
			dateRows += '<div class="et-kv-row"><span class="et-kv-label">Default Timezone</span><span class="et-kv-value">'+versions.date_default_timezone+'</span></div>';
			dateRows += '<div class="et-kv-row"><span class="et-kv-label">WP Timezone</span><span class="et-kv-value">'+versions.date_WP_timezone+'</span></div>';
			dateRows += '<div class="et-kv-row"><span class="et-kv-label">WP Timezone Full</span><span class="et-kv-value">'+versions.date_WP_timezone_time+'</span></div>';
			dateRows += '<div class="et-kv-row"><span class="et-kv-label">Your Date</span><span class="et-kv-value">'+versions.date_default_timezone_time+'</span></div>';
			dateRows += '<div class="et-kv-row"><span class="et-kv-label">UTC Date</span><span class="et-kv-value">'+versions.date_UTC_timezone_time+'</span></div>';
			dateCard.append('<div class="et-kv-table">'+dateRows+'</div>');

			// ── Stats Card ──
			let statsCard = $('<div class="et-card">').appendTo(row1Right);
			statsCard.append('<div class="et-card-header"><span class="dashicons dashicons-chart-bar" style="margin-right:6px;"></span>Stats</div>');
			statsCard.append(div_stats);

			// ── Two-column row: URLs + Libraries ──
			let row3 = $('<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;align-items:start;">').appendTo(DIV);

			// ── URLs Card ──
			let urlsCard = $('<div class="et-card">').appendTo(row3);
			urlsCard.append('<div class="et-card-header"><span class="dashicons dashicons-admin-links" style="margin-right:6px;"></span>URLs</div>');
			let urlRows = '';
			urlRows += '<div class="et-kv-row"><span class="et-kv-label">Multisite</span><span class="et-kv-value">'+reply.infos.site.is_multisite+'</span></div>';
			urlRows += '<div class="et-kv-row"><span class="et-kv-label">Home</span><span class="et-kv-value" style="word-break:break-all;">'+reply.infos.site.home+'</span></div>';
			urlRows += '<div class="et-kv-row"><span class="et-kv-label">Network Home</span><span class="et-kv-value" style="word-break:break-all;">'+reply.infos.site.network_home+'</span></div>';
			urlRows += '<div class="et-kv-row"><span class="et-kv-label">Site URL</span><span class="et-kv-value" style="word-break:break-all;">'+reply.infos.site.site_url+'</span></div>';
			urlsCard.append('<div class="et-kv-table">'+urlRows+'</div>');

			// Ticket URLs sub-section
			urlsCard.append('<div class="et-card-header" style="margin-top:16px;"><span class="dashicons dashicons-tickets-alt" style="margin-right:6px;"></span>Ticket URLs</div>');
			let ticketUrlRows = '';
			let _ownPath = (_getOptions_getValByKey("wcTicketCompatibilityModeURLPath")||'').replace(/^\/+|\/+$/g,'');
			ticketUrlRows += '<div class="et-kv-row"><span class="et-kv-label">Detail Own URL</span><span class="et-kv-value" style="word-break:break-all;">'+(_ownPath ? reply.infos.site.home+'/'+_ownPath : '<i>'+__('(not set — "Ticket detail URL path" option is empty, compatibility mode off)', 'event-tickets-with-ticket-scanner')+'</i>')+'</span></div>';
			ticketUrlRows += '<div class="et-kv-row"><span class="et-kv-label">Scanner Own URL</span><span class="et-kv-value" style="word-break:break-all;">'+(_ownPath ? reply.infos.site.home+'/'+_ownPath+'/scanner/' : '<i>'+__('(not set — "Ticket detail URL path" option is empty, compatibility mode off)', 'event-tickets-with-ticket-scanner')+'</i>')+'</span></div>';
			ticketUrlRows += '<div class="et-kv-row"><span class="et-kv-label">Detail Default URL</span><span class="et-kv-value" style="word-break:break-all;">'+reply.infos.ticket.ticket_base_url+'</span></div>';
			ticketUrlRows += '<div class="et-kv-row"><span class="et-kv-label">Scanner Default</span><span class="et-kv-value" style="word-break:break-all;">'+reply.infos.ticket.ticket_scanner_path+'</span></div>';
			ticketUrlRows += '<div class="et-kv-row"><span class="et-kv-label">Detail Plugin Path</span><span class="et-kv-value" style="word-break:break-all;">'+reply.infos.ticket.ticket_detail_path+'</span></div>';
			ticketUrlRows += '<div class="et-kv-row"><span class="et-kv-label">Scanner Plugin Path</span><span class="et-kv-value" style="word-break:break-all;">'+reply.infos.ticket.ticket_detail_path+'scanner/</span></div>';
			if (reply.infos.congress) {
				ticketUrlRows += '<div class="et-kv-row"><span class="et-kv-label">Congress URL</span><span class="et-kv-value" style="word-break:break-all;">'+reply.infos.congress.url_pattern+(reply.infos.congress.active ? '' : ' <i>('+__('congress page disabled in options', 'event-tickets-with-ticket-scanner')+')</i>')+'</span></div>';
			}
			urlsCard.append('<div class="et-kv-table">'+ticketUrlRows+'</div>');

			// ── Error Logs Card ──
			let errorCard = $('<div class="et-card">').appendTo(DIV);
			errorCard.append('<div class="et-card-header"><span class="dashicons dashicons-warning" style="color:var(--et-danger);margin-right:6px;"></span>Error Logs</div>');
			let tabelle_errorlogs_datatable;
			let _errToolbar = $('<div class="et-toolbar">').css('margin-bottom','12px');
			let _errGrpUtil = $('<div class="et-btn-group">').appendTo(_errToolbar);
			$('<button>').html(__('Refresh table', 'event-tickets-with-ticket-scanner')).addClass("button-secondary").on("click", ()=>{
				tabelle_errorlogs_datatable.ajax.reload();
			}).appendTo(_errGrpUtil);
			$('<button>').html('<span class="dashicons dashicons-download" style="vertical-align:middle;margin-right:2px;font-size:16px;"></span>'+__('Export CSV', 'event-tickets-with-ticket-scanner')).addClass("button-secondary").on("click", ()=>{
				window.open(_requestURL('downloadErrorLogsCSV'), '_blank');
			}).appendTo(_errGrpUtil);
			let _errGrpDanger = $('<div class="et-btn-group et-btn-group--danger">').appendTo(_errToolbar);
			$('<button>').html(__('Empty table', 'event-tickets-with-ticket-scanner')).addClass("sngmbh_btn-delete").on("click", ()=>{
				LAYOUT.renderYesNo(__('Empty table', 'event-tickets-with-ticket-scanner'), sprintf(/* translators: %s: name of ticket table */__('Do you want to empty the "%s" table? All data will be lost.', 'event-tickets-with-ticket-scanner'), _x("Error Logs", 'title', 'event-tickets-with-ticket-scanner')), ()=>{
					LAYOUT.renderYesNo(__('Empty table - last chance', 'event-tickets-with-ticket-scanner'), sprintf(/* translators: %s: name of ticket table */__('Are you sure? You will not be able to restore the data, except you have a backup of your database. All data will be lost.', 'event-tickets-with-ticket-scanner'), _x("Error Logs", 'title', 'event-tickets-with-ticket-scanner')), ()=>{
						_makeGet('emptyTableErrorLogs', null, ()=>{
						tabelle_errorlogs_datatable.ajax.reload();
						});
					});
				});
			}).appendTo(_errGrpDanger);
			_errToolbar.appendTo(errorCard);

			let div_tabelle = $('<div>').appendTo(errorCard);

			// ── Libraries Card ──
			let libCard = $('<div class="et-card">').appendTo(row3);
			let label_version = _x('Version', 'label', 'event-tickets-with-ticket-scanner');
			libCard.append('<div class="et-card-header"><span class="dashicons dashicons-admin-plugins" style="margin-right:6px;"></span>Used Libraries</div>');
			libCard.append('<ul class="et-lib-list">'
				+'<li><span class="et-lib-name">jQuery</span> <span class="et-badge et-badge-purple">'+jQuery.fn.jquery+'</span></li>'
				+'<li><span class="et-lib-name">jQuery UI</span> <span class="et-badge et-badge-purple">'+jQuery.ui.version+'</span></li>'
				+'<li><span class="et-lib-name">PHP TWIG</span> <span class="et-badge et-badge-purple">3.22.0</span></li>'
				+'<li><span class="et-lib-name">PHP QR Code</span> <span class="et-badge et-badge-purple">1.1.4</span></li>'
				+'<li><span class="et-lib-name">FPDI</span> <span class="et-badge et-badge-purple">2.3.7</span></li>'
				+'<li><span class="et-lib-name">FPDF</span> <span class="et-badge et-badge-purple">1.85</span></li>'
				+'<li><span class="et-lib-name">TCPDF</span> <span class="et-badge et-badge-purple">6.3.2</span></li>'
				+'<li><span class="et-lib-name">QR Scanner</span> <span class="et-badge et-badge-purple">1.4.2</span></li>'
				+'<li><span class="et-lib-name">DataTables</span> <span class="et-badge et-badge-purple">1.10.21</span></li>'
				+'<li><span class="et-lib-name">Raphael</span> <span class="et-badge et-badge-purple">2.3.0</span></li>'
				+'<li><span class="et-lib-name">Ace Editor</span></li>'
				+'<li><span class="et-lib-name">html5-qrcode</span> <span class="et-badge et-badge-purple">2.3.8</span></li>'
				+'</ul>');

			// ── Options Dump ──
			let optCard = $('<div class="et-card">').appendTo(DIV);
			optCard.append('<div class="et-card-header"><span class="dashicons dashicons-admin-generic" style="margin-right:6px;"></span>Options</div>');
			let optionsContainer = $('<div/>').appendTo(optCard);
			$('<button/>').addClass("button button-secondary").html(__('Show all options', 'event-tickets-with-ticket-scanner')).appendTo(optionsContainer).on("click", function(){
				$(this).remove();
				let optTable = $('<div class="et-kv-table">');
				data.forEach(v=>{
					if (v.type != 'heading' && v.key != "serial") {
						if (v.additional && v.additional.doNotRender && v.additional.doNotRender === 1) {}
						else {
							let value = v.value;
							let def = '';
							if (value == '') {
								def = ' (DEFAULT)';
								value = v.default;
							}
							optTable.append('<div class="et-kv-row"><span class="et-kv-label" style="font-family:monospace;font-size:11px;">'+v.key+def+'</span><span class="et-kv-value">'+$('<span>').text(value).html()+'</span></div>');
						}
					}
				});
				optionsContainer.append(optTable);
			});

			// ── Repair Tables Button ──
			$('<button/>').css("margin-top", "8px").addClass("sngmbh_btn-delete").html(_x("Repair tables", 'label', 'event-tickets-with-ticket-scanner')).appendTo(DIV).on("click", ()=>{
	    		LAYOUT.renderYesNo(__('Repair database tables?', 'event-tickets-with-ticket-scanner'), __('Do you really want to try to repair your database table definitions for the plugin? It should be safe, but only needed in very rare cases. You might see errors messages during the page reload - that is normal. Why not asking support, if you should do it? ;)', 'event-tickets-with-ticket-scanner'), dlg=>{
					dlg.html(_getSpinnerHTML());
					dlg.dialog({
						title:_x('Repaired', 'title', 'event-tickets-with-ticket-scanner'), modal:true, dialogClass: "no-close",
						close: function(event, ui){ abort=true; },
						buttons: [
							{
								text: _x('Ok', 'label', 'event-tickets-with-ticket-scanner'),
								click: function() {
									$( this ).dialog( _x('Close', 'label', 'event-tickets-with-ticket-scanner') );
									$( this ).html('');
								}
							}
						]
					});
					_makePost('repairTables', {}, result=>{
						speakOutLoud(result, true);
						dlg.html(result);
					});
	    		});
			});

			function __renderTabelleErrorLogs() {
				div_tabelle.html(_getSpinnerHTML());
				let table_id = myAjax.divPrefix+'_tabelle_errorlogs';
				let tabelle = $('<table/>').attr("id", table_id);
				tabelle.html('<thead><tr><th></th><th align="left">'+_x('Created', 'label', 'event-tickets-with-ticket-scanner')+'</th><th align="left">'+_x('Exception', 'label', 'event-tickets-with-ticket-scanner')+'</th><th>'+_x('Function', 'label', 'event-tickets-with-ticket-scanner')+'</th></tr></thead>');
				div_tabelle.html(tabelle);

				let table = $('#'+table_id);
				$(table).DataTable().clear().destroy();
				tabelle_errorlogs_datatable = $(table).DataTable({
					"responsive": true,
					"searching": true,
					"ordering": true,
					"processing": true,
					"serverSide": true,
					"stateSave": false,
					"pageLength":50,
					"ajax": {
						url: _requestURL('getErrorLogs'),
						type: 'POST',
					},
					"order": [[ 1, "desc" ]],
					"columns":[
						{"data":null,"className":'details-control',"orderable":false,"defaultContent":'', "width":10},
						{"data":"time", "orderable":true, "width":80},
						{"data":"exception_msg", "orderable":true,
								"render": function (data, type, row) { return escapeHtml(data); }},
						{"data":"caller_name", "orderable":true,
								"render": function (data, type, row) { return escapeHtml(data); }},
					]
				});
				tabelle.css("width", "100%");
				$('#'+table_id+' tbody').on('click', 'td.details-control', e=>{
					var tr = $(e.target).parents('tr');
					var row = tabelle_errorlogs_datatable.row( tr );
					if ( row.child.isShown() ) {
						// This row is already open - close it
						row.child.hide();
						tr.removeClass('shown');
					} else {
						// Open this row
						let d = row.data();
						row.child( "#"+d.id+'<br><pre>'+escapeHtml(d.msg)+'</pre>' ).show();
						tr.addClass('shown');
					}

				});
			}
			__renderTabelleErrorLogs();

		});
	}

	/**
	 * returns 0 if the versions are the same, 1 if version1 is greater, -1 if version2 is greater
	 */
	function compareVersions(version1, version2) {
		const v1 = version1.split('.').map(Number);
		const v2 = version2.split('.').map(Number);

		for (let i = 0; i < Math.max(v1.length, v2.length); i++) {
			const num1 = v1[i] || 0;
			const num2 = v2[i] || 0;

			if (num1 > num2) return 1;
			if (num1 < num2) return -1;
		}

		/*
		// Example usage:
		const result = compareVersions('5.8.1', '5.8.2');
		if (result > 0) {
			console.log('Version 5.8.1 is greater than 5.8.2');
		} else if (result < 0) {
			console.log('Version 5.8.1 is less than 5.8.2');
		} else {
			console.log('Both versions are equal');
		}
		*/

		return 0;
	}

	// Startpunkt-Anzeige: reads the real state of the installation and answers
	// "what do I actually have to do?" before anybody starts turning knobs.
	// PHP delivers the data (getSetupStatus), the UI is built here.
	// The box keeps its place from the first paint on - it is filled from the
	// options payload the page is already waiting for, never from a call of its
	// own. A hint that arrives after the reader has scrolled past is no hint.
	function __renderSetupStatus(container, status) {
		if (!status || !status.steps || !status.steps.length) {
			container.empty();
			return;
		}

		container.empty();
		let box = $('<div class="et-setup-status"/>').toggleClass('et-setup-status--ready', !!status.ready).appendTo(container);
		let head = $('<div class="et-setup-status-head"/>')
			.html(status.ready
				? '<span class="dashicons dashicons-yes-alt"></span> ' + __('Your setup is complete - you can sell and check tickets.', 'event-tickets-with-ticket-scanner')
				: '<span class="dashicons dashicons-flag"></span> ' + __('Getting started - these steps make your installation ready to sell:', 'event-tickets-with-ticket-scanner'))
			.appendTo(box);

		// Only once there is nothing left to do: a box that still has something
		// to say must not be waved away.
		if (status.ready) {
			$('<button class="et-setup-status-dismiss" type="button"/>')
				.attr('title', __('Hide this hint for good', 'event-tickets-with-ticket-scanner'))
				.attr('aria-label', __('Hide this hint for good', 'event-tickets-with-ticket-scanner'))
				.html('<span class="dashicons dashicons-no-alt"></span>')
				.on('click', ()=>{
					myAjax._setupStatusDismissed = true;
					_saveOptionValue('setupStatusDismissed', _getOptions_Versions_getByKey('plugin_version') || '1');
					container.slideUp(150, ()=>{ container.empty().show(); });
				})
				.appendTo(head);
		}

		let list = $('<ul class="et-setup-steps"/>').appendTo(box);
		status.steps.forEach(step=>{
			let row = $('<li/>').addClass(step.done ? 'et-setup-step et-setup-step--done' : 'et-setup-step').appendTo(list);
			$('<span class="et-setup-step-icon dashicons"/>')
				.addClass(step.done ? 'dashicons-yes-alt' : 'dashicons-marker')
				.appendTo(row);
			let text = $('<span class="et-setup-step-text"/>').appendTo(row);
			$('<span class="et-setup-step-label"/>').text(step.label).appendTo(text);
			if (step.desc) $('<span class="et-setup-step-desc"/>').text(step.desc).appendTo(text);
			if (!step.done) {
				$('<button class="button button-primary et-setup-step-action"/>')
					.text(step.action_label)
					.on('click', ()=>{ __gotoSetupStep(step); })
					.appendTo(row);
			}
		});
	}

	function __gotoSetupStep(step) {
		if (step.action_url) {
			window.location.href = step.action_url;
			return;
		}
		if (step.action === 'authtokens') {
			_displayAuthTokensArea();
			return;
		}
		LAYOUT.renderAdminPageLayout();
	}

	function _displayOptionsArea() {
		STATE = 'options';
		// The frame is on screen before the server answers: back button, the
		// setup box with a spinner in it, then the page body. That way the setup
		// hint keeps its place instead of pushing the page down once it arrives.
		DIV.html(getBackButtonDiv());
		let div_setup_status = $('<div/>').appendTo(DIV);
		if (!myAjax._setupStatusDismissed) {
			div_setup_status.html($('<div class="et-setup-status"/>').append(_getSpinnerHTML()));
		}
		let div_body = $('<div/>').html(_getSpinnerHTML()).appendTo(DIV);

		getOptionsFromServer(reply=>{
			let data = reply.options; // options values
			let meta_tags_keys = reply.meta_tags_keys;
			let order_field_keys = reply.order_field_keys || [];

			__renderSetupStatus(div_setup_status, reply.setup_status);
			div_body.html('');

			// Create tabs
			let tabs = $('<div class="tabs"/>');
			let tabOptions = $('<div id="tab-options" class="tab-content"/>');

			// Create tab navigation
			let tabNav = $('<ul class="tab-nav"/>');
			tabNav.append('<li><a href="#tab-options">Options</a></li>');
			if (isPremium() && typeof PREMIUM.displayOptionsArea_Templates !== "undefined") {
				tabNav.append(PREMIUM.displayOptionsArea_Tab);
			}

			tabs.append(tabNav);
			tabs.append(tabOptions);
			if (isPremium() && typeof PREMIUM.displayOptionsArea_Templates !== "undefined") {
				tabs.append(PREMIUM.displayOptionsArea_Templates(_getOptions_Versions_getByKey('premium')));
			}

			// seating plan tab
			let tabNavSeatingplan = $('<li><a href="#tab-seatingplan">Seating Plans</a></li>');
			tabNavSeatingplan.on("click", ()=>{
				tabSeatingplan.html(_displaySeatingplanArea());
			});
			tabNav.append(tabNavSeatingplan);
			let tabSeatingplan = $('<div id="tab-seatingplan" class="tab-content"/>');
			tabs.append(tabSeatingplan);

			// products & tax tab — its own section, the exact pattern of
			// Seating Plans / Ticket Templates: own nav entry in this tab
			// list, own display state, deep link &display=productstax
			let tabNavProductsTax = $('<li><a href="#tab-productstax">' + _x('Products & Tax', 'label', 'event-tickets-with-ticket-scanner') + '</a></li>');
			tabNavProductsTax.on("click", ()=>{
				tabProductsTax.html('');
				__mountProductsTaxSection(tabProductsTax);
			});
			tabNav.append(tabNavProductsTax);
			let tabProductsTax = $('<div id="tab-productstax" class="tab-content"/>');
			tabs.append(tabProductsTax);

			// online payments tab — own section like Products & Tax
			// (Saso 2026-11-06: "lager diese am besten aus, wie die
			// product and tax. die payment sollte man separat
			// hinterlegen"). The premium plugin mounts its provider
			// cards into this container; without premium the tab shows
			// the premium hint.
			let tabNavPayments = $('<li><a href="#tab-payments">' + _x('Online payments', 'label', 'event-tickets-with-ticket-scanner') + '</a></li>');
			let tabPayments = $('<div id="tab-payments" class="tab-content"/>');
			let paymentsRendered = false;
			tabNavPayments.on("click", ()=>{
				tabPayments.html('');
				paymentsRendered = true;
				if (isPremium() && typeof PREMIUM.displayPaymentsArea !== "function") {
					// premium loaded but older version without the payments area
					tabPayments.append($('<p/>').text(_x('The installed premium version does not contain the online payments area yet — update the premium plugin.', 'label', 'event-tickets-with-ticket-scanner')));
				} else if (isPremium()) {
					PREMIUM.displayPaymentsArea(tabPayments);
				} else {
					tabPayments.append($('<p/>').html(_x('Online payments (Stripe Checkout, PayPal, Mollie) are part of the Premium plugin. Sell tickets directly from your event pages without WooCommerce.', 'label', 'event-tickets-with-ticket-scanner')));
				}
			});
			tabNav.append(tabNavPayments);
			tabs.append(tabPayments);

			// change history tab
			let tabNavHistory = $('<li><a href="#tab-options-history">' + _x('Change History', 'label', 'event-tickets-with-ticket-scanner') + '</a></li>');
			let tabHistory = $('<div id="tab-options-history" class="tab-content"/>');
			let historyRendered = false;
			tabNavHistory.on("click", ()=>{
				if (!historyRendered) {
					historyRendered = true;
					__renderTabelleOptionsHistory(tabHistory);
				}
			});
			tabNav.append(tabNavHistory);
			tabs.append(tabHistory);

			div_body.append(tabs);

			// Populate Options tab
			let div_options = $('<div/>');
			let div_infos = $('<div style="padding-top: 50px;"/>');
			let resetOption_div = $('<div class="reset_option_wrap" style="padding-top: 20px;"/>');
			tabOptions.append(div_options);
			tabOptions.append('<hr>');
			tabOptions.append(resetOption_div);
			$('<button class="button button-delete reset_btn_actn">').html(_x('Reset All Options', 'label', 'event-tickets-with-ticket-scanner'))
				.on('click', ()=>{
					LAYOUT.renderYesNo(_x('Reset All Options', 'title', 'event-tickets-with-ticket-scanner'), __('Do you really want to reset all the option?', 'event-tickets-with-ticket-scanner'), ()=>{
						_makePost('resetOptions','', function(result) {
							if(result){
								_displayOptionsArea();
							}
						});
					});
				}).appendTo(resetOption_div);
			tabOptions.append(div_infos);
			div_infos.append('<a name="replacementtags"></a><h3>'+_x('Replacement Tags', 'title', 'event-tickets-with-ticket-scanner')+'</h3>').append('<p>'+__('You can use these replacement tags in your text messages and URLs for the meta ticket values', 'event-tickets-with-ticket-scanner')+'</p>');
			meta_tags_keys.forEach(v=>{
				let t = '<p><b>{'+v.key+'}</b>: '+v.label+'</p>';
				div_infos.append(t);
			});

			// Felder, die andere Plugins am Checkout einsammeln. Ohne ein Plugin,
			// das unseren Filter bedient, ist die Liste leer - dann steht hier nur
			// der Hinweis, mit dem der Kunde seinen Anbieter fragen kann.
			div_infos.append('<a name="orderfields"></a><h3>'+_x('Checkout fields of other plugins', 'title', 'event-tickets-with-ticket-scanner')+'</h3>');
			div_infos.append('<p>'+__('Fields that another plugin collects at checkout can be printed on the ticket. Use them in the ticket template like this:', 'event-tickets-with-ticket-scanner')+' <code>{{ ORDER.get_meta("your_key") }}</code></p>');
			if (order_field_keys.length > 0) {
				// Nach Anbieter gruppiert: der title aus dem Filter ist die
				// Ueberschrift. So sieht der Shopbetreiber, welches Meta von
				// welchem Plugin kommt, wenn mehrere den Hook bedienen.
				// Gruppiert wird nach Herkunft UND Ueberschrift: zwei Plugins, die
				// zufaellig denselben Titel waehlen, bleiben zwei Bloecke - sonst
				// wuerden wir eine Zusammengehoerigkeit behaupten, die es nicht gibt.
				let groups = [];
				let byGroup = {};
				order_field_keys.forEach(v=>{
					let title = v.title || __('Other plugins', 'event-tickets-with-ticket-scanner');
					let id = (v.source || '') + '|' + title;
					if (!byGroup[id]) {
						byGroup[id] = {title:title, items:[]};
						groups.push(id);
					}
					byGroup[id].items.push(v);
				});
				groups.forEach(id=>{
					div_infos.append($('<h4/>').css({margin:'12px 0 4px'}).text(byGroup[id].title));
					byGroup[id].items.forEach(v=>{
						let $p = $('<p/>').css({margin:'0 0 2px'});
						$p.append($('<b/>').text(v.key));
						$p.append(document.createTextNode(': ' + v.name));
						div_infos.append($p);
					});
				});
			} else {
				div_infos.append('<p><i>'+__('No plugin has registered its fields here yet.', 'event-tickets-with-ticket-scanner')+'</i></p>');
			}
			div_infos.append('<p>'+__('We offer a filter hook so that other plugins can list their meta keys here. If your checkout plugin does not show up, ask its provider to support our hook - it takes them a few lines of code.', 'event-tickets-with-ticket-scanner')+' <b>saso_eventtickets_template_order_fields</b></p>');

			//div_options.append('<h3>'+_x('Options', 'title', 'event-tickets-with-ticket-scanner')+'</h3>');
			div_options.append('<p><span class="dashicons dashicons-external"></span><a href="https://vollstart.com/event-tickets-with-ticket-scanner/docs/" target="_blank">Click here, to visit the documentation.</a></p>');
			div_options.append(getUseFulVideosHTML());

			let exportImport_div = $('<div class="et-toolbar">').css({paddingTop:'10px',paddingBottom:'10px'}).appendTo(div_options);
			let importFileInput = $('<input type="file" accept=".json" style="display:none;">');
			exportImport_div.append(importFileInput);
			let exportImport_grp = $('<div class="et-btn-group">').appendTo(exportImport_div);
			$('<button class="button button-secondary">').html(_x('Export Options', 'label', 'event-tickets-with-ticket-scanner'))
				.on('click', ()=>{
					_makePost('exportOptions', '', function(result) {
						if (result) {
							let json = JSON.stringify(result, null, 2);
							let blob = new Blob([json], {type: 'application/json'});
							let url = URL.createObjectURL(blob);
							let a = document.createElement('a');
							a.href = url;
							let date = new Date().toISOString().slice(0, 10);
							a.download = 'event-tickets-options-' + date + '.json';
							document.body.appendChild(a);
							a.click();
							document.body.removeChild(a);
							URL.revokeObjectURL(url);
						}
					});
				}).appendTo(exportImport_grp);
			$('<button class="button button-secondary">').html(_x('Import Options', 'label', 'event-tickets-with-ticket-scanner'))
				.on('click', ()=>{
					importFileInput.val('');
					importFileInput.trigger('click');
				}).appendTo(exportImport_grp);
			$('<button class="button button-primary">').html('<span class="dashicons dashicons-welcome-learn-more"></span>' + _x('Start Wizard', 'label', 'event-tickets-with-ticket-scanner'))
				.on('click', ()=>{ __showSetupWizard(true); })
				.appendTo(exportImport_grp);
			if (isPremium()) {
				$('<button class="button">').html('<span class="dashicons dashicons-star-filled" style="vertical-align:middle;margin-right:2px;"></span>' + _x('Premium Wizard', 'label', 'event-tickets-with-ticket-scanner'))
					.on('click', ()=>{ __showPremiumWizard(true); })
					.appendTo(exportImport_grp);
			}
			importFileInput.on('change', function() {
				let file = this.files[0];
				if (!file) return;
				let reader = new FileReader();
				reader.onload = function(e) {
					let parsed;
					try {
						parsed = JSON.parse(e.target.result);
					} catch(err) {
						LAYOUT.renderFatalError(__('Invalid JSON file.', 'event-tickets-with-ticket-scanner'));
						return;
					}
					if (!parsed.options || typeof parsed.options !== 'object') {
						LAYOUT.renderFatalError(__('Invalid options file: missing options data.', 'event-tickets-with-ticket-scanner'));
						return;
					}
					let count = Object.keys(parsed.options).length;
					LAYOUT.renderYesNo(
						_x('Import Options', 'title', 'event-tickets-with-ticket-scanner'),
						__('Import %d options? This will overwrite current settings.', 'event-tickets-with-ticket-scanner').replace('%d', count),
						()=>{
							_makePost('importOptions', {options: JSON.stringify(parsed.options)}, function(result) {
								if (result) {
									_displayOptionsArea();
								}
							});
						}
					);
				};
				reader.readAsText(file);
			});

			// Search over every option - the second way into the settings, for
			// everybody who knows what they want but not where it lives.
			// Matches label, description and key (support answers name the key).
			let search_index = {};    // option key => searchable text
			let search_groups = {};   // option key => heading key it belongs to
			let search_usecases = {}; // option key => the event types it belongs to
			let search_timer = null;

			let search_group_label = '';

			let option_by_key = {};

			function __isAtDefault(v) {
				if (!v) return true;
				let value = typeof v.value === "undefined" || v.value === null ? '' : '' + v.value;
				let def = typeof v.default === "undefined" || v.default === null ? '' : '' + v.default;
				return value === def;
			}

			// Options belonging to a different kind of sale but carrying a value of
			// their own: the customer set them (or a preset did) and they can make
			// the shop behave in ways nobody expects. Those are shown even in the
			// filtered view - marked, with the way back to the default next to them.
			function __isForeignAndSet(key, useCase) {
				let uc = search_usecases[key] || [];
				if (uc.length === 0) return false;              // unassigned is a bucket, not a leftover
				if (uc.indexOf(useCase) >= 0) return false;
				return !__isAtDefault(option_by_key[key]);
			}

			function __markForeignOption(elem, key) {
				if (elem.children('.et-foreign-note').length > 0) return;
				let note = $('<div class="et-foreign-note"/>').prependTo(elem);
				$('<span/>').text(__('Set, but it does not belong to this event type. It can make your shop behave unexpectedly.', 'event-tickets-with-ticket-scanner')).appendTo(note);
				$('<button class="button-link et-foreign-reset"/>')
					.text(__('Reset to default', 'event-tickets-with-ticket-scanner'))
					.on('click', ()=>{ __resetOptionKeys([key]); })
					.appendTo(note);
			}

			function __resetOptionKeys(keys) {
				if (!keys.length) return;
				_makePost('resetOptions', {keys: keys.join(',')}, ()=>{ _displayOptionsArea(); });
			}

			function __indexOptionForSearch(v, groupKey) {
				option_by_key[v.key] = v;
				// The group name counts as part of an option's text, otherwise
				// searching "wallet" or "scanner" would find nothing although the
				// group carries exactly that name.
				let text = ' ' + v.key + ' ' + __stripHTML(v.label) + ' ' + __stripHTML(v.desc) + ' ' + search_group_label;
				search_index[v.key] = text.toLowerCase();
				search_groups[v.key] = groupKey;
				search_usecases[v.key] = Array.isArray(v.usecases) ? v.usecases : [];
			}

			function __stripHTML(html) {
				if (typeof html === "undefined" || html === null || html === "") return "";
				return $('<div/>').html('' + html).text();
			}

			// The filtered view: 307 options are the answer to every kind of ticket
			// sale at once. Whoever runs one event needs a handful of them, and
			// cannot tell which - so the event type decides what is on the page.
			// Nothing is hidden for good: "All options" is one click away, the
			// search reaches everything, and unassigned groups stay reachable
			// under "More settings".
			let usecase_option = __getOptionByKey('wcTicketUseCase');
			let essentials = (reply && reply.essentials) ? reply.essentials : {};
			let VIEW = {
				term: '',
				useCase: usecase_option ? ('' + usecase_option.value || '-') : '-',
				// Grouping alone still leaves ~230 of 306 options on the page, so the
				// filtered view starts with the handful that decides how the shop
				// behaves (the wizard's shortlist) and expands on request.
				essentialsOnly: true,
				showUnassigned: false,
				showOutside: false
			};
			if (!VIEW.useCase || VIEW.useCase === '') VIEW.useCase = '-';

			function __useCaseLabel(value) {
				if (!usecase_option || !usecase_option.additional || !usecase_option.additional.values) return value;
				let hit = usecase_option.additional.values.filter(v=>'' + v.value === '' + value);
				return hit.length ? hit[0].label : value;
			}

			// Asked once on installations that never answered it. Whoever declines
			// keeps the unfiltered page and is not asked again - the marker holds
			// the plugin version, exactly like the setup wizard's.
			let chooser_box = $('<div class="et-usecase-chooser"/>').hide().appendTo(div_options);
			let chooser_seen = __getOptionByKey('useCaseChooserSeen');
			if (usecase_option && (!chooser_seen || ('' + chooser_seen.value) === '')
				&& (('' + usecase_option.value) === '-' || ('' + usecase_option.value) === '')) {
				$('<div class="et-usecase-chooser-head"/>')
					.text(__('What do you use the plugin for?', 'event-tickets-with-ticket-scanner')).appendTo(chooser_box);
				$('<div class="et-usecase-chooser-desc"/>')
					.text(__('The settings page then starts with the handful of settings that belong to your kind of sale. You can switch to all options at any time.', 'event-tickets-with-ticket-scanner'))
					.appendTo(chooser_box);
				let tiles = $('<div class="et-usecase-tiles"/>').appendTo(chooser_box);
				(usecase_option.additional && usecase_option.additional.values ? usecase_option.additional.values : [])
					.filter(v=>'' + v.value !== '-')
					.forEach(v=>{
						$('<button class="button button-primary et-usecase-tile"/>').text(v.label)
							.on('click', ()=>{ __answerUseCaseQuestion('' + v.value); }).appendTo(tiles);
					});
				$('<button class="button-link et-usecase-later"/>')
					.text(__('Decide later - show me all options', 'event-tickets-with-ticket-scanner'))
					.on('click', ()=>{ __answerUseCaseQuestion(null); }).appendTo(chooser_box);
				chooser_box.show();
			}

			function __answerUseCaseQuestion(useCase) {
				let version = _getOptions_Versions_getByKey('plugin_version') || '1';
				_saveOptionValue('useCaseChooserSeen', version);
				if (chooser_seen) chooser_seen.value = version;
				chooser_box.slideUp(150);
				if (useCase === null) return;
				VIEW.useCase = useCase;
				VIEW.essentialsOnly = true;
				if (usecase_option) usecase_option.value = useCase;
				view_select.val(useCase);
				_saveOptionValue('wcTicketUseCase', useCase);
				__setUseCaseMode(true);
			}

			let view_bar = $('<div class="et-view-bar"/>').appendTo(div_options);
			let view_tabs = $('<div class="et-view-tabs"/>').appendTo(view_bar);
			let tab_all = $('<button class="button et-view-tab"/>')
				.html(_x('All options', 'label', 'event-tickets-with-ticket-scanner'))
				.on('click', ()=>{ __setUseCaseMode(false); })
				.appendTo(view_tabs);
			let tab_usecase = $('<button class="button et-view-tab"/>')
				.html(_x('For your event type', 'label', 'event-tickets-with-ticket-scanner'))
				.on('click', ()=>{
					if (VIEW.useCase === '-') { view_select.trigger('focus'); return; }
					VIEW.showOutside = false;
					__setUseCaseMode(true);
				})
				.appendTo(view_tabs);

			let view_select = $('<select class="et-view-select"/>').appendTo(view_bar);
			if (usecase_option && usecase_option.additional && usecase_option.additional.values) {
				usecase_option.additional.values.forEach(v=>{
					$('<option/>').attr('value', v.value).text(v.label).appendTo(view_select);
				});
			}
			view_select.val(VIEW.useCase);
			view_select.on('change', ()=>{
				VIEW.useCase = '' + view_select.val();
				VIEW.showOutside = false;
				VIEW.showUnassigned = false;
				VIEW.essentialsOnly = true;
				view_mode_usecase = VIEW.useCase !== '-';
				_saveOptionValue('wcTicketUseCase', VIEW.useCase);
				if (usecase_option) usecase_option.value = VIEW.useCase;
				__refreshOptionsView();
			});

			let view_keys = [];    // options of the current view that differ from their default
			let foreign_count = 0; // set, but belonging to a different kind of sale

			let view_info = $('<span class="et-view-info"/>').appendTo(view_bar);
			let view_foreign = $('<span class="et-view-foreign"/>').hide().appendTo(view_bar);
			// "Restore defaults" for what is in front of you - the big button next
			// to the option list still resets all 306.
			let view_reset = $('<button class="button-link et-view-more"/>').hide().appendTo(view_bar);
			let view_more = $('<button class="button-link et-view-more"/>').hide().appendTo(view_bar);
			let view_back = $('<button class="button-link et-view-more"/>')
				.text(__('Back to the essentials', 'event-tickets-with-ticket-scanner'))
				.on('click', ()=>{ VIEW.essentialsOnly = true; VIEW.showUnassigned = false; __refreshOptionsView(); })
				.hide().appendTo(view_bar);

			// A chosen event type means the filtered view; "-" means the shop never
			// answered the question, so nothing is filtered.
			let view_mode_usecase = VIEW.useCase !== '-';

			function __setUseCaseMode(on) {
				view_mode_usecase = !!on && VIEW.useCase !== '-';
				VIEW.showUnassigned = false;
				if (view_mode_usecase) VIEW.essentialsOnly = true;
				__refreshOptionsView();
			}

			let search_bar = $('<div class="et-options-search"/>').appendTo(div_options);
			let search_input = $('<input type="search" class="et-options-search-input">')
				.attr('placeholder', __('Search all settings - name, description or key', 'event-tickets-with-ticket-scanner'))
				.appendTo(search_bar);
			let search_result = $('<span class="et-options-search-result"/>').appendTo(search_bar);
			search_input.on('input', ()=>{
				window.clearTimeout(search_timer);
				search_timer = window.setTimeout(()=>{
					VIEW.term = ('' + search_input.val()).trim().toLowerCase();
					VIEW.showOutside = false;
					__refreshOptionsView();
				}, 150);
			});
			search_input.on('keydown', e=>{
				if (e.key === 'Escape') {
					search_input.val('');
					VIEW.term = '';
					VIEW.showOutside = false;
					__refreshOptionsView();
				}
			});
			// "/" focuses the search field, like everywhere else on the web
			$(document).off('keydown.etOptionSearch').on('keydown.etOptionSearch', e=>{
				if (e.key !== '/' || STATE !== 'options') return;
				let tag = (e.target && e.target.tagName ? e.target.tagName : '').toLowerCase();
				if (tag === 'input' || tag === 'textarea' || tag === 'select' || (e.target && e.target.isContentEditable)) return;
				if (!search_input.is(':visible')) return;
				e.preventDefault();
				search_input.trigger('focus');
			});

			// One place decides what is on the page: the chosen event type and the
			// search term together. Everything else only sets state and asks for
			// a refresh, so the two can never contradict each other.
			function __refreshOptionsView() {
				__clearSearchHighlights(div_options);

				let term = VIEW.term.length >= 2 ? VIEW.term : '';
				let filtering = view_mode_usecase && VIEW.useCase !== '-';
				let essentialKeys = (filtering && essentials[VIEW.useCase]) ? essentials[VIEW.useCase] : [];
				let essentialsOnly = filtering && VIEW.essentialsOnly && essentialKeys.length > 0;
				let hits = 0, outside = 0, unassigned = 0, shown = 0, total = 0, belonging = 0;
				let groupsVisible = {};

				view_keys = [];
				let foreignKeys = [];

				div_options.find('[data-et-opt]').each(function() {
					let key = $(this).attr('data-et-opt');
					let uc = search_usecases[key] || [];
					let isEssential = essentialKeys.indexOf(key) >= 0;
					// an essential option belongs to its kind of sale even if its
					// group is mapped elsewhere - the shortlist wins
					let belongs = !filtering || isEssential || uc.indexOf(VIEW.useCase) >= 0;
					let isUnassigned = uc.length === 0;
					let foreign = filtering && !belongs && __isForeignAndSet(key, VIEW.useCase);
					let visible;
					total++;
					if (belongs) belonging++;
					if (foreign) foreignKeys.push(key);

					if (term) {
						let match = (search_index[key] || '').indexOf(term) >= 0;
						if (match) {
							hits++;
							if (!belongs) outside++;
						}
						// search always wins over the section filter: a key the user
						// searched for must be visible, even if it belongs to another
						// event type. The belonging check is restored by marking the
						// option with the section it actually lives in so the user
						// does not assume it belongs to the current view.
						visible = match;
					} else if (foreign) {
						visible = true;
					} else if (essentialsOnly) {
						visible = isEssential;
					} else if (!filtering || belongs) {
						visible = true;
					} else if (isUnassigned) {
						unassigned++;
						visible = VIEW.showUnassigned;
					} else {
						visible = false;
					}

					$(this).toggleClass('et-opt-foreign', !!foreign && !term);
					if (foreign && !term) __markForeignOption($(this), key); else $(this).children('.et-foreign-note').remove();

					$(this).toggle(visible);
					if (visible) {
						shown++;
						if (belongs && !__isAtDefault(option_by_key[key])) view_keys.push(key);
						groupsVisible[search_groups[key] || ''] = true;
						if (term) {
						__markSearchHits($(this), term);
						// When the option lives in another event-type section, show
						// that section name under the label so the customer who
						// searched for a key from a support answer does not mistake
						// it for the current section.
						let grp = search_groups[key] || '';
						if (grp && !belongs) {
							let note = $('<div class="et-other-section-note"/>').text(
								__('In section: ', 'event-tickets-with-ticket-scanner') + grp
							);
							$(this).append(note);
						}
					}
						$(this).children('.et-other-section-note').remove();
					}
				});
				foreign_count = foreignKeys.length;

				div_options.find('[data-et-groupnode]').each(function() {
					$(this).toggle(!!groupsVisible[$(this).attr('data-et-groupnode')]);
				});
				div_options.find('[data-et-jump]').each(function() {
					$(this).toggle(!!groupsVisible[$(this).attr('data-et-jump')]);
				});
				menu_band.toggle(!term);
				div_options.find('.saso-context-suggestions').toggle(!term);

				// Im Einstieg stoert der Options-Schluessel hinter jedem Label; wer
				// "Alle Optionen" oeffnet oder sucht, braucht ihn (Support-Antworten
				// nennen Optionen beim Namen).
				div_options.toggleClass('et-hide-opt-keys', essentialsOnly && !term);
				tab_usecase.toggleClass('et-view-tab-active', filtering);
				tab_all.toggleClass('et-view-tab-active', !filtering);
				view_select.val(VIEW.useCase);

				__renderViewInfo({term: term, filtering: filtering, essentialsOnly: essentialsOnly,
					hits: hits, outside: outside, unassigned: unassigned,
					shown: shown, total: total, belonging: belonging});
			}

			// Restores the defaults of everything the current view is responsible
			// for - and says beforehand what exactly would change, because a reset
			// nobody can preview is a reset nobody dares to press.
			function __confirmResetOfView() {
				let keys = view_keys.slice();
				if (!keys.length) {
					LAYOUT.renderInfoBox(
						_x('Restore defaults', 'title', 'event-tickets-with-ticket-scanner'),
						$('<p/>').text(__('Everything in this view is already at its default value.', 'event-tickets-with-ticket-scanner')));
					return;
				}
				let list = $('<ul style="margin-left:18px;list-style:disc;"/>');
				keys.slice(0, 20).forEach(key=>{
					let v = option_by_key[key];
					$('<li/>').text(__stripHTML(v ? v.label : key) + ' {' + key + '}').appendTo(list);
				});
				let body = $('<div/>')
					.append($('<p/>').text(sprintf(
						/* translators: %d: number of settings */
						__('%d settings in this view differ from their default and would be restored:', 'event-tickets-with-ticket-scanner'), keys.length)))
					.append(list);
				if (keys.length > 20) {
					body.append($('<p/>').text(sprintf(/* translators: %d: number of settings */ __('... and %d more', 'event-tickets-with-ticket-scanner'), keys.length - 20)));
				}
				body.append($('<p/>').text(__('Nothing outside this view is touched.', 'event-tickets-with-ticket-scanner')));

				LAYOUT.renderYesNo(
					_x('Restore defaults', 'title', 'event-tickets-with-ticket-scanner'),
					body.html(),
					()=>{ __resetOptionKeys(keys); });
			}

			function __renderViewInfo(s) {
				view_more.off('click').hide();
				view_back.hide();
				view_foreign.hide().text('');
				view_reset.off('click').hide();

				if (!s.term) {
					view_reset.text(s.filtering
						? __('Restore the defaults of this view', 'event-tickets-with-ticket-scanner')
						: __('Restore all defaults', 'event-tickets-with-ticket-scanner'))
						.on('click', ()=>{ __confirmResetOfView(); }).show();
					if (foreign_count > 0) {
						view_foreign.text(sprintf(
							/* translators: %d: number of settings */
							__('%d settings are set although they belong to another event type', 'event-tickets-with-ticket-scanner'), foreign_count)).show();
					}
				}

				if (s.term) {
					search_result.text(s.hits === 0
						? __('No setting matches your search.', 'event-tickets-with-ticket-scanner')
						: (s.outside > 0
							? sprintf(/* translators: 1: total matches 2: matches outside the chosen event type */ __('%1$d matches, %2$d of them outside your event type', 'event-tickets-with-ticket-scanner'), s.hits, s.outside)
							: sprintf(/* translators: %d: number of matching settings */ _n('%d match', '%d matches', s.hits, 'event-tickets-with-ticket-scanner'), s.hits)));
					if (s.outside > 0 && !VIEW.showOutside) {
						view_more.text(__('Show the matches outside your event type', 'event-tickets-with-ticket-scanner'))
							.on('click', ()=>{ VIEW.showOutside = true; __refreshOptionsView(); }).show();
					}
					view_info.text('');
					return;
				}

				search_result.text('');
				if (!s.filtering) {
					view_info.text(VIEW.useCase === '-'
						? __('Pick your event type to see only the settings that belong to it.', 'event-tickets-with-ticket-scanner')
						: sprintf(/* translators: %d: number of settings */ __('All %d settings', 'event-tickets-with-ticket-scanner'), s.total));
					return;
				}

				if (s.essentialsOnly) {
					// step one: the handful that decides how this kind of shop behaves
					view_info.text(sprintf(
						/* translators: 1: event type 2: shown settings 3: all settings */
						__('%1$s - the essentials: %2$d of %3$d settings', 'event-tickets-with-ticket-scanner'),
						__useCaseLabel(VIEW.useCase), s.shown, s.total));
					view_more.text(sprintf(/* translators: %d: number of settings */ __('Show everything for this event type (%d)', 'event-tickets-with-ticket-scanner'), s.belonging))
						.on('click', ()=>{ VIEW.essentialsOnly = false; __refreshOptionsView(); }).show();
					return;
				}

				view_info.text(sprintf(
					/* translators: 1: event type 2: shown settings 3: all settings */
					__('%1$s: %2$d of %3$d settings', 'event-tickets-with-ticket-scanner'),
					__useCaseLabel(VIEW.useCase), s.shown, s.total));

				if (s.unassigned > 0 && !VIEW.showUnassigned) {
					view_more.text(sprintf(/* translators: %d: number of settings */ __('More settings (%d)', 'event-tickets-with-ticket-scanner'), s.unassigned))
						.on('click', ()=>{ VIEW.showUnassigned = true; __refreshOptionsView(); }).show();
				} else if (VIEW.showUnassigned) {
					view_more.text(__('Hide the more settings again', 'event-tickets-with-ticket-scanner'))
						.on('click', ()=>{ VIEW.showUnassigned = false; __refreshOptionsView(); }).show();
				}
				if (essentials[VIEW.useCase] && essentials[VIEW.useCase].length > 0) {
					view_back.show();
				}
			}

			// Wraps the search term in the visible texts of a hit. Inputs, editors and
			// scripts are left alone - only text nodes are touched, so nothing that
			// carries a value or an event listener is rebuilt.
			function __markSearchHits(elem, term) {
				let skip = {INPUT:1, TEXTAREA:1, SELECT:1, OPTION:1, SCRIPT:1, STYLE:1, BUTTON:1};
				elem.contents().each(function walk() {
					if (this.nodeType === 3) {
						let text = this.nodeValue;
						let pos = text.toLowerCase().indexOf(term);
						if (pos < 0) return;
						let after = this.splitText(pos);
						after.splitText(term.length);
						let mark = document.createElement('mark');
						mark.className = 'et-search-hit';
						after.parentNode.replaceChild(mark, after);
						mark.appendChild(after);
						return;
					}
					if (this.nodeType !== 1) return;
					if (skip[this.tagName]) return;
					if (this.className && ('' + this.className).indexOf('ace_') >= 0) return;
					if (this.id && this.id.substring(this.id.length - 7) === '_editor') return;
					$(this).contents().each(walk);
				});
			}

			function __clearSearchHighlights(container) {
				let marks = container.find('mark.et-search-hit');
				if (!marks.length) return;
				marks.each(function() {
					let parent = this.parentNode;
					$(this).contents().unwrap();
					if (parent && parent.normalize) parent.normalize();
				});
			}

			let menu_band = $('<div style="padding-top:10px;padding-bottom:15px;">').appendTo(div_options);
			let menu_values = [];
			data.forEach(v=>{
				if (v.type === "heading") {
					menu_values.push(v);
				}
			});
			menu_values.sort((a,b)=>{
				if(a.label < b.label) { return -1; }
    			if(a.label > b.label) { return 1; }
				return 0;
			});
			menu_values.forEach(v=>{
				$('<a href="#'+v.key+'" style="padding:5px;padding-left:0;margin-right:10px;">')
					.attr('data-et-jump', v.key).html(v.label).appendTo(menu_band);
			});
			$('<a href="#topMenu" class="et-btn et-btn--top">').html('<i class="dashicons dashicons-arrow-up"></i> Top').appendTo(div_options);

			// Add jQuery for tab functionality
			$('.tab-nav a').on('click', function(e) {
				e.preventDefault();
				$('.tab-content').hide();
				$($(this).attr('href')).show();
				$('.tab-nav a').removeClass('active');
				$(this).addClass('active');
			});

			// Show the first tab by default (deep links may pin another tab:
			// &display=options&subdisplay=templates -> Ticket Templates,
			// &display=productstax -> Products & Tax)
			if (typeof PARAS.subdisplay !== "undefined" && PARAS.subdisplay == 'templates') {
				$('.tab-nav a').eq(1).click();
			} else if (typeof PARAS.display !== "undefined" && PARAS.display == 'productstax') {
				$('.tab-nav a[href="#tab-productstax"]').click();
			} else if (typeof PARAS.display !== "undefined" && PARAS.display == 'payments') {
				$('.tab-nav a[href="#tab-payments"]').click();
			} else {
				$('.tab-nav a:first').click();
			}

			function __createTicketTemplateChooserBox(ticket_template, editor) {
				return $('<div style="width:250px;display:inline-block;margin-right:5px;text-align:center;">')
						.append('<img style="width:250px;" src="'+myAjax._plugin_home_url+'/img/ticket_templates/'+ticket_template.image_url+'">')
						.append("<br>Zero-Padding: "+(ticket_template.wcTicketPDFZeroMarginTest ? "Yes" : "No"))
						.append(", Size: ("+ticket_template.wcTicketSizeWidthTest+'x'+ticket_template.wcTicketSizeHeightTest+")")
						.append("<br>")
						.append($('<button class="button button-primary">').text(__('Load template','event-tickets-with-ticket-scanner')).on("click", ()=>{
							LAYOUT.renderYesNo(_x('Load Template Ticket Code', 'title', 'event-tickets-with-ticket-scanner'),
								__('Do you want to replace the test ticket template code with this template?', 'event-tickets-with-ticket-scanner')+'<br><p><img style="width:250px;" src="'+myAjax._plugin_home_url+'/img/ticket_templates/'+ticket_template.image_url+'"></p><p>Following values will be changed:'
								+'<br><b>wcTicketPDFZeroMarginTest</b>: '+(ticket_template.wcTicketPDFZeroMarginTest ? "Yes" : "No")
								+'<br><b>wcTicketPDFisRTLTest</b>: '+(ticket_template.wcTicketPDFisRTLTest ? "Yes" : "No")
								+'<br><b>wcTicketSizeWidthTest</b>: '+ticket_template.wcTicketSizeWidthTest
								+'<br><b>wcTicketSizeHeightTest</b>: '+ticket_template.wcTicketSizeHeightTest
								+'<br><b>wcTicketQRSizeTest</b>: '+ticket_template.wcTicketQRSizeTest
								+'</p>'
								, ()=>{
									editor.wcTicketDesignerTemplateTest_editor.setValue(ticket_template.wcTicketDesignerTemplateTest);
									$('input[data-key="wcTicketPDFZeroMarginTest"').prop("checked",ticket_template.wcTicketPDFZeroMarginTest).trigger("change");
									$('input[data-key="wcTicketPDFisRTLTest"').prop("checked",ticket_template.wcTicketPDFisRTLTest).trigger("change");
									$('input[data-key="wcTicketSizeWidthTest"').val(ticket_template.wcTicketSizeWidthTest).trigger("change");
									$('input[data-key="wcTicketSizeHeightTest"').val(ticket_template.wcTicketSizeHeightTest).trigger("change");
									$('input[data-key="wcTicketQRSizeTest"').val(ticket_template.wcTicketQRSizeTest).trigger("change");
									let value = editor.wcTicketDesignerTemplateTest_editor.getValue().trim();
									_saveOptionValue("wcTicketDesignerTemplateTest", value);
									editor.wcTicketDesignerTemplateTest_btn.prop("disabled", true);

								});
						}));
			}

			// render die input felder
			function __getOptionByKey(key) {
				for(let a=0;a<data.length;a++) {
					if (key == data[a].key) return data[a];
				}
				return null;
			}

			let editor = {}; // for ace editor
			let search_group = ''; // heading the following options belong to - for the search filter
			data.forEach(v=>{
				if (typeof v.additional !== "undefined" && v.additional.doNotRender) return;
				if (v.type == "heading") {
					let desc = v.desc;
					if (typeof v._doc_video !== "undefined" && v._doc_video != "") {
						desc += ' <span class="dashicons dashicons-external"></span> <a href="'+v._doc_video+'" target="_blank">Video Help</a>';
					}
					search_group = v.key;
					search_group_label = __stripHTML(v.label);
					__indexOptionForSearch(v, v.key);
					div_options.append($('<hr>').attr('data-et-groupnode', v.key));
					div_options.append($('<h3 id="'+v.key+'" '+(desc !== "" ? ' style="margin-bottom:0;"' : '')+'>'+v.label+'</h3>').attr('data-et-groupnode', v.key));
					if (desc !== "") {
						div_options.append($('<div style="margin-bottom:15px;"><i>'+desc+'</i></div>').attr('data-et-groupnode', v.key));
					}
				} else if (v.type =="desc") {
					let desc = v.desc+" ";
					if (typeof v._do_not_trim !== "undefined" && v._do_not_trim) {
						desc += 'To leave this value blank, enter a space. ';
					}
					if (typeof v._doc_video !== "undefined" && v._doc_video != "") {
						desc += '<span class="dashicons dashicons-external"></span> <a href="'+v._doc_video+'" target="_blank">Video Help</a>';
					}
					__indexOptionForSearch(v, search_group);
					$('<div/>').css({"margin-bottom": "15px","margin-right": "15px"})
						.attr({'data-et-opt': v.key, 'data-et-group': search_group})
						.append('<b>'+v.label+'</b><br>'+desc+"<br>")
						.appendTo(div_options);
				} else {
					__indexOptionForSearch(v, search_group);
					let elem_div = $('<div/>').css({"margin-bottom": "15px","margin-right": "15px"})
						.attr({'data-et-opt': v.key, 'data-et-group': search_group});
					let elem_input = $('<input type="'+v.type+'">');
					elem_input.attr("placeholder", v.default);
					if (typeof v.additional !== "undefined" && typeof v.additional.disabled !== "undefined") {
						elem_input.attr("disabled", true);
					}

					let cbf = null;
					let pcbf = null;
					let value = v.value;
					if (typeof v._do_not_trim !== "undefined" && v._do_not_trim) {
					} else {
						value = (""+v.value) !== "" ? (""+v.value).trim() : ""+v.default;
					}

					// Der Schluessel hilft dem Support, verwirrt aber den Einsteiger -
					// deshalb ausblendbar statt fest im Label.
					v.label = v.label + ' <span class="et-opt-key" style="color:grey;">{'+v.key+'}</span>';
					if (typeof v._doc_video !== "undefined" && v._doc_video != "") {
						v.label += ' <span class="dashicons dashicons-external"></span> <a href="'+v._doc_video+'" target="_blank">Video Help</a>';
					}

					switch (v.type) {
						case "editor":
							elem_input = $('<div id="'+v.key+'_editor" style="height:'+(typeof v.additional !== "undefined" && typeof v.additional.height !== "undefined" ? v.additional.height : '500px')+';">').text(value.trim());
							break;
						case "textarea":
							elem_input = $('<textarea>');
							elem_input.attr("placeholder", v.default);
							elem_input.val(value);
							if (typeof v.additional !== "undefined" && typeof v.additional.rows !== "undefined") {
								elem_input.attr("rows", v.additional.rows);
							}
							// optional example template (Saso 2026-11-06: "und
							// einem default template?"): a documented starting
							// point the operator can load with one click — never
							// auto-applied, empty stays the built-in rendering.
							if (typeof v.additional !== "undefined" && typeof v.additional.example !== "undefined" && v.additional.example !== "") {
								let ex_btn = $('<button type="button" class="button button-small">')
									.css({ display: "block", marginTop: "4px" })
									.text(_x('Insert example template', 'label', 'event-tickets-with-ticket-scanner'));
								let ex_target = elem_input;
								let ex_code = v.additional.example;
								ex_btn.on("click", ()=>{
									if (ex_target.val() != "") {
										LAYOUT.renderYesNo(
											_x('Insert example template', 'title', 'event-tickets-with-ticket-scanner'),
											__('The field is not empty — inserting the example replaces the current template text. Continue?', 'event-tickets-with-ticket-scanner'),
											()=>{
												ex_target.val(ex_code).trigger("change");
											});
									} else {
										ex_target.val(ex_code).trigger("change");
									}
								});
								// the option row is appended right after this
								// switch — defer one tick so the button lands
								// under the textarea
								setTimeout(()=>{ if (ex_target.parent().length) ex_btn.insertAfter(ex_target); }, 0);
							}
							break;
						case "vtext":
							elem_input = $('<textarea>');
							elem_input.val(value);
							elem_input.attr("id", "vtext_" + v.key);
							elem_input.attr("data-vtext-key", v.key);
							if (typeof v.additional !== "undefined" && typeof v.additional.rows !== "undefined") {
								elem_input.attr("rows", v.additional.rows);
							}
							if (typeof v.additional !== "undefined" && typeof v.additional.tags !== "undefined") {
								elem_input.data("vtextTags", v.additional.tags);
							}
							break;
						case "checkbox":
							// Accept any truthy representation (1, "1", true, "true", "yes") so a
							// default-on checkbox renders checked even before it is first saved.
							elem_input.prop("checked", v.value === true || v.value === "true" || v.value === "yes" || intval(v.value) === 1);
							elem_input.on("change", function(){
								_makePost('changeOption', {'key':v.key, 'value':elem_input[0].checked ? 1:0});
							});
							elem_div.html(elem_input).append(v.label).append(v.desc !== "" ? '<br><i>'+v.desc+'</i>':'');
							break;
						case "number":
							if (typeof v.additional.min !== "undefined") elem_input.attr("min", v.additional.min);
							break;
						case "dropdown":
							elem_input = $('<select>');
							if (v.additional.multiple) {
								elem_input.prop("multiple", true);
							}
							v.additional.values.forEach(_v=>{
								$('<option>').attr("value", _v.value).html(_v.label).appendTo(elem_input);
							});
							if (v.additional.multiple) {
								if (v.value.length == 0) {
									value = v.default;
								} else {
									value = v.value;
								}
							} else {
								if (value == "") value = 1;
							}
							elem_input.val(value);
							break;
						case "media":
							let image_info = $('<div>');
							let image = $('<image style="display:none;">');
							let image_btn_del = $('<button class="sngmbh_btn sngmbh_btn-delete" style="display:none;">').html(_x('Remove file', 'label', 'event-tickets-with-ticket-scanner'));
							image_btn_del.on('click', ()=>{
								LAYOUT.renderYesNo(_x('Remove file', 'title', 'event-tickets-with-ticket-scanner'), __('Do you really want to remove the file information from this option?', 'event-tickets-with-ticket-scanner'), ()=>{
									elem_input.val("");
									elem_input.trigger("change");
									_renderMedia(0, v, image_info, image, image_btn_del);
								});
							});
							if (typeof v.additional == "undefined") v.additional = {};
							if (v.additional.max) {
								if (v.additional.max.width) {
									image.css("max-width", v.additional.max.width+'px');
								}
								if (v.additional.max.height) {
									image.css("max-height", v.additional.max.height+'px');
								}
							}
							elem_input.attr("type", "hidden");
							let image_btn_add = $('<button style="display:block;" />').addClass("button-primary")
										.html(v.additional.button)
										.on("click", ()=>{
											let is_multiple = typeof v.additional.is_multiple != "undefined" ? v.additional.is_multiple : false;
											let imgContainer = null;
											let type_filter = typeof v.additional.type_filter != "undefined" ? v.additional.type_filter : null;
											_openMediaChooser(elem_input, is_multiple, imgContainer, type_filter);
										});
							$('<div/>').css({"margin-bottom": "15px","margin-right": "15px"})
								.html(v.label+'<br>')
								.append(image_btn_add)
								.append(v.desc !== "" ? '<i>'+v.desc+'</i>':'')
								.append(elem_input)
								.append(image_info)
								.append(image)
								.append(image_btn_del)
								.appendTo(elem_div);
							_renderMedia(value, v, image_info, image, image_btn_del);
							pcbf = function() {
								image_info.html(_getSpinnerHTML());
								image.css('display', 'none');
							}
							cbf = function () {
								let value = elem_input.val();
								_renderMedia(value, v, image_info, image, image_btn_del);
							}
							break;
					}

					if (v.type != "checkbox") {
						if (v.type != "media") {
							elem_div.html(v.label+'<br>').append(elem_input);
							let desc = v.desc+" ";
							if (typeof v._do_not_trim !== "undefined" && v._do_not_trim) {
								desc += 'To leave this value blank, enter a space. ';
							}
							desc = desc.trim();
							elem_div.append(desc !== "" ? '<br><i>'+desc+'</i>':'');
						}
						if (v.type != "number" && v.type != "color" && v.type != "vtext") {
							elem_input.css({"width":"90%"});
						}
						if (v.type != "dropdown" && v.type != "editor" && v.type != "vtext") {
							elem_input.attr("value",value);
						}
						if (v.type != "editor" && v.type != "vtext") {
							elem_input.on("change", ()=>{
								let value = elem_input.val();
								_saveOptionValue(v.key, value, cbf, pcbf);
							});
						}
					}

					elem_input.attr("data-key", v.key);

					if (v.key == "serial") {
						// Reads the stored license state and asks the premium plugin to refresh it
						// (nothing leaves this site from here). The premium family injects its own
						// button next to this field and removes this one when it does; it stays as
						// the fallback for premium builds that do not.
						let serialStatusSpan = $('<span class="saso-license-inline-status">');
						let serialCheckBtn = $('<button class="button button-secondary">').html(__('Check License', 'event-tickets-with-ticket-scanner'));
						serialCheckBtn.on('click', function(e) {
							e.preventDefault();
							serialCheckBtn.prop('disabled', true).html(__('Checking...', 'event-tickets-with-ticket-scanner'));
							serialStatusSpan.html(_buildLicenseStatusBadge(null, { pending: true }));
							_makePost('recheckLicense', {}, function(result) {
								serialCheckBtn.prop('disabled', false).html(__('Check License', 'event-tickets-with-ticket-scanner'));
								if (result) {
								serialStatusSpan.html(_buildLicenseStatusBadge(result));
								}
							}, function() {
								serialCheckBtn.prop('disabled', false).html(__('Check License', 'event-tickets-with-ticket-scanner'));
								serialStatusSpan.html(_buildLicenseStatusBadge(null));
							});
						});
											// Check License Button auf eigener Zeile (Saso 2026-08-13).
					let serialCheckRow = $('<div class="saso-serial-check">').append(serialCheckBtn);
					elem_div.append(serialCheckRow).append(serialStatusSpan);
					}

					if (v.key == "wcassignmentUseGlobalSerialFormatter") {
						let option = __getOptionByKey('wcassignmentUseGlobalSerialFormatter_values');
						let formatterValues = null;
						if (option.value != "") {
							try {
								formatterValues = JSON.parse(option.value);
							} catch (e) {
								//console.log(e);
							}
						}
						let extra_div = $('<div>').appendTo(elem_div).css("margin-top", "10px").css("margin-left", "50px").css("padding", "10px").css("border", "1px solid black");
						// render here den formatter
						let serialCodeFormatter = _form_fields_serial_format(extra_div);
						serialCodeFormatter.setNoNumberOptions();
						serialCodeFormatter.setFormatterValues(formatterValues);
						serialCodeFormatter.setCallbackHandle(_formatterValues=>{
							// speicher formatterValues
							_makePost('changeOption', {'key':'wcassignmentUseGlobalSerialFormatter_values', 'value':JSON.stringify(_formatterValues)});
						});
						serialCodeFormatter.render();
					}

					if (v.key == "wcTicketDesignerTemplate") {
						$('<button class="button button-primary">').html("Show Default Template").on("click", e=>{
							LAYOUT.renderInfoBox(_x('Ticket Default Template', 'title', 'event-tickets-with-ticket-scanner'), $('<textarea style="width:100%;height:400px">').val(v.default));
						}).appendTo(div_options);
					}

					if (v.type == "editor") {
						//https://ace.c9.io/#nav=howto
						let btn_group = $('<div>').prependTo(elem_div);
						editor[v.key+"_editor"] = null; // will be filled later
						editor[v.key+"_btn"] = $('<button class="button button-primary">').prop("disabled", true).html(_x('Save Template Code', 'title', 'event-tickets-with-ticket-scanner')).on("click", evt=>{
							let value = editor[v.key+"_editor"].getValue().trim();
							_saveOptionValue(v.key, value, cbf, pcbf);
							editor[v.key+"_btn"].prop("disabled", true);
						}).appendTo(btn_group);
						$('<button class="sngmbh_btn-delete">').html(_x('Copy Template Code To Live Code', 'title', 'event-tickets-with-ticket-scanner')).on("click", evt=>{
							LAYOUT.renderYesNo(_x('Replace Live Template Code', 'title', 'event-tickets-with-ticket-scanner'), __('Do you want to replace the live template code with the template code from the test?', 'event-tickets-with-ticket-scanner'), ()=>{
								let value = editor[v.key+"_editor"].getValue().trim();
								$('input[data-key="'+v.key.replace("Test", "")+'"').val(value).trigger("change");
								if (v.key == "wcTicketDesignerTemplateTest") {
									$('input[data-key="wcTicketPDFZeroMargin"').prop("checked",$('input[data-key="wcTicketPDFZeroMarginTest"').is(':checked')).trigger("change");
									$('input[data-key="wcTicketPDFFullBleed"').prop("checked",$('input[data-key="wcTicketPDFFullBleedTest"').is(':checked')).trigger("change");
									$('input[data-key="wcTicketPDFisRTL"').prop("checked",$('input[data-key="wcTicketPDFisRTLTest"').is(':checked')).trigger("change");
									$('input[data-key="wcTicketSizeWidth"').val($('input[data-key="wcTicketSizeWidthTest"').val()).trigger("change");
									$('input[data-key="wcTicketSizeHeight"').val($('input[data-key="wcTicketSizeHeightTest"').val()).trigger("change");
									$('input[data-key="wcTicketQRSize"').val($('input[data-key="wcTicketQRSizeTest"').val()).trigger("change");
									$('input[data-key="wcTicketPDFBackgroundColor"').val($('input[data-key="wcTicketPDFBackgroundColorTest"').val()).trigger("change");
								}
							});
						}).appendTo(btn_group);

						if (v.key == "wcTicketDesignerTemplateTest") {
							let ticket_test_chooser = $('<div>');
							let ticket_template_chooser = $('<div style="padding-top:5px;padding-bottom:20px;">').html('<b>Templates</b><br>You can choose from the templates below to have a starting point.<br>').appendTo(ticket_test_chooser);
							let ticket_test_select = $('<select>').appendTo(ticket_test_chooser);
							let ticket_test_direct_input = $('<input type="text" style="width:180px;" placeholder="or enter a public ticket number">');
							// display the template thumbnails
							for(let a=0;a<reply.ticket_templates.length;a++) {
								let ticket_template = reply.ticket_templates[a];
								__createTicketTemplateChooserBox(ticket_template, editor).appendTo(ticket_template_chooser);
							}

							if (OPTIONS.tickets_for_testing.length > 0) {
								let option_values = [];
								for(let a=0;a<OPTIONS.tickets_for_testing.length;a++) {
									let ticket = OPTIONS.tickets_for_testing[a];
									let metaObj = null;
									try {
										metaObj = JSON.parse(ticket.meta);
									} catch(e) {}
									if (metaObj != null) {
										option_values.push({t:ticket, m:metaObj});
									}
								}
								if (option_values.length > 0) {
									for(let a=0;a<option_values.length;a++) {
										let item = option_values[a];
										$('<option value="'+item.m.wc_ticket._public_ticket_id+'">')
											.text("Order Id: "+item.t.order_id+" - "+item.m.wc_ticket._public_ticket_id+" - "+item.t._PRODUCT_NAME+" (#"+item.m.woocommerce.product_id+")")
											.attr("data-url-pdf", item.m.wc_ticket._url)
											.appendTo(ticket_test_select);
									}
									ticket_test_direct_input.appendTo(ticket_test_chooser);
									$('<button class="button button-primary" id="wcTicketDesignerTemplateTest_button_PDF">')
										.html(__('Preview Test Template Code as PDF', 'event-tickets-with-ticket-scanner')).
										appendTo(ticket_test_chooser).on("click", ()=>{
											let ticket_url = ticket_test_select.find(":selected").attr("data-url-pdf");
											let v = ticket_test_direct_input.val().trim();
											if (v != "") {
												ticket_url = reply.infos.ticket.ticket_base_url + v; // myAjax.ticket_base_url
											}
											iframe.attr("src", ticket_url+'?pdf&testDesigner=1&t='+time()+'&nonce='+DATA.nonce);
											iframe
												.css("width", "80%")
												.css("height", "500px")
												.css("margin-top", "10px")
												.css("display", "block");
										});
									let iframe = $('<iframe style="display:none;">').appendTo(ticket_test_chooser);
								} else {
									$('<option value="">').text(__("ticket cannot be used. Public Ticket Id missing.",'event-tickets-with-ticket-scanner')).appendTo(ticket_test_select);
								}
							} else {
								$('<option value="">').text(__("no ticket for preview available", 'event-tickets-with-ticket-scanner')).appendTo(ticket_test_select);
							}
							ticket_test_chooser.appendTo(elem_div);
						}
					}

					elem_div.appendTo(div_options);
				}
			});
			__renderContextSuggestions(div_options);
			__refreshOptionsView();
			if (window.location.hash != "") {
				// A deep link from the docs or a support answer must land, even if
				// the filtered view would have hidden that group: it opens all options.
				let anchor = window.location.hash.substring(1);
				if (/^[A-Za-z0-9_-]+$/.test(anchor)
					&& div_options.find('[data-et-groupnode="'+anchor+'"]:visible').length === 0
					&& div_options.find('#'+anchor).length > 0) {
					__setUseCaseMode(false);
				}
				window.setTimeout(()=>{
					let h = window.location.hash;
					window.location.hash = "";
					window.location.hash = h;
				}, 250);
			}
			window.setTimeout(()=>{
				for(var k in editor) {
					if (k.substring(k.length -7) == "_editor") {
						editor[k] = ace.edit(k);
						//editor.wcTicketDesignerTemplateTest_editor.setTheme("ace/theme/monokai");
						editor[k].session.setMode("ace/mode/twig");
						editor[k].setShowPrintMargin(false);
						editor[k].commands.addCommand({name:'save', bindKey:{win:'Ctrl-S', mac:'Command-S'}, readOnly:false, exec:myEditor=>{
							myEditor.trigger("change");
						}});
						editor[k].session.on("change", delta=>{
							editor[k.replace("_editor", "_btn")].prop("disabled", false);
						});
					}
				}
				_initVtextEditors();
			}, 250)

			function __renderTabelleOptionsHistory(container) {
				container.html('');
				let tabelle_history_datatable;
				let table_id = myAjax.divPrefix+'_tabelle_options_history';

				$('<div class="et-toolbar">').css('margin-bottom','10px')
					.append($('<div class="et-btn-group">').append(
						$('<button>').html(__('Refresh table', 'event-tickets-with-ticket-scanner')).addClass("button-secondary").on("click", ()=>{
							tabelle_history_datatable.ajax.reload();
						})
					))
					.appendTo(container);

				let tabelle = $('<table/>').attr("id", table_id);
				tabelle.html('<thead><tr>'
					+'<th></th>'
					+'<th align="left">'+_x('Date', 'label', 'event-tickets-with-ticket-scanner')+'</th>'
					+'<th align="left">'+_x('Option', 'label', 'event-tickets-with-ticket-scanner')+'</th>'
					+'<th align="left">'+_x('Old Value', 'label', 'event-tickets-with-ticket-scanner')+'</th>'
					+'<th align="left">'+_x('New Value', 'label', 'event-tickets-with-ticket-scanner')+'</th>'
					+'<th align="left">'+_x('Changed By', 'label', 'event-tickets-with-ticket-scanner')+'</th>'
					+'<th></th>'
					+'</tr></thead>');
				container.append(tabelle);

				$(tabelle).DataTable().clear().destroy();
				tabelle_history_datatable = $(tabelle).DataTable({
					"responsive": true,
					"searching": true,
					"ordering": true,
					"processing": true,
					"serverSide": true,
					"stateSave": false,
					"pageLength": 25,
					"ajax": {
						url: _requestURL('getOptionsHistory'),
						type: 'POST',
					},
					"order": [[ 1, "desc" ]],
					"columns": [
						{"data": null, "className": 'details-control', "orderable": false, "defaultContent": '', "width": 10},
						{"data": "changed_at", "orderable": true, "width": 140},
						{"data": "option_key", "orderable": true},
						{"data": "old_value", "orderable": false, "render": function(data) {
							if (data && data.length > 60) return '<span title="'+destroy_tags(data)+'">'+destroy_tags(data.substring(0, 60))+'&hellip;</span>';
							return destroy_tags(data);
						}},
						{"data": "new_value", "orderable": false, "render": function(data) {
							if (data && data.length > 60) return '<span title="'+destroy_tags(data)+'">'+destroy_tags(data.substring(0, 60))+'&hellip;</span>';
							return destroy_tags(data);
						}},
						{"data": "changed_by_name", "orderable": true, "width": 120, "defaultContent": ""},
						{"data": null, "orderable": false, "width": 80, "render": function(data, type, row) {
							return '<div class="et-btn-group"><button class="et-btn-action saso-revert-btn" data-history-id="'+row.id+'">'+_x('Revert', 'label', 'event-tickets-with-ticket-scanner')+'</button></div>';
						}},
					]
				});
				tabelle.css("width", "100%");

				// details-control: expand row to show full values
				$('#'+table_id+' tbody').on('click', 'td.details-control', e=>{
					var tr = $(e.target).parents('tr');
					var row = tabelle_history_datatable.row(tr);
					if (row.child.isShown()) {
						row.child.hide();
						tr.removeClass('shown');
					} else {
						let d = row.data();
						row.child(
							'<div style="padding:5px 10px;">'
							+'<b>'+_x('Old Value', 'label', 'event-tickets-with-ticket-scanner')+':</b><pre style="white-space:pre-wrap;max-height:200px;overflow:auto;">'+destroy_tags(d.old_value)+'</pre>'
							+'<b>'+_x('New Value', 'label', 'event-tickets-with-ticket-scanner')+':</b><pre style="white-space:pre-wrap;max-height:200px;overflow:auto;">'+destroy_tags(d.new_value)+'</pre>'
							+'</div>'
						).show();
						tr.addClass('shown');
					}
				});

				// revert button
				$('#'+table_id+' tbody').on('click', '.saso-revert-btn', e=>{
					let btn = $(e.target);
					let historyId = btn.data('history-id');
					let tr = btn.closest('tr');
					let row = tabelle_history_datatable.row(tr);
					let d = row.data();
					LAYOUT.renderYesNo(
						_x('Revert Option', 'title', 'event-tickets-with-ticket-scanner'),
						sprintf(__('Revert option "%s" to its previous value?', 'event-tickets-with-ticket-scanner'), d.option_key),
						()=>{
							_makePost('revertOption', {history_id: historyId}, function(result) {
								if (result) {
									_displayOptionsArea();
								}
							});
						}
					);
				});
			}

		});
	}

	// ── Congresses Area ──

	function _displayCongressesArea() {
		STATE = 'congresses';
		DIV.html('');
		DIV.append(getBackButtonDiv());
		var $container = $('<div/>').attr('id', 'saso-et-congress-app').appendTo(DIV);
		// Immediate loading feedback like every other topmenu area — the
		// congress admin script replaces this on its first render.
		$container.html(_getSpinnerHTML());

		var _congressV = myAjax._congress_assets_v || myAjax._plugin_version;
		if (!document.getElementById('saso-et-congress-css')) {
			$('<link/>', {
				id:   'saso-et-congress-css',
				rel:  'stylesheet',
				href: myAjax._plugin_home_url + '/css/congress-admin.css?v=' + _congressV
			}).appendTo('head');
		}

		var cfg = { ajaxUrl: myAjax.url, nonce: myAjax.nonce, layout: LAYOUT, variables: myAjax._congressVariables || [] };
		if (window.sasoEtCongressAdmin) {
			window.sasoEtCongressAdmin.init($container, cfg);
		} else {
			$.getScript(myAjax._plugin_home_url + '/js/congress-admin.js?v=' + _congressV, function () {
				if (window.sasoEtCongressAdmin) {
					window.sasoEtCongressAdmin.init($container, cfg);
				}
			});
		}
	}

	// ── Attendance Area with Tabs (#236) ──

	function _displayAttendanceArea() {
		STATE = 'attendance';
		DIV.html(getBackButtonDiv());

		// Tab bar
		let tabBar = $('<div style="display:flex;gap:0;margin-bottom:16px;border-bottom:2px solid #e5e7eb;">').appendTo(DIV);
		let tabSold = $('<button class="button" style="border:none;border-bottom:2px solid var(--et-primary);margin-bottom:-2px;border-radius:0;font-weight:600;">').html(_x('Sold Tickets', 'tab', 'event-tickets-with-ticket-scanner')).appendTo(tabBar);
		let tabRedemption = $('<button class="button" style="border:none;border-bottom:2px solid transparent;margin-bottom:-2px;border-radius:0;color:#666;">').html(_x('Daily Redemption Summary', 'tab', 'event-tickets-with-ticket-scanner')).appendTo(tabBar);

		let tabContentSold = $('<div>').appendTo(DIV);
		let tabContentRedemption = $('<div style="display:none;">').appendTo(DIV);

		function switchTab(active) {
			if (active === 'sold') {
				tabSold.css({'border-bottom-color':'var(--et-primary)','color':'','font-weight':'600'});
				tabRedemption.css({'border-bottom-color':'transparent','color':'#666','font-weight':''});
				tabContentSold.show();
				tabContentRedemption.hide();
			} else {
				tabRedemption.css({'border-bottom-color':'var(--et-primary)','color':'','font-weight':'600'});
				tabSold.css({'border-bottom-color':'transparent','color':'#666','font-weight':''});
				tabContentRedemption.show();
				tabContentSold.hide();
			}
		}
		tabSold.on('click', () => switchTab('sold'));
		tabRedemption.on('click', () => switchTab('redemption'));

		// ── Tab 1: Sold Tickets Calendar ──
		_buildSoldTicketsTab(tabContentSold);

		// ── Tab 2: Daily Redemption Summary ──
		_buildRedemptionTab(tabContentRedemption);
	}

	function _buildSoldTicketsTab(container) {
		container.empty();

		let now = new Date();
		let calMonth = now.getMonth(); // 0-based
		let calYear = now.getFullYear();

		// ── Filter box ──
		let filterCard = $('<div class="et-card" style="padding:12px 16px;margin-bottom:16px;">').appendTo(container);
		let productRow = $('<div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:8px;">').appendTo(filterCard);
		productRow.append('<strong style="margin-right:4px;">' + __('Products:', 'event-tickets-with-ticket-scanner') + '</strong>');
		let productCheckboxes = $('<span style="display:inline-flex;gap:12px;flex-wrap:wrap;">').appendTo(productRow);

		// Export row
		let today = now.toISOString().split('T')[0];
		let exportRow = $('<div style="display:flex;gap:15px;align-items:flex-end;flex-wrap:wrap;">').appendTo(filterCard);
		let div_from = _createDivInput(_x('Export from', 'label', 'event-tickets-with-ticket-scanner')).appendTo(exportRow);
		let input_from = $('<input type="date"/>').val(today).css('padding','4px 8px').appendTo(div_from);
		let div_to = _createDivInput(_x('Export to', 'label', 'event-tickets-with-ticket-scanner')).appendTo(exportRow);
		let input_to = $('<input type="date"/>').val(today).css('padding','4px 8px').appendTo(div_to);
		$('<button/>').addClass("button-secondary").css({'margin-bottom':'15px'}).html('<span class="dashicons dashicons-download" style="vertical-align:middle;margin-right:2px;"></span>' + _x('Export CSV', 'button', 'event-tickets-with-ticket-scanner')).on('click', function() {
			let df = input_from.val(), dt = input_to.val();
			if (!df || !dt) return;
			window.open(_requestURL('downloadSoldTicketsCSV', {date_from: df, date_to: dt, exclude_products: getExcluded().join(',')}), '_blank');
		}).appendTo(exportRow);

		// ── Calendar box ──
		let calCard = $('<div class="et-card" style="padding:16px;">').appendTo(container);

		// Nav: « month year » [Refresh]
		let navRow = $('<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">').appendTo(calCard);
		let navLeft = $('<div style="display:flex;align-items:center;gap:8px;">').appendTo(navRow);
		let btnPrev = $('<button type="button" class="button button-small">&laquo;</button>').appendTo(navLeft);
		let monthLabel = $('<strong style="min-width:140px;text-align:center;">').appendTo(navLeft);
		let btnNext = $('<button type="button" class="button button-small">&raquo;</button>').appendTo(navLeft);
		let btnRefresh = $('<button type="button" class="button button-secondary"><span class="dashicons dashicons-update" style="vertical-align:middle;"></span></button>').appendTo(navRow);

		// Auto-refresh
		let autoRefreshDiv = $('<div style="display:flex;align-items:center;gap:6px;">').appendTo(navRow);
		autoRefreshDiv.append('<span style="font-size:12px;color:#666;">' + __('Auto-refresh:', 'event-tickets-with-ticket-scanner') + '</span>');
		let autoRefreshSelect = $('<select style="padding:2px 20px 2px 4px;font-size:12px;">').appendTo(autoRefreshDiv);
		autoRefreshSelect.append('<option value="0">' + __('Off', 'event-tickets-with-ticket-scanner') + '</option>');
		autoRefreshSelect.append('<option value="10">10s</option>');
		autoRefreshSelect.append('<option value="30">30s</option>');
		autoRefreshSelect.append('<option value="60">1 min</option>');
		autoRefreshSelect.append('<option value="300">5 min</option>');
		let autoRefreshTimer = null;
		let autoRefreshCountdown = $('<span style="font-size:11px;color:#999;min-width:30px;">').appendTo(autoRefreshDiv);

		function startAutoRefresh() {
			stopAutoRefresh();
			let interval = parseInt(autoRefreshSelect.val());
			if (interval <= 0) { autoRefreshCountdown.text(''); return; }
			let remaining = interval;
			autoRefreshCountdown.text(remaining + 's');
			autoRefreshTimer = setInterval(function() {
				remaining--;
				if (remaining <= 0) {
					loadCalendar();
					remaining = interval;
				}
				autoRefreshCountdown.text(remaining + 's');
			}, 1000);
		}
		function stopAutoRefresh() {
			if (autoRefreshTimer) { clearInterval(autoRefreshTimer); autoRefreshTimer = null; }
			autoRefreshCountdown.text('');
		}
		autoRefreshSelect.on('change', startAutoRefresh);

		let calRow = $('<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;align-items:start;">').appendTo(calCard);
		let calendarDiv = $('<div>').appendTo(calRow);
		let detailDiv = $('<div>').appendTo(calRow);

		function getExcluded() {
			let excluded = [];
			productCheckboxes.find('input:not(:checked)').each(function() { excluded.push($(this).val()); });
			return excluded;
		}

		function loadCalendar() {
			let monthNames = [
				__('January'), __('February'), __('March'), __('April'),
				__('May'), __('June'), __('July'), __('August'),
				__('September'), __('October'), __('November'), __('December')
			];
			monthLabel.text(monthNames[calMonth] + ' ' + calYear);
			calendarDiv.html(_getSpinnerHTML());
			detailDiv.html('');

			let first = calYear + '-' + String(calMonth + 1).padStart(2, '0') + '-01';
			let last = calYear + '-' + String(calMonth + 1).padStart(2, '0') + '-' + String(new Date(calYear, calMonth + 1, 0).getDate()).padStart(2, '0');

			_makeGet('getAllDaychooserCalendarData', {
				date_from: first,
				date_to: last,
				exclude_products: getExcluded().join(',')
			}, function(data) {
				renderCalendarGrid(calendarDiv, detailDiv, data);
			}, function() {
				calendarDiv.html('<p style="color:red;">' + __('Error loading data.', 'event-tickets-with-ticket-scanner') + '</p>');
			});
		}

		btnPrev.on('click', function() { calMonth--; if (calMonth < 0) { calMonth = 11; calYear--; } loadCalendar(); });
		btnNext.on('click', function() { calMonth++; if (calMonth > 11) { calMonth = 0; calYear++; } loadCalendar(); });
		btnRefresh.on('click', loadCalendar);

		// Load product list, then load calendar
		_makeGet('getAllDaychooserCalendarData', {date_from: '2099-01-01', date_to: '2099-01-01'}, function(data) {
			if (data.products) {
				data.products.forEach(function(p) {
					let lbl = $('<label style="font-size:13px;cursor:pointer;">');
					let cb = $('<input type="checkbox" value="' + p.id + '" checked>');
					lbl.append(cb).append(' ' + p.name);
					productCheckboxes.append(lbl);
				});
			}
			loadCalendar();
		});
	}

	function renderCalendarGrid(calendarDiv, detailDiv, data) {
		let allDates = data.dates || {};
		let dateFrom = data.date_from;
		let dateTo = data.date_to;

		let startD = new Date(dateFrom + 'T00:00:00');
		let endD = new Date(dateTo + 'T00:00:00');
		let currentMonth = {year: startD.getFullYear(), month: startD.getMonth()};
		let endMonth = {year: endD.getFullYear(), month: endD.getMonth()};

		let monthNames = [
			__('January', 'event-tickets-with-ticket-scanner'), __('February', 'event-tickets-with-ticket-scanner'),
			__('March', 'event-tickets-with-ticket-scanner'), __('April', 'event-tickets-with-ticket-scanner'),
			__('May', 'event-tickets-with-ticket-scanner'), __('June', 'event-tickets-with-ticket-scanner'),
			__('July', 'event-tickets-with-ticket-scanner'), __('August', 'event-tickets-with-ticket-scanner'),
			__('September', 'event-tickets-with-ticket-scanner'), __('October', 'event-tickets-with-ticket-scanner'),
			__('November', 'event-tickets-with-ticket-scanner'), __('December', 'event-tickets-with-ticket-scanner')
		];
		let dayHeaders = [
			__('Mon', 'event-tickets-with-ticket-scanner'), __('Tue', 'event-tickets-with-ticket-scanner'),
			__('Wed', 'event-tickets-with-ticket-scanner'), __('Thu', 'event-tickets-with-ticket-scanner'),
			__('Fri', 'event-tickets-with-ticket-scanner'), __('Sat', 'event-tickets-with-ticket-scanner'),
			__('Sun', 'event-tickets-with-ticket-scanner')
		];

		let $wrapper = $('<div>');
		let grandTotal = 0;

		// Render each month in the range
		while (currentMonth.year < endMonth.year || (currentMonth.year === endMonth.year && currentMonth.month <= endMonth.month)) {
			let year = currentMonth.year;
			let month = currentMonth.month;

			let $monthBlock = $('<div style="margin-bottom:24px;">');
			$monthBlock.append('<h4 style="margin:0 0 8px;">' + monthNames[month] + ' ' + year + '</h4>');

			let $table = $('<table class="widefat" style="table-layout:fixed;text-align:center;">');
			let $thead = $('<thead><tr></tr></thead>');
			for (let i = 0; i < 7; i++) {
				$thead.find('tr').append('<th style="text-align:center;padding:4px;">' + dayHeaders[i] + '</th>');
			}
			$table.append($thead);

			let $tbody = $('<tbody>');
			let firstDay = new Date(year, month, 1).getDay();
			let startOffset = (firstDay === 0 ? 6 : firstDay - 1);
			let daysInMonth = new Date(year, month + 1, 0).getDate();
			let day = 1;

			for (let row = 0; row < 6 && day <= daysInMonth; row++) {
				let $tr = $('<tr>');
				for (let col = 0; col < 7; col++) {
					if ((row === 0 && col < startOffset) || day > daysInMonth) {
						$tr.append('<td style="padding:4px;"></td>');
					} else {
						let dateStr = year + '-' + String(month + 1).padStart(2, '0') + '-' + String(day).padStart(2, '0');
						let dayData = allDates[dateStr] || [];
						let dayTotal = 0;
						dayData.forEach(function(d) { dayTotal += d.count; });
						grandTotal += dayTotal;

						let $td = $('<td style="padding:4px;position:relative;vertical-align:top;height:45px;">');
						$td.append('<div style="font-size:11px;color:#666;">' + day + '</div>');
						if (dayTotal > 0) {
							let $badge = $('<div style="font-weight:bold;color:#0073aa;cursor:pointer;">' + dayTotal + '</div>');
							$badge.data('cal-date', dateStr);
							$badge.data('cal-products', dayData);
							$badge.on('click', function(e) {
								e.preventDefault();
								let ds = $(this).data('cal-date');
								let dd = $(this).data('cal-products');

								detailDiv.html('<h4 style="margin:0 0 8px;">' + sprintf(__('Tickets for %s', 'event-tickets-with-ticket-scanner'), ds) + '</h4>' + _getSpinnerHTML());

								// Load details for each product
								let promises = dd.map(function(p) {
									return new Promise(function(resolve) {
										_makeGet('getProductCalendarDetails', {product_id: p.product_id, date: ds}, function(tickets) {
											resolve({product: p, tickets: tickets || []});
										}, function() {
											resolve({product: p, tickets: []});
										});
									});
								});

								Promise.all(promises).then(function(results) {
									let $detail = $('<div>');
									$detail.append('<h4 style="margin:0 0 8px;">' + sprintf(__('Tickets for %s', 'event-tickets-with-ticket-scanner'), ds) + '</h4>');

									results.forEach(function(r) {
										$detail.append('<strong>' + r.product.product_name + ' (' + r.product.count + ')</strong>');
										if (r.tickets.length === 0) {
											$detail.append('<p><em>' + __('No details available.', 'event-tickets-with-ticket-scanner') + '</em></p>');
											return;
										}
										let $table = $('<table class="widefat striped" style="margin:4px 0 16px;">');
										$table.append('<thead><tr>'
											+ '<th>' + __('Ticket', 'event-tickets-with-ticket-scanner') + '</th>'
											+ '<th>' + __('Order', 'event-tickets-with-ticket-scanner') + '</th>'
											+ '<th>' + __('Status', 'event-tickets-with-ticket-scanner') + '</th>'
											+ '</tr></thead>');
										let $tbody = $('<tbody>');
										r.tickets.forEach(function(t) {
											let ticketHtml = t.code_display;
											let orderHtml = t.order_id > 0
												? '<a href="post.php?post=' + t.order_id + '&action=edit" target="_blank">#' + t.order_id + '</a>'
												: '-';
											let statusText = t.redeemed ? __('Redeemed', 'event-tickets-with-ticket-scanner') : __('Active', 'event-tickets-with-ticket-scanner');
											let statusColor = t.redeemed ? '#d63638' : '#00a32a';
											$tbody.append('<tr><td>' + ticketHtml + '</td><td>' + orderHtml + '</td><td style="color:' + statusColor + ';">' + statusText + '</td></tr>');
										});
										$table.append($tbody);
										$detail.append($table);
									});
									detailDiv.empty().append($detail);
								});
							});
							$td.append($badge);
							$td.css('background', '#f0f7ff');
						}
						$tr.append($td);
						day++;
					}
				}
				$tbody.append($tr);
			}
			$table.append($tbody);
			$monthBlock.append($table);
			$wrapper.append($monthBlock);

			// Next month
			currentMonth.month++;
			if (currentMonth.month > 11) { currentMonth.month = 0; currentMonth.year++; }
		}

		let totalText = grandTotal > 0
			? sprintf(__('Total sold: %d tickets', 'event-tickets-with-ticket-scanner'), grandTotal)
			: __('No tickets found for this month.', 'event-tickets-with-ticket-scanner');
		$wrapper.append('<div style="margin-top:8px;font-size:12px;color:#666;">' + totalText + '</div>');

		calendarDiv.empty().append($wrapper);
	}

	function _buildRedemptionTab(container) {

		// Date range filter + Export button
		let today = new Date().toISOString().split('T')[0];
		let div_filters = $('<div class="et-card"/>').css({'display':'flex','gap':'15px','align-items':'flex-end','flex-wrap':'wrap'}).appendTo(container);

		let div_from = _createDivInput(_x('From', 'label', 'event-tickets-with-ticket-scanner')).appendTo(div_filters);
		let input_from = $('<input type="date"/>').val(today).css('padding','4px 8px').appendTo(div_from);

		let div_to = _createDivInput(_x('To', 'label', 'event-tickets-with-ticket-scanner')).appendTo(div_filters);
		let input_to = $('<input type="date"/>').val(today).css('padding','4px 8px').appendTo(div_to);

		let btn_load = $('<button/>').addClass("button-primary").html(_x('Load', 'button', 'event-tickets-with-ticket-scanner')).appendTo(div_filters);

		let btn_export = $('<button/>').addClass("button-secondary").html('<span class="dashicons dashicons-download" style="vertical-align:middle;margin-right:2px;"></span>' + _x('Export CSV', 'button', 'event-tickets-with-ticket-scanner')).appendTo(div_filters);
		btn_export.on("click", function() {
			let df = input_from.val(), dt = input_to.val();
			if (!df || !dt) return;
			window.open(_requestURL('downloadRedemptionSummary', {date_from: df, date_to: dt}), '_blank');
		});

		// Summary cards
		let div_summary = $('<div/>').css({'display':'flex','gap':'20px','margin-bottom':'15px'}).appendTo(container);
		let cardStyle = {'padding':'15px','background':'white','border-radius':'5px','flex':'1','text-align':'center','border':'1px solid #c3c4c7'};
		let card_redeemed = $('<div/>').css(cardStyle).appendTo(div_summary);
		let card_total = $('<div/>').css(cardStyle).appendTo(div_summary);
		let card_noshow = $('<div/>').css(cardStyle).appendTo(div_summary);

		// Table area
		let div_table = $('<div/>').css({'background':'white','padding':'15px','border-radius':'5px','border':'1px solid #c3c4c7'}).appendTo(container);

		let tabelle_attendance_datatable = null;

		function __loadData() {
			let date_from = input_from.val();
			let date_to = input_to.val();
			if (!date_from || !date_to) return;

			div_table.html(_getSpinnerHTML());
			card_redeemed.html('...');
			card_total.html('...');
			card_noshow.html('...');

			_makeGet('getRedemptionSummary', {date_from: date_from, date_to: date_to}, function(data) {
				// Summary cards
				card_redeemed.html(
					'<h2 style="margin:0;color:#2e74b5;">' + data.summary.total_redeemed + '</h2>' +
					'<p style="margin:5px 0 0;">' + _x('Redeemed', 'label', 'event-tickets-with-ticket-scanner') + '</p>'
				);
				card_total.html(
					'<h2 style="margin:0;color:#666;">' + data.summary.total_codes + '</h2>' +
					'<p style="margin:5px 0 0;">' + _x('Total Tickets', 'label', 'event-tickets-with-ticket-scanner') + '</p>'
				);
				card_noshow.html(
					'<h2 style="margin:0;color:#d63638;">' + data.summary.total_no_show + '</h2>' +
					'<p style="margin:5px 0 0;">' + _x('No Show', 'label', 'event-tickets-with-ticket-scanner') + '</p>'
				);

				// Build DataTable
				let table_id = myAjax.divPrefix + '_tabelle_attendance';
				let tabelle = $('<table/>').attr("id", table_id);
				tabelle.html(
					'<thead><tr>' +
					'<th></th>' +
					'<th>' + _x('Date', 'column', 'event-tickets-with-ticket-scanner') + '</th>' +
					'<th>' + _x('Event / List', 'column', 'event-tickets-with-ticket-scanner') + '</th>' +
					'<th>' + _x('Product', 'column', 'event-tickets-with-ticket-scanner') + '</th>' +
					'<th>' + _x('Redeemed', 'column', 'event-tickets-with-ticket-scanner') + '</th>' +
					'<th>' + _x('Total in List', 'column', 'event-tickets-with-ticket-scanner') + '</th>' +
					'<th>' + _x('No Show', 'column', 'event-tickets-with-ticket-scanner') + '</th>' +
					'</tr></thead>' +
					'<tfoot><tr><th></th><th></th><th></th><th></th><th></th><th></th><th></th></tr></tfoot>'
				);
				div_table.html(tabelle);

				if (tabelle_attendance_datatable) {
					try { tabelle_attendance_datatable.destroy(); } catch(e) {}
				}

				tabelle_attendance_datatable = $('#' + table_id).DataTable({
					"responsive": true,
					"searching": true,
					"ordering": true,
					"processing": false,
					"serverSide": false,
					"stateSave": false,
					"paging": data.rows.length > 25,
					"pageLength": 25,
					"data": data.rows,
					"order": [[1, "desc"], [2, "asc"]],
					"columns": [
						{"data": null, "className": "details-control", "orderable": false, "defaultContent": "", "width": 10},
						{"data": "date", "orderable": true},
						{"data": "list_name", "orderable": true, "render": function(d){ return d || '-'; }},
						{"data": "product_name", "orderable": true, "render": function(d, type, row){
							return row.product_id > 0 ? d + ' <small>(#' + row.product_id + ')</small>' : (d || '-');
						}},
						{"data": "redeemed_count", "orderable": true, "className": "dt-right"},
						{"data": "total_in_list", "orderable": true, "className": "dt-right"},
						{"data": "no_show_count", "orderable": true, "className": "dt-right"}
					],
					"footerCallback": function() {
						let api = this.api();
						let sumRedeemed = api.column(4).data().reduce(function(a, b){ return a + b; }, 0);
						let sumTotal = api.column(5).data().reduce(function(a, b){ return a + b; }, 0);
						let sumNoShow = api.column(6).data().reduce(function(a, b){ return a + b; }, 0);
						$(api.column(0).footer()).html('');
						$(api.column(1).footer()).html('<b>' + _x('Total', 'label', 'event-tickets-with-ticket-scanner') + '</b>');
						$(api.column(2).footer()).html('');
						$(api.column(3).footer()).html('');
						$(api.column(4).footer()).html('<b>' + sumRedeemed + '</b>');
						$(api.column(5).footer()).html('<b>' + sumTotal + '</b>');
						$(api.column(6).footer()).html('<b>' + sumNoShow + '</b>');
					}
				});
				tabelle.css("width", "100%");

				// Drill-down: click details-control to show individual codes
				$('#' + table_id + ' tbody').on('click', 'td.details-control', function() {
					let tr = $(this).closest('tr');
					let row = tabelle_attendance_datatable.row(tr);
					if (row.child.isShown()) {
						row.child.hide();
						tr.removeClass('shown');
					} else {
						let d = row.data();
						let childDiv = $('<div/>').css('padding', '5px 10px').html(_getSpinnerHTML());
						row.child(childDiv).show();
						tr.addClass('shown');

						_makeGet('getRedemptionDetails', {date: d.date, list_id: d.list_id}, function(details) {
							if (!details || details.length === 0) {
								childDiv.html('<p><i>' + _x('No individual ticket data available.', 'label', 'event-tickets-with-ticket-scanner') + '</i></p>');
								return;
							}
							let html = '<table class="widefat striped" style="margin:5px 0;">' +
								'<thead><tr>' +
								'<th>' + _x('Ticket', 'column', 'event-tickets-with-ticket-scanner') + '</th>' +
								'<th>' + _x('Order', 'column', 'event-tickets-with-ticket-scanner') + '</th>' +
								'<th>' + _x('Redeemed At', 'column', 'event-tickets-with-ticket-scanner') + '</th>' +
								'</tr></thead><tbody>';
							for (let i = 0; i < details.length; i++) {
								let item = details[i];
								let orderLink = item.order_id > 0
									? '#' + item.order_id + ' <a target="_blank" href="post.php?post=' + item.order_id + '&action=edit">' + _x('View', 'label', 'event-tickets-with-ticket-scanner') + '</a>'
									: '-';
								html += '<tr><td>' + item.code_display + '</td><td>' + orderLink + '</td><td>' + item.redeemed_time + '</td></tr>';
							}
							html += '</tbody></table>';
							childDiv.html(html);
						}, function() {
							childDiv.html('<p style="color:red;">' + _x('Error loading details.', 'label', 'event-tickets-with-ticket-scanner') + '</p>');
						});
					}
				});
			}, function(response) {
				div_table.html('<p style="color:red;">' + (response.data || _x('Error loading data.', 'label', 'event-tickets-with-ticket-scanner')) + '</p>');
				card_redeemed.html('-');
				card_total.html('-');
				card_noshow.html('-');
			});
		}

		btn_load.on("click", __loadData);
		__loadData();
	}

	// ── End Attendance ──

	function getSuffixFromFilename(filename) {
		let extension = filename.slice(filename.lastIndexOf('.') + 1);
		return extension;
	}
	function _renderMedia(mediaId, v, image_info, image, image_btn_del) {
		if (mediaId != "" && parseInt(mediaId) != 0) {
			_getMediaData(mediaId, data=>{
				let suffix = getSuffixFromFilename(data.url.replace(/^.*[\\\/]/,'')).toLowerCase();
				let info = suffix != "pdf" ? '('+data.meta.width+'x'+data.meta.height+')' : '';
				image_info.html('<b>'+_x('Title', 'title', 'event-tickets-with-ticket-scanner')+':</b> '+data.title+' '+info);
				if (v.additional.max && v.additional.msg_error_max) {
					if (v.additional.max.width && v.additional.msg_error_max.width && data.meta.width > v.additional.max.width) image_info.append('<div style="color:red;">'+v.additional.msg_error_max.width+'</div>');
					if (v.additional.max.height && v.additional.msg_error_max.height && data.meta.height > v.additional.max.height) image_info.append('<div style="color:red;">'+v.additional.msg_error_max.height+'</div>');
				}
				if (suffix != "pdf") {
					image.attr("src", data.url).css("display","block");
				}
				image_btn_del.css("display", "block");
			});
		} else {
			image_info.html("");
			image.css("display", "none");
			image_btn_del.css("display", "none");
		}
	}
	function _initVtextEditors() {
		if (typeof wp === "undefined" || !wp.oldEditor) return;
		$('textarea[data-vtext-key]').each(function(){
			let $ta = $(this);
			let editorId = $ta.attr("id");
			let key = $ta.attr("data-vtext-key");
			let tagGroups = $ta.data("vtextTags") || null;
			if ($ta.data("vtext-init")) return; // already initialised
			$ta.data("vtext-init", true);
			// Drop any stale TinyMCE instance with the same id (options area re-render)
			wp.oldEditor.remove(editorId);

			let toolbar1 = 'formatselect,bold,italic,underline,bullist,numlist,blockquote,alignleft,aligncenter,alignright,link,unlink,forecolor,removeformat';
			if (tagGroups && tagGroups.length) toolbar1 += ',etInsertTag';

			wp.oldEditor.initialize(editorId, {
				tinymce: {
					toolbar1: toolbar1,
					height: 200,
					setup: function(ed){
						let _save = ()=>{
							let value = ed.getContent();
							_saveOptionValue(key, value);
						};
						// Save on blur and after content settles (debounced)
						ed.on('blur', _save);
						let _t = null;
						ed.on('change keyup', ()=>{
							window.clearTimeout(_t);
							_t = window.setTimeout(_save, 1200);
						});
						// Tag picker menubutton (grouped submenus)
						if (tagGroups && tagGroups.length) {
							let menuItems = tagGroups.map(g=>{
								return {
									text: g.group,
									menu: g.tags.map(tag=>({
										text: tag,
										onclick: function(){ ed.insertContent(tag); }
									}))
								};
							});
							ed.addButton('etInsertTag', {
								type: 'menubutton',
								text: __('Insert Tag', 'event-tickets-with-ticket-scanner'),
								icon: false,
								menu: menuItems
							});
						}
					}
				},
				quicktags: true,
				mediaButtons: false
			});
		});
	}
	function _openMediaChooser(input_elem, multiple, imgContainer, typeFilter) {
		var image_frame;
 		if(image_frame){
     		image_frame.open();
		}
		if (!typeFilter) typeFilter = 'image';
		multiple ? multiple = true : multiple = false;
        // Define image_frame as wp.media object
		image_frame = wp.media({
			title: _x('Select Media', 'title', 'event-tickets-with-ticket-scanner'),
            multiple : multiple,
			library : {
            	type : typeFilter,
			}
		});

		image_frame.on('close',function() {
			// On close, get selections and save to the hidden input
			// plus other AJAX stuff to refresh the image preview
			var selection =  image_frame.state().get('selection');

			if (imgContainer) { // zeige erstes bild an
				var attachment = selection.first().toJSON();
				imgContainer.html( '<img src="'+attachment.url+'" style="max-width:100%;"/>' );
			}

			var gallery_ids = new Array();
			var my_index = 0;
			selection.each(function(attachment) {
				gallery_ids[my_index] = attachment['id'];
				my_index++;
			});
			var ids = gallery_ids.join(",");
			input_elem.val(ids);
			input_elem.trigger("change");
   		});

		image_frame.on('open',function() {
			// On open, get the id from the hidden input
			// and select the appropiate images in the media manager
			var selection =  image_frame.state().get('selection');
			var ids = input_elem.val().split(',');
			ids.forEach(function(id) {
				var attachment = wp.media.attachment(id);
				attachment.fetch();
				selection.add( attachment ? [ attachment ] : [] );
			});
		});
		image_frame.open();
	} // ende openmediachooser

	function getBackButtonDiv() {
		let div_buttons = $('<div class="event-tickets-with-ticket-scanner-topbar">');
		let div = $('<div/>').addClass("event-tickets-with-ticket-scanner-topbar-left").append(
			$('<button />')
				.addClass("event-tickets-with-ticket-scanner-back-btn")
				.html('<span class="event-tickets-with-ticket-scanner-back-icon">&lt;</span> ' + _x('Back', 'label', 'event-tickets-with-ticket-scanner'))
				.on("click", ()=>{ LAYOUT.renderAdminPageLayout(); }
			)
		);
		div_buttons.append(div);
		div_buttons.append(_displaySettingAreaButton());
		return div_buttons;
	}

	// ── Products & Tax (own SECTION, 3.3.0, vault specs/imported-from-plugin/plan-products-mwst.md) ──────
	// Its own tab of the Options page — the exact pattern of Seating Plans /
	// Ticket Templates: a tab-nav entry hardcoded in backend.js (no options
	// entry, no use-case group), own display STATE, deep link &display=productstax.
	// (a) VAT rate management (getTaxRates / saveTaxRate / deleteTaxRate)
	// and (b) products management across all lists + global (list_id = 0)
	// with type event/product/fee, price, rate assignment, optional /
	// auto-add flags. Both lists render as DataTables (authtokens pattern:
	// keyed JSON rows, deferRender, columns.render, search + sort + paging —
	// built for growing data, no limit-clipped HTML dumps), add/edit runs in
	// jQuery-UI dialogs (authtokens-mask pattern), deletes stay confirmed and
	// soft (server-side is_deleted). SRP: PHP delivers data, JS renders; all
	// writes go through the existing AJAX actions. Deep link:
	// &display=productstax opens the Options page with this tab pinned.
	let PRODUCTSTAX_DIV = null;
	let __ptRates = [];
	let __ptLists = [];
	let __ptProducts = [];
	let __ptRatesTableDt = null;
	let __ptProductsTableDt = null;

	// percent ALWAYS renders with a decimal point (locale-independent house
	// rule): 19 -> "19", 19.5 -> "19.5", never "19,5"
	function __ptFormatPercent(v) {
		let n = parseFloat(v);
		if (isNaN(n)) return '0';
		return String(Math.round(n * 100) / 100);
	}

	function __ptEsc(s) {
		return $('<span/>').text(s == null ? '' : String(s)).html();
	}

	function __ptTypeName(t) {
		if (t === 'product') return _x('Product', 'label', 'event-tickets-with-ticket-scanner');
		if (t === 'fee') return _x('Fee', 'label', 'event-tickets-with-ticket-scanner');
		return _x('Event ticket', 'label', 'event-tickets-with-ticket-scanner');
	}

	// one parallel sweep (rates + products + lists); render when all three are in
	function __ptLoadData(cbf) {
		let pending = 3;
		let fin = () => { pending--; if (pending === 0 && cbf) { let f = cbf; cbf = null; f(); } };
		_makePost('getTaxRates', {}, ret => { __ptRates = (ret && ret.tax_rates) || []; fin(); }, () => { __ptRates = []; fin(); });
		_makePost('getProductsForAdmin', {}, ret => { __ptProducts = (ret && ret.products) || []; fin(); }, () => { __ptProducts = []; fin(); });
		getDataLists(() => { __ptLists = DATA_LISTS || []; fin(); });
	}

	function __ptReload() {
		__ptLoadData(() => { __renderProductsTax(); });
	}

	// called from the tab click (Seating Plans pattern): the tab is the
	// section owner — no options/search machinery around it anymore
	function __mountProductsTaxSection(target) {
		// own display state (like STATE = 'seatingplan' for Seating Plans)
		STATE = 'productstax';
		// a previous visit's DataTable instances belong to removed DOM —
		// destroy them so the registry does not keep orphaned tables alive
		if (__ptRatesTableDt) { try { __ptRatesTableDt.destroy(); } catch (e) {} __ptRatesTableDt = null; }
		if (__ptProductsTableDt) { try { __ptProductsTableDt.destroy(); } catch (e) {} __ptProductsTableDt = null; }
		PRODUCTSTAX_DIV = $('<div/>')
			.html(_getSpinnerHTML())
			.appendTo(target);
		__ptLoadData(() => {
			__renderProductsTax();
		});
	}

	function __ptRateOptions(selectedId) {
		let sel = $('<select name="etPtProdRate" style="width:100%;"/>');
		sel.append($('<option/>').val('0').text(_x('No tax rate', 'label', 'event-tickets-with-ticket-scanner')));
		__ptRates.forEach(r => {
			sel.append($('<option/>').val(String(parseInt(r.id, 10))).text(r.name + ' (' + __ptFormatPercent(r.percent) + ' %)').prop('selected', parseInt(r.id, 10) === parseInt(selectedId || 0, 10)));
		});
		return sel;
	}

	function __ptListOptions(selectedId) {
		let sel = $('<select name="etPtProdList" style="width:100%;max-width:260px;"/>');
		sel.append($('<option/>').val('0').text(_x('Global (no list)', 'label', 'event-tickets-with-ticket-scanner')));
		__ptLists.forEach(l => {
			sel.append($('<option/>').val(String(parseInt(l.id, 10))).text(l.name).prop('selected', parseInt(l.id, 10) === parseInt(selectedId || 0, 10)));
		});
		return sel;
	}

	// add/edit one VAT rate — jQuery-UI dialog (authtokens-mask pattern).
	// Everything the dialog renders is plain form markup: jQuery-UI moves the
	// widget outside the admin page container, so et-* card/pill classes must
	// not be relied on here (see the dialog CSS scope rule).
	function __ptRateDialog(r) {
		let isEdit = r && parseInt(r.id, 10) > 0;
		let dlg = null;
		function __submitRateForm() {
			let payload = {
				name: dlg.find('[name="etPtRateName"]').val(),
				percent: dlg.find('[name="etPtRatePercent"]').val(),
				aktiv: dlg.find('[name="etPtRateAktiv"]').prop('checked') ? 1 : 0,
			};
			if (isEdit) payload.id = parseInt(r.id, 10);
			_makePost('saveTaxRate', payload, () => { closeDialog(dlg); __ptReload(); }, response => {
				// keep the dialog open so the input can be fixed; the server
				// reasons (#9279 ...) render as the house fatal-error box
				if (response && response.data && typeof response.data.slice === 'function' && response.data.slice(0, 1) === '#') {
					LAYOUT.renderFatalError(response.data);
				}
			});
		}
		let _options = {
			title: isEdit ? _x('Edit VAT rate', 'title', 'event-tickets-with-ticket-scanner') : _x('Add VAT rate', 'title', 'event-tickets-with-ticket-scanner'),
			modal: true,
			width: 420,
			buttons: [
				{ text: _x('Save', 'label', 'event-tickets-with-ticket-scanner'), click: function () { __submitRateForm(); } },
				{ text: _x('Cancel', 'label', 'event-tickets-with-ticket-scanner'), click: function () { closeDialog(this); } },
			],
		};
		dlg = $('<div/>').html(
			'<form>'
			+ '<p>' + _x('Name', 'label', 'event-tickets-with-ticket-scanner') + '<br><input name="etPtRateName" type="text" style="width:100%;" required></p>'
			+ '<p>' + _x('Percent', 'label', 'event-tickets-with-ticket-scanner') + '<br><input name="etPtRatePercent" type="text" inputmode="decimal" style="width:120px;" placeholder="19" title="19 / 19,5 / 7.5"></p>'
			+ '<p><label style="cursor:pointer;font-weight:normal;"><input type="checkbox" name="etPtRateAktiv"> ' + _x('Active', 'label', 'event-tickets-with-ticket-scanner') + '</label></p>'
			+ '</form>'
		);
		dlg.dialog(_options);
		dlg.find('[name="etPtRateName"]').val(isEdit ? (r.name == null ? '' : r.name) : '');
		dlg.find('[name="etPtRatePercent"]').val(isEdit ? __ptFormatPercent(r.percent) : '');
		dlg.find('[name="etPtRateAktiv"]').prop('checked', !isEdit || parseInt(r.aktiv, 10) === 1);
		dlg.find('form').on('submit', e => { e.preventDefault(); __submitRateForm(); });
	}

	// add/edit one product — jQuery-UI dialog; flags show/hide by type:
	// Optional only for type 'product', Auto-add only for type 'fee'
	function __ptProductDialog(p) {
		let isEdit = p && parseInt(p.id, 10) > 0;
		let dlg = null;
		let optWrap = $('<label style="white-space:nowrap;display:none;align-items:center;gap:4px;cursor:pointer;font-weight:normal;" title="' + _x('Optional add-on: the customer chooses whether to take it (shop and Kasse show a checkbox).', 'label', 'event-tickets-with-ticket-scanner') + '"/>');
		let opt = $('<input type="checkbox" name="etPtProdOptional"/>').appendTo(optWrap);
		optWrap.append(document.createTextNode(' ' + _x('Optional', 'label', 'event-tickets-with-ticket-scanner')));
		let autoWrap = $('<label style="white-space:nowrap;display:none;align-items:center;gap:4px;cursor:pointer;font-weight:normal;" title="' + _x('The fee is added to every order by default (e.g. pre-sale or system fee).', 'label', 'event-tickets-with-ticket-scanner') + '"/>');
		let auto = $('<input type="checkbox" name="etPtProdAuto"/>').appendTo(autoWrap);
		autoWrap.append(document.createTextNode(' ' + _x('Auto-add', 'label', 'event-tickets-with-ticket-scanner')));
		function __refreshFlags() {
			let t = dlg.find('[name="etPtProdType"]').val();
			optWrap.css('display', t === 'product' ? 'flex' : 'none');
			autoWrap.css('display', t === 'fee' ? 'flex' : 'none');
		}
		function __submitProductForm() {
			// a hidden flag is not editable here — keep its stored value on
			// edit instead of silently clearing it; on CREATE there is no
			// product object yet, hidden flags default to 0 (never read p)
			let optHidden = optWrap.css('display') === 'none';
			let autoHidden = autoWrap.css('display') === 'none';
			let payload = {
				name: dlg.find('[name="etPtProdName"]').val(),
				product_type: dlg.find('[name="etPtProdType"]').val(),
				price: dlg.find('[name="etPtProdPrice"]').val(),
				currency: dlg.find('[name="etPtProdCurrency"]').val(),
				tax_rate_id: parseInt(dlg.find('[name="etPtProdRate"]').val(), 10) || 0,
				list_id: parseInt(dlg.find('[name="etPtProdList"]').val(), 10) || 0,
				is_optional: optHidden ? (isEdit ? (parseInt(p.is_optional, 10) || 0) : 0) : (opt.prop('checked') ? 1 : 0),
				auto_add: autoHidden ? (isEdit ? (parseInt(p.auto_add, 10) || 0) : 0) : (auto.prop('checked') ? 1 : 0),
				aktiv: dlg.find('[name="etPtProdAktiv"]').prop('checked') ? 1 : 0,
			};
			if (isEdit) payload.id = parseInt(p.id, 10);
			_makePost(isEdit ? 'editTicketProduct' : 'addTicketProduct', payload, () => { closeDialog(dlg); __ptReload(); }, response => {
				if (response && response.data && typeof response.data.slice === 'function' && response.data.slice(0, 1) === '#') {
					LAYOUT.renderFatalError(response.data);
				}
			});
		}
		let _options = {
			title: isEdit ? _x('Edit product', 'title', 'event-tickets-with-ticket-scanner') : _x('Add product', 'title', 'event-tickets-with-ticket-scanner'),
			modal: true,
			width: 480,
			buttons: [
				{ text: _x('Save', 'label', 'event-tickets-with-ticket-scanner'), click: function () { __submitProductForm(); } },
				{ text: _x('Cancel', 'label', 'event-tickets-with-ticket-scanner'), click: function () { closeDialog(this); } },
			],
		};
		dlg = $('<div/>').html(
			'<form>'
			+ '<p>' + _x('Name', 'label', 'event-tickets-with-ticket-scanner') + '<br><input name="etPtProdName" type="text" style="width:100%;" required></p>'
			+ '<p style="margin-bottom:4px;">' + __('Type', 'event-tickets-with-ticket-scanner') + '<br>'
			+ '<select name="etPtProdType" style="width:100%;">'
			+ '<option value="event">' + _x('Event ticket', 'label', 'event-tickets-with-ticket-scanner') + '</option>'
			+ '<option value="product">' + _x('Product', 'label', 'event-tickets-with-ticket-scanner') + '</option>'
			+ '<option value="fee">' + _x('Fee', 'label', 'event-tickets-with-ticket-scanner') + '</option>'
			+ '</select></p>'
			+ '<div style="display:flex;gap:8px;"><p style="flex:1;">' + _x('Price', 'label', 'event-tickets-with-ticket-scanner') + '<br><input name="etPtProdPrice" type="text" inputmode="decimal" style="width:100%;" placeholder="19.90"></p>'
			+ '<p style="width:80px;">' + _x('Currency', 'label', 'event-tickets-with-ticket-scanner') + '<br><input name="etPtProdCurrency" type="text" style="width:100%;" placeholder="EUR"></p></div>'
			+ '<p>' + _x('Tax rate', 'column', 'event-tickets-with-ticket-scanner') + '<br><span class="et-pt-rate-slot"></span></p>'
			+ '<p>' + _x('List', 'column', 'event-tickets-with-ticket-scanner') + '<br><span class="et-pt-list-slot"></span></p>'
			+ '<p style="margin-bottom:4px;"><span class="et-pt-opt-slot"></span></p>'
			+ '<p style="margin-bottom:4px;"><span class="et-pt-auto-slot"></span></p>'
			+ '<p><label style="cursor:pointer;font-weight:normal;"><input type="checkbox" name="etPtProdAktiv"> ' + _x('Active', 'label', 'event-tickets-with-ticket-scanner') + '</label></p>'
			+ '</form>'
		);
		dlg.dialog(_options);
		dlg.find('.et-pt-rate-slot').append(__ptRateOptions(isEdit ? p.tax_rate_id : 0));
		dlg.find('.et-pt-list-slot').append(__ptListOptions(isEdit ? p.list_id : 0));
		dlg.find('.et-pt-opt-slot').append(optWrap);
		dlg.find('.et-pt-auto-slot').append(autoWrap);
		dlg.find('[name="etPtProdName"]').val(isEdit ? (p.name == null ? '' : p.name) : '');
		dlg.find('[name="etPtProdType"]').val(isEdit ? (p.product_type || 'event') : 'event');
		dlg.find('[name="etPtProdPrice"]').val(isEdit ? ((parseInt(p.price_cents, 10) || 0) / 100).toFixed(2) : '');
		dlg.find('[name="etPtProdCurrency"]').val(isEdit ? String(p.currency == null ? '' : p.currency) : '');
		opt.prop('checked', isEdit && parseInt(p.is_optional, 10) === 1);
		auto.prop('checked', isEdit && parseInt(p.auto_add, 10) === 1);
		dlg.find('[name="etPtProdAktiv"]').prop('checked', !isEdit || parseInt(p.aktiv, 10) === 1);
		dlg.find('[name="etPtProdType"]').on('change', __refreshFlags);
		__refreshFlags();
		dlg.find('form').on('submit', e => { e.preventDefault(); __submitProductForm(); });
	}

	// ── VAT rates table: DataTables, keyed JSON rows, deferred rendering ──
	function __ptRenderRatesTable() {
		if (!PRODUCTSTAX_DIV) return;
		let table_id = myAjax.divPrefix + '_pt_rates';
		let tabelle = $('<table/>').attr('id', table_id);
		tabelle.html('<thead><tr>'
			+ '<th>' + _x('Name', 'column', 'event-tickets-with-ticket-scanner') + '</th>'
			+ '<th>' + _x('Percent', 'column', 'event-tickets-with-ticket-scanner') + '</th>'
			+ '<th>' + _x('Active', 'column', 'event-tickets-with-ticket-scanner') + '</th>'
			+ '<th></th>'
			+ '</tr></thead>');
		PRODUCTSTAX_DIV.find('.et-pt-rates-table').html(tabelle);
		let table = $('#' + table_id);
		if ($.fn.DataTable.isDataTable(table)) $(table).DataTable().destroy();
		__ptRatesTableDt = $(table).DataTable({
			"responsive": true,
			"searching": true,
			"ordering": true,
			"deferRender": true,
			"processing": false,
			"serverSide": false,
			"stateSave": false,
			"pageLength": 10,
			"language": { "emptyTable": _x('No VAT rates yet.', 'label', 'event-tickets-with-ticket-scanner') },
			"data": __ptRates || [],
			"order": [[1, 'desc']],
			"columns": [
				{ "data": "name", "render": (d, type) => type === 'display' ? __ptEsc(d) : (d || '') },
				{ "data": "percent", "className": "dt-center", "width": "90px",
					"render": (d, type) => type === 'display' ? __ptEsc(__ptFormatPercent(d)) + ' %' : (parseFloat(d) || 0) },
				{ "data": "aktiv", "className": "dt-center", "width": "80px",
					"render": (d, type) => {
						let label = parseInt(d, 10) === 1 ? _x('Yes', 'label', 'event-tickets-with-ticket-scanner') : _x('No', 'label', 'event-tickets-with-ticket-scanner');
						return type === 'display' ? __ptEsc(label) : (parseInt(d, 10) === 1 ? 1 : 0);
					} },
				{ "data": null, "orderable": false, "className": "dt-right", "width": "170px",
					"render": () =>
						'<div class="et-btn-group"><button class="et-btn-action" data-type="edit">' + _x('Edit', 'label', 'event-tickets-with-ticket-scanner') + '</button></div>'
						+ '<div class="et-btn-group et-btn-group--danger"><button class="et-btn-action et-btn-action--danger" data-type="delete">' + _x('Remove', 'label', 'event-tickets-with-ticket-scanner') + '</button></div>' },
			],
		});
		table.on('click', 'button[data-type="edit"]', e => {
			let data = __ptRatesTableDt.row($(e.target).parents('tr')).data();
			if (data) __ptRateDialog(data);
		});
		table.on('click', 'button[data-type="delete"]', e => {
			let data = __ptRatesTableDt.row($(e.target).parents('tr')).data();
			if (!data) return;
			LAYOUT.renderYesNo(_x('Do you want to delete?', 'title', 'event-tickets-with-ticket-scanner'), __('Are you sure, you want to delete this VAT rate?', 'event-tickets-with-ticket-scanner') + '<br><br><b>' + __ptEsc(data.name) + '</b>', () => {
				_makePost('deleteTaxRate', { id: parseInt(data.id, 10) }, () => { __ptReload(); });
			});
		});
	}

	// ── products table: same DataTables contract as the rates table ──
	function __ptRenderProductsTable() {
		if (!PRODUCTSTAX_DIV) return;
		let table_id = myAjax.divPrefix + '_pt_products';
		let tabelle = $('<table/>').attr('id', table_id);
		tabelle.html('<thead><tr>'
			+ '<th>' + _x('Name', 'column', 'event-tickets-with-ticket-scanner') + '</th>'
			+ '<th>' + _x('Type', 'column', 'event-tickets-with-ticket-scanner') + '</th>'
			+ '<th>' + _x('Price', 'column', 'event-tickets-with-ticket-scanner') + '</th>'
			+ '<th>' + _x('Tax rate', 'column', 'event-tickets-with-ticket-scanner') + '</th>'
			+ '<th>' + _x('List', 'column', 'event-tickets-with-ticket-scanner') + '</th>'
			+ '<th>' + _x('Flags', 'column', 'event-tickets-with-ticket-scanner') + '</th>'
			+ '<th>' + _x('Active', 'column', 'event-tickets-with-ticket-scanner') + '</th>'
			+ '<th></th>'
			+ '</tr></thead>');
		PRODUCTSTAX_DIV.find('.et-pt-products-table').html(tabelle);
		let table = $('#' + table_id);
		if ($.fn.DataTable.isDataTable(table)) $(table).DataTable().destroy();
		__ptProductsTableDt = $(table).DataTable({
			"responsive": true,
			"searching": true,
			"ordering": true,
			"deferRender": true,
			"processing": false,
			"serverSide": false,
			"stateSave": false,
			"pageLength": 10,
			"language": { "emptyTable": _x('No products yet.', 'label', 'event-tickets-with-ticket-scanner') },
			"data": __ptProducts || [],
			"order": [[0, 'asc']],
			"columns": [
				{ "data": "name", "render": (d, type) => type === 'display' ? __ptEsc(d) : (d || '') },
				{ "data": "product_type", "width": "110px",
					"render": (d, type) => { let label = __ptTypeName(d); return type === 'display' ? __ptEsc(label) : label; } },
				{ "data": "price_cents", "width": "110px",
					"render": (d, type, row) => {
						let txt = ((parseInt(d, 10) || 0) / 100).toFixed(2) + ' ' + (row.currency == null ? '' : row.currency);
						return type === 'display' ? __ptEsc(txt) : (parseInt(d, 10) || 0);
					} },
				{ "data": "resolved_tax_rate_percent", "className": "dt-center", "width": "90px",
					"render": (d, type) => type === 'display' ? __ptEsc(__ptFormatPercent(d)) + ' %' : (parseFloat(d) || 0) },
				{ "data": "list_name", "width": "150px",
					"render": (d, type) => {
						let label = (d == null || d === '') ? _x('Global (no list)', 'label', 'event-tickets-with-ticket-scanner') : d;
						return type === 'display' ? __ptEsc(label) : label;
					} },
				{ "data": null, "orderable": false, "className": "dt-center", "width": "120px",
					"render": (d, type, row) => {
						let flags = [];
						if (row.product_type === 'product' && parseInt(row.is_optional, 10) === 1) flags.push(_x('Optional', 'label', 'event-tickets-with-ticket-scanner'));
						if (row.product_type === 'fee' && parseInt(row.auto_add, 10) === 1) flags.push(_x('Auto-add', 'label', 'event-tickets-with-ticket-scanner'));
						return __ptEsc(flags.join(', '));
					} },
				{ "data": "aktiv", "className": "dt-center", "width": "80px",
					"render": (d, type) => {
						let label = parseInt(d, 10) === 1 ? _x('Yes', 'label', 'event-tickets-with-ticket-scanner') : _x('No', 'label', 'event-tickets-with-ticket-scanner');
						return type === 'display' ? __ptEsc(label) : (parseInt(d, 10) === 1 ? 1 : 0);
					} },
				{ "data": null, "orderable": false, "className": "dt-right", "width": "170px",
					"render": () =>
						'<div class="et-btn-group"><button class="et-btn-action" data-type="edit">' + _x('Edit', 'label', 'event-tickets-with-ticket-scanner') + '</button></div>'
						+ '<div class="et-btn-group et-btn-group--danger"><button class="et-btn-action et-btn-action--danger" data-type="delete">' + _x('Remove', 'label', 'event-tickets-with-ticket-scanner') + '</button></div>' },
			],
		});
		table.on('click', 'button[data-type="edit"]', e => {
			let data = __ptProductsTableDt.row($(e.target).parents('tr')).data();
			if (data) __ptProductDialog(data);
		});
		table.on('click', 'button[data-type="delete"]', e => {
			let data = __ptProductsTableDt.row($(e.target).parents('tr')).data();
			if (!data) return;
			LAYOUT.renderYesNo(_x('Do you want to delete?', 'title', 'event-tickets-with-ticket-scanner'), __('Are you sure, you want to delete this product?', 'event-tickets-with-ticket-scanner') + '<br><br><b>' + __ptEsc(data.name) + '</b>', () => {
				_makePost('removeTicketProduct', { id: parseInt(data.id, 10) }, () => { __ptReload(); });
			});
		});
	}

	function __renderProductsTax() {
		if (!PRODUCTSTAX_DIV) return;
		let wrap = $('<div/>');
		// intro paragraph first — persistent content must never sit beside the
		// spinner (spinner-child trap), it is the FIRST element of wrap
		wrap.append($('<p style="color:#666;margin:4px 0 14px;max-width:900px;"/>').text(_x('Define your VAT rates once and assign them to products — or set a default rate per ticket list. An event ticket is the mandatory ticket itself, a product is an optional add-on the customer chooses (drinks, merchandise), and a fee is added to every order by default. The online shop and the Kasse both follow these settings.', 'label', 'event-tickets-with-ticket-scanner')));
		// Woo present AND active → these entries are not needed for WooCommerce:
		// product, price and VAT run through WooCommerce there. Server exposes the
		// state as versions.is_wc_available (class_exists('WooCommerce')).
		if (_getOptions_Versions_isActivatedByKey('is_wc_available')) {
			wrap.append($('<div class="notice notice-info" style="max-width:900px;"/>').text(_x('WooCommerce is active — you do not need these entries for WooCommerce, because product, price and VAT are handled by WooCommerce itself.', 'label', 'event-tickets-with-ticket-scanner')));
		}
		let ratesCard = $('<div class="et-card" style="margin-bottom:16px;"/>').appendTo(wrap);
		ratesCard.append($('<h4 style="margin:8px 0;"/>').text(_x('VAT rates', 'heading', 'event-tickets-with-ticket-scanner')));
		ratesCard.append($('<div style="color:#666;margin-bottom:8px;">').text(_x('Manage the VAT rates you can assign to products and ticket lists. Prices are gross — the rate documents how the price splits into net and tax, it never changes the price the customer pays. Each product uses its own rate first, then the default rate of its ticket list, and without a rate the price counts as net. You can type the percent with a point or a comma. Removed rates stay on past orders, so their net and tax split does not change afterwards.', 'label', 'event-tickets-with-ticket-scanner')));
		let ratesToolbar = $('<div class="et-toolbar" style="margin-bottom:8px;"/>').appendTo(ratesCard);
		$('<button/>').addClass('button-primary').text(_x('Add VAT rate', 'label', 'event-tickets-with-ticket-scanner')).on('click', () => { __ptRateDialog(null); }).appendTo(ratesToolbar);
		ratesCard.append($('<div class="et-pt-rates-table"/>'));
		let prodCard = $('<div class="et-card"/>').appendTo(wrap);
		prodCard.append($('<h4 style="margin:8px 0;"/>').text(_x('Products', 'heading', 'event-tickets-with-ticket-scanner')));
		prodCard.append($('<div style="color:#666;margin-bottom:8px;">').text(_x('All sellable products — event tickets, optional add-ons and fees — across all lists plus global products without a list. An event ticket is the ticket itself and is always sold, an optional add-on is chosen by the customer with a checkbox, and a fee with auto-add sits on every order by default (e.g. a pre-sale fee). Prices are gross — the assigned rate only documents the net and tax split.', 'label', 'event-tickets-with-ticket-scanner')));
		let prodToolbar = $('<div class="et-toolbar" style="margin-bottom:8px;"/>').appendTo(prodCard);
		$('<button/>').addClass('button-primary').text(_x('Add product', 'label', 'event-tickets-with-ticket-scanner')).on('click', () => { __ptProductDialog(null); }).appendTo(prodToolbar);
		prodCard.append($('<div class="et-pt-products-table"/>'));
		PRODUCTSTAX_DIV.html(wrap);
		// DataTable init AFTER the tables are attached — responsive needs the
		// live column widths
		__ptRenderRatesTable();
		__ptRenderProductsTable();
	}

	function _getTicketScannerURL() {
		let url = _getOptions_Infos_getByKey('ticket').ticket_scanner_path;
		let _urlpath = _getOptions_getValByKey("wcTicketCompatibilityModeURLPath");
		if (_urlpath != "") {
			url = OPTIONS.infos.site.home+"/"+_urlpath+'/scanner/?code=';
		} else {
			url = OPTIONS.infos.ticket.ticket_scanner_url;
		}
		return url;
	}
	function _displaySettingAreaButton() {
		let btn_grp = $('<nav id="topMenu"/>')
			.addClass("event-tickets-with-ticket-scanner-topmenu")
			.attr("aria-label", "Event Tickets navigation");
		$('<button/>')
			.addClass('event-tickets-with-ticket-scanner-topmenu-item')
			.toggleClass('event-tickets-with-ticket-scanner-topmenu-item-active', STATE === 'support')
			.html(_x("Support Info", 'label', 'event-tickets-with-ticket-scanner'))
			.on("click", () => {
				_displaySupportInfoArea();
			})
			.appendTo(btn_grp);
		$('<button/>')
			.addClass("event-tickets-with-ticket-scanner-topmenu-item")
			.toggleClass('event-tickets-with-ticket-scanner-topmenu-item-active', STATE === 'faq')
			.html(_x("FAQ", 'label', 'event-tickets-with-ticket-scanner'))
			.on("click", ()=>{
				_displayFAQArea();
			}).appendTo(btn_grp);
		//if (_getOptions_Versions_isActivatedByKey('is_wc_available')) {
			$('<button/>').addClass("event-tickets-with-ticket-scanner-topmenu-item").html(_x("Ticket Scanner", 'label', 'event-tickets-with-ticket-scanner'))
			.on("click", ()=>{
				let url = _getTicketScannerURL();
				window.open(url, 'ticketscanner');
			})
			.appendTo(btn_grp);
		//}
		$('<button/>')
			.addClass("event-tickets-with-ticket-scanner-topmenu-item")
			.toggleClass('event-tickets-with-ticket-scanner-topmenu-item-active', STATE === 'authtokens')
			.html(_x('Auth Token', 'label', 'event-tickets-with-ticket-scanner'))
			.on("click", ()=>{
				_displayAuthTokensArea();
			}).appendTo(btn_grp);
		if (typeof _getOptions_isActivatedByKey !== 'undefined' ? _getOptions_isActivatedByKey('wcTicketKasseEnabled') !== false : true) {
			$('<button/>')
				.addClass("event-tickets-with-ticket-scanner-topmenu-item")
				.toggleClass('event-tickets-with-ticket-scanner-topmenu-item-active', STATE === 'kasse')
				.html(_x('Sales', 'label', 'event-tickets-with-ticket-scanner'))
				.on("click", ()=>{
					_displayKasseArea();
				}).appendTo(btn_grp);
		}
		if (isPremium()) {
			$('<button/>')
				.addClass("event-tickets-with-ticket-scanner-topmenu-item")
				.toggleClass('event-tickets-with-ticket-scanner-topmenu-item-active', STATE === 'attendance')
				.html(_x('Attendance', 'label', 'event-tickets-with-ticket-scanner'))
				.on("click", ()=>{
					_displayAttendanceArea();
				}).appendTo(btn_grp);
		}
		$('<button/>')
			.addClass("event-tickets-with-ticket-scanner-topmenu-item")
			.toggleClass('event-tickets-with-ticket-scanner-topmenu-item-active', STATE === 'congresses')
			.html(_x('Event App', 'label', 'event-tickets-with-ticket-scanner'))
			.on("click", () => {
				_displayCongressesArea();
			}).appendTo(btn_grp);

		$('<button/>')
			.addClass("event-tickets-with-ticket-scanner-topmenu-item")
			.toggleClass('event-tickets-with-ticket-scanner-topmenu-item-active', STATE === 'options')
			.html(_x('Options', 'label', 'event-tickets-with-ticket-scanner'))
			.on("click", ()=>{
				_displayOptionsArea();
			}).appendTo(btn_grp);

		if (isPremium()) {
			btn_grp = PREMIUM.displaySettingAreaButton(btn_grp);
		}
		return btn_grp;
	}

	function _form_fields_serial_format(appendToDiv) {
		let input_prefix_codes;
		let input_type_codes;
		let input_amount_letters;
		let input_letter_excl;
		let input_letter_style;
		let input_include_numbers;
		let input_serial_delimiter;
		let input_serial_delimiter_space;
		let input_number_start;
		let input_number_offset;

		let noNumbersOptions = false;
		let cbk = null;
		let formatterValues;

		function _setNoNumberOptions() {
			noNumbersOptions = true;
		}
		function _setCallbackHandle(_cbk) {
			cbk = _cbk;
		}
		function _callCallbackHandle() {
			cbk && cbk(_getFormatterValues());
		}
		function _setFormatterValues(values) {
			formatterValues = values;
		}

		function __render() {
			$('<br>').appendTo(appendToDiv);
			// prefix
			let div_prefix_codes = _createDivInput(_x("Enter a prefix (optional)", 'label', 'event-tickets-with-ticket-scanner')).appendTo(appendToDiv);
				input_prefix_codes = $('<input type="text">').appendTo(div_prefix_codes);
				$('<div>').html(__('You can use date placeholder to have the prefix filled with the date of the confirmed purchase.', 'event-tickets-with-ticket-scanner')+'<br>'+__('You can use: {Y} = year, {m} = month, {d} = day, {H} = hour, {i} = minutes, {s} = seconds, {TIMESTAMP} = unix timestamp.', 'event-tickets-with-ticket-scanner')).appendTo(div_prefix_codes);
				if (formatterValues && formatterValues['input_prefix_codes'] != null) input_prefix_codes.val(formatterValues['input_prefix_codes']);
				input_prefix_codes.on("change", ()=>{
					_callCallbackHandle();
				});
			// type numbers/serials
			let div_type_codes = _createDivInput(_x("Choose type of ticket numbers", 'label', 'event-tickets-with-ticket-scanner')).appendTo(appendToDiv);
			input_type_codes = $('<select><option value="1" selected>'+_x('Serials', 'option value', 'event-tickets-with-ticket-scanner')+'</option><option value="2">'+_x('Numbers', 'option value', 'event-tickets-with-ticket-scanner')+'</option></select>').appendTo(div_type_codes);
			if (formatterValues && formatterValues['input_type_codes'] != null) input_type_codes.val(formatterValues['input_type_codes']);

			if (noNumbersOptions) {
				input_type_codes.prop("disabled", true);
			}
			input_type_codes.on("change", function() {
				if (input_type_codes.val() === "2") {
					div_serials && div_serials.find("input").prop("disabled", true);
					div_serials && div_serials.find("select").prop("disabled", true);
					div_numbers && div_numbers.find("input").prop("disabled", false);
					div_numbers && div_numbers.find("select").prop("disabled", false);
				} else {
					div_serials && div_serials.find("input").prop("disabled", false);
					div_serials && div_serials.find("select").prop("disabled", false);
					div_numbers && div_numbers.find("input").prop("disabled", true);
					div_numbers && div_numbers.find("select").prop("disabled", true);
				}
				_callCallbackHandle();
			});
			// serials options
			let div_serials = $('<div>').html('<h4>'+_x('Serials options', 'title', 'event-tickets-with-ticket-scanner')+'</h4>').appendTo(appendToDiv);
				// anzahl letters
				let div_amount_letters = _createDivInput(_x('Amount of letter needed', 'label', 'event-tickets-with-ticket-scanner')).appendTo(div_serials);
				input_amount_letters = $('<input type="number" required value="21" min="1" max="30">').appendTo(div_amount_letters);
				if (formatterValues && formatterValues['input_amount_letters'] != null) input_amount_letters.val(formatterValues['input_amount_letters']);
				input_amount_letters.on("change", function(){
					input_serial_delimiter.trigger("change");
					_callCallbackHandle();
				});
				// select letter exclusion
				let div_letter_excl = _createDivInput(_x('Letter exclusion', 'label', 'event-tickets-with-ticket-scanner')).appendTo(div_serials);
				input_letter_excl = $('<select><option value="1">'+_x('None', 'option value', 'event-tickets-with-ticket-scanner')+'</option><option value="2" selected>i,l,o,p,q</option></select>').appendTo(div_letter_excl);
				if (formatterValues && formatterValues['input_letter_excl'] != null) input_letter_excl.val(formatterValues['input_letter_excl']);
				input_letter_excl.on("change", ()=>{
					_callCallbackHandle();
				});
				// radio button text gross/klein/both/none
				let div_letter_style = _createDivInput(_x('Letter style', 'label', 'event-tickets-with-ticket-scanner')).appendTo(div_serials);
				input_letter_style = $('<select><option value="1" selected>'+_x('Uppercase', 'option value', 'event-tickets-with-ticket-scanner')+'</option><option value="2">'+_x('Lowercase', 'option value', 'event-tickets-with-ticket-scanner')+'</option><option value="3">'+_x('Both', 'option value', 'event-tickets-with-ticket-scanner')+'</option></select>').appendTo(div_letter_style);
				if (formatterValues && formatterValues['input_letter_style'] != null) input_letter_style.val(formatterValues['input_letter_style']);
				input_letter_style.on("change", ()=>{
					_callCallbackHandle();
				});
				// radio button numbers/none
				let div_include_numbers = _createDivInput(_x('Numbers needed?', 'label', 'event-tickets-with-ticket-scanner')).appendTo(div_serials);
				input_include_numbers = $('<select><option value="1">'+_x('No', 'label', 'event-tickets-with-ticket-scanner')+'</option><option value="2" selected>'+_x('Yes', 'label', 'event-tickets-with-ticket-scanner')+'</option><option value="3">'+_x('Only numbers', 'option value', 'event-tickets-with-ticket-scanner')+'</option></select>').appendTo(div_include_numbers);
				if (formatterValues && formatterValues['input_include_numbers'] != null) input_include_numbers.val(formatterValues['input_include_numbers']);
				input_include_numbers.on("change", ()=>{
					_callCallbackHandle();
				});
				// select delimiter none/-/./space
				let div_serial_delimiter = _createDivInput(_x('Delimiter?', 'label', 'event-tickets-with-ticket-scanner')).appendTo(div_serials);
				input_serial_delimiter = $('<select><option value="1">'+_x('None', 'option value', 'event-tickets-with-ticket-scanner')+'</option><option value="2" selected>-</option><option value="4">:</option><option value="3">'+_x('Space', 'option value', 'event-tickets-with-ticket-scanner')+'</option></select>').appendTo(div_serial_delimiter);
				if (formatterValues && formatterValues['input_serial_delimiter'] != null) input_serial_delimiter.val(formatterValues['input_serial_delimiter']);
				function __refreshDelimiterSpace() {
					input_serial_delimiter_space.html("");
					if (input_serial_delimiter.val() !== "1") {
						let anzahl = parseInt(input_amount_letters.val(),10);
						if (anzahl > 0) {
							for(let a=1;a<anzahl;a++) input_serial_delimiter_space.append($('<option'+(anzahl > 2 && a === 7 ? " selected": "")+'>').attr("value",a).html(a));
						}
					}
				}
				input_serial_delimiter.on("change", function(){
					__refreshDelimiterSpace();
					_callCallbackHandle();
				});
				// choose delimiter space
				let div_serial_delimiter_space = _createDivInput(_x('After how many letters?', 'label', 'event-tickets-with-ticket-scanner')).appendTo(div_serials);
				input_serial_delimiter_space = $('<select></select>').appendTo(div_serial_delimiter_space);
				if (formatterValues && formatterValues['input_serial_delimiter'] != null) {
					// setze Werte erstmal ein
					__refreshDelimiterSpace();
				}
				if (formatterValues && formatterValues['input_serial_delimiter_space'] != null) input_serial_delimiter_space.val(formatterValues['input_serial_delimiter_space']);
				input_serial_delimiter_space.on("change", ()=>{
					_callCallbackHandle();
				});
			// numbers options
			let div_numbers = $('<div>').html('<h4>'+_x('Numbers options', 'title', 'event-tickets-with-ticket-scanner')+'</h4>').appendTo(appendToDiv);
				if (noNumbersOptions) div_numbers.css("display","none");
				// number start
				let div_number_start = _createDivInput(_x('Start number', 'label', 'event-tickets-with-ticket-scanner')).appendTo(div_numbers);
				input_number_start = $('<input type="number" disabled required value="10000" min="1">').appendTo(div_number_start);
				if (formatterValues && formatterValues['input_number_start'] != null) input_number_start.val(formatterValues['input_number_start']);
				input_number_start.on("change", ()=>{
					_callCallbackHandle();
				});
				// number offset
				let div_number_offset = _createDivInput(_x('Offset for each number', 'label', 'event-tickets-with-ticket-scanner')).appendTo(div_numbers);
				input_number_offset = $('<input type="number" disabled required value="1" min="1">').appendTo(div_number_offset);
				if (formatterValues && formatterValues['input_number_offset'] != null) input_number_offset.val(formatterValues['input_number_offset']);
				input_number_offset.on("change", ()=>{
					_callCallbackHandle();
				});
		}

		function __generateCode(length, cases, withnumbers, exclusion) {
			let charset = 'abcdefghijklmnopqrstuvwxyz';
			if (cases === 1) charset = charset.toUpperCase();
			if (cases === 3) charset += charset.toUpperCase();
		    if (withnumbers === 2) charset += '0123456789';
		    if (withnumbers === 3) charset = '0123456789';
		    if (typeof exclusion !== "undefined") {
		    	exclusion.forEach(function(v){
		    		let regex = new RegExp(v, 'gi');
		    		charset = charset.replace(regex, "");
		    	});
		    }
		    let retVal = "";
		    for (var i = 0, n = charset.length; i < length; ++i) {
		        retVal += charset.charAt(Math.floor(Math.random() * n));
		    }
		    return retVal;
		}
		function __insertSeperator(str, serial_delimiter, serial_delimiter_space) {
			if (str !== "" && serial_delimiter !== "" && serial_delimiter_space > 0) {
				let result = [str[0]];
				for(let x=1; x<str.length; x++) {
	    			if (x%serial_delimiter_space === 0) {
	      				result.push(serial_delimiter, str[x]);
	     			} else {
	      				result.push(str[x]);
	     			}
	  			}
				return result.join('');
			}
			return str;
		}

		function _isTypeNumbers() {
			return input_type_codes.val()  === "2";
		}
		function _getPrefix() {
			return input_prefix_codes.val().trim();
		}
		function _getAmountLetters() {
			let amount_letters = parseInt(input_amount_letters.val().trim(),10);
			if (isNaN(amount_letters) || amount_letters < 1) {
				input_amount_letters.select();
				return alert(__("Amount of letters has to be higher", 'event-tickets-with-ticket-scanner'));
			}
			return amount_letters;
		}
		function _getLetterExclusion() {
			return input_letter_excl.val() === "2" ? ['i','l','o','p','q'] : [];
		}
		function _getLetterStyle() {
			return parseInt(input_letter_style.val(),10);
		}
		function _getIncludeNumbers() {
			return parseInt(input_include_numbers.val(),10);
		}
		function _getSerialDelimiter() {
			return ['','-',' ',':'][parseInt(input_serial_delimiter.val(),10)-1];
		}
		function _getSerialDelimiterSpace() {
			let serial_delimiter_space = 0;
			try {
				serial_delimiter_space = _getSerialDelimiter() !== "" ? parseInt(input_serial_delimiter_space.val(),10) : 0;
			} catch (e) {}
			return serial_delimiter_space;
		}
		function _getNumberStart() {
			let start_number = parseInt(input_number_start.val().trim(),10);
			if (isNaN(start_number) || start_number < 1) {
				input_number_start.select();
				return alert(__("Your start number is not correct. It has to be an integer bigger than 0", 'event-tickets-with-ticket-scanner'));
			}
			return start_number;
		}
		function _getNumberOffset() {
			let number_offset = parseInt(input_number_offset.val().trim(),10);
			if (isNaN(number_offset) || number_offset < 1) number_offset = 1;
			return number_offset;
		}
		function _generateSerialCode(offsetCounter) {
			let code;
			let prefix = _getPrefix();
			if (_isTypeNumbers()) { // numbers
				if (!offsetCounter) offsetCounter = 0;
				let number_offset = offsetCounter * _getNumberOffset();
				code = _getNumberStart() + number_offset;
				if (prefix !== '') code = prefix + code;
			} else {
				code = __generateCode(_getAmountLetters(), _getLetterStyle(), _getIncludeNumbers(), _getLetterExclusion());
				code = __insertSeperator(code, _getSerialDelimiter(), _getSerialDelimiterSpace());
				if (prefix !== '') code = prefix + code;
			}
			return code;
		}
		function _getFormatterValues() {
			return {
				input_prefix_codes:_getPrefix().replace('/', '-'),
				input_type_codes:input_type_codes.val(),
				input_amount_letters:_getAmountLetters(),
				input_letter_excl:input_letter_excl.val(),
				input_letter_style:_getLetterStyle(),
				input_include_numbers:input_include_numbers.val(),
				input_serial_delimiter:input_serial_delimiter.val(),
				input_serial_delimiter_space:input_serial_delimiter_space.val(),
				input_number_start:_getNumberStart(),
				input_number_offset:_getNumberOffset()
			};
		}

		return {
			render:__render,
			getAmountLetters:_getAmountLetters,
			getLetterExclusion:_getLetterExclusion,
			getLetterStyle:_getLetterStyle,
			getIncludeNumbers:_getIncludeNumbers,
			getSerialDelimiter:_getSerialDelimiter,
			getSerialDelimiterSpace:_getSerialDelimiterSpace,
			getNumberStart:_getNumberStart,
			getNumberOffset:_getNumberOffset,
			isTypeNumbers:_isTypeNumbers,
			getPrefix:_getPrefix,
			generateSerialCode:_generateSerialCode,
			setNoNumberOptions:_setNoNumberOptions,
			getFormatterValues:_getFormatterValues,
			setCallbackHandle:_setCallbackHandle,
			setFormatterValues:_setFormatterValues
		};
	}

	function _createDivInput(label) {
		return $('<div/>').css({
			"display": "inline-block",
		    "margin-bottom": "15px",
		    "margin-right": "15px"
		}).html(label+"<br>");
	}

	// ── Context-Wizards: smart suggestions on options page (#232) ──

	var _sessionDismissedSuggestions = [];

	function __getContextSuggestions() {
		return [
			// ── Email Cluster ──
			{
				id: 'email_ics_attach',
				trigger: function() {
					return _getOptions_isActivatedByKey('wcTicketAttachTicketToMail')
						&& !_getOptions_isActivatedByKey('wcTicketAttachICSToMail');
				},
				targetKey: 'wcTicketAttachICSToMail',
				targetVal: 1,
				premium: true
			},
			{
				id: 'email_download_all_pdf',
				trigger: function() {
					return _getOptions_isActivatedByKey('wcTicketAttachTicketToMail')
						&& !_getOptions_isActivatedByKey('wcTicketDisplayDownloadAllTicketsPDFButtonOnMail');
				},
				targetKey: 'wcTicketDisplayDownloadAllTicketsPDFButtonOnMail',
				targetVal: 1,
				premium: true
			},
			{
				id: 'email_badge_link',
				trigger: function() {
					return _getOptions_isActivatedByKey('wcTicketBadgeDisplayButtonOnDetail')
						&& !_getOptions_isActivatedByKey('wcTicketBadgeAttachLinkToMail');
				},
				targetKey: 'wcTicketBadgeAttachLinkToMail',
				targetVal: 1,
				premium: false
			},
			{
				id: 'email_view_link_when_pdf_hidden',
				trigger: function() {
					return _getOptions_isActivatedByKey('wcTicketDontDisplayPDFButtonOnMail')
						&& !_getOptions_isActivatedByKey('wcTicketDisplayOrderTicketsViewLinkOnMail');
				},
				targetKey: 'wcTicketDisplayOrderTicketsViewLinkOnMail',
				targetVal: 1,
				premium: false
			},
			// ── Scanner Cluster ──
			{
				id: 'scanner_auto_redeem',
				trigger: function() {
					return _getOptions_isActivatedByKey('ticketScannerStartCamWithoutButtonClicked')
						&& !_getOptions_isActivatedByKey('ticketScannerScanAndRedeemImmediately');
				},
				targetKey: 'ticketScannerScanAndRedeemImmediately',
				targetVal: 1,
				premium: false
			},
			{
				id: 'scanner_vibrate',
				trigger: function() {
					return _getOptions_isActivatedByKey('ticketScannerScanAndRedeemImmediately')
						&& !_getOptions_isActivatedByKey('ticketScannerVibrate');
				},
				targetKey: 'ticketScannerVibrate',
				targetVal: 1,
				premium: false
			},
			{
				id: 'scanner_confirmed_count',
				trigger: function() {
					return _getOptions_isActivatedByKey('wcTicketAllowRedeemTicketAfterEnd')
						&& !_getOptions_isActivatedByKey('wcTicketScannerDisplayConfirmedCount');
				},
				targetKey: 'wcTicketScannerDisplayConfirmedCount',
				targetVal: 1,
				premium: false
			},
			// ── Ticket Display Cluster ──
			{
				id: 'display_date_on_product',
				trigger: function() {
					return _getOptions_isActivatedByKey('wcTicketDisplayDateOnMail')
						&& !_getOptions_isActivatedByKey('wcTicketDisplayDateOnPrdDetail');
				},
				targetKey: 'wcTicketDisplayDateOnPrdDetail',
				targetVal: 1,
				premium: false
			},
			{
				id: 'display_customer_note',
				trigger: function() {
					return _getOptions_isActivatedByKey('wcTicketShowInputFieldsOnCheckoutPage')
						&& !_getOptions_isActivatedByKey('wcTicketDisplayCustomerNote');
				},
				targetKey: 'wcTicketDisplayCustomerNote',
				targetVal: 1,
				premium: false
			},
			{
				id: 'display_redirect_after_redeem',
				trigger: function() {
					return _getOptions_isActivatedByKey('wcTicketShowRedeemBtnOnTicket')
						&& !_getOptions_isActivatedByKey('wcTicketRedirectUser');
				},
				targetKey: 'wcTicketRedirectUser',
				targetVal: 1,
				premium: false
			},
			// ── Security Cluster (Premium) ──
			{
				id: 'security_ip_block',
				trigger: function() {
					return isPremium()
						&& !_getOptions_isActivatedByKey('activateUserIPBlock');
				},
				targetKey: 'activateUserIPBlock',
				targetVal: 1,
				premium: true
			},
			{
				id: 'security_ip_tracking',
				trigger: function() {
					return isPremium()
						&& !_getOptions_isActivatedByKey('trackIPCodeChecker');
				},
				targetKey: 'trackIPCodeChecker',
				targetVal: 1,
				premium: true
			},
			// ── Wallet ──
			{
				id: 'wallet_vollstart_enable',
				trigger: function() {
					return OPTIONS.infos && OPTIONS.infos.ticket && OPTIONS.infos.ticket.counter > 0
						&& !_getOptions_isActivatedByKey('walletVollstartEnable');
				},
				targetKey: 'walletVollstartEnable',
				targetVal: 1,
				premium: false
			},
			// ── Eventado public calendar (Premium) ──
			{
				id: 'eventado_publish_enable',
				trigger: function() {
					return isPremium()
						&& OPTIONS.mapKeys
						&& OPTIONS.mapKeys.eventCalendarPublishEnable
						&& !_getOptions_isActivatedByKey('eventCalendarPublishEnable');
				},
				targetKey: 'eventCalendarPublishEnable',
				targetVal: 1,
				premium: true
			}
		];
	}

	function __getSuggestionMessage(id) {
		var messages = {
			'email_ics_attach': {
				context: __('You have PDF ticket attachment enabled for emails.', 'event-tickets-with-ticket-scanner'),
				question: __('Do you also want to attach the ICS calendar file to the purchase emails?', 'event-tickets-with-ticket-scanner')
			},
			'email_download_all_pdf': {
				context: __('You have PDF ticket attachment enabled for emails.', 'event-tickets-with-ticket-scanner'),
				question: __('Do you also want to include a "Download all tickets as one PDF" link in the email?', 'event-tickets-with-ticket-scanner')
			},
			'email_badge_link': {
				context: __('You show the badge download button on the ticket detail page.', 'event-tickets-with-ticket-scanner'),
				question: __('Do you also want to include the badge download link in the purchase emails?', 'event-tickets-with-ticket-scanner')
			},
			'email_view_link_when_pdf_hidden': {
				context: __('You have hidden the PDF download button on purchase emails.', 'event-tickets-with-ticket-scanner'),
				question: __('Do you want to show the "View all tickets" link in the email instead?', 'event-tickets-with-ticket-scanner')
			},
			'scanner_auto_redeem': {
				context: __('You have auto-start camera enabled for the ticket scanner.', 'event-tickets-with-ticket-scanner'),
				question: __('Do you also want to enable automatic ticket redemption on scan?', 'event-tickets-with-ticket-scanner')
			},
			'scanner_vibrate': {
				context: __('You have automatic scan-and-redeem enabled.', 'event-tickets-with-ticket-scanner'),
				question: __('Do you also want to enable haptic feedback (vibration) when a ticket is scanned?', 'event-tickets-with-ticket-scanner')
			},
			'scanner_confirmed_count': {
				context: __('You allow tickets to be redeemed after the event end date.', 'event-tickets-with-ticket-scanner'),
				question: __('Do you also want to display the confirmed scan count on the ticket scanner?', 'event-tickets-with-ticket-scanner')
			},
			'display_date_on_product': {
				context: __('You show the event date on the purchase order email.', 'event-tickets-with-ticket-scanner'),
				question: __('Do you also want to show the event date on the product detail page?', 'event-tickets-with-ticket-scanner')
			},
			'display_customer_note': {
				context: __('You show input fields on the checkout page.', 'event-tickets-with-ticket-scanner'),
				question: __('Do you also want to display the customer note on the ticket PDF?', 'event-tickets-with-ticket-scanner')
			},
			'display_redirect_after_redeem': {
				context: __('You show the self-redeem button on the ticket detail page.', 'event-tickets-with-ticket-scanner'),
				question: __('Do you also want to redirect the customer after they redeem their ticket?', 'event-tickets-with-ticket-scanner')
			},
			'security_ip_block': {
				context: __('You have the premium plugin active.', 'event-tickets-with-ticket-scanner'),
				question: __('Do you want to enable IP blocking to protect against brute-force ticket validation attempts?', 'event-tickets-with-ticket-scanner')
			},
			'security_ip_tracking': {
				context: __('You have the premium plugin active.', 'event-tickets-with-ticket-scanner'),
				question: __('Do you want to enable IP tracking for ticket validation requests?', 'event-tickets-with-ticket-scanner')
			},
			'wallet_vollstart_enable': {
				context: __('Your customers can collect their tickets in the free Vollstart Wallet app.', 'event-tickets-with-ticket-scanner'),
				question: __('Do you want to enable the "Add to Vollstart Wallet" button on ticket pages and in emails?', 'event-tickets-with-ticket-scanner')
			},
			'eventado_publish_enable': {
				context: __('Eventado.com is a free public event calendar — Premium customers can list their ticket events automatically.', 'event-tickets-with-ticket-scanner'),
				question: __('Do you want to publish your ticket events to Eventado.com for more reach and SEO?', 'event-tickets-with-ticket-scanner')
			}
		};
		return messages[id] || {context: '', question: ''};
	}

	function __renderContextSuggestions(container) {
		container.find('.saso-context-suggestions').remove();

		var suggestions = __getContextSuggestions();
		var dismissed = (OPTIONS.dismissed_suggestions || []).concat(_sessionDismissedSuggestions);

		var active = suggestions.filter(function(s) {
			if (s.premium && !isPremium()) return false;
			if (dismissed.indexOf(s.id) >= 0) return false;
			try { return s.trigger(); } catch(e) { return false; }
		});

		active = active.slice(0, 3);
		if (active.length === 0) return;

		

		var wrap = $('<div class="saso-context-suggestions"/>');

		active.forEach(function(s) {
			var msg = __getSuggestionMessage(s.id);
			var card = $('<div class="saso-ctx-card" data-suggestion-id="' + s.id + '"/>');

			var body = $('<div class="saso-ctx-body"/>');
			$('<span class="saso-ctx-icon dashicons dashicons-lightbulb"/>').appendTo(body);
			var textWrap = $('<div class="saso-ctx-text"/>').appendTo(body);
			$('<div class="saso-ctx-context"/>').text(msg.context).appendTo(textWrap);
			$('<div class="saso-ctx-question"/>').text(msg.question).appendTo(textWrap);
			card.append(body);

			var btnWrap = $('<div class="saso-ctx-buttons"/>');

			$('<button class="button button-primary button-small"/>')
				.text(__('Yes, enable', 'event-tickets-with-ticket-scanner'))
				.on('click', function() {
					_makePost('changeOption', {'key': s.targetKey, 'value': s.targetVal}, function() {
						if (OPTIONS.mapKeys[s.targetKey]) {
							OPTIONS.mapKeys[s.targetKey].value = s.targetVal;
						}
						_sessionDismissedSuggestions.push(s.id);
						card.slideUp(300, function() {
							card.remove();
							var optionRow = $('[data-key="' + s.targetKey + '"]').closest('div');
							if (optionRow.length) {
								optionRow.css('background-color', '#e7f5e7');
								setTimeout(function() { optionRow.css('background-color', ''); }, 2000);
							}
							__renderContextSuggestions(container);
						});
					});
				}).appendTo(btnWrap);

			$('<button class="button button-secondary button-small"/>')
				.text(__('No thanks', 'event-tickets-with-ticket-scanner'))
				.on('click', function() {
					_sessionDismissedSuggestions.push(s.id);
					card.slideUp(300, function() { card.remove(); __renderContextSuggestions(container); });
				}).appendTo(btnWrap);

			$('<button class="button button-link button-small saso-ctx-btn-dismiss"/>')
				.text(__("Don't ask again", 'event-tickets-with-ticket-scanner'))
				.on('click', function() {
					_makePost('dismissSuggestion', {suggestion_id: s.id}, function() {
						if (!OPTIONS.dismissed_suggestions) OPTIONS.dismissed_suggestions = [];
						OPTIONS.dismissed_suggestions.push(s.id);
						card.slideUp(300, function() { card.remove(); __renderContextSuggestions(container); });
					});
				}).appendTo(btnWrap);

			card.append(btnWrap);
			wrap.append(card);
		});

		container.prepend(wrap);
	}

	// ── End Context-Wizards ──

	// ── Version Notices ("What's New") ──

	function __showVersionNotices() {
		var seenVersion = _getOptions_getValByKey('versionNoticeSeen');
		var currentVersion = myAjax._plugin_version;
		if (seenVersion === currentVersion) return null;

		var notices = myAjax._versionNotices;
		if (!notices || !Array.isArray(notices) || notices.length === 0) return null;

		var typeColors = {
			'feature': {border: '#0071e3', bg: '#eef4ff', icon: '&#9733;', iconColor: '#0071e3'},
			'info':    {border: '#6b7280', bg: '#f9fafb', icon: '&#8505;', iconColor: '#6b7280'},
			'warning': {border: '#d97706', bg: '#fffbeb', icon: '&#9888;', iconColor: '#d97706'}
		};

		var wrap = $('<div class="et-version-notices"/>');

		

		notices.forEach(function(n) {
			var colors = typeColors[n.type] || typeColors.info;
			var card = $('<div class="et-vn-card"/>').css('border-left', '4px solid ' + colors.border).css('background', colors.bg);
			var body = $('<div class="et-vn-body"/>');
			$('<span class="et-vn-icon"/>').html(colors.icon).css('color', colors.iconColor).appendTo(body);
			var textWrap = $('<div class="et-vn-text"/>');
			$('<div class="et-vn-title"/>').text(n.title).appendTo(textWrap);
			var msgEl = $('<div class="et-vn-msg"/>').text(n.message);
			if (n.link && n.linkText) {
				msgEl.append(' ');
				$('<a class="et-vn-link"/>').attr('href', n.link).attr('target', '_blank').text(n.linkText + ' →').appendTo(msgEl);
			}
			textWrap.append(msgEl);
			body.append(textWrap);
			card.append(body);
			var dismissRow = $('<div class="et-vn-dismiss"/>');
			$('<button class="et-vn-dismiss-btn"/>')
				.text(__("Dismiss", 'event-tickets-with-ticket-scanner'))
				.on('click', function() {
					// Instant visual feedback (#015050 UX): hide the box right away —
					// the persist call runs in the background and cannot fail visibly
					// in a way the user could react to here. Waiting for the roundtrip
					// made the button feel unresponsive.
					wrap.slideUp(300, function() { wrap.remove(); });
					_saveOptionValue('versionNoticeSeen', currentVersion);
				}).appendTo(dismissRow);
			card.append(dismissRow);
			wrap.append(card);
		});

		return wrap;
	}

	var _firstStepsBox = null;

	function __showFirstSteps() {
		if (!_getOptions_isActivatedByKey("displayFirstStepsHelp")) return null;

		let hasTickets = OPTIONS.infos && OPTIONS.infos.ticket && OPTIONS.infos.ticket.counter > 0;
		let hasRedeemed = OPTIONS.infos && OPTIONS.infos.ticket && OPTIONS.infos.ticket.redeemed_count > 0;
		// DATA_LISTS may not be loaded yet — steps update later via __updateFirstStepsProgress()
		let hasLists = DATA_LISTS && DATA_LISTS.length > 0;
		let productsUrl = myAjax.url.replace('admin-ajax.php', 'edit.php?post_type=product');
		let scannerUrl = myAjax.ticket_url + 'scanner/';

		// Die Einrichtungsschritte kommen aus getSetupStatus() - derselben
		// geprueften Quelle wie der Setup-Check auf der Einstellungsseite.
		// Vorher riet diese Liste aus Zaehlern: "Produkt verbunden" galt als
		// erledigt, sobald irgendein Ticket existierte, auch wenn kein einziges
		// Produkt je eine Ticketliste hatte.
		let steps = [];
		let setup = OPTIONS.setup_status;
		if (setup && setup.steps) {
			setup.steps.forEach(function(st) {
				steps.push({
					key: st.key,
					done: !!st.done,
					label: st.label,
					desc: st.desc,
					actionLabel: st.done ? '' : st.action_label,
					actionType: st.action_url ? 'link' : (st.action === 'authtokens' ? 'authtokens' : 'scroll'),
					actionUrl: st.action_url
				});
			});
		} else {
			// Setup-Check weggeklickt: die Einrichtung ist dann erledigt.
			steps.push({key: 'product', done: true, label: __('Assign list to a WooCommerce product', 'event-tickets-with-ticket-scanner'), desc: __('Open a product, go to the Event Ticket tab, and enable ticketing.', 'event-tickets-with-ticket-scanner'), actionLabel: '', actionType: 'none'});
		}
		// Und die zwei Schritte, die keine Einrichtung sind, sondern Erfahrung:
		// einmal gekauft, einmal gescannt.
		steps.push({key: 'order', done: hasTickets, label: __('Process a test order', 'event-tickets-with-ticket-scanner'), desc: __('Place an order and complete it to generate tickets.', 'event-tickets-with-ticket-scanner'), actionLabel: '', actionType: 'none'});
		steps.push({key: 'scan', done: hasRedeemed, label: __('Scan a ticket at the entrance', 'event-tickets-with-ticket-scanner'), desc: __('Use the browser-based QR scanner to redeem tickets.', 'event-tickets-with-ticket-scanner'), actionLabel: _x('Open Scanner', 'label', 'event-tickets-with-ticket-scanner'), actionType: 'link', actionUrl: scannerUrl});

		let doneCount = steps.filter(s => s.done).length;

		// --- Build card ---
		let card = $('<div class="saso-first-steps-card"/>');

		// Header with progress
		let header = $('<div class="saso-first-steps-header"/>').appendTo(card);
		$('<h3/>').html(_x('Getting Started', 'title', 'event-tickets-with-ticket-scanner')).appendTo(header);
		let progressWrap = $('<div class="saso-first-steps-progress"/>').appendTo(header);
		let barOuter = $('<div class="saso-first-steps-bar-outer"/>').appendTo(progressWrap);
		let barInner = $('<div class="saso-first-steps-bar-inner"/>').css('width', (doneCount / steps.length * 100) + '%').appendTo(barOuter);
		let progressLabel = $('<span class="saso-first-steps-progress-label"/>').text(doneCount + '/' + steps.length).appendTo(progressWrap);

		// Steps list
		let stepsList = $('<div class="saso-first-steps-list"/>').appendTo(card);
		steps.forEach((step, i) => {
			let row = $('<div class="saso-first-steps-step' + (step.done ? ' done' : '') + '" data-step="' + step.key + '"/>');
			let icon = $('<span class="saso-first-steps-icon"/>').html(step.done ? '&#10003;' : (i + 1)).appendTo(row);
			let content = $('<div class="saso-first-steps-content"/>').appendTo(row);
			$('<strong/>').text(step.label).appendTo(content);
			$('<div class="saso-first-steps-desc"/>').text(step.desc).appendTo(content);
			if (step.actionLabel && !step.done) {
				let btn = $('<button class="button button-small"/>').text(step.actionLabel).appendTo(content);
				if (step.actionType === 'scroll') {
					btn.on('click', () => {
						let target = $('#event-tickets-with-ticket-scanner-list-of-tickets');
						if (target.length) $('html,body').animate({scrollTop: target.offset().top - 50}, 400);
					});
				} else if (step.actionType === 'link') {
					btn.on('click', () => window.open(step.actionUrl, '_blank'));
				} else if (step.actionType === 'authtokens') {
					btn.on('click', () => _displayAuthTokensArea());
				}
			}
			row.appendTo(stepsList);
		});

		// Videos
		let videosWrap = $('<div class="saso-first-steps-videos"/>').appendTo(card);
		$(getUseFulVideosHTML()).appendTo(videosWrap);

		// Footer with dismiss
		let footer = $('<div class="saso-first-steps-footer"/>').appendTo(card);
		$('<p/>').html(__('If you need help, please contact us via email. The information is in "Support Info" area - button above.', 'event-tickets-with-ticket-scanner')).appendTo(footer);
		let btn_dont_show = $('<button class="button button-secondary button-small"/>').html(_x("Don't show this again", 'label', 'event-tickets-with-ticket-scanner')).appendTo(footer);
		btn_dont_show.on("click", function(){
			_saveOptionValue("displayFirstStepsHelp", "0", ()=>{
				card.slideUp(300, function(){ card.remove(); _firstStepsBox = null; });
			});
		});

		// Inject styles once
		

		_firstStepsBox = card;
		return card;
	}

	function __updateFirstStepsProgress() {
		if (!_firstStepsBox) return;
		// Zaehlt die Zeilen, die wirklich da sind: die Liste ist nicht mehr fix
		// vier Schritte lang (der Permalink-Schritt kommt nur dazu, wenn er
		// gebraucht wird), und der Einrichtungsstand kommt aus getSetupStatus().
		let hasTickets = OPTIONS.infos && OPTIONS.infos.ticket && OPTIONS.infos.ticket.counter > 0;
		let hasRedeemed = OPTIONS.infos && OPTIONS.infos.ticket && OPTIONS.infos.ticket.redeemed_count > 0;
		let states = {order: hasTickets, scan: hasRedeemed};
		if (OPTIONS.setup_status && OPTIONS.setup_status.steps) {
			OPTIONS.setup_status.steps.forEach(function(st) { states[st.key] = !!st.done; });
		}
		let rows = _firstStepsBox.find('.saso-first-steps-step');
		let total = rows.length || 1;
		let doneCount = 0, nr = 0;
		rows.each(function(){
			nr++;
			let done = !!states[$(this).data('step')];
			if (done) doneCount++;
			$(this).toggleClass('done', done);
			$(this).find('.saso-first-steps-icon').html(done ? '&#10003;' : nr);
			if (done) $(this).find('.button').hide();
		});
		_firstStepsBox.find('.saso-first-steps-bar-inner').css('width', (doneCount / total * 100) + '%');
		_firstStepsBox.find('.saso-first-steps-progress-label').text(doneCount + '/' + total);
	}

	// ============================================================
	// Setup Wizard (#187 Phase 2)
	// ============================================================

	var _wizardPresetQuestions = {
		'event': [
			{key: 'wcTicketDontAllowRedeemTicketBeforeStart', label: __('Lock ticket redemption until event starts?', 'event-tickets-with-ticket-scanner'), preset: 1},
			{key: 'ticketScannerScanAndRedeemImmediately', label: __('Auto-redeem when scanned?', 'event-tickets-with-ticket-scanner'), preset: 1},
			{key: 'wcTicketDisplayOrderTicketsViewLinkOnMail', label: __('Show "Open Tickets" link in email? All QR codes on one page — ideal for groups.', 'event-tickets-with-ticket-scanner'), preset: 1},
			{key: 'wcTicketSetOrderToCompleteIfAllOrderItemsAreTickets', label: __('Auto-complete orders when all items are tickets? Tickets are generated immediately.', 'event-tickets-with-ticket-scanner'), preset: 1},
			{key: 'walletVollstartEnable', label: __('Enable Vollstart Wallet? Customers can collect tickets in the free wallet app.', 'event-tickets-with-ticket-scanner'), preset: 1},
			{key: 'wcTicketAllowTicketsWithoutOrder', label: __('Will you sell or hand out tickets directly, without a WooCommerce order? For example at the door, by invoice or as printed cards. Create the ticket numbers in a ticket list, switch this on, and the scanner redeems them without an order — every check except the paid-order check stays on (active, not redeemed, time window, CVV).', 'event-tickets-with-ticket-scanner'), preset: 0}
		],
		'daypass': [
			{key: 'wcTicketAllowRedeemTicketAfterEnd', label: __('Allow redemption after closing time?', 'event-tickets-with-ticket-scanner'), preset: 1},
			{key: 'ticketScannerScanAndRedeemImmediately', label: __('Auto-redeem when scanned?', 'event-tickets-with-ticket-scanner'), preset: 1},
			{key: 'wcTicketDisplayOrderTicketsViewLinkOnMail', label: __('Show "Open Tickets" link in email? All QR codes on one page — ideal for families.', 'event-tickets-with-ticket-scanner'), preset: 1},
			{key: 'wcTicketSetOrderToCompleteIfAllOrderItemsAreTickets', label: __('Auto-complete orders when all items are tickets? Tickets are generated immediately.', 'event-tickets-with-ticket-scanner'), preset: 1},
			{key: 'walletVollstartEnable', label: __('Enable Vollstart Wallet? Customers can collect tickets in the free wallet app.', 'event-tickets-with-ticket-scanner'), preset: 1},
			{key: 'wcTicketAllowTicketsWithoutOrder', label: __('Will you sell or hand out tickets directly, without a WooCommerce order? For example at the door, by invoice or as printed cards. Create the ticket numbers in a ticket list, switch this on, and the scanner redeems them without an order — every check except the paid-order check stays on (active, not redeemed, time window, CVV).', 'event-tickets-with-ticket-scanner'), preset: 0}
		],
		'membership': [
			{key: 'wcTicketUserProfileDisplayRedeemAmount', label: __('Show redemption counter to customer? E.g. "15 of 30 visits used"', 'event-tickets-with-ticket-scanner'), preset: 1},
			{key: 'wcTicketShowRedeemBtnOnTicket', label: __('Show self-redeem button on ticket page? For self-service access.', 'event-tickets-with-ticket-scanner'), preset: 1},
			{key: 'ticketScannerScanAndRedeemImmediately', label: __('Auto-redeem when scanned? Disable to verify identity first.', 'event-tickets-with-ticket-scanner'), preset: 0},
			{key: 'walletVollstartEnable', label: __('Enable Vollstart Wallet? Customers can collect tickets in the free wallet app.', 'event-tickets-with-ticket-scanner'), preset: 1},
			{key: 'wcTicketAllowTicketsWithoutOrder', label: __('Will you sell or hand out tickets directly, without a WooCommerce order? For example at the door, by invoice or as printed cards. Create the ticket numbers in a ticket list, switch this on, and the scanner redeems them without an order — every check except the paid-order check stays on (active, not redeemed, time window, CVV).', 'event-tickets-with-ticket-scanner'), preset: 0}
		],
		'voucher': [
			{key: 'ticketScannerScanAndRedeemImmediately', label: __('Auto-redeem when scanned?', 'event-tickets-with-ticket-scanner'), preset: 1},
			{key: 'wcTicketShowRedeemBtnOnTicket', label: __('Show self-redeem button? Customer redeems the voucher themselves.', 'event-tickets-with-ticket-scanner'), preset: 1},
			{key: 'walletVollstartEnable', label: __('Enable Vollstart Wallet? Customers can collect tickets in the free wallet app.', 'event-tickets-with-ticket-scanner'), preset: 1},
			{key: 'wcTicketAllowTicketsWithoutOrder', label: __('Will you sell or hand out tickets directly, without a WooCommerce order? For example at the door, by invoice or as printed cards. Create the ticket numbers in a ticket list, switch this on, and the scanner redeems them without an order — every check except the paid-order check stays on (active, not redeemed, time window, CVV).', 'event-tickets-with-ticket-scanner'), preset: 0}
		],
		'direct': [
			{key: 'ticketScannerScanAndRedeemImmediately', label: __('Auto-redeem when scanned?', 'event-tickets-with-ticket-scanner'), preset: 1},
			{key: 'ticketScannerVibrate', label: __('Vibrate the scanner on result?', 'event-tickets-with-ticket-scanner'), preset: 1},
			{key: 'wcTicketDontAllowRedeemTicketBeforeStart', label: __('Lock redemption until the event starts? Uses the event window on the ticket list.', 'event-tickets-with-ticket-scanner'), preset: 0},
			{key: 'wcTicketAllowRedeemTicketAfterEnd', label: __('Allow redemption after the event ended? Uses the event window on the ticket list.', 'event-tickets-with-ticket-scanner'), preset: 1}
		]
	};

	var _wizardUseCases = [
		{key: 'event', icon: '&#127915;', label: __('Event tickets', 'event-tickets-with-ticket-scanner'), desc: __('Concerts, shows, festivals', 'event-tickets-with-ticket-scanner')},
		{key: 'daypass', icon: '&#127965;', label: __('Day passes', 'event-tickets-with-ticket-scanner'), desc: __('Theme park, zoo, spa', 'event-tickets-with-ticket-scanner')},
		{key: 'membership', icon: '&#127183;', label: __('Memberships / Season passes', 'event-tickets-with-ticket-scanner'), desc: __('Recurring access', 'event-tickets-with-ticket-scanner')},
		{key: 'voucher', icon: '&#127873;', label: __('Vouchers / Simple codes', 'event-tickets-with-ticket-scanner'), desc: __('Gift cards, promo codes', 'event-tickets-with-ticket-scanner')},
		{key: 'direct', icon: '&#127887;', label: __('Direct sales — no WooCommerce', 'event-tickets-with-ticket-scanner'), desc: __('At the door, by invoice, printed cards', 'event-tickets-with-ticket-scanner')}
	];

	function __showSetupWizard(force) {
		if (!force) {
			let wizardVal = _getOptions_getValByKey('wizardCompleted');
			if (wizardVal && wizardVal !== '') return;
		}

		// Inject wizard styles once
		

		var currentStep = 1;
		var selectedPreset = '';
		var overrides = {};

		var dlg = $('<div class="saso-wizard"/>');

		function renderStepDots() {
			var dots = $('<div class="saso-wizard-steps"/>');
			for (var i = 1; i <= 4; i++) {
				var cls = 'saso-wizard-step-dot';
				if (i < currentStep) cls += ' done';
				if (i === currentStep) cls += ' active';
				$('<span/>').addClass(cls).appendTo(dots);
			}
			return dots;
		}

		function renderStep() {
			dlg.empty();
			dlg.append(renderStepDots());

			if (currentStep === 1) {
				var welcome = $('<div class="saso-wizard-welcome"/>');
				$('<h2/>').text(__('Welcome to Event Tickets!', 'event-tickets-with-ticket-scanner')).appendTo(welcome);
				$('<p/>').text(__("Let's configure your ticketing system.", 'event-tickets-with-ticket-scanner')).appendTo(welcome);
				$('<p/>').text(__('This takes less than 2 minutes.', 'event-tickets-with-ticket-scanner')).appendTo(welcome);
				dlg.append(welcome);

				dlg.dialog('option', 'buttons', [
					{text: __("Skip, I'll configure manually", 'event-tickets-with-ticket-scanner'), class: 'button', click: function() { skipWizard(); }},
					{text: __('Start Setup', 'event-tickets-with-ticket-scanner'), class: 'button button-primary', click: function() { currentStep = 2; renderStep(); }}
				]);
			}
			else if (currentStep === 2) {
				var wrap = $('<div class="saso-wizard-usecases"/>');
				// No WooCommerce on this installation → the direct-sales preset
				// is the only one that fully works (the others sell through Woo),
				// so preselect it and say why.
				var wcAvailable = _getOptions_Versions_isActivatedByKey('is_wc_available');
				if (!wcAvailable && !selectedPreset) {
					selectedPreset = 'direct';
				}
				var noWcNote = (!wcAvailable)
					? $('<p class="saso-wizard-note" style="margin:0 4px 10px;font-size:12.5px;color:#1d2327;"></p>').text(__('WooCommerce was not found on this site — selling tickets directly without a shop is preselected. You can still pick another type if you plan to add WooCommerce later.', 'event-tickets-with-ticket-scanner'))
					: null;
				if (noWcNote) dlg.append(noWcNote);
				_wizardUseCases.forEach(function(uc) {
					var card = $('<div class="saso-wizard-usecase"/>').attr('data-preset', uc.key);
					if (uc.key === selectedPreset) card.addClass('selected');
					$('<span class="saso-wizard-usecase-icon"/>').html(uc.icon).appendTo(card);
					$('<span class="saso-wizard-usecase-label"/>').text(uc.label).appendTo(card);
					$('<span class="saso-wizard-usecase-desc"/>').text(uc.desc).appendTo(card);
					card.on('click', function() {
						selectedPreset = uc.key;
						overrides = {};
						wrap.find('.saso-wizard-usecase').removeClass('selected');
						$(this).addClass('selected');
						updateButtons();
					});
					wrap.append(card);
				});
				dlg.append(wrap);

				function updateButtons() {
					dlg.dialog('option', 'buttons', [
						{text: __('Back', 'event-tickets-with-ticket-scanner'), class: 'button', click: function() { currentStep = 1; renderStep(); }},
						{text: __('Next', 'event-tickets-with-ticket-scanner'), class: 'button button-primary', disabled: !selectedPreset, click: function() {
							if (!selectedPreset) return;
							currentStep = 3;
							renderStep();
						}}
					]);
				}
				updateButtons();
			}
			else if (currentStep === 3) {
				var questions = _wizardPresetQuestions[selectedPreset] || [];
				var qWrap = $('<div class="saso-wizard-questions"/>');

				var ucLabel = '';
				_wizardUseCases.forEach(function(uc) { if (uc.key === selectedPreset) ucLabel = uc.label; });
				$('<p/>').css({fontSize:'14px',color:'#1d2327',margin:'0 4px 10px',fontWeight:'600'}).text(ucLabel).appendTo(qWrap);

				questions.forEach(function(q) {
					var row = $('<div class="saso-wizard-question"/>');
					$('<span class="saso-wizard-question-label"/>').text(q.label).appendTo(row);
					var toggle = $('<label class="saso-wizard-toggle"/>');
					var val = typeof overrides[q.key] !== 'undefined' ? overrides[q.key] : q.preset;
					var input = $('<input type="checkbox"/>').prop('checked', !!val);
					input.on('change', function() {
						overrides[q.key] = $(this).prop('checked') ? 1 : 0;
					});
					toggle.append(input);
					toggle.append($('<span class="slider"/>'));
					row.append(toggle);
					qWrap.append(row);
				});

				if (!isPremium()) {
					var tip = $('<div class="saso-wizard-tip"/>');
					// Das Zeichen direkt setzen: .text() gibt eine HTML-Entity als
					// Literal aus, "&#9889;" stand deshalb als Text im Dialog.
					$('<strong/>').text('\u26A1 ' + __('Tip: PDF attachment to email', 'event-tickets-with-ticket-scanner')).appendTo(tip);
					$('<span/>').text(__('With the Premium version you can attach PDF tickets directly to the order email — as individual files or merged into one PDF.', 'event-tickets-with-ticket-scanner')).appendTo(tip);
					qWrap.append(tip);
				} else {
					var premiumQuestions = [];
					if (selectedPreset === 'event' || selectedPreset === 'daypass') {
						premiumQuestions.push({key: 'wcTicketAttachTicketToMailAsOnePDF', label: __('Attach all tickets as one PDF to the order email?', 'event-tickets-with-ticket-scanner'), preset: 1});
					} else {
						premiumQuestions.push({key: 'wcTicketAttachTicketToMail', label: __('Attach PDF ticket to the order email?', 'event-tickets-with-ticket-scanner'), preset: 1});
					}
					if (premiumQuestions.length > 0) {
						var premLabel = $('<p/>').css({fontSize:'13px',color:'#2271b1',margin:'10px 4px 6px',fontWeight:'600'}).text(__('Premium', 'event-tickets-with-ticket-scanner'));
						qWrap.append(premLabel);
						premiumQuestions.forEach(function(q) {
							var row = $('<div class="saso-wizard-question"/>');
							$('<span class="saso-wizard-question-label"/>').text(q.label).appendTo(row);
							var toggle = $('<label class="saso-wizard-toggle"/>');
							var val = typeof overrides[q.key] !== 'undefined' ? overrides[q.key] : q.preset;
							var input = $('<input type="checkbox"/>').prop('checked', !!val);
							input.on('change', function() {
								overrides[q.key] = $(this).prop('checked') ? 1 : 0;
							});
							toggle.append(input);
							toggle.append($('<span class="slider"/>'));
							row.append(toggle);
							qWrap.append(row);
						});
					}
				}

				dlg.append(qWrap);

				dlg.dialog('option', 'buttons', [
					{text: __('Back', 'event-tickets-with-ticket-scanner'), class: 'button', click: function() { currentStep = 2; renderStep(); }},
					{text: __('Apply & Finish', 'event-tickets-with-ticket-scanner'), class: 'button button-primary', click: function() { applyPreset(); }}
				]);
			}
			else if (currentStep === 4) {
				var done = $('<div class="saso-wizard-done"/>');
				$('<span class="saso-wizard-done-icon"/>').html('&#10003;').appendTo(done);
				$('<h2/>').text(__("You're all set!", 'event-tickets-with-ticket-scanner')).appendTo(done);

				var ucLabel2 = '';
				_wizardUseCases.forEach(function(uc) { if (uc.key === selectedPreset) ucLabel2 = uc.label; });
				$('<p/>').text(sprintf(__('Your settings have been configured for %s.', 'event-tickets-with-ticket-scanner'), ucLabel2)).appendTo(done);

				// Was der Wizard eingestellt hat, gehoert auf den Tisch: die
				// Voreinstellungen passen fuer die meisten - nur weiss das
				// niemand, solange sie unsichtbar bleiben.
				var applied = $('<ul class="saso-wizard-done-applied"/>');
				_wizardAppliedSummary(selectedPreset, overrides).forEach(function(line) {
					$('<li/>').text(line).appendTo(applied);
				});
				if (applied.children().length) {
					$('<p class="saso-wizard-done-lead"/>')
						.text(__('These settings are now active - you can change every one of them later:', 'event-tickets-with-ticket-scanner'))
						.appendTo(done);
					done.append(applied);
				}

				// Die Ticketliste entsteht bei der Aktivierung von selbst, die
				// stand hier faelschlich als offene Aufgabe. Was bleibt, ist das
				// Produkt - und dorthin fuehrt jetzt ein Knopf statt eines Satzes.
				$('<p class="saso-wizard-done-lead"/>')
					.text(__('One thing is still missing: a WooCommerce product that sells your tickets.', 'event-tickets-with-ticket-scanner'))
					.appendTo(done);
				dlg.append(done);

				dlg.dialog('option', 'buttons', [
					{text: __('Later', 'event-tickets-with-ticket-scanner'), class: 'button', click: function() { closeDialog(dlg); }},
					{text: __('Open products', 'event-tickets-with-ticket-scanner'), class: 'button button-primary', click: function() {
						closeDialog(dlg);
						window.location.href = myAjax._products_url || 'edit.php?post_type=product';
					}}
				]);
			}
		}

		// Uebersetzt die gesetzten Werte in Saetze, die ein Veranstalter versteht.
		// Quelle sind die Wizard-Fragen selbst plus die Overrides - es entsteht
		// keine zweite Liste, die auseinanderlaufen koennte.
		function _wizardAppliedSummary(preset, values) {
			var lines = [];
			var questions = (typeof _wizardPresetQuestions !== 'undefined' && _wizardPresetQuestions[preset]) ? _wizardPresetQuestions[preset] : [];
			questions.forEach(function(q) {
				var on = typeof values[q.key] !== 'undefined' ? !!values[q.key] : !!q.preset;
				if (!on) return;
				// Die Frage "Auto-redeem when scanned?" wird zur Aussage
				// "Auto-redeem when scanned" - der Teil vor dem Fragezeichen
				// traegt die Information, ohne dass wir 20 Strings doppelt pflegen.
				lines.push(q.summary || q.label.split('?')[0].trim());
			});
			return lines.slice(0, 6);
		}

		function skipWizard() {
			// Instant close, persist in background (#015050 UX, same pattern
			// as the notification-box dismiss).
			closeDialog(dlg);
			_saveOptionValue('wizardCompleted', myAjax._plugin_version);
		}

		function applyPreset() {
			dlg.dialog('option', 'buttons', []);
			dlg.empty().html('<div style="text-align:center;padding:40px 0;">' + _getSpinnerHTML(__('Applying settings...', 'event-tickets-with-ticket-scanner')) + '</div>');
			_makePost('applyWizardPreset', {preset: selectedPreset, overrides: JSON.stringify(overrides)}, function() {
				currentStep = 4;
				renderStep();
			}, function(err) {
				currentStep = 3;
				renderStep();
				alert(__('Error applying settings. Please try again.', 'event-tickets-with-ticket-scanner'));
			});
		}

		dlg.dialog({
			title: __('Setup Wizard', 'event-tickets-with-ticket-scanner'),
			modal: true,
			width: 550,
			minHeight: 350,
			dialogClass: 'saso-wizard-dialog',
			closeOnEscape: false,
			buttons: [],
			open: function() { renderStep(); }
		});
	}

	// ── Premium Wizard (#233) ──────────────────────────────────────

	function __showPremiumWizard(force) {
		if (!isPremium()) return;
		if (!force) {
			let val = _getOptions_getValByKey('premiumWizardCompleted');
			if (val && val !== '') return;
			// Don't show if setup wizard hasn't been completed yet (let that run first)
			let setupVal = _getOptions_getValByKey('wizardCompleted');
			if (!setupVal || setupVal === '') return;
		}

		let dlg = $('<div class="saso-wizard"/>');
		let step = 1;

		function renderStep() {
			dlg.empty();
			if (step === 1) {
				dlg.html(
					'<div style="text-align:center;margin:20px 0 10px;">' +
						'<span style="font-size:48px;">&#11088;</span>' +
						'<h2 style="margin:10px 0 5px;">' + __('Premium Activated!', 'event-tickets-with-ticket-scanner') + '</h2>' +
						'<p style="color:#666;">' + __('You now have access to these features:', 'event-tickets-with-ticket-scanner') + '</p>' +
					'</div>' +
					'<ul style="margin:0 0 15px 20px;line-height:1.8;">' +
						'<li>' + __('PDF ticket attachment in emails', 'event-tickets-with-ticket-scanner') + '</li>' +
						'<li>' + __('Ticket Designer (custom PDF templates)', 'event-tickets-with-ticket-scanner') + '</li>' +
						'<li>' + __('Badge printing', 'event-tickets-with-ticket-scanner') + '</li>' +
						'<li>' + __('Seating plans', 'event-tickets-with-ticket-scanner') + '</li>' +
					'</ul>' +
					'<div style="background:#f0f6fc;border:1px solid #c3d9ed;border-radius:6px;padding:12px;margin:10px 0;">' +
					'<strong>' + __('Recommended:', 'event-tickets-with-ticket-scanner') + '</strong> ' +
						__('The button below switches these three settings on:', 'event-tickets-with-ticket-scanner') +
						'<ul style="margin:8px 0 8px 20px;line-height:1.8;">' +
							'<li>' + __('Attach the tickets as PDF files to the purchase email', 'event-tickets-with-ticket-scanner') + '</li>' +
							'<li>' + __('Merge all tickets of an order into one PDF', 'event-tickets-with-ticket-scanner') + '</li>' +
							'<li>' + __('Up to 21 PDF attachments per email', 'event-tickets-with-ticket-scanner') + '</li>' +
						'</ul>' +
						__('You can change these anytime in Options.', 'event-tickets-with-ticket-scanner') +
						'</div>'
				);
				dlg.dialog('option', 'buttons', [
					{
						text: __('Enable Recommended Settings', 'event-tickets-with-ticket-scanner'),
						class: 'button button-primary',
						click: function() {
							dlg.html('<div style="text-align:center;padding:40px;">' + _getSpinnerHTML() + '</div>');
							dlg.dialog('option', 'buttons', []);
							_makePost('applyPremiumDefaults', {}, function(r) {
								if (OPTIONS.mapKeys['premiumWizardCompleted']) OPTIONS.mapKeys['premiumWizardCompleted'].value = r._version || '1';
								step = 2;
								renderStep();
							});
						}
					},
					{
						text: _x('Skip', 'button', 'event-tickets-with-ticket-scanner'),
						class: 'button',
						click: function() {
							// Close immediately. The marker only has to be written
							// ONCE per install: the popup appears while
							// premiumWizardCompleted is still empty (default null).
							// Once set - by Skip or by "Enable Recommended" - it is
							// never empty again, so a re-opened wizard (header
							// button) skips the server write entirely.
							let alreadySet = _getOptions_getValByKey('premiumWizardCompleted') !== '';
							if (OPTIONS.mapKeys['premiumWizardCompleted']) OPTIONS.mapKeys['premiumWizardCompleted'].value = '1';
							dlg.dialog('close');
							dlg.dialog('destroy');
							dlg.remove();
							if (!alreadySet) {
								// First skip ever: persist the marker in the
								// background. Errors are swallowed on purpose -
								// the dialog is gone, a fatal overlay would land
								// on a screen that no longer mentions the wizard.
								// Worst case on failure: the popup returns on the
								// next page load and can be skipped again.
								_makePost('changeOption', {'key': 'premiumWizardCompleted', 'value': '1'}, null, function() {});
							}
						}
					}
				]);
			} else if (step === 2) {
				dlg.html(
					'<div style="text-align:center;margin:20px 0 10px;">' +
						'<span style="font-size:48px;">&#9989;</span>' +
						'<h2 style="margin:10px 0 5px;">' + __('Premium settings applied!', 'event-tickets-with-ticket-scanner') + '</h2>' +
					'</div>' +
					'<ul style="margin:0 0 15px 20px;line-height:1.8;">' +
						'<li>' + __('PDF attachment in emails: enabled', 'event-tickets-with-ticket-scanner') + '</li>' +
						'<li>' + __('Merge into one PDF: enabled', 'event-tickets-with-ticket-scanner') + '</li>' +
						'<li>' + __('Max attachments: 21', 'event-tickets-with-ticket-scanner') + '</li>' +
					'</ul>' +
					'<p style="color:#666;text-align:center;">' + __('You can change these anytime in Options.', 'event-tickets-with-ticket-scanner') + '</p>'
				);
				dlg.dialog('option', 'buttons', [
					{
						text: __('Close', 'event-tickets-with-ticket-scanner'),
						class: 'button button-primary',
						click: function() {
							dlg.dialog('close');
							dlg.dialog('destroy');
							dlg.remove();
						}
					}
				]);
			}
		}

		dlg.dialog({
			title: __('Premium Features', 'event-tickets-with-ticket-scanner'),
			modal: true,
			width: 480,
			minHeight: 280,
			dialogClass: 'saso-wizard-dialog',
			closeOnEscape: false,
			buttons: [],
			open: function() { renderStep(); }
		});
	}

	class Layout {
		constructor(){
			DIV.addClass("sngmbh_container");
			this.div_liste = $('<div class="et-card" id="event-tickets-with-ticket-scanner-list-of-tickets"/>').html(_getSpinnerHTML());
			this.div_codes = $('<div class="et-card"/>').html(_getSpinnerHTML());
			this.div_spinner = $('<div class="et-spinner-overlay"/>').html(_getSpinnerHTML("loading"));
			$("body").append(this.div_spinner);
		}
		renderMainBody() {
			let versionNotices = __showVersionNotices();
			let infoBoxFirstSteps = __showFirstSteps();
			__showSetupWizard();
			__showPremiumWizard();

			// display upgrade to premium link
			if (!isPremium()) {
				let btn_upgrade = $('<a/>')
					.html('<img src="'+myAjax._plugin_home_url+'/img/button_premium_icon.gif" alt="" class="event-tickets-with-ticket-scanner-upgrade-icon">' + _x('Upgrade', 'label', 'event-tickets-with-ticket-scanner'))
					.addClass("event-tickets-with-ticket-scanner-upgrade-btn")
					.attr("href", getPremiumProductURL())
					.attr("target", "_blank");
				$('body').find('#event-tickets-with-ticket-scanner-header-actions').html(btn_upgrade);
			}

			let div_body = $('<div/>');
			div_body.append(
				$('<div class="event-tickets-with-ticket-scanner-topbar">')
					.html($('<div/>').addClass("event-tickets-with-ticket-scanner-topbar-left"))
					.append(_displaySettingAreaButton())
			);
			if (versionNotices) {
				div_body.append(versionNotices);
			}
			if (infoBoxFirstSteps) {
				div_body.append(infoBoxFirstSteps);
			}
			div_body.append(this.div_liste);
			div_body.append($('<h3/>').html(_x("Event Tickets", 'title', 'event-tickets-with-ticket-scanner')));
			div_body.append(this.div_codes);
			return div_body;
		}
		renderAddCodes() {
			DIV.html(_getSpinnerHTML());
			getDataLists(()=>{
				function __generateCodes() {
					// generate codes and
					let amount_codes = parseInt(input_amount_codes.val().trim(),10);
					if (isNaN(amount_codes) || amount_codes < 1) {
						input_amount_codes.select();
						return alert(_x("Enter an amount of how many ticket numbers you need", 'title', 'event-tickets-with-ticket-scanner'));
					}
					if (amount_codes > _maxCodes) {
						input_amount_codes.val(_maxCodes);
						amount_codes = _maxCodes;

					}
					let uniq = {};
					let versuche = 0;
					if (serialCodeFormatterForm.isTypeNumbers()) { // numbers
						for(let a=0; a < amount_codes; a++) {
							let code = serialCodeFormatterForm.generateSerialCode( a );
							if (typeof uniq[code] !== "undefined") {
								continue;
							}
							uniq[code] = true;
						}
						versuche = amount_codes;
					} else {
						// erstmal kein check ob mit dem alphabet und die geforderte Menge an letters, unique codes erstellt werden können
						let counter = 0;
						let versuche_max = amount_codes * 1.5;
						while(counter < amount_codes && versuche < versuche_max) {
							versuche++;
							let code = serialCodeFormatterForm.generateSerialCode();
							if (typeof uniq[code] !== "undefined") {
								continue;
							}
							uniq[code] = true;
							counter++;
						}
					}
					return [Object.keys(uniq), versuche];
				} // __generateCodes

				let div = $('<div>').append(getBackButtonDiv());
				// eingabe generator options
				let div_generator = $('<div class="et-card"/>').html('<h3>'+_x('1. Ticket number generator (optional step)', 'title', 'event-tickets-with-ticket-scanner')+'</h3>').appendTo(div);
				div_generator.append($('<p>').html(__("You can generate ticket numbers.", 'event-tickets-with-ticket-scanner')));
				if (isPremium()) div_generator.append('<p>'+__('Up 100.000 tickets generation per run. The limit is to prevent performance issues.', 'event-tickets-with-ticket-scanner')+'<br>'+__('You can repeat the "store tickets" operations as often as needed.', 'event-tickets-with-ticket-scanner')+'</p>');
				// anzahl codes
				let div_amount_codes = _createDivInput(_x('Enter amount of needed ticket numbers', 'label', 'event-tickets-with-ticket-scanner')).appendTo(div_generator);
				let _maxCodes = myAjax._max.codes;
				if (!isPremium()) div_amount_codes.append(sprintf(/* translators: 1: amount of possible codes 2: premium info */__('%1$d max. %2$s up to 100.000 for each run', 'event-tickets-with-ticket-scanner'), _maxCodes, getLabelPremiumOnly())+'<br>');
				let input_amount_codes = $('<input type="number" required value="100" min="1" max="'+_maxCodes+'">').appendTo(div_amount_codes);

				// predefine elements
				let serialCodeFormatterForm = _form_fields_serial_format(div_generator);
				serialCodeFormatterForm.render();

				let elem_clean_codebox = $('<input checked type="checkbox" />');
				$('<div/>').css({"margin-bottom": "15px","margin-right": "15px"})
					.html(elem_clean_codebox)
					.append(_x('Clear the ticket numbers list textarea field below to add fill in the new generated ticket numbers', 'label', 'event-tickets-with-ticket-scanner'))
					.appendTo(div_generator);

				let elem_create_cvv = $('<input type="checkbox" />');
				$('<div/>').css({"margin-bottom": "15px","margin-right": "15px"})
					.html(elem_create_cvv)
					.append(_x('Generate Code Verification Value (CVV) for each ticket number', 'label', 'event-tickets-with-ticket-scanner'))
					.appendTo(div_generator);

				// button generate
				div_generator.append($('<button/>').addClass("button-secondary").html(_x('Generate ticket numbers', 'label', 'event-tickets-with-ticket-scanner')).on("click", function(){
					let time_start = performance.now();
					btn_store_codes.prop("disabled", false);
					input_textarea.prop("disabled", false);
					if (elem_clean_codebox[0].checked) {
						input_textarea.html("");
					}
					input_textarea.prop("disabled", true);
					div_textarea_info.css("padding-bottom", "50px").html(_getSpinnerHTML());
					setTimeout(function(){
						let r = __generateCodes();
						let codes = r[0];
						let secs = ((performance.now() - time_start) / 1000)+"";
						if (elem_create_cvv[0].checked) {
							codes = codes.map(v=>{
								return v += ';'+(Math.floor(Math.random() * 10000) + 10000).toString().substring(1);
							});
						}
						input_textarea.append(codes.join("\n")).append("\n");
						input_textarea.prop("disabled", false);
						div_textarea_info.html(sprintf(/* translators: 1: amount of created tickets 2: seconds 3: amount of runs */__('Created %1$d tickets. In %2$s seconds, with %3$d runs to find unique ticket numbers.', 'event-tickets-with-ticket-scanner'), codes.length, secs.slice(0,5), r[1]));
						_calcLinesOfCodeTextArea();
					},250);
				}));

				// eingabe maske textarea
				function _calcLinesOfCodeTextArea() {
					let codesAmount = 0;
					input_textarea.val().trim().split('\n').forEach(v=>{
						if (v.trim() !== "") codesAmount++;
					});
					input_textarea_info.html(sprintf(/* translators: %d: amout of ticket numbers */__('contains %d tickets', 'event-tickets-with-ticket-scanner'), codesAmount));
				}
				let div_textarea = $('<div/>').html('<h3>'+_x('2. Ticket numbers to store on the server', 'title', 'event-tickets-with-ticket-scanner')+'</h3><p>'+__('One number per line and/or comma-separated (,). <br>If you want to add the CVV number then separate your ticket number with (;) and append your CVV number.<br>While storing the numbers to the server, it will check if the ticket number is unique and mark the ones, that are not.', 'event-tickets-with-ticket-scanner')+'</p>').appendTo(div);
				let div_textarea_info = $('<div/>').appendTo(div_textarea);
				let input_textarea = $('<textarea>').change(_calcLinesOfCodeTextArea).css("height","135px").css("width","100%").appendTo(div_textarea);
				let input_textarea_info = $('<div/>').appendTo(div_textarea);
				div_textarea.append("<br>");
				_calcLinesOfCodeTextArea();
				// list auswahl
				let div_code_list = _createDivInput(_x('Assign to this ticket list', 'label', 'event-tickets-with-ticket-scanner')).appendTo(div_textarea);
				let input_code_list = $('<select><option value="0">'+_x('None', 'option value', 'event-tickets-with-ticket-scanner')+'</select></select>').appendTo(div_code_list);
				DATA_LISTS.forEach(v=>{
					input_code_list.append('<option value="'+v.id+'">'+v.name+'</option>');
				});
				div_textarea.append("<br>");

				// additional prem fields
				if (isPremium() && PREMIUM.addAddCodeFields) {
					div_textarea.append(PREMIUM.addAddCodeFields());
				}

				// button store codes
				if (!isPremium()) div_textarea.append('<b>'+sprintf(/* translators: 1: max amout of ticket numbers 2: premium info */__('You can store up to %1$d. %2$s unlimited', 'event-tickets-with-ticket-scanner'), myAjax._max.codes_total, getLabelPremiumOnly())+'<br>');
				let btn_store_codes = $('<button/>');
				btn_store_codes.addClass("button-primary").html(_x('Store ticket numbers', 'label', 'event-tickets-with-ticket-scanner')).on("click", function(){
					// extract codes and
					let codes = [];
					let codesLines = input_textarea.val().split("\n").map(x=>x.trim());
					codesLines.forEach(x=>{
						x.split(",").forEach(y=>{
							y = y.trim();
							y = destroy_tags(y);
							if (y != "") codes.push(y);
						});
					});
					if (codes.length === 0) return;

					// sperre btn store codes
					btn_store_codes.prop("disabled", true);
					input_textarea.prop("disabled", true);

					div_textarea_info.append($('<div/>').addClass("notice notice-info").html(__("Each entry will turn green (successful stored) or red (NOT OK - duplicate entry on the server).<br>Scroll down and wait for all to finish.<br>In the textarea below you will find all the successful stored tickets.", 'event-tickets-with-ticket-scanner')));
					let _output = $('<ol/>').appendTo(div_textarea_info);
					div_textarea_info.append('<h3>'+_x('Successful stored ticket numbers', 'title', 'event-tickets-with-ticket-scanner')+'</h3>');
					let output_textarea_codes_done = $('<textarea disabled style="4px solid green;width:100%;height:150px;"></textarea>').appendTo(div_textarea_info);

					let list_id = parseInt(input_code_list.val(),10);

					function __addCodesInChunks(chunk_size) {
					    let dlg = $('<div/>').html(_getSpinnerHTML());
						dlg.dialog({title:_x('Importing', 'title', 'event-tickets-with-ticket-scanner'),closeOnEscape: true,modal: true, dialogClass: "no-close", close: function(event, ui){ abort=true; } });

						let abort = false;
						let counter_ok = 0;
						let counter_notok = 0;
						let counter_all = codes.length;
						const array_chunks = (array, chunk_size) => Array(Math.ceil(array.length / chunk_size)).fill().map((_, index) => index * chunk_size).map(begin => array.slice(begin, begin + chunk_size));
						let chunks = array_chunks(codes, chunk_size);
						function _addCodeChunk(idx) {
							if (abort) return;
							if (idx >= chunks.length) {
								dlg.append('<p>'+__('Import process finished', 'event-tickets-with-ticket-scanner')+'</p>');
								$('<center/>').append($('<button class="button-primary" />').html(_x('Ok', 'label', 'event-tickets-with-ticket-scanner')).on("click", ()=>{ closeDialog(dlg); })).appendTo(dlg);
								return;
							}
							let arr = chunks[idx];
							arr.forEach(v=>{
								let div_info_entry = $('<li data-id="code_'+v+'"/>').html(v);
								_output.append(div_info_entry);
							});
							let attr = {"codes":arr, "list_id":list_id};
							if (isPremium() && PREMIUM.addAddCodeFieldsData) {
								attr = PREMIUM.addAddCodeFieldsData(div_textarea, attr);
							}

							_makePost("addCodes", attr, function(data){
								counter_ok += data.ok.length;
								counter_notok += data.notok.length;
								if (myAjax._max.codes_total > 0 && myAjax._max.codes_total <= parseInt(data.total_size)) {
									div_textarea_info.prepend('<h3 style="color:red;">'+sprintf(/* translators: %d: total ticket count */_x('Your Limit of %d tickets is reached. Use the premium version to have unlimited tickets', 'title', 'event-tickets-with-ticket-scanner'),myAjax._max.codes_total)+'</h3>');
								}
								let per = Math.ceil(((counter_ok+counter_notok)/counter_all)*100);
								let info_content = '<div style="width:100%;border:1px solid #efefef;background-color:white;"><div style="text-align:center;height:20px;background-color:#428bca;color:white;width:'+per+'%;">'+per+'%</div></div>';
								info_content += '<p style="margin-top:20px;">'+_x('Amount', 'title', 'event-tickets-with-ticket-scanner')+': '+(counter_ok+counter_notok)+'/'+counter_all+'<br>'+_x('Ok', 'label', 'event-tickets-with-ticket-scanner')+': '+counter_ok+'<br>'+_x('Not Ok', 'label', 'event-tickets-with-ticket-scanner')+': '+counter_notok+'</p>';
								dlg.html(info_content);
								data.ok.forEach(_v=> {
									_output.find('li[data-id="code_'+_v+'"]').css("color","green").append(' ('+_x('Ok', 'label', 'event-tickets-with-ticket-scanner')+')');
									output_textarea_codes_done.append(_v+"\n");
								});
								data.notok.forEach(_v=> {
									_output.find('li[data-id="code_'+_v+'"]').css("color","red").append(' ('+_x('Not Ok', 'label', 'event-tickets-with-ticket-scanner')+')');
								});
								setTimeout(()=>{
									_addCodeChunk(idx+1);
								}, 100);
							}, function(response){
								if (response.data.slice(0,4) === "#208") {
									FATAL_ERROR === false && LAYOUT.renderFatalError(response.data);
									FATAL_ERROR = true;
								}
							});
						}

						if (chunks.length === 0) {
							closeDialog(dlg);
						} else {
							_addCodeChunk(0);
						}
					} // __addCodesInChunks
					__addCodesInChunks(100);

					// zeige ok button, der info area leer macht und den btn store codes wieder aktiviert
					div_textarea_info.append($('<button/>').addClass("button-primary").css("margin-bottom", "20px").html(_x('Ok', 'label', 'event-tickets-with-ticket-scanner')).on("click", function(){
						div_textarea_info.html("");
						btn_store_codes.prop("disabled", false);
						input_textarea.prop("disabled", false);
						window.scrollTo(0,0);
					}));

				}).appendTo(div_textarea);
				DIV.html(div);
			});
		}
		renderAdminPageLayout(cbf) {
			function __showMaskExport(totalRecordCount) {
				if (!totalRecordCount) totalRecordCount = 0;
				let maxRange = totalRecordCount > 40000 ? 40000 : totalRecordCount;
				let _options = {
					title: _x('Export tickets', 'title', 'event-tickets-with-ticket-scanner'),
			      	modal: true,
			      	minWidth: 400,
					minHeight: 200,
			      	buttons: [
			      		{
			      			text: _x('Export', 'label', 'event-tickets-with-ticket-scanner'),
			      			click: function() {
								___submitForm();
			      			}
			      		},
			      		{
			      			text: _x('Cancel', 'label', 'event-tickets-with-ticket-scanner'),
			      			click: function() {
			      				closeDialog(this);
			      			}
			      		}
		      		]
			    };
			    let formdlg = $('<form/>').html('<b>'+_x('Choose your export settings', 'title', 'event-tickets-with-ticket-scanner')+'</b><p>');
			    formdlg.append(_x('Choose the delimiter for the column values', 'label', 'event-tickets-with-ticket-scanner')+'<br><select name="delimiter"><option value="1">, ('+_x('Comma', 'option value', 'event-tickets-with-ticket-scanner')+')</option><option value="2">; ('+_x('Semicolon', 'option value', 'event-tickets-with-ticket-scanner')+')</option><option value="3">| ('+_x('Pipe', 'option value', 'event-tickets-with-ticket-scanner')+')</option></select><p>');
			    formdlg.append(_x('Choose a file suffix', 'label', 'event-tickets-with-ticket-scanner')+'<br><select name="suffix"><option value="1">.csv</option><option value="2">.txt</option></select><p>');

			    let _listChooser = $('<select name="listchooser"><option value="0">'+_x('All', 'option value', 'event-tickets-with-ticket-scanner')+'</option></select>');
			    for(let a=0;a<DATA_LISTS.length;a++) {
			    	_listChooser.append('<option value="'+DATA_LISTS[a].id+'">'+DATA_LISTS[a].name+'</option>');
			    }
			    formdlg.append(_x('Limit export to ticket list', 'label', 'event-tickets-with-ticket-scanner')+'<br>').append(_listChooser).append('<p>');

			    formdlg.append(_x('Choose a sorting field', 'label', 'event-tickets-with-ticket-scanner')+'<br><select name="orderby"><option value="1" selected>'+_x('Creation date', 'option value', 'event-tickets-with-ticket-scanner')+'</option><option value="2">'+__('Ticket number', 'event-tickets-with-ticket-scanner')+'</option><option value="3">'+__('Ticket display number', 'event-tickets-with-ticket-scanner')+'</option><option value="4">'+_x('List name', 'option value', 'event-tickets-with-ticket-scanner')+'</option></select><p>');
			    formdlg.append(_x('Choose a sorting direction', 'label', 'event-tickets-with-ticket-scanner')+'<br><select name="orderbydirection"><option value="1" selected>'+_x('Ascending', 'option value', 'event-tickets-with-ticket-scanner')+'</option><option value="2">'+_x('Descending', 'option value', 'event-tickets-with-ticket-scanner')+'</option></select><p>');
			    formdlg.append(_x('Set a range', 'label', 'event-tickets-with-ticket-scanner')+'<br><i>'+sprintf(/* translators: %d: total record count */__('You have %d tickets stored.', 'event-tickets-with-ticket-scanner'), totalRecordCount)+'<br>'+__('Some systems are slow and the connection timeout interrupts the export, if you have too many tickets. In that case, you can export your tickets in several steps. e.g. 0 and 20000 amount and then 20001 and 20000 amount.', 'event-tickets-with-ticket-scanner')+'</i><br>'+__('Enter your row start (0 = from the first)', 'event-tickets-with-ticket-scanner')+'<br><input type="number" name="rangestart" value="0"><br>'+_x('Enter amount of tickets', 'label', 'event-tickets-with-ticket-scanner')+'<br><input type="number" name="rangeamount" value="'+maxRange+'"><p>');
				if (isPremium() && PREMIUM && PREMIUM.addExportTicketsInputFields) {
					formdlg.append(PREMIUM.addExportTicketsInputFields());
				}
			    let dlg = $('<div/>').append(formdlg);

				dlg.dialog(_options);

				let form = dlg.find("form").on("submit", function(event) {
					event.preventDefault();
					___submitForm();
				});

				function ___submitForm() {
					let delimiter = dlg.find('select[name="delimiter"]').val();
					let filesuffix = dlg.find('select[name="suffix"]').val();
					let orderby = dlg.find('select[name="orderby"]').val();
					let orderbydirection = dlg.find('select[name="orderbydirection"]').val();
					let rangestart = dlg.find('input[name="rangestart"]').val();
					let rangeamount = dlg.find('input[name="rangeamount"]').val();
					let listchooser = dlg.find('select[name="listchooser"]').val();

					let data = {'delimiter':delimiter, 'filesuffix':filesuffix, 'orderby':orderby, 'orderbydirection':orderbydirection, 'rangestart':rangestart, 'rangeamount':rangeamount, 'listchooser':listchooser};
					if (isPremium() && PREMIUM && PREMIUM.addExportTicketsInputFieldsData) {
						data = PREMIUM.addExportTicketsInputFieldsData(data, dlg);
					}

					let url = _requestURL('exportTableCodes', data);
					closeDialog(dlg);
					window.open(url, "_blank");
				}
			}
			function __showMaskList(editValues){
				let _options = {
					title: editValues !== null ? _x('Edit List', 'title', 'event-tickets-with-ticket-scanner') : _x('Add List', 'title', 'event-tickets-with-ticket-scanner'),
			      	modal: true,
			      	minWidth: 600,
					minHeight: 400,
					open: function(e) {
        				//$(e.target).parent().css('background-color','orangered');
    				},
    				buttons: [
			      		{
			      			text: _x('Ok', 'label', 'event-tickets-with-ticket-scanner'),
			      			click: function() {
								___submitForm();
			      			}
			      		},
			      		{
			      			text: _x('Cancel', 'label', 'event-tickets-with-ticket-scanner'),
			      			click: function() {
			      				closeDialog(this);
			      			}
			      		}
		      		]
			    };
			    let dlg = $('<div/>').html('<form>'+_x('Name', 'label', 'event-tickets-with-ticket-scanner')+'<br><input name="inputName" type="text" style="width:100%;" required></form>');
				dlg.dialog(_options);

				dlg.find("form").append($('<p>'+_x('Description', 'label', 'event-tickets-with-ticket-scanner')+'<br><textarea name="desc" style="width:100%;"></textarea></p>'));

				if (isPremium()) PREMIUM.addListMaskEditFields(dlg, editValues);
				else {
					if (_getOptions_isActivatedByKey("oneTimeUseOfRegisterCode")) {
						dlg.append($('<p><b>'+sprintf(/* translators: %s: h4 option name */__('Overrule %s per Ticket list', 'event-tickets-with-ticket-scanner'), _getOptions_getLabelByKey("h4"))+'</b> '+getLabelPremiumOnly()+'</p>'));
					}
				}

				let metaObj = [];
				if (editValues && typeof editValues.meta !== "undefined" && editValues.meta != "") {
					try {
						metaObj = JSON.parse(editValues.meta);
					} catch(e) {}
				}

				if (_getOptions_isActivatedByKey("userJSRedirectActiv")) {
					dlg.find("form").append($('<p>'+_getOptions_getLabelByKey("userJSRedirectURL")+'<br><input type="text" name="redirecturl" style="width:100%;"></p>'));
				}

				dlg.find("form").append($('<p><input name="serialformatter" type="checkbox"> '+_x('Overrule the ticket format settings', 'label', 'event-tickets-with-ticket-scanner')+'</p>'));
				let extra_div = $('<div>').appendTo(dlg).css("margin-top", "10px").css("margin-left", "24px").css("padding", "10px").css("border", "1px solid black")
						.html('<p><b>'+_x('Note', 'label', 'event-tickets-with-ticket-scanner')+':</b> '+__('Will be overridden if you set the ticket number format settings on the product!', 'event-tickets-with-ticket-scanner')+'</p>');
				let serialCodeFormatter = _form_fields_serial_format(extra_div);
				serialCodeFormatter.setNoNumberOptions();
				if (typeof metaObj.formatter !== "undefined" && metaObj.formatter.format != "") {
					let formatterValues;
					try {
						let o = metaObj.formatter.format.replace(new RegExp("\\\\", "g"), "").trim();
						formatterValues = JSON.parse(o);
						serialCodeFormatter.setFormatterValues(formatterValues);
					} catch (e) {}
				}
				serialCodeFormatter.render();

				$('<hr>').appendTo(dlg);
				$('<h4>').html(_x('Webhook', 'heading', 'event-tickets-with-ticket-scanner')).appendTo(dlg);
				if (!_getOptions_isActivatedByKey("webhooksActiv")) {
					$('<div style="color:red">').html(_x('The webhook need to be activated first in the options to be executed, even if the URL is set here.', 'label', 'event-tickets-with-ticket-scanner')).appendTo(dlg);
				}
				$('<div>').html(_x('URL to your service if the WooCommerce ticket is sold', 'label', 'event-tickets-with-ticket-scanner')).appendTo(dlg);
				let meta_webhooks_webhookURLaddwcticketsold = $('<input name="meta_webhooks_webhookURLaddwcticketsold" type="text" style="width:100%;">').appendTo(dlg);

				$('<hr>').appendTo(dlg);
				$('<h4>').html(_x('Tickets without a WooCommerce order', 'heading', 'event-tickets-with-ticket-scanner')).appendTo(dlg);
				let meta_orderless_wrap = $('<div>').appendTo(dlg);
				let meta_orderless = $('<input name="meta_orderless" type="checkbox" id="saso_meta_orderless">').appendTo(meta_orderless_wrap);
				$('<label for="saso_meta_orderless">').html(' ' + _x('Tickets of this list may exist without an order', 'label', 'event-tickets-with-ticket-scanner')).appendTo(meta_orderless_wrap);
				$('<div style="color:#666;">').html(_x('For numbers you generated yourself, for example printed cards. Those tickets can be opened and redeemed at the scanner without a paid order — the order check as copy protection does not apply to them. Tickets sold through WooCommerce keep the full check.', 'label', 'event-tickets-with-ticket-scanner')).appendTo(meta_orderless_wrap);

				let meta_window_wrap = $('<div style="margin-top:10px;">').appendTo(dlg);
				$('<div>').html(_x('Event window for these tickets (optional). Only used for tickets without an order — leave empty for no time limit. Whether it blocks redemption is governed by the existing scanner options.', 'label', 'event-tickets-with-ticket-scanner')).appendTo(meta_window_wrap);
				let _winRow = function(labelText, dateName, timeName) {
					let row = $('<div style="margin-top:5px;">').appendTo(meta_window_wrap);
					$('<label style="display:inline-block;min-width:60px;">').text(labelText).appendTo(row);
					let d = $('<input type="date" name="' + dateName + '" style="margin-right:8px;">').appendTo(row);
					let t = $('<input type="time" name="' + timeName + '">').appendTo(row);
					return {date: d, time: t};
				};
				let meta_event_start = _winRow(_x('From', 'label', 'event-tickets-with-ticket-scanner'), 'meta_event_start_date', 'meta_event_start_time');
				let meta_event_end = _winRow(_x('Until', 'label', 'event-tickets-with-ticket-scanner'), 'meta_event_end_date', 'meta_event_end_time');
				// Event location (event entity) — lands on order-less tickets
				// (Kasse / online shop) and the shop page.
				let meta_event_location_row = $('<div style="margin-top:5px;display:flex;align-items:center;gap:6px;">').insertAfter(meta_event_end.date.closest('div'));
				$('<label style="white-space:nowrap;">').text(_x('Location', 'label', 'event-tickets-with-ticket-scanner')).appendTo(meta_event_location_row);
				let meta_event_location = $('<input type="text" maxlength="255" style="flex:1;">').appendTo(meta_event_location_row);

				// Overall capacity of the list: shared limit across ALL ticket
				// types (e.g. the venue's seats). 0 = unlimited.
				let meta_max_tickets_row = $('<div style="margin-top:5px;display:flex;align-items:center;gap:6px;">').insertAfter(meta_event_location_row);
				$('<label style="white-space:nowrap;">').text(_x('Max. tickets (total)', 'label', 'event-tickets-with-ticket-scanner')).appendTo(meta_max_tickets_row);
				let meta_max_tickets = $('<input type="number" min="0" max="1000000" style="width:90px;">').attr('title', _x('Shared limit across all ticket types of this list — protects the venue capacity from overselling. 0 = unlimited.', 'label', 'event-tickets-with-ticket-scanner')).appendTo(meta_max_tickets_row);

				// Shop catalog (central Kasse overview at /tickets/, premium):
				// every list sells there BY DEFAULT — opt out per list here.
				let meta_show_in_shop_row = $('<div style="margin-top:5px;display:flex;align-items:center;gap:6px;">').insertAfter(meta_max_tickets_row);
				let meta_show_in_shop_label = $('<label style="white-space:nowrap;display:flex;align-items:center;gap:6px;cursor:pointer;font-weight:normal;">').appendTo(meta_show_in_shop_row);
				let meta_show_in_shop = $('<input type="checkbox">').attr('title', _x("Show this list as an event in the central shop catalog (/tickets/). The list's own event page and WooCommerce are not affected.", 'label', 'event-tickets-with-ticket-scanner')).appendTo(meta_show_in_shop_label);
				meta_show_in_shop_label.append(document.createTextNode(' ' + _x('Show in shop catalog', 'label', 'event-tickets-with-ticket-scanner')));

				// ── Create-mode hint: the ticket-product section needs the list
				// id and therefore shows in edit mode only. Tell the user where
				// it appears instead of leaving them searching (#17905).
				if (!editValues) {
					dlg.find("form").append('<p style="color:#666;">'+_x('After saving, the list opens again with all options — including ticket products with prices and limits.', 'label', 'event-tickets-with-ticket-scanner')+'</p>');
				}

				// ── Ticket products (Ticketarten) with prices — product-ticket-
				// entity spec. Edit mode only (products need the list id); the
				// Kasse sell dialog picks them up automatically.
				if (editValues) {
					let prodAdmin = $('<div style="margin-top:10px;">').appendTo(dlg);
					$('<hr>').appendTo(prodAdmin);
					$('<h4>').html(_x('Ticket products', 'heading', 'event-tickets-with-ticket-scanner')).appendTo(prodAdmin);
					$('<div style="color:#666;">').html(_x('Named ticket types with prices for direct sales and later online selling — no WooCommerce needed. The Kasse switches to these products automatically once one exists.', 'label', 'event-tickets-with-ticket-scanner')).appendTo(prodAdmin);
					let prodRows = $('<div style="margin-top:8px;">').appendTo(prodAdmin);
					let __fmtPrice = c => (c/100).toFixed(2);
					let __renderProdRow = p => {
						// Name gets its own full-width row (the old single-line layout
						// squeezed the name field to a few pixels next to price,
						// currency, tax, checkboxes and buttons).
						let nameRow = $('<div style="display:flex;gap:6px;align-items:center;margin-bottom:4px;"/>').appendTo(prodRows);
						let row = $('<div style="display:flex;gap:6px;align-items:center;margin-bottom:4px;flex-wrap:wrap;"/>').appendTo(prodRows);
						if (p.list_id) nameRow.attr('data-list-id', parseInt(p.list_id, 10));
						$('<input type="text" class="et-prod-name" value="'+String(p.name == null ? '' : p.name).replace(/"/g, '&quot;')+'" style="flex:1;min-width:180px;" placeholder="'+_x('Name', 'label', 'event-tickets-with-ticket-scanner')+'"/>').appendTo(nameRow);
						$('<input type="text" class="et-prod-price" inputmode="decimal" value="'+(p.id ? __fmtPrice(parseInt(p.price_cents, 10) || 0) : '')+'" style="width:80px;" placeholder="'+_x('Price', 'label', 'event-tickets-with-ticket-scanner')+'"/>').appendTo(row);
						$('<input type="text" class="et-prod-currency" value="'+String(p.currency == null ? '' : p.currency)+'" style="width:52px;" placeholder="EUR"/>').appendTo(row);
						let taxIn = $('<input type="text" class="et-prod-tax" inputmode="decimal" value="'+(p.id && parseFloat(p.tax_rate) > 0 ? parseFloat(p.tax_rate) : '')+'" style="width:56px;" placeholder="'+_x('Tax %', 'label', 'event-tickets-with-ticket-scanner')+'" title="'+_x('Tax rate (Steuersatz) of the gross price, e.g. 19 or 7. Empty = 0%. Shown as "incl. x % VAT" in the shop and printed on the Kasse receipt.', 'label', 'event-tickets-with-ticket-scanner')+'"/>').appendTo(row);
						let akt = $('<input type="checkbox" class="et-prod-aktiv"'+((!p.id || parseInt(p.aktiv, 10) === 1) ? ' checked' : '')+'/>').appendTo(row);
						$('<label style="white-space:nowrap;">').text(' '+_x('Active', 'label', 'event-tickets-with-ticket-scanner')).insertAfter(akt).prepend(akt);
						let prf = $('<input type="checkbox" class="et-prod-proof"'+(p.id && parseInt(p.proof_required, 10) === 1 ? ' checked' : '')+'/>').appendTo(row);
						$('<input type="text" class="et-prod-max" inputmode="numeric" value="'+(p.id && parseInt(p.max_tickets, 10) > 0 ? parseInt(p.max_tickets, 10) : '')+'" style="width:70px;" placeholder="'+_x('Max.', 'label', 'event-tickets-with-ticket-scanner')+'" title="'+_x('Contingent: maximum sellable tickets of this type, 0 or empty means unlimited. The Kasse and the online shop stop automatically when it is reached.', 'label', 'event-tickets-with-ticket-scanner')+'"/>').appendTo(row);
						if (p.id && parseInt(p.max_tickets, 10) > 0) {
							$('<span style="color:#666;white-space:nowrap;" class="et-prod-sold"/>').text(' '+_x('sold', 'label', 'event-tickets-with-ticket-scanner')+' '+parseInt(p.sold, 10)+'/'+parseInt(p.max_tickets, 10)).insertAfter(row.find('.et-prod-max'));
						}
						$('<label style="white-space:nowrap;cursor:help;" title="'+_x('Discount ticket type: the ticket scanner asks at the entrance to check the eligibility (ID, student or retiree pass …) before it redeems the ticket.', 'label', 'event-tickets-with-ticket-scanner')+'">').text(' '+_x('Proof', 'label', 'event-tickets-with-ticket-scanner')).insertAfter(prf).prepend(prf);
						if (p.id) {
							row.append($('<button type="button" class="et-btn-action"/>').text(_x('Save', 'label', 'event-tickets-with-ticket-scanner')).on('click', e=>{
								e.preventDefault();
								_makePost('editTicketProduct', {id:p.id, name:nameRow.find('.et-prod-name').val(), price:row.find('.et-prod-price').val(), currency:row.find('.et-prod-currency').val(), aktiv:row.find('.et-prod-aktiv').prop('checked')?1:0, proof_required:row.find('.et-prod-proof').prop('checked')?1:0, max_tickets:parseInt(row.find('.et-prod-max').val(), 10) || 0, tax_rate:row.find('.et-prod-tax').val()}, ()=>{ __loadListProducts(); });
							}));
							row.append($('<button type="button" class="et-btn-action et-btn-action--danger"/>').text(_x('Remove', 'label', 'event-tickets-with-ticket-scanner')).on('click', e=>{
								e.preventDefault();
								_makePost('removeTicketProduct', {id:p.id}, ()=>{ __loadListProducts(); });
							}));
						} else {
							row.append($('<button type="button" class="et-btn-action"/>').text(_x('Add ticket product', 'label', 'event-tickets-with-ticket-scanner')).on('click', e=>{
								e.preventDefault();
								_makePost('addTicketProduct', {list_id:editValues.id, name:nameRow.find('.et-prod-name').val(), price:row.find('.et-prod-price').val(), currency:row.find('.et-prod-currency').val(), proof_required:row.find('.et-prod-proof').prop('checked')?1:0, max_tickets:parseInt(row.find('.et-prod-max').val(), 10) || 0, tax_rate:row.find('.et-prod-tax').val()}, ()=>{ __loadListProducts(); });
							}));
						}
					};
					let __loadListProducts = ()=>{
						prodRows.empty();
						_makePost('getTicketProducts', {list_id: editValues.id}, ret=>{
							let prods = (ret && ret.products) || [];
							if (prods.length == 0) {
								$('<div style="color:#666;">').text(_x('No ticket products yet — the Kasse sells by amount only.', 'label', 'event-tickets-with-ticket-scanner')).appendTo(prodRows);
							} else {
								prods.forEach(p=>{ __renderProdRow(p); });
							}
							__renderProdRow({id:0, name:'', price_cents:0, currency:'', aktiv:1});
						});
					};
					__loadListProducts();
				}

				let form = dlg.find("form").on("submit", function(event) {
					event.preventDefault();
					___submitForm();
				});

				if (editValues) {
					form[0].elements['inputName'].value = editValues.name;
					form[0].elements['inputName'].select();
					if (typeof metaObj.desc !== "undefined") {
						form[0].elements['desc'].value = metaObj.desc.replace(new RegExp("\\\\", "g"), "").trim();
					}
					if (typeof metaObj.formatter !== "undefined" && metaObj.formatter.active) {
						form[0].elements['serialformatter'].checked = true;
					}
					if (_getOptions_isActivatedByKey("userJSRedirectActiv") && typeof metaObj.redirect !== "undefined" && metaObj.redirect.url) {
						form[0].elements['redirecturl'].value = metaObj.redirect.url.trim();
					}
					if (typeof metaObj.webhooks != "undefined") {
						if (typeof metaObj.webhooks.webhookURLaddwcticketsold != "undefined") {
							meta_webhooks_webhookURLaddwcticketsold.val(metaObj.webhooks.webhookURLaddwcticketsold);
						}
					}
					meta_orderless.prop('checked', parseInt(metaObj.orderless, 10) === 1);
					meta_event_start.date.val(metaObj.event_start_date || '');
					meta_event_start.time.val(metaObj.event_start_time || '');
					meta_event_end.date.val(metaObj.event_end_date || '');
					meta_event_end.time.val(metaObj.event_end_time || '');
					meta_event_location.val(metaObj.event_location || '');
					meta_max_tickets.val(parseInt(metaObj.max_tickets, 10) > 0 ? parseInt(metaObj.max_tickets, 10) : 0);
					meta_show_in_shop.prop('checked', !(metaObj && parseInt(metaObj.show_in_shop, 10) === 0));
				}

				function ___submitForm() {
					let inputName = form[0].elements['inputName'].value.trim();
					if (inputName === "") return;

					dlg.html(_getSpinnerHTML());
					let _data = {"name":inputName};
					_data['meta'] = {"desc":"", "formatter":{}, "webhooks":{}};
					_data['meta']['desc'] = form[0].elements['desc'].value.trim();
					_data['meta']['formatter']['active'] = form[0].elements['serialformatter'].checked ? 1 : 0;
					_data['meta']['formatter']['format'] = JSON.stringify(serialCodeFormatter.getFormatterValues());
					if (_getOptions_isActivatedByKey("userJSRedirectActiv")) {
						_data['meta']['redirect'] = {"url":form[0].elements['redirecturl'].value.trim()};
					}
					_data['meta']['webhooks']['webhookURLaddwcticketsold'] = meta_webhooks_webhookURLaddwcticketsold.val().trim();
					_data['meta']['orderless'] = meta_orderless.prop('checked') ? 1 : 0;
					_data['meta']['event_start_date'] = meta_event_start.date.val();
					_data['meta']['event_start_time'] = meta_event_start.time.val();
					_data['meta']['event_end_date'] = meta_event_end.date.val();
					_data['meta']['event_end_time'] = meta_event_end.time.val();
					_data['meta']['event_location'] = meta_event_location.val().trim();
					_data['meta']['max_tickets'] = parseInt(meta_max_tickets.val(), 10) > 0 ? parseInt(meta_max_tickets.val(), 10) : 0;
					_data['meta']['show_in_shop'] = meta_show_in_shop.prop('checked') ? 1 : 0;
					if (isPremium()) PREMIUM.addListMaskEditFieldsData(_data, form[0], editValues);

					form[0].reset();
					if (editValues) {
						_data.id = editValues.id;
						_makePost('editList', _data, result=>{
							DATA_LISTS = null;
							__renderTabelleListen();
							tabelle_codes_datatable.ajax.reload();
							setTimeout(function(){closeDialog(dlg);},250);
						}, function() {
							closeDialog(dlg);
						});
					} else {
						_makePost('addList', _data, result=>{
							DATA_LISTS = null;
							getDataLists(fresh=>{
								__renderTabelleListen();
								// #17905: the create mask hides ticket products on
								// purpose (they need the list id) — reopen the fresh
								// list directly in edit mode so ALL options (ticket
								// products with prices, limits, shop settings) are
								// visible right after creating. The option must
								// never again appear to be missing.
								let newName = String(_data['inputName'] || '').trim().toLowerCase();
								let cand = (fresh || []).filter(l => String(l.name || '').trim().toLowerCase() === newName);
								if (cand.length) {
									let newest = cand.reduce((a,b) => (parseInt(b.id, 10) > parseInt(a.id, 10) ? b : a));
									closeDialog(dlg);
									__showMaskList(newest);
								} else {
									closeDialog(dlg);
								}
							});
						}, function(response) {
							closeDialog(dlg);
							if (response.data.slice(0,1) === "#") {
								FATAL_ERROR === false && LAYOUT.renderFatalError(response.data);
								FATAL_ERROR = true;
							}
						});
					}
				}

			} // ende showmaskliste

			function __showMaskCode(editValues){
				let _options = {
					title: editValues !== null ? _x('Edit Ticket', 'title', 'event-tickets-with-ticket-scanner') : _x('Add Ticket', 'title', 'event-tickets-with-ticket-scanner'),
			      	modal: true,
			      	minWidth: 400,
					minHeight: 200,
			      	buttons: [
			      		{
			      			text: _x('Ok', 'label', 'event-tickets-with-ticket-scanner'),
			      			click: function() {
								___submitForm();
			      			}
			      		},
			      		{
			      			text: _x('Cancel', 'label', 'event-tickets-with-ticket-scanner'),
			      			click: function() {
				        		$( this ).dialog( "close" );
				        		$( this ).html('');
			      			}
			      		}
		      		]
			    };
			    let dlg = $('<div />').html('<form>'+_x('List', 'label', 'event-tickets-with-ticket-scanner')+'<br><select name="inputListId"><option value="0">'+_x('None', 'option value', 'event-tickets-with-ticket-scanner')+'</option></select></form>');
				DATA_LISTS.forEach(v=>{
					$(dlg).find('select[name="inputListId"]').append('<option '+(editValues && parseInt(editValues.list_id,10) === parseInt(v.id,10) ? 'selected ':'')+'value="'+v.id+'">'+v.name+'</option>');
				});

				let elem_cvv = $('<input type="text" size="6" minlength="5" maxlength="4" />');
				$('<div/>').css({"margin-top":"10px","margin-bottom": "15px","margin-right": "15px"})
					.html(_x('CVV - use 4 digits for best results', 'label', 'event-tickets-with-ticket-scanner')+'<br>')
					.append(elem_cvv)
					.append('<br><i>'+__('If CVV is set, then your user will be asked to enter also the CVV to check the ticket number.', 'event-tickets-with-ticket-scanner')+'</i>')
					.appendTo(dlg.find("form"));

				let div_status = $('<div/>');
				div_status.append(
					$('<select name="inputStatus"/>')
						.append('<option '+(editValues.aktiv === "1"?'selected':'')+' value="1">'+_x('is activ', 'option value', 'event-tickets-with-ticket-scanner')+'</option>')
						.append('<option '+(editValues.aktiv === "0"?'selected':'')+' '+(!isPremium()?'disabled':'')+' value="0">'+_x('is inactiv', 'option value', 'event-tickets-with-ticket-scanner')+' '+(!isPremium()?getLabelPremiumOnly():'')+'</option>')
						.append('<option '+(editValues.aktiv === "2"?'selected':'')+' value="2">'+_x('is stolen', 'label', 'event-tickets-with-ticket-scanner')+'</option>')
					)
				.appendTo(dlg);

				dlg.dialog(_options);

				if (editValues) {
					if (editValues.cvv) elem_cvv.val(editValues.cvv);
				}

				if (isPremium()) PREMIUM.addCodeMaskEditFields(dlg, editValues);

				let form = dlg.find("form").on("submit", function(event) {
					event.preventDefault();
					___submitForm();
				});
				function ___submitForm() {
					let inputListId = parseInt($(dlg).find('select[name="inputListId"]').val(),10);
					let inputStatusValue = $(dlg).find('select[name="inputStatus"]').val();
					dlg.html(_getSpinnerHTML());
					let _data = {"list_id":inputListId, "aktiv":inputStatusValue, "cvv":elem_cvv.val().trim()};
					if (isPremium()) PREMIUM.addCodeMaskEditFieldsData(_data, form[0], editValues);
					form[0].reset();
					if (editValues) {
						_data.code = editValues.code;
						_makeGet('editCode', _data, ()=>{
							tabelle_codes_datatable.ajax.reload();
							closeDialog(dlg);
						}, function() {
							closeDialog(dlg);
						});
					} else {
						alert(__("Use the add option", 'event-tickets-with-ticket-scanner'));
					}
				}
			} // ende __showMaskCode

			let id_codes = myAjax.divPrefix+'_tabelle_codes';
			let tabelle_liste_datatable;
			let tabelle_codes_datatable;
			let tabelle_codes = $('<table/>').attr("id", id_codes);
			let tplace = $('<div/>');

			function __renderTabelleListen() {
				getDataLists(()=>{
					let id_liste = myAjax.divPrefix+'_tabelle_liste';
					let tabelle_liste = $('<table/>').attr("id", id_liste);
					tabelle_liste.html('<thead><tr><th align="left">'+_x('Name', 'label', 'event-tickets-with-ticket-scanner')+'</th><th align="left">'+_x('Created', 'label', 'event-tickets-with-ticket-scanner')+'</th><th style="width:300px"></th></tr></thead>');
					tplace.html(tabelle_liste);

					let table = $('#'+id_liste);
					$(table).DataTable().clear().destroy();
					tabelle_liste_datatable = $(table).DataTable({
						language: {
        					emptyTable: '<b>You need a ticket list to assign it to the products in order to sell tickets.</b>'
    					},
						"responsive": true,
						"visible": true,
						"searching": true,
		    			"ordering": true,
		    			"processing": true,
		    			"serverSide": false,
		    			"stateSave": true,
		    			"data": DATA_LISTS,
		    			"order": [[ 0, "asc" ]],
		    			"columns":[
		    				{"data":"name", "orderable":true},
		    				{"data":"time", "orderable":true, "width":80,
								"render":function (data, type, row) {
									return '<span style="display:none;">'+data+'</span>'+DateFormatStringToDateTimeText(data);
								}
							},
		    				{"data":null,"orderable":false,"defaultContent":'',"className":"buttons dt-right dt-nowrap","width":180,
		    					"render": function ( data, type, row ) {
		    						return '<div class="et-btn-group"><button class="et-btn-action" data-type="showCodes">'+_x('Tickets', 'label', 'event-tickets-with-ticket-scanner')+'</button><button class="et-btn-action" data-type="edit">'+_x('Edit', 'label', 'event-tickets-with-ticket-scanner')+'</button></div><div class="et-btn-group et-btn-group--danger"><button class="et-btn-action et-btn-action--danger" data-type="deleteAllTickets">'+_x('Delete All Tickets', 'label', 'event-tickets-with-ticket-scanner')+'</button><button class="et-btn-action et-btn-action--danger" data-type="delete">'+_x('Delete', 'label', 'event-tickets-with-ticket-scanner')+'</button></div>';
		                		}
		                	}
		    			]
					});
					tabelle_liste.css("width", "100%");
					table.on('click', 'button[data-type="showCodes"]', e=>{
						let data = tabelle_liste_datatable.row( $(e.target).parents('tr') ).data();
		        		tabelle_codes_datatable.search("LIST:"+data.id).draw();
					});
					table.on('click', 'button[data-type="edit"]', e=>{
		        		let data = tabelle_liste_datatable.row( $(e.target).parents('tr') ).data();
		        		__showMaskList(data);
					});
					table.on('click', 'button[data-type="delete"]', e=>{
		        		let data = tabelle_liste_datatable.row( $(e.target).parents('tr') ).data();
						let content = $('<div>');
						content.append('<p>' + __('Are you sure, you want to delete this list?', 'event-tickets-with-ticket-scanner') + '</p>');
						content.append('<p><b>' + data.name + '</b></p>');
						content.append('<p>' + __('No ticket will be deleted. Just the list.', 'event-tickets-with-ticket-scanner') + '</p>');
						content.append('<hr style="margin:15px 0;">');
						let checkboxId = 'delete-list-check-products-' + data.id;
						let checkboxWrapper = $('<label for="' + checkboxId + '" style="display:flex;align-items:center;gap:8px;cursor:pointer;">');
						let checkbox = $('<input type="checkbox" id="' + checkboxId + '" checked>');
						checkboxWrapper.append(checkbox);
						checkboxWrapper.append(__('Check if list is used by products', 'event-tickets-with-ticket-scanner'));
						content.append(checkboxWrapper);
						let ticketCheckboxId = 'delete-list-check-tickets-' + data.id;
						let ticketCheckboxWrapper = $('<label for="' + ticketCheckboxId + '" style="display:flex;align-items:center;gap:8px;cursor:pointer;">');
						let ticketCheckbox = $('<input type="checkbox" id="' + ticketCheckboxId + '" checked>');
						ticketCheckboxWrapper.append(ticketCheckbox);
						ticketCheckboxWrapper.append(__('Block if list still contains tickets', 'event-tickets-with-ticket-scanner'));
						content.append(ticketCheckboxWrapper);

		        		LAYOUT.renderYesNo(_x('Do you want to delete?', 'title', 'event-tickets-with-ticket-scanner'), content, ()=>{
		        			let _data = {
								'id': data.id,
								'skip_product_check': !checkbox.is(':checked'),
								'skip_ticket_check': !ticketCheckbox.is(':checked')
								};
		        			_makePost('removeList', _data, result=>{
		        			if (result && result.error === 'list_has_tickets' && result.ticket_count) {
		        			let ticketErrorContent = $('<div>');
		        			ticketErrorContent.append('<p style="color:#b32d2e;font-weight:bold;">' + sprintf(__('This list still contains %d tickets!', 'event-tickets-with-ticket-scanner'), result.ticket_count) + '</p>');
		        			ticketErrorContent.append('<p>' + __('Deleting the list would leave these tickets without a list — their QR code, PDF and scanner checks can break. Delete the tickets first, or move them to another list. To delete anyway, uncheck "Block if list still contains tickets" in the delete dialog.', 'event-tickets-with-ticket-scanner') + '</p>');
		        			LAYOUT.renderInfoBox(__('Cannot delete list', 'event-tickets-with-ticket-scanner'), ticketErrorContent);
		        			} else if (result && result.error === 'list_in_use' && result.products) {
									let errorContent = $('<div>');
									errorContent.append('<p style="color:#b32d2e;font-weight:bold;">' + __('This list is still assigned to products:', 'event-tickets-with-ticket-scanner') + '</p>');
									let productList = $('<ul style="margin:10px 0;padding-left:20px;">');
									result.products.forEach(function(product) {
										let li = $('<li style="margin:5px 0;">');
										if (product.edit_url) {
											li.append('<a href="' + product.edit_url + '" target="_blank">' + product.name + '</a> (ID: ' + product.id + ')');
										} else {
											li.append(product.name + ' (ID: ' + product.id + ')');
										}
										productList.append(li);
									});
									errorContent.append(productList);
									errorContent.append('<p>' + __('Please reassign these products first, or uncheck the product check option.', 'event-tickets-with-ticket-scanner') + '</p>');
									LAYOUT.renderInfoBox(__('Cannot delete list', 'event-tickets-with-ticket-scanner'), errorContent);
								} else {
									__renderTabelleListen();
									tabelle_codes_datatable.ajax.reload();
								}
							});
		        		});
					});
				table.on('click', 'button[data-type="deleteAllTickets"]', e=>{
					let data = tabelle_liste_datatable.row( $(e.target).parents('tr') ).data();
					LAYOUT.renderYesNo(
						_x('Delete all tickets?', 'title', 'event-tickets-with-ticket-scanner'),
						sprintf(__('Are you sure you want to delete ALL tickets from the list "%s"?', 'event-tickets-with-ticket-scanner'), '<b>'+data.name+'</b>') + '<br><br><span style="color:#b32d2e;">' + __('This action cannot be undone!', 'event-tickets-with-ticket-scanner') + '</span>',
						()=>{
							let content = $('<div>');
							content.append('<p>' + __('To confirm deletion, type DELETE in the field below:', 'event-tickets-with-ticket-scanner') + '</p>');
							let confirmInput = $('<input type="text" style="width:100%;" placeholder="DELETE">');
							content.append(confirmInput);
							LAYOUT.renderYesNo(
								_x('Final confirmation', 'title', 'event-tickets-with-ticket-scanner'),
								content,
								()=>{
									if (confirmInput.val().trim().toUpperCase() !== 'DELETE') {
										alert(__('You must type DELETE to confirm.', 'event-tickets-with-ticket-scanner'));
										return;
									}
									let btn = $(e.target);
									btn.prop('disabled', true).text(__('Deleting...', 'event-tickets-with-ticket-scanner'));

									// The server deletes one batch per request, so we keep asking until
									// the list is empty. That keeps every single request small.
									let bar = $('<progress value="0" max="1" style="width:120px;vertical-align:middle;">');
									let barLabel = $('<span style="margin-left:8px;">');
									let barWrap = $('<span style="margin-left:8px;">').append(bar).append(barLabel);
									btn.after(barWrap);

									let done = 0;
									let total = 0;
									let restoreButton = ()=>{
										barWrap.remove();
										btn.prop('disabled', false).text(_x('Delete All Tickets', 'label', 'event-tickets-with-ticket-scanner'));
										tabelle_codes_datatable.ajax.reload();
									};
									let finish = ()=>{
										restoreButton();
										alert(sprintf(__('%d tickets have been deleted.', 'event-tickets-with-ticket-scanner'), done));
									};
									let deleteNextBatch = ()=>{
										_makePost('removeAllCodesFromList', {'list_id': data.id}, result=>{
											if (!result || result.deleted === undefined) return finish();
											done += result.deleted;
											if (total === 0) total = done + result.remaining;
											bar.attr('max', total).attr('value', done);
											barLabel.text(sprintf(/* translators: 1: deleted tickets, 2: total tickets */__('%1$d of %2$d', 'event-tickets-with-ticket-scanner'), done, total));
											// stop when nothing is left, or when a batch could not delete anything
											if (result.remaining > 0 && result.deleted > 0) {
												setTimeout(deleteNextBatch, 250); // let the server breathe
											} else {
												finish();
											}
										}, response=>{
											// keep the plugin's usual error dialog, but do not leave the button stuck
											restoreButton();
											LAYOUT.renderFatalError(response && response.data);
										});
									};
									deleteNextBatch();
								}
							);
						}
					);
				});
			}); // end of loading lists
		} // __renderTabelleListen
			tabelle_codes.css("width", "100%");

			STATE = 'admin';
			DIV.html(_getSpinnerHTML());
			getOptionsFromServer(optionData=>{
				DIV.html('');
				DIV.append(this.renderMainBody());

				let btn_liste_empty = $('<button/>').addClass("button-secondary").html(__('Empty table', 'event-tickets-with-ticket-scanner')).on("click", ()=>{
					LAYOUT.renderYesNo(__('Empty table', 'event-tickets-with-ticket-scanner'), sprintf(/* translators: %s: title list of tickets */__('Do you want to empty the "%s" table? All data will be lost. No ticket will be deleted. Just the lists.', 'event-tickets-with-ticket-scanner'), _x('List of tickets', 'title', 'event-tickets-with-ticket-scanner')), ()=>{
						LAYOUT.renderYesNo(__('Empty table - last chance', 'event-tickets-with-ticket-scanner'), sprintf(/* translators: %s: title list of tickets */__('Are you sure? You will not be able to restore the data, except you have a backup of your database. All data will be lost. No ticket will be deleted. Just the lists.', 'event-tickets-with-ticket-scanner'), _x('List of tickets', 'title', 'event-tickets-with-ticket-scanner')), ()=>{
							_makeGet('emptyTableLists', null, ()=>{
								tabelle_codes_datatable.ajax.reload();
								__renderTabelleListen();
							});
						});
					});
				});
				let btn_liste_new = $('<button/>').addClass("button-primary").html(_x('Add', 'label', 'event-tickets-with-ticket-scanner')).on("click", ()=>{
					__showMaskList(null);
				});
				let grp_liste_danger = $('<div class="et-btn-group et-btn-group--danger"/>').append(btn_liste_empty);
				let lbl_liste_desc = $('<span class="et-toolbar-desc"/>').html(__("Organize your tickets in lists. You can assign tickets to a list.", 'event-tickets-with-ticket-scanner'));
				this.div_liste.html($('<div class="et-toolbar"/>').css('margin-bottom','10px').append(lbl_liste_desc).append(grp_liste_danger).append(isPremium()?'':$('<span class="et-toolbar-hint"/>').html(' '+sprintf(/* translators: 1: max possible lists amount 2: link to premium */__('Max. %1$d list. Unlimited with %2$s', 'event-tickets-with-ticket-scanner'), myAjax._max.lists, getLabelPremiumOnly())+' ')).append(btn_liste_new));
				this.div_liste.append(tplace);

				__renderTabelleListen();

				let additionalColumn_counter_before_created_field = 0;
				let additionalColumn = {customerName:'',customerCompany:'',redeemAmount:'',confirmedCount:'',orderItemFields:''};
				if (_getOptions_isActivatedByKey('displayAdminAreaColumnConfirmedCount')) {
					additionalColumn.confirmedCount = '<th>'+_x('Confirmed Count', 'label', 'event-tickets-with-ticket-scanner')+'</th>';
				}
				if (_getOptions_isActivatedByKey('displayAdminAreaColumnBillingName')) {
					additionalColumn.customerName = '<th>'+_x('Customer', 'label', 'event-tickets-with-ticket-scanner')+'</th>';
					additionalColumn_counter_before_created_field++;
				}
				if (_getOptions_isActivatedByKey('displayAdminAreaColumnBillingCompany')) {
					additionalColumn.customerCompany = '<th>'+_x('Company', 'label', 'event-tickets-with-ticket-scanner')+'</th>';
					additionalColumn_counter_before_created_field++;
				}
				if (_getOptions_isActivatedByKey('displayAdminAreaColumnRedeemedInfo')) {
					additionalColumn.redeemAmount = '<th>'+_x('Redeem Amount', 'label', 'event-tickets-with-ticket-scanner')+'</th>';
				}
				if (_getOptions_isActivatedByKey('displayAdminAreaColumnOrderItemFields')) {
					additionalColumn.orderItemFields = '<th align="left">'+_x('Order line details', 'label', 'event-tickets-with-ticket-scanner')+'</th>';
				}

				tabelle_codes.html('<thead><tr><th style="text-align:left;padding-left:10px;"><input type="checkbox" data-id="checkAll"></th><th>&nbsp;</th><th align="left">'
					+_x('Ticket', 'label', 'event-tickets-with-ticket-scanner')+'</th>'+additionalColumn.customerName+additionalColumn.customerCompany+'<th align="left">'
					+_x('List', 'label', 'event-tickets-with-ticket-scanner')+'</th><th align="left">'
					+_x('Created', 'label', 'event-tickets-with-ticket-scanner')+'</th>'+additionalColumn.confirmedCount+'<th align="left">'
					+_x('Redeemed', 'label', 'event-tickets-with-ticket-scanner')+'</th>'+additionalColumn.redeemAmount+'<th>'
					+_x('OrderId', 'label', 'event-tickets-with-ticket-scanner')+'</th>'+additionalColumn.orderItemFields+'<th>CVV</th><th>'
					+_x('Status', 'label', 'event-tickets-with-ticket-scanner')+'</th><th ></th></tr></thead><tfoot><th colspan="10" style="text-align:left;font-weight:normal;padding-left:0;padding-bottom:0;"></th></tfoot>');
				tabelle_codes.find('input[data-id="checkAll"]').on('click', (e)=> {
					let isChecked = $(e.currentTarget).prop('checked');
					let found = false;
					tabelle_codes.find('input[data-type="select-checkbox"]').each((i,v)=>{
						$(v).prop('checked', isChecked);
						found = true;
					});
					if (isChecked && found) {
						//drop_codes_bulk.prop("disabled", false);
					} else {
						//drop_codes_bulk.prop("disabled", true);
					}
				});
				// ── (3.5.0 R2, plan Kernidee 5) manual RSVP registration ──
				// The organizer adds a guest by hand: same completion engine
				// as the public form (real tickets + order + rsvps row, no
				// payment leg), optionally with the confirmation mail. When
				// the mail is suppressed the result dialog hands out the
				// one-time cancellation link for the guest.
				function __rsvpAddDialog() {
					let dlg = $('<div class="et-rsvp-admin"/>');
					let rowL = $('<div style="display:flex;gap:8px;align-items:center;margin-bottom:8px;"/>').appendTo(dlg);
					rowL.append($('<label/>').text(_x('Event (registration mode)', 'label', 'event-tickets-with-ticket-scanner')));
					let sel = $('<select class="et-rsvp-admin__list"/>').appendTo(rowL);
					(DATA_LISTS || []).forEach(l=>{
						sel.append($('<option/>').val(l.id).text(l.name));
					});
					let typeWrap = $('<div class="et-rsvp-admin__types" style="margin-bottom:8px;"/>').appendTo(dlg);
					let rowN = $('<div style="display:flex;gap:8px;align-items:center;margin-bottom:8px;"/>').appendTo(dlg);
					$('<input type="text" class="et-rsvp-admin__name" placeholder="'+_x('Name of the registrant', 'label', 'event-tickets-with-ticket-scanner')+'" style="flex:1;">').appendTo(rowN);
					let rowE = $('<div style="display:flex;gap:8px;align-items:center;margin-bottom:8px;"/>').appendTo(dlg);
					$('<input type="email" class="et-rsvp-admin__email" placeholder="'+_x('Email address of the registrant', 'label', 'event-tickets-with-ticket-scanner')+'" style="flex:1;">').appendTo(rowE);
					let rowM = $('<div style="display:flex;gap:8px;align-items:center;margin-bottom:4px;"/>').appendTo(dlg);
					$('<input type="checkbox" class="et-rsvp-admin__sendmail" checked>').appendTo(rowM);
					rowM.append($('<label/>').text(_x('Send the confirmation mail with tickets and cancellation link', 'label', 'event-tickets-with-ticket-scanner')));
					let __renderTypes = prods => {
						typeWrap.empty();
						if (!prods || prods.length == 0) {
							typeWrap.append($('<div/>').text(_x('No registration types (ticket products) for this event.', 'label', 'event-tickets-with-ticket-scanner')));
							return;
						}
						prods.forEach(p=>{
							let row = $('<div class="et-rsvp-admin__type" style="display:flex;gap:8px;align-items:center;margin-bottom:4px;"/>').appendTo(typeWrap);
							$('<span style="flex:1;"/>').text(p.name).appendTo(row);
							// RSVP contract: max 10 places per type (the server re-validates)
							$('<input type="number" class="et-rsvp-admin__qty" min="0" max="10" value="0" data-product-id="'+parseInt(p.id, 10)+'" style="width:64px;text-align:center;" aria-label="'+_x('Places', 'label', 'event-tickets-with-ticket-scanner')+'">').appendTo(row);
						});
					};
					let __loadTypes = lid => {
						if (!lid) { __renderTypes([]); return; }
						typeWrap.empty().append(_getSpinnerHTML());
						_makePost('getTicketProducts', {list_id: lid, aktiv: 1}, ret=>{
							__renderTypes((ret && ret.products) || []);
						}, ()=>{
							__renderTypes([]);
						});
					};
					sel.on('change', ()=>{ __loadTypes(parseInt(sel.val(), 10)); });
					__loadTypes(parseInt(sel.val(), 10));
					dlg.dialog({
						modal: true,
						width: 480,
						title: _x('Add RSVP registration', 'label', 'event-tickets-with-ticket-scanner'),
						buttons: [
							{text: _x('Add registration', 'label', 'event-tickets-with-ticket-scanner'), click: function(){
								let listId = parseInt(sel.val(), 10);
								let name = $.trim(dlg.find('.et-rsvp-admin__name').val() || '');
								let email = $.trim(dlg.find('.et-rsvp-admin__email').val() || '');
								let qty = {};
								dlg.find('.et-rsvp-admin__qty').each(function(){
									let q = parseInt($(this).val(), 10) || 0;
									if (q > 0) qty[$(this).data('product-id')] = q;
								});
								// client gate; the server re-validates the whole RSVP contract
								if (!listId || name === '' || email === '' || Object.keys(qty).length == 0) return;
								let payload = {
									list_id: listId,
									name: name,
									email: email,
									qty: qty,
									send_mail: dlg.find('.et-rsvp-admin__sendmail').is(':checked') ? 1 : 0
								};
								_makePost('addRsvp', payload, (ret)=>{
									let res = $('<div/>');
									res.append($('<p/>').text(_x('Registration stored.', 'label', 'event-tickets-with-ticket-scanner')+' #'+ret.order_id+' — '+ret.tickets+' '+_n('ticket', 'tickets', ret.tickets, 'event-tickets-with-ticket-scanner')+' '+_x('issued', 'label', 'event-tickets-with-ticket-scanner')));
									if (ret.msg) res.append($('<p/>').text(ret.msg));
									if (ret.cancel_url) {
										// mail suppressed: the one-time cancel link is the
										// operator's handout for the guest (same token the
										// mail would carry)
										res.append($('<p/>').append($('<a/>').attr('href', ret.cancel_url).attr('target', '_blank').attr('rel', 'noopener').text(_x('Cancellation link for the guest (one-time)', 'label', 'event-tickets-with-ticket-scanner'))));
									}
									res.dialog({modal:true, width:520, title:_x('RSVP registration added', 'label', 'event-tickets-with-ticket-scanner'),
										buttons:[{text:_x('Close', 'label', 'event-tickets-with-ticket-scanner'), click:function(){ closeDialog(this); }}]});
									if (tabelle_codes_datatable) tabelle_codes_datatable.ajax.reload(null, false);
								});
								closeDialog(this);
							}},
							{text: _x('Close', 'label', 'event-tickets-with-ticket-scanner'), click: function(){ closeDialog(this); }}
						]
					});
				}
				let btn_codes_new = $('<button/>').addClass("button-primary").html(_x('Add', 'label', 'event-tickets-with-ticket-scanner')).on("click", ()=>{
					if (tabelle_liste_datatable.page.info().recordsTotal === 0) {
						alert(__("You need to create a ticket list first before you can add tickets.", 'event-tickets-with-ticket-scanner'));
					} else {
						if (!isPremium() && tabelle_codes_datatable.page.info().recordsTotal > myAjax._max.codes_total) {
							alert(__("You reached maximum amount of tickets. You need to delete tickets before you can add more new tickets or buy the premium version to have unlimited tickets.", 'event-tickets-with-ticket-scanner'));
						} else {
							LAYOUT.renderAddCodes();
						}
					}
				});
				let btn_codes_empty = $('<button/>').addClass("button-secondary").html(__('Empty table', 'event-tickets-with-ticket-scanner')).on("click", ()=>{
					LAYOUT.renderYesNo(__('Empty table', 'event-tickets-with-ticket-scanner'), sprintf(/* translators: %s: name of ticket table */__('Do you want to empty the "%s" table? All data will be lost.', 'event-tickets-with-ticket-scanner'), _x("Event Tickets", 'title', 'event-tickets-with-ticket-scanner')), ()=>{
						LAYOUT.renderYesNo(__('Empty table - last chance', 'event-tickets-with-ticket-scanner'), sprintf(/* translators: %s: name of ticket table */__('Are you sure? You will not be able to restore the data, except you have a backup of your database. All data will be lost.', 'event-tickets-with-ticket-scanner'), _x("Event Tickets", 'title', 'event-tickets-with-ticket-scanner')), ()=>{
							_makeGet('emptyTableCodes', null, ()=>{
								tabelle_codes_datatable.ajax.reload();
							});
						});
					});
				});
				let btn_codes_reload = $('<button/>').addClass("button-secondary").html(__('Refresh table', 'event-tickets-with-ticket-scanner')).on("click", ()=>{
					LAYOUT.renderSpinnerShow();
					tabelle_codes_datatable.ajax.reload();
					window.setTimeout(()=>{LAYOUT.renderSpinnerHide();}, 1500);
				});
				let btn_codes_export = $('<button/>').addClass("button-secondary").html(_x('Export tickets', 'label', 'event-tickets-with-ticket-scanner')).on("click", ()=>{
					//let url = _requestURL('exportTableCodes', null);
					//window.open(url, "_blank");
					//console.log(tabelle_codes_datatable.page.info());
					__showMaskExport(tabelle_codes_datatable.page.info().recordsTotal);
				});
				// (3.5.0 R2, plan Kernidee 5) manual RSVP registration entry —
				// the same completion engine as the public form, minus the
				// public guards (see __rsvpAddDialog above)
				let btn_codes_add_rsvp = $('<button/>').addClass("button-secondary").html(_x('Add RSVP registration', 'label', 'event-tickets-with-ticket-scanner')).on("click", ()=>{
					__rsvpAddDialog();
				});
				let drop_codes_bulk = $('<select data-id="bulk-code-action" />')
					.html('<option value="">'+_x('Bulk Action', 'option value', 'event-tickets-with-ticket-scanner')+'</option>');
					//.append('<option value="delete">'+_x('Delete', 'label', 'event-tickets-with-ticket-scanner')+'</option>');
				for (var key in BulkActions.codes) {
					let entry = BulkActions.codes[key];
					drop_codes_bulk.append('<option value="'+key+'">'+entry.label+'</option>');
				}
				drop_codes_bulk.on('change', ()=>{
					let val = drop_codes_bulk.val();
					if (val !== "") {
						let selectedElems = [];
						tabelle_codes.find('input[data-type="select-checkbox"]').each((i,v)=>{
							if ($(v).prop("checked")) selectedElems.push(v);
						});
						if (selectedElems.length) {
							let fkt = null;
							if (typeof BulkActions.codes[val] == "function") {
								fkt = BulkActions.codes[val];
							} else {
								fkt = BulkActions.codes[val].fkt;
							}
							fkt && fkt(selectedElems, tabelle_codes_datatable);
						} else {
							LAYOUT.renderInfoBox(_x('Bulk Action', 'title', 'event-tickets-with-ticket-scanner'), __('Please select at least one ticket first.', 'event-tickets-with-ticket-scanner'));
						}
					}
					drop_codes_bulk.val('');
				});
				let drop_search = $('<select data-id="filter_type" />');
				drop_search.append('<option value="">'+_x('Default search filter', 'option value', 'event-tickets-with-ticket-scanner')+'</option>');
				drop_search.append('<option value="LIST:">'+_x('Filter for list id', 'option value', 'event-tickets-with-ticket-scanner')+'</option>');
				drop_search.append('<option value="ORDERID:">'+_x('Filter for order id', 'option value', 'event-tickets-with-ticket-scanner')+'</option>');
				drop_search.append('<option value="CVV:">'+_x('Filter for cvv value', 'option value', 'event-tickets-with-ticket-scanner')+'</option>');
				drop_search.append('<option value="STATUS:">'+_x('Filter for status (1:active, 0:inactive, 2:stolen)', 'option value', 'event-tickets-with-ticket-scanner')+'</option>');
				drop_search.append('<option value="REDEEMED:">'+_x('Filter for redeemed status (0:not redeemed yet, 1:redeemed)', 'option value', 'event-tickets-with-ticket-scanner')+'</option>');
				drop_search.append('<option value="USERID:">'+_x('Filter for registered user id', 'option value', 'event-tickets-with-ticket-scanner')+'</option>');
				drop_search.append('<option value="CUSTOMER:">'+_x('Filter for customer name in billing first and last name', 'option value', 'event-tickets-with-ticket-scanner')+'</option>');
				drop_search.append('<option value="PRODUCTID:">'+_x('Filter for product id', 'option value', 'event-tickets-with-ticket-scanner')+'</option>');
			drop_search.append('<option value="AUTHTOKEN:">'+_x('Filter for scanner (authtoken id, see ticket scanners)', 'option value', 'event-tickets-with-ticket-scanner')+'</option>');
				drop_search.append('<option value="DAYPERTICKET:">'+_x('Filter for chosen date (enter YYYY-MM-DD)', 'option value', 'event-tickets-with-ticket-scanner')+'</option>');
				// (3.5.0 R2, plan Kernidee 5) RSVP registrations of the ticket
				// overview: 1 registered (all live RSVP tickets), 2 came
				// (redeemed), 3 not came (redeem still open)
				drop_search.append('<option value="RSVP:">'+_x('Filter for RSVP registrations (1: registered, 2: came, 3: not came)', 'option value', 'event-tickets-with-ticket-scanner')+'</option>');
				drop_search.on("change", e=>{
					let old_search = tabelle_codes_datatable.search().trim();
					let search = drop_search.val();
					if (old_search && old_search.length > 0) {
						search = old_search + " & " + search;
					}
					tabelle_codes_datatable.search(search);
				});
				let grp_codes_util = $('<div class="et-btn-group"/>').append(btn_codes_reload).append(btn_codes_add_rsvp).append(btn_codes_export);
				let grp_codes_danger = $('<div class="et-btn-group et-btn-group--danger"/>').append(btn_codes_empty);
				this.div_codes
					.html($('<div class="et-toolbar"/>').css('margin-bottom','10px')
					.append(drop_codes_bulk)
					.append(drop_search)
					.append(grp_codes_util)
					.append(grp_codes_danger)
					.append(isPremium()?'':$('<span class="et-toolbar-hint"/>').html(' '+sprintf(/* translators: 1: max amount tickets 2: premium link */__('Max. %1$d tickets. Unlimited with %2$s', 'event-tickets-with-ticket-scanner'), myAjax._max.codes_total, getLabelPremiumOnly())+' ')).append(btn_codes_new));
				this.div_codes.append(tabelle_codes);

				let table_columns = [
					{"data":null,"orderable":false,"defaultContent":'', "render":function (data, type, row) {
						return '<input type="checkbox" data-type="select-checkbox" data-key="'+data.id+'" data-code="'+data.code+'">';
					}},
					{"data":null,"className":'details-control',"orderable":false,"defaultContent":''},
					{"data":"code_display", "orderable":true, "render":(data,type,row)=>{
						return destroy_tags(data);
					}},
					{"data":"list_name", "orderable":true, "render":(data,type,row)=>{
						return destroy_tags(data);
					}},
					{"data":"time", "className":"dt-center", "orderable":true,
						"render":function (data, type, row) {
							return '<span style="display:none;">'+data+'</span>'+DateFormatStringToDateTimeText(data);
						}
					},
					{"data":"redeemed", "orderable":true, "className":"dt-center", "render":function(data, type, row) {
						if (data == 1) {
							return 'yes';
						} else {
							return '';
						}
					}},
					{"data":"order_id", "className":"dt-right", "orderable":true},
					{"data":null, "orderable":false, "className":"dt-center", "render":function(data, type, row){
						return data.cvv === "" ? "" : '****';
					}},
					{"data":null, "orderable":true, "className":"dt-center", "render":function(data, type, row){
						// Status wird als Pill gerendert (et-pill--<state> in styles_backend.css).
						// State-Logik bleibt hier im Caller (render-Funktion), HTML-Generierung
						// liegt im Helper `_buildStatusPill`. SRP: keine Inline-Styles mehr.
						let _stat = '';
						if (data.meta != "") {
							let metaObj = JSON.parse(data.meta);
							if (typeof metaObj['used'] !== "undefined") {
								if (metaObj.used.reg_request !== "") _stat = '/used';
							}
						}
						let state, label;
						if (data.aktiv === "2") {
							state = 'stolen';
							label = _x('stolen', 'label', 'event-tickets-with-ticket-scanner');
						} else if (data.aktiv === "1") {
							// active or used - same state colouring, different label
							state = _stat ? 'used' : 'active';
							label = _stat ? __('used', 'event-tickets-with-ticket-scanner') : __('active', 'event-tickets-with-ticket-scanner');
						} else {
							state = 'inactive';
							label = _x('is inactiv', 'label', 'event-tickets-with-ticket-scanner');
						}
						return _buildStatusPill(state, label);
					}},
					{"data":null,"orderable":false,"defaultContent":'',"className":"buttons dt-right dt-nowrap","width":"120px",
						"render": function ( data, type, row ) {
							return '<div class="et-btn-group"><button class="et-btn-action" data-type="edit">'+_x('Edit', 'label', 'event-tickets-with-ticket-scanner')+'</button></div><div class="et-btn-group et-btn-group--danger"><button class="et-btn-action et-btn-action--danger" data-type="delete">'+_x('Delete', 'label', 'event-tickets-with-ticket-scanner')+'</button></div>';
						}
					}
				];
				let addition_column_offset = 0;
				if (_getOptions_isActivatedByKey('displayAdminAreaColumnBillingName')) {
					addition_column_offset++;
					table_columns.splice(3, 0, {
						"data":"_customer_name","orderable":false,
            "render": function (data, type, row) { return escapeHtml(data); }
					});
				}
				if (_getOptions_isActivatedByKey('displayAdminAreaColumnBillingCompany')) {
					addition_column_offset++;
					table_columns.splice(3, 0, {
						"data":"_customer_company","orderable":false,
            "render": function (data, type, row) { return escapeHtml(data); }
					});
				}
				if (_getOptions_isActivatedByKey('displayAdminAreaColumnConfirmedCount')) {
					addition_column_offset++;
					table_columns.splice(4+addition_column_offset, 0, {
						"data":null,"orderable":false,"defaultContent":'',"className":"dt-center",
						"render":function(data,type,row) {
							let ret = 0;
							let metaObj = getCodeObjectMeta(data);
							if(!metaObj) return ret;
							if (typeof metaObj.confirmedCount != "undefined") {
								ret = metaObj.confirmedCount;
							}
							return ret;
						}
					});
				}
				if (_getOptions_isActivatedByKey('displayAdminAreaColumnRedeemedInfo')) {
					addition_column_offset++;
					table_columns.splice(5+addition_column_offset, 0, {
						"data":null,"orderable":false,"defaultContent":'',"className":"dt-center",
						"render":function(data,type,row) {
							let ret = '';
							if (row._max_redeem_amount > 0) {
								ret = row._redeemed_counter+'/'+row._max_redeem_amount;
							} else {
								ret = row._redeemed_counter+'/unlimited';
							}
							return ret;
						}
					});
				}

				if (_getOptions_isActivatedByKey('displayAdminAreaColumnOrderItemFields')) {
					// Direkt hinter die Bestellnummer - die Felder gehoeren zur Bestellposition
					table_columns.splice(7+addition_column_offset, 0, {
						"data":"_order_item_fields","orderable":false,"defaultContent":'',
						"render":function(data,type,row) {
							if (!data) return '';
							let text = destroy_tags(data);
							let short = text.length > 60 ? text.substring(0, 60)+'…' : text;
							return '<span title="'+text.replace(/"/g, '&quot;')+'">'+short+'</span>';
						}
					});
				}

				tabelle_codes_datatable = $(this.div_codes).find('#'+id_codes).DataTable({
					"language": {
						emptyTable: '<div style="text-align:left;"><b>'+__('You have no tickets yet.', 'event-tickets-with-ticket-scanner')+'</b>'
							+ '<p>Tickets (number) can be added by two ways.</p>'
							+ '<ol>'
							+ '<li>Automatically with each sale of a ticket product.<br>Please configure a woocommerce product to be a ticket product - recommended<br><a href="https://vollstart.com/event-tickets-quick-start-video" target="_blank">Check out the quick start video</a></li>'
							+ '<li>' + __('Or add ticket numbers to a ticket list yourself - with the "Add" button above. Useful for printed cards you hand out at the door.', 'event-tickets-with-ticket-scanner') + '</li></ol>'
							+ '</div>'
					},
					"responsive": true,
					"search": {
						"search": typeof PARAS.code !== "undefined" ? encodeURIComponent(PARAS.code.trim()) : ''
					},
					footerCallback: function(row, data, start, end, display) {
						let data_anser = tabelle_codes_datatable.ajax.json();
						let text = sprintf(/* translators: 1: amount tickets 2: total amount tickets */__('Redeemed tickets: %1$d (filtered) of %2$d (total redeemed tickets)', 'event-tickets-with-ticket-scanner'), data_anser.redeemedRecordsFiltered, data_anser.redeemedRecordsTotal);
						var api = this.api();
						$(api.column(1).footer()).html(text);
						//$(api.tables().footer()).html(text);
					},
					"processing": true,
	    			"serverSide": true,
	    			"stateSave": false,
					"ajax": {
						"url": _requestURL('getCodes'),
						"type": 'GET'
					},
	    			"order": [[ 4 + additionalColumn_counter_before_created_field, "desc" ]],
	    			"columns": table_columns,
					"initComplete": function () {
						LAYOUT.renderSpinnerHide();
					},
					"autowidth":true
				});
				tabelle_codes.on('click', 'button[data-type="edit"]', function (e) {
	        		let data = tabelle_codes_datatable.row( $(this).parents('tr') ).data();
	        		__showMaskCode(data);
				});
				tabelle_codes.on('click', 'button[data-type="delete"]', function (e) {
	        		let data = tabelle_codes_datatable.row( $(this).parents('tr') ).data();
	        		LAYOUT.renderYesNo(_x('Do you want to delete?', 'title', 'event-tickets-with-ticket-scanner'), __('Are you sure, you want to delete this ticket?', 'event-tickets-with-ticket-scanner')+'<br><br><b>'+data.code+'</b>', ()=>{
	        			let _data = {'id':data.id};
	        			_makePost('removeCode', _data, result=>{
							tabelle_codes_datatable.ajax.reload();
						});
	        		});
				});
	    		$('#'+id_codes+' tbody').on('click', 'td.details-control', function () {
	    			function ___format(d) {
	    				let metaObj = [];
	    				if (d.meta) {
	    					metaObj = JSON.parse(d.meta);
    					}
	    				let div = $('<div/>');

						// hole das aktuelle Metaobj
						function __getData(_codeObj) {
							div.html(_getSpinnerHTML());
							_makeGet('getMetaOfCode',{'code':d.code}, dataMeta=>{
								if (_codeObj) { // um eine Aktualisierung in das codeObj aufzunehmen
									_codeObj.meta = JSON.stringify(dataMeta);
									updateCodeObject(d, _codeObj);
									metaObj = getCodeObjectMeta(d);
								}

								div.html("");
								d.meta = JSON.stringify(dataMeta);
								d.metaObj = dataMeta;

								let btn_grp = $('<div/>').addClass("btn-group").appendTo(div);
								$('<button>').html(_x('Display QR with ticket number', 'label', 'event-tickets-with-ticket-scanner')).appendTo(btn_grp).on("click", e=>{
									let id = 'qrcode_'+d.code+'_'+time();
									let content = _x('This QR image contains', 'label', 'event-tickets-with-ticket-scanner')+':<br><b>'+d.code+'</b><br><br><div id="'+id+'" style="text-align:center;"></div><script>jQuery("#'+id+'").qrcode("'+d.code+'");</script>';
									LAYOUT.renderInfoBox(_x('QR with ticket number', 'title', 'event-tickets-with-ticket-scanner'), content);
								});
								if (d.metaObj.wc_ticket.is_ticket && typeof d.metaObj.wc_ticket._public_ticket_id !== "undefined" && d.metaObj.wc_ticket._public_ticket_id != "") {
									$('<button>').html(_x('Display QR with PUBLIC ticket number', 'label', 'event-tickets-with-ticket-scanner')).appendTo(btn_grp).on("click", e=>{
										let id = 'qrcode_'+d.code+'_'+time();
										let content = _x('This QR image contains', 'label', 'event-tickets-with-ticket-scanner')+':<br><b>'+d.metaObj.wc_ticket._public_ticket_id+'</b><br>'+_x('Can be used with the ticket scanner', 'label', 'event-tickets-with-ticket-scanner')+'<br><br><div id="'+id+'" style="text-align:center;"></div><script>jQuery("#'+id+'").qrcode("'+d.metaObj.wc_ticket._public_ticket_id+'");</script>';
										LAYOUT.renderInfoBox(_x('QR with ticket number', 'title', 'event-tickets-with-ticket-scanner'), content);
									});
								}
								if (d.metaObj.wc_ticket.is_ticket && typeof d.metaObj.wc_ticket._qr_content !== "undefined" && d.metaObj.wc_ticket._qr_content != "") {
									$('<button>').html(_x('Display QR with your own QR content', 'label', 'event-tickets-with-ticket-scanner')).appendTo(btn_grp).on("click", e=>{
										let id = 'qrcode_own_'+d.code+'_'+time();
										let content = _x('This QR image contains', 'label', 'event-tickets-with-ticket-scanner')+':<br><b>'+d.metaObj.wc_ticket._qr_content+'</b><br>'+_x('Can be used with the ticket scanner', 'label', 'event-tickets-with-ticket-scanner')+'<br><br><div id="'+id+'" style="text-align:center;"></div><script>jQuery("#'+id+'").qrcode("'+d.metaObj.wc_ticket._qr_content+'");</script>';
										LAYOUT.renderInfoBox(_x('QR with ticket number', 'title', 'event-tickets-with-ticket-scanner'), content);
									});
								}
								if (typeof d.metaObj._QR != "undefined" && typeof d.metaObj._QR.directURL != "undefined" && d.metaObj._QR.directURL != "") {
									$('<button>').html(_x('Display QR with URL', 'label', 'event-tickets-with-ticket-scanner')).appendTo(btn_grp).on("click", e=>{
										let id = 'qrcode_url_'+d.code+'_'+time();
										let qr_content = d.metaObj._QR.directURL;
										let content = _x('This QR image contains', 'label', 'event-tickets-with-ticket-scanner')+':<br><b>'+qr_content+'</b><br><br><div id="'+id+'" style="text-align:center;"></div><script>jQuery("#'+id+'").qrcode("'+qr_content+'");</script>';
										LAYOUT.renderInfoBox(_x('QR with URL and code', 'title', 'event-tickets-with-ticket-scanner'), content);
									});
								}
								div.append('<div/>');

								// male die Inhalte
								div.append('#'+d.id+'<br><b>'+_x('Created', 'label', 'event-tickets-with-ticket-scanner')+':</b> '+DateFormatStringToDateTimeText(d.time)+' ('+d.time+')<br><b>'+__('Ticket number', 'event-tickets-with-ticket-scanner')+':</b> '+d.code+'<br><b>'+__('Ticket display number', 'event-tickets-with-ticket-scanner')+':</b> '+d.code_display+'<br><b>'+_x('Code Verification Value (CVV)', 'label', 'event-tickets-with-ticket-scanner')+':</b> '+(d.cvv == "" ? '-' : d.cvv)+'<br><b>'+__('is active', 'event-tickets-with-ticket-scanner')+':</b> '+(parseInt(d.aktiv,10) === 1?'True':'False'));
								if (d.metaObj && d.metaObj.cvv_attempts && d.metaObj.cvv_attempts.count > 0) {
									var $cvvInfo = $('<div style="margin-top:8px;padding:8px;background:#fff8e1;border-left:3px solid #ffc107;"></div>');
									$cvvInfo.append('<b>' + __('CVV attempts:', 'event-tickets-with-ticket-scanner') + '</b> ' + d.metaObj.cvv_attempts.count + '<br>');
									$cvvInfo.append('<b>' + __('Last attempt:', 'event-tickets-with-ticket-scanner') + '</b> ' + (d.metaObj.cvv_attempts.last_at || '-') + '<br>');
									if (d.metaObj.cvv_attempts.locked) {
										$cvvInfo.append('<b style="color:#d63638">' + __('LOCKED — too many wrong attempts', 'event-tickets-with-ticket-scanner') + '</b><br>');
									}
									var $resetBtn = $('<button type="button" class="button">' + __('Reset CVV attempts', 'event-tickets-with-ticket-scanner') + '</button>');
									$resetBtn.on('click', function() {
										if (!confirm(__('Reset CVV attempt counter and unlock this ticket?', 'event-tickets-with-ticket-scanner'))) return;
										_makePost('resetCVVAttempts', {id: d.id}, function() {
											__getData(null);
										});
									});
									$cvvInfo.append($resetBtn);
									div.append($cvvInfo);
								}
								div.append(_displayCodeDetails(d, metaObj, tabelle_codes_datatable));

								div.append('<h3>'+_x('WooCommerce Order', 'title', 'event-tickets-with-ticket-scanner')+'</h3>');
								if (!_getOptions_Versions_isActivatedByKey("is_wc_available")) {
									div.append($("<div>").css("color", "red").html(__("WooCommerce not found", 'event-tickets-with-ticket-scanner')));
								}
								div.append('<b>'+_x('OrderId', 'label', 'event-tickets-with-ticket-scanner')+':</b> ' + (parseInt(d.order_id) === 0 ? '-' : '#'+d.order_id+' <a target="_blank" href="post.php?post='+d.order_id+'&action=edit">'+_x('Show in WooCommerce Orders', 'label', 'event-tickets-with-ticket-scanner')+'</a>'));
								if (typeof metaObj['woocommerce'] !== "undefined") {
									if (metaObj.woocommerce.order_id !== 0) {
										div.append($("<div>").html('<b>'+_x('Order from', 'label', 'event-tickets-with-ticket-scanner')+':</b> ').append($('<span>').text(DateFormatStringToDateTimeText(metaObj.woocommerce.creation_date)+' ('+metaObj.woocommerce.creation_date+')')));
										if (dataMeta.woocommerce && dataMeta.woocommerce._order_status) {
											div.append($("<div>").html('<b>'+_x('Order Status', 'label', 'event-tickets-with-ticket-scanner')+':</b> ').append($('<span>').text(dataMeta.woocommerce._order_status)));
										}
										if (dataMeta.woocommerce && dataMeta.woocommerce._billing_email) {
											div.append($("<div>").html('<b>'+_x('Billing Email', 'label', 'event-tickets-with-ticket-scanner')+':</b> ').append($('<span>').text(dataMeta.woocommerce._billing_email)));
										}
										div.append($("<div>").html('<b>'+_x('Product Id', 'label', 'event-tickets-with-ticket-scanner')+':</b> ').append($('<span>').html(metaObj.woocommerce.product_id+' <a target="_blank" href="post.php?post='+encodeURIComponent(metaObj.woocommerce.product_id)+'&action=edit">'+_x('Show Product', 'label', 'event-tickets-with-ticket-scanner')+'</a>')));
										if (dataMeta.woocommerce && dataMeta.woocommerce._product_name) {
											div.append($("<div>").html('<b>'+_x('Product', 'label', 'event-tickets-with-ticket-scanner')+':</b> ').append($('<span>').text(dataMeta.woocommerce._product_name)));
										}
										if (dataMeta.woocommerce && dataMeta.woocommerce._variation_attributes) {
											div.append($("<div>").html('<b>'+_x('Variation', 'label', 'event-tickets-with-ticket-scanner')+':</b> ').append($('<span>').text(dataMeta.woocommerce._variation_attributes)));
										}
									}
								}
								if (typeof metaObj.wc_ticket.subs !== "undefined" && metaObj.wc_ticket.subs.length > 0) {
									div.append('<h4>'+__('Related Subscriptions', 'event-tickets-with-ticket-scanner')+'</h4>');
									metaObj.wc_ticket.subs.forEach(sub=>{
										div.append($("<div>").html('<b>'+_x('Subscription Id', 'label', 'event-tickets-with-ticket-scanner')+':</b> ').append($('<span>').html(sub.order_id+' <a target="_blank" href="post.php?post='+encodeURIComponent(sub.order_id)+'&action=edit">'+_x('Show Subscription', 'label', 'event-tickets-with-ticket-scanner')+'</a> ['+DateTime2Text(sub.date)+']')));
									});
								}
								if (parseInt(d.order_id) > 0) {
									div.append($('<div style="margin-top:10px;">').html($('<button>').addClass("button-delete").html(_x('Delete WooCommerce order info for this ticket', 'label', 'event-tickets-with-ticket-scanner')).on("click", ()=>{
										LAYOUT.renderYesNo(_x('Remove order', 'title', 'event-tickets-with-ticket-scanner'), sprintf(/* translators: %s: ticket number */__('Do you really want to remove your order information of this ticket "%s"? This will also remove the ticket number from the order! For the PREMIUM PLUGIN: It will only remove it from the position of the order. If you have in one order more than one item with ticket number, then it will only remove the ticket number(s) from this item on the order. For the BASIC PLUGIN, it will remove all tickets from all items on this order. Click OK to proceed the removal.', 'event-tickets-with-ticket-scanner'), d.code_display), ()=>{
											_makeGet('removeWoocommerceOrderInfoFromCode', {'code':d.code}, _codeObj=>{
												//tabelle_codes_datatable.ajax.reload();
												__getData(_codeObj);
											});
										});
									})));
								}

								div.append('<h4>'+__('WooCommerce ticket sale', 'event-tickets-with-ticket-scanner')+'</h4>');
								div.append(_displayWCETicket(d, tabelle_codes_datatable));

								div.append('<h3>'+__('WooCommerce Purchase Restriction', 'event-tickets-with-ticket-scanner')+'</h3>');
								if (typeof metaObj['wc_rp'] !== "undefined") {
									if (metaObj.wc_rp.order_id !== 0) {
										div.append($("<div>").html('<b>'+_x('Used for Order ID', 'label', 'event-tickets-with-ticket-scanner')+':</b> ').append($('<span>').html('#'+metaObj.wc_rp.order_id+' <a target="_blank" href="post.php?post='+encodeURIComponent(metaObj.wc_rp.order_id)+'&action=edit">'+_x('Open WooCommerce Order', 'label', 'event-tickets-with-ticket-scanner')+'</a>')));
										div.append($("<div>").html('<b>'+_x('Order from', 'label', 'event-tickets-with-ticket-scanner')+':</b> ').append($('<span>').text(metaObj.wc_rp.creation_date)));
										div.append($("<div>").html('<b>'+_x('Product Id', 'label', 'event-tickets-with-ticket-scanner')+'s:</b> ').append($('<span>').html(metaObj.wc_rp.product_id+' <a target="_blank" href="post.php?post='+encodeURIComponent(metaObj.wc_rp.product_id)+'&action=edit">'+_x('Show Product', 'label', 'event-tickets-with-ticket-scanner')+'</a>')));
										div.append($('<div style="margin-top:10px;">').html($('<button>').addClass("button-delete").html(__('Remove purchase ticket information', 'event-tickets-with-ticket-scanner')).on("click", ()=>{
											LAYOUT.renderYesNo(__('Remove purchase ticket information', 'event-tickets-with-ticket-scanner'), sprintf(/* translators: %s: ticket nummer */__('Do you really want to remove the purchase ticket information from the order of this ticket "%s"? This will remove the also the ticket(s) from the order items! This ticket can then be reused for purchases. Click OK to proceed the removal.', 'event-tickets-with-ticket-scanner'), d.code_display), ()=>{
												_makeGet('removeWoocommerceRstrPurchaseInfoFromCode', {'code':d.code}, _codeObj=>{
													//tabelle_codes_datatable.ajax.reload();
													__getData(_codeObj);
												});
											});
										})));
									} else {
										div.append($("<div>").html('<b>'+_x('Used for Order ID', 'label', 'event-tickets-with-ticket-scanner')+':</b> -'));
									}
								}

								div.append('<h3>'+_x('Registered user', 'title', 'event-tickets-with-ticket-scanner')+'</h3>');
								div.append(_displayRegisteredUserForCode(d, metaObj, tabelle_codes_datatable));

								div.append('<h3>Redeem operations</h3>');
								div.append(_displayRedeemOperationsForCode(d, metaObj));

								div.append('<h3>'+_x('IP list checked for this ticket', 'title', 'event-tickets-with-ticket-scanner')+'</h3>');
								if (isPremium()) {
									div.append(PREMIUM.displayTrackedIPsForCode(d.code));
								} else {
									div.append(getLabelPremiumOnly());
								}

								if (isPremium() && PREMIUM.displayCodeDetailsAtEnd) div.append(PREMIUM.displayCodeDetailsAtEnd(d, tabelle_codes_datatable, metaObj));

								div.append("<hr>");
							});
						}
						__getData();
	    				return div;
	            	}

	        		var tr = $(this).closest('tr');
	        		var row = tabelle_codes_datatable.row( tr );
	        		if ( row.child.isShown() ) {
	            		// This row is already open - close it
	            		row.child.hide();
	            		tr.removeClass('shown');
	        		} else {
	            		// Open this row
	            		row.child( ___format(row.data()) ).show();
	            		tr.addClass('shown');
	        		}
				});
				cbf && cbf();
			}); // end getOptions
		} // render layout

		renderInfoBox(title, content, displayPlain) {
			let _options = {
				title: title,
		      	modal: true,
		      	minWidth: 400,
				minHeight: 200,
		      	buttons: [{text:_x('Ok', 'label', 'event-tickets-with-ticket-scanner'),
				click: function() {
		      		$(this).dialog("close");
		      		$(this).html("");
		      	}}]
		    };
		    let dlg = $('<div/>');
			if (displayPlain) {
				dlg.text(content);
			} else {
				dlg.html(content);
			}
			dlg.dialog(_options);
			return dlg;
		}
		renderSpinnerShow() {
			this.div_spinner.css("display", "block");
		}
		renderSpinnerHide() {
			this.div_spinner.css("display", "none");
		}
		renderFatalError(content) {
			return LAYOUT.renderInfoBox(_x('Error', 'title', 'event-tickets-with-ticket-scanner'), content);
		}
		renderYesNo(title, content, cbfYes, cbfNo) {
			let _options = {
				title: title,
		      	modal: true,
		      	minWidth: 400,
				minHeight: 200,
		      	buttons: [{text:_x('Yes', 'label', 'event-tickets-with-ticket-scanner'), click:function(){
		      		$(this).dialog("close");
		      		$(this).html("");
		      		cbfYes && cbfYes(dlg);
		      	}},{text:_x('No', 'label', 'event-tickets-with-ticket-scanner'), click:function(){
		      		$(this).dialog("close");
		      		$(this).html("");
		      		cbfNo && cbfNo();
		      	}}]
		    };
		    let dlg = $('<div/>').html(content);
			dlg.dialog(_options);
			return dlg;
		}
	}

	function _displayCodeDetails(codeObj, metaObj, tabelle) {
		let div = $('<div/>');
		function __getData(_codeObj) {
			if (_codeObj) { // um eine Aktualisierung in das codeObj aufzunehmen
				updateCodeObject(codeObj, _codeObj);
			}

			div.html("");
			if (codeObj.meta !== "") {
				let metaObj = getCodeObjectMeta(codeObj);
				if (typeof metaObj.confirmedCount !== "undefined") {
					div.append($('<div/>').html('<b>Confirmed count:</b> '+metaObj.confirmedCount));
					if (metaObj.confirmedCount > 0 && metaObj.validation) {
						if (metaObj.validation.first_success != "") {
						div.append($('<div/>').html('<b>First successful validation at:</b> '+metaObj.validation.first_success));
						div.append($('<div/>').html('<b>First successful validation IP:</b> '+metaObj.validation.first_ip));
						}
						if (metaObj.validation.last_success != "" && metaObj.validation.last_success != metaObj.validation.first_success) {
							div.append($('<div/>').html('<b>Last successful validation at:</b> '+metaObj.validation.last_success));
							div.append($('<div/>').html('<b>Last successful validation IP:</b> '+metaObj.validation.last_ip));
						}
					}
				}
				let btngrp = $('<div style="margin-top:10px;">');
				if (typeof metaObj.used !== "undefined") {
					div.append("<h3>Code marked as used</h3>");
					if (metaObj.used.reg_request !== "") {
						div.append($("<div>").html("<b>Request from:</b> ").append($('<span>').text(DateFormatStringToDateTimeText(metaObj.used.reg_request)+' ('+metaObj.used.reg_request+')')));
						div.append($("<div>").html("<b>Request by wordpress user:</b> ").append($('<span>').text(metaObj.used.reg_userid)));
						if (metaObj.used._reg_username) div.append($("<div>").html("<b>Request by wordpress user:</b> ").append($('<span>').text(metaObj.used._reg_username)));
						div.append($("<div>").html("<b>Request from IP:</b> ").append($('<span>').text(metaObj.used.reg_ip)));

						btngrp.append($('<button/>').addClass("button-delete").html('Delete ticket used information').on("click", function(){
							LAYOUT.renderYesNo('Remove usage information', 'Do you really want to remove the usage information of this ticket "'+codeObj.code_display+'"? This will also reset the "Confirmed count" to 0.', ()=>{
								_makeGet('removeUsedInformationFromCode', {'code':codeObj.code}, _codeObj=>{
									//tabelle.ajax.reload();
									__getData(_codeObj);
								});
							});
						}));
					} else {
						div.append("Not used - still available");
					}

					btngrp.append($('<button/>').addClass("button-edit").html('Edit wordpress user information').on("click", function(){
						// display eingabe maske für userid
						function __showMask(){
							let _options = {
								title: 'Edit requested wordpress user',
								modal: true,
								minWidth: 400,
								minHeight: 200,
								buttons: [
									{
										id: 'okBtn',
										text: "Ok",
										click: function() {
											___submitForm();
										}
									},
									{
										text: "Cancel",
										click: function() {
											$( this ).dialog( "close" );
											$( this ).html('');
										}
									}
								]
							};
							let dlg = $('<div />');
							let form = $('<form />').appendTo(dlg);

							let elem_userid = $('<input type="number" min="0" value="'+metaObj.used.reg_userid+'" />');
							$('<div/>').css({"margin-top":"10px","margin-bottom": "15px","margin-right": "15px"})
								.html('Requested wordpress userid<br>')
								.append(elem_userid)
								.appendTo(form);

							dlg.append('<p>Changes will trigger the webhook, if activated.<br>The IP will be updated too. The requested date will only be changed, if it was not set already.</p>');
							dlg.dialog(_options);

							form.on("submit", function(event) {
								event.preventDefault();
								___submitForm();
							});
							function ___submitForm() {
								let reg_userid = intval(elem_userid.val().trim());
								dlg.html(_getSpinnerHTML());
								let _data = {"reg_userid":reg_userid};
								form[0].reset();
								_data.code = codeObj.code;
								$('#okBtn').remove();
								_makeGet('editUseridForUsedInformationFromCode', _data, _codeObj=>{
									//tabelle.ajax.reload();
									__getData(_codeObj);
									closeDialog(dlg);
								}, function() {
									closeDialog(dlg);
								});
							}
						} // ende __showMask
						__showMask();
					})); // end button-edit
				}
				div.append(btngrp);

				if (isPremium()) div.append(PREMIUM.displayCodeDetails(codeObj, tabelle, metaObj));
			} // endif codeObj.meta !== ""
		}
		__getData();
		return div;
	}

	function _displayWCETicket(codeObj, tabelle) {
		let div = $('<div/>');
		function __getData(_codeObj) {
			if (_codeObj) { // um eine Aktualisierung in das codeObj aufzunehmen
				updateCodeObject(codeObj, _codeObj);
			}

			div.html("");
			let metaObj = getCodeObjectMeta(codeObj);
			if(metaObj) {
				if (typeof metaObj.wc_ticket != "undefined" && typeof metaObj.wc_ticket.day_per_ticket != "undefined") {
					div.append($('<div>').html('<b>Date per Ticket (chosen by customer):</b> ').append(document.createTextNode(metaObj.wc_ticket.day_per_ticket+" ")).append(
						$("<button>").html("Edit").on("click", ()=>{

							let _options = {
								title: 'Edit Ticket Date',
								modal: true,
								minWidth: 400,
								minHeight: 200,
								buttons: [
									{
										id: 'okBtn',
										text: "Ok",
										click: function() {
											___submitForm();
										}
									},
									{
										text: "Cancel",
										click: function() {
											$( this ).dialog( "close" );
											$( this ).html('');
										}
									}
								]
							};
							let dlg = $('<div />');
							let form = $('<form />').appendTo(dlg);

							let elem_input = $('<input>', {type: 'date'}).val(metaObj.wc_ticket.day_per_ticket);
							$('<div/>').css({"margin-top":"10px","margin-bottom": "15px","margin-right": "15px"})
								.html('Date per Ticket (yyyy-mm-dd).<br><b>Very important to not break the date format and syntax, if you want to change the date!</b><br>')
								.append(elem_input)
								.appendTo(form);

							dlg.dialog(_options);

							form.on("submit", function(event) {
								event.preventDefault();
								___submitForm();
							});
							function ___submitForm() {
								let v = elem_input.val().trim();
								dlg.html(_getSpinnerHTML());
								let _data = {"value":v, "key":'wc_ticket.day_per_ticket'};
								form[0].reset();
								_data.code = codeObj.code;
								$('#okBtn').remove();
								_makeGet('editTicketMetaEntry', _data, _codeObj=>{
									//tabelle.ajax.reload();
									__getData(_codeObj);
									closeDialog(dlg);
								}, function() {
									closeDialog(dlg);
								});
							}
						})
					));
				}
				if (typeof metaObj.wc_ticket != "undefined" && typeof metaObj.wc_ticket.name_per_ticket != "undefined") {
					div.append($('<div>').html('<b>Name per Ticket (product detail setting):</b> ').append(document.createTextNode(metaObj.wc_ticket.name_per_ticket+" ")).append(
						$("<button>").html("Edit").on("click", ()=>{

							let _options = {
								title: 'Edit Ticket Name',
								modal: true,
								minWidth: 400,
								minHeight: 200,
								buttons: [
									{
										id: 'okBtn',
										text: "Ok",
										click: function() {
											___submitForm();
										}
									},
									{
										text: "Cancel",
										click: function() {
											$( this ).dialog( "close" );
											$( this ).html('');
										}
									}
								]
							};
							let dlg = $('<div />');
							let form = $('<form />').appendTo(dlg);

							let elem_input = $('<input>', {type: 'text'}).val(metaObj.wc_ticket.name_per_ticket);
							$('<div/>').css({"margin-top":"10px","margin-bottom": "15px","margin-right": "15px"})
								.html('Name per Ticket<br>')
								.append(elem_input)
								.appendTo(form);

							dlg.dialog(_options);

							form.on("submit", function(event) {
								event.preventDefault();
								___submitForm();
							});
							function ___submitForm() {
								let v = elem_input.val().trim();
								dlg.html(_getSpinnerHTML());
								let _data = {"value":v, "key":'wc_ticket.name_per_ticket'};
								form[0].reset();
								_data.code = codeObj.code;
								$('#okBtn').remove();
								_makeGet('editTicketMetaEntry', _data, _codeObj=>{
									//tabelle.ajax.reload();
									__getData(_codeObj);
									closeDialog(dlg);
								}, function() {
									closeDialog(dlg);
								});
							}
						})
					));
				}
				if (typeof metaObj.wc_ticket != "undefined" && typeof metaObj.wc_ticket.value_per_ticket != "undefined") {
					div.append($('<div>').html('<b>Value per Ticket (product detail setting):</b> ').append(document.createTextNode(metaObj.wc_ticket.value_per_ticket+" ")).append(
						$("<button>").html("Edit").on("click", ()=>{

							let _options = {
								title: 'Edit Ticket Value',
								modal: true,
								minWidth: 400,
								minHeight: 200,
								buttons: [
									{
										id: 'okBtn',
										text: "Ok",
										click: function() {
											___submitForm();
										}
									},
									{
										text: "Cancel",
										click: function() {
											$( this ).dialog( "close" );
											$( this ).html('');
										}
									}
								]
							};
							let dlg = $('<div />');
							let form = $('<form />').appendTo(dlg);

							let elem_input = $('<input>', {type: 'text'}).val(metaObj.wc_ticket.value_per_ticket);
							$('<div/>').css({"margin-top":"10px","margin-bottom": "15px","margin-right": "15px"})
								.html('Value per Ticket<br>')
								.append(elem_input)
								.appendTo(form);

							dlg.dialog(_options);

							form.on("submit", function(event) {
								event.preventDefault();
								___submitForm();
							});
							function ___submitForm() {
								let v = elem_input.val().trim();
								dlg.html(_getSpinnerHTML());
								let _data = {"value":v, "key":'wc_ticket.value_per_ticket'};
								form[0].reset();
								_data.code = codeObj.code;
								$('#okBtn').remove();
								_makeGet('editTicketMetaEntry', _data, _codeObj=>{
									//tabelle.ajax.reload();
									__getData(_codeObj);
									closeDialog(dlg);
								}, function() {
									closeDialog(dlg);
								});
							}
						})
					));
				}
				// Seat information
				if (typeof metaObj.wc_ticket != "undefined" && typeof metaObj.wc_ticket.seat_id != "undefined" && metaObj.wc_ticket.seat_id) {
					// The seat label / category are guest-controlled. Escape them
					// before they are written into the dialog HTML.
					// CVE-2026-137139.
					let seatInfo = escapeHtml(metaObj.wc_ticket.seat_label || metaObj.wc_ticket.seat_identifier || (_x('Seat #', 'label', 'event-tickets-with-ticket-scanner') + metaObj.wc_ticket.seat_id));
					if (metaObj.wc_ticket.seat_category) {
						seatInfo += ' (' + escapeHtml(metaObj.wc_ticket.seat_category) + ')';
					}
					div.append($('<div>').html('<b>'+__('Seat', 'event-tickets-with-ticket-scanner')+':</b> ' + seatInfo));
				}
				if (typeof metaObj['woocommerce'] !== "undefined" && metaObj.woocommerce.order_id !== 0 && typeof metaObj.wc_ticket !== "undefined") {
					if (metaObj.wc_ticket.set_by_admin > 0) {
						div.append($("<div>").html("<b>Ticket set by admin user:</b> ").append($('<span>').text(metaObj.wc_ticket._set_by_admin_username+' ('+metaObj.wc_ticket.set_by_admin+') '+metaObj.wc_ticket.set_by_admin_date)));
					}
					if (metaObj.wc_ticket.redeemed_date != '') {
						div.append($("<div>").html("<b>Redeemed at:</b> ").append($('<span>').text(DateFormatStringToDateTimeText(metaObj.wc_ticket.redeemed_date)+' ('+metaObj.wc_ticket.redeemed_date+')')));
						div.append($("<div>").html("<b>Redeemed by wordpress userid:</b> ").append($('<span>').text(metaObj.wc_ticket.userid)));
						if (metaObj.wc_ticket._username) div.append($("<div>").html("<b>Redeemed by wordpress user:</b> ").append($('<span>').text(metaObj.wc_ticket._username)));
						div.append($("<div>").html("<b>IP while redeemed:</b> ").append($('<span>').text(metaObj.wc_ticket.ip)));
						if (metaObj.wc_ticket.redeemed_by_admin > 0) {
							div.append($("<div>").html("<b>Redeemed by admin user:</b> ").append($('<span>').text(metaObj.wc_ticket._redeemed_by_admin_username+' ('+metaObj.wc_ticket.redeemed_by_admin+')')));
						}
						if (metaObj.wc_ticket.redeemed_via_authtoken_id > 0) {
							var tokName = metaObj.wc_ticket._redeemed_via_authtoken_name || '';
							div.append($("<div>").html("<b>"+__('Redeemed via authtoken:', 'event-tickets-with-ticket-scanner')+"</b> ").append($('<span>').text(tokName+' (#'+metaObj.wc_ticket.redeemed_via_authtoken_id+')')));
						}
					}
					if (metaObj.wc_ticket.is_ticket == 1) {
						let _max_redeem_amount = typeof metaObj.wc_ticket._max_redeem_amount !== "undefined" ? metaObj.wc_ticket._max_redeem_amount : 1;
						$("<div>").html("<b>Ticket number: </b>"+codeObj.code_display).appendTo(div);
						$("<div>").html("<b>Public Ticket number: </b>"+metaObj.wc_ticket._public_ticket_id).appendTo(div);
						if (typeof metaObj.wc_ticket.stats_redeemed !== "undefined") {
							$("<div>").html("<b>Redeem usage: </b>"+metaObj.wc_ticket.stats_redeemed.length + ' of ' + (_max_redeem_amount == 0 ? 'unlimited' : _max_redeem_amount)).appendTo(div);
						}
						$("<div>").html('<b>Ticket Page:</b> <a target="_blank" href="'+metaObj.wc_ticket._url+'">Open Ticket Detail Page</a>').appendTo(div);
						$("<div>").html('<b>Ticket Page Testmode:</b> <a target="_blank" href="'+metaObj.wc_ticket._url+'?testDesigner=1">Open Ticket Detail Page with template test code</a>').appendTo(div);
						$("<div>").html('<b>Ticket PDF:</b> <a target="_blank" href="'+metaObj.wc_ticket._url+'?pdf">Open Ticket PDF</a>').appendTo(div);
						$("<div>").html('<b>Ticket PDF Testmode:</b> <a target="_blank" href="'+metaObj.wc_ticket._url+'?pdf&testDesigner=1">Open Ticket PDF with template test code</a>').appendTo(div);
						$("<div>").html('<b>Ticket Scanner:</b> <a target="_blank" href="'+_getTicketScannerURL()+encodeURIComponent(metaObj.wc_ticket._public_ticket_id)+'">Open Ticket Scanner with ticket</a>').appendTo(div);
						$("<div>").html('<b>Order Ticket Page:</b> <a target="_blank" href="'+metaObj.wc_ticket._order_page_url+'">Open Order Ticket Page</a>').appendTo(div);
						$("<div>").html('<b>Order PDF:</b> <a target="_blank" href="'+metaObj.wc_ticket._order_url+'">Open Order Ticket PDF</a>').appendTo(div);
						// Congress page link — if this ticket's product has a congress assigned (above the wallet link)
						if (myAjax._congressProducts && metaObj.woocommerce && myAjax._congressProducts[metaObj.woocommerce.product_id]) {
							let _congUrl = myAjax._congressProducts[metaObj.woocommerce.product_id].replace('__TICKETID__', encodeURIComponent(metaObj.wc_ticket._public_ticket_id));
							$("<div>").html('<b>'+_x('Congress', 'label', 'event-tickets-with-ticket-scanner')+':</b> ').append($('<a target="_blank">').attr('href', _congUrl).text(_x('Open congress page', 'label', 'event-tickets-with-ticket-scanner'))).appendTo(div);
						}
						if (_getOptions_isActivatedByKey('walletVollstartEnable') && metaObj.wc_ticket._wallet_url) {
							$("<div>").html('<b>'+__('Wallet Test', 'event-tickets-with-ticket-scanner')+':</b> <a target="_blank" href="'+metaObj.wc_ticket._wallet_url+'">'+__('Import ticket to Vollstart Wallet for testing', 'event-tickets-with-ticket-scanner')+'</a>').appendTo(div);
						}
					}

					let btngrp = $('<div style="margin-top:10px;">').appendTo(div);
					if (metaObj.wc_ticket.is_ticket == 1) {
						$('<button>').html("Download PDF").appendTo(btngrp).on("click", ()=>{
							_downloadFile('downloadPDFTicket', {'code':codeObj.code}, "eventticket_"+codeObj.code+".pdf");
							return false;
						});
						$('<button>').html("Download Ticket Badge").appendTo(btngrp).on("click", ()=>{
							_downloadFile('downloadPDFTicketBadge', {'code':codeObj.code}, "eventticket_badge_"+codeObj.code+".pdf");
							return false;
						});
						$('<button>').html("Display QR with URL to PDF").appendTo(btngrp).on("click", e=>{
							let id = 'qrcode_'+codeObj.code+'_'+time();
							let content = 'This QR image contains:<br><b>'+codeObj.code+'</b><br><br><div id="'+id+'" style="text-align:center;"></div><script>jQuery("#'+id+'").qrcode("'+metaObj.wc_ticket._url+'?pdf");</script>';
							LAYOUT.renderInfoBox('QR with URL to PDF', content);
						});
					}
					if (metaObj.wc_ticket.is_ticket == 0) {
						$('<button>').html("Set as ticket sale").on("click", ()=>{
							LAYOUT.renderYesNo('Set as a ticket', 'Do you want to set this purchased ticket number as a ticket sale?', ()=>{
								_makeGet('setWoocommerceTicketForCode', {'code':codeObj.code}, _codeObj=>{
									__getData(_codeObj);
								});
							});
						}).appendTo(btngrp);
					}
					let btn_redeem = $('<button>').addClass("button-delete").html('Redeem ticket').on("click", ()=>{
						let reg_userid = (metaObj.user && metaObj.user.reg_userid) ? metaObj.user.reg_userid : 0;
						LAYOUT.renderYesNo('Redeem ticket', 'Do you really want to redeem the ticket number "'+codeObj.code_display+'"? Click OK to redeem the ticket.', ()=>{
							let userid = prompt('Optional. You can enter a userid you redeem the ticket for', reg_userid);
							_makeGet('redeemWoocommerceTicketForCode', {'code':codeObj.code, 'userid':userid}, _codeObj=>{
								__getData(_codeObj);
							});
						});
					}).appendTo(btngrp);
					let _max_redeem_amount = typeof metaObj.wc_ticket._max_redeem_amount !== "undefined" ? metaObj.wc_ticket._max_redeem_amount : 1;
					if (metaObj.wc_ticket.is_ticket == 0 || _max_redeem_amount == 0 || metaObj.wc_ticket.stats_redeemed.length >= _max_redeem_amount) {
						btn_redeem.attr("disabled", true);
					}

					let btn_unredeem = $('<button>').addClass("button-delete").html('Delete redeem information').on("click", ()=>{
						LAYOUT.renderYesNo('Remove ticket information', 'Do you really want to remove the information that the ticket number "'+codeObj.code_display+'" is redeemed? Click OK to un-redeem the ticket and allow your customer to use the ticket again.', ()=>{
							_makeGet('removeRedeemWoocommerceTicketForCode', {'code':codeObj.code}, _codeObj=>{
								__getData(_codeObj);
							});
						});
					}).appendTo(btngrp);
					if (metaObj.wc_ticket.is_ticket == 0 || metaObj.wc_ticket.redeemed_date == "") {
						btn_unredeem.attr("disabled", true);
					}
					if (metaObj.wc_ticket.is_ticket == 1 && metaObj.wc_ticket.redeemed_date == "") {
						$('<button>').addClass("button-delete").html("Unset Ticket").on("click", ()=>{
							LAYOUT.renderYesNo('Remove ticket', 'Do you really want to remove the ticket info from this ticket number? The WooCommerce sale will be set and you need to remove it manually.', ()=>{
								_makeGet('removeWoocommerceTicketForCode', {'code':codeObj.code}, _codeObj=>{
									__getData(_codeObj);
								});
							});
						}).appendTo(btngrp);
					}
				}
			}
		}
		__getData();
		return div;
	}

	function _displayRedeemOperationsForCode(d, metaObj) {
		let div = $('<div/>');
		if (typeof metaObj.wc_ticket.stats_redeemed !== "undefined") {
			if (metaObj.wc_ticket.stats_redeemed.length > 0) {
				let t = $('<table>').appendTo(div);
				t.html('<tr><th>#</th><th>Date</th><th>IP</th><th>By admin</th><th>User ID</th></tr>').appendTo(t);
				metaObj.wc_ticket.stats_redeemed.forEach((v,idx)=>{
					let tr = $('<tr>').appendTo(t);
					$('<td>').html('#'+(idx+1)).appendTo(tr);
					$('<td>').html(DateFormatStringToDateTimeText(v.redeemed_date)+' ('+v.redeemed_date+')').appendTo(tr);
					$('<td>').html(v.ip).appendTo(tr);
					$('<td>').html(v.redeemed_by_admin == 1 ? 'Yes' : 'No').appendTo(tr);
					$('<td>').html(v.userid).appendTo(tr);
				});
			} else {
				div.html("no redeem operations yet");
			}
		}
		return div;
	}

	function _displayRegisteredUserForCode(codeObj, metaObj, tabelle) {
		let div = $('<div/>');
		function __getData(_codeObj) {
			if (_codeObj) { // um eine Aktualisierung in das codeObj aufzunehmen
				updateCodeObject(codeObj, _codeObj);
			}
			div.html("");
			let btngrp = $('<div style="margin-top:10px;">');
			if (typeof codeObj.meta !== "undefined" && codeObj.meta !== "") {
				let metaObj = getCodeObjectMeta(codeObj);
				if (metaObj.user.reg_request !== "") {
					div.append($("<div>").html("<b>Register value:</b> ").append($('<span>').text(metaObj.user.value)));
					div.append($("<div>").html("<b>Register by wordpress userid:</b> ").append($('<span>').text(metaObj.user.reg_userid)));
					if (metaObj.user._reg_username) div.append($("<div>").html("<b>Register by wordpress user:</b> ").append($('<span>').text(metaObj.user._reg_username)));
					div.append($("<div>").html("<b>Request from:</b> ").append($('<span>').text(metaObj.user.reg_request)));
					div.append($("<div>").html("<b>Request from IP:</b> ").append($('<span>').text(metaObj.user.reg_ip)));
					btngrp.append($('<button/>').addClass("button-delete").html('Delete registered user information').on("click", function(){
						LAYOUT.renderYesNo('Remove register user value', 'Do you really want to remove the registered user value of this ticket "'+codeObj.code_display+'"?', ()=>{
							// sende delete user from code operation zum server
							div.html(_getSpinnerHTML());
							_makeGet('removeUserRegistrationFromCode', {'code':codeObj.code}, _codeObj=>{
								//tabelle.ajax.reload();
								__getData(_codeObj);
							});
						});
					}));
				} else {
					div.append("No registration to this ticket done");
				}

				btngrp.append($('<button/>').addClass("button-edit").html('Edit registered user information').on("click", function(){
					// display eingabe maske für value und userid
					function __showMask(){
						let _options = {
							title: 'Edit registered user',
							modal: true,
							minWidth: 400,
							minHeight: 200,
							buttons: [
								{
									id: 'okBtn',
									text: "Ok",
									click: function() {
										___submitForm();
									}
								},
								{
									text: "Cancel",
									click: function() {
										$( this ).dialog( "close" );
										$( this ).html('');
									}
								}
							]
						};
						let dlg = $('<div />');
						let form = $('<form />').appendTo(dlg);

						let elem_value = $('<input type="text" value="'+metaObj.user.value+'" />');
						$('<div/>').css({"margin-top":"10px","margin-bottom": "15px","margin-right": "15px"})
							.html('Registered value<br>')
							.append(elem_value)
							//.append('<br><i>If CVV is set, then your user will be asked to enter also the CVV to check the serial code.</i>')
							.appendTo(form);
						let elem_userid = $('<input type="number" min="0" value="'+metaObj.user.reg_userid+'" />');
						$('<div/>').css({"margin-top":"10px","margin-bottom": "15px","margin-right": "15px"})
							.html('Registered wordpress userid<br>')
							.append(elem_userid)
							.appendTo(form);

						dlg.append('<p>Changes will trigger the webhook, if activated.<br>The IP will updated too. The registered date will only be changed, if it was not set already.</p>');
						dlg.dialog(_options);

						form.on("submit", function(event) {
							event.preventDefault();
							___submitForm();
						});
						function ___submitForm() {
							let reg_userid = intval(elem_userid.val().trim());
							let reg_value = elem_value.val().trim();
							dlg.html(_getSpinnerHTML());
							let _data = {"value":reg_value, "reg_userid":reg_userid};
							form[0].reset();
							_data.code = codeObj.code;
							$('#okBtn').remove();
							_makeGet('editUseridForUserRegistrationFromCode', _data, _codeObj=>{
								//tabelle.ajax.reload();
								__getData(_codeObj);
								closeDialog(dlg);
							}, function() {
								closeDialog(dlg);
							});
						}
					} // ende __showMask
					__showMask();
				})); // end button-edit
				div.append(btngrp);
				if (isPremium()) div.append(PREMIUM.displayRegisteredUserForCode(codeObj, tabelle, metaObj));
			} // endif typeof codeObj.meta !== "undefined" && codeObj.meta !== ""
		}
		__getData();
		return div;
	}

	function addStyleCode(content) {
		let c = document.createElement('style');
		c.innerHTML = content;
		document.getElementsByTagName("head")[0].appendChild(c);
	}
	function addStyleTag(url, id, onloadfkt, attrListe, loadLatest) {
	  var script  = document.createElement('link');
	  script.type = 'text/css';
	  script.rel = "stylesheet";
	  let myId = id;
	  if (!myId) myId = url;
		if (document.getElementById(id) && document.getElementById(id).src === url) {
			onloadfkt && onloadfkt();
			return; // prevent re-adding the same tag
		}
	  script.id = id;
	  if (attrListe) for(var attr in attrListe) script.setAttribute(attr, attrListe[attr]);
	  script.href = url;
	  if (loadLatest) script.href += '?t='+new Date().getTime();
	  if (typeof onloadfkt !== "undefined") script.onload = onloadfkt;
	  document.getElementsByTagName("head")[0].appendChild(script);
	}
	function addScriptCode(content, id) {
		if (typeof system.DYNJS_CACHE.scriptCodeElements === "undefined") {
			system.DYNJS_CACHE.scriptCodeElements = {};
		}
		let c;
		if (id && typeof system.DYNJS_CACHE.scriptCodeElements[id] !== "undefined") {
			c = system.DYNJS_CACHE.scriptCodeElements[id];
			document.getElementsByTagName("head")[0].removeChild(c);
		} else {
			c = document.createElement('script');
		}
		c.innerHTML = content;
		if (id) {
			system.DYNJS_CACHE.scriptCodeElements[id] = c;
		}
		document.getElementsByTagName("head")[0].appendChild(c);
	}
	function addScriptTag(url, id, onloadfkt, attrListe, loadLatest) {
	  	var head    = document.getElementsByTagName("head")[0];
	  	var script  = document.createElement('script');
	  	script.type = 'text/javascript';
	  	let myId = id;
	  	if (!myId) myId = url;
		if (document.getElementById(id) && document.getElementById(id).src === url) {
			onloadfkt && onloadfkt();
			return; // prevent re-adding the same tag
		}
	  script.id = id;
	  if (attrListe) for(var attr in attrListe) script.setAttribute(attr, attrListe[attr]);
	  script.src = url;
	  if (loadLatest) script.src += '?t='+new Date().getTime();
	  if (typeof onloadfkt !== "undefined") script.onload = onloadfkt;
	  head.appendChild(script);
	}

	function getPremiumProductURL() {
		return 'https://vollstart.com/event-tickets-with-ticket-scanner/?utm_source=etwts_plugin&utm_medium=plugin_link&utm_campaign=etwts_upgrade_to_premium';
	}
	function getLabelPremiumOnly() {
		return '[<a href="'+getPremiumProductURL()+'">PREMIUM ONLY</a>]';
	}

	function _getSpinnerHTML(text) {
		let html = '<div class="et-spinner"><span class="lds-dual-ring"></span>';
		if (text) html += '<div class="et-spinner-text">' + text + '</div>';
		html += '</div>';
		return html;
	}

	/**
	 * Build a status-pill HTML string for the ticket table.
	 *
	 * Uses one CSS class per state (et-pill--<state>) so the visual treatment
	 * is centralised in styles_backend.css. Caller supplies the state label;
	 * the helper renders the dot + uppercase label consistently.
	 *
	 * No inline styles - all format changes happen in CSS.
	 *
	 * @param {string} state  - 'active' | 'used' | 'inactive' | 'stolen' | 'warning' | 'neutral'
	 * @param {string} label  - text shown in the pill (already translated)
	 * @returns {string}      HTML span element
	 */
	function _buildStatusPill(state, label) {
		// 'inactive' is the historical '0' state; 'neutral' is for no-info placeholders.
		let cls = 'et-pill et-pill--' + (state || 'neutral');
		// Escape defensively even though labels are typically __() strings
		let safe = (label == null) ? '' : String(label);
		return '<span class="' + cls + '">' + safe + '</span>';
	}

	/**
	 * Build an empty-state block for cards and tables.
	 *
	 * Used when an action card has nothing to show but the operator should
	 * still see context (title, description, primary CTA). Returns a jQuery
	 * element so the caller can append or replace existing content.
	 *
	 * If ctaLabel/ctaCallback is provided, renders a button. Otherwise only
	 * the icon + title + description are shown.
	 *
	 * @param {object} opts - { icon, title, text, ctaLabel, ctaClass, ctaCallback }
	 * @returns {jQuery}    the empty-state div, ready to append
	 */
	function _buildEmptyState(opts) {
		opts = opts || {};
		let el = $('<div class="et-empty-state"/>');
		if (opts.icon) {
			el.append($('<div class="et-empty-state-icon"/>').text(opts.icon));
		}
		if (opts.title) {
			el.append($('<div class="et-empty-state-title"/>').text(opts.title));
		}
		if (opts.text) {
			el.append($('<div class="et-empty-state-text"/>').text(opts.text));
		}
		if (opts.ctaLabel && typeof opts.ctaCallback === 'function') {
			let btn = $('<button type="button" class="button"/>');
			if (opts.ctaClass) btn.addClass(opts.ctaClass);
			btn.text(opts.ctaLabel).on('click', opts.ctaCallback);
			el.append(btn);
		}
		return el;
	}

	function _loadingJSDatatables(cbf) {
		let loaded = {};
		addStyleCode('table.dataTable tr.shown td.details-control {background: url('+myAjax._plugin_home_url+'/img/details_close.png) no-repeat center center;}td.details-control {background: url('+myAjax._plugin_home_url+'/img/details_open.png) no-repeat center center;cursor: pointer;}');
		addStyleTag(myAjax._plugin_home_url+'/3rd/datatables.min.css', 'jquery_dataTables', ()=>{
			loaded['1'] = true;
			if (loaded['2']) {
				cbf && cbf();
			}
		}, {'crossorigin':"anonymous"});
		addScriptTag(myAjax._plugin_home_url+"/3rd/datatables.min.js", 'jquery_dataTables', ()=>{
			loaded['2'] = true;
			if (loaded['1']) {
				cbf && cbf();
			}
		}, {'crossorigin':"anonymous", "charset":"utf8"});
	}

	function isPremium() {
		return myAjax._isPremium == "1" || myAjax._isPremium === true;
	}

	var BulkActions = {
		'codes': {
			'delete': {
				"label": _x('Delete', 'label', 'event-tickets-with-ticket-scanner'),
				"fkt": (selectedElems, tabelle_codes_datatable)=>{
					LAYOUT.renderYesNo('Delete all selected tickets?', 'Are you sure, you want to delete all selected tickets?<br><br>'+selectedElems.length+' tickets will be deleted.', ()=>{
						let _data = {'ids':[]};
						selectedElems.forEach(v=>{
							_data.ids.push($(v).attr("data-key"));
						});
						_makePost('removeCodes', _data, result=>{
							tabelle_codes_datatable.ajax.reload();
						});
					});
				}
			},
			'remove_marked_used': {
				"label": _x("Remove marked as used", 'option', 'event-tickets-with-ticket-scanner'),
				"fkt": (selectedElems, tabelle_codes_datatable)=>{
					LAYOUT.renderYesNo('Remove marked used?', 'Are you sure, you want to remove the used marked from all selected tickets?<br><br>'+selectedElems.length+' tickets will be changed.', ()=>{
						let _data = {'ids':[], 'codes':[]};
						selectedElems.forEach(v=>{
							_data.ids.push($(v).attr("data-key"));
							_data.codes.push($(v).attr("data-code"));
						});
						_makePost('removeUsedInformationFromCodeBulk', _data, result=>{
							tabelle_codes_datatable.ajax.reload();
						});
					});
				}
			},
			'remove_ticket_redeemed': {
				"label": _x("Delete Redeem Information", 'option', 'event-tickets-with-ticket-scanner'),
				"fkt": (selectedElems, tabelle_codes_datatable)=>{
					LAYOUT.renderYesNo('Delete the redeem information?', 'Are you sure, you want to remove the the information about the redeem operation of the ticket?<br><br>'+selectedElems.length+' tickets will be changed.', ()=>{
						let _data = {'ids':[], 'codes':[]};
						selectedElems.forEach(v=>{
							_data.ids.push($(v).attr("data-key"));
							_data.codes.push($(v).attr("data-code"));
						});
						_makePost('removeRedeemWoocommerceTicketForCodeBulk', _data, result=>{
							tabelle_codes_datatable.ajax.reload();
						});
					});
				}
			},
			'generate_pdf': {
				"label": _x("Generate ticket PDF", 'option', 'event-tickets-with-ticket-scanner'),
				"fkt": (selectedElems, tabelle_codes_datatable)=>{
					LAYOUT.renderYesNo('Generate the ticket PDF?', 'Are you sure, you want to generate the ticket PDFs for the selected tickets? This can take a while an could timeout the server.<br><br>'+selectedElems.length+' tickets will be added in one PDF.', ()=>{
						let _data = {'ids':[], 'codes':[]};
						selectedElems.forEach(v=>{
							_data.ids.push($(v).attr("data-key"));
							_data.codes.push($(v).attr("data-code"));
						});
						_downloadFile('generateOnePDFForTicketsBulk', _data, "tickets_merged.pdf");
					});
				}
			},
			'generate_badge': {
				"label": _x("Generate badge ticket", 'option', 'event-tickets-with-ticket-scanner'),
				"fkt": (selectedElems, tabelle_codes_datatable)=>{
					LAYOUT.renderYesNo('Generate the ticket badge PDF?', 'Are you sure, you want to generate the ticket badge PDFs for the selected tickets? This can take a while an could timeout the server.<br><br>'+selectedElems.length+' badges will be added in one PDF.', ()=>{
						let _data = {'ids':[], 'codes':[]};
						selectedElems.forEach(v=>{
							_data.ids.push($(v).attr("data-key"));
							_data.codes.push($(v).attr("data-code"));
						});
						_downloadFile('generateOnePDFForBadgesBulk', _data, "ticketbadges_merged.pdf");
					});
				}
			},
			'move_to_list':{
				"label": _x("Move to ticket list", 'option', 'event-tickets-with-ticket-scanner'),
				"fkt": (selectedElems, tabelle_codes_datatable)=>{
					let content = $('<div>');
					let div_code_list = _createDivInput(_x('Assign selected tickets to this ticket list', 'label', 'event-tickets-with-ticket-scanner')).appendTo(content);
					let input_code_list = $('<select><option value="0">'+_x('None', 'option value', 'event-tickets-with-ticket-scanner')+'</select></select>').appendTo(div_code_list);
					DATA_LISTS.forEach(v=>{
						input_code_list.append('<option value="'+v.id+'">'+v.name+'</option>');
					});
					content.append("<br>");
					LAYOUT.renderYesNo('Move ticket(s) to ticket list', content, ()=>{
						let _data = {'ids':[], 'codes':[], 'list_id':input_code_list.val()};
						selectedElems.forEach(v=>{
							_data.ids.push($(v).attr("data-key"));
							_data.codes.push($(v).attr("data-code"));
						});
						_makePost('assignTicketListToTicketsBulk', _data, result=>{
							tabelle_codes_datatable.ajax.reload();
						});
					});
				}
			}
		}
	}

	function addTabCSS() {
		$('<style>')
		.prop('type', 'text/css')
		.html(`
			.tabs {
				width: 100%;
				display: block;
			}
			.tab-nav {
				list-style: none;
				padding: 0;
				margin: 0;
				display: flex;
				border-bottom: 1px solid #ccc;
			}
			.tab-nav li {
				margin: 0;
			}
			.tab-nav a {
				display: block;
				padding: 10px 20px;
				text-decoration: none;
				color: #333;
				border: 1px solid #ccc;
				border-bottom: none;
				background: #f9f9f9;
				margin-right: 5px;
				border-radius: 5px 5px 0 0;
			}
			.tab-nav a.active {
				background: #fff;
				border-bottom: 1px solid #fff;
				font-weight: bold;
			}
			.tab-content {
				display: none;
				padding: 20px;
				border: 1px solid #ccc;
				border-radius: 0 5px 5px 5px;
				background: #fff;
			}
		`)
		.appendTo('head');
	}

	function getHelperFunktions() {
		return {
			_getSpinnerHTML:_getSpinnerHTML,
			_makePost:_makePost,
			_makeGet:_makeGet,
			_getMediaData:_getMediaData,
			_downloadFile:_downloadFile,
			_requestURL:_requestURL,
			_getLAYOUT:function(){ return LAYOUT;},
			_getDIV:function(){ return DIV;},
			_BulkActions:BulkActions,
			_closeDialog:closeDialog,
			_OPTIONS:function(){ return OPTIONS;},
			_getVarSYSTEM:function(){ return system;},
			_updateCodeObject:updateCodeObject,
			_getCodeObjectMeta:getCodeObjectMeta,
			_DateTime2Text:DateTime2Text,
			_DateFormatStringToDateTimeText:DateFormatStringToDateTimeText,
			_DateFormatStringToDateText:DateFormatStringToDateText,
			_compareVersions:compareVersions,
			_getBackButtonDiv:getBackButtonDiv,
			_addStyleTag:addStyleTag
		};
	}

	function refreshNoncePeriodically() {
        // check if the last check of nonce is older than 4 minutes
        // do a ping to get the new nonce
        setInterval(()=>{
            let last_check = DATA.last_nonce_check;
            if (last_check == null || last_check == "") {
                last_check = 0;
            }
            let now = new Date().getTime();
            if (now - last_check > 240000) {
                _makeGet('ping', [], data=>{
                }, ()=>{/* silently ignore ping errors (e.g. timeout when tab is frozen) */});
            }
        }, 60000);
    }

	function init() {
		addStyleCode('.lds-dual-ring {display:inline-block;width:40px;height:40px;}.lds-dual-ring:after {content:" ";display:block;width:28px;height:28px;margin:4px;border-radius:50%;border:3px solid #9333ea;border-color:#9333ea transparent #9333ea transparent;animation:lds-dual-ring 0.8s linear infinite;}@keyframes lds-dual-ring {0% {transform: rotate(0deg);}100% {transform: rotate(360deg);}}');
		// CSS is now loaded via wp_enqueue_style in PHP
		$('.event-tickets-with-ticket-scanner-admin-page').addClass('et-ready');

		addScriptTag(myAjax._plugin_home_url+'/3rd/ace/ace.js');

		addTabCSS();

    	DIV = $('#'+myAjax.divId);
    	DIV.html(_getSpinnerHTML());
    	LAYOUT = new Layout();
		function _init() {
			document.body.style.background = "#ffffff";
	 		_loadingJSDatatables(function() {
				if (typeof PARAS.display !== "undefined" && PARAS.display == 'options') {
					_displayOptionsArea();
				} else if (typeof PARAS.display !== "undefined" && PARAS.display == 'productstax') {
					// deep link: Products & Tax is a tab of the Options page
					// (Seating Plans pattern) — open Options, the tab init
					// pins #tab-productstax
					_displayOptionsArea();
				} else if (typeof PARAS.display !== "undefined" && PARAS.display == 'payments') {
					// deep link: Online payments is a tab of the Options
					// page (Products & Tax pattern) — pins #tab-payments
					_displayOptionsArea();
				} else if (typeof PARAS.display !== "undefined" && PARAS.display == 'support') {
					_displaySupportInfoArea();
				} else if (typeof PARAS.display !== "undefined" && PARAS.display == 'authtokens') {
					_displayAuthTokensArea();
				} else if (typeof PARAS.display !== "undefined" && PARAS.display == 'faq') {
					_displayFAQArea();
				} else if (typeof PARAS.display !== "undefined" && PARAS.display == 'attendance' && isPremium()) {
					_displayAttendanceArea();
				} else if(typeof PARAS.display !== "undefined" && PARAS.display == 'congress' && isPremium()) {	
					_displayCongressesArea();
				} else {
					LAYOUT.renderAdminPageLayout();
				}
			});
		}

    	if (isPremium() && myAjax._premJS !== "") {
    		addScriptTag(myAjax._premJS, null, function() {
    			PREMIUM = new sasoEventticketsPremium(myAjax, getHelperFunktions());
    			_init();
    		});
    	} else {
			_init();
    	}
		$('#wpfooter').css('display', 'none');
		refreshNoncePeriodically();
	}
	if (!doNotInit) init();
	return {
		init: init,
		form_fields_serial_format: _form_fields_serial_format,
		makePost: _makePost,
		getMediaData: _getMediaData
	};

}
if (typeof Ajax_sasoEventtickets !== "undefined") {
	window.sasoEventtickets_backend = sasoEventtickets(Ajax_sasoEventtickets);
}

/**
 * Global handler for the "Migrate Options" admin notice button.
 * Called via onclick from the admin notice rendered by showOptionsMigrationNotice().
 */
function sasoEventticketsMigrateOptions(btn) {
	btn.disabled = true;
	btn.textContent = '...';
	jQuery.post(Ajax_sasoEventtickets.url, {
		action: Ajax_sasoEventtickets.action,
		a_sngmbh: 'migrateOptionsToCustomTable',
		nonce: Ajax_sasoEventtickets.nonce
	}, function(response) {
		if (response && response.data) {
			btn.textContent = 'Done! (' + (response.data.migrated || 0) + ' migrated)';
			setTimeout(function() { location.reload(); }, 1500);
		} else {
			btn.textContent = 'Error';
			btn.disabled = false;
		}
	}).fail(function() {
		btn.textContent = 'Error';
		btn.disabled = false;
	});
}