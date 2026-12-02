@extends('admin.layout')

@section('title', 'Products')

@section('content')
    @php
        $bulkAction = old('action', '');
        $bulkPurchaseFieldRows = old('purchase_fields', [['key' => '', 'label' => '', 'type' => 'text']]);
        $bulkPurchaseFieldRows = is_array($bulkPurchaseFieldRows)
            ? array_map(fn ($field) => is_array($field) ? $field : [], array_values($bulkPurchaseFieldRows))
            : [];
        $selectedBulkProductIds = array_map('strval', (array) old('ids', []));
        $activeProductFilterCount = count(array_filter($filters, fn ($value) => $value !== null && $value !== ''));
    @endphp

    <div class="page-heading">
        <div>
            <h1>Products</h1>
            <p>Manage catalog details, pricing, availability, and featured items.</p>
        </div>
        <a class="btn btn-accent admin-icon-button" href="{{ route('admin.products.create') }}" title="Add product">
            <x-admin-icon name="plus" />
            <span>Add product</span>
        </a>
    </div>

    <style>
        .product-filter-panel { padding: 18px 20px; }
        .product-filter-header { align-items: flex-start; display: flex; flex-wrap: wrap; gap: 12px; justify-content: space-between; margin-bottom: 16px; }
        .product-filter-header h2 { color: var(--ink); font-size: 15px; font-weight: 700; margin: 0; }
        .product-filter-header p { color: var(--muted); font-size: 12px; margin: 5px 0 0; }
        .product-filter-count { background: #eff6ff; border: 1px solid #dbeafe; border-radius: 999px; color: #1d4ed8; font-size: 11px; font-weight: 700; padding: 5px 10px; white-space: nowrap; }
        .product-filter-grid { display: grid; gap: 13px; grid-template-columns: repeat(4, minmax(0, 1fr)); }
        .product-filter-field { min-width: 0; }
        .product-filter-field label { color: #475569; font-size: 11px; font-weight: 650; margin-bottom: 6px; }
        .product-filter-field .form-control,
        .product-filter-field .form-select { min-height: 40px; }
        .product-filter-search { grid-column: span 2; }
        .product-filter-search .input-group-text { background: #f8fafc; border-color: var(--line); color: var(--muted); }
        .product-filter-actions { align-items: flex-end; display: flex; gap: 8px; grid-column: span 2; justify-content: flex-end; }
        .product-photo-trigger { border: 0; cursor: pointer; flex: 0 0 48px; overflow: hidden; padding: 0; }
        .product-photo-trigger:focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }
        .product-photo-trigger img { display: block; height: 100%; object-fit: cover; width: 100%; }
        .product-image-status { max-width: 220px; overflow-wrap: anywhere; }
        @media (max-width: 991.98px) {
            .product-filter-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 575.98px) {
            .product-filter-panel { padding: 15px; }
            .product-filter-grid { grid-template-columns: minmax(0, 1fr); }
            .product-filter-search,
            .product-filter-actions { grid-column: auto; }
            .product-filter-actions { justify-content: stretch; }
            .product-filter-actions .btn { flex: 1; }
        }
    </style>
    <form class="panel product-filter-panel mb-3" method="GET" action="{{ route('admin.products.index') }}" aria-label="Product filters" data-admin-ajax-filter="products">
        <div class="product-filter-header">
            <div>
                <h2>Find products</h2>
                <p>Search the catalog or narrow results using the filters below.</p>
            </div>
            <span class="product-filter-count" @if ($activeProductFilterCount === 0) hidden @endif>
                {{ $activeProductFilterCount }} active {{ \Illuminate\Support\Str::plural('filter', $activeProductFilterCount) }}
            </span>
        </div>
        <div class="product-filter-grid">
            <div class="product-filter-field product-filter-search">
                <label class="form-label" for="search">Search products</label>
                <div class="input-group">
                    <span class="input-group-text"><x-admin-icon name="search" /></span>
                    <input class="form-control" id="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Product name">
                </div>
            </div>
            <div class="product-filter-field">
                <label class="form-label" for="game-category">Game category</label>
                <select class="form-select" id="game-category" name="game_category_id" data-game-filter>
                    <option value="">All</option>
                    @foreach ($gameCategories as $category)
                        <option value="{{ $category->id }}" @selected(($filters['game_category_id'] ?? '') == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="product-filter-field">
                <label class="form-label" for="item-category">Item category</label>
                <select class="form-select" id="item-category" name="item_category_id">
                    <option value="">All</option>
                    @foreach ($itemCategories as $category)
                        <option value="{{ $category->id }}" @selected(($filters['item_category_id'] ?? '') == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="product-filter-field">
                <label class="form-label" for="item-subcategory">Item subcategory</label>
                <select class="form-select" id="item-subcategory" name="item_subcategory_id">
                    <option value="">All</option>
                    @foreach ($itemCategories as $category)
                        @foreach ($category->children as $subcategory)
                            <option value="{{ $subcategory->id }}" @selected(($filters['item_subcategory_id'] ?? '') == $subcategory->id)>
                                {{ $category->name }} / {{ $subcategory->name }}
                            </option>
                        @endforeach
                    @endforeach
                </select>
            </div>
            <div class="product-filter-field">
                <label class="form-label" for="status">Status</label>
                <select class="form-select" id="status" name="status">
                    <option value="">All</option>
                    @foreach (['draft' => 'Draft', 'active' => 'Active', 'inactive' => 'Inactive'] as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="product-filter-field">
                <label class="form-label" for="featured">Featured</label>
                <select class="form-select" id="featured" name="featured">
                    <option value="">All</option>
                    <option value="1" @selected(($filters['featured'] ?? '') === '1')>Featured</option>
                    <option value="0" @selected(($filters['featured'] ?? '') === '0')>Not featured</option>
                </select>
            </div>
            <div class="product-filter-field">
                <label class="form-label" for="stock">Stock</label>
                <select class="form-select" id="stock" name="stock">
                    <option value="">All</option>
                    <option value="out_of_stock" @selected(($filters['stock'] ?? '') === 'out_of_stock')>Out of stock</option>
                </select>
            </div>
            <div class="product-filter-actions">
                @if ($activeProductFilterCount > 0)
                    <a class="btn btn-light border" href="{{ route('admin.products.index') }}" data-admin-ajax-filter-link="products">Clear filters</a>
                @endif
                <button class="btn btn-accent admin-icon-button" type="submit" title="Apply filters">
                    <x-admin-icon name="filter" />
                    <span>Apply filters</span>
                </button>
            </div>
        </div>
    </form>

    <form class="panel mb-3 p-3" id="bulk-product-form" method="POST" action="{{ route('admin.products.bulk') }}">
        @csrf
        <div class="align-items-end d-flex flex-wrap gap-2">
            <div>
                <label class="form-label small mb-1" for="bulk-product-action">Selected products</label>
                <select class="form-select" id="bulk-product-action" name="action" required>
                    <option value="">Choose an action</option>
                    <option value="activate">Activate</option>
                    <option value="archive">Archive / deactivate</option>
                    <option value="delete">Remove from store (keep ratings)</option>
                    <option value="set_purchase_fields" @selected($bulkAction === 'set_purchase_fields')>Set buyer fields</option>
                </select>
                @error('action')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            </div>
            <button class="btn btn-outline-secondary" type="submit">Apply to selected</button>
            <span class="small text-muted" role="status" aria-live="polite">
                <span data-selected-product-count>0</span> selected. Selections apply to products on this page.
            </span>
        </div>
        <fieldset class="border-0 mt-3 p-0" id="bulk-purchase-fields" @if($bulkAction !== 'set_purchase_fields') disabled hidden @endif>
            <div class="border-top pt-3">
                <div class="align-items-start d-flex flex-wrap justify-content-between gap-2 mb-2">
                    <div>
                        <h2 class="fs-6 fw-semibold mb-1">Buyer fields for selected products</h2>
                        <p class="form-text mb-0">The same fields will replace the existing buyer fields on every selected product.</p>
                    </div>
                    <button class="btn btn-sm btn-outline-secondary" id="add-bulk-purchase-field" type="button">Add buyer field</button>
                </div>
                <div class="d-grid gap-2" id="bulk-purchase-field-list">
                    @foreach ($bulkPurchaseFieldRows as $index => $field)
                        <div class="variant-row" data-bulk-purchase-field-row>
                            <div class="row g-3 align-items-end">
                                <div class="col-12 col-md-3">
                                    <label class="form-label" for="bulk-purchase-field-key-{{ $index }}">Field key</label>
                                    <input class="form-control" id="bulk-purchase-field-key-{{ $index }}" name="purchase_fields[{{ $index }}][key]" value="{{ $field['key'] ?? '' }}" pattern="[a-z][a-z0-9_]*" maxlength="50" required>
                                </div>
                                <div class="col-12 col-md-4">
                                    <label class="form-label" for="bulk-purchase-field-label-{{ $index }}">Customer label</label>
                                    <input class="form-control" id="bulk-purchase-field-label-{{ $index }}" name="purchase_fields[{{ $index }}][label]" value="{{ $field['label'] ?? '' }}" maxlength="100" required>
                                </div>
                                <div class="col-8 col-md-3">
                                    <label class="form-label" for="bulk-purchase-field-type-{{ $index }}">Input type</label>
                                    <select class="form-select" id="bulk-purchase-field-type-{{ $index }}" name="purchase_fields[{{ $index }}][type]" required>
                                        @foreach (['text' => 'Text', 'email' => 'Email', 'password' => 'Password'] as $type => $typeLabel)
                                            <option value="{{ $type }}" @selected(($field['type'] ?? 'text') === $type)>{{ $typeLabel }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-4 col-md-2">
                                    <button class="btn btn-outline-danger w-100" type="button" data-remove-bulk-purchase-field>Remove</button>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
                @error('purchase_fields')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
                @foreach ($errors->get('purchase_fields.*') as $fieldErrors)
                    @foreach ($fieldErrors as $message)
                        <div class="text-danger small mt-2">{{ $message }}</div>
                    @endforeach
                @endforeach
            </div>
        </fieldset>
    </form>

    @error('image')
        <div class="alert alert-danger mb-3" role="alert">{{ $message }}</div>
    @enderror
    <div class="panel overflow-hidden" data-admin-ajax-results="products">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr><th><input class="form-check-input" id="select-all-products" type="checkbox" aria-label="Select all products on this page"></th><th>Product</th><th>Game</th><th>Item</th><th>Price</th><th>Stock</th><th>Status</th><th>Featured</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                @forelse ($products as $product)
                    <tr>
                        <td><input class="form-check-input" form="bulk-product-form" name="ids[]" type="checkbox" value="{{ $product->id }}" aria-label="Select {{ $product->name }}" @checked(in_array((string) $product->id, $selectedBulkProductIds, true))></td>
                        <td>
                            <div class="d-grid gap-2">
                                <div class="align-items-center d-flex gap-2">
                                    <button class="product-thumb product-photo-trigger" type="button" aria-label="Change photo for {{ $product->name }}" title="Change photo" data-product-image-trigger>
                                        @if ($product->image)
                                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($product->image) }}" alt="">
                                        @else
                                            <span class="align-items-center d-flex h-100 justify-content-center text-muted w-100">{{ mb_strtoupper(mb_substr($product->name, 0, 1)) }}</span>
                                        @endif
                                    </button>
                                    <span class="fw-semibold">{{ $product->name }}</span>
                                </div>
                                <form class="align-items-center d-flex flex-wrap gap-2" method="POST" action="{{ route('admin.products.image', $product) }}" enctype="multipart/form-data" data-product-image-form>
                                    @csrf
                                    @method('PATCH')
                                    <input class="visually-hidden" id="product-image-{{ $product->id }}" name="image" type="file" accept="image/jpeg,image/png,image/webp" aria-label="New photo for {{ $product->name }}" required data-product-image-input>
                                    <span class="small text-muted" hidden data-product-image-filename></span>
                                    <button class="btn btn-sm btn-outline-secondary text-nowrap" type="submit" hidden data-product-image-save>Save photo</button>
                                    <span class="product-image-status small" role="status" aria-live="polite" data-product-image-status></span>
                                </form>
                            </div>
                        </td>
                        <td>{{ $product->gameCategory?->name ?? '—' }}</td>
                        <td>
                            {{ $product->itemCategory?->name ?? '—' }}
                            @if ($product->itemSubcategories->isNotEmpty())
                                <span class="text-muted">/ {{ $product->itemSubcategories->pluck('name')->join(', ') }}</span>
                            @endif
                        </td>
                        <td>
                            @if ($product->variants->isNotEmpty())
                                <details class="price-editor">
                                    @php
                                        $minimumPrice = $product->variants->min(
                                            fn ($variant) => $product->priceInIdr((float) $variant->price, $currencyRates),
                                        );
                                    @endphp
                                    <summary>
                                        <span>Rp {{ rtrim(rtrim(number_format($minimumPrice, 2, '.', ','), '0'), '.') }}</span>
                                        <span class="price-editor-action" title="Edit prices"><x-admin-icon name="edit" /></span>
                                    </summary>
                                    <div class="currency-preview currency-summary">
                                        <span>≈ RM {{ number_format($minimumPrice / $currencyRates->idr_per_myr, 2) }}</span>
                                        <span>≈ ${{ number_format($minimumPrice / $currencyRates->idr_per_usd, 2) }}</span>
                                    </div>
                                    <form class="price-editor-form" method="POST" action="{{ route('admin.products.variant-prices', $product) }}">
                                        @csrf
                                        @method('PATCH')
                                        @foreach ($product->variants as $variant)
                                            @php
                                                $variantPrice = (float) $variant->price;
                                                $bobuxRatePrice = $product->usesBobuxRate();
                                                $idrPrice = $product->priceInIdr($variantPrice, $currencyRates);
                                            @endphp
                                            <div class="mb-2">
                                                <label class="form-label small mb-1" for="price-{{ $product->id }}-{{ $variant->id }}">{{ $variant->name }} ({{ $bobuxRatePrice ? 'Bobux' : 'IDR' }})</label>
                                                <div data-price-group data-bobux-type="{{ $product->bobuxType() }}">
                                                    <input class="form-control form-control-sm" id="price-{{ $product->id }}-{{ $variant->id }}" type="text" inputmode="decimal" autocomplete="off" value="{{ rtrim(rtrim(number_format($variantPrice, 2, '.', ','), '0'), '.') }}" data-price-display required>
                                                    <input name="variants[{{ $loop->index }}][id]" type="hidden" value="{{ $variant->id }}">
                                                    <input name="variants[{{ $loop->index }}][price]" type="hidden" value="{{ number_format($variantPrice, 2, '.', '') }}" data-price-value>
                                                    <div class="currency-preview" data-price-preview>
                                                        <span data-price-idr>Rp {{ rtrim(rtrim(number_format($idrPrice, 2, '.', ','), '0'), '.') }}</span>
                                                        <span data-price-myr>≈ RM {{ number_format($idrPrice / $currencyRates->idr_per_myr, 2) }}</span>
                                                        <span data-price-usd>≈ ${{ number_format($idrPrice / $currencyRates->idr_per_usd, 2) }}</span>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                        <div class="d-flex gap-2">
                                            <button class="btn btn-sm btn-accent admin-icon-button flex-grow-1" type="submit">
                                                <x-admin-icon name="check" />
                                                <span>Save prices</span>
                                            </button>
                                            <button class="btn btn-sm btn-light border admin-icon-button" type="button" data-price-cancel aria-label="Cancel price editing" title="Cancel">
                                                <x-admin-icon name="cancelled" />
                                                <span>Cancel</span>
                                            </button>
                                        </div>
                                    </form>
                                </details>
                            @else
                                <span class="text-muted">No variants</span>
                            @endif
                        </td>
                        <td>
                            @if ($product->variants->isNotEmpty())
                                @php
                                    $stockVariants = ($filters['stock'] ?? '') === 'out_of_stock'
                                        ? $product->variants->where('stock', 0)
                                        : $product->variants;
                                @endphp
                                <details class="price-editor">
                                    <summary>
                                        <span>{{ $stockVariants->sum('stock') }} total</span>
                                        <span class="price-editor-action" title="Edit stock"><x-admin-icon name="edit" /></span>
                                    </summary>
                                    <form class="price-editor-form" method="POST" action="{{ route('admin.products.variant-stock', $product) }}">
                                        @csrf
                                        @method('PATCH')
                                        @foreach ($stockVariants as $variant)
                                            <div class="mb-2">
                                                <label class="form-label small mb-1" for="stock-{{ $product->id }}-{{ $variant->id }}">{{ $variant->name }}</label>
                                                <input name="variants[{{ $loop->index }}][id]" type="hidden" value="{{ $variant->id }}">
                                                <input class="form-control form-control-sm" id="stock-{{ $product->id }}-{{ $variant->id }}" name="variants[{{ $loop->index }}][stock]" type="text" inputmode="numeric" pattern="[0-9]{1,10}" maxlength="10" value="{{ $variant->stock }}" data-stock-editor-input required>
                                            </div>
                                        @endforeach
                                        <div class="d-flex gap-2">
                                            <button class="btn btn-sm btn-accent admin-icon-button flex-grow-1" type="submit">
                                                <x-admin-icon name="check" />
                                                <span>Save stock</span>
                                            </button>
                                            <button class="btn btn-sm btn-light border admin-icon-button" type="button" data-price-cancel aria-label="Cancel stock editing" title="Cancel">
                                                <x-admin-icon name="cancelled" />
                                                <span>Cancel</span>
                                            </button>
                                        </div>
                                    </form>
                                </details>
                            @else
                                <span class="text-muted">No variants</span>
                            @endif
                        </td>
                        <td>
                            <form class="d-flex flex-wrap gap-1 align-items-center" method="POST" action="{{ route('admin.products.status', $product) }}" data-product-status-form>
                                @csrf
                                @method('PATCH')
                                <span class="product-status-pill product-status-{{ $product->status }}">{{ ucfirst($product->status) }}</span>
                                <select class="form-select form-select-sm" name="status" aria-label="Choose a new status for {{ $product->name }}" required>
                                    <option value="" selected disabled>Change status</option>
                                    @foreach (['draft' => 'Draft', 'active' => 'Active', 'inactive' => 'Inactive'] as $value => $label)
                                        @if ($product->status !== $value)
                                            <option value="{{ $value }}">{{ $label }}</option>
                                        @endif
                                    @endforeach
                                </select>
                                <button class="btn btn-sm btn-outline-secondary admin-icon-button" type="submit" title="Save status" aria-label="Save status for {{ $product->name }}">
                                    <x-admin-icon name="check" />
                                    <span>Save</span>
                                </button>
                            </form>
                        </td>
                        <td>{{ $product->is_featured ? 'Yes' : 'No' }}</td>
                        <td>
                            <div class="d-flex justify-content-end gap-2">
                                <a class="btn btn-sm btn-outline-secondary admin-icon-button" href="{{ route('admin.products.show', $product) }}" title="View product" aria-label="View {{ $product->name }}">
                                    <x-admin-icon name="eye" />
                                </a>
                                <a class="btn btn-sm btn-outline-secondary admin-icon-button" href="{{ route('admin.products.edit', $product) }}" title="Edit product" aria-label="Edit {{ $product->name }}">
                                    <x-admin-icon name="edit" />
                                </a>
                                <form method="POST" action="{{ route('admin.products.destroy', $product) }}" onsubmit="return confirm('Remove this product from the store? Its ratings and order history will be kept.')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger admin-icon-button admin-icon-button-danger" type="submit" title="Delete product" aria-label="Delete {{ $product->name }}">
                                        <x-admin-icon name="trash" />
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td class="py-5 text-center text-muted" colspan="9">
                        <div class="d-grid justify-content-center gap-2">
                            <strong>No products match these filters.</strong>
                            <span>Try adjusting the filters or add a new product.</span>
                            <a class="btn btn-sm btn-accent admin-icon-button mx-auto" href="{{ route('admin.products.create') }}">
                                <x-admin-icon name="plus" />
                                <span>Add product</span>
                            </a>
                        </div>
                    </td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($products->hasPages())
            <div class="border-top p-3">{{ $products->links('pagination::bootstrap-5') }}</div>
        @endif
    </div>
    <template id="bulk-purchase-field-template">
        <div class="variant-row" data-bulk-purchase-field-row>
            <div class="row g-3 align-items-end">
                <div class="col-12 col-md-3">
                    <label class="form-label" for="bulk-purchase-field-key-__INDEX__">Field key</label>
                    <input class="form-control" id="bulk-purchase-field-key-__INDEX__" name="purchase_fields[__INDEX__][key]" pattern="[a-z][a-z0-9_]*" maxlength="50" required>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label" for="bulk-purchase-field-label-__INDEX__">Customer label</label>
                    <input class="form-control" id="bulk-purchase-field-label-__INDEX__" name="purchase_fields[__INDEX__][label]" maxlength="100" required>
                </div>
                <div class="col-8 col-md-3">
                    <label class="form-label" for="bulk-purchase-field-type-__INDEX__">Input type</label>
                    <select class="form-select" id="bulk-purchase-field-type-__INDEX__" name="purchase_fields[__INDEX__][type]" required>
                        <option value="text">Text</option>
                        <option value="email">Email</option>
                        <option value="password">Password</option>
                    </select>
                </div>
                <div class="col-4 col-md-2">
                    <button class="btn btn-outline-danger w-100" type="button" data-remove-bulk-purchase-field>Remove</button>
                </div>
            </div>
        </div>
    </template>
    @include('admin.products._price-behavior')
    <script>
        (() => {
            document.addEventListener('change', (event) => {
                const target = event.target;
                if (!(target instanceof HTMLSelectElement)) {
                    return;
                }

                if (target.matches('[data-game-filter]')) {
                    const filterForm = target.form;
                    filterForm.querySelector('[name="item_category_id"]').value = '';
                    filterForm.querySelector('[name="item_subcategory_id"]').value = '';
                    filterForm.requestSubmit();
                } else if (target.matches('#item-category')) {
                    target.form.querySelector('[name="item_subcategory_id"]').value = '';
                }
            });

            document.addEventListener('focusin', (event) => {
                if (event.target instanceof HTMLInputElement && event.target.matches('[data-stock-editor-input]')) {
                    event.target.select();
                }
            });

            document.addEventListener('click', (event) => {
                const trigger = event.target instanceof Element
                    ? event.target.closest('[data-product-image-trigger]')
                    : null;
                const imageInput = trigger?.closest('td')?.querySelector('[data-product-image-input]');

                if (imageInput instanceof HTMLInputElement) {
                    imageInput.click();
                }
            });

            document.addEventListener('change', (event) => {
                const imageInput = event.target;
                if (!(imageInput instanceof HTMLInputElement) || !imageInput.matches('[data-product-image-input]')) {
                    return;
                }

                const imageForm = imageInput.form;
                const saveButton = imageForm.querySelector('[data-product-image-save]');
                const filename = imageForm.querySelector('[data-product-image-filename]');
                const selectedFile = imageInput.files?.[0];

                saveButton.hidden = !selectedFile;
                filename.hidden = !selectedFile;
                filename.textContent = selectedFile?.name ?? '';
            });

            document.addEventListener('submit', async (event) => {
                const imageForm = event.target;
                if (!(imageForm instanceof HTMLFormElement) || !imageForm.matches('[data-product-image-form]')) {
                    return;
                }

                event.preventDefault();

                const saveButton = imageForm.querySelector('[data-product-image-save]');
                const imageTrigger = imageForm.closest('td').querySelector('[data-product-image-trigger]');
                const status = imageForm.querySelector('[data-product-image-status]');
                saveButton.disabled = true;
                saveButton.setAttribute('aria-busy', 'true');
                imageTrigger.disabled = true;
                status.textContent = 'Saving photo…';

                try {
                    const response = await fetch(imageForm.action, {
                        method: 'POST',
                        headers: {
                            Accept: 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: new FormData(imageForm),
                    });
                    const result = await response.json();

                    if (!response.ok) {
                        status.textContent = result.errors?.image?.[0] ?? result.message ?? 'Could not save this photo.';
                        return;
                    }

                    const image = document.createElement('img');
                    image.className = 'product-thumb';
                    image.src = result.image_url;
                    image.alt = '';
                    imageTrigger.replaceChildren(image);
                    status.textContent = result.message;
                    imageForm.reset();
                    imageForm.querySelector('[data-product-image-filename]').hidden = true;
                    saveButton.hidden = true;
                } catch {
                    status.textContent = 'Could not save this photo. Check your connection and try again.';
                } finally {
                    saveButton.disabled = false;
                    saveButton.removeAttribute('aria-busy');
                    imageTrigger.disabled = false;
                }
            });

            const form = document.getElementById('bulk-product-form');
            const getCheckboxes = () => [...document.querySelectorAll('input[name="ids[]"][form="bulk-product-form"]')];
            const selectedCount = document.querySelector('[data-selected-product-count]');
            const actionSelect = document.getElementById('bulk-product-action');
            const purchaseFields = document.getElementById('bulk-purchase-fields');
            const purchaseFieldList = document.getElementById('bulk-purchase-field-list');
            const purchaseFieldTemplate = document.getElementById('bulk-purchase-field-template');
            const addPurchaseFieldButton = document.getElementById('add-bulk-purchase-field');
            let nextPurchaseFieldIndex = purchaseFieldList.querySelectorAll('[data-bulk-purchase-field-row]').length;

            const refreshPurchaseFieldControls = () => {
                const isPurchaseFieldAction = actionSelect.value === 'set_purchase_fields';
                const fieldCount = purchaseFieldList.querySelectorAll('[data-bulk-purchase-field-row]').length;
                purchaseFields.hidden = !isPurchaseFieldAction;
                purchaseFields.disabled = !isPurchaseFieldAction;
                addPurchaseFieldButton.disabled = !isPurchaseFieldAction || fieldCount >= 10;
            };

            const updateSelectionSummary = () => {
                const checkboxes = getCheckboxes();
                const selectAll = document.getElementById('select-all-products');
                const selectedProducts = checkboxes.filter((item) => item.checked).length;
                selectedCount.textContent = String(selectedProducts);
                if (selectAll) {
                    selectAll.checked = checkboxes.length > 0 && selectedProducts === checkboxes.length;
                    selectAll.indeterminate = selectedProducts > 0 && selectedProducts < checkboxes.length;
                }
            };

            document.addEventListener('change', (event) => {
                const target = event.target;
                if (!(target instanceof HTMLInputElement)) {
                    return;
                }

                if (target.id === 'select-all-products') {
                    getCheckboxes().forEach((checkbox) => { checkbox.checked = target.checked; });
                    updateSelectionSummary();
                } else if (target.matches('input[name="ids[]"][form="bulk-product-form"]')) {
                    updateSelectionSummary();
                }
            });
            updateSelectionSummary();
            document.addEventListener('admin:results-updated', (event) => {
                if (event.detail.target === 'products') {
                    updateSelectionSummary();
                }
            });

            actionSelect.addEventListener('change', refreshPurchaseFieldControls);
            addPurchaseFieldButton.addEventListener('click', () => {
                if (purchaseFieldList.querySelectorAll('[data-bulk-purchase-field-row]').length >= 10) {
                    return;
                }

                purchaseFieldList.insertAdjacentHTML(
                    'beforeend',
                    purchaseFieldTemplate.innerHTML.replaceAll('__INDEX__', nextPurchaseFieldIndex++),
                );
                refreshPurchaseFieldControls();
            });
            purchaseFieldList.addEventListener('click', (event) => {
                if (event.target.closest('[data-remove-bulk-purchase-field]')) {
                    event.target.closest('[data-bulk-purchase-field-row]').remove();
                    refreshPurchaseFieldControls();
                }
            });
            refreshPurchaseFieldControls();

            form?.addEventListener('submit', (event) => {
                if (!getCheckboxes().some((checkbox) => checkbox.checked)) {
                    event.preventDefault();
                    window.alert('Select at least one product.');
                    return;
                }

                if (actionSelect.value === 'delete') {
                    if (!window.confirm('Remove the selected products from the store? Their ratings and order history will be kept.')) {
                        event.preventDefault();
                    }
                } else if (actionSelect.value === 'set_purchase_fields' &&
                    !window.confirm('Replace the buyer fields for every selected product?')) {
                    event.preventDefault();
                }
            });

            document.addEventListener('click', (event) => {
                const button = event.target instanceof Element ? event.target.closest('[data-price-cancel]') : null;
                if (!button) {
                    return;
                }

                const editor = button.closest('.price-editor');
                editor.querySelectorAll('form').forEach((editorForm) => editorForm.reset());
                editor.querySelectorAll('[data-price-display]').forEach((input) => {
                    input.dispatchEvent(new Event('input', { bubbles: true }));
                });
                editor.open = false;
            });

            document.addEventListener('submit', (event) => {
                const editorForm = event.target;
                if (!(editorForm instanceof HTMLFormElement) || !editorForm.matches('.price-editor-form')) {
                    return;
                }

                const submitButton = editorForm.querySelector('button[type="submit"]');
                if (submitButton) {
                    submitButton.disabled = true;
                    submitButton.setAttribute('aria-busy', 'true');
                    submitButton.querySelector('span').textContent = 'Saving…';
                }
            });

            document.addEventListener('submit', (event) => {
                const statusForm = event.target;
                if (!(statusForm instanceof HTMLFormElement) || !statusForm.matches('[data-product-status-form]')) {
                    return;
                }

                const submitButton = statusForm.querySelector('button[type="submit"]');
                if (submitButton) {
                    submitButton.disabled = true;
                    submitButton.setAttribute('aria-busy', 'true');
                    submitButton.querySelector('span').textContent = 'Saving…';
                }
            });
        })();
    </script>
@endsection