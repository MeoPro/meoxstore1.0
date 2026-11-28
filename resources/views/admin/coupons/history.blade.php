@extends('admin.layout')

@section('title', 'Coupon usage history')

@section('content')
    <div class="page-heading">
        <div>
            <h1>Coupon usage history</h1>
            <p class="mb-0 text-muted">{{ $coupon->code }}</p>
        </div>
        <a class="btn btn-outline-secondary" href="{{ route('admin.coupons.index') }}">Back to coupons</a>
    </div>

    <div class="d-flex flex-wrap gap-3 mb-3">
        <div class="panel px-3 py-2"><strong>{{ $coupon->redeemed_uses }}</strong> used</div>
        <div class="panel px-3 py-2"><strong>{{ $coupon->reserved_uses }}</strong> reserved</div>
        <div class="panel px-3 py-2"><strong>{{ $orders->total() }}</strong> order records</div>
    </div>

    <div class="panel overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Buyer</th>
                        <th>Order status</th>
                        <th>Coupon status</th>
                        <th>Discount</th>
                        <th>Used at</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr>
                            <td>
                                <a href="{{ route('admin.orders.show', $order) }}">#{{ $order->public_number ?: $order->id }}</a>
                            </td>
                            <td>
                                {{ $order->user?->name ?? $order->contact_email ?? $order->contact_phone ?? 'Guest' }}
                                @if ($order->contact_email && $order->user?->name)
                                    <span class="d-block small text-muted">{{ $order->contact_email }}</span>
                                @endif
                            </td>
                            <td>{{ ucfirst(str_replace('_', ' ', $order->status)) }}</td>
                            <td>{{ ucfirst($order->coupon_usage_status ?? 'unknown') }}</td>
                            <td>Rp {{ number_format((float) $order->coupon_discount_amount, 0, ',', '.') }}</td>
                            <td>{{ $order->created_at->format('Y-m-d H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td class="py-5 text-center text-muted" colspan="6">No orders have used this coupon yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($orders->hasPages())
            <div class="border-top p-3">{{ $orders->links('pagination::bootstrap-5') }}</div>
        @endif
    </div>
@endsection
