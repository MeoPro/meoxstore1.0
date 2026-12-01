const shopResultsSelector = '[data-shop-product-results]';
const gameCategoryLinkSelector = '[data-shop-game-category-link]';
const itemCategoryLinkSelector = '[data-shop-item-category-link]';
const itemSubcategoryLinkSelector = '[data-shop-subcategory-filter-link]';
let activeShopRequest = null;
let shopRequestSequence = 0;

const syncItemCategory = function(url) {
	const pathSegments = url.pathname.split('/').filter(Boolean);
	const selectedItemCategory = url.searchParams.get('item_category')
		?? (pathSegments.length >= 3 ? pathSegments[2] : null);
	const selectedSubcategory = url.searchParams.get('item_subcategory')
		?? (pathSegments.length >= 4 ? pathSegments[3] : null);

	document.querySelectorAll(itemCategoryLinkSelector).forEach(function(link) {
		const linkUrl = new URL(link.href, window.location.href);
		const linkSegments = linkUrl.pathname.split('/').filter(Boolean);
		const linkCategory = linkUrl.searchParams.get('item_category')
			?? (linkSegments.length >= 3 ? linkSegments[2] : null);
		const isSelected = linkCategory === selectedItemCategory;
		link.classList.toggle('is_active', isSelected);
		if (isSelected) {
			link.setAttribute('aria-current', 'page');
		} else {
			link.removeAttribute('aria-current');
		}
	});

	document.querySelectorAll(itemSubcategoryLinkSelector).forEach(function(link) {
		const linkUrl = new URL(link.href, window.location.href);
		const linkSegments = linkUrl.pathname.split('/').filter(Boolean);
		const linkSubcategory = linkUrl.searchParams.get('item_subcategory')
			?? (linkSegments.length >= 4 ? linkSegments[3] : null);
		const isSelected = linkSubcategory === selectedSubcategory;
		link.classList.toggle('is_active', isSelected);
		if (isSelected) {
			link.setAttribute('aria-current', 'page');
		} else {
			link.removeAttribute('aria-current');
		}
	});

	document.querySelectorAll('.shop-search-form, [data-shop-category-sync]').forEach(function(form) {
		[
			['item_category', selectedItemCategory],
			['item_subcategory', selectedSubcategory],
		].forEach(function([name, value]) {
			const input = form.querySelector(`input[name="${name}"]`);
			if (value === null) {
				input?.remove();

				return;
			}

			if (input) {
				input.value = value;

				return;
			}

			const newInput = document.createElement('input');
			newInput.type = 'hidden';
			newInput.name = name;
			newInput.value = value;
			form.append(newInput);
		});
	});
};

const syncGameCategory = function(url) {
	const pathSegments = url.pathname.split('/').filter(Boolean);
	const selectedGameCategory = url.searchParams.get('game')
		?? (pathSegments.length >= 2 ? pathSegments[1] : null);

	document.querySelectorAll(gameCategoryLinkSelector).forEach(function(link) {
		const linkUrl = new URL(link.href, window.location.href);
		const linkSegments = linkUrl.pathname.split('/').filter(Boolean);
		const linkGameSlug = linkUrl.searchParams.get('game')
			?? (linkSegments.length >= 2 ? linkSegments[1] : null);
		const isSelected = selectedGameCategory === link.dataset.gameId
			|| selectedGameCategory === linkGameSlug
			|| (selectedGameCategory === null && linkGameSlug === null && !link.dataset.gameId);
		link.classList.toggle('is_active', isSelected);
		if (isSelected) {
			link.setAttribute('aria-current', 'page');
		} else {
			link.removeAttribute('aria-current');
		}
	});

	document.querySelectorAll('.shop-search-form, [data-shop-category-sync]').forEach(function(form) {
		form.action = `${url.origin}${url.pathname}`;
	});
};

const loadShopResults = async function(url, pushHistory) {
	if (url.origin !== window.location.origin || (url.pathname !== '/shop' && !url.pathname.startsWith('/shop/'))) {
		return;
	}

	activeShopRequest?.abort();
	const controller = new AbortController();
	activeShopRequest = controller;
	const requestSequence = ++shopRequestSequence;
	document.querySelector(shopResultsSelector)?.setAttribute('aria-busy', 'true');

	try {
		const response = await fetch(url.toString(), {
			credentials: 'same-origin',
			headers: {
				Accept: 'text/html',
				'X-Requested-With': 'XMLHttpRequest',
			},
			signal: controller.signal,
		});
		if (!response.ok) {
			throw new Error(`Shop request failed with status ${response.status}.`);
		}

		const responseDocument = new DOMParser().parseFromString(await response.text(), 'text/html');
		const nextResults = responseDocument.querySelector(shopResultsSelector);
		const nextGameFilters = responseDocument.querySelector('[data-shop-game-filters]');
		const currentResults = document.querySelector(shopResultsSelector);
		const currentGameFilters = document.querySelector('[data-shop-game-filters]');
		if (!nextResults || !nextGameFilters || !currentResults || !currentGameFilters) {
			throw new Error('The shop response did not contain the results and category filters.');
		}
		if (requestSequence !== shopRequestSequence) {
			return;
		}

		currentGameFilters.replaceWith(nextGameFilters);
		currentResults.replaceWith(nextResults);
		document.dispatchEvent(new CustomEvent('shop:results-updated'));
		syncGameCategory(url);
		syncItemCategory(url);
		if (pushHistory) {
			window.history.pushState(null, '', url.toString());
		}
	} catch (error) {
		if (error instanceof DOMException && error.name === 'AbortError') {
			return;
		}

		console.error('Unable to update shop products without reloading the page.', error);
		window.location.assign(url.toString());
	} finally {
		if (requestSequence === shopRequestSequence) {
			document.querySelector(shopResultsSelector)?.setAttribute('aria-busy', 'false');
			activeShopRequest = null;
		}
	}
};

document.addEventListener('click', function(event) {
	if (!(event.target instanceof Element) || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
		return;
	}

	const link = event.target.closest(`${gameCategoryLinkSelector}, ${itemCategoryLinkSelector}, ${itemSubcategoryLinkSelector}`);
	if (!link) {
		return;
	}

	const url = new URL(link.href, window.location.href);
	if (url.origin !== window.location.origin || (url.pathname !== '/shop' && !url.pathname.startsWith('/shop/'))) {
		return;
	}

	event.preventDefault();
	if (url.href !== window.location.href) {
		loadShopResults(url, true);
	}
});

window.addEventListener('popstate', function() {
	loadShopResults(new URL(window.location.href), false);
});

document.addEventListener('click', function(event) {
	if (!(event.target instanceof Element)) {
		return;
	}

	document.querySelectorAll('[data-shop-sort-menu][open]').forEach(function(menu) {
		if (!menu.contains(event.target)) {
			menu.open = false;
		}
	});
});

document.addEventListener('keydown', function(event) {
	if (event.key !== 'Escape') {
		return;
	}

	const openMenu = document.querySelector('[data-shop-sort-menu][open]');
	if (!(openMenu instanceof HTMLDetailsElement)) {
		return;
	}

	openMenu.open = false;
	openMenu.querySelector('summary')?.focus();
});

const initialShopUrl = new URL(window.location.href);
syncGameCategory(initialShopUrl);
syncItemCategory(initialShopUrl);
