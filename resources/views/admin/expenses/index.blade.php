@extends('admin.layout')

@section('title', 'Expenses')

@section('content')
    <style>
        .expense-toolbar { background: #f8fafc; border-bottom: 1px solid #edf1f6; }
        .expense-table { border-collapse: separate; border-spacing: 0; }
        .expense-table thead th { background: #fff; border-bottom: 1px solid #edf1f6; color: #64748b; font-size: 10px; letter-spacing: .08em; padding: 13px 16px; text-transform: uppercase; white-space: nowrap; }
        .expense-table tbody td { border-color: #edf1f6; padding: 14px 16px; vertical-align: middle; }
        .expense-pagination .pagination { align-items: center; flex-wrap: wrap; gap: 5px; margin: 0; }
        .expense-pagination .page-link { align-items: center; border: 0; border-radius: 8px; color: #475569; display: inline-flex; font-size: 12px; height: 34px; justify-content: center; min-width: 34px; padding: 0 9px; }
        .expense-pagination .page-item.active .page-link { background: #0f172a; color: #fff; }
        .expense-pagination .page-item.disabled .page-link { color: #b1bac7; }
        .expense-page-nav { align-items: center; display: flex; gap: 6px; }
        .expense-page-nav .btn { border-radius: 8px; font-size: 12px; height: 34px; padding: 0 10px; }
        @media (max-width: 767.98px) {
            .expense-table thead { display: none; }
            .expense-table tbody { display: grid; gap: 10px; padding: 12px; }
            .expense-table tbody tr { border: 1px solid #edf1f6; border-radius: 12px; display: grid; gap: 8px; padding: 12px; }
            .expense-table tbody td { border: 0; padding: 0; }
        }
    </style>

    <div class="page-heading">
        <div>
            <h1>Expenses</h1>
            <p>Record business spending by quantity and unit price.</p>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif

    <section class="panel p-4 mb-4">
        <form method="POST" action="{{ route('admin.expenses.store') }}" class="row g-3 align-items-end">
            @csrf
            <div class="col-12 col-lg-5">
                <label class="form-label" for="expense-description">Description</label>
                <input class="form-control @error('description') is-invalid @enderror" id="expense-description" name="description" value="{{ old('description') }}" maxlength="255" required>
                @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-6 col-lg-2">
                <label class="form-label" for="expense-quantity">Quantity</label>
                <input class="form-control @error('quantity') is-invalid @enderror" id="expense-quantity" name="quantity" type="number" min="1" max="100000" step="1" value="{{ old('quantity', 1) }}" required>
                @error('quantity')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-6 col-lg-3">
                <label class="form-label" for="expense-unit-price">Unit price (IDR)</label>
                <input class="form-control @error('unit_price') is-invalid @enderror" id="expense-unit-price" name="unit_price" type="text" inputmode="decimal" value="{{ old('unit_price') }}" placeholder="10,000" pattern="[0-9][0-9,.]*" required data-expense-unit-price>
                @error('unit_price')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12 col-lg-2">
                <button class="btn btn-accent w-100" type="submit">Add expense</button>
            </div>
        </form>
    </section>

    <section class="panel overflow-hidden">
        <form class="expense-toolbar p-3" method="GET" action="{{ route('admin.expenses.index') }}">
            <div class="row g-2 align-items-end">
                <div class="col-12 col-lg-4">
                    <label class="form-label small mb-1" for="expense-search">Search</label>
                    <input class="form-control" id="expense-search" name="search" type="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search description">
                </div>
                <div class="col-6 col-lg-2">
                    <label class="form-label small mb-1" for="expense-date-from">From</label>
                    <input class="form-control" id="expense-date-from" name="date_from" type="date" value="{{ $filters['date_from'] ?? '' }}">
                </div>
                <div class="col-6 col-lg-2">
                    <label class="form-label small mb-1" for="expense-date-to">To</label>
                    <input class="form-control" id="expense-date-to" name="date_to" type="date" value="{{ $filters['date_to'] ?? '' }}">
                </div>
                <div class="col-6 col-lg-2">
                    <label class="form-label small mb-1" for="expense-sort">Sort</label>
                    <select class="form-select" id="expense-sort" name="sort">
                        @foreach (['newest' => 'Newest', 'oldest' => 'Oldest', 'highest' => 'Highest total', 'lowest' => 'Lowest total'] as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['sort'] ?? 'newest') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-lg-2 d-flex gap-2">
                    <button class="btn btn-accent flex-grow-1" type="submit">Apply</button>
                    @if (array_filter($filters))
                        <a class="btn btn-outline-secondary" href="{{ route('admin.expenses.index') }}" aria-label="Reset filters">Reset</a>
                    @endif
                </div>
            </div>
        </form>
        <div class="table-responsive">
            <table class="table expense-table align-middle mb-0">
                <thead>
                    <tr><th>Description</th><th>Quantity</th><th>Unit price</th><th>Total</th><th>Date</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse ($expenses as $expense)
                        <tr>
                            <td>{{ $expense->description }}</td>
                            <td>{{ number_format($expense->quantity) }}</td>
                            <td>Rp {{ number_format((float) $expense->unit_price, 0, ',', '.') }}</td>
                            <td class="fw-semibold">Rp {{ number_format($expense->quantity * (float) $expense->unit_price, 0, ',', '.') }}</td>
                            <td>{{ $expense->created_at->format('d/m/Y H:i') }}</td>
                            <td class="text-end">
                                <form method="POST" action="{{ route('admin.expenses.destroy', $expense) }}" onsubmit="return confirm('Delete this expense?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td class="py-5 text-center text-muted" colspan="6">No expenses recorded.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($expenses->hasPages())
            <div class="border-top px-3 py-2 d-flex align-items-center justify-content-between flex-wrap gap-2">
                <span class="small text-muted">{{ $expenses->firstItem() }}–{{ $expenses->lastItem() }} of {{ $expenses->total() }}</span>
                <div class="expense-page-nav">
                    @if ($expenses->previousPageUrl())
                        <a class="btn btn-outline-secondary" href="{{ $expenses->previousPageUrl() }}" rel="prev" aria-label="Previous expense page">
                            <span aria-hidden="true">&lsaquo;</span> Previous
                        </a>
                    @else
                        <button class="btn btn-outline-secondary" type="button" disabled>
                            <span aria-hidden="true">&lsaquo;</span> Previous
                        </button>
                    @endif
                    <span class="small text-muted px-1">Page {{ $expenses->currentPage() }} of {{ $expenses->lastPage() }}</span>
                    @if ($expenses->nextPageUrl())
                        <a class="btn btn-outline-secondary" href="{{ $expenses->nextPageUrl() }}" rel="next" aria-label="Next expense page">
                            Next <span aria-hidden="true">&rsaquo;</span>
                        </a>
                    @else
                        <button class="btn btn-outline-secondary" type="button" disabled>
                            Next <span aria-hidden="true">&rsaquo;</span>
                        </button>
                    @endif
                </div>
            </div>
        @endif
    </section>
    <script>
        (() => {
            const input = document.querySelector('[data-expense-unit-price]');
            if (!input) {
                return;
            }

            const format = (value) => {
                const normalized = value.replace(/,/g, '').replace(/[^\d.]/g, '');
                const [whole = '', fraction = null] = normalized.split('.');
                const formattedWhole = new Intl.NumberFormat('en-US', { maximumFractionDigits: 0 })
                    .format(Number(whole) || 0);

                return fraction === null ? formattedWhole : `${formattedWhole}.${fraction.slice(0, 2)}`;
            };

            input.addEventListener('input', () => {
                input.value = format(input.value);
            });

            if (input.value) {
                input.value = format(input.value);
            }
        })();
    </script>
@endsection
