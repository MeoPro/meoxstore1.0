import assert from 'node:assert/strict';
import test from 'node:test';
import {
    restoreHeaderVisibility,
    saveHeaderVisibility,
    shouldApplyStickyHeader,
    shouldHideHeader,
    shouldShowHeader,
} from '../../resources/js/storefront-header-visibility.js';

function createStorage() {
    const values = new Map();

    return {
        getItem: (key) => values.get(key) ?? null,
        setItem: (key, value) => values.set(key, value),
    };
}

test('restores the saved header visibility only after a reload', () => {
    const storage = createStorage();
    saveHeaderVisibility(storage, '/orders/123', true);
    saveHeaderVisibility(storage, '/profile', false);

    assert.equal(restoreHeaderVisibility(storage, '/orders/123', true), true);
    assert.equal(restoreHeaderVisibility(storage, '/profile', true), false);
    assert.equal(restoreHeaderVisibility(storage, '/orders/123', false), null);
});

test('returns no saved state when the current path has no stored visibility', () => {
    assert.equal(restoreHeaderVisibility(createStorage(), '/checkout', true), null);
});

test('applies the sticky header when the restored scroll position passes its threshold', () => {
    assert.equal(shouldApplyStickyHeader(600, 240, false), true);
    assert.equal(shouldApplyStickyHeader(0, 240, false), false);
    assert.equal(shouldApplyStickyHeader(0, 240, true), true);
});

test('hides the header only when scrolling down past its height', () => {
    assert.equal(shouldHideHeader(101, 100, 80), true);
    assert.equal(shouldHideHeader(80, 70, 80), false);
    assert.equal(shouldHideHeader(90, 100, 80), false);
});

test('shows the header while scrolling up or at the top of the page', () => {
    assert.equal(shouldShowHeader(99, 100), true);
    assert.equal(shouldShowHeader(0, 1), true);
    assert.equal(shouldShowHeader(101, 100), false);
});
