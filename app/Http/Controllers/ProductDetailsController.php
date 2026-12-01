<?php

namespace App\Http\Controllers;

use App\Models\ItemCategory;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductCurrencyRate;
use App\Models\StoreSetting;
use App\Services\AccountListingFormatter;
use App\Services\SeoTemplateRenderer;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductDetailsController extends Controller
{
    public function __construct(
        private readonly AccountListingFormatter $accountListingFormatter,
        private readonly SeoTemplateRenderer $seoTemplateRenderer,
    ) {}

    public function index(): RedirectResponse
    {
        $product = Product::query()
            ->where('status', 'active')
            ->whereHas('variants', fn ($query) => $query
                ->where('status', 'active')
                ->where('stock', '>', 0))
            ->orderByDesc('is_featured')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->first();

        if ($product === null) {
            return redirect()->route('shop');
        }

        return redirect()->route('product-details.show', ['product' => $product->slug]);
    }

    public function show(Request $request, string $productKey): View
    {
        $product = Product::query()->where('slug', $productKey)->first();
        if ($product === null && ctype_digit($productKey)) {
            $product = Product::query()->findOrFail((int) $productKey);
        }
        abort_if($product === null, 404);

        $selectedCurrency = $request->query('currency', 'idr');
        if (! in_array($selectedCurrency, ['idr', 'myr', 'usd'], true)) {
            $selectedCurrency = 'idr';
        }

        $product->load([
            'gameCategory:id,name,slug,seo_title_template,seo_description_template',
            'itemCategory:id,name,slug,bobux_type,uses_robux,seo_title_template,seo_description_template',
            'itemSubcategories:id,parent_id,name,slug,seo_title_template,seo_description_template',
            'reviews' => fn ($query) => $query->where('is_hidden', false)->with('user:id,name')->latest()->limit(20),
            'variants' => fn ($query) => $query
                ->where('status', 'active')
                ->select(['id', 'product_id', 'name', 'price', 'bobux_amount', 'stock', 'minimum_quantity', 'maximum_quantity'])
                ->orderBy('sort_order')
                ->orderBy('id'),
        ]);

        $hasActiveVariants = $product->variants->isNotEmpty();
        $hasAvailableVariant = $product->variants->contains(fn ($variant): bool => $variant->stock > 0);
        $isSoldAccountListing = $product->is_account_listing
            && $product->status === 'inactive'
            && ! $hasAvailableVariant;
        abort_unless(
            $hasActiveVariants && ($product->status === 'active' || $isSoldAccountListing),
            404,
        );
        $productDescription = $product->description ?: __('store.no_description');
        if ($product->is_account_listing) {
            $productDescription = $this->accountListingFormatter->stylizeAccountCategoryLabels($productDescription);
        }
        $seoValues = $this->seoTemplateRenderer->values(
            $product->localizedName(),
            $product->gameCategory?->name ?? '',
            $product->itemCategory?->localizedName() ?? '',
            $product->itemSubcategories->first()?->localizedName() ?? '',
        );
        $globalSeoTemplates = StoreSetting::current()->seoTemplates();
        $subcategoryTitleTemplates = $product->itemSubcategories
            ->pluck('seo_title_template')
            ->filter(fn (?string $template): bool => filled($template))
            ->all();
        $subcategoryDescriptionTemplates = $product->itemSubcategories
            ->pluck('seo_description_template')
            ->filter(fn (?string $template): bool => filled($template))
            ->all();
        $metaTitle = filled($product->meta_title)
            ? $product->meta_title
            : $this->seoTemplateRenderer->renderFirst([
                ...$subcategoryTitleTemplates,
                $product->itemCategory?->seo_title_template,
                $product->gameCategory?->seo_title_template,
                $globalSeoTemplates['product_title'],
            ], $seoValues);
        $metaDescription = filled($product->meta_description)
            ? $product->meta_description
            : $this->seoTemplateRenderer->renderFirst([
                ...$subcategoryDescriptionTemplates,
                $product->itemCategory?->seo_description_template,
                $product->gameCategory?->seo_description_template,
                $globalSeoTemplates['product_description'],
            ], $seoValues);

        $currencyRates = ProductCurrencyRate::current();
        $availableVariants = $product->variants->where('stock', '>', 0);
        $variantsForSelection = $availableVariants->isNotEmpty() ? $availableVariants : $product->variants;
        $selectedVariant = $variantsForSelection
            ->sortBy(fn ($variant): float => $product->priceInIdr((float) $variant->price, $currencyRates))
            ->first();

        $soldCount = $product->orderItems()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status', 'completed')
            ->sum(DB::raw("CASE WHEN orders.source = 'cashier' THEN order_items.quantity ELSE COALESCE(order_items.robux_amount, order_items.quantity) END"));
        $reviewSummary = $product->reviews()
            ->where('is_hidden', false)
            ->selectRaw(
                'COUNT(*) as count, AVG(rating) as average, '.
                'SUM(CASE WHEN rating = 5 THEN 1 ELSE 0 END) as rating_5_count, '.
                'SUM(CASE WHEN rating = 4 THEN 1 ELSE 0 END) as rating_4_count, '.
                'SUM(CASE WHEN rating = 3 THEN 1 ELSE 0 END) as rating_3_count, '.
                'SUM(CASE WHEN rating = 2 THEN 1 ELSE 0 END) as rating_2_count, '.
                'SUM(CASE WHEN rating = 1 THEN 1 ELSE 0 END) as rating_1_count',
            )
            ->first();
        $reviewRatingCounts = collect([5, 4, 3, 2, 1])
            ->mapWithKeys(fn (int $rating): array => [
                $rating => (int) ($reviewSummary->{"rating_{$rating}_count"} ?? 0),
            ]);
        $hasReviewed = auth()->check()
            && $product->reviews()->where('user_id', auth()->id())->exists();
        $canReviewOrder = null;

        if (auth()->check()) {
            $canReviewOrder = Order::query()
                ->where('user_id', auth()->id())
                ->where('status', 'completed')
                ->whereNotNull('customer_completed_at')
                ->whereHas('items', fn ($query) => $query->where('product_id', $product->id))
                ->whereDoesntHave('reviews', fn ($query) => $query->where('product_id', $product->id))
                ->latest('completed_at')
                ->first();
        }

        $availableVariantsQuery = fn (Builder $query) => $query
            ->where('status', 'active')
            ->where('stock', '>', 0);
        $recommendedProducts = Product::query()
            ->where('status', 'active')
            ->where('item_category_id', $product->item_category_id)
            ->where('id', '!=', $product->id)
            ->whereHas('variants', $availableVariantsQuery)
            ->with([
                'gameCategory:id,name,slug',
                'itemCategory:id,bobux_type,uses_robux',
                'variants' => fn ($query) => $query
                    ->where('status', 'active')
                    ->select(['id', 'product_id', 'price', 'stock'])
                    ->orderBy('sort_order')
                    ->orderBy('id'),
            ])
            ->orderByDesc('is_featured')
            ->latest()
            ->limit(5)
            ->get();

        $recommendedGameProducts = $this->recommendedGameProductsQuery($product, $recommendedProducts->modelKeys())
            ->where('products.game_category_id', $product->game_category_id)
            ->limit(5)
            ->get();

        if ($recommendedGameProducts->count() < 3) {
            $excludedProductIds = array_merge($recommendedProducts->modelKeys(), $recommendedGameProducts->modelKeys());
            $fallbackProducts = $this->recommendedGameProductsQuery($product, $excludedProductIds)
                ->where('products.game_category_id', '!=', $product->game_category_id)
                ->limit(3 - $recommendedGameProducts->count())
                ->get();

            $recommendedGameProducts = $recommendedGameProducts->concat($fallbackProducts)->values();
        }

        $recommendedItemCategories = ItemCategory::query()
            ->leftJoinSub(
                $this->completedCategorySalesQuery('item_category_id'),
                'category_sales',
                fn (JoinClause $join) => $join->on('category_sales.category_id', '=', 'item_categories.id'),
            )
            ->where('item_categories.status', 'active')
            ->whereNull('item_categories.parent_id')
            ->where('item_categories.id', '!=', $product->item_category_id)
            ->whereHas('products', fn ($query) => $query
                ->where('status', 'active')
                ->whereHas('variants', $availableVariantsQuery))
            ->with(['products' => fn ($query) => $query
                ->where('status', 'active')
                ->whereNotNull('image')
                ->whereHas('variants', $availableVariantsQuery)
                ->select(['id', 'item_category_id', 'image'])
                ->limit(1)])
            ->orderByDesc('category_sales.sold_quantity')
            ->orderBy('item_categories.name')
            ->get(['item_categories.id', 'item_categories.name', 'item_categories.slug', 'item_categories.image'])
            ->unique(fn (ItemCategory $itemCategory): string => $itemCategory->localizedName())
            ->values();

        return view('product-details', [
            'product' => $product,
            'productDescription' => $productDescription,
            'metaDescription' => $metaDescription,
            'metaTitle' => $metaTitle,
            'selectedVariant' => $selectedVariant,
            'currencyRates' => $currencyRates,
            'selectedCurrency' => $selectedCurrency,
            'soldCount' => $soldCount,
            'reviewCount' => (int) $reviewSummary->count,
            'averageRating' => (float) ($reviewSummary->average ?? 0),
            'reviewRatingCounts' => $reviewRatingCounts,
            'hasReviewed' => $hasReviewed,
            'canReviewOrder' => $canReviewOrder,
            'recommendedProducts' => $recommendedProducts,
            'recommendedGameProducts' => $recommendedGameProducts,
            'recommendedItemCategories' => $recommendedItemCategories,
        ]);
    }

    /**
     * @param  array<int, int|string>  $excludedProductIds
     */
    private function recommendedGameProductsQuery(Product $product, array $excludedProductIds = []): Builder
    {
        return Product::query()
            ->leftJoinSub(
                $this->completedProductSalesQuery(),
                'product_sales',
                fn (JoinClause $join) => $join->on('product_sales.product_id', '=', 'products.id'),
            )
            ->where('products.status', 'active')
            ->where('products.id', '!=', $product->id)
            ->when($excludedProductIds !== [], fn (Builder $query) => $query->whereNotIn('products.id', $excludedProductIds))
            ->whereHas('variants', fn ($query) => $query
                ->where('status', 'active')
                ->where('stock', '>', 0))
            ->with([
                'gameCategory:id,name',
                'variants' => fn ($query) => $query
                    ->where('status', 'active')
                    ->select(['id', 'product_id', 'price', 'stock'])
                    ->orderBy('sort_order')
                    ->orderBy('id'),
            ])
            ->select('products.*')
            ->orderByRaw('COALESCE(product_sales.sold_quantity, 0) DESC')
            ->orderByDesc('products.is_featured')
            ->orderByDesc('products.created_at')
            ->orderByDesc('products.id');
    }

    private function completedProductSalesQuery(): Builder
    {
        return Product::query()
            ->join('order_items', 'order_items.product_id', '=', 'products.id')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status', 'completed')
            ->selectRaw("products.id as product_id, SUM(CASE WHEN orders.source = 'cashier' THEN order_items.quantity ELSE COALESCE(order_items.robux_amount, order_items.quantity) END) as sold_quantity")
            ->groupBy('products.id');
    }

    private function completedCategorySalesQuery(string $categoryForeignKey): Builder
    {
        return Product::query()
            ->join('order_items', 'order_items.product_id', '=', 'products.id')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('products.status', 'active')
            ->where('orders.status', 'completed')
            ->whereHas('variants', fn ($query) => $query
                ->where('status', 'active')
                ->where('stock', '>', 0))
            ->selectRaw('products.'.$categoryForeignKey." as category_id, SUM(CASE WHEN orders.source = 'cashier' THEN order_items.quantity ELSE COALESCE(order_items.robux_amount, order_items.quantity) END) as sold_quantity")
            ->groupBy('products.'.$categoryForeignKey);
    }
}
