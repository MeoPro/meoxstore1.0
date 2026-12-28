<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ExpenseController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'sort' => ['nullable', 'in:newest,oldest,highest,lowest'],
        ]);

        $expenses = Expense::query();

        if (filled($filters['search'] ?? null)) {
            $expenses->where('description', 'like', '%'.trim($filters['search']).'%');
        }

        if (isset($filters['date_from'])) {
            $expenses->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $expenses->whereDate('created_at', '<=', $filters['date_to']);
        }

        $sort = $filters['sort'] ?? 'newest';
        match ($sort) {
            'oldest' => $expenses->oldest('created_at')->oldest('id'),
            'highest' => $expenses->orderByRaw('(quantity * unit_price) desc')->latest('id'),
            'lowest' => $expenses->orderByRaw('(quantity * unit_price) asc')->latest('id'),
            default => $expenses->latest('created_at')->latest('id'),
        };

        return view('admin.expenses.index', [
            'expenses' => $expenses->paginate(20)->withQueryString(),
            'filters' => $filters,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'unit_price' => str_replace(',', '', (string) $request->input('unit_price', '')),
        ]);

        $validated = $request->validate([
            'description' => ['required', 'string', 'max:255'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'unit_price' => ['required', 'numeric', 'gt:0', 'max:9999999999.99'],
        ]);

        Expense::query()->create($validated);

        return redirect()
            ->route('admin.expenses.index')
            ->with('success', 'Expense recorded.');
    }

    public function destroy(Expense $expense): RedirectResponse
    {
        $expense->delete();

        return redirect()
            ->route('admin.expenses.index')
            ->with('success', 'Expense deleted.');
    }
}
