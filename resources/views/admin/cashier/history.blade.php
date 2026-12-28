@extends('admin.layout')

@section('title', 'Cashier history')

@section('content')
    <style>
        .cashier-history-table { min-width: 900px; }
        .cashier-history-toolbar { background: #f8fafc; border-bottom: 1px solid #edf1f6; }
        .cashier-history-pagination .pagination { align-items: center; flex-wrap: wrap; gap: 5px; margin: 0; }
        .cashier-history-pagination .page-link { align-items: center; border: 0; border-radius: 8px; color: #475569; display: inline-flex; font-size: 12px; height: 34px; justify-content: center; min-width: 34px; padding: 0 9px; }
        .cashier-history-pagination .page-item.active .page-link { background: #0f172a; color: #fff; }
        .cashier-history-pagination .page-item.disabled .page-link { color: #b1bac7; }

        @media (max-width: 767.98px) {
            .cashier-history-panel { padding: 14px !important; }
            .cashier-history-table { min-width: 0; }
            .cashier-history-table thead { display: none; }
            .cashier-history-table tbody { display: grid; gap: 12px; }
            .cashier-history-table tbody tr {
                background: #fff;
                border: 1px solid #e5e7eb;
                border-radius: 12px;
                display: grid;
                gap: 10px;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                padding: 14px;
            }
            .cashier-history-table tbody td {
                border: 0;
                min-width: 0;
                overflow-wrap: anywhere;
                padding: 0;
                text-align: left !important;
                white-space: normal !important;
            }
            .cashier-history-table tbody td::before {
                color: #64748b;
                content: attr(data-label);
                display: block;
                font-size: 10px;
                font-weight: 700;
                letter-spacing: .04em;
                margin-bottom: 5px;
                text-transform: uppercase;
            }
            .cashier-history-table tbody td:nth-child(2),
            .cashier-history-table tbody td:nth-child(4),
            .cashier-history-table tbody td:nth-child(5) { grid-column: 1 / -1; }
            .cashier-history-table tbody td:nth-child(2) > span { padding: 4px 0; }
            .cashier-history-table tbody td:nth-child(4) form { align-items: stretch; flex-wrap: wrap; }
            .cashier-history-table tbody td:nth-child(4) .input-group { flex: 1 1 180px; min-width: 0 !important; }
            .cashier-history-table tbody td:nth-child(5) form { display: flex; justify-content: flex-end; }
        }
    </style>

    <div class="page-heading">
        <div>
            <h1>Cashier history</h1>
            <p>Edit or remove the actual revenue amount without changing sold counts or reviews.</p>
        </div>
        <a class="btn btn-primary" href="{{ route('admin.cashier.index') }}">New cashier sale</a>
    </div>

    <section class="panel p-4 cashier-history-panel">
        <p class="small text-muted mb-3">Removing an entry hides it from this history and excludes its revenue from sales totals. The original order, product quantities sold, and five-star reviews remain saved.</p>

        <form class="cashier-history-toolbar rounded-3 p-3 mb-3" method="GET" action="{{ route('admin.cashier.history') }}">
            <div class="row g-2 align-items-end">
                <div class="col-12 col-lg-4">
                    <label class="form-label small mb-1" for="cashier-search">Search</label>
                    <input class="form-control" id="cashier-search" name="search" type="search" value="{{ $filters['search'] ?? '' }}" placeholder="Order or product name">
                </div>
                <div class="col-6 col-lg-2">
                    <label class="form-label small mb-1" for="cashier-date-from">From</label>
                    <input class="form-control" id="cashier-date-from" name="date_from" type="date" value="{{ $filters['date_from'] ?? '' }}">
                </div>
                <div class="col-6 col-lg-2">
                    <label class="form-label small mb-1" for="cashier-date-to">To</label>
                    <input class="form-control" id="cashier-date-to" name="date_to" type="date" value="{{ $filters['date_to'] ?? '' }}">
                </div>
                <div class="col-6 col-lg-2">
                    <label class="form-label small mb-1" for="cashier-sort">Sort</label>
                    <select class="form-select" id="cashier-sort" name="sort">
                        @foreach (['newest' => 'Newest', 'oldest' => 'Oldest', 'highest' => 'Highest revenue', 'lowest' => 'Lowest revenue'] as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['sort'] ?? 'newest') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-lg-2 d-flex gap-2">
                    <button class="btn btn-accent flex-grow-1" type="submit">Apply</button>
                    @if (array_filter($filters))
                        <a class="btn btn-outline-secondary" href="{{ route('admin.cashier.history') }}" aria-label="Reset filters">Reset</a>
                    @endif
                </div>
            </div>
        </form>

        @if ($orders->isEmpty())
            <p class="text-muted text-center py-4 mb-0">No cashier sales in this history.</p>
        @else
            <div class="table-responsive">
                <table class="table align-middle cashier-history-table">
                    <thead>
                        <tr>
                            <th scope="col">Order</th>
                            <th scope="col">Products</th>
                            <th class="text-end" scope="col">Original total</th>
                            <th scope="col">Actual revenue</th>
                            <th scope="col"><span class="visually-hidden">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($orders as $order)
                            <tr id="cashier-order-{{ $order->id }}" tabindex="-1">
                                <td class="text-nowrap" data-label="Order">
                                    <strong>#{{ $order->id }}</strong>
                                    <span class="d-block text-muted small">{{ $order->created_at->format('M j, Y H:i') }}</span>
                                </td>
                                <td data-label="Products">
                                    @foreach ($order->items as $item)
                                        <span class="d-block">
                                            <span class="text-muted fw-semibold me-1">{{ number_format($item->quantity) }} ×</span>
                                            <strong>{{ $item->product_name }}</strong>
                                            @if ($item->variant_name !== 'Default')
                                                <span class="text-muted"> — {{ $item->variant_name }}</span>
                                            @endif
                                        </span>
                                    @endforeach
                                </td>
                                <td class="text-end text-nowrap" data-label="Original total">Rp {{ number_format((float) $order->total, 0, '.', ',') }}</td>
                                <td data-label="Actual revenue">
                                    @php
                                        $actualRevenue = $order->cashier_actual_revenue;
                                        $formattedActualRevenue = $actualRevenue === null
                                            ? ''
                                            : rtrim(rtrim(number_format((float) $actualRevenue, 2, '.', ','), '0'), '.');
                                    @endphp
                                    <form class="d-flex gap-2" method="POST" action="{{ route('admin.cashier.revenue.update', $order) }}">
                                        @csrf
                                        @method('PATCH')
                                        <label class="visually-hidden" for="actual-revenue-{{ $order->id }}">Actual revenue for order {{ $order->id }}</label>
                                        <div class="input-group input-group-sm" style="min-width: 190px;">
                                            <span class="input-group-text">Rp</span>
                                            <input
                                                class="form-control"
                                                id="actual-revenue-{{ $order->id }}"
                                                name="actual_revenue"
                                                type="text"
                                                inputmode="decimal"
                                                pattern="(?:[0-9]+|[0-9]{1,3}(?:,[0-9]{3})+)(?:\.[0-9]{1,2})?"
                                                maxlength="16"
                                                value="{{ old('actual_revenue', $formattedActualRevenue) }}"
                                                required
                                            >
                                        </div>
                                        <button class="btn btn-sm btn-outline-primary" type="submit">Save</button>
                                    </form>
                                </td>
                                <td class="text-end" data-label="Actions">
                                    <form method="POST" action="{{ route('admin.cashier.destroy', $order) }}" onsubmit="return confirm('Remove this entry from cashier history? Its reviews and sold quantities will stay.');">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Remove</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-top px-3 py-2 d-flex align-items-center justify-content-between flex-wrap gap-2">
                <span class="small text-muted">{{ $orders->firstItem() }}–{{ $orders->lastItem() }} of {{ $orders->total() }}</span>
                <div class="cashier-history-pagination">{{ $orders->onEachSide(1)->links('pagination::bootstrap-5') }}</div>
            </div>
        @endif
    </section>
@endsection
