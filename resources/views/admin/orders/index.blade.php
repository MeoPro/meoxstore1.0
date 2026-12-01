@extends('admin.layout')

@section('title', $ordersTitle)

@section('content')
    <div class="page-heading orders-heading">
        <div>
            <span class="orders-eyebrow">Storefront sales</span>
            <h1>{{ $ordersTitle }}</h1>
            <p>{{ $ordersDescription }}</p>
        </div>
        <div class="orders-count-card" aria-label="{{ $orders->total() }} orders in this view">
            <span>Orders in this view</span>
            <strong>{{ $orders->total() }}</strong>
        </div>
    </div>
    <style>
        .orders-heading { align-items: flex-end; gap: 20px; }
        .orders-heading h1 { margin-top: 5px; }
        .orders-heading p { color: var(--muted); margin: 7px 0 0; }
        .orders-eyebrow { color: var(--accent-dark); font-size: 10px; font-weight: 750; letter-spacing: .13em; text-transform: uppercase; }
        .orders-count-card { align-items: flex-end; background: #eff6ff; border: 1px solid #dbeafe; border-radius: 14px; display: flex; flex-direction: column; min-width: 130px; padding: 11px 16px; }
        .orders-count-card span { color: #475569; font-size: 10px; font-weight: 650; }
        .orders-count-card strong { color: #1d4ed8; font-size: 24px; line-height: 1.2; }
        .orders-bulk-form { background: #fff; border: 1px solid var(--line); border-radius: 12px; padding: 12px; }
        .orders-list-card { border-color: var(--line); border-radius: 16px; }
        .orders-table { border-collapse: separate; border-spacing: 0; min-width: 980px; }
        .orders-table thead th { background: #f8fafc; border-bottom: 1px solid var(--line); color: #64748b; font-size: 10px; font-weight: 750; letter-spacing: .08em; padding: 14px 16px; text-transform: uppercase; white-space: nowrap; }
        .orders-table tbody td { border-color: #edf1f6; padding: 15px 16px; vertical-align: middle; }
        .order-row { animation: order-row-enter .34s cubic-bezier(.2,.7,.2,1) both; animation-delay: calc(var(--row-index, 0) * 22ms); cursor: pointer; }
        .order-row:focus { outline: 2px solid #60a5fa; outline-offset: -2px; }
        .order-row td { transition: background-color .18s ease; }
        .order-row:hover td { background: #f8fafc; }
        .order-number { color: var(--ink); font-weight: 750; }
        .order-secondary { color: var(--muted); display: inline-block; font-size: 11px; margin-top: 4px; }
        .order-timezone-flag { border: 1px solid rgba(38, 61, 61, .18); border-radius: 2px; display: inline-block; height: 12px; margin-right: 4px; vertical-align: middle; width: 18px; }
        .order-customer { color: var(--ink); font-weight: 650; }
        .order-total { color: var(--ink); font-weight: 750; white-space: nowrap; }
        .order-proof-link { border-radius: 8px; font-size: 11px; font-weight: 650; padding: 6px 9px; }
        .order-status-pill { background: #f1f5f9; border: 1px solid #e2e8f0; border-radius: 999px; color: #475569; display: inline-flex; font-size: 10px; font-weight: 750; margin-bottom: 7px; padding: 5px 9px; white-space: nowrap; }
        .order-status-payment_submitted { background: #fff7e6; border-color: #fce7b2; color: #a15c07; }
        .order-status-payment_confirmed { background: #eff6ff; border-color: #dbeafe; color: #1d4ed8; }
        .order-status-completed { background: #ecfdf3; border-color: #d1fadf; color: #027a48; }
        .order-status-cancelled { background: #fff1f0; border-color: #fecdca; color: #b42318; }
        .order-status-form { min-width: 205px; position: relative; z-index: 1; }
        @keyframes order-row-enter { from { opacity: 0; transform: translateY(7px); } to { opacity: 1; transform: translateY(0); } }
        @media (max-width: 575.98px) {
            .orders-heading { align-items: flex-start; }
            .orders-count-card { min-width: auto; padding: 9px 12px; }
            .orders-count-card span { max-width: 72px; }
        }
        @media (prefers-reduced-motion: reduce) {
            .order-row { animation: none; }
            .order-row td { transition: none; }
        }
    </style>
    @if ($showBulkActions)
        <form id="bulk-orders-form" class="orders-bulk-form align-items-end d-flex flex-wrap gap-2 mb-3" method="POST" action="{{ route('admin.orders.bulk-status') }}">
            @csrf
            <div>
                <label class="form-label mb-1" for="bulk-order-status">Change selected orders to</label>
                <select class="form-select form-select-sm" id="bulk-order-status" name="status" required>
                    <option value="" selected disabled>Choose status</option>
                    @foreach ($statusTransitions['pending'] as $status)
                        <option value="{{ $status }}">{{ __('store.status_'.$status) }}</option>
                    @endforeach
                </select>
            </div>
            <button class="btn btn-sm btn-accent" type="submit">Update selected</button>
            @if ($errors->has('status') || $errors->has('ids'))
                <span class="text-danger small">{{ $errors->first('status') ?: $errors->first('ids') }}</span>
            @endif
        </form>
    @endif
    <div class="panel orders-list-card overflow-hidden">
        <div class="table-responsive">
            <table class="table orders-table mb-0">
                <thead><tr>@if ($showBulkActions)<th><input class="form-check-input" id="select-all-orders" type="checkbox" aria-label="Select all orders on this page"></th>@endif<th>Order</th><th>Customer</th><th>Items</th><th>Total</th><th>Proof</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                @forelse ($orders as $order)
                    @php
                        $buyerTimezone = $order->buyerTimezone();
                        $orderCreatedAt = $order->created_at->copy()->setTimezone($buyerTimezone);
                        $timezoneAbbreviation = $order->buyerTimezoneAbbreviation($order->created_at);
                        $buyerCountryCode = $order->buyerCountryCode();
                        $proofExtension = strtolower(pathinfo($order->payment_proof_path ?? '', PATHINFO_EXTENSION));
                        $proofKind = in_array($proofExtension, ['jpg', 'jpeg', 'png', 'webp'], true) ? 'image' : 'document';
                    @endphp
                    <tr
                        class="order-row"
                        style="--row-index: {{ $loop->index }}"
                        role="link"
                        tabindex="0"
                        aria-label="Open order #{{ $order->id }}"
                        data-order-url="{{ route('admin.orders.show', $order) }}"
                        onclick="if (!event.target.closest('a, button, form, input, select, textarea')) window.location.href = this.dataset.orderUrl;"
                        onkeydown="if (event.key === 'Enter' && !event.target.closest('a, button, form, input, select, textarea')) window.location.href = this.dataset.orderUrl;"
                    >
                        @if ($showBulkActions)
                            <td><input class="form-check-input order-selection" form="bulk-orders-form" type="checkbox" name="ids[]" value="{{ $order->id }}" aria-label="Select order #{{ $order->id }}"></td>
                        @endif
                        <td>
                            <span class="order-number">#{{ $order->id }}</span><br>
                            <small class="order-secondary">
                                @if ($buyerCountryCode === 'ID')
                                    <svg class="order-timezone-flag" viewBox="0 0 3 2" role="img" aria-label="Flag of Indonesia">
                                        <rect width="3" height="1" fill="#ce1126" />
                                        <rect y="1" width="3" height="1" fill="#fff" />
                                    </svg>
                                @elseif ($buyerCountryCode === 'MY')
                                    <svg class="order-timezone-flag" viewBox="0 0 28 20" role="img" aria-label="Flag of Malaysia">
                                        <rect width="28" height="20" fill="#fff" />
                                        <path fill="#cc0001" d="M0 0h28v1.429H0zM0 2.857h28v1.429H0zM0 5.714h28v1.429H0zM0 8.571h28V10H0zM0 11.429h28v1.428H0zM0 14.286h28v1.428H0zM0 17.143h28v1.428H0z" />
                                        <rect width="14" height="10" fill="#010066" />
                                        <path fill="#ffcc00" d="M5.2 2.4a3.1 3.1 0 1 0 3.8 5.1A3.9 3.9 0 1 1 5.2 2.4Z" />
                                        <polygon fill="#ffcc00" points="9,1.9 9.5,2.81 10.35,2.21 10.4,3.24 11.42,3.07 11.03,4.02 12.02,4.31 11.25,5 12.02,5.69 11.03,5.98 11.42,6.93 10.4,6.76 10.35,7.79 9.5,7.19 9,8.1 8.5,7.19 7.65,7.79 7.6,6.76 6.58,6.93 6.97,5.98 5.98,5.69 6.75,5 5.98,4.31 6.97,4.02 6.58,3.07 7.6,3.24 7.65,2.21 8.5,2.81" />
                                    </svg>
                                @endif
                                <time datetime="{{ $orderCreatedAt->toIso8601String() }}" title="{{ $orderCreatedAt->format('M j, Y H:i') }} {{ $timezoneAbbreviation }}">
                                    {{ $orderCreatedAt->format('M j, Y H:i') }} {{ $timezoneAbbreviation }}
                                </time>
                            </small>
                        </td>
                        <td><span class="order-customer">{{ $order->user?->name ?? 'Guest customer' }}</span><br><small class="order-secondary">{{ $order->contact_email ?? $order->user?->email }}</small></td>
                        <td>{{ $order->items_count }}</td>
                        <td><span class="order-total">Rp {{ number_format((float) $order->total, 0, ',', '.') }}</span></td>
                        <td>
                            @if ($order->payment_proof_path)
                                <button
                                    class="btn btn-sm btn-outline-secondary order-proof-link admin-icon-button"
                                    type="button"
                                    data-proof-open
                                    data-proof-kind="{{ $proofKind }}"
                                    data-proof-url="{{ route('admin.orders.payment-proof', $order) }}"
                                    data-proof-title="Payment proof for order #{{ $order->id }}"
                                    data-proof-alt="Payment proof for order #{{ $order->id }}"
                                    aria-haspopup="dialog"
                                    aria-label="Open proof for order #{{ $order->id }}"
                                    title="Open proof"
                                >
                                    <x-admin-icon name="eye" />
                                    <span>Open proof</span>
                                </button>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td>
                            <span class="order-status-pill order-status-{{ $order->status }}">{{ __('store.status_'.$order->status) }}</span>
                            @if ($statusTransitions[$order->status] ?? [])
                                <div class="d-grid gap-1">
                                    @if ($order->status === 'payment_confirmed' && in_array('completed', $statusTransitions[$order->status], true))
                                        <form method="POST" action="{{ route('admin.orders.status', $order) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="completed">
                                            <input type="hidden" name="return_to" value="index">
                                            <button class="btn btn-sm btn-success text-nowrap" type="submit" aria-label="Mark order #{{ $order->id }} completed">Mark completed</button>
                                        </form>
                                    @endif
                                    @if ($order->status === 'payment_submitted')
                                        <form method="POST" action="{{ route('admin.orders.status', $order) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="payment_confirmed">
                                            <input type="hidden" name="return_to" value="index">
                                            <button class="btn btn-sm btn-accent text-nowrap" type="submit">{{ __('store.accept_order') }}</button>
                                        </form>
                                    @endif
                                    @php($availableTransitions = array_values(array_diff($statusTransitions[$order->status], ['payment_confirmed', 'completed'])))
                                    @if ($availableTransitions !== [])
                                        <form class="order-status-form d-flex gap-1" method="POST" action="{{ route('admin.orders.status', $order) }}" onsubmit="return this.elements.status.value !== 'cancelled' || confirm('Cancel order and return its stock?')">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="return_to" value="cancelled">
                                            <label class="visually-hidden" for="status-{{ $order->id }}">Status for order #{{ $order->id }}</label>
                                            <select class="form-select form-select-sm" id="status-{{ $order->id }}" name="status" required>
                                                <option value="" selected disabled>{{ __('store.status_'.$order->status) }}</option>
                                                @foreach ($availableTransitions as $nextStatus)
                                                    <option value="{{ $nextStatus }}">{{ __('store.status_'.$nextStatus) }}</option>
                                                @endforeach
                                            </select>
                                            <button class="btn btn-sm btn-outline-secondary" type="submit">Save</button>
                                        </form>
                                    @endif
                                </div>
                            @endif
                        </td>
                        <td class="text-end">
                            <a
                                class="btn btn-sm btn-outline-secondary admin-icon-button"
                                href="{{ route('admin.orders.show', $order) }}"
                                aria-label="View order #{{ $order->id }}"
                                title="View order"
                            >
                                <x-admin-icon name="eye" />
                                <span>View</span>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr><td class="py-5 text-center text-muted" colspan="{{ $showBulkActions ? 8 : 7 }}">No orders yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($orders->hasPages())
            <div class="border-top p-3">{{ $orders->links('pagination::bootstrap-5') }}</div>
        @endif
    </div>
    @if ($showBulkActions)
        <script>
            document.getElementById('select-all-orders')?.addEventListener('change', function () {
                document.querySelectorAll('.order-selection').forEach((checkbox) => {
                    checkbox.checked = this.checked;
                });
            });
        </script>
    @endif
    @include('admin.orders._proof-dialog')
@endsection
