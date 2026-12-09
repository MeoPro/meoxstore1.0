<?php

namespace App\Http\Controllers;

use App\Models\GameCategory;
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
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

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

    public function show(Request $request, string $productKey): View|RedirectResponse
    {
        $product = Product::query()->where('slug', $productKey)->first();
        if ($product === null && ctype_digit($productKey)) {
            $product = Product::query()->findOrFail((int) $productKey);
        }
        abort_if($product === null, 404);
        if (ctype_digit($productKey) && $product->slug !== $productKey) {
            return redirect()->route('product-details.show', ['product' => $product->slug], 301);
        }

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
        $hasManualMetaTitle = filled($product->meta_title);
        $hasManualMetaDescription = filled($product->meta_description);
        $metaTitle = $hasManualMetaTitle
            ? $product->meta_title
            : $this->seoTemplateRenderer->renderFirst([
                ...$subcategoryTitleTemplates,
                $product->itemCategory?->seo_title_template,
                $product->gameCategory?->seo_title_template,
                $globalSeoTemplates['product_title'],
            ], $seoValues);
        $metaDescription = $hasManualMetaDescription
            ? $product->meta_description
            : $this->seoTemplateRenderer->renderFirst([
                ...$subcategoryDescriptionTemplates,
                $product->itemCategory?->seo_description_template,
                $product->gameCategory?->seo_description_template,
                $globalSeoTemplates['product_description'],
            ], $seoValues);
        if (! $hasManualMetaTitle && filled($metaTitle)
            && ! Str::contains(Str::lower($metaTitle), Str::lower($product->localizedName()))) {
            $metaTitle = Str::limit(Str::squish($metaTitle), 88, '').' | '.$product->localizedName();
        }
        if (! $hasManualMetaDescription && filled($metaDescription)
            && ! Str::contains(Str::lower($metaDescription), Str::lower($product->localizedName()))) {
            $metaDescription = Str::squish(
                Str::limit(Str::squish($metaDescription), 180, '').' '
                .$product->localizedName().' '
                .Str::limit(Str::squish(strip_tags($productDescription)), 120, ''),
            );
        }
        $metaTitle ??= __('store.product_meta_title_fallback', [
            'product' => $product->localizedName(),
            'item' => $product->itemCategory?->localizedName() ?? '',
            'game' => $product->gameCategory?->name ?? '',
        ]);
        $metaDescription ??= Str::limit(Str::squish(strip_tags($productDescription)), 320);
        $metaTitle = Str::limit(Str::squish(strip_tags($metaTitle)), 120, '');
        $metaDescription = Str::limit(Str::squish(strip_tags($metaDescription)), 320, '');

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

        $recommendedGameCategories = GameCategory::query()
            ->leftJoinSub(
                $this->completedCategorySalesQuery('game_category_id'),
                'category_sales',
                fn (JoinClause $join) => $join->on('category_sales.category_id', '=', 'game_categories.id'),
            )
            ->where('game_categories.status', 'active')
            ->when($product->game_category_id !== null, fn (Builder $query) => $query
                ->where('game_categories.id', '!=', $product->game_category_id))
            ->whereHas('products', fn ($query) => $query
                ->where('status', 'active')
                ->whereHas('variants', $availableVariantsQuery))
            ->with(['products' => fn ($query) => $query
                ->where('status', 'active')
                ->whereNotNull('image')
                ->whereHas('variants', $availableVariantsQuery)
                ->select(['id', 'game_category_id', 'image'])
                ->limit(1)])
            ->orderByDesc('category_sales.sold_quantity')
            ->orderBy('game_categories.name')
            ->get(['game_categories.id', 'game_categories.name', 'game_categories.slug', 'game_categories.image']);

        $canonicalUrl = route('product-details.show', ['product' => $product->slug]);
        $schemaPrice = match ($selectedCurrency) {
            'myr' => $product->priceInMyr((float) $selectedVariant->price, $currencyRates),
            'usd' => $product->priceInUsd((float) $selectedVariant->price, $currencyRates),
            default => $product->priceInIdr((float) $selectedVariant->price, $currencyRates),
        };
        $productImageUrls = array_map(
            fn (string $imagePath): string => Storage::disk('public')->url($imagePath),
            $product->galleryImages(),
        );
        $productBreadcrumbs = [
            ['name' => __('store.home'), 'url' => route('home')],
            ['name' => __('store.shop'), 'url' => route('shop')],
        ];
        if ($product->gameCategory !== null) {
            $productBreadcrumbs[] = [
                'name' => $product->gameCategory->name,
                'url' => route('shop.category', ['game' => $product->gameCategory->slug]),
            ];
        }
        if ($product->itemCategory !== null) {
            $productBreadcrumbs[] = [
                'name' => $product->itemCategory->localizedName(),
                'url' => $product->gameCategory !== null
                    ? route('shop.category', [
                        'game' => $product->gameCategory->slug,
                        'item_category' => $product->itemCategory->slug,
                    ])
                    : route('shop', ['item_category' => $product->itemCategory->slug]),
            ];
        }
        foreach ($product->itemSubcategories as $itemSubcategory) {
            $productBreadcrumbs[] = [
                'name' => $itemSubcategory->localizedName(),
                'url' => $product->gameCategory !== null
                    ? route('shop.category', [
                        'game' => $product->gameCategory->slug,
                        'item_category' => $product->itemCategory?->slug,
                        'item_subcategory' => $itemSubcategory->slug,
                    ])
                    : route('shop', [
                        'item_category' => $product->itemCategory?->slug,
                        'item_subcategory' => $itemSubcategory->slug,
                    ]),
            ];
        }
        $productBreadcrumbs[] = [
            'name' => $product->localizedName(),
            'url' => $canonicalUrl,
        ];
        $breadcrumbSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(
                fn (array $breadcrumb, int $index): array => [
                    '@type' => 'ListItem',
                    'position' => $index + 1,
                    'name' => $breadcrumb['name'],
                    'item' => $breadcrumb['url'],
                ],
                $productBreadcrumbs,
                array_keys($productBreadcrumbs),
            ),
        ];
        $productSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product->localizedName(),
            'description' => Str::limit(Str::squish(strip_tags($productDescription)), 5000),
            'url' => $canonicalUrl,
            'image' => $productImageUrls,
            'category' => implode(' > ', array_filter([
                $product->gameCategory?->name,
                $product->itemCategory?->localizedName(),
                $product->itemSubcategories->first()?->localizedName(),
            ])),
            'offers' => [
                '@type' => 'Offer',
                'url' => $canonicalUrl,
                'priceCurrency' => strtoupper($selectedCurrency),
                'price' => number_format($schemaPrice, 2, '.', ''),
                'availability' => $selectedVariant->stock > 0
                    ? 'https://schema.org/InStock'
                    : 'https://schema.org/OutOfStock',
                'seller' => [
                    '@type' => 'Organization',
                    'name' => 'Meoxstore',
                ],
            ],
        ];
        if ($productImageUrls === []) {
            unset($productSchema['image']);
        }
        if ((int) $reviewSummary->count > 0) {
            $productSchema['aggregateRating'] = [
                '@type' => 'AggregateRating',
                'ratingValue' => number_format((float) $reviewSummary->average, 1, '.', ''),
                'reviewCount' => (int) $reviewSummary->count,
            ];
        }

        return view('product-details', [
            'product' => $product,
            'productDescription' => $productDescription,
            'metaDescription' => $metaDescription,
            'metaTitle' => $metaTitle,
            'canonicalUrl' => $canonicalUrl,
            'productImageUrls' => $productImageUrls,
            'productBreadcrumbs' => $productBreadcrumbs,
            'breadcrumbSchema' => $breadcrumbSchema,
            'productSchema' => $productSchema,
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
            'recommendedGameCategories' => $recommendedGameCategories,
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
