jQuery(document).ready(()=>{
    const { __, _x, _n, sprintf } = wp.i18n;
    let system = {code:0 /* public ticket number */,
                nonce:'', data:null /* retrieved data */, redeemed_successfully:false,
                img_pfad:'',
                last_scanned_ticket:{code:'', timestamp:0, auto_redeem:false, data:null},
                last_nonce_check:0,
                status:'ready', /* ready, retrieved, redeemed, awaiting_cvv, locked */
                currentCVV:'' /* verified CVV for downstream redeem call */,
                userInteracted:false /* set on the first tap — Chrome blocks
                                       navigator.vibrate before that and logs
                                       an [Intervention] warning */
            };
	let myAjax;
    if (typeof IS_PRETTY_PERMALINK_ACTIVATED === "undefined") {
        IS_PRETTY_PERMALINK_ACTIVATED = false;
    }

    let rest_route = '/event-tickets-with-ticket-scanner/ticket/scanner/';
    let pre_route = '../../../../..';
    if (typeof Ajax_sasoEventtickets != "undefined" && Ajax_sasoEventtickets.wcTicketCompatibilityModeRestURL != '') {
        pre_route = Ajax_sasoEventtickets.wcTicketCompatibilityModeRestURL.trim();
    }

    if (typeof Ajax_sasoEventtickets === "undefined") {
        myAjax = {
            url: pre_route + '/wp-json'+rest_route
        };
        system.nonce = NONCE;
    } else {
        myAjax = Ajax_sasoEventtickets;
        system.nonce = myAjax.nonce;
        if (Ajax_sasoEventtickets.wcTicketCompatibilityModeRestURL != "") {
            myAjax.url = Ajax_sasoEventtickets.wcTicketCompatibilityModeRestURL.trim()+'/wp-json'+rest_route;
        } else {
            myAjax.url = myAjax._siteUrl+'/wp-json'+rest_route;
        }
        IS_PRETTY_PERMALINK_ACTIVATED = myAjax.IS_PRETTY_PERMALINK_ACTIVATED;
    }
    myAjax.rest_route = rest_route;
    myAjax.non_pretty_permalink_url = pre_route+'/?rest_route='+myAjax.rest_route;

    // Scanner access key (open scanner mode, #015888): the REST permission
    // check requires it when no login/role/token is configured. Stored per
    // device; entered once via promptScannerAccessKey().
    try {
        system.scanner_access_key = window.localStorage.getItem('sasoet_scanner_access_key') || '';
    } catch (e) {
        system.scanner_access_key = '';
    }

    system.INPUTFIELD;
    system.AUTHTOKENREMOVEBUTTON;
    system.ADDITIONBUTTONS;
    system.TIMEAREA;

    function toBool(v) {
        if (!v) return false;
        if (v == "1") return true;
        if (v == 1) return true;
        if (v.toLowerCase() == "yes") return true;
        return v == true;
    }

    var SCANNER_VERDICT_COLORS = { green:'#16a34a', red:'#dc2626', orange:'#f59e0b', white:'' };
    var SCANNER_TEXT_COLORS = { white:'#ffffff', black:'#111111' };
    var SCANNER_COLOR_DEFAULTS = { scannerRedeemedColor:'green', scannerNotRedeemedColor:'red', scannerScannedColor:'white', scannerFeedbackTextColor:'white' };
    function scannerColorInList(value, fallback) {
        if (typeof value !== 'string' || !Object.prototype.hasOwnProperty.call(SCANNER_VERDICT_COLORS, value)) return fallback;
        return value;
    }
    function scannerTextColorInList(value, fallback) {
        if (typeof value !== 'string' || ['white','black','auto'].indexOf(value) === -1) return fallback;
        return value;
    }

    var ticket_scanner_operating_option = {
        redeem_auto: false,
        distract_free: false,
        distract_free_show_short_desc: false,
        speak: false,
        vibrate: false,
        ticketScannerRedeemButtonAtTop: (typeof myAjax !== "undefined" && typeof myAjax.ticketScannerRedeemButtonAtTop !== "undefined") ? toBool(myAjax.ticketScannerRedeemButtonAtTop) : true,
        ticketScannerFullscreenColorFeedback: (typeof myAjax !== "undefined" && typeof myAjax.ticketScannerFullscreenColorFeedback !== "undefined") ? toBool(myAjax.ticketScannerFullscreenColorFeedback) : true,
        auth:"",
        ticketScannerDontRememberCamChoice:toBool(myAjax.ticketScannerDontRememberCamChoice),
        ticketScannerStartCamWithoutButtonClicked:false,
        ticketScannerStopCameraWhenPreviewHidden: (typeof myAjax !== "undefined" && typeof myAjax.ticketScannerStopCameraWhenPreviewHidden !== "undefined") ? toBool(myAjax.ticketScannerStopCameraWhenPreviewHidden) : false,
        ticketScannerDontShowOptionControls:toBool(myAjax.ticketScannerDontShowOptionControls),
        ticketScannerDontShowBtnPDF:toBool(myAjax.ticketScannerDontShowBtnPDF),
        ticketScannerDontShowBtnBadge:toBool(myAjax.ticketScannerDontShowBtnBadge),
        ticketScannerIgnoreForeignQrCodes:(typeof myAjax !== "undefined" && typeof myAjax.ticketScannerIgnoreForeignQrCodes !== "undefined") ? toBool(myAjax.ticketScannerIgnoreForeignQrCodes) : false,
        // Calm echo for the self-redeem re-scan (owner options, La Fonte
        // Vienna): 'green' keeps the historical green confirmation,
        // 'red'/'orange' recolor it as a warning, 'off' removes it entirely
        // (the re-scan then gets the normal red "already redeemed" answer).
        // Unknown values fall back to 'green' = today's behavior.
        scannerCalmEcho:(typeof myAjax !== "undefined" && typeof myAjax.scannerCalmEcho !== "undefined" && myAjax.scannerCalmEcho !== "") ? String(myAjax.scannerCalmEcho) : 'green',
        // 0 = echo stays until the next scan (today's behavior). N > 0 = the
        // echo only lives for this many seconds after the redeem: the overlay
        // dismisses itself and a re-scan AFTER the window takes the normal
        // (red "already redeemed") path.
        scannerCalmEchoSeconds:(typeof myAjax !== "undefined" && typeof myAjax.scannerCalmEchoSeconds !== "undefined") ? Math.max(0, parseInt(myAjax.scannerCalmEchoSeconds, 10) || 0) : 0,
        scannerRedeemedColor:scannerColorInList(myAjax.scannerRedeemedColor, 'green'),
        scannerNotRedeemedColor:scannerColorInList(myAjax.scannerNotRedeemedColor, 'red'),
        scannerScannedColor:scannerColorInList(myAjax.scannerScannedColor, 'white'),
        scannerFeedbackTextColor:scannerTextColorInList(myAjax.scannerFeedbackTextColor, 'white')
    };

    /**
     * Conservative check: can this scanned text be a ticket code at all?
       * Only texts that are definitely something else are rejected, so a valid
       * ticket code or ticket URL is never silently dropped:
       *  - a vCard contact code (BEGIN:VCARD ...) is never a ticket code
       *  - an http(s) URL without a "code=" parameter is never a ticket code
       * Everything else (bare codes, ticket URLs, auth token JSON) is sent to
       * the server, which decides.
       */
      function couldBeTicketCode(scannedText) {
          if (!scannedText) return false;
          var t = String(scannedText).trim();
          if (/^BEGIN:VCARD/i.test(t)) return false;
          if (/^https?:\/\//i.test(t) && t.indexOf('code=') === -1) return false;
          return true;
      }

    // Same-code dedup window: how long a repeated scan of the SAME ticket code is
    // ignored (camera keeps framing the ticket). Global option, default 7 seconds.
    var RESCAN_WAIT_SECONDS = 7;
    if (typeof myAjax.ticketScannerRescanWaitSeconds !== "undefined") {
        RESCAN_WAIT_SECONDS = parseInt(myAjax.ticketScannerRescanWaitSeconds, 10);
        if (isNaN(RESCAN_WAIT_SECONDS) || RESCAN_WAIT_SECONDS < 0) RESCAN_WAIT_SECONDS = 7;
    }

    var loadingticket = false;
    // Scans arriving while another scan is still being processed (slow network,
    // staff scanning the next guest immediately) were silently dropped by the
    // `if (loadingticket) return` guard — the main cause of "we scanned all
    // tickets but the dashboard shows fewer" (#014976). Queued scans are now
    // processed one after another instead of vanishing.
    var pending_scans = [];
    // Deliberate pause after a finished scan before the next one is processed,
    // so the operator sees the result (green frame / redeemed state) before
    // the next loading takes over (Saso 2026-09-11: "absichtlich eine
    // Wartesekunde einbauen vor dem nächsten Scan").
    var scan_hold_until = 0;
    // Ticket codes this device redeemed itself in this session (scan & redeem).
    // A re-scan of such a code is our own success echo, NOT a foreign
    // "already used" — the red error screen scared operators (#014977).
    var self_redeemed_this_session = {};
    var div_ticket_info_area = null;
    var div_order_info_area = null;

    function addStyleCode(content, media) {
		let c = document.createElement('style');
        if (media) c.setAttribute("media", media);
		c.innerHTML = content;
		document.getElementsByTagName("head")[0].appendChild(c);
	}

    function onScanFailure(error) {
        // handle scan failure, usually better to ignore and keep scanning.
        // for example:
        //console.warn(`Code scan error = ${error}`);
    }
    var html5QrcodeScanner = null;
    var qrScanner = null;

    function setStartCamWithoutButtonClicked(value) {
        if (typeof value != "undefined") {
            ticket_scanner_operating_option.ticketScannerStartCamWithoutButtonClicked = value;
        } else {
            ticket_scanner_operating_option.ticket_scanner_operating_option.ticketScannerStartCamWithoutButtonClicked = !ticket_scanner_operating_option.ticketScannerStartCamWithoutButtonClicked;
        }
        _storeValue("ticket_scanner_operating_option.ticketScannerStartCamWithoutButtonClicked", ticket_scanner_operating_option.ticketScannerStartCamWithoutButtonClicked ? 1 : 0);
    }
    function setRedeemImmediately(value) {
        if (typeof value != "undefined") {
            ticket_scanner_operating_option.redeem_auto = value;
        } else {
            ticket_scanner_operating_option.redeem_auto = !ticket_scanner_operating_option.redeem_auto;
        }
        _storeValue("ticket_scanner_operating_option.redeem_auto", ticket_scanner_operating_option.redeem_auto ? 1 : 0);
    }
    function setDistractFree(value) {
        if (typeof value != "undefined") {
            ticket_scanner_operating_option.distract_free = value;
        } else {
            ticket_scanner_operating_option.distract_free = !ticket_scanner_operating_option.distract_free;
        }
        _storeValue("ticket_scanner_operating_option.distract_free", ticket_scanner_operating_option.distract_free ? 1 : 0);
    }
    function setSpeakCheckbox(value) {
        if (typeof value != "undefined") {
            ticket_scanner_operating_option.speak = value;
        } else {
            ticket_scanner_operating_option.speak = !ticket_scanner_operating_option.speak;
        }
        _storeValue("ticket_scanner_operating_option.speak", ticket_scanner_operating_option.speak ? 1 : 0);
    }
    function setVibrate(value) {
        if (typeof value != "undefined") {
            ticket_scanner_operating_option.vibrate = value;
        } else {
            ticket_scanner_operating_option.vibrate = !ticket_scanner_operating_option.vibrate;
        }
        _storeValue("ticket_scanner_operating_option.vibrate", ticket_scanner_operating_option.vibrate ? 1 : 0);
    }
    function setRedeemButtonAtTop(value) {
        if (typeof value != "undefined") {
            ticket_scanner_operating_option.ticketScannerRedeemButtonAtTop = value;
        } else {
            ticket_scanner_operating_option.ticketScannerRedeemButtonAtTop = !ticket_scanner_operating_option.ticketScannerRedeemButtonAtTop;
        }
        _storeValue("ticket_scanner_operating_option.ticketScannerRedeemButtonAtTop", ticket_scanner_operating_option.ticketScannerRedeemButtonAtTop ? 1 : 0);
    }
    function setDistractFreeShowShortDesc(value) {
        if (typeof value != "undefined") {
            ticket_scanner_operating_option.distract_free_show_short_desc = value;
        } else {
            ticket_scanner_operating_option.distract_free_show_short_desc = !ticket_scanner_operating_option.distract_free_show_short_desc;
        }
        _storeValue("ticket_scanner_operating_option.distract_free_show_short_desc", ticket_scanner_operating_option.distract_free_show_short_desc ? 1 : 0);
    }
    function initAuthToken() {
        let text = _loadValue("ticket_scanner_operating_option.auth");
        if (system.PARA.auth) {
            text = system.PARA.auth.trim();
        }
        if (text != "") {
            try {
                let json = JSON.parse(text);
                setAuthToken(json, true);
            } catch (e) {
                alert(e);
            }
        }
    }
    function setAuthToken(token, doNotUpdateScanOption) {
        // {"type":"auth","time":"2023-07-10 20:07:24","name":"saso","code":"AHR0CHM6LY92ZXJ3AWNRBHVUZY5KZS93B3JKCHJLC3M=_0C3C7AF3DCCD805F56EF02BEB9E39FFC","areacode":"ticketscanner","url":"https://verwicklung.de/wordpress/wp-content/plugins/event-tickets-with-ticket-scanner/ticket/"}
        if (typeof token != "undefined" && typeof token.type != "undefined" && token.type == "auth") {
            //ticket_scanner_operating_option.auth = token;
        } else {
            token = "";
        }
        ticket_scanner_operating_option.auth = token;
        _storeValue("ticket_scanner_operating_option.auth", JSON.stringify(token));
        if (!doNotUpdateScanOption) showScanOptions();
    }
    function onScanSuccess(decodedText, decodedResult) {
        //if (decodedText) decodedText = decodedText.trim();
        if (system.last_scanned_ticket.code == decodedText && system.last_scanned_ticket.timestamp + RESCAN_WAIT_SECONDS > time()) {
            return;
        }
        if (loadingticket) {
            // Another scan is still in flight. Queue this code (newest group
            // members keep their order) and process it as soon as the current
            // one finishes — instead of silently dropping it (#014976:
            // "dashboard shows 2 of 3 scanned").
            pending_scans.push(decodedText);
            updateTicketScannerInfoArea("<center>"+__("Next ticket queued — finishing current scan…", 'event-tickets-with-ticket-scanner')+'</center>');
            return;
        }
        // Route every scan through the queue so the deliberate hold after the
        // previous result applies uniformly — direct scans and queued ones.
        pending_scans.push(decodedText);
        drainPendingScan();
    }

    function startScanProcessing(decodedText) {
        // Same-code dedup (also guards the queue drain against a still-framed
        // ticket being processed twice): skip if this exact code was just
        // handled within 10 seconds.
        if (system.last_scanned_ticket.code == decodedText && system.last_scanned_ticket.timestamp + RESCAN_WAIT_SECONDS > time()) {
            drainPendingScan();
            return;
        }
        loadingticket = true;
        system.last_scanned_ticket = {code: decodedText, timestamp: time()};
        updateLastScanTime();

        // A pending calm-echo dismissal (scannerCalmEchoSeconds) belongs to
        // the PREVIOUS scan result — cancel it here so it can never clobber
        // this or the next scan's output (La Fonte Vienna: the echo must not
        // block or overwrite following scans).
        if (system._calmEchoTimer) {
            window.clearTimeout(system._calmEchoTimer);
            system._calmEchoTimer = null;
        }

        // Make the successful READ unmistakable (Saso 2026-09-11): green frame
        // like the Swiss card terminals + explicit "waiting for server" text.
        // The operator sees: scan registered, now the server answer is pending.
        clearScanSuccessFrame();
        showScanSuccessFrame();
        hideScanFeedback();
        $("#reader_output").html('<div style="padding:6px;text-align:center;"><b style="color:#16a34a;">'+__('Code read', 'event-tickets-with-ticket-scanner')+'</b> — '+__('sending to server, please wait…', 'event-tickets-with-ticket-scanner')+'</div>');

        // Self-redeem echo (git history: see PRs about the echo path): this
        // device redeemed this code earlier in the session (scan & redeem,
        // camera kept framing the ticket). Show a calm confirmation instead
        // of re-redeeming and scaring the operator with a red "already used".
        // EXCEPT for multi-redeem tickets that still have redeem capacity
        // left (git history: see the multi-redeem-echo fix). For those
        // tickets the operator explicitly re-scanned to redeem the next
        // member — fall through to the normal
        // retrieveTicket() path that triggers another server-side redeem.
        if (self_redeemed_this_session[decodedText]) {
            let _d = self_redeemed_this_session[decodedText];
            if (_d && _d.data && typeof canTicketBeRedeemed === 'function' && canTicketBeRedeemed(_d.data)) {
                // Multi-redeem with capacity left — do NOT show the echo,
                // do NOT call finishScanLifecycle(). The scan is a deliberate
                // re-scan for the next guest. Drop the cached session entry
                // (it is misleading now: that slot is "redeemed", but the
                // server is about to add another one) and process the code
                // normally.
                delete self_redeemed_this_session[decodedText];
                if (system.last_scanned_ticket.code === decodedText) {
                    system.last_scanned_ticket = {code: '', timestamp: 0};
                }
                // Drain refuses to run while a scan is flagged in-flight —
                // but this early-return path IS the in-flight scan. Release
                // the flag so the re-queued code is actually processed
                // (retrieveTicket → next slot redeem). See git history.
                loadingticket = false;
                pending_scans.push(decodedText);
                drainPendingScan();
                return;
            }
            let _ret = (_d && _d.data && _d.data._ret) ? _d.data._ret : null;
            // Calm-echo configuration (owner options scannerCalmEcho /
            // scannerCalmEchoSeconds, customer case La Fonte Vienna): green =
            // today's behavior; red/orange = echo in a warning color; off =
            // no echo at all; seconds > 0 = echo only within a short window
            // after the redeem. Off or an expired window falls through to
            // the NORMAL flow — the server answers "already redeemed" (red)
            // exactly like for any other re-scan, so a QR code that was
            // passed on to a second person is never waved through on a
            // green screen. The state itself was never wrong (no double
            // counting) — only the signal and its lifetime were.
            var _echoMode = ticket_scanner_operating_option.scannerCalmEcho || 'green';
            var _echoSecs = parseInt(ticket_scanner_operating_option.scannerCalmEchoSeconds, 10);
            if (isNaN(_echoSecs) || _echoSecs < 0) _echoSecs = 0;
            var _echoLive = true;
            if (_echoMode == "off") {
                _echoLive = false;
            } else if (_echoSecs > 0) {
                var _echoTs = (_d && typeof _d.ts === 'number') ? _d.ts : 0;
                if (_echoTs && Date.now() - _echoTs > _echoSecs * 1000) _echoLive = false;
            }
            if (!_echoLive) {
                // Echo off or window over: drop the session entry so this
                // re-scan (and every later one) takes the normal path.
                delete self_redeemed_this_session[decodedText];
            } else {
            var _echoColor = 'green';
            if (_echoMode == 'red') _echoColor = 'red';
            else if (_echoMode == 'orange') _echoColor = 'orange';
            // green keeps the historic inline accent; red uses the shared
            // error accent class (no inline color:red styles — B1 rule) and
            // orange the warning accent class, so the colors also stay
            // readable on top of the full-screen feedback layer.
            var _echoHead = '<h3 style="color:green !important;">';
            if (_echoMode == 'red') _echoHead = '<h3 class="saso-scan-msg-error">';
            else if (_echoMode == 'orange') _echoHead = '<h3 class="saso-scan-msg-warning">';
            clearAreas();
            $("#reader_output").html('');
            let _echo = $('<div style="text-align:center;">'+_echoHead+__('Redeemed', 'event-tickets-with-ticket-scanner')+'</h3><p>'+__('This ticket was already redeemed by this scanner a moment ago', 'event-tickets-with-ticket-scanner')+(_d && _d.date ? ' ('+_d.date+')' : '')+'.</p></div>');
            updateTicketScannerInfoArea(_echo);
            // Multi-redeem tickets (e.g. 10 redeems): allow deliberate further
            // redeems of the SAME code without waiting for the dedup window —
            // via the redeem button, not by re-scanning (Saso 2026-09-11).
            if (_ret && _d && _d.data && typeof canTicketBeRedeemed === 'function' && canTicketBeRedeemed(_d.data)) {
                let _btns = $('<div style="text-align:center;margin-top:8px;">').appendTo(_echo);
                buildRedeemButton(_d.data, true).appendTo(_btns);
            }
            vibrateOnResult(true);
            showScanFeedback(_echoColor == 'red' ? 'error' : (_echoColor == 'orange' ? 'warning' : 'success'));
            // Time window (scannerCalmEchoSeconds > 0): the echo disappears
            // after this time and the scanner returns to its normal state —
            // the next scan must be possible again (La Fonte Vienna). The
            // dismissal never clobbers a newer scan: startScanProcessing()
            // cancels the pending timer and the callback skips while a scan
            // is in flight or a newer scan took over the info area.
            if (_echoSecs > 0) {
                var _echoScanTs = system.last_scanned_ticket ? system.last_scanned_ticket.timestamp : 0;
                if (system._calmEchoTimer) window.clearTimeout(system._calmEchoTimer);
                system._calmEchoTimer = window.setTimeout(()=>{
                    system._calmEchoTimer = null;
                    if (loadingticket) return;
                    if (system.last_scanned_ticket && system.last_scanned_ticket.timestamp !== _echoScanTs) return;
                    updateTicketScannerInfoArea('');
                    hideScanFeedback();
                }, _echoSecs * 1000);
            }
            showScanNextTicketButton();
            finishScanLifecycle();
            return;
            }
        }

        if (qrScanner != null) {
            //qrScanner.stop(); // faster if not executed
        }

        // store setting to cookies / or browser storage
        if (!ticket_scanner_operating_option.ticketScannerDontRememberCamChoice && html5QrcodeScanner != null) {
            _storeValue("ticketScannerCameraId", html5QrcodeScanner.persistedDataManager.data.lastUsedCameraId, 365);
        }

        updateTicketScannerInfoArea("<center>"+sprintf(/* translators: %s: ticket number */__("found %s", 'event-tickets-with-ticket-scanner'), decodedText)+'</center>');
        // handle the scanned code as you like, for example:
        //console.log(`Code matched = ${decodedText}`, decodedResult);
        $("#reader_output").html(__("...loading...", 'event-tickets-with-ticket-scanner'));
        //window.location.href = "?code="+encodeURIComponent(decodedText) + (ticket_scanner_operating_option.redeem_auto ? "&redeemauto=1" : "");

        let token = null;
        try {
            token = JSON.parse(decodedText);
        } catch(e) {}
        if (token != null && typeof token == "object") {
            if (token.type && token.type == "auth") {
                setAuthToken(token);
                clearAreas();
                $("#reader_output").html('');
                updateTicketScannerInfoArea('<h1 style="color:green !important;">'+__("Auth Token Set", 'event-tickets-with-ticket-scanner')+'</h3>');
                window.setTimeout(()=>{
                    showScanNextTicketButton();
                }, 350);
            } else {
                renderInfoBox(__("Scan error", 'event-tickets-with-ticket-scanner'), __("QR code content unknown. Can not extract data correctly. Please try a QR code of a ticket.", 'event-tickets-with-ticket-scanner'), showScanNextTicketButton);
            }
        } else {
            /*
            // not working with QRScanner? or the other scanner. Somehow content is not recognized correctly or not send. maybe a config value to be set. Because with text in it, the scanner is returning an empty string
            // extract the public ticket number from the token. format is CRC32(TIMESTAMP)-ORDERID-TICKETNUMBER.
            // the public ticket number can be part of text in the qr code, so we need to extract it.
            if (decodedText.length > 12) {
                debugger;
                // format: NUMBER-NUMBER-TICKETNUMBER , TICKETNUMBER can be text and numbers
                // example: 2523448324-671-ticket_2025052808_dc_XYJBSSAZGZBHENY
                reg = /\b\d+-\d+-[A-Za-z0-9_]+\b/g;
                console.log("decodedText: "+decodedText);
                let matches = decodedText.match(reg);
                if (matches && matches.length > 3) {
                    decodedText = matches[0]; // the ticket number is the third match
                }
                console.log("extracted ticket number from QR code: "+decodedText);
                retrieveTicket(decodedText);
            } else {
                if (decodedText != "") {
                    renderInfoBox(__("Scan error", 'event-tickets-with-ticket-scanner'), "Cannot find the public ticket number in the QR code. Please try a QR code of a ticket.", showScanNextTicketButton);
                }
            }
            */
            if (decodedText != "") {
                // Global owner setting: ignore QR codes that cannot be a ticket code
                // (vCard contact code, foreign URL) silently - no error message, no
                // server request. Everything that could be a ticket code is always
                // sent to the server, so a valid code is never lost.
                if (ticket_scanner_operating_option.ticketScannerIgnoreForeignQrCodes
                    && !couldBeTicketCode(decodedText)) {
                    clearAreas();
                    $("#reader_output").html('');
                } else {
                    retrieveTicket(decodedText);
                }
            } else {
                renderInfoBox(__("Scan error", 'event-tickets-with-ticket-scanner'), __("Cannot find the public ticket number in the QR code. Please try a QR code of a ticket.", 'event-tickets-with-ticket-scanner'), showScanNextTicketButton);
            }
        }

        if (html5QrcodeScanner != null) {
            window.setTimeout(()=>{
                    html5QrcodeScanner.clear().then((ignore) => {
                        // QR Code scanning is stopped.
                        // reload the page with the ticket info and redeem button
                        //console.log("stop success");
                    }).catch((err) => {
                        // Stop failed, handle it.
                        //console.log("stop failed");
                    });
            }, 250);
        }
      }

    function isMobileScannerView() {
        return (window.matchMedia && window.matchMedia('(max-width: 719px)').matches)
            || window.innerWidth <= 719;
    }
    function applyMobilePreviewHeight(videoEl) {
        if (!isMobileScannerView()) return;
        var v = videoEl || document.querySelector('#reader video');
        if (!v) return;
        v.style.height = '50vh';
        v.style.objectFit = 'cover';
    }
    function stopCameraCompletely() {
        if (qrScanner != null) {
            try { qrScanner.stop(); } catch (e) { /* already stopped */ }
            try { qrScanner.destroy(); } catch (e) { /* already destroyed */ }
            qrScanner = null;
        }
        if (html5QrcodeScanner != null) {
            try { html5QrcodeScanner.stop(); } catch (e) { /* legacy path */ }
            try { html5QrcodeScanner.clear(); } catch (e) { /* legacy path */ }
            html5QrcodeScanner = null;
        }
    }
    function startScanner() {
        if (!ticket_scanner_operating_option.redeem_auto) updateTicketScannerInfoArea("");
        $("#reader_output").html("");
        loadingticket = false;
        clearScanSuccessFrame();
        drainPendingScan();

        if (system.PARA.useoldticketscanner) {
            startScanner_html5QrcodeSCanner();
        } else {
            startScanner_QRScanner();
        }
    }

    /**
     * Green success frame around the scan area — like the card terminals in
     * Switzerland: the moment the code is read, the frame lights up so the
     * operator KNOWS the scan was registered and only the server answer is
     * pending (Saso 2026-09-11).
     */
    function showScanSuccessFrame() {
        $('#reader').css({
            'border': '10px solid #16a34a',
            'border-radius': '12px',
            'box-sizing': 'border-box',
            'transition': 'border-color 0.15s ease'
        });
    }
    function clearScanSuccessFrame() {
        $('#reader').css('border', 'none');
    }

    /**
     * Central end point of a scan lifecycle: releases the in-flight lock,
     * starts the deliberate 1-second hold (operator sees the result), then
     * drains the next queued scan — never losing it (#014976).
     */
    function finishScanLifecycle() {
        loadingticket = false;
        scan_hold_until = Date.now() + 1000;
        drainPendingScan();
    }

    /**
     * Processes the next queued scan (if any) after the previous one finished.
     * Called from every end point of a scan lifecycle (scanner restart, retrieve
     * done/error, redeem done/error) — a queued scan must never be lost, no
     * matter which path the previous one took (#014976). Respects the
     * deliberate hold: the next scan starts only after the operator had a
     * second to see the previous result.
     */
    function drainPendingScan() {
        if (loadingticket) return;
        if (pending_scans.length === 0) return;
        let next = pending_scans.shift();
        let delay = Math.max(50, scan_hold_until - Date.now());
        window.setTimeout(()=>{
            startScanProcessing(next);
        }, delay);
    }
    function startScanner_QRScanner() {
        let deviceId = _loadValue("ticketScannerCameraId");
        let v_id = 'saso_eventtickets_qr-video';
        let camlist_id = 'saso_eventtickets_camList';
        let start_cam = false;
        if (document.getElementById(v_id) == null) {
            $("#reader").html("");
            start_cam = true;
            $('#reader').append('<video id="'+v_id+'" style="width:100%" disablepictureinpicture playsinline></video>');
            applyMobilePreviewHeight(document.getElementById(v_id));
            $('<select id="'+camlist_id+'" style="width: 100%;"></select>').appendTo($('#reader')).on("change", event=>{
                _storeValue("ticketScannerCameraId", event.target.value, 365);
                qrScanner.setCamera(event.target.value);//.then(updateFlashAvailability);
            });
            let btn = $('<button class="button-ticket-options">').text(__('Stop Camera', 'event-tickets-with-ticket-scanner')).appendTo($('#reader')).on("click", event=>{
                qrScanner.stop();
                qrScanner.destroy();
                qrScanner = null;
                btn.css("display", "none");
                btn_start.css("display", "block");
            });

// flashlight button
/*
https://github.com/nimiq/qr-scanner
Flashlight support
On supported browsers, you can check whether the currently used camera has a flash and turn it on or off. Note that hasFlash should be called after the scanner was successfully started to avoid the need to open a temporary camera stream just to query whether it has flash support, potentially asking the user for camera access.

qrScanner.hasFlash(); // check whether the browser and used camera support turning the flash on; async.
qrScanner.isFlashOn(); // check whether the flash is on
qrScanner.turnFlashOn(); // turn the flash on if supported; async
qrScanner.turnFlashOff(); // turn the flash off if supported; async
qrScanner.toggleFlash(); // toggle the flash if supported; async.
*/

            let btn_start = $('<button class="button-ticket-options button-primary" style="display:none;">').text(__("Start Camera", 'event-tickets-with-ticket-scanner')).appendTo($('#reader')).on("click", event=>{
                btn_start.css("display", "none");
                btn.css("display", "block");
                startScanner();
            });
        }

        if (qrScanner != null) {
            qrScanner.stop();
            qrScanner.destroy();
        }
        qrScanner = new QrScanner(
            document.getElementById(v_id),
            result => {
                onScanSuccess(result.data, result);
            },
            { highlightScanRegion: true,
            highlightCodeOutline: true,
            willReadFrequently:true,
            /* your options or returnDetailedScanResult: true if you're not specifying any other options */ }
        );

        if (deviceId != null && deviceId != "" && !ticket_scanner_operating_option.ticketScannerDontRememberCamChoice) {
            qrScanner.setCamera(deviceId);
        }

        if (start_cam) {
            qrScanner.start().then(() => {
                applyMobilePreviewHeight();
                //updateFlashAvailability();
                // List cameras after the scanner started to avoid listCamera's stream and the scanner's stream being requested
                // at the same time which can result in listCamera's unconstrained stream also being offered to the scanner.
                // Note that we can also start the scanner after listCameras, we just have it this way around in the demo to
                // start the scanner earlier.
                QrScanner.listCameras(true).then(cameras => cameras.forEach(camera => {
                    const option = document.createElement('option');
                    option.value = camera.id;
                    option.text = camera.label;
                    if (camera.id == deviceId) {
                        option.selected = true;
                    }
                    $('#'+camlist_id).append(option);
                }));
            });
        } else {
            qrScanner.start();
        }
    }
    function startScanner_html5QrcodeSCanner() {
        if (html5QrcodeScanner == null) {
            let options = { fps: 25, qrbox: {width: 250, height: 250} };
            let deviceId = _loadValue("ticketScannerCameraId");
            if (deviceId != null && deviceId != "" && !ticket_scanner_operating_option.ticketScannerDontRememberCamChoice) {
                options.deviceId = {exact: deviceId}; // deviceId: { exact: cameraId}
            }
            html5QrcodeScanner = new Html5QrcodeScanner("reader",
                        options,
                        /* verbose= */ false);
        }
        //html5QrcodeScanner.render(onScanSuccess, onScanFailure);
        html5QrcodeScanner.render(onScanSuccess);
        applyMobilePreviewHeight();
        window.qrs = html5QrcodeScanner;
    }

    function showScanNextTicketButton() {
        let skip = ticket_scanner_operating_option.ticketScannerStartCamWithoutButtonClicked;
        let div = $('<div>');
        $('#reader').css("border", "none").html(div);
        if (skip) {
            startScanner();
        } else {
            if (ticket_scanner_operating_option.ticketScannerStopCameraWhenPreviewHidden) {
                stopCameraCompletely();
            }
            let btngrp = $('<div>').css("text-align", 'center').appendTo(div);
            $('<button class="button-ticket-options button-primary">').html(__("Scan next Ticket", 'event-tickets-with-ticket-scanner')).on("click", e=>{
                clearAreas();
                clearOrderInfos();
                startScanner();
            }).appendTo(btngrp);
            if (system.status == "retrieved") {
                buildRedeemButton(system.last_scanned_ticket.data, false).appendTo(btngrp);
            }
            // After a redeem, keep the "Ticket Info" button visible so the
            // operator can re-open the same ticket data without scanning
            // again. The HTML is held in memory by displayTicketInfo().
            if (system.status == "redeemed" && system._ticketInfoHtml) {
                $('<button class="button-ticket-options">').html(_x('Ticket Info', 'label', 'event-tickets-with-ticket-scanner')).on('click', e=>{
                    showTicketInfoOverlay();
                }).appendTo(btngrp);
            }
            // Multi-pass: if the ticket allows more redeems and the
            // operator wants to validate the same ticket again (e.g.
            // for split entry, multiple-day events, validation counts),
            // offer "Redeem again" without forcing a re-scan.
            if (system.status == "redeemed"
                    && system.last_scanned_ticket.data
                    && canTicketBeRedeemed(system.last_scanned_ticket.data)) {
                buildRedeemButton(system.last_scanned_ticket.data, true).appendTo(btngrp);
            }
            if (qrScanner != null) {
                $('<button class="button-ticket-options">').html(__("Stop camera", 'event-tickets-with-ticket-scanner')).on("click", e=>{
                    qrScanner.stop();
                    qrScanner.destroy();
                    qrScanner = null;
                    $(e.target).css("display", "none");
                }).appendTo(btngrp);
            }
        }
    }
    function showScanOptions() {
        let div = $('<div>');
        if (!ticket_scanner_operating_option.ticketScannerDontShowOptionControls) {
            let chkbox_speak = $('<input type="checkbox">').on("click", e=> {
                setSpeakCheckbox();
            }).appendTo(div);
            if (ticket_scanner_operating_option.speak) chkbox_speak.prop("checked", true);
            div.append(' '+__("Speak out loud redeem operation (BETA)", 'event-tickets-with-ticket-scanner'));
            div.append("<br>");

            let chkbox_vibrate = $('<input type="checkbox">').on("click", e=> {
                setVibrate();
            }).appendTo(div);
            if (ticket_scanner_operating_option.vibrate) chkbox_vibrate.prop("checked", true);
            div.append(' '+__("Vibrate on scan result", 'event-tickets-with-ticket-scanner'));
            div.append("<br>");

            let chkbox_redeem_button_at_top = $('<input type="checkbox">').on("click", e=>{
                setRedeemButtonAtTop();
                // Re-render the redeemed view so the button position follows immediately
                if (system.status == "redeemed" && system.last_scanned_ticket.data) {
                    displayTicketRedeemedInfo(system.last_scanned_ticket.data);
                }
            }).appendTo(div);
            if (ticket_scanner_operating_option.ticketScannerRedeemButtonAtTop) chkbox_redeem_button_at_top.prop("checked", true);
            div.append(' '+__("Redeem button at the top", 'event-tickets-with-ticket-scanner'));
            div.append("<br>");

            let chkbox_redeem_imediately = $('<input type="checkbox">').on("click", e=>{
                setRedeemImmediately();
            }).appendTo(div);
            if (ticket_scanner_operating_option.redeem_auto) chkbox_redeem_imediately.prop("checked", true);
            div.append(' '+__("Scan and Redeem immediately", 'event-tickets-with-ticket-scanner'));
            div.append("<br>");

            let chkbox_distractfree = $('<input type="checkbox">').on("click", e=>{
                setDistractFree();
                if (ticket_scanner_operating_option.distract_free) {
                    $('#ticket_info').css("display", "none");
                } else {
                    $('#ticket_info').css("display", "block");
                }
            }).appendTo(div);
            if (ticket_scanner_operating_option.distract_free) chkbox_distractfree.prop("checked", true);
            div.append(' '+__("Hide ticket information", 'event-tickets-with-ticket-scanner'));
            div.append("<br>");

            let chkbox_distractfree_showshortdesc = $('<input type="checkbox">').on("click", e=>{
                setDistractFreeShowShortDesc();
                if (system.status == "retrieved") {
                    displayTicketRetrievedInfo(system.last_scanned_ticket.data);
                } else if (system.status == "redeemed") {
                    displayTicketRedeemedInfo(system.data);
                }
            }).appendTo(div);
            if (ticket_scanner_operating_option.distract_free_show_short_desc) chkbox_distractfree_showshortdesc.prop("checked", true);
            div.append(' '+__("Display short description if ticket information is hidden", 'event-tickets-with-ticket-scanner'));
            div.append("<br>");

            let chkbox_ticketScannerStartCamWithoutButtonClicked = $('<input type="checkbox">').on("click", e=>{
                setStartCamWithoutButtonClicked(!ticket_scanner_operating_option.ticketScannerStartCamWithoutButtonClicked);
            }).appendTo(div);
            chkbox_ticketScannerStartCamWithoutButtonClicked.prop("checked", ticket_scanner_operating_option.ticketScannerStartCamWithoutButtonClicked);
            div.append(' '+__("Start cam to scan next ticket immediately", 'event-tickets-with-ticket-scanner'));
            div.append("<br>");

            $('<input type="checkbox">').on("click", e=>{
                window.location.href = "?code="+encodeURIComponent(system.code)
                    + (ticket_scanner_operating_option.redeem_auto ? "&redeemauto=1" : "")
                    + (system.PARA.useoldticketscanner ? "" : "&useoldticketscanner=1");
            }).prop("checked", system.PARA.useoldticketscanner).appendTo(div);
            div.append(' '+__("Use old ticket scanner library - compatibility mode", 'event-tickets-with-ticket-scanner'));
            div.append("<br>");

            $('<input type="checkbox">').on("click", e=>{
                window.location.href = "?code="+encodeURIComponent(system.code)
                    + (ticket_scanner_operating_option.redeem_auto ? "&redeemauto=1" : "")
                    + (system.PARA.useoldticketscanner ? "&useoldticketscanner=1" : "")
                    + (system.PARA.layout === "legacy" ? "" : "&layout=legacy");
            }).prop("checked", system.PARA.layout === "legacy").appendTo(div);
            div.append(' '+__("Use classic layout", 'event-tickets-with-ticket-scanner'));
        }

        $('<div style="margin-top:40px;">').append(system.INPUTFIELD).appendTo(div);
        if (typeof ticket_scanner_operating_option.auth == "object") div.append(system.AUTHTOKENREMOVEBUTTON);
        div.append(system.ADDITIONBUTTONS);
        addFullscreenButton(div);
        system.TIMEAREA = $('<div>');
        div.append(system.TIMEAREA);
        $('#reader_options').html(div);
    }

    function addFullscreenButton(container) {
        var el = document.documentElement;
        if (!el.requestFullscreen && !el.webkitRequestFullscreen) return;
        var btn = $('<button class="button-ticket-options">').html(__("Fullscreen", 'event-tickets-with-ticket-scanner'));
        btn.on("click", function() {
            if (!document.fullscreenElement && !document.webkitFullscreenElement) {
                if (el.requestFullscreen) el.requestFullscreen();
                else if (el.webkitRequestFullscreen) el.webkitRequestFullscreen();
            } else {
                if (document.exitFullscreen) document.exitFullscreen();
                else if (document.webkitExitFullscreen) document.webkitExitFullscreen();
            }
        });
        var onChange = function() {
            var isFs = !!(document.fullscreenElement || document.webkitFullscreenElement);
            btn.html(isFs ? __("Exit Fullscreen", 'event-tickets-with-ticket-scanner') : __("Fullscreen", 'event-tickets-with-ticket-scanner'));
        };
        document.addEventListener('fullscreenchange', onChange);
        document.addEventListener('webkitfullscreenchange', onChange);
        container.append(btn);
    }

    function vibrateOnResult(success) {
        if (navigator.vibrate && ticket_scanner_operating_option.vibrate) {
            if (!system.userInteracted) {
                $(document).one('pointerdown touchstart keydown click', function () {
                    system.userInteracted = true;
                    try { navigator.vibrate(success ? [200] : [100, 50, 100, 50, 100]); } catch (e) {}
                });
                return;
            }
            try {
                navigator.vibrate(success ? [200] : [100, 50, 100, 50, 100]);
            } catch (e) { /* vibration not supported */ }
        }
    }

    function getScannerVerdictColor(key) {
        var v = ticket_scanner_operating_option[key];
        if (typeof v !== 'string' || !Object.prototype.hasOwnProperty.call(SCANNER_VERDICT_COLORS, v)) v = SCANNER_COLOR_DEFAULTS[key] || 'white';
        return SCANNER_VERDICT_COLORS[v];
    }
    function scannerFeedbackTextColorFor(layerHex) {
        if (!layerHex) return '';
        var mode = ticket_scanner_operating_option.scannerFeedbackTextColor;
        if (typeof mode !== 'string' || ['white','black','auto'].indexOf(mode) === -1) mode = 'white';
        var light = (layerHex === SCANNER_VERDICT_COLORS.orange);
        var wantWhite = (mode === 'white') || (mode === 'auto' && !light);
        return wantWhite ? SCANNER_TEXT_COLORS.white : SCANNER_TEXT_COLORS.black;
    }
    function scannerVerdictPaintColor(key) {
        var hex = getScannerVerdictColor(key);
        if (!hex) return '';
        if (!ticket_scanner_operating_option.ticketScannerFullscreenColorFeedback) return hex;
        return scannerFeedbackTextColorFor(hex) || hex;
    }
    function scannerColorStyleAttr(hex, extra) {
        return ' style="' + (hex ? 'color:' + hex + ' !important;' : '') + (extra || '') + '"';
    }
    function resolveScanFeedbackHex(state, verdict) {
        if (state === 'warning') return SCANNER_VERDICT_COLORS.orange;
        var key;
        if (verdict === 'scanned') key = 'scannerScannedColor';
        else if (verdict === 'notredeemed') key = 'scannerNotRedeemedColor';
        else key = (state === 'success') ? 'scannerRedeemedColor' : 'scannerNotRedeemedColor';
        return getScannerVerdictColor(key);
    }

    /**
     * Full-viewport color feedback for the door staff (3.4.2): the WHOLE
     */
    function showScanFeedback(state, verdict) {
        hideScanFeedback();
        if (state !== 'success' && state !== 'error' && state !== 'warning') return;
        if (!ticket_scanner_operating_option.ticketScannerFullscreenColorFeedback) return;
        var hex = resolveScanFeedbackHex(state, verdict);
        if (!hex) return; // neutral verdict (white): no colour layer
        var $card = $('#reader').parent();
        if (!$card || $card.length === 0) return;
        $('body').append($('<div id="saso_scan_feedback_layer" class="saso-scan-feedback saso-scan-feedback--'+state+'" style="background-color:'+hex+';"></div>'));
        $card.addClass('saso-scan-feedback-front');
        var textColor = scannerFeedbackTextColorFor(hex);
        if (textColor) {
            $card.addClass('saso-scan-feedback-front--oncolor');
            $card.addClass(textColor === SCANNER_TEXT_COLORS.white ? 'saso-fb-text-white' : 'saso-fb-text-black');
        }
    }
    function hideScanFeedback() {
        $('#saso_scan_feedback_layer').remove();
        $('.saso-scan-feedback-front').removeClass('saso-scan-feedback-front saso-scan-feedback-front--oncolor saso-fb-text-white saso-fb-text-black');
    }
    function bindFeedbackResetOnButtonClick() {
        $(document).on(
            'click.buttonFeedbackReset',
            '.button-ticket-options, .saso-ticket-overlay__close, .seating-plan-modal-close',
            function () {
                hideScanFeedback();
            }
        );
    }
    // Classification for the retrieve (validate) flow: hard failures are
    // red, a redeemable ticket is green, warnings (e.g. a ticket handed out
    // without a shop order) and hand-over screens (CVV / proof) stay
    // neutral — exactly the states displayTicketRetrievedInfo() paints.
    function getRetrievedScanFeedbackState(data) {
        if (!data || !data._ret) return null;
        if (!data._ret.is_paid && !data._ret.is_without_order) return 'error';
        if (typeof canTicketBeRedeemed !== 'function' || !canTicketBeRedeemed(data)) return 'error';
        return 'success';
    }
    // Exposed for scanner-offline.js (same pattern as the button helper the
    // offline code probes): offline scans paint the same full-screen
    // feedback.
    window.sasoScannerShowScanFeedback = showScanFeedback;
    window.sasoScannerHideScanFeedback = hideScanFeedback;

    function addMetaTag(name, content) {
        let head = document.getElementsByTagName("head")[0];
        let metaTags = head.getElementsByTagName("meta");
        let contains = false;
        for (let i=0;i<metaTags.length;i++) {
            let tag = metaTags[i];
            if (tag.name == name) {
                tag.content = content;
                contains = true;
                break;
            }
        }
        if (!contains) {
            let metaTag = document.createElement("meta");
            metaTag.name = name;
            metaTag.content = content;
            head.appendChild(metaTag);
        }
    }

    function _storeValue(name, wert, days) {
        if (window.JAVAJSBridge && window.JAVAJSBridge.setItem) window.JAVAJSBridge.setItem(name, wert);
        else setCookie(name, wert, days);
    }
    function _loadValue(name) {
        if (window.JAVAJSBridge && window.JAVAJSBridge.getItem) return window.JAVAJSBridge.getItem(name);
        return getCookie(name);
    }
    function setCookie(cname, cvalue, exdays) {
      // Security (26.11.2026, Security-Sweep): the auth token (redeem rights +
      // the offline pack with all valid ticket codes) was stored in a plain
      // cookie without Secure/SameSite and was sent with every request of the
      // whole site (path=/). Now: value encoded, Secure where possible,
      // SameSite=Strict so it is not attached to cross-site requests.
      var d = new Date();
      if (!exdays) exdays = 30;
      d.setTime(d.getTime() + (exdays * 24 * 60 * 60 * 1000));
      var expires = "expires="+d.toUTCString();
      var secure = (window.location && window.location.protocol === "https:") ? ";Secure" : "";
      document.cookie = cname + "=" + encodeURIComponent(cvalue) + ";" + expires + ";path=/;SameSite=Strict" + secure;
    }
    function getCookie(cname) {
      var name = cname + "=";
      var ca = document.cookie.split(';');
      for(var i = 0; i < ca.length; i++) {
        var c = ca[i];
        while (c.charAt(0) === ' ') {
          c = c.substring(1);
        }
        if (c.indexOf(name) === 0) {
          // Security (26.11.2026, Security-Sweep): setCookie() encodes the value
          // now, so the counterpart has to decode it again — otherwise the
          // stored auth token would be read back mangled and the scanner
          // session would break.
          try {
            return decodeURIComponent(c.substring(name.length, c.length));
          } catch (e) {
            return c.substring(name.length, c.length);
          }
        }
      }
      return "";
    }
    function _getURLAndDateForAjax(action, myData, pcbf) {
        let _data = {};
        _data.action = action;
        _data.t = new Date().getTime();
        //if (system.nonce != '') _data._wpnonce = system.nonce;
        if (system.nonce != '') _data.nonce = system.nonce;
        pcbf && pcbf();
        //if (myData) for(var key in myData) _data['data['+key+']'] = myData[key];
        if (myData) for(var key in myData) _data[key] = myData[key];
        if (ticket_scanner_operating_option && ticket_scanner_operating_option.auth && ticket_scanner_operating_option.auth.code && ticket_scanner_operating_option.auth.code != "") {
            let key = "auth";
            if (Ajax_sasoEventtickets && Ajax_sasoEventtickets._params && Ajax_sasoEventtickets._params.auth) key = Ajax_sasoEventtickets._params.auth;
            _data[key] = ticket_scanner_operating_option.auth.code;
        }
        // scanner access key for the open mode (#015888): sent with every
        // scanner request (retrieve, redeem, badge download, offline pack).
        if (system.scanner_access_key && system.scanner_access_key != "") {
            _data.access_key = system.scanner_access_key;
        }
        if (system.nonce != '') {
            $.ajaxSetup({
                beforeSend: function(xhr) {
                    xhr.setRequestHeader('X-WP-Nonce', system.nonce);
                },
            });
        }

        // Pass through debug parameter if set in URL
        var urlParams = new URLSearchParams(window.location.search);
        if (urlParams.has('VollstartValidatorDebug')) {
            _data['VollstartValidatorDebug'] = urlParams.get('VollstartValidatorDebug') || '1';
        }

        let url = myAjax.url;
        if (IS_PRETTY_PERMALINK_ACTIVATED == false) {
            url = myAjax.non_pretty_permalink_url;
        }
        url += action;
        return {url:url, data:_data};
    }
	function _downloadFile(action, myData, filenameToStore, cbf, ecbf, pcbf) {
        let call_data = _getURLAndDateForAjax(action, myData, pcbf);
        let params = "";
        for(let key in call_data.data) {
            params += key+"="+encodeURIComponent(call_data.data[key])+"&";
        }
		let url = call_data.url+'?'+params;
		//window.location.href = url;
		ajax_downloadFile(url, filenameToStore, cbf);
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
    function _makeGet(action, myData, cbf, ecbf, pcbf) {
        let call_data = _getURLAndDateForAjax(action, myData, pcbf);
        //console.log(call_data);
        $.get( call_data.url, call_data.data, response=>{
            if (typeof response == "string") {
				response = JSON.parse(response);
			}
            if (response && response.data && response.data.nonce) {
                system.last_nonce_check = new Date().getTime();
                system.nonce = response.data.nonce;
            }
            if (!response.success) {
                if (ecbf) ecbf(response);
                else {
                    let msg = (typeof response.data !== "undefined" && response.data.status ? response.data.status : '') + " " + (response.data.message ? response.data.message : '');
                    renderFatalError(escapeHtml(msg.trim()));
                }
            } else {
                cbf && cbf(response.data);
            }
        }, "json").always(jqXHR=>{
            if(jqXHR.status == 401 || jqXHR.status == 403) {
                if (jqXHR.responseJSON && jqXHR.responseJSON.code == 'rest_scanner_access_key') {
                    promptScannerAccessKey(jqXHR.responseJSON.message);
                    return;
                }
                renderFatalError(__("Access rights missing. Please login first.", 'event-tickets-with-ticket-scanner') + " "+(jqXHR.responseJSON && jqXHR.responseJSON.message ? jqXHR.responseJSON.message : '') );
            }
            if(jqXHR.status == 400) {
                renderFatalError(jqXHR.responseJSON.message);
            }
        });
    }
    function _makePost(action, myData, cbf, ecbf, pcbf) {
        let call_data = _getURLAndDateForAjax(action, myData, pcbf);
        $.post( call_data.url, call_data.data, response=>{
            if (typeof response == "string") {
				response = JSON.parse(response);
			}
            if (response && response.data && response.data.nonce) {
                system.last_nonce_check = new Date().getTime();
                system.nonce = response.data.nonce;
            }
            if (!response.success) {
                if (ecbf) ecbf(response);
                else {
                    let msg = (response.data.status ? response.data.status : '') + " " + (response.data.message ? response.data.message : '');
                    renderFatalError(escapeHtml(msg.trim()));
                }
            } else {
                cbf && cbf(response.data);
            }
        }, "json").always(jqXHR=>{
            if(jqXHR.status == 401 || jqXHR.status == 403) {
                if (jqXHR.responseJSON && jqXHR.responseJSON.code == 'rest_scanner_access_key') {
                    promptScannerAccessKey(jqXHR.responseJSON.message);
                    return;
                }
                renderFatalError(__("Access rights missing. Please login first.", 'event-tickets-with-ticket-scanner') + " " + (jqXHR.responseJSON && jqXHR.responseJSON.message ? jqXHR.responseJSON.message : '') );
            }
            if(jqXHR.status == 400) {
                renderFatalError(jqXHR.responseJSON.message);
            }
        });
    }
    function _getSpinnerHTML() {
        return '<span class="lds-dual-ring"></span>';
    }
    /**
     * Open scanner mode requires an access key (#015888). The REST permission
     * check answers 401 rest_scanner_access_key when the key is missing,
     * wrong, or not configured. Ask the operator once, store the key per
     * device (localStorage) and ask to re-scan — every subsequent request
     * carries it via _getURLAndDateForAjax().
     */
    function promptScannerAccessKey(serverMessage) {
        if ($('#sasoet_scanner_access_key_dialog').length) return; // already open
        let intro = __("This scanner requires an access key. Enter the key the event organizer gave you.", 'event-tickets-with-ticket-scanner');
        if (serverMessage) intro = escapeHtml(serverMessage);
        let dlg = $('<div id="sasoet_scanner_access_key_dialog" style="padding:10px"><p style="margin-bottom:10px">' + intro + '</p><input type="password" id="sasoet_scanner_access_key_input" style="width:100%;padding:8px;box-sizing:border-box" autocomplete="off" /></div>');
        dlg.dialog({
            title: __("Scanner access key", 'event-tickets-with-ticket-scanner'),
            modal: true,
            minWidth: 420,
            buttons: [
                {text: __("Save and scan again", 'event-tickets-with-ticket-scanner'), click: function() {
                    let key = $('#sasoet_scanner_access_key_input', this).val().trim();
                    if (key) {
                        system.scanner_access_key = key;
                        try { window.localStorage.setItem('sasoet_scanner_access_key', key); } catch (e) {}
                    }
                    $(this).dialog("close");
                    dlg.remove();
                    clearAreas();
                    renderFatalError(__("Access key saved. Please scan the ticket again.", 'event-tickets-with-ticket-scanner'));
                }},
                {text: __("Cancel", 'event-tickets-with-ticket-scanner'), click: function() { $(this).dialog("close"); dlg.remove(); }}
            ]
        });
    }
    /**
     * Append the redeem-counter block (max amount / usage / per-day /
     * confirmed-check) to an existing jQuery container. Used in both
     * the un-redeemed detail view and the post-redeem status view so
     * the operator sees the same numbers regardless of where they are
     * in the flow. Safe to call when data is partial (e.g. a re-scan
     * mid-redeem) — missing fields just mean the row is skipped.
     */
    function appendRedeemCounters(container, data) {
        if (!data || !data._ret || !data.metaObj || !data.metaObj.wc_ticket) return;
        if (data._ret._options && data._ret._options.displayConfirmedCounter) {
            $('<div>').html(sprintf(/* translators: %s: confirmed check counter */__('Confirmed: <b>%s</b>', 'event-tickets-with-ticket-scanner'), data.metaObj.confirmedCount)).appendTo(container);
        }
        $('<div>').html(sprintf(/* translators: %s: max redeem amount */__('Max Redeem Amount for this ticket: <b>%s</b>', 'event-tickets-with-ticket-scanner'), data._ret.max_redeem_amount)).appendTo(container);
        // Always show the "Redeem usage: X of Y" line, even when the max
        // amount is 1 (single-use ticket). The operator needs the same
        // number on every ticket - a 1-of-1 line is just as informative as
        // a 10-of-100 line. Hiding it for single-use tickets used to make
        // the count quietly disappear on the most common ticket type.
        $('<div>').html(sprintf(/* translators: 1: redeemd tickets 2: max redeem */__('Redeem usage: <b>%1$d</b> of <b>%2$d</b>', 'event-tickets-with-ticket-scanner'), data.metaObj.wc_ticket.stats_redeemed.length, data._ret.max_redeem_amount)).appendTo(container);
        if (data._ret.max_redeem_per_day > 0) {
            $('<div>').html(sprintf(/* translators: 1: redeems used today 2: max per day */__('Redeems today: <b>%1$d</b> of <b>%2$d</b>', 'event-tickets-with-ticket-scanner'), data._ret.redeems_today, data._ret.max_redeem_per_day)).appendTo(container);
        }
    }
    function _getSeatInfoHtml(obj) {
        if (!obj.seat_label || obj.seat_label == "") {
            return '';
        }
        let seatText = '';
        if (obj.seat_label_text && obj.seat_label_text != '') {
            seatText = escapeHtml(obj.seat_label_text) + ": ";
        }
        // The seat label / category / description are guest-controlled (posted
        // with the seat selection form field). Escape them before they are
        // concatenated into HTML. CVE-2026-137139.
        seatText += "<b>" + escapeHtml(obj.seat_label);
        if (obj.seat_category && obj.seat_category != "") {
            seatText += " (" + escapeHtml(obj.seat_category) + ")";
        }
        seatText += "</b>";
        if (obj.seating_plan_name && obj.seating_plan_name != "") {
            seatText += " - " + escapeHtml(obj.seating_plan_name);
        }
        if (obj.seat_desc && obj.seat_desc != "") {
            seatText += "<br><small>" + escapeHtml(obj.seat_desc) + "</small>";
        }
        return seatText;
    }
    function makeDateFromString(timestring, timezone_id) {
        let d = new Date(timestring);
        return new Date(d.toLocaleString('en', {timeZone: timezone_id}));
    }
    function makeDate(timestamp, timezone_id) {
        let d = new Date();
        d.setTime(timestamp);
        return new Date(d.toLocaleString('en', {timeZone: timezone_id}));
    }
    function time(timezone_id, timestamp) {
        let d = new Date();
        if (timestamp) {
            d.setTime(timestamp);
        }
        if (timezone_id && timezone_id.indexOf("/") > 0) {
            d = new Date(d.toLocaleString('en', {timeZone: timezone_id}));
        }
        return parseInt(d.getTime() / 1000);
    }
	function parseDate(str){
		if (!str) return null;
		return new Date(str.split(' ')[0].replace(/-/g,"/"));
	}
	function parseDateAndText(str, format) {
		return Date2Text(parseDate(str).getTime(), format);
	}
	function DateTime2Text(millisek) {
		return Date2Text(millisek, system.format_datetime ? system.format_datetime : "d.m.Y H:i");
	}
	function Date2Text(millisek, format, timezone_id) {
		if (!millisek)
			millisek = time(timezone_id) * 1000;
		var d = new Date(millisek);
		if (!format)
			//format = system.format_date ? system.format_date : "%d.%m.%Y";
            format = system.format_date ? system.format_date : "d.m.Y";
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
    function renderInfoBox(title, content, cbf) {
        let _options = {
            title: title,
            modal: true,
            minWidth: 400,
            minHeight: 200,
            buttons: [{text:_x('Ok', 'label', 'event-tickets-with-ticket-scanner'), click:function(){
                $(this).dialog("close");
                $(this).html("");
                clearAreas();
                $('#ticket_info').html(content);
                $('#reader').html("");
                if (cbf) cbf();
            }}]
        };
        if (typeof content !== "string") content = JSON.stringify(content);
        let dlg = $('<div/>').html(content);
        dlg.dialog(_options);
        return dlg;
    }
    function renderFatalError(content, cbf) {
        return renderInfoBox('Error', content, cbf);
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
    function clearOrderInfos() {
        $('#order_info').html("");
    }
    function clearAreas() {
        $('#ticket_info_btns').html('');
        $('#ticket_add_info').html('');
        $('#ticket_info').html('');
        updateTicketScannerInfoArea('');
        $('#ticket_info_retrieved').html('');
    }
    function retrieveTicket(code, redeemed, cbf) {
        clearAreas();
        system.currentCVV = ''; // reset stale CVV from prior scan — Task 13 review fix
        window.scrollBy(0,0);
        let div = $('#ticket_info').html(_getSpinnerHTML());
        div.css("display", "block");

        // check if the code is URL
        if (code.length > 12) {
            if (code.substring(0,5).toLowerCase() == "https") {
                if (code.substring(0,8).toLowerCase() == "https://" || (code.length > 14 && code.substring(0,14).toLowerCase() == "https%3A%2F%2F")) {
                    // extract code from URL
                    let url = code;
                    let pos = url.lastIndexOf("code=");
                    if (pos > 0) {
                        code = url.substring(pos + 5);
                    } else {
                        pos = url.toLowerCase().lastIndexOf("code%3d");
                        if (pos > 0) {
                            code = url.substring(pos + 7);
                        }
                    }
                }
            }
        }
        if (code == "") {
            alert(__("no code found", 'event-tickets-with-ticket-scanner'));
            showScanNextTicketButton();
            return;
        }

        // check if the code is an order, then transform it to ordertickets
        if (code.startsWith("order-")) {
            code = "ordertickets-" + code.substring(6);
        }

        let redeem = ticket_scanner_operating_option.redeem_auto;
        if (redeemed == true) {
            redeem = false; // is already redeemed
        }
        system.last_scanned_ticket.auto_redeem = redeem;
        _makeGet('retrieve_ticket', {'code':code, 'redeem':redeem ? 1 : 0}, data=>{
            if (ticket_scanner_operating_option.distract_free) {
                div.css("display", "none");
            }

            // CVV gate: short-circuit before normal retrieved flow
            if (data && data.requires_cvv === true) {
                system.code = code;
                if (data.locked === true) {
                    system.status = 'locked';
                    showLockedScreen(data);
                } else {
                    system.status = 'awaiting_cvv';
                    showCVVPrompt(data);
                }
                cbf && cbf();
                clearScanSuccessFrame();
                // The scan lifecycle ends at the hand-over screen — the CVV
                // submit runs its own flow. Release the lock so the operator
                // can scan the next guest if this customer walks away.
                finishScanLifecycle();
                return;
            }

            // Proof gate: discounted ticket (proof_required) that has NOT been
            // redeemed yet — the operator must confirm the eligibility check at
            // the door before the ticket may be redeemed. Server-side gated:
            // redeem=1 without proof_ok=1 returned the ticket unredeemed.
            if (data && data._ret && parseInt(data._ret.proof_required, 10) === 1
                && typeof data._ret.redeem_operation === "undefined"
                && !(data.metaObj && data.metaObj.wc_ticket && data.metaObj.wc_ticket.redeemed_date)) {
                system.code = code;
                system.status = 'awaiting_proof';
                showProofPrompt(code, data);
                cbf && cbf();
                clearScanSuccessFrame();
                // The scan lifecycle ends at the hand-over card — the proof
                // confirm runs its own flow. Release the lock so the operator
                // can scan the next guest if this customer walks away.
                finishScanLifecycle();
                return;
            }

            system.status = "retrieved";
            system.data = data;
            system.last_scanned_ticket.data = data;
            system.code = code; // falls per code überschrieben wurde

            if (typeof data.order_infos !== "undefined" && data.order_infos.is_order_ticket) {
                system.format_datetime = data.option_displayDateTimeFormat;
                system.format_date = data.option_displayDateFormat;
                system.format_time = data.option_displayTimeFormat;
                displayOrderTicketInfo(data);
                showScanNextTicketButton();
            } else {
                system.format_datetime = data._ret.option_displayDateTimeFormat;
                system.format_date = data._ret.option_displayDateFormat;
                system.format_time = data._ret.option_displayTimeFormat;
                displayTicketInfo(data);
                displayTicketRetrievedInfo(data);
                displayTicketAdditionalInfos(data);

                $("#reader_output").html("");
                if(!redeemed && ticket_scanner_operating_option.redeem_auto && typeof data._ret.redeem_operation !== "undefined") {
                    // display redeem operation
                    //redeemTicket(code);
                    displayRedeemedInfo(code, data._ret.redeem_operation);
                } else {
                    showScanNextTicketButton();
                }
            }

            cbf && cbf();
            clearScanSuccessFrame();
            finishScanLifecycle();
        }, response=>{
            clearAreas();
            $("#reader_output").html('');
            clearScanSuccessFrame();
            updateTicketScannerInfoArea('<h1 class="saso-scan-msg-error">'+escapeHtml(response.data)+'</h3>');
            showScanFeedback('error');
            showScanNextTicketButton();
            cbf && cbf();
            drainPendingScan();
        });
    }
    // ── CVV prompt / hand-over / hand-back / locked ──────────────────────────

    /**
     * Proof gate card: discounted ticket (proof_required) — the operator checks
     * the eligibility (ID, student/retiree pass, honorary card …) at the door
     * and confirms. Only the confirm button redeems (retrieve with redeem=1 +
     * proof_ok=1); the decline button leaves the ticket untouched.
     * @param {string} code  Scanned ticket code (already normalized)
     * @param {Object} data  Payload from REST with proof_required:1
     */
    function showProofPrompt(code, data) {
        clearAreas();
        var $card = $('<div class="saso-cvv-prompt saso-proof-prompt">');
        $card.append('<h3>⚠️ ' + __('Proof of eligibility required', 'event-tickets-with-ticket-scanner') + '</h3>');
        $card.append('<p>' + __('This ticket is discounted. Please check the eligibility (e.g. ID, student or retiree pass) before redeeming.', 'event-tickets-with-ticket-scanner') + '</p>');
        if (data && data.metaObj && data.metaObj.wc_ticket && data.metaObj.wc_ticket.name_per_ticket) {
            $card.append('<p><b>' + $('<i>').text(data.metaObj.wc_ticket.name_per_ticket).html() + '</b></p>');
        }
        var $actions = $('<div style="margin-top:10px;display:flex;gap:8px;flex-wrap:wrap;">').appendTo($card);
        var $confirm = $('<button>', {'type': 'button', 'class': 'button button-primary saso-proof-confirm'})
            .text(__('Proof checked — redeem', 'event-tickets-with-ticket-scanner'));
        var $decline = $('<button>', {'type': 'button', 'class': 'button saso-proof-decline'})
            .text(__('Not eligible — do not redeem', 'event-tickets-with-ticket-scanner'));
        $actions.append($confirm).append($decline);
        updateTicketScannerInfoArea($card);

        $confirm.on('click', function() {
            // Same flow as a normal auto-redeem scan, now with the door check
            // confirmed — the server-side gate accepts redeem for this ticket.
            _makeGet('retrieve_ticket', {'code': code, 'redeem': 1, 'proof_ok': 1}, function(resp) {
                if (resp && resp.requires_cvv === true) {
                    // proof- and CVV-protected: run the CVV hand-over next
                    system.code = code;
                    system.status = (resp.locked === true) ? 'locked' : 'awaiting_cvv';
                    if (resp.locked === true) { showLockedScreen(resp); }
                    else { showCVVPrompt(resp); }
                    return;
                }
                system.status = "retrieved";
                system.data = resp;
                system.last_scanned_ticket.data = resp;
                system.code = code;
                clearAreas();
                displayTicketInfo(resp);
                displayTicketRetrievedInfo(resp);
                displayTicketAdditionalInfos(resp);
                $("#reader_output").html("");
                if (resp && resp._ret && typeof resp._ret.redeem_operation !== "undefined") {
                    displayRedeemedInfo(code, resp._ret.redeem_operation);
                } else {
                    showScanNextTicketButton();
                }
                finishScanLifecycle();
            }, function(response) {
                clearAreas();
                $("#reader_output").html('');
                updateTicketScannerInfoArea('<h1 class="saso-scan-msg-error">'+escapeHtml(response.data)+'</h3>');
                showScanFeedback('error');
                showScanNextTicketButton();
                drainPendingScan();
            });
        });
        $decline.on('click', function() {
            clearAreas();
            updateTicketScannerInfoArea('<h3'+scannerColorStyleAttr(scannerVerdictPaintColor('scannerNotRedeemedColor'))+'>' + __('Ticket not redeemed. Please ask for a regular ticket.', 'event-tickets-with-ticket-scanner') + '</h3>');
            showScanFeedback('error');
            showScanNextTicketButton();
            drainPendingScan();
        });
    }

    /**
     * Stage 1: hand-over screen — customer enters their security code.
     * @param {Object} data  Payload from REST with requires_cvv:true
     */
    function showCVVPrompt(data) {
        var maskByDefault = (typeof Ajax_sasoEventtickets !== 'undefined' && Ajax_sasoEventtickets._cvvMaskInput === true);
        var oneStage      = (typeof Ajax_sasoEventtickets !== 'undefined' && Ajax_sasoEventtickets._cvvOneStage === true);
        var attemptsLeft  = parseInt(data.attempts_remaining, 10);

        clearAreas();
        var $card = $('<div class="saso-cvv-prompt">');
        $card.append('<h3>🔒 ' + __('Security code required', 'event-tickets-with-ticket-scanner') + '</h3>');
        $card.append('<p>' + __('Please hand this device to the customer to enter the security code from their e-mail or profile.', 'event-tickets-with-ticket-scanner') + '</p>');

        var inputType  = maskByDefault ? 'password' : 'text';
        var $inputWrap = $('<div class="saso-cvv-input-wrap">');
        var $input     = $('<input>', {
            type:           inputType,
            maxlength:      4,
            'class':        'saso-cvv-input',
            autocomplete:   'off',
            autocapitalize: 'characters',
            inputmode:      'text'
        });
        var $toggle = $('<button>', {'type': 'button', 'class': 'button saso-cvv-toggle'})
            .text(__('Show', 'event-tickets-with-ticket-scanner'));
        $toggle.on('click', function() {
            var t = $input.attr('type');
            $input.attr('type', t === 'password' ? 'text' : 'password');
            $toggle.text(t === 'password' ? __('Hide', 'event-tickets-with-ticket-scanner') : __('Show', 'event-tickets-with-ticket-scanner'));
        });
        $inputWrap.append($input).append($toggle);
        $card.append($inputWrap);

        var $confirm = $('<button>', {'class': 'button button-primary saso-cvv-confirm'})
            .text(__('Confirm code', 'event-tickets-with-ticket-scanner'));
        $card.append($confirm);
        $card.append('<p class="saso-cvv-attempts">' + __('Attempts remaining:', 'event-tickets-with-ticket-scanner') + ' <b>' + attemptsLeft + '</b></p>');

        updateTicketScannerInfoArea($card);
        $input.trigger('focus');

        $confirm.on('click', function() {
            var cvv = $input.val().trim();
            if (!cvv) return;
            submitCVV(cvv, data, oneStage);
        });
        $input.on('keypress', function(e) { if (e.which === 13) $confirm.trigger('click'); });
    }

    /**
     * Re-calls retrieve_ticket with the CVV the customer typed.
     * On success: either shows Stage 2 hand-back card (two-stage) or goes straight
     * to the normal retrieved view (one-stage / one-stage option active).
     */
    function submitCVV(cvv, data, oneStage) {
        updateTicketScannerInfoArea(_getSpinnerHTML());
        _makeGet('retrieve_ticket', {'code': system.code, 'cvv': cvv}, function(resp) {
            if (resp && resp.requires_cvv === true) {
                if (resp.locked === true) {
                    system.status = 'locked';
                    showLockedScreen(resp);
                    return;
                }
                // Wrong CVV — re-prompt with updated counter
                system.status = 'awaiting_cvv';
                showCVVPrompt(resp);
                return;
            }
            // CVV verified — store it for the downstream redeem call
            system.currentCVV = cvv;
            if (oneStage) {
                renderRetrievedView(resp);
            } else {
                showHandBack(resp);
            }
        }, function(errResp) {
            // Network or server error — show message and allow retry
            clearAreas();
            updateTicketScannerInfoArea('<h1 class="saso-scan-msg-error">' + (errResp && errResp.data ? errResp.data : __('Error', 'event-tickets-with-ticket-scanner')) + '</h1>');
            showScanFeedback('error');
            showScanNextTicketButton();
        });
    }

    /**
     * Stage 2: hand-back card shown after CVV is verified in two-stage mode.
     * Staff takes back the device and taps "Continue" to see the normal ticket view.
     */
    function showHandBack(resp) {
        clearAreas();
        var $card = $('<div class="saso-cvv-handback">');
        $card.append('<h3'+scannerColorStyleAttr(scannerVerdictPaintColor('scannerScannedColor'))+'>✔ ' + __('Code valid — please take back the device', 'event-tickets-with-ticket-scanner') + '</h3>');
        var $cont = $('<button>', {'class': 'button button-primary'})
            .text(__('Continue →', 'event-tickets-with-ticket-scanner'));
        $cont.on('click', function() {
            renderRetrievedView(resp);
        });
        $card.append($cont);
        updateTicketScannerInfoArea($card);
    }

    /**
     * Locked screen — shown when too many wrong CVV attempts have been made.
     * Displays only the public_ticket_id (no name, seat, or order data) to
     * prevent information leakage.  Visual styling uses .saso-cvv-locked
     * (red border / warning background) so it is unmistakably distinct from
     * normal ticket-info screens.  showScanNextTicketButton() provides the
     * "Back to scanner" path.
     */
    function showLockedScreen(data) {
        clearAreas();
        var $card = $('<div class="saso-cvv-locked">');
        $card.append('<h3 class="saso-cvv-locked__heading">🔒 ' + __('Ticket locked', 'event-tickets-with-ticket-scanner') + '</h3>');
        $card.append('<p>' + __('Too many wrong security code attempts. Please ask the event admin to reset this ticket.', 'event-tickets-with-ticket-scanner') + '</p>');
        if (data.public_ticket_id) {
            $card.append('<p>' + __('Ticket:', 'event-tickets-with-ticket-scanner') + ' <code>' + data.public_ticket_id + '</code></p>');
        }
        updateTicketScannerInfoArea($card);
        showScanNextTicketButton();
    }

    /**
     * Transition into the normal "retrieved" view using a response payload that has
     * already passed the CVV gate.  Mirrors the inline block inside retrieveTicket()
     * so the two-stage and one-stage CVV flows end up in exactly the same state as a
     * plain (non-CVV) retrieve.
     */
    function renderRetrievedView(data) {
        system.status = 'retrieved';
        system.data   = data;
        system.last_scanned_ticket.data = data;

        clearAreas();

        if (typeof data.order_infos !== 'undefined' && data.order_infos.is_order_ticket) {
            system.format_datetime = data.option_displayDateTimeFormat;
            system.format_date     = data.option_displayDateFormat;
            system.format_time     = data.option_displayTimeFormat;
            displayOrderTicketInfo(data);
            showScanNextTicketButton();
        } else {
            system.format_datetime = data._ret.option_displayDateTimeFormat;
            system.format_date     = data._ret.option_displayDateFormat;
            system.format_time     = data._ret.option_displayTimeFormat;
            displayTicketInfo(data);
            displayTicketRetrievedInfo(data);
            displayTicketAdditionalInfos(data);
            $("#reader_output").html('');
            // Mirror the auto-redeem conditional from the inline retrieveTicket() block.
            // In the CVV path the ticket has not been redeemed before (redeemed=false equivalent),
            // so the only guard needed is redeem_auto + redeem_operation presence.
            if (ticket_scanner_operating_option.redeem_auto
                    && typeof data._ret.redeem_operation !== 'undefined') {
                displayRedeemedInfo(system.code, data._ret.redeem_operation);
            } else {
                showScanNextTicketButton();
            }
        }
    }

    // ── /CVV prompt ──────────────────────────────────────────────────────────

    function isTicketExpired(ticketRetObject) {
        if (ticketRetObject && ticketRetObject.is_expired) return true;
        return false;
    }
    // The three timing guards below run on cached ticket data from DIFFERENT
    // response shapes (retrieve vs. redeem confirmation). The redeem
    // confirmation carries no _ret._options — a missing options block means
    // "no local timing evidence", which must NOT block the scan: the server
    // re-evaluates every timing rule on each redeem request and refuses with
    // a clear error if the ticket is out of window. Local guards are an
    // early convenience display, never the authority.
    function isRedeemTooEarly(data) {
        if (data && data._ret && data._ret._options && data._ret._options.wcTicketDontAllowRedeemTicketBeforeStart) {
            return data._ret._options.isRedeemOperationTooEarly;
        }
        return false;
    }
    function isRedeemTooLate(data) {
        if (data && data._ret && data._ret._options && data._ret._options.wsticketDenyRedeemAfterstart) {
           return data._ret._options.isRedeemOperationTooLate;
        }
        return false;
    }
    function isRedeemTooLateEndEvent(data) {
        if (data && data._ret && data._ret._options && data._ret._options.wcTicketAllowRedeemTicketAfterEnd == false) {
           return data._ret._options.isRedeemOperationTooLateEventEnded;
        }
        return false;
    }
    // Excluded dates (Premium DayChooser exclusion list): undated period
    // tickets are otherwise valid on every day of the window — the server
    // refuses the redeem (checkExcludedDate), this is the early display.
    function isRedeemOnExcludedDate(data) {
        if (data && data._ret && data._ret._options && data._ret._options.isRedeemOperationOnExcludedDate) {
            return true;
        }
        return false;
    }

    function canTicketBeRedeemedNow(data) {
        if (isRedeemTooEarly(data)) return false;
        if (isRedeemTooLateEndEvent(data)) return false;
        if (isRedeemTooLate(data)) return false;
        if (isRedeemOnExcludedDate(data)) return false;
        if (isTicketExpired(data._ret)) return false;
        return true;
    }
    function displayTicketRetrievedInfo(data) {
        let div = $('<div>').css("text-align", "center");
        let metaObj = data.metaObj
        let is_expired = isTicketExpired(data._ret);
        if (!data._ret.is_paid) {
            // Karten ohne Bestellung sind der vorgesehene Fall, kein Mangel -
            // "nicht bezahlt ()" mit leerer Klammer sah aus wie ein Fehler.
            if (data._ret.is_without_order) {
                $('<h4 style="color:#8a5700 !important;">').text(__('Ticket without a shop order - handed out directly.', 'event-tickets-with-ticket-scanner')).appendTo(div);
            } else {
                $('<h4 class="saso-scan-msg-error">').html(sprintf(/* translators: %s: order status */__('Ticket is NOT paid (%s).', 'label', 'event-tickets-with-ticket-scanner'),data._ret.order_status)).appendTo(div);
            }
        } else {
            if (is_expired == false && metaObj['wc_ticket']['redeemed_date'] != "") {
                let color = scannerVerdictPaintColor('scannerNotRedeemedColor');
                if (data._ret.max_redeem_amount > 1 && data.metaObj.wc_ticket.stats_redeemed.length < data._ret.max_redeem_amount) {
                    color = scannerVerdictPaintColor('scannerRedeemedColor');
                }
                if (data._ret.max_redeem_per_day > 0 && data._ret.redeems_today >= data._ret.max_redeem_per_day) {
                    color = scannerVerdictPaintColor('scannerNotRedeemedColor');
                }
                //if (system.last_scanned_ticket.auto_redeem == false) {
                if (system.redeemed_successfully) {
                    $('<h4'+scannerColorStyleAttr(color)+'>').html(data._ret.msg_redeemed).appendTo(div);
                }
                if (metaObj.wc_ticket.redeemed_date != '') {
                    div.append(data._ret.redeemed_date_label+' '+metaObj['wc_ticket']['redeemed_date']);
                }
            } else {
                if (is_expired) {
                    div.append('<div class="saso-scan-msg-error">'+data._ret.msg_ticket_expired+'</div>');
                    div.append(data._ret.ticket_date_as_string);
                } else {
                    if (data._ret.ticket_end_date == "" || data._ret.ticket_end_date_timestamp > time()) {
                        div.append('<div'+scannerColorStyleAttr(scannerVerdictPaintColor('scannerScannedColor'))+'>'+data._ret.msg_ticket_valid+'</div>');
                    }
                }
            }

            if (ticket_scanner_operating_option.distract_free) {
                // display ticket title and subtitle
                if (typeof data._ret.ticket_title != "undefined" && data._ret.ticket_title != "") {
                    div.append('<h4>'+data._ret.ticket_title+'</h4>');
                }
                if (typeof data._ret.ticket_subtitle != "undefined" && data._ret.ticket_subtitle != "") {
                    div.append('<h5>'+data._ret.ticket_subtitle+'</h5>');
                }

                // display short description and ticket_info
                if (ticket_scanner_operating_option.distract_free_show_short_desc && typeof data._ret.short_desc != "undefined" && data._ret.short_desc != "") {
                    div.append('<div>'+data._ret.short_desc+'</div>');
                }
                if (typeof data._ret.ticket_info != "undefined" && data._ret.ticket_info != "") {
                    //div.append('<div>'+data._ret.ticket_info+'</div>');
                }
                //console.log(data._ret);
            }
            if (is_expired == false) {
                let _isRedeemTooLate = isRedeemTooLate(data);
                let _isRedeemTooLateEndEvent = isRedeemTooLateEndEvent(data);
                if (!canTicketBeRedeemedNow(data)) {
                    let error_msg = data._ret.msg_ticket_not_valid_yet;
                    if (_isRedeemTooLateEndEvent) {
                        error_msg = data._ret.msg_ticket_event_ended;
                    } else if (_isRedeemTooLate) {
                        error_msg = data._ret.msg_ticket_not_valid_anymore;
                    } else if (isRedeemOnExcludedDate(data)) {
                        error_msg = data._ret.msg_ticket_not_valid_excluded_date;
                    }
                    div.append('<div class="saso-scan-msg-error">'+error_msg+'</div>');
                }
                if (_isRedeemTooLate == false && _isRedeemTooLateEndEvent == false && data._ret._options.wcTicketDontAllowRedeemTicketBeforeStart) {
                    if (typeof data._ret.redeem_allowed_from != "undefined" && typeof data._ret.is_date_set != "undefined" && data._ret.is_date_set) {
                        //div.append("<div>Redeem allowed from: <b>"+data._ret.redeem_allowed_from+"</b></div>");
                        div.append('<div style="display: flex;flex-wrap: wrap;flex-direction: column;"><div>Redeem allowed from: </div><div style="font-weight:bold;">'+data._ret.redeem_allowed_from+'</div></div>');
                    }
                }
            }
        }
        $('#ticket_info_retrieved').html(div);
        // Paint the full-viewport feedback for the retrieve verdict. When the
        // scan carries an auto-redeem, displayTicketRedeemedInfo() runs right
        // after and overwrites this with the redeem result — that order is
        // the intended final state.
        var _retrievedState = getRetrievedScanFeedbackState(data);
        showScanFeedback(_retrievedState, _retrievedState === 'success' ? 'scanned' : 'notredeemed');
    }
    function displayTicketAdditionalInfos(data) {
        let div = $('<div style="width:50%;display:inline-block;">');
        if (data._ret.is_paid) {
            var _paidColor = scannerVerdictPaintColor('scannerScannedColor');
            var $paidLabel = $('<div>').html('<b>'+__('Ticket paid', 'event-tickets-with-ticket-scanner')+'</b>');
            if (_paidColor) $paidLabel.css("color", _paidColor);
            $paidLabel.appendTo(div);
        } else {
            $('<div>').html(__('Ticket NOT paid', 'event-tickets-with-ticket-scanner')).addClass('saso-scan-msg-error').appendTo(div);
        }
        // Seat information
        let seatHtml = _getSeatInfoHtml(data._ret);
        if (seatHtml != '') {
            $('<div>').html(seatHtml).appendTo(div);
        }
        if (data.metaObj.wc_ticket.redeemed_date != "") {
            $('<div>').html(__('Ticket is already redeemed', 'event-tickets-with-ticket-scanner')).appendTo(div);
        } else {
            $('<div>').html(__('Ticket not redeemed', 'event-tickets-with-ticket-scanner')).appendTo(div);
        }
        appendRedeemCounters(div, data);

        let div2 = $('<div style="width:50%;display:inline-block;">');
        if (data._ret._options.wcTicketDontAllowRedeemTicketBeforeStart && typeof data._ret.is_date_set != "undefined" && data._ret.is_date_set) {
            //if (data._ret._options.isRedeemOperationTooEarly) {
                div2.append($('<div>').html(sprintf(/* translators: %s: date */__('Redeemable from %s', 'event-tickets-with-ticket-scanner'), data._ret.redeem_allowed_from)));
            //}
        }
        if (typeof data._ret.redeem_allowed_until != "undefined" && typeof data._ret.is_date_set != "undefined" && data._ret.is_date_set) {
            div2.append($('<div>').html(sprintf(/* translators: %s: date */__('Redeemable until %s', 'event-tickets-with-ticket-scanner'), data._ret.redeem_allowed_until)));
        }

        if (data.metaObj.woocommerce.creation_date != "") {
           div2.append('<div>'+sprintf(/* translators: %s: date */__('Bought at %s', 'event-tickets-with-ticket-scanner'), DateTime2Text(new Date(data.metaObj.woocommerce.creation_date).getTime()))+'</div>');
        }

        let is_expired = isTicketExpired(data._ret);
        if (typeof data.metaObj.expiration != "undefined") {
            if (data.metaObj.expiration.date != "") {
                div2.append('<div'+(is_expired ? ' style="font-weight:bold;"' : '')+'>'+sprintf(/* translators: %s: date */__('Expiration at %s', 'event-tickets-with-ticket-scanner'), DateTime2Text(new Date(data.metaObj.expiration.date).getTime()))+'</div>');
            } else {
                let date_expiration_ms = new Date(data.metaObj.woocommerce.creation_date).getTime();
                date_expiration_ms += data.metaObj.expiration.days * 24 * 3600 * 1000;
                let exp_text = data.metaObj.expiration.days > 0 ? sprintf(/* translators: 1: days 2: date */__('Expires after %1$d days (%2$s)', 'event-tickets-with-ticket-scanner'), data.metaObj.expiration.days, DateTime2Text( date_expiration_ms )) : '';
                if (exp_text != "") {
                    div2.append('<div>'+exp_text+'</div>');
                }
            }
        }

        let div3 = $('<div>');
        if (typeof data._ret.product !== "undefined") {
            let product_name = data._ret.product.name + (data._ret.product.name_variant != "" ? " - "+data._ret.product.name_variant : "");
            div3.css("margin-top", "10px").html(__('<b>Product information</b>', 'event-tickets-with-ticket-scanner'))
                .append('<div>'+sprintf(__('#%s - %s', 'event-tickets-with-ticket-scanner'), data._ret.product.id, product_name)+'</div>');
            if (data._ret.product.sku != "") {
                div3.append('<div>'+sprintf(__('SKU: %s', 'event-tickets-with-ticket-scanner'), data._ret.product.sku)+'</div>');
            }
        }
        let content = "";
        if (ticket_scanner_operating_option.distract_free) {
            content = '<div style="display:flex;text-align:center;flex-wrap: nowrap;flex-direction: row;justify-content: center;flex-basis: auto;">'+system.code+'</div>';
        }
        $('#ticket_add_info').html(content)
            .append( $('<div style="padding-top:10px;width:100%;">').append(div).append(div2) )
            .append(div3);
    }
    function displayRedeemedInfo(code, data) {
        system.status = "redeemed";
        system.redeemed_successfully = data.redeem_successfully;
        // Remember own successful redeems (manual button AND scan&redeem both
        // end here) so a re-scan of the same code shows the calm self-echo
        // screen instead of a red "already used" (#014977). Registered under
        // both the (possibly URL-transformed) code and the raw scanned text —
        // retrieveTicket() transforms URL codes internally, the re-scan
        // lookup happens on the raw text.
        if (data.redeem_successfully) {
            var _rd = (data.metaObj && data.metaObj.wc_ticket && data.metaObj.wc_ticket.redeemed_date) ? data.metaObj.wc_ticket.redeemed_date : '';
            // Store the FULL RETRIEVE shape for the echo gate, not this thin
            // redeem confirmation. The redeem endpoint answers with a minimal
            // {redeem_successfully, ticket_id, _ret: tickets_redeemed*} object
            // that lacks metaObj/_options — the second-scan gate would either
            // crash or wrongly fall to "no capacity" on it. The retrieve
            // response of THIS scan lifecycle is still in
            // system.last_scanned_ticket.data; mirror it and account for the
            // redeem that just happened so capacity counters stay truthful.
            var _echoData = (system.last_scanned_ticket && system.last_scanned_ticket.data
                && system.last_scanned_ticket.data._ret) ? system.last_scanned_ticket.data : data;
            if (_echoData !== data) {
                try {
                    _echoData = JSON.parse(JSON.stringify(_echoData));
                    // Skip the local increment when the mirrored retrieve was
                    // re-fetched AFTER the redeem (auto-redeem / CVV paths):
                    // those counters already include this redeem (PHP
                    // sasoEventtickets_Ticket.php :857 sets
                    // _ret.redeem_operation only on the post-redeem re-fetch).
                    // Incrementing again would understate remaining capacity
                    // by one (a 1-slot-left ticket would wrongly echo).
                    const alreadyCounted = _echoData._ret
                        && typeof _echoData._ret.redeem_operation !== "undefined";
                    if (!alreadyCounted) {
                        if (!_echoData.metaObj) _echoData.metaObj = {};
                        if (!_echoData.metaObj.wc_ticket) _echoData.metaObj.wc_ticket = {};
                        if (!_echoData.metaObj.wc_ticket.stats_redeemed) _echoData.metaObj.wc_ticket.stats_redeemed = [];
                        _echoData.metaObj.wc_ticket.stats_redeemed.push({d: new Date().toISOString()});
                        if (_echoData._ret && typeof _echoData._ret.redeems_today === "number") {
                            _echoData._ret.redeems_today++;
                        }
                    }
                } catch (e) { _echoData = data; }
            }
            self_redeemed_this_session[code] = {date: _rd, data: _echoData, ts: Date.now()};
            if (system.last_scanned_ticket.code && system.last_scanned_ticket.code !== code) {
                self_redeemed_this_session[system.last_scanned_ticket.code] = {date: _rd, data: _echoData, ts: Date.now()};
            }
        }
        vibrateOnResult(data.redeem_successfully);
        displayTicketRedeemedInfo(data);
        if(ticket_scanner_operating_option.redeem_auto) {
            showScanNextTicketButton();
        } else {
            //retrieveTicket(code, true);
        }
        system.INPUTFIELD.focus();
        system.INPUTFIELD.select();
    }
    // Top redeem button (operator ergonomics): after a redeem, the classic
    // "Redeem Ticket"/"Redeem again" button sits far below the ticket info,
    // forcing the operator to scroll past the info block on every guest. When
    // the option is on (default) and the ticket still has redeem capacity,
    // render a second button at the TOP of the redeemed view so the workflow
    // is: read the info, tap the button right below it. buildRedeemButton()
    // already disables itself when no capacity remains.
    function displayRedeemButtonAtTop(container) {
        if (!ticket_scanner_operating_option.ticketScannerRedeemButtonAtTop) return;
        const data = system.last_scanned_ticket && system.last_scanned_ticket.data;
        if (!data || !data._ret) return;
        if (!canTicketBeRedeemed(data)) return;
        const wrap = $('<div style="text-align:center;margin-top:8px;">');
        buildRedeemButton(data, true).appendTo(wrap);
        container.append(wrap);
    }
    function displayTicketRedeemedInfo(data) {
        let t = '';
        // zeige retrieved info an
        let content = $('<div>').html('<div style="display:flex;text-align:center;flex-wrap: nowrap;flex-direction: row;justify-content: center;flex-basis: auto;">'+system.code+'</div>');
        if (system.redeemed_successfully) {
            content.append('<h3'+scannerColorStyleAttr(scannerVerdictPaintColor('scannerRedeemedColor'), 'text-align:center;')+'>'+__('Redeemed', 'event-tickets-with-ticket-scanner')+'</h3>');
            content.append('<p style="text-align:center;"><svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="'+(scannerVerdictPaintColor('scannerRedeemedColor') || 'currentColor')+'" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg></p>');
            t = 'Redeemed';
        } else {
            content.append('<h3 class="saso-scan-msg-error"'+scannerColorStyleAttr(scannerVerdictPaintColor('scannerNotRedeemedColor'), 'text-align:center;')+'>'+__('NOT REDEEMED - see reason below', 'event-tickets-with-ticket-scanner')+'</h3>');
            content.append('<p style="text-align:center;"><svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="'+(scannerVerdictPaintColor('scannerNotRedeemedColor') || 'currentColor')+'" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg></p>');
            t = 'Not redeemed';
        }
        // Full-viewport feedback for the redeem verdict (3.4.2): green on a
        // successful redeem, red on the hard failure. This renderer is the
        // single choke point — every caller (auto-redeem, the redeem button,
        // re-opened ticket info) paints the same color. system.redeemed_
        // successfully is set by displayRedeemedInfo() from the REST reply.
        showScanFeedback(system.redeemed_successfully ? 'success' : 'error');
        if (typeof system.last_scanned_ticket.data != null && system.last_scanned_ticket.data._ret && system.last_scanned_ticket.data._ret.ticket_title && system.last_scanned_ticket.data._ret.ticket_title != "") {
            content.append('<h4 style="text-align:center;">'+system.last_scanned_ticket.data._ret.ticket_title+'</h4>');
        }
        if (typeof system.last_scanned_ticket.data._ret.ticket_subtitle != "undefined" && system.last_scanned_ticket.data._ret && system.last_scanned_ticket.data._ret.ticket_subtitle && system.last_scanned_ticket.data._ret.ticket_subtitle != "") {
            content.append('<h5 style="text-align:center;">'+system.last_scanned_ticket.data._ret.ticket_subtitle+'</h5>');
        }
        if (ticket_scanner_operating_option.distract_free_show_short_desc && typeof system.last_scanned_ticket.data._ret.short_desc != "undefined" && system.last_scanned_ticket.data._ret.short_desc != "") {
            content.append('<div>'+system.last_scanned_ticket.data._ret.short_desc+'</div>');
        }

        if (typeof system.last_scanned_ticket.data != null && system.last_scanned_ticket.data.metaObj && system.last_scanned_ticket.data.metaObj.wc_ticket && system.last_scanned_ticket.data.metaObj.wc_ticket.redeemed_date && system.last_scanned_ticket.data.metaObj.wc_ticket.redeemed_date != "") {
            content.append('<div style="text-align:center;">'+system.last_scanned_ticket.data._ret.redeemed_date_label+' '+system.last_scanned_ticket.data.metaObj.wc_ticket.redeemed_date+'</div>');
        }
        // Show the redeem counters (max amount / usage / per-day) in the
        // redeemed view so the operator can see how many redeems are left
        // before reaching "Redeem again" becomes a dead button. Uses the
        // shared helper so the format is identical to the un-redeemed view.
        appendRedeemCounters(content, system.last_scanned_ticket.data);
        // Defer the TTS call to the next frame so the browser can paint
        // the redeemed banner first - otherwise the speech engine can
        // race with the paint and the user sees the banner a beat before
        // the audio starts, which feels delayed. requestAnimationFrame
        // schedules the speak() call after the current paint.
        displayRedeemButtonAtTop(content);
        requestAnimationFrame(() => speakText(t, 'en-EN'));
        showScanNextTicketButton();
        updateTicketScannerInfoArea(content);
    }
    function displayRedeemedOrderInfo(code, data) {
        vibrateOnResult(data.errors.length === 0);
        // Full-viewport feedback: errors are hard failures (red), a partially
        // not redeemed order is the orange WARNING — stays neutral, no red.
        showScanFeedback(data.errors.length > 0 ? 'error' : (data.not_redeemed.length ? null : 'success'));
        let content = $('<div>');
        content.html('<center>'+escapeHtml(code)+'</center>');
        if (data.errors.length > 0) {
            content.append('<h3 class="saso-scan-msg-error" style="text-align:center;">'+__('ERRORS - see reason below', 'event-tickets-with-ticket-scanner')+'</h3>');
        } else if (data.not_redeemed.length) { // is not implemented yet
            content.append('<h3 style="color:orange !important;text-align:center;">'+__('NOT REDEEMED - see reason below', 'event-tickets-with-ticket-scanner')+'</h3>');
        } else {
            content.append('<h3 style="color:green !important;text-align:center;">'+__('Order Redeemed', 'event-tickets-with-ticket-scanner')+'</h3>');
        }
        updateTicketScannerInfoArea(content);

        system.INPUTFIELD.focus();
        system.INPUTFIELD.select();
    }
    function redeemTicket(code) {
        clearAreas();
        system.redeemed_successfully = false;
        // Scroll to top so the user sees the result of the redeem action
        // (the buttons are below the fold on mobile, the result is at the top).
        window.scrollTo({top: 0, left: 0, behavior: 'smooth'});
        // Offline scanning (auth-token-controlled): with a preloaded pack and
        // no connection the scan is validated locally and queued for sync.
        if (window.SasoScannerOffline && SasoScannerOffline.shouldHandle()) {
            SasoScannerOffline.handleScan(code, system.currentCVV || '');
            return;
        }
        $("#reader_output").html(__("start redeem ticket...loading..."));
        updateTicketScannerInfoArea(_getSpinnerHTML());
        _makeGet('redeem_ticket', {'code':code, 'cvv': system.currentCVV || ''}, data=>{
            if (window.SasoScannerOffline) SasoScannerOffline.markRestOk();
            system.data = data;
            $("#reader_output").html('');

            if (typeof data.is_order_ticket !== "undefined" && data.is_order_ticket) {
                // update li
                data.errors.forEach(item=>{
                    let elems = $('#order_info').find('li[data-id="'+encodeURIComponent(item.code)+'"]');
                    elems.css("padding", "5px");
                    elems.css("margin-bottom", "5px");
                    elems.css("background-color", "red");
                    //elems.css("color", "white");
                    elems.append("<br>"+escapeHtml(item.error));
                });
                data.not_redeemed.forEach(item=>{
                    let elems = $('#order_info').find('li[data-id="'+encodeURIComponent(item.code)+'"]');
                    elems.css("padding", "5px");
                    elems.css("margin-bottom", "5px");
                    elems.css("background-color", "orange");
                    elems.css("color", "black");
                    elems.append("<br>Not redeemed");
                });
                data.redeemed.forEach(item=>{
                    let info = item._ret.tickets_redeemed_show ? "<br>Redeemed: "+item._ret.tickets_redeemed:'';
                    let elems = $('#order_info').find('li[data-id="'+encodeURIComponent(item.code)+'"]');
                    elems.css("padding", "5px");
                    elems.css("margin-bottom", "5px");
                    elems.css("background-color", "green");
                    //elems.css("color", "white");
                    elems.append(info);
                });
                displayRedeemedOrderInfo(code, data);
            } else {
                displayRedeemedInfo(code, data);
                $('#ticket_info_btns').append(displayRedeemedTicketsInfo(data));
            }

        }, response=>{
            clearAreas();
            $("#reader_output").html('');
            // REST unreachable but offline mode has a preloaded pack: fall
            // back to local validation + queue instead of a dead scanner.
            if (window.SasoScannerOffline && SasoScannerOffline.isActive() && SasoScannerOffline.state.ready) {
                SasoScannerOffline.markRestFailed();
                SasoScannerOffline.handleScan(code, system.currentCVV || '');
                return;
            }
            updateTicketScannerInfoArea('<h1 class="saso-scan-msg-error">'+escapeHtml(response.data)+'</h3>');
            showScanFeedback('error');

            showScanNextTicketButton();

            system.INPUTFIELD.focus();
            system.INPUTFIELD.select();
        });
    }
    function displayOrderTicketInfo(data) {
        let div = $('<div>').css('padding', '10px');

        div.html('<h3 style="text-align:center;color:black !important;">'+_x("Order Ticket", 'label', 'event-tickets-with-ticket-scanner')+'</h3>');
        div.append($('<div style="text-align:center;">').html(escapeHtml(data.order_infos.code)));
        div.append("<b>"+_x("Includes", 'label', 'event-tickets-with-ticket-scanner')+": </b>"+sprintf(__('%s Products, %s Tickets', 'event-tickets-with-ticket-scanner'), data.order_infos.products.length, data.ticket_infos.length)+'<br>');
        div.append('<b>'+_x("Order ID", 'label', 'event-tickets-with-ticket-scanner')+': </b>#'+data.order_infos.id+'<br>');
        div.append('<b>'+_x("Created", 'label', 'event-tickets-with-ticket-scanner')+': </b>'+data.order_infos.date_created+'<br>');
        div.append('<b>'+_x("Completed", 'label', 'event-tickets-with-ticket-scanner')+': </b>'+data.order_infos.date_completed+'<br>');
        div.append('<b>'+_x("Paid", 'label', 'event-tickets-with-ticket-scanner')+': </b>'+data.order_infos.date_paid+'<br>');
        div.append($('<button class="button-ticket-options button-primary">').html(_x("Redeem Complete Order", 'label', 'event-tickets-with-ticket-scanner')).on("click", e=>{
            redeemTicket(data.order_infos.code);
        }));

        // Task 15 — per-row CVV inputs. If any ticket row requires CVV, render a
        // CVV input next to it and a single "Confirm codes" button below the list
        // that re-calls retrieve_order_ticket with the per-row CVV map.
        let anyCvvRequired = false;
        for (let i = 0; i < data.ticket_infos.length; i++) {
            if (data.ticket_infos[i] && data.ticket_infos[i].requires_cvv === true) {
                anyCvvRequired = true;
                break;
            }
        }

        let div_tickets = $('<div style="padding-top:15px;text-align:left;">');
        for (let pidx=0;pidx<data.order_infos.products.length;pidx++) {
            let product = data.order_infos.products[pidx];
            div_tickets.append("<b>"+product.product_name
                +(product.product_name_variant != "" ? " - "
                +product.product_name_variant : "")
                +'</b>');
            let ol = $('<ol style="padding-top:5px;">');
            for (let idx=0;idx<data.ticket_infos.length;idx++) {
                let item = data.ticket_infos[idx];
                if (item.product_id == product.product_id && item.product_parent_id == product.product_parent_id) {
                    let li = $('<li data-id="'+encodeURIComponent(item.code_display || item.code_public || '')+'" style="padding-bottom:10px;">');

                    if (item.requires_cvv === true) {
                        // Render minimal locked/CVV-required UI per row.
                        let lockedRow = item.locked === true;
                        let codeKey = item.code || item.code_display || item.code_public || '';
                        let displayKey = item.code_display || item.code_public || '';
                        let attemptsLeft = parseInt(item.attempts_remaining, 10);
                        if (isNaN(attemptsLeft)) attemptsLeft = 5;

                        let header = '<b>'+(displayKey || _x('Ticket', 'label', 'event-tickets-with-ticket-scanner'))+'</b><br>';
                        if (lockedRow) {
                            header += '<span style="color:red;">🔒 '+__('Ticket locked', 'event-tickets-with-ticket-scanner')+'</span>';
                            li.append(header);
                        } else {
                            header += '<span style="color:#888;">🔒 '+__('Security code required', 'event-tickets-with-ticket-scanner')+'</span><br>';
                            let $cvvInput = $('<input>', {
                                type:           'text',
                                maxlength:      4,
                                'class':        'saso-cvv-input saso-cvv-row-input',
                                autocomplete:   'off',
                                autocapitalize: 'characters',
                                inputmode:      'text',
                                placeholder:    'CVV',
                                'data-code':    codeKey
                            }).css({'width': '80px', 'margin-right': '6px'});
                            let $hint = $('<small>').css('color', '#888').text(
                                ' '+__('Attempts remaining:', 'event-tickets-with-ticket-scanner')+' '+attemptsLeft
                            );
                            li.append(header).append($cvvInput).append($hint);
                        }
                    } else {
                        let extra_content = escapeHtml(item.code_display || '') + '<br>';
                        if (item.name_per_ticket != "" || item.value_per_ticket != "") {
                            extra_content += escapeHtml(item.name_per_ticket)+" "+escapeHtml(item.value_per_ticket);
                        } else {
                            extra_content += "No name or value on ticket set";
                        }
                        // Seat information
                        let itemSeatHtml = _getSeatInfoHtml(item);
                        if (itemSeatHtml != '') {
                            extra_content += "<br>" + itemSeatHtml;
                        }
                        if (item.location) {
                            extra_content += "<br>" + escapeHtml(item.location);
                        }
                        if (item.ticket_date) {
                            extra_content += "<br>" + escapeHtml(item.ticket_date);
                        }
                        li.append(extra_content+'<br>')
                            .append($('<button style="color:white;border-color:#008CBA;background-color:#008CBA;">').html("Retrieve ticket").on("click", e=>{
                                retrieveTicket(item.code_public, true); // do not redeem automatically
                            }))
                            .append($('<button style="color:white;border-color:red;background-color:red;">').html("Redeem ticket").on("click", e=>{
                                redeemTicket(item.code_public);
                            }));
                    }
                    li.appendTo(ol);
                }
            }
            ol.appendTo(div_tickets);
        }
        div_tickets.appendTo(div);

        if (anyCvvRequired) {
            let $confirmBtn = $('<button class="button-ticket-options button-primary">')
                .html(_x("Confirm codes", 'label', 'event-tickets-with-ticket-scanner'))
                .css({'margin-top': '10px'})
                .on('click', function() {
                    let cvvMap = {};
                    $('.saso-cvv-row-input', div).each(function() {
                        let $i = $(this);
                        let v = ($i.val() || '').trim();
                        let k = $i.attr('data-code') || '';
                        if (k !== '' && v !== '') cvvMap[k] = v;
                    });
                    // Re-call retrieve_order_ticket with the per-row map.
                    _makeGet('retrieve_ticket', {'code': data.order_infos.code, 'cvv': cvvMap}, function(resp) {
                        if (resp && resp.order_infos && resp.order_infos.is_order_ticket) {
                            displayOrderTicketInfo(resp);
                        }
                    });
                });
            div.append($confirmBtn);
        }

        div_order_info_area = $('#order_info').html(div);
    }
    function displayTicketInfo(data) {
        let codeObj = data;
        let metaObj = data.metaObj;
        let ret = data._ret;
        let div = $('<div>').css('padding', '10px');
        let border_color = 'green';
        if (isTicketExpired(data._ret)) {
            border_color = 'orange';
        }
        if (metaObj['wc_ticket']['redeemed_date'] != "") {
            border_color = 'red';
        }
        div.css("border", "1px solid "+border_color);

        $('<h3 style="color:black !important;text-align:center;">').html(ret.ticket_heading).appendTo(div);
        $('<h4 style="color:black !important;margin-bottom:0;">').html(ret.ticket_title).appendTo(div);
        /* // ?? is the same like ret.ticiet_sub_title
        if (data._ret.product.name_variant != "") {
            $('<h5 style="color:black !important;margin-top:0;padding-top:0;">').html(data._ret.product.name_variant).appendTo(div);
        }
        */
        if (ret.ticket_sub_title != "") {
            $('<h5 style="color:black !important;margin-top:0;padding-top:0;">').html(ret.ticket_sub_title).appendTo(div);
        }
        $('<p>').html(ret.ticket_date_as_string).appendTo(div);
        if (ret.ticket_location != "") {
            $('<p>').html(ret.ticket_location_label+' '+ret.ticket_location).appendTo(div);
        }
        // Seat information - display prominently after location
        let seatHtml = _getSeatInfoHtml(ret);
        if (seatHtml != '') {
            $('<p>').html(seatHtml).appendTo(div);
        }
        if (ret.short_desc != "") {
            div.append(ret.short_desc).append('<br>');
        }
        if (ret.ticket_info != "") {
            $('<p>').html(ret.ticket_info).appendTo(div);
        }
        if (ret.cst_label != "") {
            $('<p>').html('<b>'+ret.cst_label+'</b><br>'+ret.cst_billing_address+'<br>').appendTo(div);
        }
        if (ret.payment_label != "") {
            let date_order_paid = ret.payment_paid_at;
            let date_order_complete = null;
            if (ret.payment_completed_at !== "undefined") {
                date_order_complete = ret.payment_completed_at;
            }
            let p = $('<p>').appendTo(div);
            p.append('<b>'+ret.payment_label+'</b><br>');
            p.append("Order status: "+ret.order_status+"<br>");
            p.append(ret.payment_paid_at_label+' ');
            p.append('<b>'+date_order_paid+'</b><br>');
            if (date_order_complete != null) {
                p.append(ret.payment_completed_at_label+' ');
                p.append('<b>'+date_order_complete+'</b><br>');
            }
            p.append(ret.payment_method_label);
            if (ret.payment_method != "") {
                p.append(' '+ret.payment_method+' '+ret.payment_trx_id);
            }
            p.append('<br>');
            if (ret.coupon != "") {
                p.append(ret.coupon_label+' <b>'+ret.coupon+'</b><br>');
            }
        }
        if (metaObj.wc_ticket.name_per_ticket != "") {
            if (!(ret.big && parseInt(ret.big.values, 10) === 1)) {
                // #18172: customer-supplied value — render as text, never as HTML
                $('<p>').text(ret.name_per_ticket_label + " " + metaObj.wc_ticket.name_per_ticket).appendTo(div);
            }
        }
        if (metaObj.wc_ticket.value_per_ticket != "") {
            if (!(ret.big && parseInt(ret.big.values, 10) === 1)) {
                // #18172: customer-supplied value — render as text, never as HTML
                $('<p>').text(ret.value_per_ticket_label + " " + metaObj.wc_ticket.value_per_ticket).appendTo(div);
            }
        }
        if (ret.ticket_amount_label != "") {
            $('<p>').html(ret.ticket_amount_label).appendTo(div);
        }
        let p = $('<p>').html(ret.ticket_label+' <b>'+codeObj['code_display']+'</b><br>').appendTo(div);
        p.append(ret.paid_price_label+' <b>'+ret.paid_price_as_string+'</b>');
        if (ret.product_price != ret.paid_price) {
            p.append(' <b>('+ret.product_price_label+' '+ret.product_price_as_string+')</b>');
        }
        $('<p style="text-align:center;">').html(escapeHtml(system.code)).appendTo(div);

        // Big display blocks (per-element scanner options): prepended so
        // they sit right under the validation status — readable at arm's
        // length, no scrolling. Order after prepending: name, values, type.
        if (ret.big) {
            if (parseInt(ret.big.type, 10) === 1 && ret.product && ret.product.name) {
                div.prepend($('<p>').css({fontSize:'1.35em', fontWeight:'700', margin:'.15em 0', lineHeight:'1.25', textAlign:'center'}).text(ret.product.name));
            }
            if (parseInt(ret.big.values, 10) === 1) {
                let _vals = [];
                if (metaObj.wc_ticket.name_per_ticket) _vals.push($('<i>').text(metaObj.wc_ticket.name_per_ticket).html());
                if (metaObj.wc_ticket.value_per_ticket) _vals.push($('<i>').text(metaObj.wc_ticket.value_per_ticket).html());
                if (_vals.length > 0) {
                    div.prepend($('<p>').css({fontSize:'1.35em', fontWeight:'700', margin:'.15em 0', lineHeight:'1.25', textAlign:'center'}).html(_vals.join(' · ')));
                }
            }
            if (parseInt(ret.big.name, 10) === 1 && ret.cst_name) {
                div.prepend($('<p>').css({fontSize:'1.8em', fontWeight:'800', margin:'.1em 0', lineHeight:'1.1', textAlign:'center', textTransform:'uppercase', letterSpacing:'.02em'}).text(ret.cst_name));
            }
        }

        // Store the ticket info HTML for the overlay — don't render inline.
        // Render a compact "summary card" inline so the area is never empty.
        system._ticketInfoHtml = div;
        renderTicketSummary(data);
        displayTicketInfoButtons(data);
    }

    /**
     * Render a compact ticket summary inline in #ticket_info.
     * Shows only the essentials (heading, date, state badge) so the user
     * immediately sees the result without waiting on full details.
     * Full info opens via the "Ticket Info" button → showTicketInfoOverlay().
     */
    function renderTicketSummary(data) {
        let codeObj = data;
        let metaObj = data.metaObj;
        let ret = data._ret;

        // Determine state (same logic as scanner card)
        let state = 'valid';
        if (metaObj['wc_ticket']['redeemed_date'] != "") {
            state = 'redeemed';
        } else if (isTicketExpired(data._ret)) {
            state = 'expired';
        }

        let summary = $('<div class="saso-scanner__ticket-card" data-state="' + state + '">');
        // Compact summary: heading + date + state label
        if (ret.ticket_heading && ret.ticket_heading != "") {
            $('<div class="saso-scanner__ticket-code">').text(ret.ticket_heading).appendTo(summary);
        }
        if (ret.ticket_title && ret.ticket_title != "") {
            $('<div style="font-weight:700;font-size:var(--saso-font-size-base);margin-top:var(--saso-space-xs);">').text(ret.ticket_title).appendTo(summary);
        }
        if (ret.ticket_date_as_string && ret.ticket_date_as_string != "") {
            $('<div style="font-size:var(--saso-font-size-sm);color:var(--saso-text-muted);">').html(ret.ticket_date_as_string).appendTo(summary);
        }

        div_ticket_info_area = $('#ticket_info').html(summary);
    }

    /**
     * Show the ticket info overlay (fullscreen modal).
     * Content comes from system._ticketInfoHtml which was stored by displayTicketInfo().
     */
    function showTicketInfoOverlay() {
        // Remove any existing overlay
        $('.saso-ticket-overlay').remove();
        if (!system._ticketInfoHtml) return;

        let overlay = $('<div class="saso-ticket-overlay">');
        let header = $('<div class="saso-ticket-overlay__header">').appendTo(overlay);
        $('<h2 class="saso-ticket-overlay__title">').text(__("Ticket Info", 'event-tickets-with-ticket-scanner')).appendTo(header);
        let closeBtn = $('<button class="saso-ticket-overlay__close">').html('&times;').appendTo(header);
        let body = $('<div class="saso-ticket-overlay__body">').appendTo(overlay);
        body.append(system._ticketInfoHtml);

        closeBtn.on('click', function(){
            overlay.removeClass('saso-ticket-overlay--open');
            setTimeout(function(){ overlay.remove(); }, 200);
        });

        $('body').append(overlay);
        // Trigger transition
        requestAnimationFrame(function(){
            overlay.addClass('saso-ticket-overlay--open');
        });
    }
    function canTicketBeRedeemed(data) {
        // F1 (t_3382c1e7): the order-ticket redeem response
        // {is_order_ticket, errors, not_redeemed, redeemed, products} has no
        // top-level _ret, and it reaches this helper on every order scan via
        // showScanNextTicketButton() → buildRedeemButton(orderData) — without
        // the guard the scan result render dies with
        // "Cannot read properties of undefined (reading 'allow_redeem_only_paid')".
        // Same guard pattern as getRetrievedScanFeedbackState(). Conservative
        // default: false — no auto-redeem for data whose paid-gate cannot be
        // evaluated; the operator drives the manual flow.
        if (!data || !data._ret) return false;
        let allow_redeem = false;
        if (data._ret.allow_redeem_only_paid) {
            if (data._ret.is_paid) {
                allow_redeem = true;
            }
        } else {
            allow_redeem = true;
        }
        // Defensive read of the wc_ticket metadata.
        // canTicketBeRedeemed() runs from six callers, some of which only
        // guard on _d.data / system.last_scanned_ticket.data. When the
        // server-side response shape changes (older plugin versions, partial
        // /code/endpoint responses, retrieval-before-redeem sequences), the
        // fields this function relies on can be missing. Other paths in this
        // file already do the same defensive check (lines 829, 1455, 1494);
        // without it here, the scanner throws
        //   "Cannot read properties of undefined (reading 'wc_ticket')"
        // (the original crash, see git history for the ticket-no reference)
        // and never reaches the calmer self-redeem-echo or the manual
        // redeem button path.
        //
        // Conservative default: if the wc_ticket metadata is missing we
        // cannot verify the ticket's multi-redeem state, so we refuse the
        // auto-redeem and let the operator drive the manual flow. Returning
        // true would silently auto-redeem a ticket whose state we cannot
        // verify.
        if (allow_redeem) {
            const wc_ticket = data && data.metaObj ? data.metaObj['wc_ticket'] : undefined;
            if (wc_ticket && wc_ticket.redeemed_date && wc_ticket.redeemed_date != "") {
                allow_redeem = false;
            }
            if (wc_ticket && wc_ticket.stats_redeemed &&
                data._ret.max_redeem_amount > 1 &&
                wc_ticket.stats_redeemed.length < data._ret.max_redeem_amount) {
                allow_redeem = true;
            }
            if (data._ret.max_redeem_per_day > 0 && data._ret.redeems_today >= data._ret.max_redeem_per_day) {
                allow_redeem = false;
            }
            if (allow_redeem) {
                allow_redeem = canTicketBeRedeemedNow(data);
            }
        }
        return allow_redeem;
    }
    function displayTicketInfoButtons(data) {
        let div = $('<div>').css('text-align', 'center');
        if (!data._ret.is_paid && !data._ret.is_without_order) {
            $('<h4 class="saso-scan-msg-error">').html(sprintf(/* translators: %s: order status */__('Ticket is NOT paid (%s).', 'event-tickets-with-ticket-scanner'), data._ret.order_status)).appendTo(div);
        }
        $('<button class="button-ticket-options">').html(_x('Reload', 'label', 'event-tickets-with-ticket-scanner')).appendTo(div).on('click', e=>{
            retrieveTicket(system.code, true);
        });
        // Ticket Info button — opens the fullscreen overlay
        if (system._ticketInfoHtml) {
            $('<button class="button-ticket-options">').html(_x('Ticket Info', 'label', 'event-tickets-with-ticket-scanner')).appendTo(div).on('click', e=>{
                showTicketInfoOverlay();
            });
        }
        buildRedeemButton(data, false).appendTo(div);
        if (ticket_scanner_operating_option.ticketScannerDontShowBtnPDF == false) {
            $('<button class="button-ticket-options">').html(_x('PDF', 'label', 'event-tickets-with-ticket-scanner')).appendTo(div).on('click', e=>{
                let btn = $(e.target);
                let originalLabel = btn.text();
                btn.prop('disabled', true).html(_x('PDF', 'label', 'event-tickets-with-ticket-scanner') + ' <span class="saso-btn-spinner"></span>');
                let win = window.open(data.metaObj['wc_ticket']['_url']+'?pdf', '_blank');
                setTimeout(()=>{
                    btn.prop('disabled', false).text(originalLabel);
                }, 1500);
            });
        }
        if (ticket_scanner_operating_option.ticketScannerDontShowBtnBadge == false) {
            $('<button class="button-ticket-options">').html(_x('Badge', 'label', 'event-tickets-with-ticket-scanner')).appendTo(div).on('click', e=>{
                let btn = $(e.target);
                let originalLabel = btn.text();
                btn.prop('disabled', true).html(_x('Badge', 'label', 'event-tickets-with-ticket-scanner') + ' <span class="saso-btn-spinner"></span>');
                _downloadFile('downloadPDFTicketBadge', {'code':data.code}, "eventticket_badge_"+data.code+".pdf", ()=>{
                    // Success callback
                    btn.prop('disabled', false).text(originalLabel);
                }, ()=>{
                    // Error callback
                    btn.prop('disabled', false).text(originalLabel);
                }, (progress)=>{
                    // Progress callback — keep spinner until done
                });
                return false;
            });
        }
        // Venue Image button - show if venue image exists (for all plan types)
        if (data._ret.seating_plan_show_venue_button && data._ret.seat_id > 0) {
            $('<button class="button-ticket-options btn-venue-image">').html(_x('Venue Image', 'label', 'event-tickets-with-ticket-scanner')).appendTo(div).on('click', e=>{
                showVenueImageModal(data);
                return false;
            });
        }
        // Visual Seating Plan button - show only for visual plans (lazy loaded)
        if (data._ret.seating_plan_show_visual_button && data._ret.seat_id > 0) {
            $('<button class="button-ticket-options btn-seating-plan">').html(_x('Seating Plan', 'label', 'event-tickets-with-ticket-scanner')).appendTo(div).on('click', e=>{
                loadAndShowSeatingPlan(data._ret.seating_plan_id, data._ret.seat_id, data._ret);
                return false;
            });
        }

        div.append(displayRedeemedTicketsInfo(data));
        div.append(displayTimezoneInformation(data));
        $('#ticket_info_btns').html(div);
    }
    /**
     * Build a "Redeem" button as a jQuery element.
     *
     * Caller appends the result to its container. By default the button
     * is disabled and grey - it enables itself green if canTicketBeRedeemed()
     * returns true for the data passed in, so the caller does not have to
     * wire that condition again. The "again" variant is the same button with
     * a different label (used in the post-redeem multi-pass flow).
     */
    function buildRedeemButton(data, again) {
        let label = again
            ? _x('Redeem again', 'label', 'event-tickets-with-ticket-scanner')
            : _x('Redeem Ticket', 'label', 'event-tickets-with-ticket-scanner');
        let btn = $('<button class="button-ticket-options">').html(label)
            .css("background-color", 'gray').css('color', 'white')
            .prop("disabled", true)
            .on('click', e => redeemTicket(system.code));
        if (canTicketBeRedeemed(data)) {
            btn.prop("disabled", false).css('background-color', 'green');
        }
        return btn;
    }

    // Helper: escape HTML
    function escapeHtml(text) {
        // Security (26.11.2026, Security-Sweep): the single quote was missing, so
        // the helper was unsafe in attribute contexts. All five characters are
        // escaped now (reference: scanner-offline.js).
        if (text == null) return '';
        return String(text).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    // Build SVG seating map (same approach as seating_frontend.js)
    function buildSeatingPlanSvg(planData, currentSeatId) {
        let meta = planData.meta || {};
        let width = meta.canvas_width || 800;
        let height = meta.canvas_height || 600;
        let bgColor = meta.background_color || '#ffffff';
        let bgImage = meta.background_image || planData.planImage || '';

        let svg = '<svg class="saso-seat-map-readonly" viewBox="0 0 ' + width + ' ' + height + '" style="background-color: ' + bgColor + ';">';

        // Background image
        if (bgImage) {
            svg += '<image href="' + escapeHtml(bgImage) + '" x="0" y="0" width="' + width + '" height="' + height + '" preserveAspectRatio="xMidYMid meet" />';
        }

        // Decorations layer
        (meta.decorations || []).forEach(function(el) {
            svg += buildSvgElement(el);
        });

        // Lines layer
        (meta.lines || []).forEach(function(el) {
            svg += buildSvgElement(el);
        });

        // Labels layer
        (meta.labels || []).forEach(function(el) {
            svg += buildSvgElement(el);
        });

        // Seats layer
        (planData.seats || []).forEach(function(seat) {
            svg += buildSeatSvgElement(seat, currentSeatId);
        });

        svg += '</svg>';
        return svg;
    }

    // Build SVG element (decoration, line, label)
    function buildSvgElement(el) {
        let type = el.type || 'rect';
        let x = parseFloat(el.x) || 0;
        let y = parseFloat(el.y) || 0;
        let fill = el.fill || 'transparent';
        let stroke = el.stroke || 'none';
        let strokeWidth = el.strokeWidth || 1;
        let fillOpacity = el.fillOpacity !== undefined ? (parseFloat(el.fillOpacity) / 100) : 1;
        let strokeOpacity = el.strokeOpacity !== undefined ? (parseFloat(el.strokeOpacity) / 100) : 0;

        let svgEl = '';
        switch (type) {
            case 'rect':
                let rw = parseFloat(el.width) || 50;
                let rh = parseFloat(el.height) || 50;
                let rx = el.rx || 0;
                svgEl = '<rect x="' + x + '" y="' + y + '" width="' + rw + '" height="' + rh + '" rx="' + rx + '" fill="' + fill + '" fill-opacity="' + fillOpacity + '" stroke="' + stroke + '" stroke-opacity="' + strokeOpacity + '" stroke-width="' + (strokeOpacity > 0 ? strokeWidth : 0) + '" />';
                break;
            case 'circle':
                let r = parseFloat(el.r) || 25;
                let cx = x + r;
                let cy = y + r;
                svgEl = '<circle cx="' + cx + '" cy="' + cy + '" r="' + r + '" fill="' + fill + '" fill-opacity="' + fillOpacity + '" stroke="' + stroke + '" stroke-opacity="' + strokeOpacity + '" stroke-width="' + (strokeOpacity > 0 ? strokeWidth : 0) + '" />';
                break;
            case 'line':
                let x1 = parseFloat(el.x1) || 0;
                let y1 = parseFloat(el.y1) || 0;
                let x2 = parseFloat(el.x2) || 100;
                let y2 = parseFloat(el.y2) || 100;
                let lineOpacity = el.strokeOpacity !== undefined ? (parseFloat(el.strokeOpacity) / 100) : 1;
                svgEl = '<line x1="' + x1 + '" y1="' + y1 + '" x2="' + x2 + '" y2="' + y2 + '" stroke="' + stroke + '" stroke-opacity="' + lineOpacity + '" stroke-width="' + strokeWidth + '" />';
                break;
            case 'text':
                let fontSize = el.fontSize || 14;
                svgEl = '<text x="' + x + '" y="' + y + '" fill="' + fill + '" fill-opacity="' + fillOpacity + '" font-size="' + fontSize + '" font-family="sans-serif">' + escapeHtml(el.text || '') + '</text>';
                break;
            case 'image':
                let iw = el.width || 100;
                let ih = el.height || 100;
                svgEl = '<image href="' + escapeHtml(el.href || '') + '" x="' + x + '" y="' + y + '" width="' + iw + '" height="' + ih + '" opacity="' + fillOpacity + '" />';
                break;
        }
        return svgEl;
    }

    // Build seat SVG element
    function buildSeatSvgElement(seat, currentSeatId) {
        let meta = seat.meta || {};
        let posX = parseFloat(meta.pos_x) || parseFloat(meta.x) || 0;
        let posY = parseFloat(meta.pos_y) || parseFloat(meta.y) || 0;
        let shapeConfig = meta.shape_config || {width: 30, height: 30};
        let shapeType = meta.shape_type || meta.shape || 'rect';
        let seatWidth = parseFloat(shapeConfig.width) || parseFloat(meta.width) || 30;
        let seatHeight = parseFloat(shapeConfig.height) || parseFloat(meta.height) || 30;
        let seatLabel = meta.seat_label || seat.seat_identifier || '';
        let seatColor = meta.color || '#4CAF50';

        let isCurrent = seat.is_current || (String(seat.id) === String(currentSeatId));
        let fillColor = isCurrent ? '#4CAF50' : (seatColor || '#cccccc');
        let opacity = isCurrent ? '1' : '0.4';
        let strokeColor = isCurrent ? '#ff0000' : 'transparent';
        let strokeWidth = isCurrent ? '4' : '0';

        let svgEl = '';
        let textX, textY;

        if (shapeType === 'circle') {
            let r = seatWidth / 2;
            let cx = posX + r;
            let cy = posY + r;
            textX = cx;
            textY = cy;
            svgEl = '<circle cx="' + cx + '" cy="' + cy + '" r="' + r + '" fill="' + fillColor + '" opacity="' + opacity + '" stroke="' + strokeColor + '" stroke-width="' + strokeWidth + '"' + (isCurrent ? ' class="current-seat"' : '') + ' />';
        } else {
            textX = posX + seatWidth / 2;
            textY = posY + seatHeight / 2;
            svgEl = '<rect x="' + posX + '" y="' + posY + '" width="' + seatWidth + '" height="' + seatHeight + '" rx="3" fill="' + fillColor + '" opacity="' + opacity + '" stroke="' + strokeColor + '" stroke-width="' + strokeWidth + '"' + (isCurrent ? ' class="current-seat"' : '') + ' />';
        }

        // Seat label
        let labelSize = Math.min(seatWidth, seatHeight) * 0.35;
        svgEl += '<text x="' + textX + '" y="' + textY + '" text-anchor="middle" dominant-baseline="middle" fill="' + (isCurrent ? '#fff' : '#333') + '" font-size="' + labelSize + '" font-weight="bold" pointer-events="none">' + escapeHtml(seatLabel) + '</text>';

        return svgEl;
    }

    function showVenueImageModal(data) {
        let ret = data._ret;
        // Create modal overlay
        let overlay = $('<div class="seating-plan-modal-overlay">').on('click', function(e) {
            if (e.target === this) {
                $(this).remove();
            }
        });
        let modal = $('<div class="seating-plan-modal">');

        // Header with close button
        let header = $('<div class="seating-plan-modal-header">');
        $('<h3>').text(ret.seating_plan_name || _x('Venue', 'label', 'event-tickets-with-ticket-scanner')).appendTo(header);
        $('<button class="seating-plan-modal-close">&times;</button>').on('click', function() {
            overlay.remove();
        }).appendTo(header);
        modal.append(header);

        // Content area
        let content = $('<div class="seating-plan-modal-content">');

        // Seat info banner
        let seatBanner = $('<div class="seating-plan-seat-banner">');
        // Escape the guest-controlled seat label / category before they are
        // written into the banner HTML. CVE-2026-137139.
        seatBanner.html('<strong>' + escapeHtml(ret.seat_label_text || _x('Seat', 'label', 'event-tickets-with-ticket-scanner')) + ':</strong> ' +
            escapeHtml(ret.seat_label) + (ret.seat_category ? ' (' + escapeHtml(ret.seat_category) + ')' : ''));
        content.append(seatBanner);

        // Plan description if available
        if (ret.seating_plan_description) {
            let descDiv = $('<div class="seating-plan-description">').text(ret.seating_plan_description);
            content.append(descDiv);
        }

        // Venue image
        let imgContainer = $('<div class="seating-plan-image-container">');
        let img = $('<img>').attr('src', ret.seating_plan_image_url).attr('alt', ret.seating_plan_name || 'Venue');
        imgContainer.append(img);
        content.append(imgContainer);

        modal.append(content);

        // Footer with close button
        let footer = $('<div class="seating-plan-modal-footer">');
        $('<button class="button-ticket-options">').text(_x('Close', 'label', 'event-tickets-with-ticket-scanner')).on('click', function() {
            overlay.remove();
        }).appendTo(footer);
        modal.append(footer);

        overlay.append(modal);
        $('body').append(overlay);
    }

    // Load seating plan data via REST endpoint and show modal (lazy loading)
    function loadAndShowSeatingPlan(planId, seatId, ticketRet) {
        // Show loading overlay
        let loadingOverlay = $('<div class="seating-plan-modal-overlay">');
        let loadingModal = $('<div class="seating-plan-modal" style="text-align:center;padding:40px;">');
        loadingModal.html('<p>' + __('Loading seating plan...', 'event-tickets-with-ticket-scanner') + '</p>');
        loadingOverlay.append(loadingModal);
        $('body').append(loadingOverlay);

        // Fetch seating plan data via REST endpoint
        _makeGet('seating_plan', {plan_id: planId, seat_id: seatId}, function(data) {
            loadingOverlay.remove();
            if (data) {
                showSeatingPlanModal(data, ticketRet);
            } else {
                alert(_x('Failed to load seating plan', 'label', 'event-tickets-with-ticket-scanner'));
            }
        }, function(response) {
            loadingOverlay.remove();
            alert(_x('Error loading seating plan', 'label', 'event-tickets-with-ticket-scanner'));
        });
    }

    function showSeatingPlanModal(planData, ticketRet) {
        if (!planData) {
            alert(_x('Seating plan data not available', 'label', 'event-tickets-with-ticket-scanner'));
            return;
        }

        // Create modal overlay
        let overlay = $('<div class="seating-plan-modal-overlay">').on('click', function(e) {
            if (e.target === this) {
                $(this).remove();
            }
        });
        let modal = $('<div class="seating-plan-modal seating-plan-modal-large">');

        // Header with close button
        let header = $('<div class="seating-plan-modal-header">');
        $('<h3>').text(planData.planName || _x('Seating Plan', 'label', 'event-tickets-with-ticket-scanner')).appendTo(header);
        $('<button class="seating-plan-modal-close">&times;</button>').on('click', function() {
            overlay.remove();
        }).appendTo(header);
        modal.append(header);

        // Content area with seating plan
        let content = $('<div class="seating-plan-modal-content">');

        // Seat info banner
        let seatBanner = $('<div class="seating-plan-seat-banner">');
        // Escape the guest-controlled seat label / category before they are
        // written into the banner HTML. CVE-2026-137139.
        seatBanner.html('<strong>' + escapeHtml(ticketRet.seat_label_text || _x('Seat', 'label', 'event-tickets-with-ticket-scanner')) + ':</strong> ' +
            escapeHtml(ticketRet.seat_label) + (ticketRet.seat_category ? ' (' + escapeHtml(ticketRet.seat_category) + ')' : ''));
        content.append(seatBanner);

        // Plan description if available
        if (ticketRet.seating_plan_description) {
            let descDiv = $('<div class="seating-plan-description">').text(ticketRet.seating_plan_description);
            content.append(descDiv);
        }

        // Build SVG seating plan using the same approach as seating_frontend.js
        let canvasContainer = $('<div class="seating-plan-canvas-container">');
        if (planData.seats && planData.seats.length > 0) {
            // Build full SVG with decorations, lines, labels, and seats
            let svgHtml = buildSeatingPlanSvg(planData, planData.currentSeatId);
            canvasContainer.html(svgHtml);
        } else if (planData.planImage) {
            // Fallback: show venue image only
            let imgContainer = $('<div class="seating-plan-image-container">');
            let img = $('<img>').attr('src', planData.planImage).attr('alt', planData.planName || 'Venue');
            imgContainer.append(img);
            canvasContainer.append(imgContainer);
        } else {
            // No visual data available
            canvasContainer.html('<p style="text-align:center;padding:40px;">' +
                _x('No seating plan visualization available.', 'label', 'event-tickets-with-ticket-scanner') + '</p>');
        }

        content.append(canvasContainer);
        modal.append(content);

        // Footer with close button
        let footer = $('<div class="seating-plan-modal-footer">');
        $('<button class="button-ticket-options">').text(_x('Close', 'label', 'event-tickets-with-ticket-scanner')).on('click', function() {
            overlay.remove();
        }).appendTo(footer);
        modal.append(footer);

        overlay.append(modal);
        $('body').append(overlay);
    }
    function displayRedeemedTicketsInfo(data) {
        let div = $('<div>');
        let show = false;
        if (data._ret.tickets_redeemed_show) {
            show = true;
            $('<div style="color:black !important">').html(sprintf(/* translators: %d: amount redeemed tickets */__('%d tickets of this event (product) redeemed already by stats', 'event-tickets-with-ticket-scanner'), data._ret.tickets_redeemed)).appendTo(div);
        }
        if (data._ret.tickets_redeemed_show_c) {
            show = true;
            $('<div style="color:black !important">').html(sprintf(/* translators: %d: amount redeemed tickets */__('%d tickets of this event (product) redeemed already', 'event-tickets-with-ticket-scanner'), data._ret.tickets_redeemed_by_codes)).appendTo(div);
        }
        if (data._ret.tickets_redeemed_show_cn) {
            show = true;
            $('<div style="color:black !important">').html(sprintf(/* translators: %d: amount redeemed tickets */__('%d tickets of this event (product) not redeemed yet', 'event-tickets-with-ticket-scanner'), data._ret.tickets_redeemed_not_by_codes)).appendTo(div);
        }
        if (show) {
            div.css('text-align', 'center');
            div.css("padding-top", "10px");
            return div;
        }
        return '';
    }
    function updateTicketScannerInfoArea(content) {
        $('#ticket_scanner_info_area').html(content);
        if (toBool(myAjax.ticketScannerDisplayTimes)) {
            let data = system.data;
            if (data != null && typeof data != "undefined" && typeof data._ret != "undefined" && typeof data._ret._server != "undefined") {
                let div = $('<div style="padding-top:30px;">');
                div.append("Server: "+data._ret._server.time+" "+data._ret._server.timezone.timezone+" Offset: "+data._ret._server.timezone.timezone+"<br>");
                let date = new Date();
                div.append("Local: "+date+"<br>");
                system.TIMEAREA.html(div);
            }
        }
    }
    function updateLastScanTime() {
        let now = new Date();
        let timeStr = now.toLocaleTimeString();
        let el = $('#last_scan_time');
        if (el.length === 0) {
            system.TIMEAREA.prepend($('<div id="last_scan_time" style="font-size:0.85em;color:#666;padding:2px 0;">').html(
                sprintf(/* translators: %s: time of last scan */__('Last scan: %s', 'event-tickets-with-ticket-scanner'), timeStr)
            ));
        } else {
            el.html(sprintf(/* translators: %s: time of last scan */__('Last scan: %s', 'event-tickets-with-ticket-scanner'), timeStr));
        }
    }
    function displayTimezoneInformation(data) {
        let div = $('<div>').css('text-align', 'center');
        if (typeof system.PARA.displaytime !== "undefined") {
            div.css("padding", "10px;");
            //console.log(data);
            div.append("Ticket start timestamp: "+(data._ret.ticket_start_date_timestamp*1000)+"<br>");
            let d_t_s = new Date(data._ret.ticket_start_date_timestamp*1000);
            div.append("Ticket start timestamp date: "+d_t_s+"<br>");

            div.append("Ticket end timestamp: "+(data._ret.ticket_end_date_timestamp*1000)+"<br>");
            let d_t_e = new Date(data._ret.ticket_end_date_timestamp*1000);
            div.append("Ticket end timestamp date: "+d_t_e+"<br>");

            if (typeof data._ret._server !== "undefined") {
                try {
                    div.append("Server timezone: "+data._ret._server.timezone.timezone+" Offset: "+data._ret._server.timezone.timezone+"<br>");
                    div.append("Server time: "+data._ret._server.time+"<br>");
                    div.append("UTC time: "+data._ret._server.UTC_time+"<br>");
                    if (typeof data._ret.is_date_set != "undefined" && data._ret.is_date_set) {
                        let date = new Date(data._ret.redeem_allowed_from);
                        div.append('Redeem allowed from: '+date+'<br>');
                        date = new Date(data._ret.redeem_allowed_until);
                        div.append("Redeem allowed until: "+date+"<br>");
                    }
                } catch(e) {
                    //console.log(e);
                }
            }

            let d_ts_n = new Date();
            div.append("Ticket scanner browser now-date: "+d_ts_n+"<br>");
        }
        return div;
    }
    function cleanPublicTicketNumber(code) {
        // Security (26.11.2026, Security-Sweep): the old version only replaced
        // "'" with "-" — "<", ">" and '"' survived and the value is rendered as
        // HTML in several places. An allowlist is the safe base: a ticket number
        // is alphanumeric plus the separators the plugin itself uses.
        if (code) {
            return String(code).replace(/[^A-Za-z0-9_\-:]/g, "").trim();
        }
        return '';
    }
    function addInputField() {
        let div = $('<div>').css('text-align', 'center');
        $('<label for="barcode_scanner_input" class="form-label" style="color:#837878">').html(__('For QR code barcode scanner', 'event-tickets-with-ticket-scanner')).appendTo(div);
        $('<br>').appendTo(div);
        let inputField = $('<input style="width:70%;" name="barcode_scanner_input" placeholder="'+_x('Type in the ticket number and hit ENTER (optional to scanning)', 'attr', 'event-tickets-with-ticket-scanner')+'" type="text">')
            .appendTo(div)
            .on("change", ()=>{
                let code = cleanPublicTicketNumber(inputField.val());
                if (code != "") {
                    clearOrderInfos();
                    retrieveTicket(code, false, ()=>{
                        inputField.focus();
                        inputField.select();
                    });
                }
            })
            .on("keypress", event=>{
                if (event.key === "Enter") {
                    let code = cleanPublicTicketNumber(inputField.val());
                    if (code != "") {
                        event.preventDefault();
                        clearOrderInfos();
                        retrieveTicket(code, false, ()=>{
                            inputField.focus();
                            inputField.select();
                        });
                    }
                }
            });
        system.INPUTFIELD = div;
    }
    function addRemoveAuthTokenButton() {
        let div = $('<div style="padding-top:10px;">').css('text-align', 'center');
        $('<button style="background-color:red;color:white;">')
            .html("Remove Auth Token")
            .appendTo(div)
            .on("click", e=>{
                if (confirm("Do you want to delete the auth token?")) {
                    setAuthToken();
                    showScanOptions();
                }
            });
        system.AUTHTOKENREMOVEBUTTON = div;
    }
    function addClearCamDeviceButton() {
        let btn = $('<button class="button-ticket-options">').html(__('Clear the stored cam device', 'event-tickets-with-ticket-scanner')).on("click", event=>{
            _storeValue("ticketScannerCameraId", "", 1);
            window.location.reload(true);
        });
        if (!system.ADDITIONBUTTONS) system.ADDITIONBUTTONS = $('<div style="text-align:center;margin-top:20px;">');
        system.ADDITIONBUTTONS.append(btn);
    }
    function initStyle() {
        document.getElementsByClassName('ticket_content')[0].style.borderRadius="12px";
        let content = '';
        content += 'button.button-ticket-options {width:90%;margin-left:auto;margin-right:auto;margin-bottom:15px;display:block;border-radius:12px;padding:10px 15px;text-align:center;}';
        var tc = myAjax.ticketScannerThemeColor || '#008CBA';
        content += 'button.button-primary {background-color:'+tc+';color:white;border-color:'+tc+';}';
        content += '@media screen and (min-width: 720px) { button.button-ticket-options{width:50%;} }';
        // Seating Plan Modal Styles
        content += '.seating-plan-modal-overlay {position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.7);z-index:10000;display:flex;align-items:center;justify-content:center;padding:10px;box-sizing:border-box;}';
        content += '.seating-plan-modal {background:#fff;border-radius:12px;max-width:95vw;max-height:95vh;width:800px;display:flex;flex-direction:column;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,0.3);}';
        content += '.seating-plan-modal-large {width:90vw;max-width:1200px;}';
        content += '.seating-plan-modal-header {display:flex;justify-content:space-between;align-items:center;padding:15px 20px;border-bottom:1px solid #eee;background:#f5f5f5;}';
        content += '.seating-plan-modal-header h3 {margin:0;font-size:1.2em;color:#333;}';
        content += '.seating-plan-modal-close {background:none;border:none;font-size:28px;cursor:pointer;color:#666;padding:0 5px;line-height:1;}';
        content += '.seating-plan-modal-close:hover {color:#000;}';
        content += '.seating-plan-modal-content {flex:1;overflow:auto;padding:15px;}';
        content += '.seating-plan-seat-banner {background:#4CAF50;color:#fff;padding:12px 15px;border-radius:8px;margin-bottom:15px;text-align:center;font-size:1.1em;}';
        content += '.seating-plan-canvas-container {position:relative;background:#f9f9f9;border-radius:8px;overflow:hidden;min-height:200px;}';
        content += '.saso-seat-map-readonly {width:100%;height:auto;display:block;}';
        content += '.saso-seat-map-readonly .current-seat {animation:pulse-seat 1.5s ease-in-out infinite;}';
        content += '@keyframes pulse-seat {0%,100%{stroke-width:4px;} 50%{stroke-width:8px;}}';
        content += '.seating-plan-image-container {position:relative;width:100%;}';
        content += '.seating-plan-image-container img {width:100%;height:auto;display:block;}';
        content += '.seating-plan-seat-marker {position:absolute;transform:translate(-50%,-50%);width:40px;height:40px;background:#4CAF50;border:3px solid #ff0000;border-radius:50%;display:flex;align-items:center;justify-content:center;animation:pulse-marker 1.5s ease-in-out infinite;box-shadow:0 2px 10px rgba(0,0,0,0.3);}';
        content += '.seating-plan-seat-marker span {color:#fff;font-weight:bold;font-size:10px;text-align:center;}';
        content += '@keyframes pulse-marker {0%,100%{transform:translate(-50%,-50%) scale(1);} 50%{transform:translate(-50%,-50%) scale(1.2);}}';
        content += '.seating-plan-modal-footer {padding:15px 20px;border-top:1px solid #eee;text-align:center;}';
        content += '.seating-plan-modal-footer button {width:auto;display:inline-block;padding:10px 30px;}';
        content += '.btn-seating-plan {background:#2196F3 !important;color:#fff !important;}';
        content += '.btn-venue-image {background:#FF9800 !important;color:#fff !important;}';
        content += '.seating-plan-description {background:#f0f0f0;padding:10px 15px;border-radius:6px;margin-bottom:15px;color:#555;font-size:0.95em;}';
        // Full-viewport scan feedback layer (3.4.2): fixed, pointer-transparent,
        // covers 100vh (dvh where supported), sits BELOW the scanner card
        // (9999) and below the seating modal (10000) — the card keeps its own
        // readable surface, so the ticket info contrast is unchanged.
        content += '.saso-scan-feedback {position:fixed;top:0;left:0;width:100vw;height:100vh;height:100dvh;z-index:9998;pointer-events:none;}';
        content += '.saso-scan-feedback--success {background:#16a34a;}';
        content += '.saso-scan-feedback--error {background:#dc2626;}';
        // Orange warning layer for the calm-echo "red/orange" owner option
        // (scannerCalmEcho): the echo can be painted as a warning instead of
        // a calm green confirmation.
        content += '.saso-scan-feedback--warning {background:#f59e0b;}';
        content += '.saso-scan-msg-warning {color:#b45309 !important;}';
        content += '.saso-scan-feedback-front .saso-scan-msg-warning {color:#78350f !important;}';
        // B1 contrast polish (card I follow-up): the modern scanner card is
        // transparent (body.saso-scanner-standalone .saso-ticket), so while the
        // color layer is active the card carries its own translucent white
        // backdrop. css 'red' (#ff0000) caps at 3.998:1 even on pure white, so
        // red accents also darken to #b91c1c in the layer state; the base rule
        // keeps the exact previous red outside the layer (neutral states are
        // pixel-identical). Green accents (#008000) reach 4.7:1 on the backdrop
        // and keep their original inline styling.
        content += '.saso-scan-feedback-front {position:relative;z-index:9999;background:rgba(255,255,255,0.92);}';
        content += '.saso-scan-msg-error {color:red !important;}';
        content += '.saso-scan-feedback-front .saso-scan-msg-error {color:#b91c1c !important;}';
        content += '.saso-scan-feedback-front--oncolor.saso-fb-text-white {background:transparent;}';
        content += '.saso-scan-feedback-front--oncolor.saso-fb-text-white h1, .saso-scan-feedback-front--oncolor.saso-fb-text-white h3, .saso-scan-feedback-front--oncolor.saso-fb-text-white h4, .saso-scan-feedback-front--oncolor.saso-fb-text-white h5, .saso-scan-feedback-front--oncolor.saso-fb-text-white p, .saso-scan-feedback-front--oncolor.saso-fb-text-white div, .saso-scan-feedback-front--oncolor.saso-fb-text-white span, .saso-scan-feedback-front--oncolor.saso-fb-text-white b, .saso-scan-feedback-front--oncolor.saso-fb-text-white i {color:#ffffff !important;}';
        content += '.saso-scan-feedback-front--oncolor.saso-fb-text-black h1, .saso-scan-feedback-front--oncolor.saso-fb-text-black h3, .saso-scan-feedback-front--oncolor.saso-fb-text-black h4, .saso-scan-feedback-front--oncolor.saso-fb-text-black h5, .saso-scan-feedback-front--oncolor.saso-fb-text-black p, .saso-scan-feedback-front--oncolor.saso-fb-text-black div, .saso-scan-feedback-front--oncolor.saso-fb-text-black span, .saso-scan-feedback-front--oncolor.saso-fb-text-black b, .saso-scan-feedback-front--oncolor.saso-fb-text-black i {color:#111111 !important;}';
        addStyleCode(content);
    }
    function refreshNoncePeriodically() {
        // check if the last check of nonce is older than 4 minutes
        // do a ping to get the new nonce
        setInterval(()=>{
            let last_check = system.last_nonce_check;
            if (last_check == null || last_check == "") {
                last_check = 0;
            }
            let now = new Date().getTime();
            if (now - last_check > 240000) {
                _makeGet('ping', [], data=>{
                });
            }
        }, 60000);
    }
    	
    function speak(text) {
		if (TTS != null) {
			TTS.speak(text);
		}
	}
	/**
	 * tts.js — Robust Web TTS for Ticket Scanner
	 * - No UI. No static strings.
	 * - Optional language override per call; null/undefined → browser language with sensible fallbacks.
	 * - Safe across Chrome/Edge/Safari/Firefox (Web Speech API).
	 * - Handles multiple calls, cancels overlaps, async voice loading, and user-activation policy.
	 */
	function initTTS() {
		const RESULT = Object.freeze({
			OK: "ok",
			UNSUPPORTED: "unsupported",
			NEEDS_ACTIVATION: "needs_activation",
			BUSY: "busy",
			ERROR: "error",
		});

		let voices = [];
		let voicesReady = false;
		let speaking = false;
		let activated = false;

		// ---------- feature & policy helpers ----------
		const hasTTS = () =>
			typeof window !== "undefined" &&
			"speechSynthesis" in window &&
			"SpeechSynthesisUtterance" in window;

		const isUserActivated = () => {
			const ua = navigator.userActivation;
			// Some browsers expose hasBeenActive, others just isActive; either is fine to proceed after a user gesture.
			return !!(ua && (ua.isActive || ua.hasBeenActive));
		};

		const pageOK = () =>
			(typeof document === "undefined" || document.visibilityState === "visible") &&
			(typeof document === "undefined" || !document.hasFocus || document.hasFocus());

		// ---------- language & voices ----------
		function detectLang() {
			const prefs = Array.isArray(navigator.languages) && navigator.languages.length
			? navigator.languages
			: [navigator.language || "en-US"];

			const normalized = prefs
			.filter(Boolean)
			.map(l => l.replace("_", "-"))
			.map(l => (l.length === 2
				? (l === "de" ? "de-DE" : l === "en" ? "en-US" : l)
				: l));

			const fallbacks = ["en-US", "en-GB", "de-DE", "fr-FR", "es-ES", "it-IT"];
			return [...normalized, ...fallbacks].find(Boolean);
		}

		function loadVoices() {
			try {
			voices = window.speechSynthesis.getVoices() || [];
			if (!voices.length) {
				window.speechSynthesis.onvoiceschanged = () => {
				voices = window.speechSynthesis.getVoices() || [];
				voicesReady = true;
				};
			} else {
				voicesReady = true;
			}
			} catch { /* noop */ }
		}

		function pickVoice(langCode) {
			if (!voices || !voices.length) return null;
			// exact match > language prefix match
			return (
			voices.find(v => v.lang === langCode) ||
			voices.find(v => v.lang && v.lang.toLowerCase().startsWith((langCode || "").toLowerCase().slice(0, 2))) ||
			null
			);
		}

		// ---------- activation ----------
		/**
		 * Prime TTS after a user gesture (click/tap). Silent, fast, idempotent.
		 * Call this once from your own UI handler (e.g., "Start scanning").
		 */
		function prime(lang) {
			if (!hasTTS()) return RESULT.UNSUPPORTED;
			loadVoices();
			const chosen = lang ?? detectLang();
			try {
			const u = new SpeechSynthesisUtterance(".");
			u.lang = chosen;
			u.volume = 0; // silent
			u.rate = 1; u.pitch = 1;
			const v = pickVoice(chosen);
			if (v) u.voice = v;
			window.speechSynthesis.cancel();
			window.speechSynthesis.speak(u);
			activated = true;
			return RESULT.OK;
			} catch {
			return RESULT.ERROR;
			}
		}

		// ---------- speak ----------
		/**
		 * Speak a text. Returns a Promise<RESULT>.
		 * @param {string} text
		 * @param {{ lang?: string|null, rate?: number, pitch?: number }} [opts]
		 */
		function speak(text, opts = {}) {
			return new Promise((resolve) => {
			if (!text || typeof text !== "string") return resolve(RESULT.ERROR);
			if (!hasTTS()) return resolve(RESULT.UNSUPPORTED);
			if (!pageOK()) return resolve(RESULT.NEEDS_ACTIVATION);

			// If site hasn’t called prime() under a user gesture, some browsers will block.
			// We surface that cleanly so the host app can call TTS.prime() from a click/tap.
			if (!activated && !isUserActivated()) return resolve(RESULT.NEEDS_ACTIVATION);

			try {
				if (speaking) {
				// cancel current queue/utterance to avoid overlaps
				window.speechSynthesis.cancel();
				speaking = false;
				}

				if (!voicesReady) loadVoices();

				const lang = (opts.lang === null || typeof opts.lang === "undefined")
				? detectLang()
				: (opts.lang || detectLang());

				const u = new SpeechSynthesisUtterance(text);
				u.lang  = lang;
				u.rate  = (typeof opts.rate === "number" && opts.rate > 0) ? opts.rate : 1;
				u.pitch = (typeof opts.pitch === "number" && opts.pitch > 0) ? opts.pitch : 1;

				const v = pickVoice(lang);
				if (v) u.voice = v;

				u.onstart = () => { speaking = true; };
				u.onend   = () => { speaking = false; resolve(RESULT.OK); };
				u.onerror = () => { speaking = false; resolve(RESULT.ERROR); };

				window.speechSynthesis.cancel(); // clear queue
				window.speechSynthesis.speak(u);
			} catch {
				resolve(RESULT.ERROR);
			}
			});
		}

		return { prime, speak, RESULT };
	}

    function starten() {
        $ = jQuery;
        initStyle();
        bindFeedbackResetOnButtonClick();
        addMetaTag("viewport", "width=device-width, initial-scale=1");
        // Show spinner in reader area immediately — stays until ping completes
        $('#reader').html(_getSpinnerHTML());
        _makeGet('ping', [], data=>{
            system.data = data; // initialer daten empfang mit options
            system.img_pfad = data.img_pfad;
            system.PARA = basics_ermittelURLParameter();

            if (toBool(myAjax.ticketScannerDontShowOptionControls)) {
                setRedeemImmediately(toBool(myAjax.ticketScannerScanAndRedeemImmediately));
                setDistractFree(toBool(myAjax.ticketScannerHideTicketInformation));
                setStartCamWithoutButtonClicked(toBool(myAjax.ticketScannerStartCamWithoutButtonClicked));
                setVibrate(toBool(myAjax.ticketScannerVibrate));
                ticket_scanner_operating_option.ticketScannerStopCameraWhenPreviewHidden =
                    toBool(myAjax.ticketScannerStopCameraWhenPreviewHidden);
            } else {
                if (system.PARA.redeemauto || _loadValue("ticket_scanner_operating_option.redeem_auto") == "1" || setRedeemImmediately(toBool(myAjax.ticketScannerScanAndRedeemImmediately))) {
                    setRedeemImmediately(true);
                }
                if (system.PARA.distractfree || _loadValue("ticket_scanner_operating_option.distract_free") == "1" || toBool(myAjax.ticketScannerHideTicketInformation)) {
                    setDistractFree(true);
                }
                if (system.PARA.distractfreeshowshortdesc || _loadValue("ticket_scanner_operating_option.distract_free_show_short_desc") == "1" || toBool(myAjax.ticketScannerHideTicketInformationShowShortDesc)) {
                    setDistractFreeShowShortDesc(true);
                }
                if (system.PARA.startcam || _loadValue("ticket_scanner_operating_option.ticketScannerStartCamWithoutButtonClicked") == "1" || toBool(myAjax.ticketScannerStartCamWithoutButtonClicked)) {
                    setStartCamWithoutButtonClicked(true);
                }
                if (system.PARA.speak || _loadValue("ticket_scanner_operating_option.speak") == "1" || toBool(myAjax.ticketScannerSpeakText)) {
                    setSpeakCheckbox(true);
                }
                if (_loadValue("ticket_scanner_operating_option.vibrate") == "1" || toBool(myAjax.ticketScannerVibrate)) {
                    setVibrate(true);
                }
                if (_loadValue("ticket_scanner_operating_option.ticketScannerRedeemButtonAtTop") == "0") {
                    setRedeemButtonAtTop(false);
                }
            }

            initAuthToken();
            addInputField();
            addClearCamDeviceButton();
            addRemoveAuthTokenButton();
            showScanOptions();
            refreshNoncePeriodically();

            if (system.PARA.code) {
                system.code = system.PARA.code;
                if (system.code != "") {
                    system.code = cleanPublicTicketNumber(system.code);
                    system.INPUTFIELD.val(system.code);
                    // Show spinner in ticket_info area immediately — space is reserved
                    $('#ticket_info').html(_getSpinnerHTML()).css("display", "block");
                    $('#ticket_info_retrieved').html(_getSpinnerHTML());
                    retrieveTicket(system.code);
                }
            } else {
                startScanner();
                //showScanNextTicketButton();
            }

            registerServiceWorker();
        });

    }

    function speakText(text, lang) {
        //console.log(text);
        if (ticket_scanner_operating_option.speak) {
            try {
                if (!('speechSynthesis' in window)) return; // kein TTS support

                // Browser-Sprache als Fallback
                const language = lang || navigator.language || "en-US";

                // Cancel laufende Ausgabe
                window.speechSynthesis.cancel();

                // Neues Utterance erzeugen
                const utter = new SpeechSynthesisUtterance(text);
                utter.lang = language;
                utter.rate = 1;
                utter.pitch = 1;

                // Fehlerbehandlung
                utter.onerror = (e) => console.warn("TTS error:", e);

                // Aussprechen
                window.speechSynthesis.speak(utter);
            } catch (e) {
                console.error("TTS failed:", e);
            }
        }
    }

    function registerServiceWorker() {
        if ('serviceWorker' in navigator && myAjax._pwaSWUrl) {
            var scannerScope = window.location.pathname;
            if (scannerScope.charAt(scannerScope.length - 1) !== '/') scannerScope += '/';

            navigator.serviceWorker.register(myAjax._pwaSWUrl, { scope: scannerScope })
                .then(function(registration) {
                    setInterval(function() { registration.update(); }, 3600000);
                })
                .catch(function() {
                    // Not critical - scanner works without SW
                });
        }
    }

    var $;
    //window.onload = starten;
    starten();
} );