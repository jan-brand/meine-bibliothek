import test from 'node:test';
import assert from 'node:assert/strict';
import {validIsbnBarcode} from '../../resources/js/scanner.js';

test('valid ISBN-13 barcode', () => assert.equal(validIsbnBarcode('9783161484100'), true));
test('invalid check digit', () => assert.equal(validIsbnBarcode('9783161484101'), false));
test('ordinary EAN is not ISBN', () => assert.equal(validIsbnBarcode('4006381333931'), false));
test('incomplete and malformed scans', () => {
    for (const value of ['', '978', '978316148410X', '978-3161484100']) {
        assert.equal(validIsbnBarcode(value), false);
    }
});
