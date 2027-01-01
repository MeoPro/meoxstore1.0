<?php

use App\Models\GameCategory;
use App\Models\ItemCategory;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('keeps the sticky cashier cart below the admin topbar', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    Product::factory()->create();

    $this->actingAs($admin)
        ->get(route('admin.cashier.index'))
        ->assertOk()
        ->assertSee('.cashier-cart-panel { overflow: hidden; padding: 0; position: sticky; top: calc(78px + 1rem); z-index: 10; }', false)
        ->assertSee('class="panel cashier-cart-panel"', false)
        ->assertSee('Stock decreases for account category')
        ->assertDontSee('cashier-cart-panel sticky-top', false);
});

it('shows game categories under cashier products with duplicate names', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $firstGame = GameCategory::factory()->create(['name' => 'Dragon Adventures']);
    $secondGame = GameCategory::factory()->create(['name' => 'Roblox']);
    Product::factory()->create([
        'name' => 'Starter Pack',
        'game_category_id' => $firstGame->id,
    ]);
    Product::factory()->create([
        'name' => 'Starter Pack',
        'game_category_id' => $secondGame->id,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.cashier.index'))
        ->assertOk()
        ->assertSee('data-admin-ajax-filter="cashier-products"', false)
        ->assertSee('data-admin-ajax-results="cashier-products"', false)
        ->assertSee('<option value="">All</option>', false)
        ->assertDontSee('All game categories')
        ->assertDontSee('All item categories')
        ->assertDontSee('All subcategories')
        ->assertSee('<span class="cashier-product-category">Dragon Adventures</span>', false)
        ->assertSee('<span class="cashier-product-category">Roblox</span>', false)
        ->assertSee('starter pack dragon adventures', false)
        ->assertSee('starter pack roblox', false);
});

it('provides a direct anchor for each cashier history order', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $order = Order::query()->create([
        'user_id' => $admin->id,
        'status' => 'completed',
        'source' => 'cashier',
        'total' => '10000.00',
        'cashier_actual_revenue' => '10000.00',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.cashier.history'))
        ->assertSee('<tr id="cashier-order-'.$order->id.'" tabindex="-1">', false);
});

it('formats cashier history products and grouped revenue values', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $defaultVariantProduct = Product::factory()->create(['name' => '100 Level']);
    $premiumVariantProduct = Product::factory()->create(['name' => 'Trial Race V4']);
    $order = Order::query()->create([
        'user_id' => $admin->id,
        'status' => 'completed',
        'source' => 'cashier',
        'total' => '20000.00',
        'cashier_actual_revenue' => '10000.00',
    ]);
    $order->items()->create([
        'product_id' => $defaultVariantProduct->id,
        'product_name' => '100 Level',
        'variant_name' => 'Default',
        'quantity' => 2,
        'unit_price' => '5000.00',
    ]);
    $order->items()->create([
        'product_id' => $premiumVariantProduct->id,
        'product_name' => 'Trial Race V4',
        'variant_name' => 'Premium',
        'quantity' => 1,
        'unit_price' => '10000.00',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.cashier.history'))
        ->assertOk()
        ->assertSee('2 ×', false)
        ->assertSee('100 Level')
        ->assertDontSee(' — Default', false)
        ->assertSee('1 ×', false)
        ->assertSee('Trial Race V4')
        ->assertSee(' — Premium', false)
        ->assertSee('Rp 20,000')
        ->assertSee('value="10,000"', false);

    $this->patch(route('admin.cashier.revenue.update', $order), [
        'actual_revenue' => '12,000',
    ])->assertRedirect(route('admin.cashier.history'));

    expect((float) $order->fresh()->cashier_actual_revenue)->toBe(12000.0);

    $this->patch(route('admin.cashier.revenue.update', $order), [
        'actual_revenue' => '12,00',
    ])->assertInvalid(['actual_revenue']);

    expect((float) $order->fresh()->cashier_actual_revenue)->toBe(12000.0);
});

it('records multiple cashier products with bobux amounts and verified-buyer reviews without changing stock', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $product = Product::factory()->create(['name' => 'Cashier Fruit']);
    $variant = $product->variants()->firstOrFail();
    $variant->update([
        'price' => '40000.00',
        'stock' => 3,
        'maximum_quantity' => 3,
    ]);
    $bobuxProduct = Product::factory()->create(['name' => 'Cashier Bobux']);
    $bobuxProduct->itemCategory()->update([
        'bobux_type' => 'gift_ingame',
        'uses_robux' => true,
    ]);
    $bobuxVariant = $bobuxProduct->variants()->firstOrFail();
    $bobuxVariant->update([
        'price' => '100.00',
        'stock' => 3,
        'maximum_quantity' => 3,
    ]);
    $this->actingAs($admin)
        ->get(route('admin.cashier.index'))
        ->assertOk()
        ->assertSee('Cashier Fruit')
        ->assertSee('Cashier Bobux');

    $this->actingAs($admin)
        ->post(route('admin.cashier.store'), [
            'items' => [
                ['variant_id' => $variant->id, 'quantity' => 2],
                ['variant_id' => $bobuxVariant->id, 'quantity' => 3],
            ],
        ])
        ->assertRedirect(route('admin.cashier.index'))
        ->assertSessionHas('success');

    $order = Order::query()->sole();
    $reviews = ProductReview::query()->orderBy('product_id')->get();
    $bobuxOrderItem = $order->items()->where('product_id', $bobuxProduct->id)->firstOrFail();
    expect($order->source)->toBe('cashier')
        ->and($order->status)->toBe('completed')
        ->and((float) $order->total)->toBeGreaterThan(80000.0)
        ->and($variant->fresh()->stock)->toBe(3)
        ->and($bobuxVariant->fresh()->stock)->toBe(3)
        ->and((float) $bobuxOrderItem->robux_amount)->toBe(300.0)
        ->and($reviews)->toHaveCount(2)
        ->and($reviews->every(fn (ProductReview $review): bool => $review->rating === 5 && ! $review->is_anonymous && $review->user_id === null))->toBeTrue();

    $this->assertDatabaseHas('order_items', [
        'order_id' => $order->id,
        'product_id' => $product->id,
        'quantity' => 2,
        'unit_price' => '40000.00',
    ]);
    $this->assertDatabaseHas('order_items', [
        'order_id' => $order->id,
        'product_id' => $bobuxProduct->id,
        'quantity' => 3,
        'robux_amount' => '300.00',
    ]);
    $this->get(route('product-details.show', $bobuxProduct))
        ->assertSee(__('store.sold_count', ['count' => number_format(3)]))
        ->assertSee(__('store.verified_buyer'))
        ->assertDontSee(__('store.anonymous_reviewer'))
        ->assertSee('5.0');
    $this->actingAs($admin)
        ->get(route('admin.performance.index'))
        ->assertSee('3 sold')
        ->assertDontSee('300 sold');
    $this->get(route('shop'))
        ->assertSee(__('store.sold_count', ['count' => number_format(3)]));
    $this->get(route('home'))
        ->assertSee(__('store.sold_count', ['count' => number_format(3)]));
});

it('decreases stock when recording a cashier sale for an account category', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $product = Product::factory()->create(['name' => 'Cashier Account']);
    $product->itemCategory()->update(['name' => 'Account']);
    $variant = $product->variants()->firstOrFail();
    $variant->update(['stock' => 2, 'maximum_quantity' => 2]);

    $this->actingAs($admin)
        ->postJson(route('admin.cashier.store'), [
            'items' => [['variant_id' => $variant->id, 'quantity' => 1]],
        ])
        ->assertCreated();

    $order = Order::query()->sole();
    expect($variant->fresh()->stock)->toBe(1)
        ->and($order->items()->value('quantity'))->toBe(1);
});

it('rejects cashier account sales above available stock without recording the sale', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $product = Product::factory()->create(['name' => 'Cashier account']);
    $product->itemCategory()->update(['name' => 'Akun']);
    $variant = $product->variants()->firstOrFail();
    $variant->update(['stock' => 1, 'maximum_quantity' => 1]);

    $this->actingAs($admin)
        ->postJson(route('admin.cashier.store'), [
            'items' => [['variant_id' => $variant->id, 'quantity' => 2]],
        ])
        ->assertUnprocessable()
        ->assertInvalid('items.0.quantity');

    expect($variant->fresh()->stock)->toBe(1)
        ->and(Order::query()->count())->toBe(0);
});

it('returns a JSON confirmation after recording a cashier sale asynchronously', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $product = Product::factory()->create(['name' => 'Asynchronous Sale']);
    $variant = $product->variants()->firstOrFail();
    $variant->update(['price' => '25000.00']);

    $response = $this->actingAs($admin)
        ->postJson(route('admin.cashier.store'), [
            'items' => [
                ['variant_id' => $variant->id, 'quantity' => 2],
            ],
        ]);

    $response->assertCreated()
        ->assertJsonPath('message', 'Cashier sale recorded with a five-star review for each product.');

    $order = Order::query()->sole();
    $response->assertJsonPath('order_id', $order->getKey());
    $this->assertModelExists($order);
    $this->assertDatabaseHas('order_items', [
        'order_id' => $order->getKey(),
        'product_id' => $product->id,
        'product_variant_id' => $variant->id,
        'quantity' => 2,
    ]);
});

it('applies or skips product discounts when recording cashier sales', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $product = Product::factory()->create([
        'name' => 'Cashier discounted product',
        'discount_percent' => '20.00',
    ]);
    $variant = $product->variants()->firstOrFail();
    $variant->update(['price' => '40000.00']);

    $this->actingAs($admin)
        ->get(route('admin.cashier.index'))
        ->assertSee('Apply product discounts')
        ->assertSee('No product discounts')
        ->assertSee('data-unit-price="32000.00"', false)
        ->assertSee('data-unit-price-before-discount="40000.00"', false);

    $this->actingAs($admin)->post(route('admin.cashier.store'), [
        'apply_discount' => '1',
        'items' => [['variant_id' => $variant->id, 'quantity' => 1]],
    ])->assertRedirect(route('admin.cashier.index'));
    $this->actingAs($admin)->post(route('admin.cashier.store'), [
        'apply_discount' => '0',
        'items' => [['variant_id' => $variant->id, 'quantity' => 1]],
    ])->assertRedirect(route('admin.cashier.index'));
    $this->actingAs($admin)->post(route('admin.cashier.store'), [
        'items' => [['variant_id' => $variant->id, 'quantity' => 1]],
    ])->assertRedirect(route('admin.cashier.index'));

    $orders = Order::query()->orderBy('id')->get();
    expect((float) $orders[0]->total)->toBe(32000.0)
        ->and((float) $orders[1]->total)->toBe(40000.0)
        ->and((float) $orders[2]->total)->toBe(32000.0);
    $this->assertDatabaseHas('order_items', [
        'order_id' => $orders[0]->id,
        'unit_price' => '32000.00',
    ]);
    $this->assertDatabaseHas('order_items', [
        'order_id' => $orders[1]->id,
        'unit_price' => '40000.00',
    ]);
});

it('edits or removes cashier revenue without changing orders, reviews, or sold quantities', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $product = Product::factory()->create(['name' => 'Cashier Fruit']);
    $variant = $product->variants()->firstOrFail();
    $variant->update(['price' => '40000.00', 'stock' => 3, 'maximum_quantity' => 3]);

    $this->actingAs($admin)->post(route('admin.cashier.store'), [
        'items' => [['variant_id' => $variant->id, 'quantity' => 2]],
    ])->assertRedirect(route('admin.cashier.index'));
    $this->actingAs($admin)->post(route('admin.cashier.store'), [
        'items' => [['variant_id' => $variant->id, 'quantity' => 1]],
    ])->assertRedirect(route('admin.cashier.index'));
    [$orderToEdit, $orderToRemove] = Order::query()->orderBy('id')->get()->all();

    $this->actingAs($admin)
        ->patch(route('admin.cashier.revenue.update', $orderToEdit), ['actual_revenue' => 65000])
        ->assertRedirect(route('admin.cashier.history'));

    expect((float) $orderToEdit->fresh()->total)->toBe(80000.0)
        ->and((float) $orderToEdit->fresh()->cashier_actual_revenue)->toBe(65000.0);

    $this->actingAs($admin)
        ->patch(route('admin.cashier.revenue.update', $orderToEdit), ['actual_revenue' => -1])
        ->assertInvalid(['actual_revenue']);

    $this->actingAs($admin)
        ->delete(route('admin.cashier.destroy', $orderToRemove))
        ->assertRedirect(route('admin.cashier.history'));

    $removedOrder = $orderToRemove->fresh();
    expect($removedOrder->status)->toBe('completed')
        ->and((float) $removedOrder->total)->toBe(40000.0)
        ->and($removedOrder->cashier_history_deleted_at)->not->toBeNull()
        ->and((float) $removedOrder->cashier_actual_revenue)->toBe(0.0)
        ->and($removedOrder->items()->count())->toBe(1)
        ->and($removedOrder->reviews()->count())->toBe(1)
        ->and(ProductReview::query()->where('order_id', $removedOrder->id)->exists())->toBeTrue();

    $this->actingAs($admin)
        ->get(route('admin.cashier.history'))
        ->assertSee('<strong>#'.$orderToEdit->id.'</strong>', false)
        ->assertDontSee('<strong>#'.$orderToRemove->id.'</strong>', false);
    $this->get(route('product-details.show', $product))
        ->assertSee(__('store.sold_count', ['count' => number_format(3)]))
        ->assertSee(__('store.review_count', ['count' => 2]));
    $this->actingAs($admin)
        ->get(route('admin.performance.index'))
        ->assertSee('Rp 65.000')
        ->assertViewHas('topProducts', fn ($products): bool => (int) $products->first()->units_sold === 3
            && (float) $products->first()->product_revenue === 65000.0);
});

it('requires admin access and valid cashier quantities', function () {
    $this->get(route('admin.cashier.index'))
        ->assertRedirectToRoute('login');
    $this->get(route('admin.cashier.history'))
        ->assertRedirectToRoute('login');

    $product = Product::factory()->create();
    $variant = $product->variants()->firstOrFail();
    $this->actingAs(User::factory()->create(['is_admin' => false]))
        ->get(route('admin.cashier.index'))
        ->assertForbidden();
    $this->actingAs(User::factory()->create(['is_admin' => false]))
        ->get(route('admin.cashier.history'))
        ->assertForbidden();

    $admin = User::factory()->create(['is_admin' => true]);
    $this->actingAs($admin)
        ->post(route('admin.cashier.store'), [
            'items' => [['variant_id' => $variant->id, 'quantity' => 0]],
        ])
        ->assertInvalid(['items.0.quantity']);
    $this->actingAs($admin)
        ->post(route('admin.cashier.store'), [
            'apply_discount' => 'sometimes',
            'items' => [['variant_id' => $variant->id, 'quantity' => 1]],
        ])
        ->assertInvalid(['apply_discount']);

    $this->assertDatabaseCount('orders', 0);
});

it('hides unavailable cashier products and variants', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $availableProduct = Product::factory()->create(['name' => 'Available Cashier Item']);
    $availableVariant = $availableProduct->variants()->firstOrFail();
    $availableVariant->update(['name' => 'Available Variant', 'stock' => 2, 'status' => 'active']);

    $outOfStockProduct = Product::factory()->create(['name' => 'Sold Cashier Item']);
    $outOfStockProduct->variants()->firstOrFail()->update(['name' => 'Sold Variant', 'stock' => 0, 'status' => 'active']);

    $inactiveVariantProduct = Product::factory()->create(['name' => 'Inactive Variant Cashier Item']);
    $inactiveVariantProduct->variants()->firstOrFail()->update(['name' => 'Inactive Variant', 'stock' => 5, 'status' => 'inactive']);

    $inactiveProduct = Product::factory()->create(['name' => 'Inactive Cashier Item', 'status' => 'inactive']);
    $inactiveProduct->variants()->firstOrFail()->update(['stock' => 5, 'status' => 'active']);

    $this->actingAs($admin)
        ->get(route('admin.cashier.index'))
        ->assertOk()
        ->assertSee('Available Cashier Item')
        ->assertSee('Available Variant')
        ->assertDontSee('Sold Cashier Item')
        ->assertDontSee('Sold Variant')
        ->assertDontSee('Inactive Variant Cashier Item')
        ->assertDontSee('Inactive Variant')
        ->assertDontSee('Inactive Cashier Item');
});

it('filters cashier history by order, product name, date and revenue sort', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $matchingProduct = Product::factory()->create(['name' => 'Neon package']);
    $otherProduct = Product::factory()->create(['name' => 'Basic package']);

    $matchingOrder = Order::query()->create([
        'user_id' => $admin->id,
        'status' => 'completed',
        'source' => 'cashier',
        'total' => '100000.00',
        'cashier_actual_revenue' => '90000.00',
    ]);
    $matchingOrder->items()->create([
        'product_id' => $matchingProduct->id,
        'product_name' => 'Neon package',
        'variant_name' => 'Premium',
        'quantity' => 1,
        'unit_price' => '100000.00',
    ]);

    $otherOrder = Order::query()->create([
        'user_id' => $admin->id,
        'status' => 'completed',
        'source' => 'cashier',
        'total' => '30000.00',
        'cashier_actual_revenue' => '30000.00',
    ]);
    $otherOrder->items()->create([
        'product_id' => $otherProduct->id,
        'product_name' => 'Basic package',
        'variant_name' => 'Default',
        'quantity' => 1,
        'unit_price' => '30000.00',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.cashier.history', ['search' => 'Neon', 'sort' => 'highest']))
        ->assertOk()
        ->assertSee('Neon package')
        ->assertDontSee('Basic package');
});

it('filters cashier products by game, item category and subcategory and ranks best sellers', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $buyer = User::factory()->create();
    $gameCategory = GameCategory::factory()->create(['name' => 'Cashier Game']);
    $itemCategory = ItemCategory::factory()->create(['name' => 'Cashier Item']);
    $subcategory = ItemCategory::factory()->create([
        'name' => 'Cashier Subcategory',
        'parent_id' => $itemCategory->id,
    ]);
    $otherSubcategory = ItemCategory::factory()->create([
        'name' => 'Other Subcategory',
        'parent_id' => $itemCategory->id,
    ]);

    $bestSeller = Product::factory()->create([
        'game_category_id' => $gameCategory->id,
        'item_category_id' => $itemCategory->id,
        'name' => 'Cashier best seller',
    ]);
    $secondSeller = Product::factory()->create([
        'game_category_id' => $gameCategory->id,
        'item_category_id' => $itemCategory->id,
        'name' => 'Cashier second seller',
    ]);
    $otherSubcategoryProduct = Product::factory()->create([
        'game_category_id' => $gameCategory->id,
        'item_category_id' => $itemCategory->id,
        'name' => 'Cashier other subcategory',
    ]);
    $bestSeller->itemSubcategories()->attach($subcategory);
    $secondSeller->itemSubcategories()->attach($subcategory);
    $otherSubcategoryProduct->itemSubcategories()->attach($otherSubcategory);

    $this->actingAs($admin)->post(route('admin.cashier.store'), [
        'items' => [
            ['variant_id' => $bestSeller->variants()->firstOrFail()->id, 'quantity' => 4],
            ['variant_id' => $secondSeller->variants()->firstOrFail()->id, 'quantity' => 2],
            ['variant_id' => $otherSubcategoryProduct->variants()->firstOrFail()->id, 'quantity' => 6],
        ],
    ])->assertRedirect(route('admin.cashier.index'));

    $uncompletedOrder = Order::query()->create([
        'user_id' => $buyer->id,
        'status' => 'pending',
        'total' => '100000.00',
    ]);
    $uncompletedOrder->items()->create([
        'product_id' => $secondSeller->id,
        'product_name' => $secondSeller->name,
        'variant_name' => 'Default',
        'quantity' => 100,
        'unit_price' => '1000.00',
    ]);

    $this->get(route('admin.cashier.index', [
        'game_category_id' => $gameCategory->id,
        'item_category_id' => $itemCategory->id,
        'item_subcategory_id' => $subcategory->id,
        'sort' => 'best_selling',
    ]))
        ->assertSee('Cashier Game')
        ->assertSee('Cashier Item')
        ->assertSee('Cashier Subcategory')
        ->assertSee(__('store.sold_count', ['count' => number_format(4)]))
        ->assertViewHas('products', fn ($products): bool => $products->map(
            fn (Product $product): array => [$product->name, (int) $product->sold_quantity],
        )->all() === [
            ['Cashier best seller', 4],
            ['Cashier second seller', 2],
        ]);
});

it('keeps the cashier cart visible when filters have no matching products', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    Product::factory()->create();
    $emptyGameCategory = GameCategory::factory()->create();

    $this->actingAs($admin)
        ->get(route('admin.cashier.index', ['game_category_id' => $emptyGameCategory->id]))
        ->assertSee('No products match these filters.')
        ->assertSee('Sale cart')
        ->assertSee('data-cashier-form', false);
});
