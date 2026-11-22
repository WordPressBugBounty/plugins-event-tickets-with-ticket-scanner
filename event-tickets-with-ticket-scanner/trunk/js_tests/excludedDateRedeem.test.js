/**
 * #015678 — excluded dates enforced at check-in (scanner side).
 *
 * ticket_scanner.js is a jQuery IIFE (not require-able) — static pin per the
 * house pattern. Guards the wiring: the early-display flag, the red branch
 * message and the block inside canTicketBeRedeemedNow must stay together;
 * dropping any one of them reopens the "undated ticket scans green on
 * Christmas" hole the server-side #8021 alone would only catch after a
 * redeem attempt.
 */

const fs = require('fs');
const path = require('path');

const js = fs.readFileSync(path.join(__dirname, '..', 'ticket_scanner.js'), 'utf8');
const php = fs.readFileSync(path.join(__dirname, '..', 'sasoEventtickets_Ticket.php'), 'utf8');

describe('excluded dates enforced at check-in (#015678)', () => {
	test('scanner knows the excluded-date early-display flag', () => {
		expect(js).toMatch(/function isRedeemOnExcludedDate\(data\)/);
		expect(js).toMatch(/isRedeemOperationOnExcludedDate/);
	});

	test('canTicketBeRedeemedNow blocks excluded dates', () => {
		expect(js).toMatch(/if \(isRedeemOnExcludedDate\(data\)\) return false;/);
	});

	test('red branch shows the excluded-date message', () => {
		expect(js).toMatch(/isRedeemOnExcludedDate\(data\)\)/);
		expect(js).toMatch(/msg_ticket_not_valid_excluded_date/);
	});

	test('server sends flag + message with the scan info', () => {
		expect(php).toContain('"isRedeemOperationOnExcludedDate"=>$this->isRedeemOperationOnExcludedDate(');
		expect(php).toContain('msg_ticket_not_valid_excluded_date');
	});

	test('redeem authority refuses on excluded dates (#8021)', () => {
		expect(php).toContain('function checkExcludedDate(');
		expect(php).toContain('#8021');
		// wired into BOTH redeem paths (direct + the try/catch variant)
		const calls = php.split('$this->checkExcludedDate($codeObj, $metaObj, $order);').length - 1;
		expect(calls).toBeGreaterThanOrEqual(2);
	});

	test('excluded-date list is filterable (tests + integrations)', () => {
		expect(php).toContain("ticket_daychooser_exclude_dates");
	});
});
