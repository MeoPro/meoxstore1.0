@extends('admin.layout')

@section('title', $title)

@section('content')
    <div class="page-heading">
        <div>
            <h1>{{ $title }}</h1>
        </div>
        <a class="btn btn-accent" href="{{ route($routePrefix.'.create') }}">Add category</a>
    </div>

    <form class="panel mb-3 p-3" method="GET" action="{{ route($routePrefix.'.index') }}" data-admin-ajax-filter="categories">
        <div class="row g-2">
            <div class="col-sm-6 col-lg-4">
                <label class="visually-hidden" for="category-search">Search categories</label>
                <input class="form-control" id="category-search" name="search" value="{{ request('search') }}" placeholder="Search categories">
            </div>
            @if ($categoryType === 'item')
                <div class="col-sm-6 col-lg-4">
                    <label class="visually-hidden" for="parent-category-filter">Filter by main item category</label>
                    <select class="form-select" id="parent-category-filter" name="parent_id">
                        <option value="">All</option>
                        @foreach ($parentCategories as $parentCategory)
                            <option value="{{ $parentCategory->id }}" @selected((string) $selectedParentCategoryId === (string) $parentCategory->id)>{{ $parentCategory->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="col-auto"><button class="btn btn-outline-secondary h-100" type="submit">Filter</button></div>
            @if (request()->filled('search') || request()->filled('parent_id'))
                <div class="col-auto"><a class="btn btn-light h-100" href="{{ route($routePrefix.'.index') }}" data-admin-ajax-filter-link="categories">Clear</a></div>
            @endif
        </div>
    </form>

    <form class="panel mb-3 p-3" id="bulk-category-form" method="POST" action="{{ route($routePrefix.'.bulk') }}">
        @csrf
        <div class="align-items-end d-flex flex-wrap gap-2">
            <div>
                <label class="form-label small mb-1" for="bulk-category-action">Selected categories</label>
                <select class="form-select" id="bulk-category-action" name="action" required>
                    <option value="">Choose an action</option>
                    <option value="archive">Archive / deactivate</option>
                    <option value="delete">Permanently delete</option>
                </select>
            </div>
            <button class="btn btn-outline-danger" type="submit">Apply to selected</button>
            <span class="small text-muted">Selections apply to categories on this page.</span>
        </div>
    </form>

    <div class="panel overflow-hidden" data-admin-ajax-results="categories">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr><th><input class="form-check-input" id="select-all-categories" type="checkbox" aria-label="Select all categories on this page"></th><th>Image</th><th>Name</th><th>Parent</th><th>Status</th><th>Created</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                @forelse ($categories as $category)
                    <tr>
                        <td><input class="form-check-input" form="bulk-category-form" name="ids[]" type="checkbox" value="{{ $category->id }}" aria-label="Select {{ $category->name }}"></td>
                        <td>
                            @if ($category->image)
                                <img class="product-thumb" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($category->image) }}" alt="{{ $category->name }}">
                            @else
                                <span class="product-thumb d-inline-flex align-items-center justify-content-center text-muted">—</span>
                            @endif
                        </td>
                        <td class="fw-semibold">{{ $category->name }}</td>
                        <td>{{ $categoryType === 'item' ? ($category->parent?->name ?? 'Main category') : '—' }}</td>
                        <td><span class="badge rounded-pill badge-status {{ $category->status === 'active' ? 'text-bg-success' : 'text-bg-secondary' }}">{{ ucfirst($category->status) }}</span></td>
                        <td>{{ $category->created_at->format('M j, Y') }}</td>
                        <td>
                            <div class="d-flex justify-content-end gap-2">
                                <a class="btn btn-sm btn-outline-secondary" href="{{ route($routePrefix.'.edit', $category) }}">Edit</a>
                                <form method="POST" action="{{ route($routePrefix.'.status', $category) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button class="btn btn-sm {{ $category->status === 'active' ? 'btn-outline-danger' : 'btn-outline-success' }}" type="submit">
                                        {{ $category->status === 'active' ? 'Deactivate' : 'Activate' }}
                                    </button>
                                </form>
                                <form method="POST" action="{{ route($routePrefix.'.destroy', $category) }}" onsubmit="return confirm('Permanently delete this category? Main-category products will be deactivated, and subcategories must be deleted first.')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td class="py-5 text-center text-muted" colspan="7">No categories found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($categories->hasPages())
            <div class="border-top p-3">{{ $categories->links('pagination::bootstrap-5') }}</div>
        @endif
    </div>
    <script>
        (() => {
            const form = document.getElementById('bulk-category-form');
            const getCheckboxes = () => [...document.querySelectorAll('input[name="ids[]"][form="bulk-category-form"]')];

            const updateSelectionSummary = () => {
                const checkboxes = getCheckboxes();
                const selectAll = document.getElementById('select-all-categories');
                if (!selectAll) {
                    return;
                }

                const selectedCategories = checkboxes.filter((item) => item.checked).length;
                selectAll.checked = checkboxes.length > 0 && selectedCategories === checkboxes.length;
                selectAll.indeterminate = selectedCategories > 0 && !selectAll.checked;
            };

            document.addEventListener('change', (event) => {
                const target = event.target;
                if (!(target instanceof HTMLInputElement)) {
                    return;
                }

                if (target.id === 'select-all-categories') {
                    getCheckboxes().forEach((checkbox) => { checkbox.checked = target.checked; });
                    updateSelectionSummary();
                } else if (target.matches('input[name="ids[]"][form="bulk-category-form"]')) {
                    updateSelectionSummary();
                }
            });
            updateSelectionSummary();
            document.addEventListener('admin:results-updated', (event) => {
                if (event.detail.target === 'categories') {
                    updateSelectionSummary();
                }
            });

            form?.addEventListener('submit', (event) => {
                if (!getCheckboxes().some((checkbox) => checkbox.checked)) {
                    event.preventDefault();
                    window.alert('Select at least one category.');
                    return;
                }

                if (document.getElementById('bulk-category-action').value === 'delete' &&
                    !window.confirm('Permanently delete the selected categories? Main-category products will be deactivated; deleting a parent also requires selecting all its subcategories.')) {
                    event.preventDefault();
                }
            });
        })();
    </script>
@endsection