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
        .orders-heading p { color: #788493; margin: 7px 0 0; }
        .orders-eyebrow { color: #68817f; font-size: 10px; font-weight: 750; letter-spacing: .13em; text-transform: uppercase; }
        .orders-count-card { align-items: flex-end; background: linear-gradient(140deg, #fff, #f3f8f7); border: 1px solid #e1ebe9; border-radius: 14px; display: flex; flex-direction: column; min-width: 130px; padding: 11px 16px; }
        .orders-count-card span { color: #73817f; font-size: 10px; font-weight: 650; }
        .orders-count-card strong { color: #1a3b3e; font-size: 24px; line-height: 1.2; }
        .orders-bulk-form { background: #fff; border: 1px solid #e8ecef; border-radius: 12px; padding: 12px; }
        .orders-list-card { border-color: #e8ecef; border-radius: 16px; }
        .orders-table { border-collapse: separate; border-spacing: 0; min-width: 900px; }
        .orders-table thead th { background: #f7f9fa; border-bottom: 1px solid #e8ecef; color: #718078; font-size: 10px; font-weight: 750; letter-spacing: .08em; padding: 14px 16px; text-transform: uppercase; white-space: nowrap; }
        .orders-table tbody td { border-color: #edf0f2; padding: 15px 16px; vertical-align: middle; }
        .order-row { animation: order-row-enter .34s cubic-bezier(.2,.7,.2,1) both; animation-delay: calc(var(--row-index, 0) * 22ms); cursor: pointer; }
        .order-row:focus { outline: 2px solid #80a5a2; outline-offset: -2px; }
        .order-row td { transition: background-color .18s ease; }
        .order-row:hover td { background: #f8fbfa; }
        .order-number { color: #263d3d; font-weight: 750; }
        .order-secondary { color: #87918f; display: inline-block; font-size: 11px; margin-top: 4px; }
        .order-customer { color: #263d3d; font-weight: 650; }
        .order-total { color: #1a3b3e; font-weight: 750; white-space: nowrap; }
        .order-proof-link { border-radius: 8px; font-size: 11px; font-weight: 650; padding: 6px 9px; }
        .order-status-pill { background: #eff3f2; border: 1px solid #e4e9e7; border-radius: 999px; color: #526461; display: inline-flex; font-size: 10px; font-weight: 750; margin-bottom: 7px; padding: 5px 9px; white-space: nowrap; }
        .order-status-payment_submitted { background: #fff6e8; border-color: #f4e3c3; color: #91621b; }
        .order-status-payment_confirmed { background: #eaf5ff; border-color: #d7eafb; color: #2a6694; }
        .order-status-completed { background: #eaf7f0; border-color: #d8eee2; color: #28714d; }
        .order-status-cancelled { background: #fff0ef; border-color: #f5ddda; color: #a64c43; }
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
                    @foreach (['payment_confirmed', 'completed', 'cancelled'] as $status)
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
                <thead><tr>@if ($showBulkActions)<th><input class="form-check-input" id="select-all-orders" type="checkbox" aria-label="Select all orders on this page"></th>@endif<th>Order</th><th>Customer</th><th>Items</th><th>Total</th><th>Proof</th><th>Status</th></tr></thead>
                <tbody>
                @forelse ($orders as $order)
                    @php
                        $buyerTimezone = $order->buyerTimezone();
                        $orderCreatedAt = $order->created_at->copy()->setTimezone($buyerTimezone);
                        $timezoneAbbreviation = $order->buyerTimezoneAbbreviation($order->created_at);
                        $countryFlag = match ($order->buyerCountryCode()) {
                            'ID' => ['flag' => '🇮🇩', 'name' => 'Indonesia'],
                            'MY' => ['flag' => '🇲🇾', 'name' => 'Malaysia'],
                            default => null,
                        };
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
                                @if ($countryFlag)
                                    <span class="order-timezone-flag" role="img" aria-label="{{ $countryFlag['name'] }}" title="{{ $countryFlag['name'] }}">{{ $countryFlag['flag'] }}</span>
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
                                <a class="btn btn-sm btn-outline-secondary order-proof-link" href="{{ route('admin.orders.payment-proof', $order) }}" target="_blank" rel="noopener noreferrer">Open proof</a>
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
                                            <input type="hidden" name="return_to" value="queue">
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
                    </tr>
                @empty
                    <tr><td class="py-5 text-center text-muted" colspan="{{ $showBulkActions ? 7 : 6 }}">No orders yet.</td></tr>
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
@endsection
