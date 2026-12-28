<?php

use App\Models\GameCategory;
use App\Models\ItemCategory;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductCurrencyRate;
use App\Models\ProductReview;
use App\Models\ProductVariant;
use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('preserves the shop product columns and uses flat pagination', function () {
    $product = Product::factory()->create([
        'name' => 'Grid item',
        'status' => 'active',
    ]);
    $product->variants()->firstOrFail()->update(['stock' => 2]);

    $this->get(route('shop'))
        ->assertOk()
        ->assertSee('.shop-product-list .trending-items { display: flex; }', false)
        ->assertDontSee('grid-template-columns: repeat(auto-fit, minmax(220px, 1fr))', false)
        ->assertSee('border-radius: 0', false)
        ->assertSee('Grid item');
});

it('shows active products with game category, image, and starting price', function () {
    $gameCategory = GameCategory::factory()->create(['name' => 'Fisch']);
    $itemCategory = ItemCategory::factory()->create(['name' => 'Rod']);
    $product = Product::factory()->create([
        'game_category_id' => $gameCategory->id,
        'item_category_id' => $itemCategory->id,
        'name' => 'Golden Rod',
        'status' => 'active',
    ]);
    $product->variants()->firstOrFail()->update(['price' => '40000.00', 'stock' => 3]);
    ProductVariant::factory()->for($product)->create([
        'name' => 'Premium Rod',
        'price' => '65000.00',
        'stock' => 2,
        'maximum_quantity' => 2,
    ]);
    Product::factory()->create(['name' => 'Draft Product', 'status' => 'draft']);

    $this->get(route('shop'))
        ->assertOk()
        ->assertViewHas('products', fn ($products): bool => $products->total() === 1)
        ->assertSee('Golden Rod')
        ->assertSee('Fisch')
        ->assertSee('<span class="category">Fisch</span>', false)
        ->assertSee('Rp 40,000')
        ->assertSee('shop-product-price-before--placeholder', false)
        ->assertSee(__('store.stock_count', ['count' => '5']))
        ->assertDontSee('Premium Rod')
        ->assertDontSee('<details class="shop-item-category-picker">', false)
        ->assertSee(route('shop.category', ['game' => $gameCategory->slug]), false)
        ->assertSee('data-shop-game-filters', false)
        ->assertSee('data-shop-game-category-link', false)
        ->assertDontSee('data-shop-item-filters', false)
        ->assertDontSee('data-shop-item-category-link', false)
        ->assertDontSee('<span class="category">Fisch / Rod', false)
        ->assertDontSee('data-shop-filter-group="item"', false)
        ->assertSee('class="product-currency-switch" data-shop-currency-switch', false)
        ->assertSee('data-shop-currency-indicator', false)
        ->assertSee('data-shop-currency="idr"', false)
        ->assertSee('data-myr="RM 11.10"', false)
        ->assertSee('data-usd="$2.65"', false)
        ->assertSee('data-shop-sort-menu', false)
        ->assertSee(__('store.sort_best_selling'))
        ->assertSee('name="sort" value="best_selling"', false)
        ->assertSee('class="shop-sort-option"', false)
        ->assertSee('https://wa.me/6285933875292', false)
        ->assertSee('placeholder="10,000"', false)
        ->assertSee('data-scroll-reveal style="--scroll-reveal-delay: 0ms"', false)
        ->assertSee(route('product-details.show', ['product' => $product->slug]), false)
        ->assertDontSee('data-cart-add', false)
        ->assertDontSee('shop-add-cart', false)
        ->assertDontSee('shop-buy', false)
        ->assertDontSee('shop-view-product', false)
        ->assertDontSee('Draft Product');
});

it('converts displayed Robux wording to Bobux without changing stored product text', function () {
    $product = Product::factory()->create([
        'name' => 'Robux account',
        'description' => 'Includes ROBUX items and robuxes.',
        'status' => 'active',
    ]);

    $this->get(route('product-details.show', $product))
        ->assertSee('Bobux account')
        ->assertSee('Includes Bobux items and robuxes.')
        ->assertDontSee('Robux account')
        ->assertDontSee('ROBUX');

    expect($product->getRawOriginal('name'))->toBe('Robux account')
        ->and($product->getRawOriginal('description'))->toBe('Includes ROBUX items and robuxes.');
});

it('renders inline search and asynchronous product filter forms', function () {
    Product::factory()->create();

    $this->get(route('shop'))
        ->assertOk()
        ->assertSee('<form id="shop-search-form"', false)
        ->assertSee('aria-controls="shop-search-form"', false)
        ->assertSee('data-shop-search-form data-shop-async-form', false)
        ->assertSee('data-shop-price-form data-shop-async-form', false)
        ->assertSee('data-shop-sort-form data-shop-async-form', false)
        ->assertDontSee('id="shop-search-panel"', false);

    $this->get(route('shop', ['search' => 'Kitsune']))
        ->assertOk()
        ->assertSee('name="clear_search" value="1"', false);
});

it('returns a handled not found response for invalid shop category paths', function () {
    $gameCategory = GameCategory::factory()->create(['name' => 'Blox Fruit']);
    $itemCategory = ItemCategory::factory()->create(['name' => 'Fruit']);
    $subcategory = ItemCategory::factory()->create([
        'name' => 'Paramecia',
        'parent_id' => $itemCategory->id,
    ]);
    $product = Product::factory()->create([
        'game_category_id' => $gameCategory->id,
        'item_category_id' => $itemCategory->id,
    ]);
    $product->itemSubcategories()->attach($subcategory);

    $this->get(route('shop.category', ['game' => 'missing-game']))
        ->assertNotFound()
        ->assertSee(__('store.not_found_title'));

    $this->get(route('shop.category', [
        'game' => $gameCategory->slug,
        'item_category' => 'missing-category',
    ]))->assertNotFound();

    $this->get(route('shop.category', [
        'game' => $gameCategory->slug,
        'item_category' => $itemCategory->slug,
        'item_subcategory' => 'missing-subcategory',
    ]))->assertNotFound();
});

it('includes selected item and game categories in the shop page title', function () {
    $this->travelTo(Carbon::parse('2026-11-15 12:00:00'));

    $gameCategory = GameCategory::factory()->create(['name' => 'Blox Fruit']);
    $itemCategory = ItemCategory::factory()->create(['name' => 'Akun']);
    Product::factory()->create([
        'game_category_id' => $gameCategory->id,
        'item_category_id' => $itemCategory->id,
        'status' => 'active',
    ]);

    $this->get(route('shop.category', [
        'game' => $gameCategory->slug,
        'item_category' => $itemCategory->slug,
    ]))
        ->assertSee('<title>Meoxstore - Akun Blox Fruit Store</title>', false)
        ->assertSee('<h3>Blox Fruit</h3>', false);
});

it('describes the game catalog and each filtered shop category level', function () {
    $gameCategory = GameCategory::factory()->create(['name' => 'Arcade Quest']);
    $itemCategory = ItemCategory::factory()->create(['name' => 'Gear Packs']);
    $subcategory = ItemCategory::factory()->create([
        'name' => 'Seasonal Packs',
        'parent_id' => $itemCategory->id,
    ]);
    $product = Product::factory()->create([
        'game_category_id' => $gameCategory->id,
        'item_category_id' => $itemCategory->id,
    ]);
    $product->itemSubcategories()->attach($subcategory);

    $this->get(route('games.index'))
        ->assertSee('name="description" content="'.e(__('store.games_meta_description')).'"', false);

    $this->get(route('shop'))
        ->assertSee('name="description" content="'.e(__('store.shop_meta_description')).'"', false);

    $this->get(route('shop.category', ['game' => $gameCategory->slug]))
        ->assertSee('name="description" content="'.e(__('store.shop_game_meta_description', [
            'game' => 'Arcade Quest',
        ])).'"', false);

    $this->get(route('shop', ['item_category' => $itemCategory->slug]))
        ->assertSee('name="description" content="'.e(__('store.shop_item_general_meta_description', [
            'item' => 'Gear Packs',
        ])).'"', false);

    $this->get(route('shop.category', [
        'game' => $gameCategory->slug,
        'item_category' => $itemCategory->slug,
        'item_subcategory' => $subcategory->slug,
    ]))
        ->assertSee('name="description" content="'.e(__('store.shop_subcategory_meta_description', [
            'subcategory' => 'Seasonal Packs',
            'item' => 'Gear Packs',
            'game' => 'Arcade Quest',
        ])).'"', false);
});

it('uses the global product description template in search metadata', function () {
    $gameCategory = GameCategory::factory()->create(['name' => 'Blox Fruit']);
    $itemCategory = ItemCategory::factory()->create(['name' => 'Joki']);
    $product = Product::factory()->create([
        'game_category_id' => $gameCategory->id,
        'item_category_id' => $itemCategory->id,
        'name' => 'Celestial Blade',
        'description' => 'A rare weapon with enhanced stats for your adventure.',
    ]);
    $product->variants()->update(['stock' => 3]);

    $this->get(route('product-details.show', $product))
        ->assertSee('name="description" content="'.e('Beli Celestial Blade Joki untuk game Blox Fruit di Meoxstore. Cek varian, harga, stok, dan detail pesanan sebelum membeli.').'"', false)
        ->assertSee('A rare weapon with enhanced stats for your adventure.');

    $productWithoutDescription = Product::factory()->create([
        'game_category_id' => $gameCategory->id,
        'item_category_id' => $itemCategory->id,
        'name' => 'Mystery Bundle',
        'description' => null,
    ]);

    $this->get(route('product-details.show', $productWithoutDescription))
        ->assertSee('name="description" content="'.e('Beli Mystery Bundle Joki untuk game Blox Fruit di Meoxstore. Cek varian, harga, stok, dan detail pesanan sebelum membeli.').'"', false);
});

it('uses manual product SEO metadata and escapes it in the page head', function () {
    $manualDescription = "<script>alert('x')</script> Manual SEO description for the product.";
    $product = Product::factory()->create([
        'name' => 'Manual SEO Product',
        'meta_description' => $manualDescription,
    ]);
    $product->variants()->update(['stock' => 3]);

    $this->get(route('product-details.show', $product))
        ->assertOk()
        ->assertSee("alert('x')", false)
        ->assertSee('Manual SEO description for the product.', false)
        ->assertDontSee('<script>alert(', false);
});

it('uses the most specific manual category description and falls back up the hierarchy', function () {
    $gameCategory = GameCategory::factory()->create([
        'name' => 'Arcade Quest',
        'meta_description' => 'Manual game page description.',
    ]);
    $itemCategory = ItemCategory::factory()->create([
        'name' => 'Gear Packs',
        'meta_description' => 'Manual item category description.',
    ]);
    $subcategory = ItemCategory::factory()->create([
        'name' => 'Seasonal Packs',
        'parent_id' => $itemCategory->id,
        'meta_description' => "<script>alert('x')</script> Manual subcategory description.",
    ]);
    $product = Product::factory()->create([
        'game_category_id' => $gameCategory->id,
        'item_category_id' => $itemCategory->id,
    ]);
    $product->itemSubcategories()->attach($subcategory);
    $route = route('shop.category', [
        'game' => $gameCategory->slug,
        'item_category' => $itemCategory->slug,
        'item_subcategory' => $subcategory->slug,
    ]);

    $this->get($route)
        ->assertSee("alert('x')", false)
        ->assertSee('Manual subcategory description.', false)
        ->assertDontSee('<script>alert(', false);

    $subcategory->update(['meta_description' => null]);
    $this->get($route)
        ->assertSee('name="description" content="Manual item category description."', false);

    $itemCategory->update(['meta_description' => null]);
    $this->get($route)
        ->assertSee('name="description" content="Manual game page description."', false);
});

it('keeps category descriptions separate from product SEO templates', function () {
    $gameCategory = GameCategory::factory()->create(['name' => 'Blox Fruits']);
    $itemCategory = ItemCategory::factory()->create([
        'name' => 'Joki',
        'meta_description' => 'Custom [kategori item] [nama produk] Blox Fruits terpercaya di MeoXStore.',
    ]);
    $subcategory = ItemCategory::factory()->create([
        'name' => 'Sea 3',
        'parent_id' => $itemCategory->id,
        'meta_description' => 'Layanan [kategori item] untuk [nama produk] di Blox Fruits.',
    ]);
    $product = Product::factory()->create([
        'game_category_id' => $gameCategory->id,
        'name' => 'Carry Sea 3',
        'item_category_id' => $itemCategory->id,
        'description' => 'A useful product description.',
    ]);
    $product->variants()->update(['stock' => 3]);
    $product->itemSubcategories()->attach($subcategory);

    $this->get(route('product-details.show', $product))
        ->assertSee('name="description" content="Beli Carry Sea 3 Joki untuk game Blox Fruits di Meoxstore. Cek varian, harga, stok, dan detail pesanan sebelum membeli."', false)
        ->assertSee('A useful product description.')
        ->assertDontSee('Layanan Sea 3 untuk Carry Sea 3 di Blox Fruits.');

    $product->update(['description' => null]);
    $this->get(route('product-details.show', $product))
        ->assertSee('name="description" content="Beli Carry Sea 3 Joki untuk game Blox Fruits di Meoxstore. Cek varian, harga, stok, dan detail pesanan sebelum membeli."', false)
        ->assertDontSee('Layanan Sea 3 untuk Carry Sea 3 di Blox Fruits.')
        ->assertDontSee('Custom Joki Carry Sea 3 Blox Fruits terpercaya di MeoXStore.');

    $this->get(route('shop', ['item_category' => $itemCategory->slug]))
        ->assertSee('name="description" content="Custom Joki produk Blox Fruits terpercaya di MeoXStore."', false);
});

it('renders a branded 404 page with available product recommendations', function () {
    $product = Product::factory()->create(['name' => '404 Recommended Product']);
    $product->variants()->update(['stock' => 2]);

    $this->get('/page-that-does-not-exist')
        ->assertNotFound()
        ->assertSee(__('store.not_found_title'))
        ->assertSee('<body class="storefront-page not-found-storefront-page">', false)
        ->assertSee('storefront-main-navigation', false)
        ->assertSee('vendor/jquery/jquery.min.js', false)
        ->assertSee('<section class="mt-5 home-trending-items"', false)
        ->assertSee('shop-product-card', false)
        ->assertSee('404 Recommended Product')
        ->assertSee(route('home'), false);
});

it('returns not found for obsolete deployment-directory URLs', function () {
    $this->get('/meoxstore_public/blog?campaign=legacy')
        ->assertNotFound();

    $this->get('/meoxstore_public')
        ->assertNotFound();

    $this->get('/meoxstore.com/')
        ->assertNotFound();
});

it('ranks daily picks by completed sales and includes cashier purchases', function () {
    $this->travelTo(Carbon::parse('2026-01-15 10:00:00'));
    $buyer = User::factory()->create();
    $olderProduct = Product::factory()->create(['name' => 'Older completed purchase']);
    $cashierProduct = Product::factory()->create(['name' => 'Latest cashier purchase']);
    $soldOutProduct = Product::factory()->create(['name' => 'Sold-out recent purchase']);
    $pendingProduct = Product::factory()->create(['name' => 'Pending purchase']);
    $products = [$olderProduct, $cashierProduct, $soldOutProduct, $pendingProduct];
    foreach ($products as $product) {
        $product->variants()->update([
            'stock' => $product->is($soldOutProduct) ? 0 : 10,
            'maximum_quantity' => 10,
        ]);
    }

    $recordPurchase = function (
        Product $product,
        string $status,
        ?string $completedAt,
        string $source = 'storefront',
        int $quantity = 1,
    ) use ($buyer): void {
        $order = Order::query()->create([
            'user_id' => $buyer->id,
            'status' => $status,
            'source' => $source,
            'total' => 500 * $quantity,
            'completed_at' => $completedAt,
        ]);
        $variant = $product->variants()->firstOrFail();
        $order->items()->create([
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'product_name' => $product->name,
            'variant_name' => $variant->name,
            'quantity' => $quantity,
            'unit_price' => 500,
        ]);
    };
    $recordPurchase($olderProduct, 'completed', '2026-01-15 09:00:00', quantity: 3);
    $recordPurchase($cashierProduct, 'completed', '2026-01-15 09:30:00', 'cashier', 5);
    $recordPurchase($soldOutProduct, 'completed', '2026-01-15 09:45:00', quantity: 10);
    $recordPurchase($pendingProduct, 'pending', null, quantity: 20);

    $this->get(route('home'))
        ->assertSee(__('store.daily_picks_title'))
        ->assertSee('data-daily-picks', false)
        ->assertViewHas('dailyPicks', fn ($dailyPicks): bool => $dailyPicks->modelKeys() === [
            $cashierProduct->id,
            $olderProduct->id,
        ]);

    $newestProduct = Product::factory()->create(['name' => 'New purchase after page load']);
    $newestProduct->variants()->update(['stock' => 10, 'maximum_quantity' => 10]);
    $this->travelTo(Carbon::parse('2026-01-15 10:01:00'));
    $recordPurchase($newestProduct, 'completed', now()->toDateTimeString(), quantity: 2);

    $this->get(route('home'))
        ->assertViewHas('dailyPicks', fn ($dailyPicks): bool => $dailyPicks->modelKeys() === [
            $cashierProduct->id,
            $olderProduct->id,
            $newestProduct->id,
        ]);
});

it('does not show a daily pick before any completed purchase', function () {
    $buyer = User::factory()->create();
    $product = Product::factory()->create(['name' => 'Pending only product']);
    $product->variants()->update(['stock' => 10, 'maximum_quantity' => 10]);
    $variant = $product->variants()->firstOrFail();
    $order = Order::query()->create([
        'user_id' => $buyer->id,
        'status' => 'pending',
        'total' => 500,
    ]);
    $order->items()->create([
        'product_id' => $product->id,
        'product_variant_id' => $variant->id,
        'product_name' => $product->name,
        'variant_name' => $variant->name,
        'quantity' => 1,
        'unit_price' => 500,
    ]);

    $this->get(route('home'))
        ->assertSee(__('store.daily_picks_empty'))
        ->assertViewHas('dailyPicks', fn ($dailyPicks): bool => $dailyPicks->isEmpty());
});

it('uses actual sales and review ratings for daily picks', function () {
    $this->travelTo(Carbon::parse('2026-01-15 10:00:00'));

    $buyer = User::factory()->create();
    $dailyPickProducts = Product::factory()->count(5)->create();
    $dailyPickProducts->each(fn (Product $product) => $product->variants()->update([
        'stock' => 10,
        'maximum_quantity' => 10,
    ]));
    $product = $dailyPickProducts->firstOrFail();
    $variant = $product->variants()->firstOrFail();

    $order = Order::query()->create([
        'user_id' => $buyer->id,
        'status' => 'completed',
        'total' => 30000,
    ]);
    $order->items()->create([
        'product_id' => $product->id,
        'product_variant_id' => $variant->id,
        'product_name' => $product->name,
        'variant_name' => $variant->name,
        'quantity' => 3,
        'unit_price' => 10000,
    ]);
    ProductReview::query()->create([
        'product_id' => $product->id,
        'user_id' => $buyer->id,
        'order_id' => $order->id,
        'rating' => 4,
        'comment' => 'A real review.',
    ]);
    $this->get(route('home'))
        ->assertViewHas('dailyPicks', function ($dailyPicks) use ($product): bool {
            $dailyPick = $dailyPicks->firstWhere('id', $product->id);

            return $dailyPick !== null
                && (int) $dailyPick->sold_quantity === 3
                && (float) $dailyPick->reviews_avg_rating === 4.0;
        });
});

it('shows ten best-selling products and removes the recent-purchases section from the homepage', function () {
    $this->travelTo(Carbon::parse('2026-01-15 10:00:00'));

    $buyer = User::factory()->create();
    $products = Product::factory()->count(12)->create();
    foreach ($products as $index => $product) {
        $product->variants()->update(['stock' => 10, 'maximum_quantity' => 10]);
        $quantity = 12 - $index;
        $order = Order::query()->create([
            'user_id' => $buyer->id,
            'status' => 'completed',
            'completed_at' => now()->subMinutes(12 - $index),
            'total' => 500 * $quantity,
        ]);
        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'variant_name' => 'Standard',
            'quantity' => $quantity,
            'unit_price' => 500,
        ]);
    }

    $latestProduct = $products[11];
    $repeatPurchase = Order::query()->create([
        'user_id' => $buyer->id,
        'status' => 'completed',
        'completed_at' => now(),
        'total' => 500,
    ]);
    $repeatPurchase->items()->create([
        'product_id' => $latestProduct->id,
        'product_name' => $latestProduct->name,
        'variant_name' => 'Standard',
        'quantity' => 1,
        'unit_price' => 500,
    ]);

    $pendingProduct = Product::factory()->create(['name' => 'Not a completed purchase']);
    $pendingProduct->variants()->update(['stock' => 10, 'maximum_quantity' => 10]);
    $pendingOrder = Order::query()->create([
        'user_id' => $buyer->id,
        'status' => 'pending',
        'total' => 500,
    ]);
    $pendingOrder->items()->create([
        'product_id' => $pendingProduct->id,
        'product_name' => $pendingProduct->name,
        'variant_name' => 'Standard',
        'quantity' => 1,
        'unit_price' => 500,
    ]);

    $response = $this->get(route('home'))
        ->assertSee(__('store.daily_picks_title'))
        ->assertSee('data-daily-picks', false)
        ->assertViewHas('dailyPicks', function ($dailyPicks) use ($products): bool {
            return $dailyPicks->count() === 10
                && $dailyPicks->modelKeys() === $products->take(10)->modelKeys();
        })
        ->assertDontSee('Not a completed purchase')
        ->assertDontSee('data-last-buy', false);

    expect(substr_count($response->getContent(), 'data-daily-picks'))
        ->toBe(1);
    $response->assertSee('@media (min-width: 1200px)', false)
        ->assertSee('.home-trending-items .trending-items { width: 20%; }', false);
});

it('limits mobile shop pagination to five page numbers with arrow-only controls', function () {
    Product::factory()->count(105)->create()->each(
        fn (Product $product) => $product->variants()->update(['stock' => 5, 'maximum_quantity' => 5]),
    );
    $mobilePageNumbers = static function (string $content): array {
        preg_match('/<ul class="pagination shop-pagination-mobile" data-shop-pagination-mobile>(.*?)<\/ul>/s', $content, $paginationMatch);
        expect($paginationMatch)->not->toBeEmpty();
        preg_match_all('/data-page-number="(\d+)"/', $paginationMatch[1], $pageMatches);

        return $pageMatches[1];
    };

    $firstPage = $this->get(route('shop'))
        ->assertOk()
        ->assertViewHas('products', fn ($products): bool => $products->total() === 105
            && $products->perPage() === 15
            && $products->count() === 15)
        ->assertSee('aria-label="Navigasi halaman"', false)
        ->assertSee('aria-label="&laquo; Previous"', false)
        ->assertSee('aria-label="Next &raquo;"', false)
        ->assertSee(route('shop', ['page' => 2]), false)
        ->assertSee('&rsaquo;</a>', false)
        ->assertDontSee('>Previous</a>', false)
        ->assertDontSee('>Next</a>', false);

    expect($mobilePageNumbers($firstPage->getContent()))->toBe(['1', '2', '3', '4', '7']);

    $middlePage = $this->get(route('shop', ['page' => 4]))->assertOk();
    expect($mobilePageNumbers($middlePage->getContent()))->toBe(['1', '3', '4', '5', '7']);

    $lastPage = $this->get(route('shop', ['page' => 7]))->assertOk();
    expect($mobilePageNumbers($lastPage->getContent()))->toBe(['1', '4', '5', '6', '7']);
});

it('uses the cheapest available variant for shop prices and price filters', function () {
    $soldOutProduct = Product::factory()->create(['name' => 'Sold-out fallback']);
    $soldOutProduct->variants()->firstOrFail()->update([
        'price' => '7000.00',
        'stock' => 0,
    ]);

    $middlePriceProduct = Product::factory()->create(['name' => 'Middle available']);
    $middlePriceProduct->variants()->firstOrFail()->update([
        'price' => '25000.00',
        'stock' => 2,
    ]);

    $availableVariantProduct = Product::factory()->create(['name' => 'Cheapest available variant']);
    $availableVariantProduct->variants()->firstOrFail()->update([
        'price' => '10000.00',
        'stock' => 0,
    ]);
    ProductVariant::factory()->for($availableVariantProduct)->create([
        'price' => '50000.00',
        'stock' => 3,
    ]);

    $this->get(route('shop', ['sort' => 'price_asc']))
        ->assertViewHas('products', fn ($products): bool => $products->getCollection()->pluck('name')->all() === [
            'Middle available',
            'Cheapest available variant',
            'Sold-out fallback',
        ])
        ->assertSee('Sold-out fallback')
        ->assertSee('data-idr="Rp 50,000"', false)
        ->assertDontSee('data-idr="Rp 10,000"', false);

    $this->get(route('shop', ['min_price' => '40000', 'max_price' => '60000']))
        ->assertViewHas('products', fn ($products): bool => $products->total() === 1)
        ->assertSee('Cheapest available variant')
        ->assertDontSee('Middle available');
});

it('shows active sold-out products in the shop while keeping them out of recommendations', function () {
    $buyer = User::factory()->create();
    $gameCategory = GameCategory::factory()->create(['name' => 'Sold-out game']);
    $itemCategory = ItemCategory::factory()->create(['name' => 'Sold-out category']);
    $product = Product::factory()->create([
        'name' => 'Sold-out review product',
        'game_category_id' => $gameCategory->id,
        'item_category_id' => $itemCategory->id,
    ]);
    $variant = $product->variants()->firstOrFail();
    $variant->update(['stock' => 0]);

    $order = Order::query()->create([
        'user_id' => $buyer->id,
        'status' => 'completed',
        'total' => '10000.00',
        'completed_at' => now(),
        'customer_completed_at' => now(),
    ]);
    $order->items()->create([
        'product_id' => $product->id,
        'product_variant_id' => $variant->id,
        'product_name' => $product->name,
        'variant_name' => $variant->name,
        'quantity' => 1,
        'unit_price' => '10000.00',
    ]);
    ProductReview::query()->create([
        'product_id' => $product->id,
        'user_id' => $buyer->id,
        'order_id' => $order->id,
        'rating' => 5,
        'comment' => 'Review remains available.',
    ]);

    $this->get(route('shop'))
        ->assertSee('Sold-out review product')
        ->assertSee(__('store.sold_out_badge'));

    $this->get(route('home'))
        ->assertDontSee('Sold-out review product')
        ->assertDontSee('Sold-out game')
        ->assertDontSee('Sold-out category');

    $this->get(route('games.index'))
        ->assertDontSee('Sold-out game');

    $this->get(route('product-details.show', $product))
        ->assertSee('Sold-out review product')
        ->assertSee('Review remains available.')
        ->assertSee('id="reviews"', false);

    $this->get(route('reviews.index'))
        ->assertOk()
        ->assertSee('Sold-out review product')
        ->assertSee('Review remains available.');

    $availableProduct = Product::factory()->create([
        'name' => 'Available related product',
        'game_category_id' => GameCategory::factory()->create(['name' => 'Available game'])->id,
        'item_category_id' => $itemCategory->id,
    ]);
    $availableProduct->variants()->update([
        'stock' => 10,
        'maximum_quantity' => 10,
    ]);

    $this->get(route('product-details.show', $availableProduct))
        ->assertSee('Available related product')
        ->assertSee('class="product-detail-description-card" aria-labelledby="product-description-heading" data-scroll-reveal', false)
        ->assertDontSee('Sold-out review product');
});

it('keeps sold account listings visible and opens their unavailable product details', function () {
    $gameCategory = GameCategory::factory()->create(['name' => 'Fisch']);
    $itemCategory = ItemCategory::factory()->create(['name' => 'Accounts']);
    $product = Product::factory()->create([
        'name' => 'Sold Fisch Account',
        'game_category_id' => $gameCategory->id,
        'item_category_id' => $itemCategory->id,
        'is_account_listing' => true,
    ]);
    $variant = $product->variants()->firstOrFail();
    $variant->update(['stock' => 0]);

    $this->get(route('shop', ['item_category' => $itemCategory->slug]))
        ->assertViewHas('products', fn ($products): bool => $products->contains('id', $product->id))
        ->assertSee($product->name)
        ->assertSee('is-sold-out', false)
        ->assertSee(__('store.sold_out_badge'));

    $this->get(route('product-details.show', ['product' => $product->slug]))
        ->assertOk()
        ->assertSee($product->name)
        ->assertSee('data-purchase-sheet-action="cart" data-order-submit disabled', false)
        ->assertSee('data-purchase-sheet-action="buy" data-order-submit disabled', false)
        ->assertSee('data-purchase-action="cart" data-order-submit disabled', false)
        ->assertSee('data-purchase-action="buy" data-order-submit disabled', false);
});

it('places sold account listings after available products when sorting by newest', function () {
    $availableProduct = Product::factory()->create([
        'name' => 'Available account listing',
        'is_account_listing' => true,
        'created_at' => '2026-01-01 10:00:00',
    ]);
    $availableProduct->variants()->update([
        'stock' => 5,
        'maximum_quantity' => 5,
    ]);

    $soldProduct = Product::factory()->create([
        'name' => 'Sold account listing',
        'is_account_listing' => true,
        'created_at' => '2026-01-02 10:00:00',
    ]);
    $soldProduct->variants()->update(['stock' => 0]);

    $this->get(route('shop', ['sort' => 'newest']))
        ->assertViewHas('products', fn ($products): bool => $products->getCollection()->pluck('id')->all() === [
            $availableProduct->id,
            $soldProduct->id,
        ]);
});

it('rejects sold account listings from the cart', function () {
    $product = Product::factory()->create(['is_account_listing' => true]);
    $variant = $product->variants()->firstOrFail();
    $variant->update(['stock' => 0]);

    $response = $this->postJson(route('cart.items.store'), [
        'variant_id' => $variant->id,
        'quantity' => 1,
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('quantity');

    $response->assertSessionMissing('cart');
});

it('rejects sold account listings from direct checkout', function () {
    $product = Product::factory()->create(['is_account_listing' => true]);
    $variant = $product->variants()->firstOrFail();
    $variant->update(['stock' => 0]);

    $response = $this->post(route('checkout.direct'), [
        'variant_id' => $variant->id,
        'quantity' => 1,
    ])->assertSessionHasErrors('quantity');

    $response->assertSessionMissing('checkout');
});

it('rounds converted product prices to the nearest five cents', function (string $idrPrice, string $expectedPrice) {
    ProductCurrencyRate::current()->update([
        'idr_per_myr' => '1000.0000',
        'idr_per_usd' => '1000.0000',
    ]);
    $product = Product::factory()->create(['status' => 'active']);
    $product->variants()->firstOrFail()->update(['price' => $idrPrice]);

    $this->get(route('product-details.show', ['product' => $product, 'currency' => 'myr']))
        ->assertSee('RM '.$expectedPrice);

    $this->get(route('product-details.show', ['product' => $product, 'currency' => 'usd']))
        ->assertSee('$'.$expectedPrice);
})->with([
    '11.11 rounds down' => ['11110.00', '11.10'],
    '11.12 rounds down' => ['11120.00', '11.10'],
    '11.13 rounds up' => ['11130.00', '11.15'],
]);

it('shows product badges on images and prices beneath product names', function () {
    $gameCategory = GameCategory::factory()->create(['name' => 'Blox Fruit']);
    $discountedProduct = Product::factory()->create([
        'game_category_id' => $gameCategory->id,
        'name' => 'Discounted Fruit',
        'badges' => ['discount', 'promo', 'hot'],
        'discount_percent' => 25,
        'is_featured' => true,
        'status' => 'active',
    ]);
    $discountedProduct->variants()->firstOrFail()->update(['price' => '40000.00']);
    $featuredProduct = Product::factory()->create([
        'game_category_id' => $gameCategory->id,
        'name' => 'Featured Fruit',
        'badges' => ['trending'],
        'is_featured' => true,
        'status' => 'active',
    ]);
    $availableProduct = Product::factory()->create([
        'game_category_id' => $gameCategory->id,
        'name' => 'Available Fruit',
        'status' => 'active',
    ]);

    $response = $this->get(route('shop'))
        ->assertOk()
        ->assertSee('Diskon 25%')
        ->assertSee('Promo')
        ->assertSee('Trending')
        ->assertSee('Hot')
        ->assertDontSee('Tersedia')
        ->assertSee('data-idr="Rp 30,000"', false)
        ->assertSee('data-idr="Rp 40,000"', false)
        ->assertDontSee('<span class="price"', false);

    expect($response->getContent())->toMatch(
        '/<h4>Discounted Fruit<\/h4>[\s\S]*?<div class="shop-product-price">/',
    );
});

it('shows the most purchased active items on the homepage using completed order quantities', function () {
    $buyer = User::factory()->create();
    $mostPurchased = Product::factory()->create([
        'name' => 'Most Purchased Item',
        'badges' => ['promo', 'discount'],
        'discount_percent' => 10,
        'status' => 'active',
    ]);
    $secondMostPurchased = Product::factory()->create([
        'name' => 'Second Most Purchased Item',
        'status' => 'active',
    ]);
    $pendingOnly = Product::factory()->create([
        'name' => 'Pending Only Item',
        'status' => 'active',
    ]);
    $inactive = Product::factory()->create([
        'name' => 'Inactive Item',
        'status' => 'inactive',
    ]);
    $mostPurchased->variants()->firstOrFail()->update(['price' => '1000.00', 'stock' => 8]);
    ProductVariant::factory()->for($mostPurchased)->create([
        'price' => '500.00',
        'stock' => 0,
    ]);

    $recordOrderItem = function (Product $product, string $status, int $quantity) use ($buyer): void {
        $variant = $product->variants()->firstOrFail();
        $order = Order::query()->create([
            'user_id' => $buyer->id,
            'status' => $status,
            'total' => 500,
        ]);
        $order->items()->create([
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'product_name' => $product->name,
            'variant_name' => $variant->name,
            'quantity' => $quantity,
            'unit_price' => 50,
        ]);
    };

    $recordOrderItem($mostPurchased, 'completed', 4);
    $recordOrderItem($mostPurchased, 'completed', 3);
    $recordOrderItem($mostPurchased, 'pending', 100);
    $recordOrderItem($secondMostPurchased, 'completed', 5);
    $recordOrderItem($pendingOnly, 'pending', 99);
    $recordOrderItem($inactive, 'completed', 50);

    $response = $this->get(route('home'))
        ->assertViewHas('trendingItems', fn ($items): bool => $items
            ->pluck('name')
            ->all() === ['Most Purchased Item', 'Second Most Purchased Item'])
        ->assertSee('Most Purchased Item')
        ->assertSee('Second Most Purchased Item')
        ->assertSee(__('store.sold_count', ['count' => '7']))
        ->assertSee(__('store.sold_count', ['count' => '5']))
        ->assertSee(__('store.badge_promo'))
        ->assertSee(__('store.discount_badge', ['percent' => '10']))
        ->assertSee('Rp 1,000')
        ->assertSee('Rp 900')
        ->assertDontSee('Rp 450')
        ->assertSee(__('store.stock_count', ['count' => '8']))
        ->assertSee(__('store.items_sold'))
        ->assertSee(__('store.home_system_online'))
        ->assertSee('62')
        ->assertSee('shop-product-rating')
        ->assertSee('shop-product-stats')
        ->assertSee('shop-product-price-before--placeholder', false)
        ->assertDontSee('Inactive Item')
        ->assertSee(__('store.trending_items_title'))
        ->assertSee(route('shop', ['sort' => 'best_selling']), false);

    expect($response->getContent())->toMatch(
        '/class="home-store-status[^"]*" role="status">.*?<\/div>\s*<div class="home-store-stats"/s',
    );
});

it('shows five best-selling products and links to the best-selling catalog', function () {
    $buyer = User::factory()->create();
    foreach (range(1, 6) as $rank) {
        $product = Product::factory()->create(['name' => 'Best seller '.$rank]);
        $variant = $product->variants()->firstOrFail();
        $variant->update(['stock' => 5]);

        $order = Order::query()->create([
            'user_id' => $buyer->id,
            'status' => 'completed',
            'total' => '10000.00',
        ]);
        $order->items()->create([
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'product_name' => $product->name,
            'variant_name' => $variant->name,
            'quantity' => 7 - $rank,
            'unit_price' => '10000.00',
        ]);
    }

    $this->get(route('home'))
        ->assertViewHas('trendingItems', fn ($items): bool => $items->pluck('name')->all() === [
            'Best seller 1',
            'Best seller 2',
            'Best seller 3',
            'Best seller 4',
            'Best seller 5',
        ])
        ->assertSee('Best seller 5')
        ->assertSee(route('shop', ['sort' => 'best_selling']), false);
});

it('shows localized store advantages on the homepage', function () {
    foreach ([
        'id' => [
            'Terpercaya',
            'Transaksi aman dan terjamin untuk setiap pengguna, dengan proses belanja jelas dan dukungan tim yang responsif.',
            'Cepat',
            'Proses transaksi dan layanan cepat tanpa menunggu lama, agar Anda segera menikmati game pilihan dengan nyaman.',
            'Harga Terjangkau',
            'Harga kompetitif dengan banyak pilihan produk game untuk beragam kebutuhan, preferensi, dan anggaran setiap pengguna.',
            'Layanan 24/7',
            'Tim kami siap membantu pengguna kapan pun dibutuhkan, dengan layanan responsif selama 24 jam penuh setiap hari.',
        ],
        'en' => [
            'Trusted',
            'Enjoy secure, reliable transactions through a clear checkout process designed for every user.',
            'Fast',
            'Fast transactions and helpful service let you enjoy your chosen game products sooner, without a long wait.',
            'Affordable Prices',
            'Competitive prices and a wide selection of game products support different needs, preferences, and budgets.',
            '24/7 Service',
            'Our team is ready to help whenever you need us, with responsive support available 24 hours a day, every day.',
        ],
        'ms' => [
            'Dipercayai',
            'Transaksi selamat dan terjamin untuk setiap pengguna, dengan proses pembelian yang jelas, mudah dan meyakinkan.',
            'Pantas',
            'Proses transaksi dan perkhidmatan pantas membantu anda menikmati produk game pilihan tanpa perlu menunggu lama.',
            'Harga Berpatutan',
            'Harga kompetitif dengan pelbagai pilihan produk game untuk memenuhi keperluan, pilihan dan bajet setiap pengguna.',
            'Perkhidmatan 24/7',
            'Pasukan kami sedia membantu pengguna apabila diperlukan, dengan sokongan responsif 24 jam sehari, setiap hari.',
        ],
    ] as $locale => $advantagesAndDescriptions) {
        $response = $this->withSession(['locale' => $locale])
            ->get(route('home'))
            ->assertOk();

        foreach (['fa-shield-alt', 'fa-bolt', 'fa-tags', 'fa-headset'] as $icon) {
            $response->assertSee($icon, false);
        }

        foreach ($advantagesAndDescriptions as $text) {
            $response->assertSee($text);
        }
    }
});

it('shows the count of paid and processing orders in the homepage statistics', function () {
    foreach (['payment_submitted', 'payment_confirmed', 'payment_confirmed'] as $status) {
        Order::query()->create([
            'status' => $status,
            'total' => '1000.00',
        ]);
    }

    Order::query()->create(['status' => 'pending', 'total' => '1000.00']);
    Order::query()->create(['status' => 'completed', 'total' => '1000.00']);
    Order::query()->create(['status' => 'cancelled', 'total' => '1000.00']);

    $this->get(route('home'))
        ->assertViewHas('activeOrderQueueCount', 3)
        ->assertSee(__('store.order_queue'))
        ->assertSee('.home-store-stats { background: rgba(255, 255, 255, .94); border: 1px solid rgba(255, 255, 255, .55); border-radius: 14px; display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); margin-top: 12px; max-width: 700px; padding: 14px 12px; }', false)
        ->assertSee('.home-store-stats > div { min-width: 0; padding: 6px 16px; text-align: center; }', false)
        ->assertSee('<strong class="home-store-stat-value" data-home-count-up data-count-target="3" data-count-suffix="">3</strong>', false)
        ->assertSee('home-mobile-intro', false)
        ->assertSee('data-home-banner-carousel', false)
        ->assertSee('class="home-following-sections"', false)
        ->assertSee('class="section most-played home-popular-games"', false)
        ->assertSee('.home-main-banner .home-banner-visual-column { order: 1; }', false)
        ->assertSee('.home-main-banner .home-banner-content-column { order: 2; }', false)
        ->assertSee('> .home-popular-games { margin-top: 0; order: -1;', false);
});

it('formats Bobux totals with compact localized units', function () {
    $product = Product::factory()->create();
    $variant = $product->variants()->firstOrFail();
    $order = Order::query()->create([
        'status' => 'completed',
        'total' => '1000.00',
    ]);
    $orderItem = $order->items()->create([
        'product_id' => $product->id,
        'product_variant_id' => $variant->id,
        'product_name' => $product->name,
        'variant_name' => $variant->name,
        'quantity' => 1,
        'unit_price' => '1000.00',
        'robux_amount' => '36000.00',
    ]);

    $this->get(route('home'))
        ->assertSee('36K Bobux');

    $orderItem->update(['robux_amount' => '3000000.00']);

    $this->get(route('home'))
        ->assertSee('3JT Bobux');

    $this->withSession(['locale' => 'en'])
        ->get(route('home'))
        ->assertSee('3M Bobux');
});

it('provides the raw Bobux total to the mobile homepage counter', function () {
    $product = Product::factory()->create();
    $variant = $product->variants()->firstOrFail();
    $order = Order::query()->create([
        'status' => 'completed',
        'total' => '1000.00',
    ]);
    $order->items()->create([
        'product_id' => $product->id,
        'product_variant_id' => $variant->id,
        'product_name' => $product->name,
        'variant_name' => $variant->name,
        'quantity' => 1,
        'unit_price' => '1000.00',
        'robux_amount' => '3000000.00',
    ]);

    $this->get(route('home'))
        ->assertViewHas('robuxSoldCount', 3000000.0)
        ->assertSee('data-count-target="3000000"', false);
});

it('shows best-selling game and item categories based on completed sales', function () {
    $buyer = User::factory()->create();
    $mostPurchasedGame = GameCategory::factory()->create(['name' => 'Most Purchased Game']);
    $secondMostPurchasedGame = GameCategory::factory()->create(['name' => 'Second Most Purchased Game']);
    $pendingOnlyGame = GameCategory::factory()->create(['name' => 'Pending Only Game']);
    $inactiveGame = GameCategory::factory()->create(['name' => 'Inactive Game', 'status' => 'inactive']);

    $mostPurchasedItemCategory = ItemCategory::factory()->create(['name' => 'Most Purchased Category']);
    $secondMostPurchasedItemCategory = ItemCategory::factory()->create(['name' => 'Second Most Purchased Category']);
    $pendingOnlyItemCategory = ItemCategory::factory()->create(['name' => 'Pending Only Category']);
    $inactiveItemCategory = ItemCategory::factory()->create(['name' => 'Inactive Category', 'status' => 'inactive']);

    $recordOrderItem = function (
        GameCategory $gameCategory,
        ItemCategory $itemCategory,
        string $productName,
        string $orderStatus,
        int $quantity,
        string $productStatus = 'active',
    ) use ($buyer): void {
        $product = Product::factory()->create([
            'game_category_id' => $gameCategory->id,
            'item_category_id' => $itemCategory->id,
            'name' => $productName,
            'status' => $productStatus,
        ]);
        $variant = $product->variants()->firstOrFail();
        if ($productStatus === 'active') {
            $variant->update([
                'stock' => 10,
                'maximum_quantity' => 10,
            ]);
        }
        $order = Order::query()->create([
            'user_id' => $buyer->id,
            'status' => $orderStatus,
            'total' => 500,
        ]);
        $order->items()->create([
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'product_name' => $product->name,
            'variant_name' => $variant->name,
            'quantity' => $quantity,
            'unit_price' => 50,
        ]);
    };

    $recordOrderItem($mostPurchasedGame, $mostPurchasedItemCategory, 'Most Purchased Product', 'completed', 5);
    $recordOrderItem($secondMostPurchasedGame, $mostPurchasedItemCategory, 'Second Game Product', 'completed', 4);
    $recordOrderItem($secondMostPurchasedGame, $secondMostPurchasedItemCategory, 'Second Category Product', 'completed', 3);
    $recordOrderItem($pendingOnlyGame, $pendingOnlyItemCategory, 'Pending Product', 'pending', 100);
    $recordOrderItem($inactiveGame, $inactiveItemCategory, 'Inactive Category Product', 'completed', 90);
    $recordOrderItem($mostPurchasedGame, $mostPurchasedItemCategory, 'Inactive Product', 'completed', 80, 'inactive');

    $this->get(route('home'))
        ->assertViewHas('bestSellingGameCategories', fn ($categories): bool => $categories
            ->pluck('name')
            ->all() === ['Second Most Purchased Game', 'Most Purchased Game'])
        ->assertViewHas('bestSellingItemCategories', fn ($categories): bool => $categories
            ->pluck('name')
            ->all() === ['Most Purchased Category', 'Second Most Purchased Category'])
        ->assertSee(__('store.best_selling_game_categories'))
        ->assertSee(__('store.best_selling_item_categories'))
        ->assertSee('class="home-category-card" data-scroll-reveal', false)
        ->assertSee(route('shop.category', ['game' => $secondMostPurchasedGame->slug]), false)
        ->assertSee(route('shop', ['item_category' => $mostPurchasedItemCategory->slug]), false)
        ->assertDontSee('Most Played')
        ->assertSee('Pending Only Game');
});

it('keeps purchasing actions and account forms on product details instead of product listings', function () {
    foreach (['Mobile Legends' => 'mobile_legends', 'Blox Fruit' => 'blox_fruit', 'Roblox' => 'roblox'] as $name => $purchaseType) {
        $gameCategory = GameCategory::factory()->create(['name' => $name]);
        Product::factory()->create([
            'game_category_id' => $gameCategory->id,
            'status' => 'active',
        ]);
    }

    $this->get(route('shop'))
        ->assertDontSee('data-cart-add', false)
        ->assertDontSee('data-purchase-dialog', false)
        ->assertDontSee('shop-add-cart', false)
        ->assertDontSee('shop-buy', false);

    $product = Product::query()->where('game_category_id', GameCategory::query()->where('name', 'Blox Fruit')->value('id'))->firstOrFail();

    $this->get(route('product-details.show', $product))
        ->assertSee('data-cart-add', false)
        ->assertSee('name="purchase_details[game_username]"', false)
        ->assertSee('name="seller_note"', false)
        ->assertDontSee('maxlength="1000"', false)
        ->assertSee('<label class="visually-hidden" for="order-quantity">'.__('store.quantity').'</label>', false)
        ->assertDontSee('<label for="order-quantity">'.__('store.quantity').'</label>', false)
        ->assertDontSee('name="contact_email"', false)
        ->assertDontSee('name="contact_phone"', false)
        ->assertSee('<nav class="main-nav"', false)
        ->assertDontSee('<div class="page-heading header-text">', false)
        ->assertSee('Beli');
});

it('escapes a custom account field label on the product details page', function () {
    $product = Product::factory()->create([
        'status' => 'active',
        'purchase_fields' => [
            ['key' => 'username', 'label' => '<script>alert("xss")</script>', 'type' => 'text'],
        ],
    ]);

    $this->get(route('product-details.show', $product))
        ->assertSee('&lt;script&gt;alert', false)
        ->assertDontSee('<script>alert("xss")</script>', false);
});

it('selects the cheapest active variant by default on the product details page', function () {
    $product = Product::factory()->create(['status' => 'active']);
    $product->variants()->firstOrFail()->update([
        'name' => 'Expensive variant',
        'price' => '65000.00',
        'stock' => 5,
        'maximum_quantity' => 5,
        'sort_order' => 1,
    ]);
    $cheapestVariant = ProductVariant::factory()->for($product)->create([
        'name' => 'Cheapest variant',
        'price' => '40000.00',
        'stock' => 5,
        'maximum_quantity' => 5,
        'sort_order' => 2,
    ]);

    $response = $this->get(route('product-details.show', $product));

    expect($response->getContent())->toMatch(
        '/<button(?=[^>]*value="'.$cheapestVariant->id.'")(?=[^>]*aria-pressed="true")[^>]*>/',
    );
});

it('shows other game categories on product details and links to that game shop', function () {
    $currentGame = GameCategory::factory()->create(['name' => 'Blox Fruit']);
    $otherGame = GameCategory::factory()->create(['name' => 'Roblox']);
    $currentCategory = ItemCategory::factory()->create([
        'name' => 'Fruit',
        'image' => 'categories/fruit.jpg',
    ]);
    $recommendedCategory = ItemCategory::factory()->create(['name' => 'Accessories']);
    $product = Product::factory()->create([
        'game_category_id' => $currentGame->id,
        'item_category_id' => $currentCategory->id,
        'name' => 'Current Fruit',
        'status' => 'active',
    ]);
    $recommendedProduct = Product::factory()->create([
        'game_category_id' => $otherGame->id,
        'item_category_id' => $recommendedCategory->id,
        'name' => 'Recommended Accessory',
        'status' => 'active',
    ]);
    $recommendedProduct->variants()->update([
        'stock' => 10,
        'maximum_quantity' => 10,
    ]);

    $this->get(route('product-details.show', ['product' => $product, 'currency' => 'usd']))
        ->assertSee(__('store.explore_other_games'))
        ->assertSee(__('store.recommended_game_categories'))
        ->assertSee($otherGame->name)
        ->assertSee(route('shop.category', ['game' => $otherGame->slug, 'currency' => 'usd']), false)
        ->assertDontSee('/storage/categories/fruit.jpg', false)
        ->assertDontSee('Explore more products')
        ->assertDontSee('Fruit</h3>', false);
});

it('includes the game category in the product page title', function () {
    $this->travelTo(Carbon::parse('2026-11-15 12:00:00'));

    $gameCategory = GameCategory::factory()->create(['name' => 'Blox Fruit']);
    $itemCategory = ItemCategory::factory()->create(['name' => 'Joki']);
    $product = Product::factory()->create([
        'game_category_id' => $gameCategory->id,
        'item_category_id' => $itemCategory->id,
        'name' => '100 Level',
        'status' => 'active',
    ]);

    $this->get(route('product-details.show', $product))
        ->assertSee('<title>Meoxstore - 100 Level Joki Blox Fruit</title>', false);
});

it('uses independent category fallbacks and dynamic placeholders for product metadata', function () {
    $this->travelTo(Carbon::parse('2026-11-15 12:00:00'));

    $gameCategory = GameCategory::factory()->create([
        'name' => 'Blox Fruit',
        'seo_title_template' => 'Game {product_name}',
        'seo_description_template' => 'Game description {product_name}',
    ]);
    $itemCategory = ItemCategory::factory()->create([
        'name' => 'Joki',
        'seo_title_template' => 'Category {product_name}',
        'seo_description_template' => 'Category description for {product_name}.',
    ]);
    $subcategory = ItemCategory::factory()->create([
        'name' => 'Sword Boost',
        'parent_id' => $itemCategory->id,
        'seo_title_template' => 'Subcategory {product_name} {month} {year}',
    ]);
    $product = Product::factory()->create([
        'game_category_id' => $gameCategory->id,
        'item_category_id' => $itemCategory->id,
        'name' => 'Farm Sword',
    ]);
    $product->itemSubcategories()->attach($subcategory);

    $this->get(route('product-details.show', $product))
        ->assertSee('<title>Subcategory Farm Sword November 2026</title>', false)
        ->assertSee('name="description" content="Category description for Farm Sword."', false);

    expect($product->fresh()->meta_title)->toBeNull()
        ->and($product->fresh()->meta_description)->toBeNull();
});

it('uses configurable global product templates when category templates are empty', function () {
    $this->travelTo(Carbon::parse('2026-11-15 12:00:00'));
    StoreSetting::current()->update([
        'seo_templates' => [
            'product_title' => 'Global {game_name} {product_name} {month} {year}',
            'product_description' => 'Global description for {product_name}.',
        ],
    ]);
    $gameCategory = GameCategory::factory()->create(['name' => 'Blox Fruit']);
    $itemCategory = ItemCategory::factory()->create(['name' => 'Joki']);
    $product = Product::factory()->create([
        'game_category_id' => $gameCategory->id,
        'item_category_id' => $itemCategory->id,
        'name' => 'Storm Sword',
    ]);

    $this->get(route('product-details.show', $product))
        ->assertSee('<title>Global Blox Fruit Storm Sword November 2026</title>', false)
        ->assertSee('name="description" content="Global description for Storm Sword."', false);
});

it('uses manual product metadata without replacing automatic metadata fields', function () {
    $this->travelTo(Carbon::parse('2026-11-15 12:00:00'));

    $gameCategory = GameCategory::factory()->create([
        'name' => 'Blox Fruit',
        'seo_title_template' => 'Automatic {product_name} {year}',
        'seo_description_template' => 'Automatic description for {product_name}.',
    ]);
    $product = Product::factory()->create([
        'game_category_id' => $gameCategory->id,
        'name' => 'Manual Sword',
        'meta_title' => 'Manual title',
    ]);

    $this->get(route('product-details.show', $product))
        ->assertSee('<title>Manual title</title>', false)
        ->assertSee('name="description" content="Automatic description for Manual Sword."', false);

    expect($product->fresh()->meta_title)->toBe('Manual title')
        ->and($product->fresh()->meta_description)->toBeNull();

    $productWithManualDescription = Product::factory()->create([
        'game_category_id' => $gameCategory->id,
        'name' => 'Second Sword',
        'meta_description' => 'Manual description.',
    ]);

    $this->get(route('product-details.show', $productWithManualDescription))
        ->assertSee('<title>Automatic Second Sword 2026</title>', false)
        ->assertSee('name="description" content="Manual description."', false);

    expect($productWithManualDescription->fresh()->meta_title)->toBeNull()
        ->and($productWithManualDescription->fresh()->meta_description)->toBe('Manual description.');
});

it('renders game-specific metadata on filtered shop pages', function () {
    $gameCategory = GameCategory::factory()->create([
        'name' => 'Blox Fruit',
        'seo_title_template' => 'Best items for {game_name}',
        'seo_description_template' => 'Browse trusted items for {game_name}.',
    ]);

    $this->get(route('shop.category', ['game' => $gameCategory->slug]))
        ->assertSee('<title>Best items for Blox Fruit</title>', false)
        ->assertSee('name="description" content="Browse trusted items for Blox Fruit."', false);
});

it('filters shop products by selected game and renders server-side item category links', function () {
    $bloxFruit = GameCategory::factory()->create(['name' => 'Blox Fruit']);
    $growtopia = GameCategory::factory()->create(['name' => 'Growtopia']);
    $fruit = ItemCategory::factory()->create(['name' => 'Fruit']);
    $lock = ItemCategory::factory()->create(['name' => 'Lock']);
    Product::factory()->create([
        'game_category_id' => $bloxFruit->id,
        'item_category_id' => $fruit->id,
        'name' => 'Kitsune',
        'status' => 'active',
    ]);
    Product::factory()->create([
        'game_category_id' => $growtopia->id,
        'item_category_id' => $lock->id,
        'name' => 'World Lock',
        'status' => 'active',
    ]);

    $this->get(route('shop', ['game' => $bloxFruit->id]))
        ->assertOk()
        ->assertViewHas('products', fn ($products): bool => $products->total() === 1)
        ->assertViewHas('selectedGameCategory', fn ($category): bool => $category?->is($bloxFruit) ?? false)
        ->assertSee('aria-current="page">Blox Fruit</span>', false)
        ->assertSee('Kitsune')
        ->assertSee(route('shop.category', ['game' => $bloxFruit->slug]), false)
        ->assertSee(e(route('shop.category', ['game' => $bloxFruit->slug, 'item_category' => $fruit->slug])), false)
        ->assertDontSee('data-shop-filter-group="item"', false)
        ->assertDontSee('<details class="shop-item-category-picker">', false)
        ->assertSee('data-shop-item-filters', false)
        ->assertSee('data-shop-item-category-link', false)
        ->assertSee(__('store.all_items'))
        ->assertSee('Buah')
        ->assertDontSee('World Lock')
        ->assertDontSee('data-shop-game-filters', false)
        ->assertDontSee('data-shop-filter-group="game"', false);
});

it('shows game-linked item categories before products are assigned', function () {
    $gameCategory = GameCategory::factory()->create(['name' => 'King Legacy']);
    $fruitCategory = ItemCategory::factory()->create(['name' => 'Fruit']);
    $gameCategory->itemCategories()->attach($fruitCategory);

    $this->get(route('shop', ['game' => $gameCategory->slug]))
        ->assertOk()
        ->assertSee(e(route('shop.category', [
            'game' => $gameCategory->slug,
            'item_category' => $fruitCategory->slug,
        ])), false)
        ->assertSee('data-shop-item-filters', false)
        ->assertSee('Buah');
});

it('uses name-based slugs for storefront filters and product detail links', function () {
    $gameCategory = GameCategory::factory()->create(['name' => 'Blox Fruit']);
    $itemCategory = ItemCategory::factory()->create(['name' => 'Melee Weapon']);
    $subcategory = ItemCategory::factory()->create([
        'name' => 'Legendary Dragon',
        'parent_id' => $itemCategory->id,
    ]);
    $product = Product::factory()->create([
        'game_category_id' => $gameCategory->id,
        'item_category_id' => $itemCategory->id,
        'name' => 'Buddha Fruit',
        'status' => 'active',
    ]);
    $product->itemSubcategories()->attach($subcategory);

    $this->get(route('shop.category', [
        'game' => 'blox-fruit',
        'item_category' => 'melee-weapon',
        'item_subcategory' => 'legendary-dragon',
    ]))
        ->assertViewHas('products', fn ($products): bool => $products->total() === 1
            && $products->first()->is($product))
        ->assertViewHas('selectedGameCategory', fn ($category): bool => $category?->is($gameCategory) ?? false)
        ->assertViewHas('selectedItemCategory', fn ($category): bool => $category?->is($itemCategory) ?? false)
        ->assertViewHas('selectedItemSubcategory', fn ($category): bool => $category?->is($subcategory) ?? false)
        ->assertSee('name="item_category" value="melee-weapon"', false)
        ->assertSee('name="item_subcategory" value="legendary-dragon"', false)
        ->assertSee('/shop/blox-fruit/melee-weapon/legendary-dragon', false)
        ->assertSee('/product-details/buddha-fruit', false);

    $this->get('/product-details/buddha-fruit')
        ->assertSee('Buddha Fruit');

    $this->get('/product-details/'.$product->id)
        ->assertSee('Buddha Fruit');
});

it('translates a product named Akun into the current storefront language', function () {
    $product = Product::factory()->create([
        'name' => 'Akun',
        'status' => 'active',
    ]);
    $product->variants()->update(['stock' => 1, 'maximum_quantity' => 1]);
    $this->withSession(['locale' => 'en'])
        ->get(route('product-details.show', $product))
        ->assertSee('<h1 class="product-detail-title">Account</h1>', false);

    $this->withSession(['locale' => 'ms'])
        ->get(route('product-details.show', $product))
        ->assertSee('<h1 class="product-detail-title">Akaun</h1>', false);
});

it('keeps generated storefront slugs unique when names normalize to the same value', function () {
    $firstGame = GameCategory::factory()->create(['name' => 'Game Name']);
    $secondGame = GameCategory::factory()->create(['name' => 'Game-Name']);
    $firstItemCategory = ItemCategory::factory()->create(['name' => 'Item Name']);
    $secondItemCategory = ItemCategory::factory()->create(['name' => 'Item-Name']);
    $firstProduct = Product::factory()->create(['name' => 'Product Name']);
    $secondProduct = Product::factory()->create(['name' => 'Product-Name']);

    expect($firstGame->slug)->toBe('game-name')
        ->and($secondGame->slug)->toBe('game-name-2')
        ->and($firstItemCategory->slug)->toBe('item-name')
        ->and($secondItemCategory->slug)->toBe('item-name-2')
        ->and($firstProduct->slug)->toBe('product-name')
        ->and($secondProduct->slug)->toBe('product-name-2');
});

it('shows game category filters but only products for the selected legacy item category', function () {
    $gameCategory = GameCategory::factory()->create(['name' => 'Blox Fruit']);
    $accountCategory = ItemCategory::factory()->create(['name' => 'Account']);
    $fruitCategory = ItemCategory::factory()->create(['name' => 'Fruit']);
    $accountSubcategory = ItemCategory::factory()->create([
        'name' => 'Premium',
        'parent_id' => $accountCategory->id,
    ]);
    $fruitSubcategory = ItemCategory::factory()->create([
        'name' => 'Legendary',
        'parent_id' => $fruitCategory->id,
    ]);
    Product::factory()->create([
        'game_category_id' => $gameCategory->id,
        'item_category_id' => $accountCategory->id,
        'status' => 'active',
    ])->itemSubcategories()->attach($accountSubcategory);
    Product::factory()->create([
        'game_category_id' => $gameCategory->id,
        'item_category_id' => $fruitCategory->id,
        'status' => 'active',
    ])->itemSubcategories()->attach($fruitSubcategory);

    $this->withSession(['locale' => 'en'])
        ->withHeaders([
            'Accept' => 'text/html',
            'X-Requested-With' => 'XMLHttpRequest',
        ])
        ->get(route('shop', ['game' => $gameCategory->id, 'item_category' => $accountCategory->id]))
        ->assertSee(__('store.all_items'))
        ->assertSee('data-shop-item-filters', false)
        ->assertSee('data-shop-item-category-link', false)
        ->assertDontSee('data-shop-game-filters', false)
        ->assertDontSee('data-shop-subcategory-filter-link', false)
        ->assertSee('Blox Fruit')
        ->assertViewHas('products', fn ($products): bool => $products->total() === 1)
        ->assertDontSee('Premium')
        ->assertDontSee('Legendary');

    $this->get(route('shop', ['game' => $gameCategory->id, 'item_category' => $fruitCategory->id]))
        ->assertSee(__('store.all_items'))
        ->assertSee('data-shop-item-filters', false)
        ->assertDontSee('data-shop-game-filters', false)
        ->assertDontSee('data-shop-subcategory-filter-link', false)
        ->assertViewHas('products', fn ($products): bool => $products->total() === 1)
        ->assertDontSee('Premium')
        ->assertDontSee('Legendary');
});

it('translates recognized item subcategories in the selected storefront language', function () {
    $gameCategory = GameCategory::factory()->create(['name' => 'Blox Fruit']);
    $itemCategory = ItemCategory::factory()->create(['name' => 'Joki']);
    $subcategories = collect(['Material', 'Melee', 'Sword', 'Gun', 'Premium', 'Legendary', 'Legendary Dragon'])->map(
        fn (string $name): ItemCategory => ItemCategory::factory()->create([
            'name' => $name,
            'parent_id' => $itemCategory->id,
        ]),
    );
    $product = Product::factory()->create([
        'game_category_id' => $gameCategory->id,
        'item_category_id' => $itemCategory->id,
        'status' => 'active',
    ]);
    $product->variants()->update(['stock' => 5, 'maximum_quantity' => 5]);
    $product->itemSubcategories()->attach($subcategories);
    $shopUrl = route('shop.category', [
        'game' => $gameCategory->slug,
        'item_category' => $itemCategory->slug,
    ]);

    $this->withSession(['locale' => 'en'])
        ->get($shopUrl)
        ->assertSee('Material')
        ->assertSee('Melee')
        ->assertSee('Sword')
        ->assertSee('Gun')
        ->assertSee('Premium')
        ->assertSee('Legendary')
        ->assertSee('Legendary Dragon');

    $this->withSession(['locale' => 'id'])
        ->get($shopUrl)
        ->assertSee('Material')
        ->assertSee('Serangan Jarak Dekat')
        ->assertSee('Pedang')
        ->assertSee('Senjata Api')
        ->assertSee('Premium')
        ->assertSee('Legendaris')
        ->assertSee('Naga Legendaris')
        ->assertDontSee('Melee');

    $this->withSession(['locale' => 'ms'])
        ->get($shopUrl)
        ->assertSee('Bahan')
        ->assertSee('Jarak Dekat')
        ->assertSee('Pedang')
        ->assertSee('Senjata Api')
        ->assertSee('Premium')
        ->assertSee('Legenda')
        ->assertSee('Naga Legenda');
});

it('translates known item category names in the selected storefront language', function () {
    $gameCategory = GameCategory::factory()->create(['name' => 'Blox Fruit']);

    foreach (['Account', 'Akun', 'Fruit', 'Item', 'Joki', 'Permanent', 'Skin', 'Mystery Category'] as $name) {
        $itemCategory = ItemCategory::factory()->create(['name' => $name]);
        Product::factory()->create([
            'game_category_id' => $gameCategory->id,
            'item_category_id' => $itemCategory->id,
            'status' => 'active',
        ]);
    }

    $this->withSession(['locale' => 'en'])
        ->get(route('shop.category', ['game' => $gameCategory->slug]))
        ->assertSee('Account')
        ->assertSee('Fruit')
        ->assertSee('Item')
        ->assertSee('Boost Service')
        ->assertSee('Permanent')
        ->assertSee('Skin')
        ->assertSee('Mystery Category');

    $this->withSession(['locale' => 'id'])
        ->get(route('shop.category', ['game' => $gameCategory->slug]))
        ->assertSee('Akun')
        ->assertSee('Buah')
        ->assertSee('Item')
        ->assertSee('Joki')
        ->assertSee('Permanen')
        ->assertSee('Skin')
        ->assertSee('Mystery Category');

    $this->withSession(['locale' => 'ms'])
        ->get(route('shop.category', ['game' => $gameCategory->slug]))
        ->assertSee('Akaun')
        ->assertSee('Buah')
        ->assertSee('Item')
        ->assertSee('Joki')
        ->assertSee('Kekal')
        ->assertSee('Skin')
        ->assertSee('Mystery Category');
});

it('filters shop results by a recommended item category', function () {
    $gameCategory = GameCategory::factory()->create(['name' => 'Blox Fruit']);
    $fruitCategory = ItemCategory::factory()->create(['name' => 'Fruit']);
    $accessoryCategory = ItemCategory::factory()->create(['name' => 'Accessories']);
    Product::factory()->create([
        'game_category_id' => $gameCategory->id,
        'item_category_id' => $fruitCategory->id,
        'name' => 'Kitsune Fruit',
        'status' => 'active',
    ]);
    Product::factory()->create([
        'game_category_id' => $gameCategory->id,
        'item_category_id' => $accessoryCategory->id,
        'name' => 'Rare Accessory',
        'status' => 'active',
    ]);

    $this->get(route('shop', ['game' => $gameCategory->id, 'item_category' => $accessoryCategory->id]))
        ->assertViewHas('products', fn ($products): bool => $products->total() === 1)
        ->assertViewHas('selectedItemCategory', fn ($category): bool => $category?->is($accessoryCategory) ?? false)
        ->assertSee('Rare Accessory')
        ->assertDontSee('Kitsune Fruit')
        ->assertSee(e(route('shop.category', ['game' => $gameCategory->slug, 'item_category' => $accessoryCategory->slug])), false);
});

it('filters products by the starting price within the selected item category', function () {
    $gameCategory = GameCategory::factory()->create(['name' => 'Blox Fruit']);
    $itemCategory = ItemCategory::factory()->create(['name' => 'Fruit']);
    $otherItemCategory = ItemCategory::factory()->create(['name' => 'Accessories']);
    $matchingProduct = Product::factory()->create([
        'game_category_id' => $gameCategory->id,
        'item_category_id' => $itemCategory->id,
        'name' => 'Kitsune Fruit',
    ]);
    $matchingProduct->variants()->firstOrFail()->update(['price' => '15000.00']);
    ProductVariant::factory()->for($matchingProduct)->create(['price' => '20000.00']);
    ProductVariant::factory()->for($matchingProduct)->create([
        'price' => '1000.00',
        'status' => 'inactive',
    ]);

    $belowRangeProduct = Product::factory()->create([
        'game_category_id' => $gameCategory->id,
        'item_category_id' => $itemCategory->id,
        'name' => 'Low Starting Price',
    ]);
    $belowRangeProduct->variants()->firstOrFail()->update(['price' => '9000.00']);
    ProductVariant::factory()->for($belowRangeProduct)->create(['price' => '18000.00']);
    Product::factory()->create([
        'game_category_id' => $gameCategory->id,
        'item_category_id' => $itemCategory->id,
        'name' => 'Above Price Range',
    ])->variants()->firstOrFail()->update(['price' => '30000.00']);
    Product::factory()->create([
        'game_category_id' => $gameCategory->id,
        'item_category_id' => $otherItemCategory->id,
        'name' => 'Different Item Category',
    ])->variants()->firstOrFail()->update(['price' => '15000.00']);

    $this->get(route('shop.category', [
        'game' => $gameCategory->slug,
        'item_category' => $itemCategory->id,
        'min_price' => '10000',
        'max_price' => '25000',
    ]))
        ->assertOk()
        ->assertViewHas('products', fn ($products): bool => $products->total() === 1)
        ->assertSee('Kitsune Fruit')
        ->assertSee('aria-controls="shop-search-form"', false)
        ->assertSee('aria-controls="shop-price-panel"', false)
        ->assertSee('aria-expanded="false"', false)
        ->assertSee('aria-hidden="true"', false)
        ->assertSee('data-shop-search-form', false)
        ->assertSee('data-shop-async-form', false)
        ->assertDontSee('Low Starting Price')
        ->assertDontSee('Above Price Range')
        ->assertDontSee('Different Item Category')
        ->assertSee('name="min_price"', false)
        ->assertSee('value="10000"', false)
        ->assertSee('name="max_price"', false)
        ->assertSee('value="25000"', false)
        ->assertSee(e(route('shop.category', [
            'game' => $gameCategory->slug,
            'item_category' => $itemCategory->slug,
            'min_price' => '10000',
            'max_price' => '25000',
        ])), false)
        ->assertSee(e(route('shop.category', [
            'game' => $gameCategory->slug,
            'item_category' => $otherItemCategory->slug,
            'min_price' => '10000',
            'max_price' => '25000',
        ])), false);
});

it('filters by the selected currency using the discounted item category price', function () {
    ProductCurrencyRate::current()->update([
        'idr_per_myr' => '1000.0000',
        'idr_per_usd' => '1000.0000',
        'idr_per_robux' => '100.0000',
    ]);
    $itemCategory = ItemCategory::factory()->create(['bobux_type' => 'gift_ingame']);
    $discountedProduct = Product::factory()->create([
        'item_category_id' => $itemCategory->id,
        'name' => 'Discounted Bobux',
        'discount_percent' => '20.00',
    ]);
    $discountedProduct->variants()->firstOrFail()->update(['price' => '100.00']);
    Product::factory()->create([
        'item_category_id' => $itemCategory->id,
        'name' => 'Outside Dollar Range',
    ])->variants()->firstOrFail()->update(['price' => '120.00']);

    $this->get(route('shop', [
        'currency' => 'usd',
        'item_category' => $itemCategory->id,
        'min_price' => '8',
        'max_price' => '8',
    ]))
        ->assertViewHas('products', fn ($products): bool => $products->total() === 1)
        ->assertSee('Discounted Bobux')
        ->assertSee('data-usd="$8.00"', false)
        ->assertSee('placeholder="1.00"', false)
        ->assertDontSee('Outside Dollar Range');

    $this->get(route('shop', [
        'currency' => 'myr',
        'item_category' => $itemCategory->id,
        'min_price' => '8',
        'max_price' => '8',
    ]))
        ->assertViewHas('products', fn ($products): bool => $products->total() === 1)
        ->assertSee('Discounted Bobux')
        ->assertSee('data-myr="RM 8.00"', false)
        ->assertSee('placeholder="10.00"', false)
        ->assertDontSee('Outside Dollar Range');
});

it('uses the dedicated Bobux via Send rate when filtering and displaying prices', function () {
    ProductCurrencyRate::current()->update([
        'idr_per_myr' => '1000.0000',
        'idr_per_usd' => '1000.0000',
        'idr_per_send_bobux' => '200.0000',
    ]);
    $itemCategory = ItemCategory::factory()->create([
        'bobux_type' => 'send',
        'uses_robux' => true,
    ]);
    $product = Product::factory()->create([
        'item_category_id' => $itemCategory->id,
        'name' => 'Bobux via Send product',
    ]);
    $product->variants()->firstOrFail()->update(['price' => '100.00']);

    $this->get(route('shop', [
        'currency' => 'usd',
        'item_category' => $itemCategory->id,
        'min_price' => '20',
        'max_price' => '20',
    ]))
        ->assertViewHas('products', fn ($products): bool => $products->contains('name', 'Bobux via Send product'))
        ->assertSee('Bobux via Send product')
        ->assertSee('data-usd="$20.00"', false);
});

it('sorts products by displayed starting price in the requested direction', function (string $sort, array $expectedNames) {
    $discountedProduct = Product::factory()->create([
        'name' => 'Discounted starting price',
        'discount_percent' => '50.00',
    ]);
    $discountedProduct->variants()->firstOrFail()->update(['price' => '20000.00']);
    ProductVariant::factory()->for($discountedProduct)->create(['price' => '30000.00']);

    $middlePriceProduct = Product::factory()->create(['name' => 'Middle starting price']);
    $middlePriceProduct->variants()->firstOrFail()->update(['price' => '12000.00']);

    $highestPriceProduct = Product::factory()->create(['name' => 'Highest starting price']);
    $highestPriceProduct->variants()->firstOrFail()->update(['price' => '40000.00']);

    $this->get(route('shop', ['sort' => $sort]))
        ->assertViewHas('selectedSort', $sort)
        ->assertViewHas('products', fn ($products): bool => $products->getCollection()->pluck('name')->all() === $expectedNames)
        ->assertSee('name="sort" value="'.$sort.'" aria-pressed="true"', false)
        ->assertSee(e(route('shop', ['sort' => $sort])), false);
})->with([
    'cheapest first' => ['price_asc', ['Discounted starting price', 'Middle starting price', 'Highest starting price']],
    'most expensive first' => ['price_desc', ['Highest starting price', 'Middle starting price', 'Discounted starting price']],
]);

it('defaults all and game-filtered listings to best-selling order', function () {
    $buyer = User::factory()->create();
    $gameCategory = GameCategory::factory()->create(['name' => 'Fisch']);
    $bestSellingProduct = Product::factory()->create([
        'name' => 'Best selling product',
        'game_category_id' => $gameCategory->id,
    ]);
    $secondBestSellingProduct = Product::factory()->create([
        'name' => 'Second best selling product',
        'game_category_id' => $gameCategory->id,
    ]);
    $pendingOnlyProduct = Product::factory()->create([
        'name' => 'Pending only product',
        'game_category_id' => $gameCategory->id,
    ]);

    $recordOrderItem = function (Product $product, string $status, int $quantity) use ($buyer): void {
        $variant = $product->variants()->firstOrFail();
        $order = Order::query()->create([
            'user_id' => $buyer->id,
            'status' => $status,
            'total' => 500,
        ]);
        $order->items()->create([
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'product_name' => $product->name,
            'variant_name' => $variant->name,
            'quantity' => $quantity,
            'unit_price' => 50,
        ]);
    };

    $recordOrderItem($bestSellingProduct, 'completed', 4);
    $recordOrderItem($bestSellingProduct, 'completed', 3);
    $recordOrderItem($secondBestSellingProduct, 'completed', 5);
    $recordOrderItem($pendingOnlyProduct, 'pending', 100);

    $expectedOrder = [
        'Best selling product',
        'Second best selling product',
        'Pending only product',
    ];

    $this->get(route('shop'))
        ->assertViewHas('selectedSort', 'best_selling')
        ->assertViewHas('products', fn ($products): bool => $products->getCollection()->pluck('name')->all() === $expectedOrder);

    $this->get(route('shop.category', ['game' => $gameCategory->slug]))
        ->assertViewHas('selectedSort', 'best_selling')
        ->assertViewHas('products', fn ($products): bool => $products->getCollection()->pluck('name')->all() === $expectedOrder);
});

it('sorts products newest first regardless of featured status', function () {
    Product::factory()->create([
        'name' => 'Featured older product',
        'is_featured' => true,
        'created_at' => '2026-01-01 10:00:00',
    ]);
    Product::factory()->create([
        'name' => 'Newest product',
        'is_featured' => false,
        'created_at' => '2026-01-03 10:00:00',
    ]);
    Product::factory()->create([
        'name' => 'Middle-aged product',
        'is_featured' => false,
        'created_at' => '2026-01-02 10:00:00',
    ]);

    $response = $this->get(route('shop', ['sort' => 'newest']))
        ->assertViewHas('selectedSort', 'newest');

    expect($response->viewData('products')->getCollection()->pluck('name')->all())->toBe([
        'Newest product',
        'Middle-aged product',
        'Featured older product',
    ]);
});

it('falls back to best-selling product order for unsupported sort options', function () {
    Product::factory()->create([
        'name' => 'Featured older product',
        'is_featured' => true,
        'created_at' => '2026-01-01 10:00:00',
    ]);
    Product::factory()->create([
        'name' => 'Newer regular product',
        'is_featured' => false,
        'created_at' => '2026-01-03 10:00:00',
    ]);

    $response = $this->get(route('shop', ['sort' => 'created_at desc']))
        ->assertViewHas('selectedSort', 'best_selling');

    expect($response->viewData('products')->getCollection()->pluck('name')->all())->toBe([
        'Newer regular product',
        'Featured older product',
    ]);
});

it('sorts USD prices using the displayed account listing fee', function () {
    ProductCurrencyRate::current()->update(['idr_per_usd' => '1000.0000']);
    $accountListing = Product::factory()->create([
        'name' => 'Account listing',
        'is_account_listing' => true,
    ]);
    $accountListing->variants()->firstOrFail()->update(['price' => '10000.00']);
    $regularProduct = Product::factory()->create(['name' => 'Regular product']);
    $regularProduct->variants()->firstOrFail()->update(['price' => '15000.00']);

    $this->get(route('shop', ['currency' => 'usd', 'sort' => 'price_asc']))
        ->assertViewHas('products', fn ($products): bool => $products->getCollection()->pluck('name')->all() === [
            'Regular product',
            'Account listing',
        ]);
});

it('includes the account listing fee when filtering USD prices', function () {
    ProductCurrencyRate::current()->update(['idr_per_usd' => '1000.0000']);
    $accountListing = Product::factory()->create([
        'name' => 'Priced Account Listing',
        'is_account_listing' => true,
    ]);
    $accountListing->variants()->firstOrFail()->update(['price' => '10000.00']);

    $this->get(route('shop', [
        'currency' => 'usd',
        'min_price' => '20',
        'max_price' => '20',
    ]))
        ->assertViewHas('products', fn ($products): bool => $products->total() === 1)
        ->assertSee('Priced Account Listing')
        ->assertSee('data-usd="$20.00"', false);
});

it('validates price bounds while allowing a single bound', function () {
    $this->get(route('shop', ['min_price' => '100', 'max_price' => '50']))
        ->assertSessionHasErrors(['max_price']);

    $this->get(route('shop', ['min_price' => '-1']))
        ->assertSessionHasErrors(['min_price']);

    $matchingProduct = Product::factory()->create(['name' => 'Below Maximum']);
    $matchingProduct->variants()->firstOrFail()->update(['price' => '50.00']);
    $excludedProduct = Product::factory()->create(['name' => 'Above Maximum']);
    $excludedProduct->variants()->firstOrFail()->update(['price' => '150.00']);

    $this->get(route('shop', ['max_price' => '100']))
        ->assertOk()
        ->assertViewHas('maximumPriceFilter', '100')
        ->assertViewHas('products', fn ($products): bool => $products->total() === 1)
        ->assertSee('Below Maximum')
        ->assertDontSee('Above Maximum');
});

it('searches products only within the selected item category', function () {
    $accountCategory = ItemCategory::factory()->create(['name' => 'Account']);
    $fruitCategory = ItemCategory::factory()->create(['name' => 'Fruit']);
    Product::factory()->create([
        'item_category_id' => $accountCategory->id,
        'name' => 'Account Kitsune',
        'status' => 'active',
    ]);
    Product::factory()->create([
        'item_category_id' => $accountCategory->id,
        'name' => 'Golden Fruit',
        'status' => 'active',
    ]);
    Product::factory()->create([
        'item_category_id' => $fruitCategory->id,
        'name' => 'Account Bundle',
        'status' => 'active',
    ]);

    $this->get(route('shop', ['search' => 'Account', 'item_category' => $accountCategory->id]))
        ->assertViewHas('products', fn ($products): bool => $products->total() === 1)
        ->assertViewHas('selectedItemCategory', fn ($category): bool => $category?->is($accountCategory) ?? false)
        ->assertViewHas('searchTerm', 'Account')
        ->assertSee('Account Kitsune')
        ->assertDontSee('Golden Fruit')
        ->assertDontSee('Account Bundle')
        ->assertSee('name="item_category" value="'.$accountCategory->slug.'"', false)
        ->assertSee('value="Account"', false);
});

it('searches Telegram account item categories in the product description', function () {
    $accountCategory = ItemCategory::factory()->create(['name' => 'Account']);
    $account = Product::factory()->create([
        'item_category_id' => $accountCategory->id,
        'name' => 'Blox Fruit Account - Player',
        'description' => "FRUIT : Kitsune\nMELEE : Saber",
        'is_account_listing' => true,
        'status' => 'active',
    ]);
    Product::factory()->create([
        'item_category_id' => $accountCategory->id,
        'name' => 'Another Account',
        'description' => 'Level 1000',
        'status' => 'active',
    ]);

    $this->get(route('shop', ['search' => 'MELEE']))
        ->assertViewHas('products', fn ($products): bool => $products->total() === 1)
        ->assertSee($account->name)
        ->assertDontSee('Another Account');
});

it('searches styled account category labels with ordinary text', function () {
    $accountCategory = ItemCategory::factory()->create(['name' => 'Account']);
    $account = Product::factory()->create([
        'item_category_id' => $accountCategory->id,
        'name' => 'Blox Fruit Account - Player',
        'description' => '➡️𝙈𝙀𝙇𝙀𝙀 : Saber',
        'is_account_listing' => true,
        'status' => 'active',
    ]);

    $this->get(route('shop', ['search' => 'melee']))
        ->assertViewHas('products', fn ($products): bool => $products->total() === 1)
        ->assertSee($account->name);
});

it('shows game categories on the shop page while preserving legacy cross-game item filtering', function () {
    $originalLocale = app()->getLocale();

    try {
        app()->setLocale('id');

        $firstGame = GameCategory::factory()->create(['name' => 'Growtopia']);
        $secondGame = GameCategory::factory()->create(['name' => 'Roblox']);
        $firstAccountCategory = ItemCategory::factory()->create(['name' => 'Account']);
        $secondAccountCategory = ItemCategory::factory()->create(['name' => 'Akun']);
        Product::factory()->create([
            'game_category_id' => $firstGame->id,
            'item_category_id' => $firstAccountCategory->id,
            'name' => 'Growtopia Account',
            'status' => 'active',
        ]);
        Product::factory()->create([
            'game_category_id' => $secondGame->id,
            'item_category_id' => $secondAccountCategory->id,
            'name' => 'Roblox Account',
            'status' => 'active',
        ]);

        $this->get(route('shop'))
            ->assertOk()
            ->assertSee('data-shop-game-filters', false)
            ->assertSee('Growtopia')
            ->assertSee('Roblox')
            ->assertDontSee('data-shop-item-filters', false)
            ->assertDontSee('data-shop-item-category-link', false)
            ->assertSee('Growtopia Account')
            ->assertSee('Roblox Account');

        $this->get(route('shop', ['item_category' => $firstAccountCategory->id]))
            ->assertViewHas('products', fn ($products): bool => $products->total() === 2)
            ->assertViewHas('selectedItemCategory', fn ($category): bool => $category?->is($firstAccountCategory) ?? false)
            ->assertSee('Growtopia Account')
            ->assertSee('Roblox Account');
    } finally {
        app()->setLocale($originalLocale);
    }
});

it('escapes the product search term in the search field', function () {
    Product::factory()->create([
        'name' => 'Available product',
        'status' => 'active',
    ]);
    $searchTerm = '<script>alert(1)</script>';

    $this->get(route('shop', ['search' => $searchTerm]))
        ->assertViewHas('products', fn ($products): bool => $products->total() === 0)
        ->assertSee('value="'.e($searchTerm).'"', false)
        ->assertDontSee($searchTerm, false);
});

it('rejects non-string storefront search queries', function () {
    $searchQuery = http_build_query(['search' => ['Account']]);

    $this->get(route('shop').'?'.$searchQuery)
        ->assertBadRequest();

    $this->get(route('games.index').'?'.$searchQuery)
        ->assertBadRequest();
});

it('searches the game catalog by game name', function () {
    $fisch = GameCategory::factory()->create(['name' => 'Fisch']);
    $bloxFruit = GameCategory::factory()->create(['name' => 'Blox Fruit']);
    Product::factory()->create([
        'game_category_id' => $fisch->id,
        'status' => 'active',
    ]);
    Product::factory()->create([
        'game_category_id' => $bloxFruit->id,
        'status' => 'active',
    ]);

    $this->get(route('games.index', ['search' => 'Fisch']))
        ->assertViewHas('games', fn ($games): bool => $games->pluck('id')->all() === [$fisch->id])
        ->assertViewHas('searchTerm', 'Fisch')
        ->assertSee('Fisch')
        ->assertDontSee('Blox Fruit</h2>', false)
        ->assertSee('value="Fisch"', false);
});

it('keeps the selected currency when switching game categories from the storefront menu', function () {
    $gameCategory = GameCategory::factory()->create(['name' => 'Roblox']);
    Product::factory()->create([
        'game_category_id' => $gameCategory->id,
        'status' => 'active',
    ]);

    $this->get(route('shop', ['currency' => 'myr']))
        ->assertSee(route('shop.category', ['game' => $gameCategory->slug, 'currency' => 'myr']))
        ->assertSee(route('games.index', ['currency' => 'myr']));
});

it('shows up to five available games in the storefront menu and links to the full game catalog', function () {
    $featuredGames = collect([
        '99 Nights in the Forest',
        'Blox Fruit',
        'Fisch',
        'Growtopia',
        'Roblox',
        'Zelda',
    ])->map(function (string $name): GameCategory {
        $gameCategory = GameCategory::factory()->create(['name' => $name]);
        $product = Product::factory()->create([
            'game_category_id' => $gameCategory->id,
            'status' => 'active',
        ]);
        $product->variants()->update([
            'stock' => 10,
            'maximum_quantity' => 10,
        ]);

        return $gameCategory;
    });

    $unavailableCategory = GameCategory::factory()->create(['name' => 'Unavailable Game']);
    $unavailableProduct = Product::factory()->create([
        'game_category_id' => $unavailableCategory->id,
        'status' => 'active',
    ]);
    $unavailableProduct->variants()->update(['status' => 'inactive']);

    $buyer = User::factory()->create();
    $recordSale = function (string $gameName, string $orderStatus, int $quantity) use ($featuredGames, $buyer): void {
        $gameCategory = $featuredGames->firstWhere('name', $gameName);
        $product = $gameCategory->products()->firstOrFail();
        $variant = $product->variants()->firstOrFail();
        $order = Order::query()->create([
            'user_id' => $buyer->id,
            'status' => $orderStatus,
            'total' => 500,
        ]);
        $order->items()->create([
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'product_name' => $product->name,
            'variant_name' => $variant->name,
            'quantity' => $quantity,
            'unit_price' => 50,
        ]);
    };
    $recordSale('Zelda', 'completed', 20);
    $recordSale('Fisch', 'completed', 15);
    $recordSale('Blox Fruit', 'completed', 10);
    $recordSale('Growtopia', 'completed', 5);
    $recordSale('99 Nights in the Forest', 'completed', 1);
    $recordSale('Roblox', 'pending', 100);

    $homeResponse = $this->get(route('home'));
    $homeResponse
        ->assertOk()
        ->assertSee('<title>Meoxstore - Game Store</title>', false)
        ->assertSee(asset('images/logo.png'), false)
        ->assertDontSee('LUGX Gaming Company')
        ->assertSee(__('store.our_shop_title'))
        ->assertSee(__('store.our_shop_heading'))
        ->assertSee(__('store.our_shop_description'))
        ->assertDontSee('Lorem ipsum')
        ->assertSee('data-storefront-shop-toggle', false)
        ->assertSee('class="storefront-shop-toggle"', false)
        ->assertSee('Game lainnya')
        ->assertSee(route('games.index'), false)
        ->assertSee(route('shop.category', ['game' => $featuredGames[0]->slug]), false)
        ->assertDontSee('Roblox')
        ->assertDontSee('Unavailable Game');
    $this->assertSame(
        1,
        preg_match(
            '/<ul class="storefront-shop-dropdown" id="storefront-shop-dropdown">(.*?)<\/ul>/s',
            $homeResponse->getContent(),
            $dropdownMatches,
        ),
    );
    preg_match_all(
        '/<a\b[^>]*data-shop-category-link[^>]*>\s*(.*?)\s*<\/a>/s',
        $dropdownMatches[1],
        $gameLinks,
    );
    expect(array_map('trim', $gameLinks[1]))->toBe([
        'Zelda',
        'Fisch',
        'Blox Fruit',
        'Growtopia',
        '99 Nights in the Forest',
    ]);
    $this->assertMatchesRegularExpression(
        '/<a href="'.preg_quote(route('games.index'), '/').'".*?>\s*'.preg_quote(__('store.shop'), '/').'\s*<\/a>/s',
        $homeResponse->getContent(),
    );
});

it('marks the selected game active in the storefront shop menu', function () {
    $gameCategory = GameCategory::factory()->create(['name' => 'Blox Fruit']);
    $product = Product::factory()->create([
        'game_category_id' => $gameCategory->id,
        'status' => 'active',
    ]);
    $product->variants()->update(['status' => 'active', 'stock' => 1, 'maximum_quantity' => 1]);

    $response = $this->get(route('shop.category', ['game' => $gameCategory->slug]));
    preg_match(
        '/<ul class="storefront-shop-dropdown" id="storefront-shop-dropdown">(.*?)<\/ul>/s',
        $response->getContent(),
        $dropdownMatches,
    );

    $response->assertSee('class="storefront-shop-trigger-row is-active"', false);
    $this->assertSame(1, preg_match('/aria-current="page"\s*>\s*Blox Fruit\s*<\/a>/', $dropdownMatches[1]));
    $this->assertSame(0, preg_match('/aria-current="page"\s*>\s*All\s*<\/a>/', $dropdownMatches[1]));
});

it('marks All active in the storefront shop menu only on the shop index', function () {
    $gameCategory = GameCategory::factory()->create(['name' => 'Blox Fruit']);
    $product = Product::factory()->create([
        'game_category_id' => $gameCategory->id,
        'status' => 'active',
    ]);
    $product->variants()->update(['status' => 'active', 'stock' => 1, 'maximum_quantity' => 1]);

    $response = $this->get(route('shop'));
    preg_match(
        '/<ul class="storefront-shop-dropdown" id="storefront-shop-dropdown">(.*?)<\/ul>/s',
        $response->getContent(),
        $dropdownMatches,
    );

    $this->assertSame(1, preg_match('/aria-current="page"\s*>\s*All\s*<\/a>/', $dropdownMatches[1]));
    $this->assertSame(0, preg_match('/aria-current="page"\s*>\s*Blox Fruit\s*<\/a>/', $dropdownMatches[1]));
});

it('shows storefront help links instead of placeholder contact information', function () {
    $this->get(route('contact'))
        ->assertOk()
        ->assertSee('Bantuan Meoxstore')
        ->assertSee('Pesanan dan pembayaran')
        ->assertSee('Informasi kontak')
        ->assertSee(route('shop'), false)
        ->assertSee(route('login'), false)
        ->assertSee(asset('images/logo.png'), false)
        ->assertSee('Sunny Isles Beach')
        ->assertSee(config('store.admin_email'))
        ->assertDontSee('lugx@contact.com')
        ->assertSee('google.com/maps');
});

it('lists all available games with an image and a link to their shop products', function () {
    $createAvailableProduct = function (array $attributes): Product {
        $product = Product::factory()->create($attributes);
        $product->variants()->update([
            'stock' => 10,
            'maximum_quantity' => 10,
        ]);

        return $product;
    };
    $bloxFruit = GameCategory::factory()->create([
        'name' => 'Blox Fruit',
        'image' => 'categories/blox-fruit.webp',
    ]);
    $createAvailableProduct([
        'game_category_id' => $bloxFruit->id,
        'name' => 'Kitsune',
        'status' => 'active',
    ]);
    $createAvailableProduct([
        'game_category_id' => $bloxFruit->id,
        'name' => 'Dragon',
        'status' => 'active',
    ]);
    $roblox = GameCategory::factory()->create(['name' => 'Roblox']);
    $createAvailableProduct([
        'game_category_id' => $roblox->id,
        'name' => 'Roblox Account',
        'image' => 'products/roblox.webp',
        'status' => 'active',
    ]);
    $fisch = GameCategory::factory()->create(['name' => 'Fisch']);
    $createAvailableProduct([
        'game_category_id' => $fisch->id,
        'name' => 'Fisch Rod',
        'status' => 'active',
    ]);
    $unavailableGame = GameCategory::factory()->create(['name' => 'Unavailable Game']);
    $unavailableProduct = Product::factory()->create([
        'game_category_id' => $unavailableGame->id,
        'status' => 'active',
    ]);
    $unavailableProduct->variants()->update(['status' => 'inactive']);

    $this->get(route('games.index'))
        ->assertOk()
        ->assertSee('Jelajahi semua game')
        ->assertSee('Blox Fruit')
        ->assertSee(__('store.buyer_protection'))
        ->assertSee(__('store.money_back_guarantee'))
        ->assertSee(__('store.customer_service_availability'))
        ->assertDontSee(__('store.account_security'))
        ->assertSee('Roblox')
        ->assertSee('Fisch')
        ->assertSee('2 produk tersedia')
        ->assertSee('/storage/categories/blox-fruit.webp')
        ->assertSee('/storage/products/roblox.webp')
        ->assertSee(route('shop.category', ['game' => $fisch->slug]), false)
        ->assertDontSee('Unavailable Game');
});

it('keeps a selected currency when choosing a game from the full game catalog', function () {
    $gameCategory = GameCategory::factory()->create(['name' => 'Roblox']);
    Product::factory()->create([
        'game_category_id' => $gameCategory->id,
        'status' => 'active',
    ]);

    $this->get(route('games.index', ['currency' => 'usd']))
        ->assertSee(route('shop.category', ['game' => $gameCategory->slug, 'currency' => 'usd']));
});

it('hides active products that have no active variants', function () {
    $product = Product::factory()->create([
        'name' => 'Unavailable Product',
        'status' => 'active',
    ]);
    $product->variants()->update(['status' => 'inactive']);

    $this->get(route('shop'))
        ->assertOk()
        ->assertSee('Produk belum tersedia')
        ->assertDontSee('Unavailable Product');
});

it('shows product details with active variants and safely rendered description', function () {
    $gameCategory = GameCategory::factory()->create(['name' => 'Blox Fruit']);
    $itemCategory = ItemCategory::factory()->create(['name' => 'Fruit']);
    $product = Product::factory()->create([
        'game_category_id' => $gameCategory->id,
        'item_category_id' => $itemCategory->id,
        'name' => 'Kitsune Fruit',
        'description' => '<script>alert("xss")</script>Rare in-game fruit.',
        'status' => 'active',
    ]);
    $product->variants()->firstOrFail()->update([
        'name' => 'Physical',
        'price' => '65000.00',
        'stock' => 4,
        'sort_order' => 2,
    ]);
    $cheapestVariant = ProductVariant::factory()->for($product)->create([
        'name' => 'Permanent',
        'price' => '40000.00',
        'stock' => 2,
        'sort_order' => 1,
    ]);
    ProductVariant::factory()->for($product)->create([
        'name' => 'Hidden variant',
        'status' => 'inactive',
    ]);

    $response = $this->get(route('product-details.show', $product));

    $response
        ->assertOk()
        ->assertSee('<nav class="product-detail-breadcrumb"', false)
        ->assertSeeInOrder([
            '<nav class="product-mobile-topbar"',
            '<nav class="product-detail-breadcrumb"',
            '<div class="product-detail-highlights">',
            '<section class="product-detail-mobile-benefits"',
            '<div class="product-detail-panel">',
            'data-product-price',
            '<div class="product-detail-summary">',
            '<div class="product-detail-rating"',
        ], false)
        ->assertSee('product-mobile-menu-trigger')
        ->assertSee('.product-mobile-topbar.header-hidden', false)
        ->assertSee('transition: transform .3s ease', false)
        ->assertSee('aria-label="Pilih mata uang"', false)
        ->assertSee('data-product-currency="idr"', false)
        ->assertSee('data-idr="Rp 40.000"', false)
        ->assertSee(__('store.buy_now_mobile'))
        ->assertDontSee('class="product-detail-discount"', false)
        ->assertSee(
            'class="product-detail-review-count" aria-label="'.e(__('store.review_count', ['count' => 0])).'"><span class="product-detail-review-count-desktop">('.e(__('store.review_count', ['count' => 0])).')</span><span class="product-detail-review-count-mobile">0</span></span>',
            false,
        )
        ->assertSee('class="row g-4 align-items-center"', false)
        ->assertSee('class="product-detail-rating-star"', false)
        ->assertSee('aria-current="page">Kitsune Fruit</li>', false)
        ->assertSee('href="'.route('shop.category', ['game' => $gameCategory->slug]).'">Blox Fruit</a>', false)
        ->assertSee('Kitsune Fruit')
        ->assertSee('Blox Fruit')
        ->assertDontSee('class="product-detail-category">Blox Fruit</span>', false)
        ->assertDontSee('<div class="product-detail-meta">', false)
        ->assertDontSee('<p class="product-purchase-product-name">Kitsune Fruit</p>', false)
        ->assertDontSee('Kategori item')
        ->assertSee('Rare in-game fruit.')
        ->assertSee('Physical')
        ->assertSee('Permanent')
        ->assertSee('data-cart-add', false)
        ->assertSee('name="purchase_details[game_username]"', false)
        ->assertDontSee('name="contact_email"', false)
        ->assertDontSee('name="contact_phone"', false)
        ->assertSee('fa-shopping-cart', false)
        ->assertSee('data-stock-error-label="Stok tidak cukup."', false)
        ->assertSee('Beli')
        ->assertSee('Rp 40.000')
        ->assertSee('data-product-variant', false)
        ->assertSee('id="product-description-copy"', false)
        ->assertDontSee('<select', false)
        ->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', false)
        ->assertDontSee('<script>alert("xss")</script>', false)
        ->assertDontSee('Hidden variant');

    expect(substr_count($response->getContent(), 'class="product-detail-rating-star"'))->toBe(1);

    expect($response->getContent())->toMatch(
        '/<button(?=[^>]*value="'.$cheapestVariant->id.'")(?=[^>]*aria-pressed="true")[^>]*>/',
    );
});

it('shows a translated discount badge and the discounted IDR price only for discounted products', function (string $locale, string $expectedDiscountBadge) {
    $product = Product::factory()->create([
        'name' => 'Discounted Fruit',
        'discount_percent' => 10,
    ]);
    $product->variants()->firstOrFail()->update([
        'price' => '8000.00',
        'stock' => 4,
    ]);

    $this->withSession(['locale' => $locale])
        ->get(route('product-details.show', $product->slug))
        ->assertSee('class="product-detail-discount">'.$expectedDiscountBadge.'</span>', false)
        ->assertSee('data-idr="Rp 7.200"', false)
        ->assertSee('>Rp 7.200</div>', false);
})->with([
    'Indonesian' => ['id', 'Diskon 10%'],
    'English' => ['en', '10% OFF'],
    'Malay' => ['ms', 'Diskaun 10%'],
]);

it('selects the cheapest in-stock variant and disables sold-out variants', function () {
    $product = Product::factory()->create(['name' => 'Stock-aware product']);
    $soldOutVariant = $product->variants()->firstOrFail();
    $soldOutVariant->update([
        'name' => 'Sold out',
        'price' => '10000.00',
        'stock' => 0,
    ]);
    $availableVariant = ProductVariant::factory()->for($product)->create([
        'name' => 'Available',
        'price' => '50000.00',
        'stock' => 2,
    ]);

    $response = $this->get(route('product-details.show', $product))
        ->assertSee('Rp 50.000')
        ->assertSee('aria-disabled="true"', false)
        ->assertSee('aria-disabled="false"', false);

    expect($response->getContent())
        ->toMatch('/<button(?=[^>]*value="'.$soldOutVariant->id.'")(?=[^>]*aria-pressed="false")(?=[^>]*disabled)[^>]*>/')
        ->and($response->getContent())
        ->toMatch('/<button(?=[^>]*value="'.$availableVariant->id.'")(?=[^>]*aria-pressed="true")[^>]*>/');
});

it('hides the only variant choice while keeping it selected for purchase', function () {
    $product = Product::factory()->create(['name' => 'Default variant product']);
    $variant = $product->variants()->firstOrFail();
    $variant->update([
        'name' => 'Physical',
        'price' => '25000.00',
        'stock' => 10,
    ]);

    $this->get(route('product-details.show', $product))
        ->assertOk()
        ->assertSee('class="product-detail-variants d-none"', false)
        ->assertSee('data-product-variant', false)
        ->assertSee('name="variant_id" value="'.$variant->id.'"', false)
        ->assertSee('data-product-stock', false);
});

it('formats existing account listing category labels on the product page', function () {
    $product = Product::factory()->create([
        'name' => 'Account with categorized items',
        'description' => "➡️MELEE : Combat\n➡️SWORD : Koko\n➡️GUN : Kabucha",
        'is_account_listing' => true,
    ]);

    $this->get(route('product-details.show', $product))
        ->assertSee('➡️𝙈𝙀𝙇𝙀𝙀 : Combat')
        ->assertSee('➡️𝙎𝙒𝙊𝙍𝘿 : Koko')
        ->assertSee('➡️𝙂𝙐𝙉 : Kabucha')
        ->assertDontSee('➡️MELEE : Combat');
});

it('shows secondary account images without repeating the main photo', function () {
    $product = Product::factory()->create([
        'is_account_listing' => true,
        'images' => ['products/account-main.jpg', 'products/account-example.jpg'],
    ]);

    $this->get(route('product-details.show', $product))
        ->assertSeeInOrder([
            '<nav class="product-detail-breadcrumb"',
            '<div class="product-detail-highlights">',
            '<ul class="product-detail-account-features"',
            '<div class="product-detail-panel">',
            'data-product-price',
            '<div class="product-detail-summary">',
            '<div class="product-detail-rating"',
        ], false)
        ->assertSee('class="row g-4 align-items-start"', false)
        ->assertSee('class="product-detail-title mt-0"', false)
        ->assertDontSee(__('store.account_image_examples'))
        ->assertSee(__('store.account_security'))
        ->assertSee(__('store.account_anti_hackback'))
        ->assertSee(__('store.account_full_selection'))
        ->assertSee('fa-shield', false)
        ->assertSee('fa-user-secret', false)
        ->assertSee('fa-check-circle', false)
        ->assertSee('data-product-gallery-thumbnail', false)
        ->assertSee('products/account-example.jpg')
        ->assertDontSee('data-image-url="'.Storage::disk('public')->url('products/account-main.jpg').'"', false);
});

it('shows account features for products in an account category', function () {
    $accountCategory = ItemCategory::factory()->create(['name' => 'Account']);
    $product = Product::factory()->create([
        'item_category_id' => $accountCategory->id,
        'is_account_listing' => false,
    ]);

    $this->get(route('product-details.show', $product))
        ->assertSee(__('store.account_security'))
        ->assertSee(__('store.account_anti_hackback'))
        ->assertSee(__('store.account_full_selection'));
});

it('shows a collapsible long description', function () {
    $product = Product::factory()->create([
        'description' => str_repeat('Detailed product information. ', 20),
    ]);

    $this->get(route('product-details.show', $product))
        ->assertSee(__('store.show_more'))
        ->assertSee('data-product-description-toggle', false)
        ->assertSee('class="product-detail-description-copy "', false);
});

it('shows review rating distribution and latest reviews before recommendations', function () {
    $product = Product::factory()->create([
        'item_category_id' => ItemCategory::factory()->create(['name' => 'Fruit'])->id,
    ]);
    $recommendedProduct = Product::factory()->create([
        'game_category_id' => $product->game_category_id,
        'item_category_id' => $product->item_category_id,
    ]);

    foreach ([
        ['rating' => 5, 'comment' => 'Five star review', 'is_hidden' => false],
        ['rating' => 3, 'comment' => 'Three star review', 'is_hidden' => false],
        ['rating' => 1, 'comment' => 'Hidden review', 'is_hidden' => true],
    ] as $reviewData) {
        $buyer = User::factory()->create(['is_admin' => false]);
        $order = Order::query()->create([
            'user_id' => $buyer->id,
            'status' => 'completed',
            'total' => '10000.00',
            'completed_at' => now(),
            'customer_completed_at' => now(),
        ]);
        ProductReview::query()->create([
            'product_id' => $product->id,
            'user_id' => $buyer->id,
            'order_id' => $order->id,
            'rating' => $reviewData['rating'],
            'comment' => $reviewData['comment'],
            'is_hidden' => $reviewData['is_hidden'],
        ]);
    }

    $this->get(route('product-details.show', $product))
        ->assertSeeInOrder([
            'class="product-detail-buy"',
            'id="reviews"',
            'id="item-recommendations-heading"',
        ], false)
        ->assertSee('4.0')
        ->assertSee('data-rating-row="5" data-rating-count="1"', false)
        ->assertSee('data-rating-row="3" data-rating-count="1"', false)
        ->assertSee('Five star review')
        ->assertSee('Three star review')
        ->assertDontSee('Hidden review');
});

it('orders recommended game products and game categories by completed sales in carousels', function () {
    $currentGame = GameCategory::factory()->create(['name' => 'Current game']);
    $currentItemCategory = ItemCategory::factory()->create(['name' => 'Current category']);
    Product::factory()->create([
        'game_category_id' => $currentGame->id,
        'item_category_id' => $currentItemCategory->id,
    ]);

    $popularGame = GameCategory::factory()->create(['name' => 'Popular game']);
    $popularItemCategory = ItemCategory::factory()->create(['name' => 'Account']);
    $popularProduct = Product::factory()->create([
        'game_category_id' => $popularGame->id,
        'item_category_id' => $popularItemCategory->id,
    ]);
    $secondGame = GameCategory::factory()->create(['name' => 'Second game']);
    $secondItemCategory = ItemCategory::factory()->create(['name' => 'Second category']);
    $secondProduct = Product::factory()->create([
        'game_category_id' => $secondGame->id,
        'item_category_id' => $secondItemCategory->id,
    ]);
    $duplicatePopularItemCategory = ItemCategory::factory()->create(['name' => 'Akun']);
    $duplicatePopularProduct = Product::factory()->create([
        'game_category_id' => $secondGame->id,
        'item_category_id' => $duplicatePopularItemCategory->id,
    ]);

    $unsoldGame = GameCategory::factory()->create(['name' => 'Unsold game']);
    $unsoldItemCategory = ItemCategory::factory()->create(['name' => 'Unsold category']);
    $unsoldProduct = Product::factory()->create([
        'game_category_id' => $unsoldGame->id,
        'item_category_id' => $unsoldItemCategory->id,
    ]);
    foreach ([$popularProduct, $secondProduct, $duplicatePopularProduct, $unsoldProduct] as $availableProduct) {
        $availableProduct->variants()->update([
            'stock' => 10,
            'maximum_quantity' => 10,
        ]);
    }

    $buyer = User::factory()->create();
    $recordSale = function (Product $product, int $quantity) use ($buyer): void {
        $variant = $product->variants()->firstOrFail();
        $order = Order::query()->create([
            'user_id' => $buyer->id,
            'status' => 'completed',
            'total' => 500,
        ]);
        $order->items()->create([
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'product_name' => $product->name,
            'variant_name' => $variant->name,
            'quantity' => $quantity,
            'unit_price' => 50,
        ]);
    };
    $recordSale($popularProduct, 8);
    $recordSale($secondProduct, 3);
    $recordSale($duplicatePopularProduct, 2);

    $this->get(route('product-details.show', Product::query()->where('game_category_id', $currentGame->id)->firstOrFail()))
        ->assertViewHas('recommendedGameProducts', fn ($products): bool => $products->pluck('id')->all() === [
            $popularProduct->id,
            $secondProduct->id,
            $duplicatePopularProduct->id,
        ])
        ->assertViewHas('recommendedGameCategories', fn ($categories): bool => $categories->pluck('id')->all() === [
            $popularGame->id,
            $secondGame->id,
            $unsoldGame->id,
        ])
        ->assertSee('id="recommended-game-products-track"', false)
        ->assertSee('id="game-product-recommendations-heading"', false)
        ->assertSee('id="recommended-game-categories-track"', false)
        ->assertSee('data-recommendation-next', false)
        ->assertSee(__('store.carousel_next'));
});

it('prioritizes best-selling products from the same game and fills recommendations to three', function () {
    $currentGame = GameCategory::factory()->create();
    $currentProduct = Product::factory()->create(['game_category_id' => $currentGame->id]);
    $sameGameBestSeller = Product::factory()->create(['game_category_id' => $currentGame->id]);
    $sameGameSecondBestSeller = Product::factory()->create(['game_category_id' => $currentGame->id]);

    $otherGame = GameCategory::factory()->create();
    $otherGameBestSeller = Product::factory()->create(['game_category_id' => $otherGame->id]);
    Product::factory()->create(['game_category_id' => $otherGame->id]);
    foreach ([$sameGameBestSeller, $sameGameSecondBestSeller, $otherGameBestSeller] as $availableProduct) {
        $availableProduct->variants()->update([
            'stock' => 10,
            'maximum_quantity' => 10,
        ]);
    }

    $buyer = User::factory()->create();
    $recordSale = function (Product $product, int $quantity) use ($buyer): void {
        $variant = $product->variants()->firstOrFail();
        $order = Order::query()->create([
            'user_id' => $buyer->id,
            'status' => 'completed',
            'total' => 500,
        ]);
        $order->items()->create([
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'product_name' => $product->name,
            'variant_name' => $variant->name,
            'quantity' => $quantity,
            'unit_price' => 50,
        ]);
    };
    $recordSale($sameGameBestSeller, 10);
    $recordSale($sameGameSecondBestSeller, 4);
    $recordSale($otherGameBestSeller, 8);

    $this->get(route('product-details.show', $currentProduct))
        ->assertViewHas('recommendedGameProducts', fn ($products): bool => $products->pluck('id')->all() === [
            $sameGameBestSeller->id,
            $sameGameSecondBestSeller->id,
            $otherGameBestSeller->id,
        ]);
});

it('does not add products from other games when three same-game recommendations exist', function () {
    $currentGame = GameCategory::factory()->create();
    $currentProduct = Product::factory()->create(['game_category_id' => $currentGame->id]);
    $sameGameProducts = Product::factory()->count(3)->create(['game_category_id' => $currentGame->id]);
    $otherGame = GameCategory::factory()->create();
    $otherGameProduct = Product::factory()->create(['game_category_id' => $otherGame->id]);
    foreach ($sameGameProducts->push($otherGameProduct) as $availableProduct) {
        $availableProduct->variants()->update([
            'stock' => 10,
            'maximum_quantity' => 10,
        ]);
    }

    $this->get(route('product-details.show', $currentProduct))
        ->assertViewHas('recommendedGameProducts', fn ($products): bool => $products->count() === 3
            && $products->every(fn (Product $product): bool => $product->game_category_id === $currentGame->id))
        ->assertDontSee($otherGameProduct->name);
});

it('redirects the default product details page to the first active product', function () {
    $product = Product::factory()->create([
        'name' => 'Featured Fruit',
        'status' => 'active',
        'is_featured' => true,
    ]);
    $product->variants()->update([
        'stock' => 10,
        'maximum_quantity' => 10,
    ]);
    $soldOutFeaturedProduct = Product::factory()->create([
        'name' => 'Sold-out featured fruit',
        'status' => 'active',
        'is_featured' => true,
    ]);
    $soldOutFeaturedProduct->variants()->update([
        'stock' => 0,
        'maximum_quantity' => 0,
    ]);

    $this->get(route('product-details'))
        ->assertRedirect(route('product-details.show', ['product' => $product->slug]));
});

it('does not show inactive products or products without active variants', function () {
    $inactiveProduct = Product::factory()->create([
        'name' => 'Inactive Product',
        'status' => 'inactive',
    ]);
    $unavailableProduct = Product::factory()->create([
        'name' => 'Unavailable Product',
        'status' => 'active',
    ]);
    $unavailableProduct->variants()->update(['status' => 'inactive']);

    $this->get(route('product-details.show', $inactiveProduct))
        ->assertNotFound();

    $this->get(route('product-details.show', $unavailableProduct))
        ->assertNotFound();
});

it('shows same-item and other product recommendations without a category banner', function () {
    $bloxFruit = GameCategory::factory()->create(['name' => 'Blox Fruit']);
    $growtopia = GameCategory::factory()->create([
        'name' => 'Growtopia',
        'image' => 'categories/growtopia.webp',
    ]);
    $fruit = ItemCategory::factory()->create([
        'name' => 'Fruit',
        'image' => 'categories/fruit.webp',
    ]);
    $item = ItemCategory::factory()->create(['name' => 'Item']);
    $currentProduct = Product::factory()->create([
        'game_category_id' => $bloxFruit->id,
        'item_category_id' => $fruit->id,
        'name' => 'Kitsune',
        'status' => 'active',
    ]);
    $dragonFruit = Product::factory()->create([
        'game_category_id' => $bloxFruit->id,
        'item_category_id' => $fruit->id,
        'name' => 'Dragon Fruit',
        'status' => 'active',
    ]);
    $worldLock = Product::factory()->create([
        'game_category_id' => $growtopia->id,
        'item_category_id' => $item->id,
        'name' => 'World Lock',
        'status' => 'active',
    ]);
    foreach ([$dragonFruit, $worldLock] as $availableProduct) {
        $availableProduct->variants()->update([
            'stock' => 10,
            'maximum_quantity' => 10,
        ]);
    }

    $this->get(route('product-details.show', $currentProduct))
        ->assertOk()
        ->assertSee('Rekomendasi Buah lainnya')
        ->assertSee('Dragon Fruit')
        ->assertSee('Rekomendasi produk lainnya')
        ->assertSee('Growtopia')
        ->assertSee('World Lock')
        ->assertDontSee('/storage/categories/fruit.webp')
        ->assertDontSee('/storage/categories/growtopia.webp');
});

it('shows up to five same-item product recommendations', function () {
    $gameCategory = GameCategory::factory()->create();
    $itemCategory = ItemCategory::factory()->create();
    $currentProduct = Product::factory()->create([
        'game_category_id' => $gameCategory->id,
        'item_category_id' => $itemCategory->id,
        'status' => 'active',
    ]);
    $recommendedProducts = Product::factory()->count(6)->create([
        'game_category_id' => $gameCategory->id,
        'item_category_id' => $itemCategory->id,
        'status' => 'active',
    ]);
    foreach ($recommendedProducts as $recommendedProduct) {
        $recommendedProduct->variants()->update([
            'stock' => 10,
            'maximum_quantity' => 10,
        ]);
    }

    $this->get(route('product-details.show', $currentProduct))
        ->assertViewHas('recommendedProducts', fn ($products): bool => $products->count() === 5)
        ->assertSee('product-recommendation-items');
});
