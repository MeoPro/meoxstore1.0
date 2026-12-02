@extends('admin.layout')

@section('title', 'Users')

@section('content')
    <div class="page-heading">
        <div>
            <h1>Users</h1>
            <p>Registered accounts and their completed storefront purchase activity.</p>
        </div>
        <span class="badge text-bg-light border" data-admin-ajax-summary="users-total">{{ number_format($users->total()) }} users</span>
    </div>

    <section class="panel p-3 mb-3">
        <form class="row g-2 align-items-end" method="GET" action="{{ route('admin.users.index') }}" data-admin-ajax-filter="users">
            <div class="col-12 col-lg-3">
                <label class="form-label" for="user-search">Search</label>
                <input class="form-control" id="user-search" name="search" value="{{ $filters['search'] }}" placeholder="Name, username, or email">
            </div>
            <div class="col-6 col-lg-2">
                <label class="form-label" for="registered-from">Registered from</label>
                <input class="form-control" id="registered-from" name="registered_from" type="date" value="{{ $filters['registered_from'] }}">
            </div>
            <div class="col-6 col-lg-2">
                <label class="form-label" for="registered-to">Registered to</label>
                <input class="form-control" id="registered-to" name="registered_to" type="date" value="{{ $filters['registered_to'] }}">
            </div>
            <div class="col-6 col-lg-2">
                <label class="form-label" for="user-sort">Sort by</label>
                <select class="form-select" id="user-sort" name="sort">
                    <option value="registered" @selected($filters['sort'] === 'registered')>Registration date</option>
                    <option value="transactions" @selected($filters['sort'] === 'transactions')>Transactions</option>
                    <option value="spending" @selected($filters['sort'] === 'spending')>Total spending</option>
                    <option value="products" @selected($filters['sort'] === 'products')>Products bought</option>
                    <option value="name" @selected($filters['sort'] === 'name')>Name</option>
                </select>
            </div>
            <div class="col-6 col-lg-1">
                <label class="form-label" for="user-direction">Order</label>
                <select class="form-select" id="user-direction" name="direction">
                    <option value="desc" @selected($filters['direction'] === 'desc')>Desc</option>
                    <option value="asc" @selected($filters['direction'] === 'asc')>Asc</option>
                </select>
            </div>
            <div class="col-12 col-lg-2 d-flex gap-2">
                <button class="btn btn-accent flex-grow-1" type="submit">Apply</button>
                <a class="btn btn-light border" href="{{ route('admin.users.index') }}" data-admin-ajax-filter-link="users">Clear</a>
            </div>
        </form>
    </section>

    <section class="panel overflow-hidden" data-admin-ajax-results="users">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Email</th>
                        <th>Registered</th>
                        <th class="text-end">Transactions</th>
                        <th class="text-end">Spending</th>
                        <th class="text-end">Products</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td>
                                <strong>{{ $user->name }}</strong>
                                <div class="small text-muted">
                                    #{{ $user->id }} · {{ $user->username ? '@'.$user->username : 'No username' }}
                                </div>
                            </td>
                            <td>{{ $user->email }}</td>
                            <td>{{ $user->created_at?->format('M j, Y') ?? '—' }}</td>
                            <td class="text-end">{{ number_format((int) $user->total_transactions) }}</td>
                            <td class="text-end text-nowrap">Rp {{ number_format((float) $user->total_spending, 0, ',', '.') }}</td>
                            <td class="text-end">{{ number_format((int) $user->distinct_products) }}</td>
                            <td>
                                <span class="badge {{ $user->status === 'active' ? 'text-bg-success' : 'text-bg-secondary' }}">
                                    {{ ucfirst($user->status) }}
                                </span>
                            </td>
                            <td class="text-end">
                                <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.users.show', $user) }}">Details</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td class="py-5 text-center text-muted" colspan="8">No users match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($users->hasPages())
            <div class="border-top p-3">{{ $users->links('pagination::bootstrap-5') }}</div>
        @endif
    </section>
@endsection
