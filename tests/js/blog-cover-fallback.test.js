import assert from 'node:assert/strict';
import test from 'node:test';
import { initializeBlogCoverFallbacks } from '../../resources/js/blog-cover-fallback.js';

const fallbackSrc = '/images/blog-post-02.jpg';

function createImage({ complete, naturalWidth }) {
    const listeners = {};
    let src = '/storage/blog-covers/missing.jpg';
    let srcAssignments = 0;

    return {
        complete,
        naturalWidth,
        dataset: { fallbackSrc },
        addEventListener(event, listener) {
            listeners[event] = listener;
        },
        triggerError() {
            listeners.error?.();
        },
        get src() {
            return src;
        },
        set src(value) {
            src = value;
            srcAssignments++;
        },
        get srcAssignments() {
            return srcAssignments;
        },
    };
}

test('uses the fallback when the image failed before initialization', () => {
    const image = createImage({ complete: true, naturalWidth: 0 });

    initializeBlogCoverFallbacks([image]);

    assert.equal(image.src, fallbackSrc);
    assert.equal(image.srcAssignments, 1);
});

test('uses the fallback after an image fails and only applies it once', () => {
    const image = createImage({ complete: false, naturalWidth: 0 });

    initializeBlogCoverFallbacks([image]);
    image.triggerError();
    image.triggerError();

    assert.equal(image.src, fallbackSrc);
    assert.equal(image.srcAssignments, 1);
});

test('keeps the original source when the image loaded successfully', () => {
    const image = createImage({ complete: true, naturalWidth: 320 });

    initializeBlogCoverFallbacks([image]);

    assert.equal(image.src, '/storage/blog-covers/missing.jpg');
    assert.equal(image.srcAssignments, 0);
});
