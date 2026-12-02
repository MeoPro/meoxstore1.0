const storageKey = (pathname) => `storefront-header-visibility:${pathname}`;

export const shouldApplyStickyHeader = (scroll, threshold, isCartPage) => (
    isCartPage || scroll >= threshold
);

export const shouldHideHeader = (scroll, previousScroll, headerHeight) => (
    scroll > previousScroll && scroll > headerHeight
);

export const shouldShowHeader = (scroll, previousScroll) => (
    scroll <= 0 || scroll < previousScroll
);

export const restoreHeaderVisibility = (storage, pathname, isReload) => {
    if (!isReload) {
        return null;
    }

    const savedVisibility = storage.getItem(storageKey(pathname));

    if (savedVisibility === 'visible') {
        return true;
    }

    if (savedVisibility === 'hidden') {
        return false;
    }

    return null;
};

export const saveHeaderVisibility = (storage, pathname, isVisible) => {
    storage.setItem(storageKey(pathname), isVisible ? 'visible' : 'hidden');
};
