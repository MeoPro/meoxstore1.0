<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use App\Services\CustomerPurchaseRanking;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request, CustomerPurchaseRanking $ranking): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'registered_from' => ['nullable', 'date_format:Y-m-d'],
            'registered_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:registered_from'],
            'sort' => ['sometimes', Rule::in(['transactions', 'spending', 'products', 'registered', 'name'])],
            'direction' => ['sometimes', Rule::in(['asc', 'desc'])],
        ]);

        $query = User::query()
            ->leftJoinSub($ranking->userTotalsSubquery(), 'purchase_totals', 'purchase_totals.user_id', '=', 'users.id')
            ->leftJoinSub($ranking->productTotalsSubquery(), 'product_totals', 'product_totals.user_id', '=', 'users.id')
            ->select('users.*')
            ->selectRaw('COALESCE(purchase_totals.total_transactions, 0) as total_transactions')
            ->selectRaw('COALESCE(purchase_totals.total_spending, 0) as total_spending')
            ->selectRaw('COALESCE(product_totals.distinct_products, 0) as distinct_products')
            ->selectRaw('COALESCE(product_totals.total_units, 0) as total_units');

        if (filled($validated['search'] ?? null)) {
            $search = $validated['search'];
            $query->where(function (Builder $query) use ($search): void {
                $query->where('users.name', 'like', '%'.$search.'%')
                    ->orWhere('users.username', 'like', '%'.$search.'%')
                    ->orWhere('users.email', 'like', '%'.$search.'%');
            });
        }

        if (filled($validated['registered_from'] ?? null)) {
            $query->whereDate('users.created_at', '>=', $validated['registered_from']);
        }

        if (filled($validated['registered_to'] ?? null)) {
            $query->whereDate('users.created_at', '<=', $validated['registered_to']);
        }

        $sortColumns = [
            'transactions' => 'total_transactions',
            'spending' => 'total_spending',
            'products' => 'distinct_products',
            'registered' => 'users.created_at',
            'name' => 'users.name',
        ];
        $sort = $validated['sort'] ?? 'registered';
        $direction = $validated['direction'] ?? 'desc';

        $users = $query
            ->orderBy($sortColumns[$sort], $direction)
            ->orderBy('users.id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'filters' => [
                'search' => $validated['search'] ?? '',
                'registered_from' => $validated['registered_from'] ?? '',
                'registered_to' => $validated['registered_to'] ?? '',
                'sort' => $sort,
                'direction' => $direction,
            ],
        ]);
    }

    public function show(User $user, CustomerPurchaseRanking $ranking): View
    {
        $periodStart = $ranking->currentPeriodStart();

        return view('admin.users.show', [
            'user' => $user,
            'allTimeTotals' => $ranking->totalsForUser($user->id),
            'monthlyTotals' => $ranking->totalsForUser($user->id, $periodStart),
            'productTotals' => $ranking->productTotalsForUser($user->id),
            'monthlyRank' => $ranking->positionForUser($user->id, $periodStart),
            'allTimeRank' => $ranking->positionForUser($user->id),
            'purchaseHistory' => Order::query()
                ->where('user_id', $user->id)
                ->with('items')
                ->latest('created_at')
                ->paginate(15, ['*'], 'orders_page')
                ->withQueryString(),
            'purchasedProducts' => $ranking->productHistoryForUser($user->id)
                ->paginate(15, ['*'], 'products_page')
                ->withQueryString(),
            'currentPeriod' => $periodStart,
        ]);
    }

    public function updateUsername(Request $request, User $user): RedirectResponse
    {
        abort_if(filled($user->username), 409, 'This account already has a username.');

        $request->merge([
            'username' => Str::lower(trim((string) $request->input('username', ''))),
        ]);

        $validated = $request->validate([
            'username' => [
                'required',
                'string',
                'max:32',
                'alpha_dash:ascii',
                Rule::unique('users', 'username'),
            ],
        ]);

        $user->update(['username' => $validated['username']]);

        return redirect()
            ->route('admin.users.show', $user)
            ->with('success', 'Username saved.');
    }

    public function updateStatus(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['active', 'suspended'])],
        ]);

        abort_if(
            $validated['status'] === 'suspended' && $request->user()?->is($user),
            422,
            'You cannot suspend your own account.',
        );

        $user->update(['status' => $validated['status']]);

        return redirect()
            ->route('admin.users.show', $user)
            ->with('success', 'Account status updated.');
    }
}
