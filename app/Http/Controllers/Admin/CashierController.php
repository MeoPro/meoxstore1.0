<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GameCategory;
use App\Models\ItemCategory;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductCurrencyRate;
use App\Models\ProductReview;
use App\Models\ProductVariant;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CashierController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'game_category_id' => ['nullable', 'integer', 'exists:game_categories,id'],
            'item_category_id' => ['nullable', 'integer', 'exists:item_categories,id'],
            'item_subcategory_id' => ['nullable', 'integer', 'exists:item_categories,id'],
            'sort' => ['nullable', 'in:name,best_selling'],
        ]);
        $sort = $filters['sort'] ?? 'name';
        $availableVariants = fn (Builder|HasMany $query) => $query
            ->where('status', 'active')
            ->where('stock', '>', 0);

        $productQuery = Product::query()
            ->where('status', 'active')
            ->whereHas('variants', $availableVariants)
            ->with([
                'gameCategory:id,name',
                'itemCategory:id,bobux_type,uses_robux',
                'variants' => $availableVariants,
            ])
            ->withSum([
                'orderItems as sold_quantity' => fn (Builder $query) => $query
                    ->whereHas('order', fn (Builder $orders) => $orders->where('status', 'completed')),
            ], DB::raw("CASE WHEN EXISTS (SELECT 1 FROM orders WHERE orders.id = order_items.order_id AND orders.source = 'cashier') THEN order_items.quantity ELSE COALESCE(order_items.robux_amount, order_items.quantity) END"));

        if (isset($filters['game_category_id'])) {
            $productQuery->where('game_category_id', $filters['game_category_id']);
        }

        if (isset($filters['item_category_id'])) {
            $productQuery->where('item_category_id', $filters['item_category_id']);
        }

        if (isset($filters['item_subcategory_id'])) {
            $productQuery->whereHas(
                'itemSubcategories',
                fn (Builder $query) => $query->whereKey($filters['item_subcategory_id']),
            );
        }

        if ($sort === 'best_selling') {
            $productQuery->orderByDesc('sold_quantity');
        }

        $products = $productQuery
            ->orderBy('name')
            ->orderBy('id')
            ->get();
        $currencyRates = ProductCurrencyRate::current();
        $itemSubcategoriesQuery = ItemCategory::query()
            ->whereNotNull('parent_id')
            ->with('parent:id,name');

        if (isset($filters['item_category_id'])) {
            $itemSubcategoriesQuery->where('parent_id', $filters['item_category_id']);
        }

        return view('admin.cashier.index', [
            'products' => $products,
            'currencyRates' => $currencyRates,
            'gameCategories' => GameCategory::query()->orderBy('name')->get(['id', 'name']),
            'itemCategories' => ItemCategory::query()->whereNull('parent_id')->orderBy('name')->get(['id', 'name']),
            'itemSubcategories' => $itemSubcategoriesQuery->orderBy('name')->get(['id', 'parent_id', 'name']),
            'filters' => $filters,
            'hasProducts' => Product::query()
                ->where('status', 'active')
                ->whereHas('variants', fn (Builder $query) => $query
                    ->where('status', 'active')
                    ->where('stock', '>', 0))
                ->exists(),
        ]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.variant_id' => ['required', 'integer', 'distinct', 'exists:product_variants,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'apply_discount' => ['sometimes', 'boolean'],
        ]);
        $applyDiscount = (bool) ($validated['apply_discount'] ?? true);

        $order = DB::transaction(function () use ($request, $validated, $applyDiscount): Order {
            $variantIds = collect($validated['items'])
                ->pluck('variant_id')
                ->map(fn (int $variantId): int => $variantId);
            $variants = ProductVariant::query()
                ->with(['product.itemCategory'])
                ->whereIn('id', $variantIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');
            $currencyRates = ProductCurrencyRate::current();
            $lineItems = collect($validated['items'])->map(function (array $item, int|string $index) use ($variants, $currencyRates, $applyDiscount): array {
                $variant = $variants->get((int) $item['variant_id']);
                if ($variant === null) {
                    abort(404);
                }

                $product = $variant->product;
                $quantity = (int) $item['quantity'];
                if ($this->isAccountProduct($product)) {
                    if ($quantity > $variant->stock) {
                        throw ValidationException::withMessages([
                            'items.'.$index.'.quantity' => __('store.stock_not_enough'),
                        ]);
                    }

                    $variant->decrement('stock', $quantity);
                }

                $unitPrice = $applyDiscount
                    ? $product->priceInIdr((float) $variant->price, $currencyRates)
                    : $product->priceBeforeDiscountInIdr((float) $variant->price, $currencyRates);

                return [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'product_description' => $product->description,
                    'product_variant_id' => $variant->id,
                    'variant_name' => $variant->name,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'robux_amount' => $product->usesRobuxPricing()
                        ? (float) $product->bobuxAmount(
                            (float) $variant->price,
                            $variant->bobux_amount === null ? null : (float) $variant->bobux_amount,
                        ) * $quantity
                        : null,
                ];
            });
            $total = round($lineItems->sum(
                fn (array $item): float => $item['unit_price'] * $item['quantity'],
            ), 2);
            $order = Order::query()->create([
                'user_id' => $request->user()->id,
                'status' => 'completed',
                'source' => 'cashier',
                'total' => $total,
                'cashier_actual_revenue' => $total,
                'payment_confirmed_at' => now(),
                'completed_at' => now(),
                'customer_completed_at' => now(),
            ]);

            $lineItems->each(fn (array $item) => $order->items()->create($item));

            $lineItems->pluck('product_id')->unique()->each(function (int $productId) use ($order): void {
                ProductReview::query()->create([
                    'product_id' => $productId,
                    'user_id' => null,
                    'order_id' => $order->id,
                    'rating' => 5,
                    'is_anonymous' => false,
                ]);
            });

            return $order;
        });

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Cashier sale recorded with a five-star review for each product.',
                'order_id' => $order->getKey(),
            ], 201);
        }

        return redirect()
            ->route('admin.cashier.index')
            ->with('success', 'Cashier sale recorded with a five-star review for each product.');
    }

    private function isAccountProduct(Product $product): bool
    {
        return $product->is_account_listing
            || in_array(Str::slug($product->itemCategory?->name ?? ''), ['account', 'akun', 'akaun'], true);
    }

    public function history(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'sort' => ['nullable', 'in:newest,oldest,highest,lowest'],
        ]);

        $orders = Order::query()
            ->with('items')
            ->where('source', 'cashier')
            ->whereNull('cashier_history_deleted_at');

        if (filled($filters['search'] ?? null)) {
            $search = trim($filters['search']);
            $orders->where(function (Builder $query) use ($search): void {
                $query->whereHas('items', fn (Builder $items) => $items
                    ->where('product_name', 'like', '%'.$search.'%')
                    ->orWhere('variant_name', 'like', '%'.$search.'%'));

                if (ctype_digit($search)) {
                    $query->orWhereKey((int) $search);
                }
            });
        }

        if (isset($filters['date_from'])) {
            $orders->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $orders->whereDate('created_at', '<=', $filters['date_to']);
        }

        $sort = $filters['sort'] ?? 'newest';
        match ($sort) {
            'oldest' => $orders->oldest(),
            'highest' => $orders->orderByRaw('COALESCE(cashier_actual_revenue, total) desc')->latest('id'),
            'lowest' => $orders->orderByRaw('COALESCE(cashier_actual_revenue, total) asc')->latest('id'),
            default => $orders->latest(),
        };

        return view('admin.cashier.history', [
            'orders' => $orders->paginate(15)->withQueryString(),
            'filters' => $filters,
        ]);
    }

    public function updateRevenue(Request $request, Order $order): RedirectResponse
    {
        abort_unless($order->source === 'cashier' && $order->cashier_history_deleted_at === null, 404);

        $actualRevenue = $request->input('actual_revenue');
        if (
            is_string($actualRevenue)
            && preg_match('/\A(?:\d+|\d{1,3}(?:,\d{3})+)(?:\.\d{1,2})?\z/', $actualRevenue) === 1
        ) {
            $request->merge([
                'actual_revenue' => str_replace(',', '', $actualRevenue),
            ]);
        }

        $validated = $request->validate([
            'actual_revenue' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
        ]);

        DB::transaction(function () use ($order, $validated): void {
            $cashierOrder = Order::query()
                ->whereKey($order->getKey())
                ->where('source', 'cashier')
                ->whereNull('cashier_history_deleted_at')
                ->lockForUpdate()
                ->firstOrFail();
            $cashierOrder->update([
                'cashier_actual_revenue' => $validated['actual_revenue'],
            ]);
        });

        return redirect()
            ->route('admin.cashier.history')
            ->with('success', 'Actual cashier revenue updated.');
    }

    public function destroy(Order $order): RedirectResponse
    {
        abort_unless($order->source === 'cashier' && $order->cashier_history_deleted_at === null, 404);

        DB::transaction(function () use ($order): void {
            $cashierOrder = Order::query()
                ->whereKey($order->getKey())
                ->where('source', 'cashier')
                ->whereNull('cashier_history_deleted_at')
                ->lockForUpdate()
                ->firstOrFail();
            $cashierOrder->update([
                'cashier_actual_revenue' => 0,
                'cashier_history_deleted_at' => now(),
            ]);
        });

        return redirect()
            ->route('admin.cashier.history')
            ->with('success', 'Cashier revenue removed from history. Product sales and reviews were kept.');
    }
}
