import assert from 'node:assert/strict';
import test from 'node:test';
import { createPurchaseSheetScrollLock } from '../../resources/js/purchase-sheet-scroll.js';

test('restores the saved scroll position after closing the purchase sheet', () => {
	const scheduledFrames = [];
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
	const focusCalls = [];
	const focusTarget = {
		isConnected: true,
		focus: (options) => focusCalls.push(options),
	};
	let scrollY = 1840;
	const scrollLock = createPurchaseSheetScrollLock({
		body,
		getScrollY: () => scrollY,
		requestAnimationFrame: (callback) => scheduledFrames.push(callback),
		scrollTo: (position) => scrollCalls.push(position),
	});

	scrollLock.lock();
	scrollY = 0;
	scrollLock.unlock(focusTarget);

	assert.equal(bodyClasses.has('purchase-sheet-scroll-locked'), false);
	assert.equal(body.style.top, undefined);
	assert.deepEqual(scrollCalls, []);
	assert.equal(scheduledFrames.length, 1);

	scheduledFrames[0]();

	assert.deepEqual(focusCalls, [{ preventScroll: true }]);
	assert.deepEqual(scrollCalls, [1840]);
});
