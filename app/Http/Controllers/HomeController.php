<?php

namespace App\Http\Controllers;

use App\Models\GameCategory;
use App\Models\ItemCategory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductCurrencyRate;
use App\Models\StoreSetting;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $storeSetting = StoreSetting::current();
        $completedOrderItems = fn (Builder $query) => $query->whereHas(
            'order',
            fn (Builder $orders) => $orders->where('status', 'completed'),
        );
        $availableVariants = fn (Builder $query) => $query
            ->where('status', 'active')
            ->where('stock', '>', 0);
        $availableProducts = fn (Builder $query) => $query
            ->where('status', 'active')
            ->whereHas('variants', $availableVariants);

        $trendingItems = $this->homepageProductCardQuery()
            ->where('status', 'active')
            ->whereHas('variants', $availableVariants)
            ->whereHas('orderItems', $completedOrderItems)
            ->orderByDesc('sold_quantity')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $dailyPickProductId = Product::query()
            ->join('order_items', 'order_items.product_id', '=', 'products.id')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status', 'completed')
            ->where('products.status', 'active')
            ->whereHas('variants', $availableVariants)
            ->orderByRaw('COALESCE(orders.completed_at, orders.created_at) DESC')
            ->orderByDesc('orders.id')
            ->orderByDesc('order_items.id')
            ->value('products.id');

        $dailyPicks = $dailyPickProductId === null
            ? collect()
            : $this->homepageProductCardQuery()
                ->whereKey($dailyPickProductId)
                ->where('status', 'active')
                ->whereHas('variants', $availableVariants)
                ->get();

        $lastBuyProductIds = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->where('orders.status', 'completed')
            ->where('products.status', 'active')
            ->whereHas('product', fn (Builder $query) => $query->whereHas('variants', $availableVariants))
            ->select('order_items.product_id')
            ->groupBy('order_items.product_id')
            ->orderByRaw('MAX(COALESCE(orders.completed_at, orders.created_at)) DESC')
            ->orderByRaw('MAX(orders.id) DESC')
            ->orderByRaw('MAX(order_items.id) DESC')
            ->limit(10)
            ->pluck('order_items.product_id');

        $lastBuyProducts = $lastBuyProductIds->isEmpty()
            ? collect()
            : $this->homepageProductCardQuery()
                ->whereKey($lastBuyProductIds)
                ->where('status', 'active')
                ->whereHas('variants', $availableVariants)
                ->get()
                ->sortBy(fn (Product $product): int|false => $lastBuyProductIds->search($product->id))
                ->values();

        $bestSellingGameCategoryIds = Product::query()
            ->join('order_items', 'order_items.product_id', '=', 'products.id')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('products.status', 'active')
            ->where('orders.status', 'completed')
            ->whereHas('variants', $availableVariants)
            ->whereHas('gameCategory', fn (Builder $query) => $query->where('status', 'active'))
            ->selectRaw("products.game_category_id as category_id, SUM(CASE WHEN orders.source = 'cashier' THEN order_items.quantity ELSE COALESCE(order_items.robux_amount, order_items.quantity) END) as sold_quantity")
            ->groupBy('products.game_category_id')
            ->orderByDesc('sold_quantity')
            ->orderByDesc('category_id')
            ->limit(5)
            ->get()
            ->pluck('category_id')
            ->map(fn ($id) => (int) $id);

        $bestSellingGameCategoriesById = GameCategory::query()
            ->whereIn('id', $bestSellingGameCategoryIds)
            ->withCount(['products as available_products_count' => $availableProducts])
            ->with(['products' => fn (HasMany $query) => $query
                ->where('status', 'active')
                ->whereHas('variants', $availableVariants)
                ->select(['id', 'game_category_id', 'image'])
                ->orderBy('name')
                ->limit(1)])
            ->get(['id', 'name', 'slug', 'image'])
            ->keyBy('id');

        $bestSellingGameCategories = $bestSellingGameCategoryIds
            ->map(fn (int $id) => $bestSellingGameCategoriesById->get($id))
            ->filter()
            ->values();

        $bestSellingItemCategoryIds = Product::query()
            ->join('order_items', 'order_items.product_id', '=', 'products.id')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('products.status', 'active')
            ->where('orders.status', 'completed')
            ->whereHas('variants', $availableVariants)
            ->whereHas('itemCategory', fn (Builder $query) => $query->where('status', 'active'))
            ->selectRaw("products.item_category_id as category_id, SUM(CASE WHEN orders.source = 'cashier' THEN order_items.quantity ELSE COALESCE(order_items.robux_amount, order_items.quantity) END) as sold_quantity")
            ->groupBy('products.item_category_id')
            ->orderByDesc('sold_quantity')
            ->orderByDesc('category_id')
            ->limit(5)
            ->get()
            ->pluck('category_id')
            ->map(fn ($id) => (int) $id);

        $bestSellingItemCategoriesById = ItemCategory::query()
            ->whereIn('id', $bestSellingItemCategoryIds)
            ->withCount(['products as available_products_count' => $availableProducts])
            ->with(['products' => fn (HasMany $query) => $query
                ->where('status', 'active')
                ->whereHas('variants', $availableVariants)
                ->select(['id', 'item_category_id', 'image'])
                ->orderBy('name')
                ->limit(1)])
            ->get(['id', 'name', 'slug', 'image'])
            ->keyBy('id');

        $bestSellingItemCategories = $bestSellingItemCategoryIds
            ->map(fn (int $id) => $bestSellingItemCategoriesById->get($id))
            ->filter()
            ->values();
        $robuxSoldCount = (float) OrderItem::query()->sum('robux_amount');

        return view('home', [
            'trendingItems' => $trendingItems,
            'dailyPicks' => $dailyPicks,
            'lastBuyProducts' => $lastBuyProducts,
            'bestSellingGameCategories' => $bestSellingGameCategories,
            'bestSellingItemCategories' => $bestSellingItemCategories,
            'currencyRates' => ProductCurrencyRate::current(),
            'completedSoldItemCount' => (int) OrderItem::query()
                ->whereHas('order', fn (Builder $orders) => $orders->where('status', 'completed'))
                ->sum('quantity'),
            'robuxSoldCount' => $robuxSoldCount,
            'robuxSoldDisplay' => $this->formatCompactRobux($robuxSoldCount),
            'activeOrderQueueCount' => Order::query()
                ->whereIn('status', ['payment_submitted', 'payment_confirmed'])
                ->count(),
            'storeSetting' => $storeSetting,
            'homeBanners' => $storeSetting->homeBanners(),
        ]);
    }

    private function homepageProductCardQuery(): Builder
    {
        $completedOrderItems = static fn (Builder $query) => $query->whereHas(
            'order',
            static fn (Builder $orders) => $orders->where('status', 'completed'),
        );

        return Product::query()
            ->with([
                'gameCategory:id,name',
                'itemCategory:id,name,bobux_type,uses_robux',
                'itemSubcategories:id,parent_id,name',
                'variants' => fn (HasMany $variants) => $variants
                    ->where('status', 'active')
                    ->select(['id', 'product_id', 'price', 'stock'])
                    ->orderBy('sort_order')
                    ->orderBy('id'),
            ])
            ->withCount(['reviews' => fn (Builder $query) => $query->where('is_hidden', false)])
            ->withAvg(['reviews' => fn (Builder $query) => $query->where('is_hidden', false)], 'rating')
            ->withSum(
                ['orderItems as sold_quantity' => $completedOrderItems],
                DB::raw("CASE WHEN EXISTS (SELECT 1 FROM orders WHERE orders.id = order_items.order_id AND orders.source = 'cashier') THEN order_items.quantity ELSE COALESCE(order_items.robux_amount, order_items.quantity) END"),
            );
    }

    private function formatCompactRobux(float $robux): string
    {
        $units = __('store.robux_compact_units');
        $unitIndex = 0;

        while ($robux >= 1000 && $unitIndex < count($units) - 1) {
            $robux /= 1000;
            $unitIndex++;
        }

        $decimalSeparator = app()->getLocale() === 'en' ? '.' : ',';
        $thousandsSeparator = app()->getLocale() === 'en' ? ',' : '.';
        $decimalPlaces = $unitIndex > 0 && $robux < 100 ? 1 : 0;
        $formattedRobux = number_format($robux, $decimalPlaces, $decimalSeparator, $thousandsSeparator);

        if ($decimalPlaces > 0) {
            $formattedRobux = str_replace($decimalSeparator.'0', '', $formattedRobux);
        }

        return $formattedRobux.$units[$unitIndex];
    }
}
