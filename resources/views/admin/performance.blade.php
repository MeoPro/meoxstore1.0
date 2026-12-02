@extends('admin.layout')

@section('title', 'Performance')

@section('content')
    <div class="page-heading">
        <div>
            <h1>Performance</h1>
            <p>Sales and best-selling products for {{ $monthLabel }}.</p>
        </div>
        <span class="performance-period">
            <x-admin-icon name="calendar" />
            {{ $monthLabel }}
        </span>
    </div>

    <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-3 g-3 mb-4">
        <div class="col">
            <section class="performance-stat-card gradient-primary">
                <div>
                    <p class="performance-stat-label">Penjualan terbayar</p>
                    <strong>Rp {{ number_format($salesRevenue, 0, ',', '.') }}</strong>
                    <span>Total pemasukan bulan ini</span>
                </div>
                <span class="performance-stat-icon"><x-admin-icon name="sales" /></span>
            </section>
        </div>
        <div class="col">
            <section class="performance-stat-card gradient-success">
                <div>
                    <p class="performance-stat-label">Profit bulan ini</p>
                    <strong>Rp {{ number_format($monthlyProfit, 0, ',', '.') }}</strong>
                    <span>Penjualan terbayar dikurangi pengeluaran</span>
                </div>
                <span class="performance-stat-icon"><x-admin-icon name="average" /></span>
            </section>
        </div>
        <div class="col">
            <section class="performance-stat-card gradient-success">
                <div>
                    <p class="performance-stat-label">Paid orders</p>
                    <strong>{{ number_format($paidOrderCount) }}</strong>
                    <span>Confirmed and completed orders</span>
                </div>
                <span class="performance-stat-icon"><x-admin-icon name="orders" /></span>
            </section>
        </div>
        <div class="col">
            <section class="performance-stat-card gradient-ocean">
                <div>
                    <p class="performance-stat-label">Average order value</p>
                    <strong>Rp {{ number_format($averageOrderValue, 0, ',', '.') }}</strong>
                    <span>Average per paid order</span>
                </div>
                <span class="performance-stat-icon"><x-admin-icon name="average" /></span>
            </section>
        </div>
        <div class="col">
            <section class="performance-stat-card gradient-sunset">
                <div>
                    <p class="performance-stat-label">Omset harian</p>
                    <strong>Rp {{ number_format($todayIncome, 0, ',', '.') }}</strong>
                    <span>Pemasukan dari order terbayar hari ini</span>
                </div>
                <span class="performance-stat-icon"><x-admin-icon name="sales" /></span>
            </section>
        </div>
        <div class="col">
            <section class="performance-stat-card gradient-danger">
                <div>
                    <p class="performance-stat-label">Pengeluaran bulan ini</p>
                    <strong>Rp {{ number_format($monthlyExpenses, 0, ',', '.') }}</strong>
                    <span>Pengeluaran tercatat bulan ini</span>
                </div>
                <span class="performance-stat-icon"><x-admin-icon name="expenses" /></span>
            </section>
        </div>
    </div>

    <section class="panel performance-products">
        <div class="performance-panel-heading">
            <div>
                <h2>Best-selling products</h2>
                <p>Ranked by units sold from payments confirmed in {{ $monthLabel }}.</p>
            </div>
            <span class="performance-count">{{ $topProducts->count() }} products</span>
        </div>

        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Rank</th>
                        <th scope="col">Product</th>
                        <th class="text-end" scope="col">Units sold</th>
                        <th class="text-end" scope="col">Sales</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($topProducts as $product)
                        @php($unitsSold = (int) $product->units_sold)
                        @php($rankWidth = $topProductUnits > 0 ? ($unitsSold / $topProductUnits) * 100 : 0)
                        <tr>
                            <td><span class="performance-rank">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span></td>
                            <td>
                                <div class="performance-product">
                                    @if ($product->product?->image)
                                        <img class="product-thumb" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($product->product->image) }}" alt="">
                                    @else
                                        <span class="product-thumb performance-product-placeholder">{{ mb_strtoupper(mb_substr($product->product_name, 0, 1)) }}</span>
                                    @endif
                                    <div class="performance-product-copy">
                                        <strong>{{ $product->product_name }}</strong>
                                        <div class="performance-bar" aria-hidden="true">
                                            <span style="width: {{ number_format($rankWidth, 2, '.', '') }}%"></span>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="text-end fw-semibold">{{ number_format($unitsSold) }}</td>
                            <td class="text-end fw-semibold">Rp {{ number_format((float) $product->product_revenue, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td class="text-center py-5" colspan="4">
                                <div class="performance-empty-state">
                                    <x-admin-icon name="sales" />
                                    <strong>No paid sales yet</strong>
                                    <span>Product performance will appear here after a payment is confirmed.</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel performance-products mt-4" data-performance-transaction-history>
        <div class="performance-panel-heading">
            <div>
                <h2>Riwayat transaksi</h2>
                <p>Pemasukan order dan pengeluaran tercatat bulan ini, termasuk transaksi kasir.</p>
            </div>
            <span class="performance-count">{{ number_format($transactions->total()) }} transaksi</span>
        </div>

        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Tanggal</th>
                        <th scope="col">Detail transaksi</th>
                        <th scope="col">Jenis</th>
                        <th class="text-end" scope="col">Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($transactions as $transaction)
                        <tr>
                            <td class="text-nowrap">{{ $transaction->occurred_at->locale(app()->getLocale())->translatedFormat('d M Y, H:i') }}</td>
                            <td>
                                @if ($transaction->entry_type === 'income')
                                    <a
                                        class="fw-semibold text-decoration-none"
                                        href="{{ $transaction->origin === 'cashier' ? route('admin.cashier.history').'#cashier-order-'.$transaction->entry_id : route('admin.orders.show', $transaction->entry_id) }}"
                                    >Pesanan #{{ $transaction->public_number }}</a>
                                    <span class="d-block text-muted small">{{ $transaction->origin === 'cashier' ? 'Kasir' : 'Storefront' }}</span>
                                @else
                                    <strong>{{ $transaction->description }}</strong>
                                @endif
                            </td>
                            <td>
                                @if ($transaction->entry_type === 'income')
                                    <span class="badge rounded-pill bg-success">Pemasukan</span>
                                @else
                                    <span class="badge rounded-pill bg-danger">Pengeluaran</span>
                                @endif
                            </td>
                            <td class="text-end fw-semibold text-nowrap {{ $transaction->entry_type === 'income' ? 'text-success' : 'text-danger' }}">
                                {{ $transaction->entry_type === 'income' ? '+' : '-' }} Rp {{ number_format(abs((float) $transaction->amount), 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="text-center py-5" colspan="4">
                                <div class="performance-empty-state">
                                    <x-admin-icon name="sales" />
                                    <strong>Belum ada transaksi bulan ini</strong>
                                    <span>Order terbayar dan pengeluaran akan muncul di sini.</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($transactions->hasPages())
            <div class="border-top p-3">{{ $transactions->links('pagination::bootstrap-5') }}</div>
        @endif
    </section>
@endsection
