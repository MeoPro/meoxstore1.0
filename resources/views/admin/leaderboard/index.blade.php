@extends('admin.layout')

@section('title', 'Leaderboard')

@section('content')
    <style>
        .leaderboard-reward-search { margin-bottom: 16px; max-width: 640px; }
        .leaderboard-reward-fields { align-items: end; display: grid; gap: 12px; grid-template-columns: minmax(120px, .65fr) minmax(0, 3fr) minmax(190px, 1.15fr); }
        .leaderboard-reward-fields .form-label,
        .leaderboard-reward-search .form-label { color: #344054; font-size: 12px; font-weight: 650; margin-bottom: 7px; }
        .leaderboard-reward-table { margin-top: 20px; }
        .leaderboard-reward-table thead th { background: #f8fafc; color: #64748b; font-size: 11px; letter-spacing: .04em; text-transform: uppercase; }
        @media (max-width: 767.98px) {
            .leaderboard-reward-fields { grid-template-columns: minmax(0, 1fr); }
            .leaderboard-reward-search { max-width: none; }
        }
    </style>
    <div class="page-heading">
        <div>
            <h1>Leaderboard</h1>
            <p data-admin-ajax-summary="leaderboard-period">
                @if ($mode === 'monthly')
                    Monthly ranking for {{ $periodStart->format('F Y') }} (WITA).
                @else
                    All-time ranking of eligible storefront customers.
                @endif
            </p>
        </div>
        <span class="badge text-bg-light border" data-admin-ajax-summary="leaderboard-total">{{ number_format($leaderboard->total()) }} customers</span>
    </div>

    @if (session('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif

    <section class="panel p-3 mb-3">
        <form class="row g-2 align-items-end" method="GET" action="{{ route('admin.leaderboard.index') }}" data-admin-ajax-filter="leaderboard">
            <div class="col-12 col-md-2">
                <label class="form-label" for="leaderboard-mode">Period</label>
                <select class="form-select" id="leaderboard-mode" name="mode">
                    <option value="monthly" @selected($mode === 'monthly')>Monthly</option>
                    <option value="all_time" @selected($mode === 'all_time')>All Time</option>
                </select>
            </div>
            @if ($mode === 'monthly')
                <div class="col-6 col-md-2">
                    <label class="form-label" for="leaderboard-month">Month</label>
                    <select class="form-select" id="leaderboard-month" name="month">
                        @foreach (range(1, 12) as $month)
                            <option value="{{ $month }}" @selected((int) $filters['month'] === $month)>{{ \Carbon\Carbon::create()->month($month)->format('F') }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label" for="leaderboard-year">Year</label>
                    <input class="form-control" id="leaderboard-year" name="year" type="number" min="2000" max="2100" value="{{ $filters['year'] }}" required>
                </div>
            @endif
            <div class="col-12 col-md-2">
                <label class="form-label" for="leaderboard-search">Search customer</label>
                <input class="form-control" id="leaderboard-search" name="search" value="{{ $filters['search'] }}" placeholder="Name, username, email">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label" for="leaderboard-sort">Sort</label>
                <select class="form-select" id="leaderboard-sort" name="sort">
                    <option value="rank" @selected($filters['sort'] === 'rank')>Official rank</option>
                    <option value="transactions" @selected($filters['sort'] === 'transactions')>Transactions</option>
                    <option value="spending" @selected($filters['sort'] === 'spending')>Spending</option>
                    <option value="name" @selected($filters['sort'] === 'name')>Name</option>
                </select>
            </div>
            <div class="col-6 col-md-1">
                <label class="form-label" for="leaderboard-direction">Order</label>
                <select class="form-select" id="leaderboard-direction" name="direction">
                    <option value="desc" @selected($filters['direction'] === 'desc')>Desc</option>
                    <option value="asc" @selected($filters['direction'] === 'asc')>Asc</option>
                </select>
            </div>
            <div class="col-12 col-md-1">
                <button class="btn btn-accent w-100" type="submit">Apply</button>
            </div>
        </form>
    </section>

    <div data-admin-ajax-results="leaderboard">
    <section class="panel overflow-hidden mb-4">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Rank</th><th>Customer</th><th class="text-end">Transactions</th><th class="text-end">Total spending</th></tr></thead>
                <tbody>
                    @forelse ($leaderboard as $customer)
                        <tr>
                            <td><strong>#{{ number_format((int) $customer->ranking_position) }}</strong></td>
                            <td>
                                <a class="fw-semibold text-decoration-none" href="{{ route('admin.users.show', $customer->id) }}">{{ $customer->name }}</a>
                                <div class="small text-muted">{{ $customer->username ? '@'.$customer->username.' · ' : '' }}{{ $customer->email }}</div>
                            </td>
                            <td class="text-end">{{ number_format((int) $customer->total_transactions) }}</td>
                            <td class="text-end text-nowrap">Rp {{ number_format((float) $customer->total_spending, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-5 text-center text-muted">No eligible purchases in this period.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($leaderboard->hasPages())
            <div class="border-top p-3">{{ $leaderboard->links('pagination::bootstrap-5') }}</div>
        @endif
    </section>

    @if ($mode === 'monthly')
        <section class="panel p-4 mb-4">
            <div class="d-flex flex-wrap gap-3 justify-content-between align-items-start mb-3">
                <div>
                    <h2 class="h5 mb-1">Monthly reward configuration</h2>
                    <p class="small text-muted mb-0">Select existing active catalog products. One reward is allowed per rank and month.</p>
                </div>
                <form method="POST" action="{{ route('admin.leaderboard.rewards.generate-history') }}">
                    @csrf
                    <input type="hidden" name="month" value="{{ $periodStart->month }}">
                    <input type="hidden" name="year" value="{{ $periodStart->year }}">
                    <button class="btn btn-outline-secondary" type="submit">Generate reward history</button>
                </form>
            </div>

            <form class="mb-3" method="POST" action="{{ route('admin.leaderboard.rewards.store') }}">
                @csrf
                @method('PUT')
                <input type="hidden" name="month" value="{{ $periodStart->month }}">
                <input type="hidden" name="year" value="{{ $periodStart->year }}">
                <div class="leaderboard-reward-search">
                    <label class="form-label" for="reward-product-search">Search active products</label>
                    <input class="form-control" id="reward-product-search" type="search" placeholder="Type a product name" data-product-search>
                </div>
                <div class="leaderboard-reward-fields">
                    <div>
                        <label class="form-label" for="reward-rank">Rank</label>
                        <input class="form-control" id="reward-rank" name="rank" type="number" min="1" max="1000" value="{{ old('rank', 1) }}" required>
                    </div>
                    <div>
                        <label class="form-label" for="reward-product">Active product</label>
                        <select class="form-select" id="reward-product" name="product_id" required>
                            <option value="">Choose an active product</option>
                            @foreach ($products as $product)
                                <option value="{{ $product->id }}" data-product-name="{{ mb_strtolower($product->name) }}" @selected((string) old('product_id') === (string) $product->id)>{{ $product->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <button class="btn btn-accent w-100" type="submit">Save reward for rank</button>
                    </div>
                </div>
            </form>
            @error('rank')<div class="small text-danger mb-2">{{ $message }}</div>@enderror
            @error('product_id')<div class="small text-danger mb-2">{{ $message }}</div>@enderror

            <div class="table-responsive">
                <table class="table align-middle leaderboard-reward-table mb-0">
                    <thead><tr><th>Rank</th><th>Configured product</th><th class="text-end">Action</th></tr></thead>
                    <tbody>
                        @forelse ($rewards as $reward)
                            <tr>
                                <td>#{{ $reward->rank }}</td>
                                <td>{{ $reward->product->name }}</td>
                                <td class="text-end">
                                    <form method="POST" action="{{ route('admin.leaderboard.rewards.destroy', $reward) }}" onsubmit="return confirm('Remove this reward configuration? Existing history will be preserved.')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Remove</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="py-3 text-center text-muted">No rewards configured for this month.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="panel overflow-hidden">
            <div class="p-4 pb-2">
                <h2 class="h5 mb-1">Reward history</h2>
                <p class="small text-muted mb-0">History snapshots are not changed when reward configuration is edited later.</p>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Period</th><th>Winner</th><th>Rank</th><th>Reward</th><th>Awarded date</th><th>Status</th><th>Update status</th></tr></thead>
                    <tbody>
                        @forelse ($history as $award)
                            <tr>
                                <td>{{ \Carbon\Carbon::parse($award->period_start)->format('F Y') }}</td>
                                <td>{{ $award->winner_name }} <span class="small text-muted">{{ $award->winner_username ? '@'.$award->winner_username : '' }}</span></td>
                                <td>#{{ $award->rank }}</td>
                                <td>{{ $award->product_name }}</td>
                                <td class="text-nowrap">{{ $award->awarded_at?->format('M j, Y H:i') ?? '—' }}</td>
                                <td><span class="badge text-bg-light border">{{ ucfirst($award->status) }}</span></td>
                                <td>
                                    <form class="d-flex gap-2" method="POST" action="{{ route('admin.leaderboard.history.status', $award) }}">
                                        @csrf
                                        @method('PATCH')
                                        <label class="visually-hidden" for="award-status-{{ $award->id }}">Status for reward at rank {{ $award->rank }}</label>
                                        <select class="form-select form-select-sm" id="award-status-{{ $award->id }}" name="status">
                                            @foreach (['pending', 'awarded', 'claimed', 'cancelled'] as $status)
                                                <option value="{{ $status }}" @selected($award->status === $status)>{{ ucfirst($status) }}</option>
                                            @endforeach
                                        </select>
                                        <button class="btn btn-sm btn-outline-secondary" type="submit">Save</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="py-3 text-center text-muted">No reward history generated for this month.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endif
    </div>
    <script>
        (() => {
            document.addEventListener('input', (event) => {
                const search = event.target;
                if (!(search instanceof HTMLInputElement) || !search.matches('[data-product-search]')) {
                    return;
                }

                const productSelect = document.getElementById('reward-product');
                if (!productSelect) {
                    return;
                }

                const query = search.value.trim().toLocaleLowerCase();
                [...productSelect.options].forEach((option) => {
                    if (option.value === '') {
                        option.hidden = false;
                        return;
                    }

                    option.hidden = !option.dataset.productName.includes(query);
                });

                if (productSelect.selectedOptions[0]?.hidden) {
                    productSelect.value = '';
                }
            });
        })();
    </script>
@endsection
