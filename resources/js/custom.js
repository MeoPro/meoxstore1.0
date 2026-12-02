import { createPurchaseSheetScrollLock } from './purchase-sheet-scroll';
import {
    restoreHeaderVisibility,
    saveHeaderVisibility,
    shouldApplyStickyHeader,
    shouldHideHeader,
    shouldShowHeader,
} from './storefront-header-visibility';

const hidePreloader = function() {
    const preloader = document.querySelector('#js-preloader');
    if (preloader) {
        preloader.classList.add('loaded');
    }
};

const homeCounters = Array.from(document.querySelectorAll('[data-home-count-up]'));
if (
	homeCounters.length > 0
	&& !window.matchMedia('(prefers-reduced-motion: reduce)').matches
	&& 'IntersectionObserver' in window
) {
	const homeNumberFormatter = new Intl.NumberFormat(document.documentElement.lang || undefined);
	const homeCounterObserver = new IntersectionObserver(function(entries) {
		entries.forEach(function(entry) {
			if (!entry.isIntersecting) {
				return;
			}

			homeCounterObserver.unobserve(entry.target);
			const counter = entry.target;
			const target = Number(counter.dataset.countTarget);
			const suffix = counter.dataset.countSuffix || '';
			const startedAt = performance.now();
			const duration = 1100;
			const updateCounter = function(now) {
				const progress = Math.min((now - startedAt) / duration, 1);
				const easedProgress = 1 - Math.pow(1 - progress, 3);
				counter.textContent = `${homeNumberFormatter.format(Math.round(target * easedProgress))}${suffix}`;

				if (progress < 1) {
					requestAnimationFrame(updateCounter);
				}
			};

			requestAnimationFrame(updateCounter);
		});
	}, { threshold: 0.3 });

	homeCounters.forEach(function(counter) {
		const target = Number(counter.dataset.countTarget);
		if (!Number.isFinite(target)) {
			return;
		}

		counter.textContent = `${homeNumberFormatter.format(0)}${counter.dataset.countSuffix || ''}`;
		homeCounterObserver.observe(counter);
	});
}

const scrollRevealSelector = '[data-scroll-reveal]';
if (
	document.querySelector(scrollRevealSelector)
	&& !window.matchMedia('(prefers-reduced-motion: reduce)').matches
	&& 'IntersectionObserver' in window
) {
	const scrollRevealObserver = new IntersectionObserver(function(entries) {
		entries.forEach(function(entry) {
			if (!entry.isIntersecting) {
				return;
			}

			entry.target.classList.add('is-scroll-revealed');
			scrollRevealObserver.unobserve(entry.target);
		});
	}, { threshold: 0.12, rootMargin: '0px 0px -32px 0px' });
	const observeScrollRevealElements = function() {
		document.querySelectorAll(`${scrollRevealSelector}:not([data-scroll-reveal-observed])`).forEach(function(element) {
			element.dataset.scrollRevealObserved = 'true';
			element.classList.add('is-scroll-reveal-pending');
			scrollRevealObserver.observe(element);
		});
	};

	observeScrollRevealElements();
	document.addEventListener('shop:results-updated', observeScrollRevealElements);
}

document.querySelectorAll('[data-home-banner-carousel]').forEach(function(carousel) {
	const slides = Array.from(carousel.querySelectorAll('[data-home-banner-slide]'));
	const indicators = Array.from(carousel.querySelectorAll('[data-home-banner-indicator]'));
	if (slides.length < 2) {
		return;
	}

	let activeIndex = slides.findIndex(function(slide) {
		return slide.classList.contains('is-active');
	});
	let autoplayTimer = null;
	const showSlide = function(nextIndex) {
		activeIndex = (nextIndex + slides.length) % slides.length;
		slides.forEach(function(slide, index) {
			const isActive = index === activeIndex;
			slide.classList.toggle('is-active', isActive);
			slide.setAttribute('aria-hidden', String(!isActive));
		});
		indicators.forEach(function(indicator, index) {
			indicator.setAttribute('aria-pressed', String(index === activeIndex));
		});
	};
	const stopAutoplay = function() {
		if (autoplayTimer !== null) {
			window.clearInterval(autoplayTimer);
			autoplayTimer = null;
		}
	};
	const startAutoplay = function() {
		if (
			autoplayTimer !== null
			|| window.matchMedia('(prefers-reduced-motion: reduce)').matches
			|| document.hidden
		) {
			return;
		}

		autoplayTimer = window.setInterval(function() {
			showSlide(activeIndex + 1);
		}, 6000);
	};

	carousel.querySelector('[data-home-banner-previous]')?.addEventListener('click', function() {
		showSlide(activeIndex - 1);
	});
	carousel.querySelector('[data-home-banner-next]')?.addEventListener('click', function() {
		showSlide(activeIndex + 1);
	});
	indicators.forEach(function(indicator) {
		indicator.addEventListener('click', function() {
			showSlide(Number(indicator.dataset.homeBannerIndicator));
		});
	});
	carousel.addEventListener('mouseenter', stopAutoplay);
	carousel.addEventListener('mouseleave', startAutoplay);
	carousel.addEventListener('focusin', stopAutoplay);
	carousel.addEventListener('focusout', function(event) {
		if (!carousel.contains(event.relatedTarget)) {
			startAutoplay();
		}
	});
	document.addEventListener('visibilitychange', function() {
		if (document.hidden) {
			stopAutoplay();
		} else {
			startAutoplay();
		}
	});
	startAutoplay();
});

const productDescriptionToggle = document.querySelector('[data-product-description-toggle]');
if (productDescriptionToggle) {
	const description = document.querySelector('[data-product-description]');
	productDescriptionToggle.addEventListener('click', function() {
		const isExpanded = productDescriptionToggle.getAttribute('aria-expanded') === 'true';
		description.classList.toggle('is-expanded', !isExpanded);
		productDescriptionToggle.setAttribute('aria-expanded', String(!isExpanded));
		productDescriptionToggle.textContent = isExpanded
			? productDescriptionToggle.dataset.showMoreLabel
			: productDescriptionToggle.dataset.showLessLabel;
	});
}

const storefrontCurrencies = ['idr', 'myr', 'usd'];
const storefrontCurrencyKey = 'meoxstore_currency';
const storefrontCurrencyManualKey = 'meoxstore_currency_manual';
const currentUrl = new URL(window.location.href);
const requestedCurrency = currentUrl.searchParams.get('currency');
const storedCurrency = localStorage.getItem(storefrontCurrencyKey);
const storedCurrencyManual = localStorage.getItem(storefrontCurrencyManualKey);
const hasManualCurrency = storedCurrencyManual === 'true'
	|| (storedCurrencyManual === null && ['myr', 'usd'].includes(storedCurrency));
const buyerTimezone = Intl.DateTimeFormat().resolvedOptions().timeZone;
const timezoneDefaultCurrency = buyerTimezone === 'Asia/Kuala_Lumpur'
	? 'myr'
	: ['Asia/Jakarta', 'Asia/Pontianak', 'Asia/Makassar', 'Asia/Jayapura'].includes(buyerTimezone) ? 'idr' : null;
const isShopPage = /\/shop(?:\/|$)/.test(currentUrl.pathname);
const hasShopPriceFilter = isShopPage && ['min_price', 'max_price'].some(function(parameter) {
	const value = currentUrl.searchParams.get(parameter);
	return value !== null && value !== '';
});
const hasShopPriceSort = isShopPage && ['price_asc', 'price_desc'].includes(currentUrl.searchParams.get('sort'));
let selectedStorefrontCurrency = storefrontCurrencies.includes(requestedCurrency)
	? requestedCurrency
	: (hasShopPriceFilter || hasShopPriceSort)
		? 'idr'
		: hasManualCurrency && storefrontCurrencies.includes(storedCurrency)
			? storedCurrency
			: timezoneDefaultCurrency ?? storedCurrency;
if (!storefrontCurrencies.includes(selectedStorefrontCurrency)) {
	selectedStorefrontCurrency = 'idr';
}
if (storefrontCurrencies.includes(requestedCurrency)) {
	localStorage.setItem(storefrontCurrencyKey, requestedCurrency);
	localStorage.setItem(storefrontCurrencyManualKey, 'true');
}

const updateStorefrontCurrencyLinks = function(currency) {
	document.querySelectorAll('a[href]').forEach(function(link) {
		const linkUrl = new URL(link.href, window.location.href);
		if (linkUrl.origin !== window.location.origin || !/\/(shop|games|cart|product-details)(\/|$)/.test(linkUrl.pathname)) {
			return;
		}

		if (currency === 'idr') {
			linkUrl.searchParams.delete('currency');
		} else {
			linkUrl.searchParams.set('currency', currency);
		}
		link.href = linkUrl.toString();
	});
};

const persistStorefrontCurrency = function(currency, manualSelection) {
	if (!storefrontCurrencies.includes(currency)) {
		return;
	}

	selectedStorefrontCurrency = currency;
	localStorage.setItem(storefrontCurrencyKey, currency);
	if (manualSelection) {
		localStorage.setItem(storefrontCurrencyManualKey, 'true');
		updateStorefrontCurrencyLinks(currency);
	}
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', hidePreloader, { once: true });
} else {
    hidePreloader();
}

const formatShopPriceInput = function(input, preserveCaret) {
	const cursorPosition = input.selectionStart ?? input.value.length;
	const charactersBeforeCursor = input.value.slice(0, cursorPosition).replace(/[^\d.-]/g, '').length;
	const negativeSign = input.value.trim().startsWith('-') ? '-' : '';
	const rawValue = input.value.replace(/[^\d.]/g, '');
	const decimalPosition = rawValue.indexOf('.');
	const integerPart = decimalPosition === -1 ? rawValue : rawValue.slice(0, decimalPosition);
	const decimalPart = decimalPosition === -1 ? null : rawValue.slice(decimalPosition + 1).replace(/\./g, '');
	const groupedInteger = integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
	const formattedNumber = decimalPart === null ? groupedInteger : `${groupedInteger}.${decimalPart}`;
	const formattedValue = `${negativeSign}${formattedNumber}`;

	input.value = formattedValue;
	if (preserveCaret) {
		let nextCursorPosition = 0;
		let formattedCharactersBeforeCursor = 0;
		while (nextCursorPosition < formattedValue.length && formattedCharactersBeforeCursor < charactersBeforeCursor) {
			if (formattedValue[nextCursorPosition] !== ',') {
				formattedCharactersBeforeCursor++;
			}
			nextCursorPosition++;
		}
		input.setSelectionRange(nextCursorPosition, nextCursorPosition);
	}
};

const initializeShopPriceInputs = function() {
	document.querySelectorAll('[data-shop-price-input]').forEach(function(input) {
		formatShopPriceInput(input, false);
	});
};

initializeShopPriceInputs();

document.addEventListener('input', function(event) {
	if (event.target instanceof HTMLInputElement && event.target.matches('[data-shop-price-input]')) {
		formatShopPriceInput(event.target, true);
	}
});

document.addEventListener('submit', function(event) {
	const form = event.target;
	if (form instanceof HTMLFormElement && form.matches('[data-shop-price-form]')) {
		form.querySelectorAll('[data-shop-price-input]').forEach(function(input) {
			input.value = input.value.replace(/,/g, '');
		});
	}
});

document.addEventListener('shop:results-updated', initializeShopPriceInputs);

const setShopDisclosureOpen = function(disclosure, isOpen) {
	const trigger = disclosure.querySelector('[data-shop-disclosure-trigger]');
	const searchForm = disclosure.querySelector('[data-shop-search-form]');
	const panel = disclosure.querySelector('[data-shop-disclosure-panel]');
	if (!trigger) {
		return;
	}

	disclosure.classList.toggle('is-open', isOpen);
	trigger.setAttribute('aria-expanded', String(isOpen));

	if (searchForm) {
		searchForm.setAttribute('aria-hidden', String(!isOpen));
		searchForm.inert = !isOpen;
		const searchInput = searchForm.querySelector('input[type="search"]');
		if (isOpen && searchInput instanceof HTMLInputElement) {
			window.requestAnimationFrame(function() {
				searchInput.focus();
			});
		}

		return;
	}

	if (!panel) {
		return;
	}

	panel.setAttribute('aria-hidden', String(!isOpen));
	panel.inert = !isOpen;
};

document.addEventListener('click', function(event) {
	if (!(event.target instanceof Element)) {
		return;
	}

	const trigger = event.target.closest('[data-shop-disclosure-trigger]');
	if (trigger) {
		const disclosure = trigger.closest('[data-shop-disclosure]');
		if (!disclosure) {
			return;
		}

		const shouldOpen = trigger.getAttribute('aria-expanded') !== 'true';
		document.querySelectorAll('[data-shop-disclosure]').forEach(function(otherDisclosure) {
			setShopDisclosureOpen(otherDisclosure, otherDisclosure === disclosure && shouldOpen);
		});

		return;
	}

	if (event.target.closest('[data-shop-disclosure]')) {
		return;
	}

	document.querySelectorAll('[data-shop-disclosure].is-open').forEach(function(disclosure) {
		setShopDisclosureOpen(disclosure, false);
	});
});

document.addEventListener('keydown', function(event) {
	if (event.key !== 'Escape') {
		return;
	}

	const openDisclosure = document.querySelector('[data-shop-disclosure].is-open');
	if (!openDisclosure) {
		return;
	}

	setShopDisclosureOpen(openDisclosure, false);
	openDisclosure.querySelector('[data-shop-disclosure-trigger]')?.focus();
});

document.querySelectorAll('[data-storefront-shop-toggle]').forEach(function(toggle) {
	const menu = toggle.closest('.storefront-shop-menu');
	const dropdown = document.getElementById(toggle.getAttribute('aria-controls'));

	if (!menu || !dropdown) {
		return;
	}

	const setOpen = function(isOpen) {
		menu.classList.toggle('is-open', isOpen);
		if (isOpen) {
			menu.classList.remove('is-dismissed');
		} else {
			menu.classList.add('is-dismissed');
		}
		toggle.setAttribute('aria-expanded', String(isOpen));
	};

	toggle.addEventListener('click', function() {
		setOpen(toggle.getAttribute('aria-expanded') !== 'true');
	});

	menu.addEventListener('keydown', function(event) {
		if (event.key === 'Escape') {
			setOpen(false);
			toggle.focus();
			menu.classList.add('is-dismissed');
		}
	});

	menu.addEventListener('focusin', function() {
		menu.classList.remove('is-dismissed');
	});

	menu.addEventListener('pointerenter', function(event) {
		if (event.pointerType === 'mouse') {
			setOpen(true);
		}
	});
	menu.addEventListener('pointerleave', function(event) {
		if (event.pointerType === 'mouse' && !menu.contains(document.activeElement)) {
			setOpen(false);
		}
	});

	document.addEventListener('click', function(event) {
		if (!menu.contains(event.target)) {
			setOpen(false);
			toggle.blur();
		}
	});
});

const cartNotice = document.querySelector('[data-cart-notice]');
let cartNoticeTimeout;

const showCartNotice = function(message, isError) {
	if (!cartNotice) {
		return;
	}

	cartNotice.textContent = message;
	cartNotice.classList.toggle('is-error', isError);
	cartNotice.classList.add('is-visible');
	window.clearTimeout(cartNoticeTimeout);
	cartNoticeTimeout = window.setTimeout(function() {
		cartNotice.classList.remove('is-visible');
	}, 3500);
};

const submitCartAdd = async function(form, submitButton) {
	const buttonLabel = submitButton.matches('[data-cart-button-label]')
		? submitButton
		: submitButton.querySelector('[data-cart-button-label]');
	const submitButtons = Array.from(form.querySelectorAll('[type="submit"]'));

	if (!submitButtons.includes(submitButton) || submitButton.disabled) {
		return;
	}

	const originalLabel = buttonLabel?.textContent ?? submitButton.textContent;
	const disabledStates = submitButtons.map(function(button) {
		const wasDisabled = button.disabled;
		button.disabled = true;

		return wasDisabled;
	});
	if (buttonLabel) {
		buttonLabel.textContent = form.dataset.addingLabel;
	}

	try {
		const body = new FormData(form);

		const response = await fetch(form.action, {
			method: 'POST',
			body,
			credentials: 'same-origin',
			headers: {
				Accept: 'application/json',
				'X-Requested-With': 'XMLHttpRequest',
			},
		});
		const contentType = response.headers.get('content-type') ?? '';

		if (!contentType.includes('application/json')) {
			throw new Error(form.dataset.requestErrorLabel);
		}

		const result = await response.json();
		if (!response.ok) {
			const validationMessage = result.errors
				? Object.values(result.errors).flat()[0]
				: result.message;
			showCartNotice(validationMessage || form.dataset.requestErrorLabel, true);
			if (buttonLabel) {
				buttonLabel.textContent = originalLabel;
			}
			return;
		}

		document.querySelectorAll('[data-storefront-cart-count]').forEach(function(count) {
			count.textContent = result.cart_count;
		});
		if (buttonLabel) {
			buttonLabel.textContent = form.dataset.addedLabel;
		}
		const purchaseSheet = form.querySelector('[data-purchase-sheet]');
		if (purchaseSheet?.open && purchaseSheetIsModal) {
			purchaseSheet.close();
		}
		showCartNotice(result.message, false);
		window.setTimeout(function() {
			if (buttonLabel) {
				buttonLabel.textContent = originalLabel;
			}
		}, 1800);
	} catch (error) {
		console.error('Unable to add the selected product to the cart.', error);
		showCartNotice(form.dataset.requestErrorLabel, true);
		if (buttonLabel) {
			buttonLabel.textContent = originalLabel;
		}
	} finally {
		submitButtons.forEach(function(button, index) {
			button.disabled = disabledStates[index];
		});
	}
};

document.querySelectorAll('form[data-cart-add]').forEach(function(form) {
	form.addEventListener('submit', function(event) {
		if (event.submitter?.matches('[data-checkout-submit]')) {
			return;
		}

		event.preventDefault();

		const submitButton = event.submitter ?? form.querySelector('[type="submit"]');
		const submitButtons = Array.from(form.querySelectorAll('[type="submit"]'));

		if (!submitButtons.includes(submitButton) || submitButton.disabled) {
			return;
		}

		if (!form.reportValidity()) {
			return;
		}

		submitCartAdd(form, submitButton);
	});
});

const productVariants = document.querySelectorAll('[data-product-variant]');
const productPrice = document.querySelector('[data-product-price]');
const productStock = document.querySelector('[data-product-stock]');
const productCurrencyToggle = document.querySelector('[data-product-currency-toggle]');
const orderVariantId = document.querySelector('[data-order-variant-id]');
const orderCurrency = document.querySelector('[data-order-currency]');
const orderQuantity = document.querySelector('[data-order-quantity]');
const orderSubmit = document.querySelector('[data-order-submit]');
const purchaseSheet = document.querySelector('[data-purchase-sheet]');
const purchaseSheetPrice = document.querySelector('[data-purchase-sheet-price]');
const purchaseSheetStock = document.querySelector('[data-purchase-sheet-stock]');
const purchaseSheetSubtotal = document.querySelector('[data-purchase-sheet-subtotal]');
const purchaseSheetHandle = purchaseSheet?.querySelector('[data-purchase-sheet-handle]');
const purchaseSheetDesktop = window.matchMedia('(min-width: 768px)');
const purchaseSheetScrollLock = createPurchaseSheetScrollLock({
	body: document.body,
	getScrollY: () => window.scrollY,
	scrollTo: (scrollPosition, options) => window.scrollTo({
		left: 0,
		top: scrollPosition,
		...options,
	}),
});
let purchaseSheetIsModal = false;
let purchaseSheetDragStartY = null;

const updatePurchaseSheetPresentation = function() {
	if (!purchaseSheet) {
		return;
	}

	if (purchaseSheetDesktop.matches) {
		if (purchaseSheetIsModal && purchaseSheet.open) {
			purchaseSheet.close();
			purchaseSheetScrollLock.unlock();
		}
		purchaseSheetIsModal = false;
		purchaseSheet.querySelectorAll('[data-purchase-sheet-action]').forEach(function(button) {
			button.hidden = false;
		});
		if (!purchaseSheet.open) {
			purchaseSheet.show();
		}
		return;
	}

	if (purchaseSheet.open && !purchaseSheetIsModal) {
		purchaseSheet.close();
	}
};

updatePurchaseSheetPresentation();
purchaseSheetDesktop.addEventListener('change', updatePurchaseSheetPresentation);

document.querySelectorAll('[data-open-purchase-sheet]').forEach(function(button) {
	button.addEventListener('click', function() {
		if (!purchaseSheet || purchaseSheetDesktop.matches) {
			return;
		}

		purchaseSheet.querySelectorAll('[data-purchase-sheet-action]').forEach(function(actionButton) {
			actionButton.hidden = actionButton.dataset.purchaseSheetAction !== button.dataset.purchaseAction;
		});
		if (!purchaseSheet.open) {
			purchaseSheetScrollLock.lock();
			purchaseSheet.showModal();
			purchaseSheetIsModal = true;
		}
	});
});

document.querySelectorAll('[data-close-purchase-sheet]').forEach(function(button) {
	button.addEventListener('click', function() {
		if (purchaseSheetIsModal) {
			purchaseSheet?.close();
		}
	});
});

purchaseSheet?.addEventListener('click', function(event) {
	if (purchaseSheetIsModal && event.target === purchaseSheet) {
		purchaseSheet.close();
	}
});

purchaseSheetHandle?.addEventListener('pointerdown', function(event) {
	if (event.pointerType !== 'touch' || !purchaseSheet?.open || !purchaseSheetIsModal) {
		return;
	}

	purchaseSheetDragStartY = event.clientY;
	purchaseSheet.classList.add('is-dragging');
	purchaseSheetHandle.setPointerCapture(event.pointerId);
});

purchaseSheetHandle?.addEventListener('pointermove', function(event) {
	if (purchaseSheetDragStartY === null || !purchaseSheet) {
		return;
	}

	const dragOffset = Math.max(0, event.clientY - purchaseSheetDragStartY);
	purchaseSheet.style.setProperty('--purchase-sheet-drag-offset', `${dragOffset}px`);
});

const resetPurchaseSheetDrag = function() {
	if (!purchaseSheet) {
		return;
	}

	purchaseSheetDragStartY = null;
	purchaseSheet.classList.remove('is-dragging');
	purchaseSheet.style.setProperty('--purchase-sheet-drag-offset', '0px');
};

purchaseSheetHandle?.addEventListener('pointerup', function(event) {
	if (purchaseSheetDragStartY === null || !purchaseSheet) {
		return;
	}

	const dragDistance = event.clientY - purchaseSheetDragStartY;
	if (dragDistance >= 90) {
		purchaseSheet.close();
	}

	resetPurchaseSheetDrag();
});

purchaseSheetHandle?.addEventListener('pointercancel', resetPurchaseSheetDrag);
purchaseSheet?.addEventListener('close', function() {
	if (purchaseSheet.open && purchaseSheetIsModal) {
		return;
	}

	purchaseSheetIsModal = false;
	purchaseSheetScrollLock.unlock();
	resetPurchaseSheetDrag();
});

const productGalleryMain = document.querySelector('[data-product-gallery-main]');
if (productGalleryMain) {
	document.querySelectorAll('[data-product-gallery-thumbnail]').forEach(function(thumbnail) {
		thumbnail.addEventListener('click', function() {
			productGalleryMain.src = thumbnail.dataset.imageUrl;
			document.querySelectorAll('[data-product-gallery-thumbnail]').forEach(function(button) {
				button.setAttribute('aria-pressed', String(button === thumbnail));
			});
		});
	});
}

const updateQuantityStepper = function(quantityInput) {
	const stepper = quantityInput.closest('[data-quantity-stepper]');
	if (!stepper) {
		return;
	}

	const decreaseButton = stepper.querySelector('[data-quantity-decrement]');
	const increaseButton = stepper.querySelector('[data-quantity-increment]');
	const currentQuantity = Number(quantityInput.value);
	const minimum = Number(quantityInput.min);
	const maximum = Number(quantityInput.max);

	decreaseButton.disabled = !Number.isFinite(currentQuantity) || currentQuantity <= minimum;
	increaseButton.disabled = !Number.isFinite(currentQuantity) || currentQuantity >= maximum;
};

document.querySelectorAll('[data-quantity-stepper]').forEach(function(stepper) {
	const quantityInput = stepper.querySelector('[data-order-quantity]');
	if (!quantityInput) {
		return;
	}

	stepper.querySelectorAll('[data-quantity-step]').forEach(function(button) {
		button.addEventListener('click', function() {
			const minimum = Number(quantityInput.min);
			const maximum = Number(quantityInput.max);
			const currentQuantity = Number(quantityInput.value);
			const direction = button.dataset.quantityStep === 'increase' ? 1 : -1;
			const nextQuantity = Math.min(
				maximum,
				Math.max(minimum, (Number.isFinite(currentQuantity) ? currentQuantity : minimum) + direction),
			);

			quantityInput.value = String(nextQuantity);
			quantityInput.dispatchEvent(new Event('input', { bubbles: true }));
			quantityInput.dispatchEvent(new Event('change', { bubbles: true }));
		});
	});
});

document.querySelectorAll('[data-stock-error-label]').forEach(function(quantityInput) {
	const updateQuantityValidity = function() {
		const exceedsStock = Number(quantityInput.value) > Number(quantityInput.dataset.stock);
		quantityInput.setCustomValidity(exceedsStock ? quantityInput.dataset.stockErrorLabel : '');
		updateQuantityStepper(quantityInput);
	};

	quantityInput.addEventListener('input', updateQuantityValidity);
	quantityInput.addEventListener('change', updateQuantityValidity);
	updateQuantityValidity();
});

if (productVariants.length && productPrice && productStock && productCurrencyToggle) {
	let selectedProductCurrency = selectedStorefrontCurrency;
	const productCurrencyButtons = Array.from(productCurrencyToggle.querySelectorAll('[data-product-currency]'));
	const productCurrencySwitch = productCurrencyToggle.querySelector('[data-product-currency-switch]');
	const productCurrencyIndicator = productCurrencyToggle.querySelector('[data-product-currency-indicator]');
	const updateProductCurrencyIndicator = function(button) {
		if (!button || !productCurrencyIndicator) {
			return;
		}

		productCurrencyIndicator.style.width = `${button.offsetWidth}px`;
		productCurrencyIndicator.style.transform = `translateX(${button.offsetLeft}px)`;
	};

	productCurrencyToggle.querySelectorAll('[data-product-currency]').forEach(function(currencyButton) {
		currencyButton.setAttribute('aria-pressed', String(currencyButton.dataset.productCurrency === selectedProductCurrency));
	});
	updateProductCurrencyIndicator(productCurrencyButtons.find(function(button) {
		return button.dataset.productCurrency === selectedProductCurrency;
	}));
	window.addEventListener('resize', function() {
		updateProductCurrencyIndicator(productCurrencyButtons.find(function(button) {
			return button.dataset.productCurrency === selectedProductCurrency;
		}));
	});
	if (orderCurrency) {
		orderCurrency.value = selectedProductCurrency;
	}
	persistStorefrontCurrency(selectedProductCurrency, false);

	const updatePurchaseSheetSubtotal = function(selectedVariant) {
		if (!selectedVariant || !purchaseSheetSubtotal || !orderQuantity) {
			return;
		}

		const unitPrice = Number(selectedVariant.dataset[`${selectedProductCurrency}Value`]);
		const quantity = Number(orderQuantity.value);
		if (!Number.isFinite(unitPrice) || !Number.isFinite(quantity) || quantity < 1) {
			return;
		}

		const decimalPlaces = selectedProductCurrency === 'idr' ? 0 : 2;
		const symbol = selectedProductCurrency === 'myr'
			? 'RM'
			: selectedProductCurrency === 'usd' ? '$' : 'Rp';

		purchaseSheetSubtotal.textContent = `${symbol} ${new Intl.NumberFormat('id-ID', {
			minimumFractionDigits: decimalPlaces,
			maximumFractionDigits: decimalPlaces,
		}).format(unitPrice * quantity)}`;
	};

	const updateProductVariant = function(selectedVariant) {
		if (!selectedVariant) {
			return;
		}

		productPrice.textContent = selectedVariant.dataset[selectedProductCurrency];
		if (purchaseSheetPrice) {
			purchaseSheetPrice.textContent = selectedVariant.dataset[selectedProductCurrency];
		}
		const stock = Number(selectedVariant.dataset.stock);
		const isAvailable = stock > 0;

		productStock.textContent = isAvailable
			? productStock.dataset.availableLabel + stock.toLocaleString()
			: productStock.dataset.unavailableLabel;
		if (purchaseSheetStock) {
			purchaseSheetStock.textContent = productStock.textContent;
		}
		productStock.classList.toggle('is-unavailable', !isAvailable);

		if (orderVariantId && orderQuantity && orderSubmit) {
			orderVariantId.value = selectedVariant.value;
			orderQuantity.min = selectedVariant.dataset.minimum;
			orderQuantity.max = selectedVariant.dataset.maximum;
			orderQuantity.value = selectedVariant.dataset.minimum;
			orderQuantity.dataset.stock = selectedVariant.dataset.stock;
			orderQuantity.setCustomValidity('');
			updateQuantityStepper(orderQuantity);
			document.querySelectorAll('[data-order-submit]').forEach(function(button) {
				button.disabled = !isAvailable;
			});
		}

		updatePurchaseSheetSubtotal(selectedVariant);
	};

	productVariants.forEach(function(variantButton) {
		variantButton.addEventListener('click', function() {
			if (variantButton.disabled) {
				return;
			}

			productVariants.forEach(function(button) {
				button.setAttribute('aria-pressed', String(button === variantButton));
			});
			updateProductVariant(variantButton);
		});
	});

	productCurrencyToggle.addEventListener('click', function(event) {
		const button = event.target.closest('[data-product-currency]');
		if (!button) {
			return;
		}

		selectedProductCurrency = button.dataset.productCurrency;
		persistStorefrontCurrency(selectedProductCurrency, true);
		if (orderCurrency) {
			orderCurrency.value = selectedProductCurrency;
		}
		productCurrencyToggle.querySelectorAll('[data-product-currency]').forEach(function(currencyButton) {
			currencyButton.setAttribute('aria-pressed', String(currencyButton === button));
		});
		productCurrencySwitch?.classList.add('is-animated');
		updateProductCurrencyIndicator(button);
		updateProductVariant(document.querySelector('[data-product-variant][aria-pressed="true"]'));
	});

	orderQuantity?.addEventListener('input', function() {
		updatePurchaseSheetSubtotal(document.querySelector('[data-product-variant][aria-pressed="true"]'));
	});

	updateProductVariant(document.querySelector('[data-product-variant][aria-pressed="true"]'));
}

document.querySelectorAll('[data-recommendation-carousel]').forEach(function(carousel) {
	const track = carousel.querySelector('[data-recommendation-track]');
	const controls = carousel.querySelector('[data-recommendation-controls]');
	const previousButton = carousel.querySelector('[data-recommendation-previous]');
	const nextButton = carousel.querySelector('[data-recommendation-next]');

	if (!track || !controls || !previousButton || !nextButton) {
		return;
	}

	const updateControls = function() {
		const hasOverflow = track.scrollWidth > track.clientWidth + 1;
		controls.hidden = !hasOverflow;
		previousButton.disabled = track.scrollLeft <= 1;
		nextButton.disabled = track.scrollLeft + track.clientWidth >= track.scrollWidth - 1;
	};
	const scrollTrack = function(direction) {
		const firstCard = track.firstElementChild;
		const cardWidth = firstCard ? firstCard.getBoundingClientRect().width : track.clientWidth;
		const distance = Math.max(cardWidth, track.clientWidth - cardWidth);

		track.scrollBy({ left: direction * distance, behavior: 'smooth' });
	};

	previousButton.addEventListener('click', function() {
		scrollTrack(-1);
	});
	nextButton.addEventListener('click', function() {
		scrollTrack(1);
	});
	track.addEventListener('scroll', updateControls, { passive: true });
	window.addEventListener('resize', updateControls);
	updateControls();
});

(function ($) {
	
	"use strict";

	var previousScroll = $(window).scrollTop();
	var isCartPage = document.body.classList.contains("cart-page");
	var headerElement = document.querySelector("header.header-area");
	var mobileHeaderElements = document.querySelectorAll(".cart-mobile-topbar, .product-mobile-topbar");
	var setHeaderHidden = function(isHidden) {
	  if (headerElement) {
	    headerElement.classList.toggle("header-hidden", isHidden);
	  }

	  mobileHeaderElements.forEach(function(element) {
	    element.classList.toggle("header-hidden", isHidden);
	  });
	};
	var shouldPersistHeaderVisibility = headerElement && (
	  document.body.classList.contains("product-detail-page") ||
	  headerElement.classList.contains("header-scroll-behavior")
	);
	var navigationEntry = performance.getEntriesByType("navigation")[0];
	var isReload = navigationEntry && navigationEntry.type === "reload";
	var savedHeaderVisibility = shouldPersistHeaderVisibility
	  ? restoreHeaderVisibility(sessionStorage, window.location.pathname, isReload)
	  : null;

	if (savedHeaderVisibility !== null) {
	  setHeaderHidden(!savedHeaderVisibility);
	  window.addEventListener("pageshow", function() {
	    previousScroll = $(window).scrollTop();
	    setHeaderHidden(!savedHeaderVisibility);
	  }, { once: true });
	}

	if (shouldPersistHeaderVisibility) {
	  window.addEventListener("pagehide", function() {
	    saveHeaderVisibility(
	      sessionStorage,
	      window.location.pathname,
	      !headerElement.classList.contains("header-hidden")
	    );
	  });
	}

	var updateHeader = function(isRestoringPosition) {
	  var scroll = $(window).scrollTop();
	  var box = $('.header-text').height();
	  var header = $('header.header-area').height();
	  var mobileHeaderHeight = Array.from(mobileHeaderElements).reduce(function(height, element) {
	    return Math.max(height, element.getBoundingClientRect().height);
	  }, 0);
	  var visibilityThreshold = Math.max(header, mobileHeaderHeight);
	  var threshold = box === undefined ? 1 : box - header;

	  if (headerElement) {
	    headerElement.classList.toggle(
	      "background-header",
	      shouldApplyStickyHeader(scroll, threshold, isCartPage)
	    );
	  }

	  if (document.body.classList.contains("product-detail-page") || (headerElement && headerElement.classList.contains("header-scroll-behavior"))) {
	    if (!isRestoringPosition && shouldShowHeader(scroll, previousScroll)) {
	      setHeaderHidden(false);
	    } else if (!isRestoringPosition && shouldHideHeader(scroll, previousScroll, visibilityThreshold)) {
	      setHeaderHidden(true);
	    }
	  }

	  previousScroll = scroll;
	};

	$(window).scroll(function() {
	  updateHeader(false);
	});
	window.addEventListener("pageshow", function() {
	  updateHeader(true);
	});
	updateHeader(true);

	var width = $(window).width();
		$(window).resize(function() {
		if (width > 767 && $(window).width() < 767) {
			location.reload();
		}
		else if (width < 767 && $(window).width() > 767) {
			location.reload();
		}
	})

	const elem = document.querySelector('.trending-box');
	const filtersElems = document.querySelectorAll('[data-shop-filter-group]');
	const currencyToggle = document.querySelector('[data-shop-currency-toggle]');
	if (currencyToggle) {
		const currencyButtons = Array.from(currencyToggle.querySelectorAll('[data-shop-currency]'));
		const currencySwitch = currencyToggle.querySelector('[data-shop-currency-switch]');
		const currencyIndicator = currencyToggle.querySelector('[data-shop-currency-indicator]');
		const updateShopCurrency = function(currency, updateUrl) {
			const currencyChanged = currency !== selectedStorefrontCurrency;
			const shopUrl = updateUrl ? new URL(window.location.href) : null;
			if (shopUrl) {
				if (currency === 'idr') {
					shopUrl.searchParams.delete('currency');
				} else {
					shopUrl.searchParams.set('currency', currency);
				}

				const hasPriceFilter = ['min_price', 'max_price'].some(function(parameter) {
					const value = shopUrl.searchParams.get(parameter);
					return value !== null && value !== '';
				});
				const hasPriceSort = ['price_asc', 'price_desc'].includes(shopUrl.searchParams.get('sort'));
				if (currencyChanged && hasPriceFilter) {
					shopUrl.searchParams.delete('min_price');
					shopUrl.searchParams.delete('max_price');
				}
				if ((hasPriceFilter || hasPriceSort) && currencyChanged) {
					persistStorefrontCurrency(currency, updateUrl);
					window.location.assign(shopUrl.toString());
					return;
				}
			}

			if (currencyChanged) {
				document.querySelectorAll('[data-shop-price-input]').forEach(function(input) {
					input.value = '';
				});
			}
			document.querySelectorAll('[data-shop-price]').forEach(function(price) {
				price.textContent = price.dataset[currency];
			});
			let selectedCurrencyButton = null;
			currencyButtons.forEach(function(currencyButton) {
				const isSelected = currencyButton.dataset.shopCurrency === currency;
				currencyButton.setAttribute('aria-pressed', String(isSelected));
				if (isSelected) {
					selectedCurrencyButton = currencyButton;
				}
			});
			if (selectedCurrencyButton && currencyIndicator) {
				if (currencyChanged) {
					currencySwitch?.classList.add('is-animated');
				}
				currencyIndicator.style.width = `${selectedCurrencyButton.offsetWidth}px`;
				currencyIndicator.style.transform = `translateX(${selectedCurrencyButton.offsetLeft}px)`;
			}
			document.querySelectorAll('[data-shop-filter-price-currency]').forEach(function(label) {
				label.textContent = currency.toUpperCase();
			});
			document.querySelectorAll('[data-shop-price-input]').forEach(function(input) {
				const placeholderKey = `placeholder${currency.charAt(0).toUpperCase()}${currency.slice(1)}`;
				input.placeholder = input.dataset[placeholderKey];
			});
			document.querySelectorAll('[data-shop-filter-currency]').forEach(function(input) {
				input.value = currency;
			});
			persistStorefrontCurrency(currency, updateUrl);

			if (shopUrl) {
				window.history.replaceState(null, '', shopUrl.toString());
			}
		};

		updateShopCurrency(selectedStorefrontCurrency, false);

		currencyToggle.addEventListener('click', function(event) {
			const button = event.target.closest('[data-shop-currency]');
			if (!button) {
				return;
			}

			updateShopCurrency(button.dataset.shopCurrency, true);
		});
	}

	if (elem) {
		const selectedFilters = new Map();
		const applyFilters = function() {
			const activeSelectors = Array.from(selectedFilters.values()).filter(function(selector) {
				return selector !== '*';
			});

			elem.querySelectorAll('.trending-items').forEach(function(item) {
				const matches = activeSelectors.every(function(selector) {
					return item.classList.contains(selector.slice(1));
				});

				item.hidden = !matches;
			});
		};

		filtersElems.forEach(function(filtersElem) {
			const activeButton = filtersElem.querySelector('.is_active');
			selectedFilters.set(filtersElem.dataset.shopFilterGroup, activeButton?.dataset.filter || '*');
			filtersElem.addEventListener('click', function(event) {
				const filterButton = event.target.closest('a[data-filter]');
				if (!filterButton) {
					return;
				}

				const activeButton = filtersElem.querySelector('.is_active');
				if (activeButton) {
					activeButton.classList.remove('is_active');
				}
				filterButton.classList.add('is_active');
				selectedFilters.set(filtersElem.dataset.shopFilterGroup, filterButton.dataset.filter);
				applyFilters();
				event.preventDefault();
			});
		});
		applyFilters();
	}


	// Menu Dropdown Toggle
	if($('.menu-trigger').length){
		$(".menu-trigger").on('click', function() {	
			const menuTrigger = $(this);
			const isExpanded = menuTrigger.attr('aria-expanded') === 'true';
			menuTrigger.toggleClass('active', !isExpanded);
			menuTrigger.attr('aria-expanded', String(!isExpanded));
			$('.header-area .main-nav > .nav').stop(true, true).slideToggle(200);
		});
	}


	// Menu elevator animation
	$('.scroll-to-section a[href*=\\#]:not([href=\\#])').on('click', function() {
		if (location.pathname.replace(/^\//,'') == this.pathname.replace(/^\//,'') && location.hostname == this.hostname) {
			var target = $(this.hash);
			target = target.length ? target : $('[name=' + this.hash.slice(1) +']');
			if (target.length) {
				var width = $(window).width();
				if(width < 991) {
					$('.menu-trigger').removeClass('active');
					$('.header-area .nav').slideUp(200);	
				}				
				$('html,body').animate({
					scrollTop: (target.offset().top) - 80
				}, 700);
				return false;
			}
		}
	});


	// Page loading animation
	$(window).on('load', function() {
		if($('.cover').length){
			$('.cover').parallax({
				imageSrc: $('.cover').data('image'),
				zIndex: '1'
			});
		}

		$("#preloader").animate({
			'opacity': '0'
		}, 600, function(){
			setTimeout(function(){
				$("#preloader").css("visibility", "hidden").fadeOut();
			}, 300);
		});
	});
    


})(window.jQuery);