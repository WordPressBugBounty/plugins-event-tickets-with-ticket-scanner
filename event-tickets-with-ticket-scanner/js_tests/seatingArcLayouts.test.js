/**
 * Seating-Designer: Kreis- und Halbkreis-Bulk-Layouts (Saso 2026-11-19:
 * "können wir auch einen kreis und halbkreis anbieten? nicht nur rows").
 *
 * The designer is a jQuery IIFE (not require-able), so this test pins the
 * wiring statically — the house pattern for designer JS (see
 * seatingGeoResilience.test.js). A future refactor that drops the arc
 * options, the modal toggle, the settings passthrough or the arc math
 * in createSeatRow must fail here.
 */

const fs = require('fs');
const path = require('path');

const js = fs.readFileSync(
	path.join(__dirname, '..', 'js', 'seating_designer.js'),
	'utf8'
);

describe('seating designer arc layouts (circle / semicircle)', () => {
	test('bulk modal offers circle and semicircle directions', () => {
		expect(js).toContain('<option value="circle">');
		expect(js).toContain('<option value="semicircle">');
	});

	test('modal carries arc params (radius, semicircle orientation) hidden by default', () => {
		expect(js).toContain('id="saso-bulk-radius"');
		expect(js).toContain('id="saso-bulk-semi-orient"');
		expect(js).toMatch(/saso-arc-options" style="display:none/);
		// all four orientations selectable
		['top', 'bottom', 'left', 'right'].forEach((o) => {
			expect(js).toContain('<option value="' + o + '">');
		});
	});

	test('direction change toggles arc option visibility', () => {
		expect(js).toMatch(/\$modal\.on\('change', '#saso-bulk-direction'/);
		expect(js).toMatch(/\.saso-arc-options'\)\.toggle\(isArc\)/);
		expect(js).toMatch(/\.saso-arc-orient'\)\.toggle\(dir === 'semicircle'\)/);
	});

	test('settings read passes radius and semiOrient to createSeatRow', () => {
		expect(js).toMatch(/radius:\s*parseInt\(\$modal\.find\('#saso-bulk-radius'\)\.val\(\)\) \|\| 120/);
		expect(js).toMatch(/semiOrient:\s*\$modal\.find\('#saso-bulk-semi-orient'\)\.val\(\) \|\| 'top'/);
	});

	test('createSeatRow computes arc positions with concentric rings', () => {
		// arc cases fall through to shared polar math
		expect(js).toContain("case 'circle':");
		expect(js).toContain("case 'semicircle':");
		expect(js).toMatch(/ringRadius = settings\.radius \+ \(row \* settings\.rowSpacing\)/);
		expect(js).toMatch(/Math\.cos\(theta\)/);
		expect(js).toMatch(/Math\.sin\(theta\)/);
		// semicircle sweep is PI, full circle is 2*PI
		expect(js).toMatch(/2 \* Math\.PI\) \/ settings\.count/);
		expect(js).toMatch(/Math\.PI \/ settings\.count/);
	});

	test('changelog documents the arc layouts (readme + changelog.txt)', () => {
		const readme = fs.readFileSync(path.join(__dirname, '..', 'readme.txt'), 'utf8');
		const changelog = fs.readFileSync(path.join(__dirname, '..', 'changelog.txt'), 'utf8');
		expect(readme).toMatch(/circle and semicircle bulk layouts/i);
		expect(changelog).toMatch(/circle and semicircle bulk layouts/i);
	});
});
