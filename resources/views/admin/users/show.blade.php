@extends('admin.layout')

@section('title', 'User details')

@section('content')
    <div class="page-heading">
        <div>
            <a class="small text-decoration-none" href="{{ route('admin.users.index') }}">← Users</a>
            <h1 class="mt-2 mb-1">{{ $user->name }}</h1>
            <p class="mb-0">Customer account #{{ $user->id }} · {{ $user->email }}</p>
        </div>
        <span class="badge {{ $user->status === 'active' ? 'text-bg-success' : 'text-bg-secondary' }}">{{ ucfirst($user->status) }}</span>
    </div>

    @if (session('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif

    <div class="row g-3 mb-3">
        <div class="col-md-6 col-xl-3">
            <section class="panel p-3 h-100">
                <div class="small text-muted">Total transactions</div>
                <strong class="fs-4">{{ number_format((int) $allTimeTotals->total_transactions) }}</strong>
                <div class="small text-muted">This month: {{ number_format((int) $monthlyTotals->total_transactions) }}</div>
            </section>
        </div>
        <div class="col-md-6 col-xl-3">
            <section class="panel p-3 h-100">
                <div class="small text-muted">Total spending</div>
                <strong class="fs-4">Rp {{ number_format((float) $allTimeTotals->total_spending, 0, ',', '.') }}</strong>
                <div class="small text-muted">This month: Rp {{ number_format((float) $monthlyTotals->total_spending, 0, ',', '.') }}</div>
            </section>
        </div>
        <div class="col-md-6 col-xl-3">
            <section class="panel p-3 h-100">
                <div class="small text-muted">Products purchased</div>
                <strong class="fs-4">{{ number_format((int) $productTotals->distinct_products) }}</strong>
                <div class="small text-muted">{{ number_format((int) $productTotals->total_units) }} total units</div>
            </section>
        </div>
        <div class="col-md-6 col-xl-3">
            <section class="panel p-3 h-100">
                <div class="small text-muted">Leaderboard positions</div>
                <strong class="fs-4">{{ $monthlyRank ? '#'.number_format($monthlyRank) : '—' }}</strong>
                <div class="small text-muted">All time: {{ $allTimeRank ? '#'.number_format($allTimeRank) : '—' }}</div>
            </section>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-lg-7">
            <section class="panel p-4 h-100">
                <h2 class="h5 mb-3">Account information</h2>
                <dl class="row mb-0">
                    <dt class="col-sm-4">Full name</dt><dd class="col-sm-8">{{ $user->name }}</dd>
                    <dt class="col-sm-4">Username</dt><dd class="col-sm-8">{{ $user->username ? '@'.$user->username : 'Not set' }}</dd>
                    <dt class="col-sm-4">Email</dt><dd class="col-sm-8">{{ $user->email }}</dd>
                    <dt class="col-sm-4">Phone</dt><dd class="col-sm-8">{{ $user->phone ?: '—' }}</dd>
                    <dt class="col-sm-4">Registered</dt><dd class="col-sm-8">{{ $user->created_at?->format('M j, Y H:i') ?? '—' }}</dd>
                    <dt class="col-sm-4">Account type</dt><dd class="col-sm-8">{{ $user->is_admin ? 'Administrator' : 'Customer' }}</dd>
                </dl>
                @if (blank($user->username))
                    <form class="border-top mt-3 pt-3" method="POST" action="{{ route('admin.users.username.update', $user) }}">
                        @csrf
                        @method('PATCH')
                        <label class="form-label" for="username">Set missing username</label>
                        <div class="d-flex gap-2">
                            <input class="form-control" id="username" name="username" maxlength="32" pattern="[A-Za-z0-9_-]+" required>
                            <button class="btn btn-accent text-nowrap" type="submit">Save username</button>
                        </div>
                        @error('username')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </form>
                @endif
            </section>
        </div>
        <div class="col-lg-5">
            <section class="panel p-4 h-100">
                <h2 class="h5 mb-3">Account status</h2>
                <p class="small text-muted">Suspended accounts cannot sign in. Existing transactions remain in the purchase history.</p>
                <form method="POST" action="{{ route('admin.users.status', $user) }}">
                    @csrf
                    @method('PATCH')
                    <label class="form-label" for="account-status">Status</label>
                    <div class="d-flex gap-2">
                        <select class="form-select" id="account-status" name="status" required>
                            <option value="active" @selected($user->status === 'active')>Active</option>
                            <option value="suspended" @selected($user->status === 'suspended')>Suspended</option>
                        </select>
                        <button class="btn btn-outline-secondary" type="submit">Update</button>
                    </div>
                    @error('status')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </form>
            </section>
        </div>
    </div>

    <section class="panel overflow-hidden mb-3">
        <div class="p-4 pb-2">
            <h2 class="h5 mb-1">Purchased products</h2>
            <p class="small text-muted mb-0">Only paid storefront orders are counted; units and order count are shown separately.</p>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Product</th><th class="text-end">Units bought</th><th class="text-end">Orders</th><th class="text-end">Item spending</th></tr></thead>
                <tbody>
                    @forelse ($purchasedProducts as $product)
                        <tr>
                            <td>{{ $product->display_name }}</td>
                            <td class="text-end">{{ number_format((int) $product->total_quantity) }}</td>
                            <td class="text-end">{{ number_format((int) $product->transaction_count) }}</td>
                            <td class="text-end text-nowrap">Rp {{ number_format((float) $product->total_spending, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-4 text-center text-muted">No paid product purchases yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($purchasedProducts->hasPages())
            <div class="border-top p-3">{{ $purchasedProducts->links('pagination::bootstrap-5') }}</div>
        @endif
    </section>

    <section class="panel overflow-hidden">
        <div class="p-4 pb-2">
            <h2 class="h5 mb-1">Purchase history</h2>
            <p class="small text-muted mb-0">All orders are listed, including unpaid and cancelled orders.</p>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Order</th><th>Date</th><th>Products</th><th class="text-end">Total</th><th>Payment</th><th>Order status</th></tr></thead>
                <tbody>
                    @forelse ($purchaseHistory as $order)
                        @php($isPaid = in_array($order->status, ['payment_confirmed', 'completed'], true))
                        <tr>
                            <td><a href="{{ route('admin.orders.show', $order) }}">#{{ $order->id }} · {{ $order->publicNumber() }}</a></td>
                            <td class="text-nowrap">{{ $order->created_at?->format('M j, Y H:i') ?? '—' }}</td>
                            <td>
                                @foreach ($order->items as $item)
                                    <div>{{ $item->product_name }} × {{ $item->quantity }} <span class="text-muted">(Rp {{ number_format((float) $item->unit_price, 0, ',', '.') }} each)</span></div>
                                @endforeach
                            </td>
                            <td class="text-end text-nowrap">Rp {{ number_format((float) $order->total, 0, ',', '.') }}</td>
                            <td>{{ $isPaid ? 'Paid' : ($order->status === 'cancelled' ? 'Cancelled' : 'Unpaid / pending') }}</td>
                            <td>{{ __('store.status_'.$order->status) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-4 text-center text-muted">No orders found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($purchaseHistory->hasPages())
            <div class="border-top p-3">{{ $purchaseHistory->links('pagination::bootstrap-5') }}</div>
        @endif
    </section>
@endsection
