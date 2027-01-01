@extends('admin.layout')

@section('title', 'Order #'.$order->id)

@section('content')
    @php
        $paymentVerificationLabel = match ($order->status) {
            'pending' => 'Waiting for payment',
            'payment_submitted' => 'Awaiting admin verification',
            'payment_confirmed', 'completed' => 'Payment verified',
            'payment_rejected' => 'Payment rejected',
            'cancelled' => 'Payment cancelled',
            default => ucfirst(str_replace('_', ' ', $order->status)),
        };
    @endphp
    <style>
        .admin-order-detail { display: grid; gap: 24px; }
        .admin-order-detail-panels { display: grid; gap: 24px; margin-top: 24px; }
        .order-detail-heading { align-items: flex-end; display: flex; flex-wrap: wrap; gap: 16px; justify-content: space-between; margin-bottom: 4px; }
        .order-detail-eyebrow { color: var(--muted); font-size: 10px; font-weight: 750; letter-spacing: .13em; text-transform: uppercase; }
        .order-detail-heading h1 { margin: 5px 0 0; }
        .order-detail-reference { color: #788493; display: flex; flex-wrap: wrap; font-size: 12px; gap: 4px 12px; margin: 6px 0 0; }
        .order-heading-actions { align-items: center; display: flex; flex-wrap: wrap; gap: 10px; }
        .order-detail-status { background: #eff6ff; border: 1px solid #dbeafe; border-radius: 999px; color: #1d4ed8; font-size: 11px; font-weight: 750; padding: 7px 11px; }
        .order-overview-grid { display: grid; gap: 24px; grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .order-payment-products-grid { align-items: start; display: grid; gap: 24px; grid-template-columns: minmax(240px, .7fr) minmax(0, 1.3fr); }
        .order-summary-card, .order-proof-card, .order-items-card { border-color: var(--line); border-radius: var(--admin-radius); }
        .order-proof-card, .order-items-card { min-width: 0; }
        .order-summary-card, .order-proof-card { animation: order-panel-enter .38s cubic-bezier(.2,.7,.2,1) both; padding: 20px; }
        .order-summary-card h2, .order-proof-card h2 { color: var(--ink); font-size: 15px; font-weight: 700; margin: 0; }
        .order-card-heading { align-items: flex-start; display: flex; gap: 12px; justify-content: space-between; margin-bottom: 16px; }
        .order-meta-grid { display: grid; gap: 16px; grid-template-columns: repeat(2, minmax(0, 1fr)); margin: 0; }
        .order-meta-grid div { min-width: 0; }
        .order-meta-grid dt { color: var(--muted); font-size: 10px; font-weight: 700; letter-spacing: .06em; margin-bottom: 4px; text-transform: uppercase; }
        .order-meta-grid dd { color: var(--ink); font-size: 12px; font-weight: 600; margin: 0; overflow-wrap: anywhere; }
        .order-proof-preview { align-items: center; background: #f8fafc; border: 1px solid var(--line); border-radius: 11px; display: flex; justify-content: center; min-height: 160px; overflow: hidden; }
        .order-proof-image { display: block; height: auto; max-height: 260px; object-fit: contain; width: 100%; }
        .order-proof-pdf { background: #fff; border: 0; height: 280px; width: 100%; }
        .order-proof-empty { color: #7d8988; font-size: 12px; padding: 24px; text-align: center; }
        .order-proof-open { font-size: 11px; font-weight: 650; white-space: nowrap; }
        .order-items-card,
        .order-detail-card,
        .order-refund-card { animation: order-panel-enter .42s .06s cubic-bezier(.2,.7,.2,1) both; }
        .order-detail-card { padding: 20px; }
        .order-detail-card > h2,
        .order-items-card > h2,
        .order-refund-card > h2 { color: var(--ink); font-size: 15px; font-weight: 700; margin: 0 0 14px; }
        .order-item-row { border-color: #edf1f6 !important; }
        .order-product-summary { align-items: center; display: flex; gap: 12px; min-width: 0; }
        .order-product-image { background: #f1f5f9; border-radius: 9px; flex: 0 0 46px; height: 46px; object-fit: cover; width: 46px; }
        .order-product-placeholder { align-items: center; color: var(--muted); display: inline-flex; flex: 0 0 46px; font-weight: 700; height: 46px; justify-content: center; }
        .order-product-copy { display: grid; gap: 3px; min-width: 0; }
        .order-product-copy strong { overflow-wrap: anywhere; }
        .order-product-meta { color: var(--muted); display: flex; flex-wrap: wrap; font-size: 11px; gap: 4px 12px; }
        .order-account-details { display: grid; gap: 10px; grid-template-columns: repeat(auto-fit, minmax(min(100%, 220px), 1fr)); margin: 12px 0 0; }
        .order-account-details > div { background: #f8fafc; border: 1px solid #edf1f6; border-radius: 10px; min-width: 0; padding: 11px 13px; }
        .order-account-details dt { color: var(--muted); font-size: 10px; font-weight: 700; letter-spacing: .04em; margin: 0 0 5px; text-transform: uppercase; }
        .order-account-details dd { color: var(--ink); font-size: 12px; font-weight: 550; margin: 0; overflow-wrap: anywhere; }
        .sensitive-order-value { max-width: 260px; }
        @keyframes order-panel-enter { from { opacity: 0; transform: translateY(9px); } to { opacity: 1; transform: translateY(0); } }
        @media (max-width: 900px) {
            .order-payment-products-grid { grid-template-columns: minmax(0, 1fr); }
        }
        @media (max-width: 767.98px) {
            .order-overview-grid { grid-template-columns: minmax(0, 1fr); }
            .order-detail-heading { align-items: flex-start; }
        }
        @media (max-width: 480px) {
            .order-summary-card, .order-proof-card { padding: 16px; }
            .order-meta-grid { gap: 13px; grid-template-columns: minmax(0, 1fr); }
            .order-card-heading { align-items: center; }
        }
        @media (prefers-reduced-motion: reduce) {
            .order-summary-card, .order-proof-card, .order-items-card, .order-refund-card { animation: none; }
        }
    </style>
    <div class="admin-order-detail">
        <div class="order-detail-heading">
            <div>
                <span class="order-detail-eyebrow">Order details</span>
                <h1>Order #{{ $order->id }}</h1>
                <p class="order-detail-reference">
                    <span>{{ $order->publicNumber() }}</span>
                    <time datetime="{{ $order->created_at->copy()->utc()->toIso8601String() }}" data-local-time>{{ $order->created_at->copy()->utc()->format('M j, Y H:i') }} UTC</time>
                </p>
            </div>
            <div class="order-heading-actions">
                <span class="order-detail-status">{{ __('store.status_'.$order->status) }}</span>
                @if ($order->fully_refunded_at)
                    <span class="badge text-bg-danger">Fully refunded</span>
                @endif
                <a class="btn btn-light border" href="{{ route($ordersBackRoute) }}">Back to orders</a>
            </div>
        </div>
        <div class="order-overview-grid">
            <section class="panel order-summary-card" aria-labelledby="order-information-heading">
                <div class="order-card-heading">
                    <h2 id="order-information-heading">Order information</h2>
                </div>
                <dl class="order-meta-grid">
                    <div>
                        <dt>Order number</dt>
                        <dd>{{ $order->publicNumber() }}</dd>
                    </div>
                    <div>
                        <dt>Order status</dt>
                        <dd>{{ __('store.status_'.$order->status) }}</dd>
                    </div>
                    <div>
                        <dt>Payment status</dt>
                        <dd>{{ $paymentVerificationLabel }}</dd>
                    </div>
                    <div>
                        <dt>Total payment</dt>
                        <dd>Rp {{ number_format((float) $order->total, 0, ',', '.') }}</dd>
                    </div>
                    <div>
                        <dt>Transaction date</dt>
                        <dd><time datetime="{{ $order->created_at->copy()->utc()->toIso8601String() }}" data-local-time>{{ $order->created_at->copy()->utc()->format('M j, Y H:i') }} UTC</time></dd>
                    </div>
                    <div>
                        <dt>Items</dt>
                        <dd>{{ $order->items->sum('quantity') }}</dd>
                    </div>
                </dl>
            </section>
            <section class="panel order-summary-card" aria-labelledby="order-customer-heading">
                <div class="order-card-heading">
                    <h2 id="order-customer-heading">Customer information</h2>
                </div>
                <dl class="order-meta-grid">
                    <div>
                        <dt>Name</dt>
                        <dd>{{ $order->user?->name ?? 'Guest customer' }}</dd>
                    </div>
                    @if ($order->user?->username)
                        <div>
                            <dt>Username</dt>
                            <dd>{{ $order->user->username }}</dd>
                        </div>
                    @endif
                    <div>
                        <dt>Email</dt>
                        <dd>
                            @php($contactEmail = $order->contact_email ?? $order->user?->email ?? '—')
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <span data-order-copy-value>{{ $contactEmail }}</span>
                                @if ($contactEmail !== '—')
                                    <button class="btn btn-sm btn-outline-secondary admin-icon-button" type="button" data-order-copy aria-label="Copy email" title="Copy email">
                                        <x-admin-icon name="copy" />
                                        <span>Copy</span>
                                    </button>
                                    <span class="small text-muted" role="status" aria-live="polite" data-order-copy-status hidden></span>
                                @endif
                            </div>
                        </dd>
                    </div>
                    @if ($order->contact_phone)
                        <div>
                            <dt>Phone</dt>
                            <dd>
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <span data-order-copy-value>{{ $order->contact_phone }}</span>
                                    <button class="btn btn-sm btn-outline-secondary admin-icon-button" type="button" data-order-copy aria-label="Copy phone number" title="Copy phone number">
                                        <x-admin-icon name="copy" />
                                        <span>Copy</span>
                                    </button>
                                    <span class="small text-muted" role="status" aria-live="polite" data-order-copy-status hidden></span>
                                </div>
                            </dd>
                        </div>
                    @endif
                    <div>
                        <dt>Order source</dt>
                        <dd>{{ ucfirst(str_replace('_', ' ', $order->source)) }}</dd>
                    </div>
                </dl>
            </section>
        </div>
        <div class="order-payment-products-grid">
            <section class="panel order-proof-card" aria-labelledby="order-proof-heading">
                <div class="order-card-heading">
                    <h2 id="order-proof-heading">Payment proof</h2>
                    @if ($order->payment_proof_path && $proofMimeType)
                        <div class="d-flex flex-wrap gap-2">
                            <button
                                class="btn btn-sm btn-outline-secondary admin-icon-button"
                                type="button"
                                data-proof-open
                                data-proof-kind="{{ str_starts_with($proofMimeType, 'image/') ? 'image' : 'document' }}"
                                data-proof-url="{{ route('admin.orders.payment-proof', $order) }}"
                                data-proof-title="Payment proof for order #{{ $order->id }}"
                                data-proof-alt="Payment proof for order #{{ $order->id }}"
                                aria-haspopup="dialog"
                                aria-label="Preview payment proof for order #{{ $order->id }}"
                                title="Preview proof"
                            >
                                <x-admin-icon name="eye" />
                                <span>Preview proof</span>
                            </button>
                            <a class="btn btn-sm btn-light border order-proof-open admin-icon-button" href="{{ route('admin.orders.payment-proof', $order) }}" target="_blank" rel="noopener noreferrer" aria-label="Open original proof for order #{{ $order->id }}" title="Open original proof">
                                <x-admin-icon name="external" />
                                <span>Open original</span>
                            </a>
                        </div>
                    @endif
                </div>
                @if ($order->payment_proof_path && $proofMimeType)
                    <div class="order-proof-preview">
                        @if (str_starts_with($proofMimeType, 'image/'))
                            <img class="order-proof-image" src="{{ route('admin.orders.payment-proof', $order) }}" alt="Payment proof for order #{{ $order->id }}" loading="lazy" decoding="async">
                        @elseif ($proofMimeType === 'application/pdf')
                            <iframe class="order-proof-pdf" src="{{ route('admin.orders.payment-proof', $order) }}" title="Payment proof PDF for order #{{ $order->id }}" loading="lazy"></iframe>
                        @else
                            <p class="order-proof-empty mb-0">Preview is unavailable for this file type. Open the proof to view it.</p>
                        @endif
                    </div>
                @elseif ($order->payment_proof_path)
                    <div class="order-proof-preview"><p class="order-proof-empty mb-0">The uploaded proof file is unavailable.</p></div>
                @else
                    <div class="order-proof-preview"><p class="order-proof-empty mb-0">No payment proof has been submitted.</p></div>
                @endif
            </section>
            <section class="panel order-items-card p-4" aria-labelledby="order-items-heading">
                <h2 id="order-items-heading">{{ __('store.order_items') }}</h2>
                @foreach ($order->items as $item)
                    @php($customerDetailsUnavailable = in_array($item->id, $unavailableCustomerDetailsItemIds, true))
                    @php($productOrderDetails = collect($customerDetailsByItemId[$item->id] ?? [])->except(['contact_email', 'contact_phone']))
                    <div class="order-item-row border-top py-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
                        <div class="order-product-summary">
                            @if ($item->product?->image)
                                <img class="order-product-image" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($item->product->image) }}" alt="" loading="lazy" decoding="async">
                            @else
                                <span class="order-product-image order-product-placeholder" aria-hidden="true">{{ mb_strtoupper(mb_substr($item->product_name, 0, 1)) }}</span>
                            @endif
                            <span class="order-product-copy">
                                <strong>{{ $item->product_name }}</strong>
                                <span class="order-product-meta">
                                    <span>{{ $item->variant_name }}</span>
                                    <span>{{ __('store.quantity') }}: {{ $item->quantity }}</span>
                                </span>
                            </span>
                        </div>
                        <strong>Rp {{ number_format((float) $item->unit_price * $item->quantity, 0, ',', '.') }}</strong>
                    </div>
                    @if ($customerDetailsUnavailable)
                        <div class="alert alert-warning mt-3 mb-0" role="alert">
                            Buyer details for this item could not be decrypted. The order is still available, but this data cannot be displayed. Check the application encryption key and logs.
                        </div>
                    @elseif ($productOrderDetails->isNotEmpty())
                        <div class="border-top py-3">
                            <strong>{{ __('store.order_item_details') }}</strong>
                            <dl class="order-account-details">
                                @foreach ($productOrderDetails as $field => $value)
                                    @if ($field === 'purchase_details')
                                        @foreach ($value as $purchaseFieldKey => $purchaseFieldValue)
                                            @php($purchaseField = collect($item->product?->purchaseFields() ?? [])->firstWhere('key', $purchaseFieldKey))
                                            @php($isSensitivePurchaseField = ($purchaseField['type'] ?? '') === 'password' || preg_match('/password|secret|token/i', $purchaseFieldKey.' '.($purchaseField['label'] ?? '')) === 1)
                                            @php($isUsernamePurchaseField = preg_match('/username|user_name/i', $purchaseFieldKey.' '.($purchaseField['label'] ?? '')) === 1)
                                            <div>
                                                <dt>{{ $purchaseField['label'] ?? ucwords(str_replace('_', ' ', $purchaseFieldKey)) }}</dt>
                                                <dd>
                                                    @if ($isSensitivePurchaseField)
                                                        <div class="d-flex flex-wrap align-items-center gap-2">
                                                            <input class="form-control form-control-sm sensitive-order-value" type="password" value="{{ $purchaseFieldValue }}" readonly aria-label="{{ $purchaseField['label'] ?? $purchaseFieldKey }}" data-sensitive-value>
                                                            <button class="btn btn-sm btn-outline-secondary admin-icon-button" type="button" data-sensitive-toggle aria-pressed="false" aria-label="Reveal {{ $purchaseField['label'] ?? $purchaseFieldKey }}" title="Reveal value">
                                                                <x-admin-icon name="eye" />
                                                                <span>Reveal</span>
                                                            </button>
                                                            <button class="btn btn-sm btn-outline-secondary admin-icon-button" type="button" data-sensitive-copy aria-label="Copy {{ $purchaseField['label'] ?? $purchaseFieldKey }}" title="Copy value">
                                                                <x-admin-icon name="copy" />
                                                                <span>Copy</span>
                                                            </button>
                                                        </div>
                                                        <span class="small text-muted" role="status" aria-live="polite" data-sensitive-status hidden></span>
                                                    @elseif ($isUsernamePurchaseField)
                                                        <div class="d-flex flex-wrap align-items-center gap-2">
                                                            <span data-order-copy-value>{{ $purchaseFieldValue }}</span>
                                                            <button class="btn btn-sm btn-outline-secondary admin-icon-button" type="button" data-order-copy aria-label="Copy {{ $purchaseField['label'] ?? $purchaseFieldKey }}" title="Copy value">
                                                                <x-admin-icon name="copy" />
                                                                <span>Copy</span>
                                                            </button>
                                                            <span class="small text-muted" role="status" aria-live="polite" data-order-copy-status hidden></span>
                                                        </div>
                                                    @else
                                                        {{ $purchaseFieldValue }}
                                                    @endif
                                                </dd>
                                            </div>
                                        @endforeach
                                    @elseif ($field === 'seller_note')
                                        <div>
                                            <dt>{{ __('store.seller_note') }}</dt>
                                            <dd>{{ $value }}</dd>
                                        </div>
                                    @else
                                        @php($customerDetailLabel = match ($field) {
                                            'username' => __('store.username'),
                                            default => ucwords(str_replace('_', ' ', $field)),
                                        })
                                        <div>
                                            <dt>{{ $customerDetailLabel }}</dt>
                                            <dd>
                                                @if ($field === 'username')
                                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                                        <span data-order-copy-value>{{ $value }}</span>
                                                        <button class="btn btn-sm btn-outline-secondary admin-icon-button" type="button" data-order-copy aria-label="Copy {{ $customerDetailLabel }}" title="Copy value">
                                                            <x-admin-icon name="copy" />
                                                            <span>Copy</span>
                                                        </button>
                                                        <span class="small text-muted" role="status" aria-live="polite" data-order-copy-status hidden></span>
                                                    </div>
                                                @else
                                                    {{ $value }}
                                                @endif
                                            </dd>
                                        </div>
                                    @endif
                                @endforeach
                            </dl>
                        </div>
                    @endif
                @endforeach
            </section>
        </div>
    </div>
    <div class="admin-order-detail-panels">
        @if (in_array($order->status, ['payment_confirmed', 'completed'], true))
            <section class="panel order-detail-card" aria-labelledby="order-delivery-heading">
            <form class="border-top pt-4 mt-3" method="POST" action="{{ route('admin.orders.delivery-details', $order) }}" data-delivery-details-form>
                @csrf
                @method('PATCH')
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                    <div>
                        <h2 class="h5 mb-1" id="order-delivery-heading">{{ __('store.delivery_details') }}</h2>
                        <p class="text-muted mb-0">{{ __('store.delivery_details_help') }}</p>
                    </div>
                    <button class="btn btn-sm btn-outline-secondary" type="button" data-add-delivery-detail>{{ __('store.add_delivery_detail') }}</button>
                </div>
                @php($deliveryDetails = old('delivery_details', $order->delivery_details ?? []))
                <div class="d-grid gap-3" id="delivery-details-list" data-next-index="{{ count($deliveryDetails) }}">
                    @foreach ($deliveryDetails as $index => $deliveryDetail)
                        <div class="row g-2 align-items-end" data-delivery-row>
                            <div class="col-md-4">
                                <label class="form-label" for="delivery-label-{{ $index }}">{{ __('store.delivery_detail_label') }}</label>
                                <input class="form-control" id="delivery-label-{{ $index }}" name="delivery_details[{{ $index }}][label]" value="{{ $deliveryDetail['label'] ?? '' }}" maxlength="100" required>
                            </div>
                            <div class="col">
                                <label class="form-label" for="delivery-value-{{ $index }}">{{ __('store.delivery_detail_value') }}</label>
                                <textarea class="form-control" id="delivery-value-{{ $index }}" name="delivery_details[{{ $index }}][value]" rows="2" maxlength="2000" required>{{ $deliveryDetail['value'] ?? '' }}</textarea>
                            </div>
                            <div class="col-auto">
                                <button class="btn btn-outline-danger" type="button" data-remove-delivery-detail>{{ __('store.remove_delivery_detail') }}</button>
                            </div>
                        </div>
                    @endforeach
                </div>
                <template id="delivery-detail-template">
                    <div class="row g-2 align-items-end" data-delivery-row>
                        <div class="col-md-4">
                            <label class="form-label" for="delivery-label-__INDEX__">{{ __('store.delivery_detail_label') }}</label>
                            <input class="form-control" id="delivery-label-__INDEX__" data-name="delivery_details[__INDEX__][label]" maxlength="100" required>
                        </div>
                        <div class="col">
                            <label class="form-label" for="delivery-value-__INDEX__">{{ __('store.delivery_detail_value') }}</label>
                            <textarea class="form-control" id="delivery-value-__INDEX__" data-name="delivery_details[__INDEX__][value]" rows="2" maxlength="2000" required></textarea>
                        </div>
                        <div class="col-auto">
                            <button class="btn btn-outline-danger" type="button" data-remove-delivery-detail>{{ __('store.remove_delivery_detail') }}</button>
                        </div>
                    </div>
                </template>
                @error('delivery_details')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3">
                    <p class="small text-muted mb-0" role="status" aria-live="polite"
                        data-delivery-save-state
                        data-saving-text="{{ __('store.delivery_details_saving') }}"
                        data-saved-text="{{ __('store.delivery_details_saved') }}"
                        data-unsaved-text="{{ __('store.delivery_details_unsaved') }}"
                        data-error-text="{{ __('store.delivery_details_save_error') }}">
                        {{ __('store.delivery_details_save_hint') }}
                    </p>
                    <button class="btn btn-primary" type="button" data-save-delivery-details disabled>{{ __('store.save_delivery_details') }}</button>
                </div>
            </form>
            <script>
                (() => {
                    const deliveryForm = document.querySelector('[data-delivery-details-form]');
                    const list = document.getElementById('delivery-details-list');
                    const template = document.getElementById('delivery-detail-template');
                    const saveState = document.querySelector('[data-delivery-save-state]');
                    const saveButton = document.querySelector('[data-save-delivery-details]');
                    const statusForm = document.querySelector('form[action="{{ route('admin.orders.status', $order) }}"]');
                    let nextIndex = Number(list.dataset.nextIndex);
                    let saveQueue = Promise.resolve();
                    let hasUnsavedChanges = false;
                    let allowCompletionSubmit = false;

                    const saveDeliveryDetails = () => {
                        if (!hasUnsavedChanges) {
                            return saveQueue;
                        }

                        saveQueue = saveQueue.catch(() => {}).then(async () => {
                            if (!hasUnsavedChanges) {
                                return;
                            }

                            hasUnsavedChanges = false;
                            saveButton.disabled = true;
                            saveState.textContent = saveState.dataset.savingText;
                            try {
                                const response = await fetch(deliveryForm.action, {
                                    method: 'POST',
                                    headers: {
                                        Accept: 'application/json',
                                        'X-Requested-With': 'XMLHttpRequest',
                                    },
                                    body: new URLSearchParams(new FormData(deliveryForm)),
                                    credentials: 'same-origin',
                                });

                                if (!response.ok) {
                                    const result = await response.json().catch(() => ({}));
                                    throw new Error(result.message || saveState.dataset.errorText);
                                }

                                saveButton.disabled = !hasUnsavedChanges;
                                saveState.textContent = hasUnsavedChanges
                                    ? saveState.dataset.unsavedText
                                    : saveState.dataset.savedText;
                            } catch (error) {
                                hasUnsavedChanges = true;
                                saveButton.disabled = false;
                                saveState.textContent = error.message || saveState.dataset.errorText;
                                throw error;
                            }
                        });

                        return saveQueue;
                    };

                    const markUnsaved = () => {
                        hasUnsavedChanges = true;
                        saveButton.disabled = false;
                        saveState.textContent = saveState.dataset.unsavedText;
                    };

                    saveButton.addEventListener('click', () => {
                        if (!deliveryForm.reportValidity()) {
                            return;
                        }

                        saveDeliveryDetails().catch((error) => {
                            console.error('Unable to save order delivery details.', error);
                        });
                    });

                    document.querySelector('[data-add-delivery-detail]').addEventListener('click', () => {
                        const row = template.content.cloneNode(true);
                        row.querySelectorAll('[data-name]').forEach((input) => {
                            input.name = input.dataset.name.replace('__INDEX__', String(nextIndex));
                            input.id = input.id.replace('__INDEX__', String(nextIndex));
                            input.previousElementSibling.htmlFor = input.id;
                        });
                        nextIndex += 1;
                        list.append(row);
                        markUnsaved();
                    });

                    list.addEventListener('input', markUnsaved);
                    list.addEventListener('click', (event) => {
                        if (event.target.closest('[data-remove-delivery-detail]')) {
                            event.target.closest('[data-delivery-row]').remove();
                            markUnsaved();
                        }
                    });

                    statusForm?.addEventListener('submit', async (event) => {
                        if (allowCompletionSubmit) {
                            allowCompletionSubmit = false;
                            return;
                        }

                        if (event.submitter?.value !== 'completed') {
                            return;
                        }

                        if (!hasUnsavedChanges) {
                            return;
                        }

                        event.preventDefault();

                        if (!deliveryForm.reportValidity()) {
                            return;
                        }

                        try {
                            while (hasUnsavedChanges) {
                                await saveDeliveryDetails();
                            }

                            allowCompletionSubmit = true;
                            statusForm.requestSubmit(event.submitter);
                        } catch (error) {
                            saveState.textContent = error.message || saveState.dataset.errorText;
                        }
                    });
                })();
            </script>
            </section>
        @endif
    <section class="panel order-detail-card" aria-labelledby="order-payment-heading">
        <h2 id="order-payment-heading">Payment summary</h2>
        @if ($order->coupon_code)
            <div class="border-top pt-3 d-flex justify-content-between text-success">
                <span>Coupon ({{ $order->coupon_code }})</span>
                <span>− Rp {{ number_format((float) $order->coupon_discount_amount, 0, ',', '.') }}</span>
            </div>
        @endif
        <div class="border-top pt-3 d-flex justify-content-between">
            <strong>Total</strong>
            <strong>Rp {{ number_format((float) $order->total, 0, ',', '.') }}</strong>
        </div>
        @if ($order->fully_refunded_at === null && in_array($order->status, ['pending', 'payment_submitted', 'payment_confirmed'], true))
            <form class="d-flex flex-wrap gap-2 mt-4" method="POST" action="{{ route('admin.orders.status', $order) }}">
                @csrf
                @method('PATCH')
                @if ($order->status === 'payment_submitted')
                    <button class="btn btn-accent" type="submit" name="status" value="payment_confirmed">{{ __('store.accept_order') }}</button>
                @endif
                @if ($order->status === 'payment_confirmed')
                    <button class="btn btn-success" type="submit" name="status" value="completed">Mark completed</button>
                @endif
                <button class="btn btn-outline-danger" type="submit" name="status" value="cancelled" onclick="return confirm('Cancel order and return its stock?')">Cancel order</button>
            </form>
        @endif
    </section>
        @if (in_array($order->status, ['payment_submitted', 'payment_confirmed', 'completed'], true) || $order->messages->isNotEmpty())
            @include('components.order-conversation', [
                'order' => $order,
                'isAdmin' => true,
                'canSendMessages' => in_array($order->status, ['payment_submitted', 'payment_confirmed'], true),
            ])
        @endif
    @if ($order->source === 'storefront' && in_array($order->status, ['payment_confirmed', 'completed'], true))
        <section class="panel order-refund-card order-detail-card" aria-labelledby="order-refund-heading">
            <h2 id="order-refund-heading">Refund</h2>
            @if ($order->fully_refunded_at)
                <p class="small text-danger mb-0">
                    Fully refunded {{ $order->fully_refunded_at->format('M j, Y H:i') }}. This order is excluded from customer rankings.
                </p>
            @else
                <form method="POST" action="{{ route('admin.orders.fully-refunded', $order) }}" onsubmit="return confirm('Only continue after the full refund has actually been completed. This will exclude the order from customer rankings.')">
                    @csrf
                    <p class="small text-muted mb-2">Record a full refund only after it has been completed outside this app.</p>
                    <button class="btn btn-outline-danger" type="submit">Mark full refund completed</button>
                </form>
            @endif
        </section>
    @endif
    </div>
    @include('admin.orders._proof-dialog')
    <script>
        document.addEventListener('click', async (event) => {
            const toggleButton = event.target.closest('[data-sensitive-toggle]');

            if (toggleButton) {
                const valueGroup = toggleButton.closest('dd');
                const input = valueGroup.querySelector('[data-sensitive-value]');
                const isVisible = input.type === 'text';
                input.type = isVisible ? 'password' : 'text';
                toggleButton.setAttribute('aria-pressed', String(!isVisible));
                toggleButton.querySelector('span').textContent = isVisible ? 'Reveal' : 'Hide';
                toggleButton.title = isVisible ? 'Reveal value' : 'Hide value';
                return;
            }

            const copyButton = event.target.closest('[data-sensitive-copy], [data-order-copy]');

            if (!copyButton) {
                return;
            }

            const valueGroup = copyButton.closest('dd');
            const input = valueGroup.querySelector('[data-sensitive-value]');
            const copyValue = valueGroup.querySelector('[data-order-copy-value]');
            const status = valueGroup.querySelector('[data-sensitive-status], [data-order-copy-status]');
            const value = input ? input.value : copyValue.textContent.trim();

            try {
                await navigator.clipboard.writeText(value);
                status.hidden = false;
                status.textContent = 'Value copied to clipboard.';
            } catch (error) {
                status.hidden = false;
                status.textContent = 'Could not copy this value. Check clipboard permissions.';
                console.error('Unable to copy sensitive order data.', error);
            }
        });
    </script>
@endsection
