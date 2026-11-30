import assert from 'node:assert/strict';
import test from 'node:test';
import { createPurchaseSheetScrollLock } from '../../resources/js/purchase-sheet-scroll.js';

test('restores the saved scroll position after closing the purchase sheet', () => {
	const scrollCalls = [];
	const bodyClasses = new Set();
	const body = {
		classList: {
			add: (name) => bodyClasses.add(name),
			remove: (name) => bodyClasses.delete(name),
		},
		style: {
			top: '',
			removeProperty(name) {
				delete this[name];
			},
		},
	};
	let scrollY = 1840;
	const scrollLock = createPurchaseSheetScrollLock({
		body,
		getScrollY: () => scrollY,
		scrollTo: (position, options) => scrollCalls.push([position, options]),
	});

	scrollLock.lock();
	scrollY = 0;
	scrollLock.unlock();

	assert.equal(bodyClasses.has('purchase-sheet-scroll-locked'), false);
	assert.equal(body.style.top, undefined);
	assert.deepEqual(scrollCalls, [[1840, { behavior: 'instant' }]]);
});

test('preserves the original body top and saved position across repeated lock calls', () => {
	const scrollCalls = [];
	const bodyClasses = new Set();
	const body = {
		classList: {
			add: (name) => bodyClasses.add(name),
			remove: (name) => bodyClasses.delete(name),
		},
		style: {
			top: '12px',
			removeProperty(name) {
				delete this[name];
			},
		},
	};
	let scrollY = 1840;
	const scrollLock = createPurchaseSheetScrollLock({
		body,
		getScrollY: () => scrollY,
		scrollTo: (position, options) => scrollCalls.push([position, options]),
	});

	scrollLock.lock();
	scrollY = 900;
	scrollLock.lock();
	scrollLock.unlock();
	scrollLock.unlock();

	assert.equal(bodyClasses.has('purchase-sheet-scroll-locked'), false);
	assert.equal(body.style.top, '12px');
	assert.deepEqual(scrollCalls, [[1840, { behavior: 'instant' }]]);
});
