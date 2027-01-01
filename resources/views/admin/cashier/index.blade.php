@extends('admin.layout')

@section('title', 'Cashier')

@section('content')
    <style>
        .cashier-page { display: grid; gap: 22px; }
        .cashier-heading { align-items: flex-end; display: flex; flex-wrap: wrap; gap: 16px; justify-content: space-between; }
        .cashier-eyebrow { align-items: center; color: #64748b; display: inline-flex; font-size: 10px; font-weight: 750; gap: 8px; letter-spacing: .13em; text-transform: uppercase; }
        .cashier-eyebrow::before { background: #10b981; border-radius: 50%; content: ''; height: 7px; width: 7px; }
        .cashier-heading h1 { font-size: clamp(28px, 3vw, 36px); font-weight: 750; letter-spacing: -.06em; margin: 7px 0 0; }
        .cashier-heading p { color: #64748b; font-size: 13px; margin: 6px 0 0; }
        .cashier-history-link { align-items: center; display: inline-flex; gap: 9px; }
        .cashier-history-link svg { height: 16px; width: 16px; }
        .cashier-panel { padding: 22px; }
        .cashier-panel-heading { align-items: center; display: flex; flex-wrap: wrap; gap: 16px; justify-content: space-between; margin-bottom: 18px; }
        .cashier-panel-title { font-size: 16px; font-weight: 700; letter-spacing: -.025em; margin: 0; }
        .cashier-panel-caption { color: #64748b; font-size: 12px; margin: 5px 0 0; }
        .cashier-search { flex: 1 1 260px; max-width: 360px; position: relative; }
        .cashier-search svg { color: #94a3b8; height: 17px; left: 13px; pointer-events: none; position: absolute; top: 50%; transform: translateY(-50%); width: 17px; }
        .cashier-search .form-control { background: #f8fafc; min-height: 42px; padding-left: 40px; }
        .cashier-filter-grid { display: grid; gap: 12px; grid-template-columns: repeat(4, minmax(0, 1fr)); margin-bottom: 20px; }
        .cashier-filter-grid > div { min-width: 0; }
        .cashier-filter-grid .form-label { margin-bottom: 6px; }
        .cashier-filter-actions { align-items: center; display: flex; gap: 8px; }
        .cashier-product-grid { display: grid; gap: 12px; grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .cashier-product-grid > .cashier-product-slot { max-width: none; min-width: 0; padding: 0; width: auto; }
        .cashier-product-button { background: #fff; border: 1px solid #e8edf2 !important; border-radius: 14px !important; color: #172033; min-height: 132px; padding: 14px !important; transition: border-color .18s ease, box-shadow .18s ease, transform .18s ease, background-color .18s ease; }
        .cashier-product-button:hover { background: #fff; border-color: #bfdbfe !important; box-shadow: 0 10px 24px rgba(30, 41, 59, .08); transform: translateY(-2px); }
        .cashier-product-button:focus-visible { box-shadow: 0 0 0 4px rgba(37, 99, 235, .16); outline: 0; }
        .cashier-product-layout { align-items: center; display: flex; gap: 13px; text-align: left; }
        .cashier-product-image { align-items: center; background: #f1f5f9; border-radius: 12px; color: #475569; display: flex; flex: 0 0 58px; font-size: 17px; font-weight: 750; height: 58px; justify-content: center; object-fit: cover; width: 58px; }
        .cashier-product-content { display: block; flex: 1 1 auto; min-width: 0; }
        .cashier-product-name-row { align-items: center; display: flex; flex-wrap: wrap; gap: 7px; }
        .cashier-product-name { color: #172033; display: block; font-size: 13px; font-weight: 700; line-height: 1.4; overflow-wrap: anywhere; }
        .cashier-product-category { color: #64748b; display: block; font-size: 11px; font-weight: 650; line-height: 1.35; margin-top: 3px; }
        .cashier-product-variant { color: #7b8798; display: block; font-size: 11px; margin-top: 3px; }
        .cashier-discount-badge { background: #fff1f2; border-radius: 999px; color: #be123c; font-size: 9px; font-weight: 750; padding: 3px 7px; }
        .cashier-product-bottom { align-items: center; display: flex; gap: 8px; justify-content: space-between; margin-top: 12px; }
        .cashier-product-price { color: #1d4ed8; display: block; font-size: 15px; font-weight: 750; letter-spacing: -.025em; }
        .cashier-product-sold { color: #8792a2; display: block; font-size: 10px; margin-top: 3px; }
        .cashier-add-action { align-items: center; background: #eff6ff; border-radius: 10px; color: #2563eb; display: inline-flex; flex: 0 0 34px; height: 34px; justify-content: center; transition: background-color .18s ease, color .18s ease; width: 34px; }
        .cashier-product-button:hover .cashier-add-action { background: #2563eb; color: #fff; }
        .cashier-add-action svg { height: 17px; width: 17px; }
        .cashier-cart-panel { overflow: hidden; padding: 0; position: sticky; top: calc(78px + 1rem); z-index: 10; }
        .cashier-cart-header { align-items: center; background: linear-gradient(135deg, #101b2f, #1d4ed8); color: #fff; display: flex; gap: 12px; justify-content: space-between; padding: 20px 22px; }
        .cashier-cart-heading { align-items: center; display: flex; gap: 12px; }
        .cashier-cart-icon { align-items: center; background: rgba(255, 255, 255, .12); border: 1px solid rgba(255, 255, 255, .14); border-radius: 12px; display: flex; height: 42px; justify-content: center; width: 42px; }
        .cashier-cart-icon svg { height: 20px; width: 20px; }
        .cashier-cart-heading h2 { font-size: 15px; font-weight: 700; margin: 0; }
        .cashier-cart-heading p { color: #dbeafe; font-size: 11px; margin: 4px 0 0; }
        .cashier-cart-count { background: rgba(255, 255, 255, .13) !important; color: #fff !important; font-size: 10px; padding: 7px 9px; }
        .cashier-cart-body { padding: 20px 22px 22px; }
        .cashier-discount-setting { background: #f8fafc; border: 1px solid #edf0f4; border-radius: 12px; margin-bottom: 15px; padding: 12px; }
        .cashier-discount-setting .form-label { margin-bottom: 6px; }
        .cashier-cart-line { background: #fff; border: 1px solid #e8edf2; border-radius: 12px; padding: 13px; }
        .cashier-cart-line-head { align-items: flex-start; display: flex; gap: 10px; justify-content: space-between; }
        .cashier-cart-line-details { min-width: 0; }
        .cashier-cart-line-details strong { color: #263248; font-size: 12px; }
        .cashier-cart-line-details span { color: #7b8798; font-size: 10px; }
        .cashier-cart-remove { border-radius: 8px; flex: 0 0 auto; font-size: 10px; padding: 5px 8px !important; }
        .cashier-cart-line-controls { align-items: center; display: flex; gap: 10px; justify-content: space-between; margin-top: 12px; }
        .cashier-cart-line-controls .form-control { max-width: 82px; min-height: 34px; }
        .cashier-line-total { color: #263248; font-size: 12px; font-weight: 700; }
        .cashier-cart-empty { color: #7b8798; display: grid; font-size: 12px; gap: 10px; justify-items: center; padding: 28px 12px; text-align: center; }
        .cashier-cart-empty[hidden] { display: none; }
        .cashier-empty-icon { align-items: center; background: #f1f5f9; border-radius: 50%; color: #64748b; display: flex; height: 48px; justify-content: center; width: 48px; }
        .cashier-empty-icon svg { height: 22px; width: 22px; }
        .cashier-cart-summary { background: #f8fafc; border: 1px solid #edf0f4; border-radius: 12px; margin-top: 16px; padding: 15px; }
        .cashier-total-label { color: #64748b; font-size: 12px; font-weight: 600; }
        .cashier-total-output { color: #1d4ed8; font-size: 22px; letter-spacing: -.04em; }
        .cashier-submit { font-size: 13px !important; min-height: 46px; }
        .cashier-status { min-height: 16px; }
        @media (max-width: 1199.98px) { .cashier-cart-panel { position: static; } }
        @media (max-width: 991.98px) { .cashier-filter-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 767.98px) {
            .cashier-page { gap: 17px; }
            .cashier-heading { align-items: flex-start; }
            .cashier-heading h1 { font-size: 28px; }
            .cashier-panel { padding: 17px; }
            .cashier-panel-heading { align-items: stretch; }
            .cashier-search { max-width: none; }
            .cashier-product-grid { grid-template-columns: minmax(0, 1fr); }
            .cashier-cart-header { padding: 17px; }
            .cashier-cart-body { padding: 16px 17px 18px; }
        }
        @media (max-width: 420px) { .cashier-filter-grid { grid-template-columns: minmax(0, 1fr); } }
        @media (prefers-reduced-motion: reduce) { .cashier-product-button, .cashier-add-action { transition: none; } }
    </style>

    <div class="cashier-page">
    <div class="cashier-heading">
        <div>
            <span class="cashier-eyebrow">Point of sale</span>
            <h1>Cashier</h1>
            <p>Build a quick sale, review the total, and record it in one place.</p>
        </div>
        <a class="btn btn-outline-secondary cashier-history-link" href="{{ route('admin.cashier.history') }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path d="M3 12a9 9 0 1 0 2.64-6.36L3 8"></path>
                <path d="M3 3v5h5m4-1v5l3 2"></path>
            </svg>
            Cashier history
        </a>
    </div>

    @if (session('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

    @if (! $hasProducts)
        <section class="panel p-4 cashier-panel">
            <p class="mb-0 text-muted">Create a product before recording a cashier sale.</p>
        </section>
    @else
        <div class="row g-4 align-items-start">
            <section class="col-12 col-xl-7" aria-labelledby="cashier-products-heading">
                <div class="panel p-4 cashier-panel">
                    <div class="cashier-panel-heading">
                        <div>
                            <h2 class="cashier-panel-title" id="cashier-products-heading">Choose products</h2>
                            <p class="cashier-panel-caption">Select a product to add it to the sale.</p>
                        </div>
                        <div class="cashier-search">
                            <label class="visually-hidden" for="cashier-product-search">Search products</label>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <circle cx="10.8" cy="10.8" r="6.8"></circle>
                                <path d="m16 16 4.5 4.5"></path>
                            </svg>
                            <input class="form-control" id="cashier-product-search" type="search" placeholder="Search products..." autocomplete="off" data-cashier-search>
                        </div>
                    </div>

                    <form method="GET" action="{{ route('admin.cashier.index') }}" class="cashier-filter-grid" data-admin-ajax-filter="cashier-products">
                        <div>
                            <label class="form-label small" for="cashier-game-category">Game category</label>
                            <select class="form-select" id="cashier-game-category" name="game_category_id">
                                <option value="">All</option>
                                @foreach ($gameCategories as $gameCategory)
                                    <option value="{{ $gameCategory->id }}" @selected((int) ($filters['game_category_id'] ?? 0) === $gameCategory->id)>
                                        {{ $gameCategory->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="form-label small" for="cashier-item-category">Item category</label>
                            <select class="form-select" id="cashier-item-category" name="item_category_id">
                                <option value="">All</option>
                                @foreach ($itemCategories as $itemCategory)
                                    <option value="{{ $itemCategory->id }}" @selected((int) ($filters['item_category_id'] ?? 0) === $itemCategory->id)>
                                        {{ $itemCategory->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="form-label small" for="cashier-item-subcategory">Subcategory</label>
                            <select class="form-select" id="cashier-item-subcategory" name="item_subcategory_id">
                                <option value="">All</option>
                                @foreach ($itemSubcategories as $itemSubcategory)
                                    <option value="{{ $itemSubcategory->id }}" @selected((int) ($filters['item_subcategory_id'] ?? 0) === $itemSubcategory->id)>
                                        {{ $itemSubcategory->parent->name }} / {{ $itemSubcategory->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="form-label small" for="cashier-sort">Sort products</label>
                            <select class="form-select" id="cashier-sort" name="sort">
                                <option value="name" @selected(($filters['sort'] ?? 'name') === 'name')>Name (A-Z)</option>
                                <option value="best_selling" @selected(($filters['sort'] ?? 'name') === 'best_selling')>Best sellers</option>
                            </select>
                        </div>
                        <div class="cashier-filter-actions">
                            <button class="btn btn-primary" type="submit">Apply filters</button>
                            <a class="btn btn-outline-secondary" href="{{ route('admin.cashier.index') }}" data-admin-ajax-filter-link="cashier-products">Reset</a>
                        </div>
                    </form>

                    <div data-admin-ajax-results="cashier-products">
                        @if ($products->isEmpty())
                            <p class="text-muted text-center py-4 mb-0">No products match these filters.</p>
                        @else
                            <div class="cashier-product-grid" data-cashier-products>
                                @foreach ($products as $product)
                                    @foreach ($product->variants as $variant)
                                        @php($unitPrice = $product->priceInIdr((float) $variant->price, $currencyRates))
                                        <div class="cashier-product-slot" data-cashier-product-card data-search-text="{{ \Illuminate\Support\Str::lower($product->name.' '.($product->gameCategory?->name ?? '').' '.$variant->name) }}">
                                        <button
                                            class="btn cashier-product-button text-start w-100 h-100"
                                            type="button"
                                            data-cashier-add
                                            data-variant-id="{{ $variant->id }}"
                                            data-product-name="{{ $product->name }}"
                                            data-variant-name="{{ $variant->name }}"
                                            data-unit-price="{{ number_format($unitPrice, 2, '.', '') }}"
                                            data-unit-price-before-discount="{{ number_format($product->priceBeforeDiscountInIdr((float) $variant->price, $currencyRates), 2, '.', '') }}"
                                            aria-label="Add {{ $product->name }} ({{ $product->gameCategory?->name ?? 'Uncategorized' }}) — {{ $variant->name }} to sale"
                                        >
                                            <span class="cashier-product-layout">
                                                @if ($product->image)
                                                    <img
                                                        class="cashier-product-image"
                                                        src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($product->image) }}"
                                                        alt=""
                                                        width="58"
                                                        height="58"
                                                    >
                                                @else
                                                    <span class="cashier-product-image" aria-hidden="true">
                                                        {{ mb_strtoupper(mb_substr($product->name, 0, 1)) }}
                                                    </span>
                                                @endif
                                                <span class="cashier-product-content">
                                                    <span class="cashier-product-name-row">
                                                        <strong class="cashier-product-name">{{ $product->name }}</strong>
                                                        @if ($product->hasDiscount())
                                                            <span class="cashier-discount-badge" data-cashier-discount-badge>SALE</span>
                                                        @endif
                                                    </span>
                                                    @if ($product->gameCategory)
                                                        <span class="cashier-product-category">{{ $product->gameCategory->name }}</span>
                                                    @endif
                                                    <span class="cashier-product-variant">{{ $variant->name }}</span>
                                                    <span class="cashier-product-bottom">
                                                        <span>
                                                            <span class="cashier-product-price" data-cashier-product-price>Rp {{ number_format($unitPrice, 0, ',', '.') }}</span>
                                                            <span class="cashier-product-sold">{{ __('store.sold_count', ['count' => number_format((int) $product->sold_quantity)]) }}</span>
                                                        </span>
                                                        <span class="cashier-add-action" aria-hidden="true">
                                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                                                                <path d="M12 5v14M5 12h14"></path>
                                                            </svg>
                                                        </span>
                                                    </span>
                                                </span>
                                            </span>
                                        </button>
                                        </div>
                                    @endforeach
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </section>

            <section class="col-12 col-xl-5" aria-labelledby="cashier-cart-heading">
                <form method="POST" action="{{ route('admin.cashier.store') }}" class="panel cashier-cart-panel" data-cashier-form>
                    @csrf
                    <div class="cashier-cart-header">
                        <div class="cashier-cart-heading">
                            <span class="cashier-cart-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M5 8h14l1 12H4L5 8Z"></path>
                                    <path d="M9 9V6a3 3 0 0 1 6 0v3"></path>
                                </svg>
                            </span>
                            <div>
                                <h2 id="cashier-cart-heading">Sale cart</h2>
                                <p>Stock decreases for account category · reviews are recorded</p>
                            </div>
                        </div>
                        <span class="badge rounded-pill cashier-cart-count" data-cashier-item-count>0 items</span>
                    </div>

                    <div class="cashier-cart-body">
                        <div class="cashier-discount-setting">
                            <label class="form-label" for="cashier-apply-discount">Product discounts</label>
                            <select class="form-select" id="cashier-apply-discount" name="apply_discount" data-cashier-discount>
                                <option value="1" @selected((string) old('apply_discount', '1') === '1')>Apply product discounts</option>
                                <option value="0" @selected((string) old('apply_discount', '1') === '0')>No product discounts</option>
                            </select>
                        </div>

                        <div class="d-grid gap-2 mb-3" data-cashier-cart-lines></div>
                        <p class="cashier-cart-empty mb-0" data-cashier-cart-empty>
                            <span class="cashier-empty-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M5 8h14l1 12H4L5 8Z"></path>
                                    <path d="M9 9V6a3 3 0 0 1 6 0v3"></path>
                                </svg>
                            </span>
                            <span>Your cart is empty. Choose a product to begin.</span>
                        </p>
                        <div data-cashier-inputs></div>

                        <div class="cashier-cart-summary">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="cashier-total-label">Sale total</span>
                                <output class="cashier-total-output fw-bold" data-cashier-total aria-live="polite">Rp 0</output>
                            </div>
                            <button class="btn btn-primary cashier-submit w-100" type="submit" data-cashier-submit disabled>Record sale</button>
                            <p class="cashier-status small text-muted text-center mt-2 mb-0" data-cashier-status aria-live="polite"></p>
                        </div>
                    </div>
                </form>
            </section>
        </div>

        <script>
            (() => {
                const form = document.querySelector('[data-cashier-form]');
                const cartLines = form?.querySelector('[data-cashier-cart-lines]');
                const cartEmpty = form?.querySelector('[data-cashier-cart-empty]');
                const hiddenInputs = form?.querySelector('[data-cashier-inputs]');
                const totalOutput = form?.querySelector('[data-cashier-total]');
                const itemCountOutput = form?.querySelector('[data-cashier-item-count]');
                const discountSelect = form?.querySelector('[data-cashier-discount]');
                const submitButton = form?.querySelector('[data-cashier-submit]');
                const statusOutput = form?.querySelector('[data-cashier-status]');
                let productButtons = [];
                const searchInput = document.querySelector('[data-cashier-search]');

                if (!form || !cartLines || !cartEmpty || !hiddenInputs || !totalOutput || !itemCountOutput || !discountSelect || !submitButton || !statusOutput) {
                    return;
                }

                const products = new Map();
                const refreshProductButtons = () => {
                    productButtons = Array.from(document.querySelectorAll('[data-cashier-add]'));
                    productButtons.forEach((button) => {
                        products.set(button.dataset.variantId, {
                            productName: button.dataset.productName,
                            variantName: button.dataset.variantName,
                            discountedUnitPrice: Number(button.dataset.unitPrice || 0),
                            regularUnitPrice: Number(button.dataset.unitPriceBeforeDiscount || 0),
                        });
                    });
                };
                const cart = new Map();
                const money = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });
                const unitPriceFor = (product) => discountSelect.value === '1'
                    ? product.discountedUnitPrice
                    : product.regularUnitPrice;
                let isSubmitting = false;

                const setStatus = (message, type = 'muted') => {
                    statusOutput.textContent = message;
                    statusOutput.classList.remove('text-muted', 'text-success', 'text-danger');
                    statusOutput.classList.add(`text-${type}`);
                };

                const element = (tagName, className, text) => {
                    const node = document.createElement(tagName);
                    node.className = className;
                    if (text !== undefined) {
                        node.textContent = text;
                    }
                    return node;
                };

                const render = () => {
                    cartLines.replaceChildren();
                    hiddenInputs.replaceChildren();
                    let total = 0;
                    let totalQuantity = 0;

                    productButtons.forEach((button) => {
                        const product = products.get(button.dataset.variantId);
                        const priceOutput = button.querySelector('[data-cashier-product-price]');
                        const discountBadge = button.querySelector('[data-cashier-discount-badge]');
                        if (priceOutput) {
                            priceOutput.textContent = `Rp ${money.format(unitPriceFor(product))}`;
                        }
                        if (discountBadge) {
                            discountBadge.hidden = discountSelect.value !== '1';
                        }
                    });

                    Array.from(cart.entries()).forEach(([variantId, item], index) => {
                        const unitPrice = unitPriceFor(products.get(variantId));
                        const lineTotal = unitPrice * item.quantity;
                        total += lineTotal;
                        totalQuantity += item.quantity;

                        const row = element('div', 'cashier-cart-line');
                        const heading = element('div', 'cashier-cart-line-head');
                        const details = element('div', 'cashier-cart-line-details');
                        details.append(
                            element('strong', 'd-block text-break', `${item.productName} — ${item.variantName}`),
                            element('span', 'd-block mt-1', `Rp ${money.format(unitPrice)} each`),
                        );

                        const removeButton = element('button', 'btn btn-sm btn-outline-secondary cashier-cart-remove', 'Remove');
                        removeButton.type = 'button';
                        removeButton.setAttribute('aria-label', `Remove ${item.productName}`);
                        removeButton.addEventListener('click', () => {
                            cart.delete(variantId);
                            render();
                        });
                        heading.append(details, removeButton);

                        const controls = element('div', 'cashier-cart-line-controls');
                        const quantityInput = element('input', 'form-control form-control-sm');
                        quantityInput.type = 'number';
                        quantityInput.min = '1';
                        quantityInput.max = '100000';
                        quantityInput.step = '1';
                        quantityInput.value = String(item.quantity);
                        quantityInput.setAttribute('aria-label', `Quantity for ${item.productName}`);
                        quantityInput.style.maxWidth = '100px';
                        quantityInput.addEventListener('change', () => {
                            const requestedQuantity = Number(quantityInput.value);
                            const quantity = Number.isFinite(requestedQuantity)
                                ? Math.min(100000, Math.max(1, Math.floor(requestedQuantity)))
                                : 1;
                            cart.set(variantId, { ...item, quantity });
                            render();
                        });
                        controls.append(
                            quantityInput,
                            element('strong', 'cashier-line-total text-nowrap', `Rp ${money.format(lineTotal)}`),
                        );
                        row.append(heading, controls);
                        cartLines.append(row);

                        const variantInput = element('input', '');
                        variantInput.type = 'hidden';
                        variantInput.name = `items[${index}][variant_id]`;
                        variantInput.value = variantId;
                        const quantityHiddenInput = element('input', '');
                        quantityHiddenInput.type = 'hidden';
                        quantityHiddenInput.name = `items[${index}][quantity]`;
                        quantityHiddenInput.value = String(item.quantity);
                        hiddenInputs.append(variantInput, quantityHiddenInput);
                    });

                    cartEmpty.hidden = cart.size > 0;
                    totalOutput.textContent = `Rp ${money.format(total)}`;
                    itemCountOutput.textContent = `${totalQuantity} ${totalQuantity === 1 ? 'item' : 'items'}`;
                    submitButton.disabled = cart.size === 0 || isSubmitting;
                    const searchTerm = searchInput?.value.trim().toLocaleLowerCase() || '';
                    document.querySelectorAll('[data-cashier-product-card]').forEach((card) => {
                        card.hidden = !card.dataset.searchText.includes(searchTerm);
                    });
                };

                document.addEventListener('click', (event) => {
                    const button = event.target instanceof Element ? event.target.closest('[data-cashier-add]') : null;
                    if (!button) {
                        return;
                    }

                    const variantId = button.dataset.variantId;
                    const current = cart.get(variantId);

                    if (!current && cart.size >= 50) {
                        setStatus('A sale can contain up to 50 different variants.', 'danger');
                        return;
                    }

                    cart.set(variantId, {
                        ...products.get(variantId),
                        quantity: Math.min(100000, (current?.quantity || 0) + 1),
                    });
                    setStatus('');
                    render();
                });

                discountSelect.addEventListener('change', render);

                searchInput?.addEventListener('input', render);

                form.addEventListener('submit', async (event) => {
                    if (cart.size === 0) {
                        event.preventDefault();
                        setStatus('Add at least one product before recording the sale.', 'danger');
                        return;
                    }

                    event.preventDefault();
                    if (isSubmitting) {
                        return;
                    }

                    isSubmitting = true;
                    submitButton.disabled = true;
                    submitButton.setAttribute('aria-busy', 'true');
                    setStatus('Recording sale...');

                    try {
                        const response = await fetch(form.action, {
                            method: 'POST',
                            body: new FormData(form),
                            headers: {
                                Accept: 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                            credentials: 'same-origin',
                        });
                        const responseText = await response.text();
                        let payload;

                        try {
                            payload = JSON.parse(responseText);
                        } catch {
                            throw new Error('The server returned an unexpected response.');
                        }

                        if (!response.ok) {
                            const validationErrors = Object.values(payload.errors || {}).flat();
                            setStatus(validationErrors[0] || payload.message || 'Unable to record the sale.', 'danger');
                            return;
                        }

                        if (typeof payload.message !== 'string' || payload.order_id === undefined) {
                            throw new Error('The server returned an incomplete sale confirmation.');
                        }

                        cart.clear();
                        setStatus(payload.message, 'success');
                    } catch (error) {
                        console.error('Unable to record cashier sale.', error);
                        setStatus('Unable to record the sale. Check your connection and try again.', 'danger');
                    } finally {
                        isSubmitting = false;
                        submitButton.removeAttribute('aria-busy');
                        render();
                    }
                });

                document.addEventListener('admin:results-updated', (event) => {
                    if (event.detail.target === 'cashier-products') {
                        refreshProductButtons();
                        render();
                    }
                });

                refreshProductButtons();

                const previousItems = @js(old('items', []));
                if (Array.isArray(previousItems)) {
                    previousItems.forEach((item) => {
                        const variantId = String(item?.variant_id || '');
                        const quantity = Number(item?.quantity);
                        if (products.has(variantId) && Number.isInteger(quantity) && quantity > 0 && quantity <= 100000) {
                            cart.set(variantId, { ...products.get(variantId), quantity });
                        }
                    });
                }

                render();
            })();
        </script>
    @endif
    </div>
@endsection
