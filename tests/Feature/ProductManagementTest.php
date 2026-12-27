<?php

use App\Models\GameCategory;
use App\Models\ItemCategory;
use App\Models\Order;
use App\Models\PaymentSetting;
use App\Models\Product;
use App\Models\ProductCurrencyRate;
use App\Models\ProductReview;
use App\Models\ProductVariant;
use App\Models\StoreSetting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function productInput(GameCategory $gameCategory, ItemCategory $itemCategory, array $variants): array
{
    $gameCategory->itemCategories()->syncWithoutDetaching($itemCategory->id);

    return [
        'game_category_id' => $gameCategory->id,
        'item_category_id' => $itemCategory->id,
        'name' => 'Blox Fruit Account',
        'description' => 'A test product.',
        'status' => 'active',
        'is_featured' => '1',
        'variants' => $variants,
    ];
}

function variantInput(array $overrides = []): array
{
    $stock = (string) ($overrides['stock'] ?? '5');

    return array_merge([
        'name' => 'Default',
        'price' => '10.00',
        'stock' => $stock,
        'minimum_quantity' => '1',
        'maximum_quantity' => $stock,
        'status' => 'active',
        'sort_order' => '0',
    ], $overrides);
}

it('redirects guests away from product management', function () {
    $this->get(route('admin.products.index'))->assertRedirectToRoute('login');
    $this->get(route('admin.rates.index'))->assertRedirectToRoute('login');
});

it('loads WebP conversion for product image uploads', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->get(route('admin.products.create'))
        ->assertOk()
        ->assertSee('name="image" type="file"', false)
        ->assertSee('data-webp-processing=', false)
        ->assertSee('input[type="file"]:not([data-preserve-image-format])', false);
});

it('keeps checkout available while the store is closed', function () {
    StoreSetting::current()->update(['is_online' => false]);
    $this->get(route('home'))
        ->assertSee(__('store.home_system_offline'))
        ->assertSee(__('store.store_closed_warning'));

    $product = Product::factory()->create(['status' => 'active']);
    $variant = $product->variants()->firstOrFail();
    $variant->update(['stock' => 5, 'maximum_quantity' => 5]);
    PaymentSetting::query()->create([
        'type' => 'bank_transfer',
        'name' => 'BCA',
        'is_active' => true,
    ]);
    $this->withSession([
        'checkout' => [
            'source' => 'cart',
            'items' => [$variant->id => 1],
            'currencies' => [$variant->id => 'idr'],
        ],
    ])->get(route('checkout.show'))
        ->assertSee(__('store.store_closed_warning'))
        ->assertSee('action="'.route('checkout.store').'"', false);
});

it('creates categories with active status and rejects duplicate names', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('admin.game-categories.create'))
        ->assertOk()
        ->assertSee('name="meta_description"', false)
        ->assertSee('name="seo_title_template"', false);

    $this->post(route('admin.game-categories.store'), [
        'name' => 'Blox Fruit',
        'meta_description' => 'Manual description for the Blox Fruit game page.',
        'seo_title_template' => 'Game {game_name} {year}',
        'seo_description_template' => 'Items for {game_name}.',
    ])
        ->assertRedirectToRoute('admin.game-categories.index');

    $category = GameCategory::query()->where('name', 'Blox Fruit')->firstOrFail();
    expect($category->status)->toBe('active');
    expect($category->meta_description)->toBe('Manual description for the Blox Fruit game page.');
    expect($category->seo_title_template)->toBe('Game {game_name} {year}');
    expect($category->seo_description_template)->toBe('Items for {game_name}.');

    $this->put(route('admin.game-categories.update', $category), [
        'name' => 'Blox Fruit',
        'meta_description' => 'Updated manual description for the Blox Fruit game page.',
        'seo_title_template' => 'Updated {game_name} {year}',
        'seo_description_template' => 'Updated items for {game_name}.',
        'status' => 'active',
    ])->assertRedirectToRoute('admin.game-categories.index');
    expect($category->fresh()->meta_description)->toBe('Updated manual description for the Blox Fruit game page.');
    expect($category->fresh()->seo_title_template)->toBe('Updated {game_name} {year}');

    $this->post(route('admin.game-categories.store'), ['name' => 'Blox Fruit'])
        ->assertInvalid(['name']);
    $this->post(route('admin.game-categories.store'), [
        'name' => 'Invalid SEO Game',
        'seo_title_template' => 'Game {unknown_placeholder}',
    ])->assertSessionHasErrors(['seo_title_template']);

    $this->patch(route('admin.game-categories.status', $category))
        ->assertRedirect();

    expect($category->fresh()->status)->toBe('inactive');
});

it('deactivates products when their game category is deactivated without reactivating them later', function () {
    $this->actingAs(User::factory()->create());
    $gameCategory = GameCategory::factory()->create();
    $unrelatedGame = GameCategory::factory()->create();
    $affectedProduct = Product::factory()->create(['game_category_id' => $gameCategory->id]);
    $unrelatedProduct = Product::factory()->create(['game_category_id' => $unrelatedGame->id]);

    $this->patch(route('admin.game-categories.status', $gameCategory))->assertRedirect();

    expect($gameCategory->fresh()->status)->toBe('inactive');
    expect($affectedProduct->fresh()->status)->toBe('inactive');
    expect($unrelatedProduct->fresh()->status)->toBe('active');

    $this->patch(route('admin.game-categories.status', $gameCategory))->assertRedirect();

    expect($affectedProduct->fresh()->status)->toBe('inactive');
});

it('uploads images for game and item categories', function () {
    Storage::fake('public');
    $this->actingAs(User::factory()->create());

    $this->post(route('admin.game-categories.store'), [
        'name' => 'Blox Fruit',
        'image' => UploadedFile::fake()->create('blox-fruit.png', 1, 'image/png'),
    ])->assertRedirectToRoute('admin.game-categories.index');

    $gameCategory = GameCategory::query()->where('name', 'Blox Fruit')->firstOrFail();
    Storage::disk('public')->assertExists($gameCategory->image);

    $this->post(route('admin.item-categories.store'), [
        'name' => 'Fruit',
        'game_category_id' => $gameCategory->id,
        'image' => UploadedFile::fake()->create('fruit.png', 1, 'image/png'),
    ])->assertRedirectToRoute('admin.item-categories.index');

    $itemCategory = ItemCategory::query()->where('name', 'Fruit')->firstOrFail();
    Storage::disk('public')->assertExists($itemCategory->image);
    $this->assertDatabaseHas('game_category_item_category', [
        'game_category_id' => $gameCategory->id,
        'item_category_id' => $itemCategory->id,
    ]);
});

it('renders item category management and creates an active item category', function () {
    $this->actingAs(User::factory()->create());
    $gameCategory = GameCategory::factory()->create(['name' => 'Blox Fruit']);

    $this->get(route('admin.item-categories.index'))
        ->assertOk()
        ->assertSee('Item Categories')
        ->assertSee('<option value="">All</option>', false)
        ->assertDontSee('All item categories');

    $this->get(route('admin.item-categories.create'))
        ->assertOk()
        ->assertSee('Add Item Category')
        ->assertSee('name="game_category_id"', false)
        ->assertSee('name="meta_description"', false)
        ->assertSee('name="seo_title_template"', false)
        ->assertSee('Blox Fruit');

    $this->post(route('admin.item-categories.store'), [
        'name' => 'Account',
        'game_category_id' => $gameCategory->id,
        'meta_description' => 'Manual description for the account category.',
        'seo_title_template' => 'Category {item_category} {year}',
        'seo_description_template' => 'Browse {item_category}.',
    ])
        ->assertRedirectToRoute('admin.item-categories.index');

    $itemCategory = ItemCategory::query()->where('name', 'Account')->firstOrFail();
    expect($itemCategory->status)->toBe('active');
    expect($itemCategory->meta_description)->toBe('Manual description for the account category.');
    expect($itemCategory->seo_title_template)->toBe('Category {item_category} {year}')
        ->and($itemCategory->seo_description_template)->toBe('Browse {item_category}.');
    $this->assertDatabaseHas('game_category_item_category', [
        'game_category_id' => $gameCategory->id,
        'item_category_id' => $itemCategory->id,
    ]);
});

it('creates a subcategory beneath a main item category and returns it in the product category options', function () {
    $this->actingAs(User::factory()->create());
    $gameCategory = GameCategory::factory()->create(['name' => 'Blox Fruit']);
    $mainCategory = ItemCategory::factory()->create(['name' => 'Joki']);
    $gameCategory->itemCategories()->attach($mainCategory);

    $this->get(route('admin.item-categories.create'))
        ->assertSee('Parent item category')
        ->assertSee('Joki');

    $this->post(route('admin.item-categories.store'), [
        'name' => 'Material',
        'game_category_id' => $gameCategory->id,
        'parent_id' => $mainCategory->id,
        'meta_description' => 'Manual description for the Material subcategory.',
        'seo_title_template' => 'Subcategory {subcategory_name} {year}',
    ])->assertRedirectToRoute('admin.item-categories.index');

    $subcategory = ItemCategory::query()->where('name', 'Material')->firstOrFail();
    expect($subcategory->parent_id)->toBe($mainCategory->id)
        ->and($subcategory->meta_description)->toBe('Manual description for the Material subcategory.')
        ->and($subcategory->seo_title_template)->toBe('Subcategory {subcategory_name} {year}');
    $this->assertDatabaseMissing('game_category_item_category', [
        'game_category_id' => $gameCategory->id,
        'item_category_id' => $subcategory->id,
    ]);

    $this->getJson(route('admin.game-categories.item-categories', $gameCategory))
        ->assertJsonCount(1)
        ->assertJsonPath('0.name', 'Joki')
        ->assertJsonPath('0.subcategories.0.name', 'Material');
});

it('filters item subcategories by their main category and keeps them editable', function () {
    $this->actingAs(User::factory()->create());
    $mainCategory = ItemCategory::factory()->create(['name' => 'Joki']);
    $otherMainCategory = ItemCategory::factory()->create(['name' => 'Item']);
    $subcategory = ItemCategory::factory()->create([
        'name' => 'Material',
        'parent_id' => $mainCategory->id,
    ]);
    ItemCategory::factory()->create([
        'name' => 'Melee',
        'parent_id' => $otherMainCategory->id,
    ]);

    $this->get(route('admin.item-categories.index', ['parent_id' => $mainCategory->id]))
        ->assertOk()
        ->assertSee('Material')
        ->assertDontSee('Melee')
        ->assertSee(route('admin.item-categories.edit', $subcategory), false);
});

it('allows renaming an item subcategory from its edit form', function () {
    $this->actingAs(User::factory()->create());
    $gameCategory = GameCategory::factory()->create();
    $mainCategory = ItemCategory::factory()->create(['name' => 'Joki']);
    $gameCategory->itemCategories()->attach($mainCategory);
    $subcategory = ItemCategory::factory()->create([
        'name' => 'Material',
        'parent_id' => $mainCategory->id,
    ]);

    $this->get(route('admin.item-categories.edit', $subcategory))
        ->assertOk()
        ->assertSee('value="Material"', false)
        ->assertSee('name="meta_description"', false);

    $this->put(route('admin.item-categories.update', $subcategory), [
        'name' => 'Material Baru',
        'game_category_id' => $gameCategory->id,
        'parent_id' => $mainCategory->id,
        'meta_description' => 'Updated manual description for the subcategory.',
        'status' => 'active',
    ])->assertRedirectToRoute('admin.item-categories.index');

    $this->assertDatabaseHas('item_categories', [
        'id' => $subcategory->id,
        'name' => 'Material Baru',
        'parent_id' => $mainCategory->id,
        'meta_description' => 'Updated manual description for the subcategory.',
    ]);
});

it('rejects a subcategory as the parent of another item category', function () {
    $this->actingAs(User::factory()->create());
    $gameCategory = GameCategory::factory()->create();
    $mainCategory = ItemCategory::factory()->create();
    $gameCategory->itemCategories()->attach($mainCategory);
    $subcategory = ItemCategory::factory()->create(['parent_id' => $mainCategory->id]);

    $this->post(route('admin.item-categories.store'), [
        'name' => 'Nested category',
        'game_category_id' => $gameCategory->id,
        'parent_id' => $subcategory->id,
    ])->assertInvalid(['parent_id']);

    expect(ItemCategory::query()->where('name', 'Nested category')->exists())->toBeFalse();
});

it('rejects a subcategory parent that is not linked to the selected game', function () {
    $this->actingAs(User::factory()->create());
    $mainGame = GameCategory::factory()->create();
    $otherGame = GameCategory::factory()->create();
    $mainCategory = ItemCategory::factory()->create();
    $mainGame->itemCategories()->attach($mainCategory);

    $this->post(route('admin.item-categories.store'), [
        'name' => 'Material',
        'game_category_id' => $otherGame->id,
        'parent_id' => $mainCategory->id,
    ])->assertInvalid(['parent_id']);

    expect(ItemCategory::query()->where('name', 'Material')->exists())->toBeFalse();
});

it('links an existing item category to another game without creating a duplicate', function () {
    Storage::fake('public');
    $this->actingAs(User::factory()->create());
    $bloxFruit = GameCategory::factory()->create(['name' => 'Blox Fruit']);
    $fisch = GameCategory::factory()->create(['name' => 'Fisch']);
    $itemCategory = ItemCategory::factory()->create(['name' => 'Account']);
    $bloxFruit->itemCategories()->attach($itemCategory);

    $this->post(route('admin.item-categories.store'), [
        'name' => 'Account',
        'game_category_id' => $fisch->id,
        'image' => UploadedFile::fake()->create('unused-category.jpg', 1, 'image/jpeg'),
    ])
        ->assertRedirectToRoute('admin.item-categories.index')
        ->assertSessionHas(
            'success',
            'Existing item category linked to the selected game; its existing settings were kept.',
        );

    expect(ItemCategory::query()->where('name', 'Account')->count())->toBe(1);
    expect(Storage::disk('public')->allFiles('categories'))->toBe([]);
    $this->assertDatabaseHas('game_category_item_category', [
        'game_category_id' => $bloxFruit->id,
        'item_category_id' => $itemCategory->id,
    ]);
    $this->assertDatabaseHas('game_category_item_category', [
        'game_category_id' => $fisch->id,
        'item_category_id' => $itemCategory->id,
    ]);

    $this->get(route('admin.game-categories.item-categories', $fisch))
        ->assertOk()
        ->assertJsonFragment(['id' => $itemCategory->id, 'name' => 'Account']);
});

it('does not link an inactive item category to another game', function () {
    $this->actingAs(User::factory()->create());
    $fisch = GameCategory::factory()->create(['name' => 'Fisch']);
    $itemCategory = ItemCategory::factory()->create([
        'name' => 'Account',
        'status' => 'inactive',
    ]);

    $this->post(route('admin.item-categories.store'), [
        'name' => 'Account',
        'game_category_id' => $fisch->id,
    ])->assertInvalid(['name']);

    expect(ItemCategory::query()->where('name', 'Account')->count())->toBe(1);
    $this->assertDatabaseMissing('game_category_item_category', [
        'game_category_id' => $fisch->id,
        'item_category_id' => $itemCategory->id,
    ]);
});

it('requires an active game when creating an item category', function () {
    $this->actingAs(User::factory()->create());
    $inactiveGame = GameCategory::factory()->create(['status' => 'inactive']);

    $this->post(route('admin.item-categories.store'), ['name' => 'Fruit'])
        ->assertInvalid(['game_category_id']);

    $this->post(route('admin.item-categories.store'), [
        'name' => 'Fruit',
        'game_category_id' => $inactiveGame->id,
    ])->assertInvalid(['game_category_id']);

    expect(ItemCategory::query()->where('name', 'Fruit')->exists())->toBeFalse();
});

it('adds an existing item category to the selected game without unlinking its other games', function () {
    $this->actingAs(User::factory()->create());
    $firstGame = GameCategory::factory()->create(['name' => 'Blox Fruit']);
    $secondGame = GameCategory::factory()->create(['name' => 'Growtopia']);
    $itemCategory = ItemCategory::factory()->create(['name' => 'Item']);
    $firstGame->itemCategories()->attach($itemCategory);

    $this->put(route('admin.item-categories.update', $itemCategory), [
        'name' => 'Item',
        'game_category_id' => $secondGame->id,
    ])->assertRedirectToRoute('admin.item-categories.index');

    $this->assertDatabaseHas('game_category_item_category', [
        'game_category_id' => $firstGame->id,
        'item_category_id' => $itemCategory->id,
    ]);
    $this->assertDatabaseHas('game_category_item_category', [
        'game_category_id' => $secondGame->id,
        'item_category_id' => $itemCategory->id,
    ]);
});

it('deactivates all products when their item category is deactivated', function () {
    $this->actingAs(User::factory()->create());
    $itemCategory = ItemCategory::factory()->create();
    $firstGame = GameCategory::factory()->create();
    $secondGame = GameCategory::factory()->create();
    $firstProduct = Product::factory()->create([
        'game_category_id' => $firstGame->id,
        'item_category_id' => $itemCategory->id,
    ]);
    $secondProduct = Product::factory()->create([
        'game_category_id' => $secondGame->id,
        'item_category_id' => $itemCategory->id,
    ]);
    $unrelatedProduct = Product::factory()->create();

    $this->patch(route('admin.item-categories.status', $itemCategory))->assertRedirect();

    expect($itemCategory->fresh()->status)->toBe('inactive');
    expect($firstProduct->fresh()->status)->toBe('inactive');
    expect($secondProduct->fresh()->status)->toBe('inactive');
    expect($unrelatedProduct->fresh()->status)->toBe('active');
});

it('creates game and item categories from inline json requests', function () {
    $this->actingAs(User::factory()->create());

    $gameResponse = $this->postJson(route('admin.game-categories.store'), ['name' => 'Fisch'])
        ->assertCreated()
        ->assertJsonPath('name', 'Fisch');

    $this->postJson(route('admin.item-categories.store'), [
        'name' => 'Skin',
        'game_category_id' => $gameResponse->json('id'),
        'bobux_type' => 'gamepass_5_days',
    ])
        ->assertCreated()
        ->assertJsonPath('name', 'Skin')
        ->assertJsonPath('bobux_type', 'gamepass_5_days')
        ->assertJsonPath('uses_robux', true);

    $this->postJson(route('admin.item-categories.store'), [
        'name' => 'Via Send',
        'game_category_id' => $gameResponse->json('id'),
        'bobux_type' => 'send',
    ])
        ->assertCreated()
        ->assertJsonPath('bobux_type', 'send')
        ->assertJsonPath('uses_robux', true);

    $this->assertDatabaseHas('game_categories', ['name' => 'Fisch', 'status' => 'active']);
    $this->assertDatabaseHas('item_categories', [
        'name' => 'Skin',
        'status' => 'active',
        'bobux_type' => 'gamepass_5_days',
    ]);
    $this->assertDatabaseHas('item_categories', [
        'name' => 'Via Send',
        'status' => 'active',
        'bobux_type' => 'send',
        'uses_robux' => true,
    ]);
    $this->assertDatabaseHas('game_category_item_category', [
        'game_category_id' => $gameResponse->json('id'),
        'item_category_id' => ItemCategory::query()->where('name', 'Skin')->value('id'),
    ]);
});

it('renders only game-mapped item categories when editing a product', function () {
    $this->actingAs(User::factory()->create());
    $gameCategory = GameCategory::factory()->create();
    $otherGameCategory = GameCategory::factory()->create();
    $itemCategory = ItemCategory::factory()->create(['name' => 'Account']);
    $otherItemCategory = ItemCategory::factory()->create(['name' => 'Unrelated Item']);
    $gameCategory->itemCategories()->attach($itemCategory);
    $otherGameCategory->itemCategories()->attach($otherItemCategory);
    $product = Product::factory()->create([
        'game_category_id' => $gameCategory->id,
        'item_category_id' => $itemCategory->id,
    ]);

    $this->get(route('admin.products.edit', $product))
        ->assertOk()
        ->assertSee('Account')
        ->assertDontSee('Unrelated Item');
});

it('only returns item categories mapped to the selected game', function () {
    $this->actingAs(User::factory()->create());
    $bloxFruit = GameCategory::factory()->create(['name' => 'Blox Fruit']);
    $fisch = GameCategory::factory()->create(['name' => 'Fisch']);
    $account = ItemCategory::factory()->create(['name' => 'Account']);
    $item = ItemCategory::factory()->create(['name' => 'Item']);
    $bloxFruit->itemCategories()->attach($item);
    $fisch->itemCategories()->attach($account);

    $this->getJson(route('admin.game-categories.item-categories', $bloxFruit))
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonFragment(['name' => 'Item'])
        ->assertJsonMissing(['name' => 'Account']);
});

it('limits product-list item filters and products to the selected game', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $fisch = GameCategory::factory()->create(['name' => 'Fisch']);
    $otherGame = GameCategory::factory()->create(['name' => 'Blox Fruit']);
    $fischCategory = ItemCategory::factory()->create(['name' => 'Fisch Items']);
    $otherCategory = ItemCategory::factory()->create(['name' => 'Blox Fruit Items']);
    $fisch->itemCategories()->attach($fischCategory);
    $otherGame->itemCategories()->attach($otherCategory);
    Product::factory()->create([
        'game_category_id' => $fisch->id,
        'item_category_id' => $fischCategory->id,
        'name' => 'Fisch product',
    ]);
    Product::factory()->create([
        'game_category_id' => $otherGame->id,
        'item_category_id' => $otherCategory->id,
        'name' => 'Blox Fruit product',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.products.index', ['game_category_id' => $fisch->id]))
        ->assertSee('Fisch Items')
        ->assertDontSee('Blox Fruit Items')
        ->assertSee('Fisch product')
        ->assertDontSee('Blox Fruit product')
        ->assertSee('data-game-filter', false)
        ->assertSee('filterForm.requestSubmit()', false)
        ->assertViewHas('itemCategories', fn ($categories): bool => $categories->contains('id', $fischCategory->id)
            && ! $categories->contains('id', $otherCategory->id));
});

it('rejects a product whose item category is not mapped to its game', function () {
    $this->actingAs(User::factory()->create());
    $selectedGame = GameCategory::factory()->create();
    $otherGame = GameCategory::factory()->create();
    $itemCategory = ItemCategory::factory()->create();
    $otherGame->itemCategories()->attach($itemCategory);
    $input = productInput($selectedGame, $itemCategory, [variantInput()]);
    $selectedGame->itemCategories()->detach($itemCategory);

    $this->post(route('admin.products.store'), $input)->assertInvalid(['item_category_id']);

    expect(Product::query()->count())->toBe(0);
});

it('stores and updates manual SEO metadata for products', function () {
    $this->actingAs(User::factory()->create());
    $gameCategory = GameCategory::factory()->create();
    $itemCategory = ItemCategory::factory()->create();
    $input = productInput($gameCategory, $itemCategory, [variantInput()]);
    $input['meta_title'] = 'Manual product title';
    $input['meta_description'] = 'Manual product description.';

    $this->post(route('admin.products.store'), $input)
        ->assertRedirectToRoute('admin.products.index');

    $product = Product::query()->where('name', 'Blox Fruit Account')->firstOrFail();
    expect($product->meta_title)->toBe('Manual product title')
        ->and($product->meta_description)->toBe('Manual product description.');

    $this->get(route('admin.products.edit', $product))
        ->assertSee('value="Manual product title"', false)
        ->assertSee('Manual product description.');

    $updatedInput = productInput($gameCategory, $itemCategory, [variantInput()]);
    $updatedInput['meta_title'] = 'Updated manual title';
    $updatedInput['meta_description'] = null;
    $this->put(route('admin.products.update', $product), $updatedInput)
        ->assertRedirect(route('admin.products.edit', $product));

    expect($product->fresh()->meta_title)->toBe('Updated manual title')
        ->and($product->fresh()->meta_description)->toBeNull();
});

it('stores multiple item subcategories beneath the selected main category', function () {
    $this->actingAs(User::factory()->create());
    $gameCategory = GameCategory::factory()->create();
    $mainCategory = ItemCategory::factory()->create(['name' => 'Joki']);
    $material = ItemCategory::factory()->create([
        'name' => 'Material',
        'parent_id' => $mainCategory->id,
    ]);
    $accessories = ItemCategory::factory()->create([
        'name' => 'Aksesoris',
        'parent_id' => $mainCategory->id,
    ]);
    $gameCategory->itemCategories()->attach($mainCategory);
    $input = productInput($gameCategory, $mainCategory, [variantInput()]);
    $input['item_subcategory_ids'] = [$material->id, $accessories->id];

    $this->post(route('admin.products.store'), $input)
        ->assertRedirectToRoute('admin.products.index');

    $product = Product::query()->where('name', 'Blox Fruit Account')->firstOrFail();
    expect($product->item_category_id)->toBe($mainCategory->id)
        ->and($product->itemSubcategories->modelKeys())->toBe([$accessories->id, $material->id]);

    $this->get(route('admin.products.edit', $product))
        ->assertSee('Material')
        ->assertSee('Aksesoris')
        ->assertSee('id="item_subcategory_ids"', false)
        ->assertSee('name="item_subcategory_ids[]" multiple', false);
    $this->get(route('admin.products.index', ['item_subcategory_id' => $material->id]))
        ->assertSee('Blox Fruit Account')
        ->assertSee('Aksesoris, Material');
});

it('replaces a product item subcategory selection when it is edited', function () {
    $this->actingAs(User::factory()->create());
    $gameCategory = GameCategory::factory()->create();
    $mainCategory = ItemCategory::factory()->create(['name' => 'Joki']);
    $material = ItemCategory::factory()->create(['name' => 'Material', 'parent_id' => $mainCategory->id]);
    $accessories = ItemCategory::factory()->create(['name' => 'Aksesoris', 'parent_id' => $mainCategory->id]);
    $gameCategory->itemCategories()->attach($mainCategory);
    $product = Product::factory()->create([
        'game_category_id' => $gameCategory->id,
        'item_category_id' => $mainCategory->id,
    ]);
    $product->itemSubcategories()->attach($material);
    $input = productInput($gameCategory, $mainCategory, [variantInput()]);
    $input['item_subcategory_ids'] = [$accessories->id];

    $this->put(route('admin.products.update', $product), $input)
        ->assertRedirect(route('admin.products.edit', $product));

    expect($product->fresh()->itemSubcategories->modelKeys())->toBe([$accessories->id]);
});

it('rejects a product subcategory that belongs to a different main category', function () {
    $this->actingAs(User::factory()->create());
    $gameCategory = GameCategory::factory()->create();
    $mainCategory = ItemCategory::factory()->create(['name' => 'Joki']);
    $otherMainCategory = ItemCategory::factory()->create(['name' => 'Boost']);
    $subcategory = ItemCategory::factory()->create([
        'name' => 'Material',
        'parent_id' => $otherMainCategory->id,
    ]);
    $gameCategory->itemCategories()->attach($mainCategory);
    $input = productInput($gameCategory, $mainCategory, [variantInput()]);
    $input['item_subcategory_ids'] = [$subcategory->id];

    $this->post(route('admin.products.store'), $input)
        ->assertInvalid(['item_subcategory_ids.0']);

    expect(Product::query()->where('name', 'Blox Fruit Account')->exists())->toBeFalse();
});

it('filters storefront products by the selected subcategory and shows its breadcrumb', function () {
    $gameCategory = GameCategory::factory()->create(['name' => 'Blox Fruit']);
    $mainCategory = ItemCategory::factory()->create(['name' => 'Joki']);
    $material = ItemCategory::factory()->create(['name' => 'Material', 'parent_id' => $mainCategory->id]);
    $accessories = ItemCategory::factory()->create(['name' => 'Aksesoris', 'parent_id' => $mainCategory->id]);
    $melee = ItemCategory::factory()->create(['name' => 'Melee', 'parent_id' => $mainCategory->id]);
    $gameCategory->itemCategories()->attach($mainCategory);
    $materialProduct = Product::factory()->create([
        'game_category_id' => $gameCategory->id,
        'item_category_id' => $mainCategory->id,
        'name' => 'Material product',
    ]);
    $materialProduct->itemSubcategories()->attach([$material->id, $accessories->id]);
    Product::factory()->create([
        'game_category_id' => $gameCategory->id,
        'item_category_id' => $mainCategory->id,
        'name' => 'Melee product',
    ])->itemSubcategories()->attach($melee);

    $this->get(route('shop', [
        'game' => $gameCategory->id,
        'item_category' => $mainCategory->id,
        'item_subcategory' => $material->id,
    ]))
        ->assertSee('Material product')
        ->assertDontSee('Melee product')
        ->assertSee('Material');

    $this->get(route('product-details.show', $materialProduct))
        ->assertSee('Material')
        ->assertSee('Aksesoris');
});

it('prevents deleting a main item category while it has subcategories', function () {
    $this->actingAs(User::factory()->create());
    $mainCategory = ItemCategory::factory()->create(['name' => 'Joki']);
    ItemCategory::factory()->create(['name' => 'Material', 'parent_id' => $mainCategory->id]);

    $this->delete(route('admin.item-categories.destroy', $mainCategory))
        ->assertSessionHasErrors(['category']);

    $this->assertModelExists($mainCategory);
});

it('clears a deleted subcategory from its products without deactivating them', function () {
    $this->actingAs(User::factory()->create());
    $mainCategory = ItemCategory::factory()->create(['name' => 'Joki']);
    $subcategory = ItemCategory::factory()->create([
        'name' => 'Material',
        'parent_id' => $mainCategory->id,
    ]);
    $product = Product::factory()->create([
        'item_category_id' => $mainCategory->id,
    ]);
    $product->itemSubcategories()->attach($subcategory);

    $this->delete(route('admin.item-categories.destroy', $subcategory))
        ->assertRedirectToRoute('admin.item-categories.index');

    expect($product->fresh()->itemSubcategories->modelKeys())->toBe([])
        ->and($product->fresh()->status)->toBe('active');
});

it('deactivates products when a subcategory is deactivated from its edit form', function () {
    $this->actingAs(User::factory()->create());
    $gameCategory = GameCategory::factory()->create();
    $mainCategory = ItemCategory::factory()->create(['name' => 'Joki']);
    $subcategory = ItemCategory::factory()->create([
        'name' => 'Material',
        'parent_id' => $mainCategory->id,
    ]);
    $gameCategory->itemCategories()->attach($mainCategory);
    $product = Product::factory()->create([
        'item_category_id' => $mainCategory->id,
    ]);
    $product->itemSubcategories()->attach($subcategory);

    $this->put(route('admin.item-categories.update', $subcategory), [
        'name' => 'Material',
        'game_category_id' => $gameCategory->id,
        'parent_id' => $mainCategory->id,
        'status' => 'inactive',
    ])->assertRedirectToRoute('admin.item-categories.index');

    expect($subcategory->fresh()->status)->toBe('inactive')
        ->and($product->fresh()->status)->toBe('inactive');
});

it('renders the add product form with a default variant row', function () {
    $this->actingAs(User::factory()->create());
    GameCategory::factory()->create();
    ItemCategory::factory()->create();

    $this->get(route('admin.products.create'))
        ->assertOk()
        ->assertSee('Add Product')
        ->assertSee('name="meta_description"', false)
        ->assertSeeText('Variant 1')
        ->assertSeeText('Active automatically')
        ->assertDontSee('name="status"', false)
        ->assertSee('Maximum qty', false)
        ->assertSee('data-stock-input', false)
        ->assertSee('type="text" inputmode="numeric" pattern="[0-9]*"', false)
        ->assertSee('data-maximum-quantity readonly', false);
});

it('creates a product as active and redirects to the product list', function () {
    $this->actingAs(User::factory()->create());
    $gameCategory = GameCategory::factory()->create();
    $itemCategory = ItemCategory::factory()->create();
    $input = productInput($gameCategory, $itemCategory, [variantInput()]);
    $input['meta_description'] = 'Manual SEO description for the product.';
    unset($input['status']);

    $this->post(route('admin.products.store'), $input)
        ->assertRedirect(route('admin.products.index'));

    $product = Product::query()->where('name', 'Blox Fruit Account')->firstOrFail();
    expect($product->status)->toBe('active')
        ->and($product->meta_description)->toBe('Manual SEO description for the product.');
});

it('rejects SEO meta descriptions longer than 320 characters', function () {
    $this->actingAs(User::factory()->create());
    $longDescription = str_repeat('a', 321);

    $this->post(route('admin.game-categories.store'), [
        'name' => 'Long Description Game',
        'meta_description' => $longDescription,
    ])->assertInvalid(['meta_description']);

    $gameCategory = GameCategory::factory()->create();
    $itemCategory = ItemCategory::factory()->create();
    $this->post(route('admin.item-categories.store'), [
        'name' => 'Long Description Category',
        'game_category_id' => $gameCategory->id,
        'meta_description' => $longDescription,
    ])->assertInvalid(['meta_description']);

    $input = productInput($gameCategory, $itemCategory, [variantInput()]);
    $input['meta_description'] = $longDescription;
    $this->post(route('admin.products.store'), $input)
        ->assertInvalid(['meta_description']);
});

it('translates the joki item category for Malay and English', function () {
    expect(__('item_categories.joki', [], 'ms'))->toBe('Joki')
        ->and(__('item_categories.joki', [], 'en'))->toBe('Boost Service');
});

it('removes sku storage from product variants', function () {
    expect(Schema::hasColumn('product_variants', 'sku'))->toBeFalse();
});

it('renders inline category creation and variant price/status controls', function () {
    $this->actingAs(User::factory()->create());
    $gameCategory = GameCategory::factory()->create();
    $itemCategory = ItemCategory::factory()->create();
    $product = Product::factory()->create([
        'game_category_id' => $gameCategory->id,
        'item_category_id' => $itemCategory->id,
        'name' => 'Editable Product',
    ]);
    $product->variants()->firstOrFail()->update(['price' => '40000.00']);

    $this->get(route('admin.products.create'))
        ->assertOk()
        ->assertSee(route('admin.game-categories.store'), false)
        ->assertSee(route('admin.item-categories.store'), false);

    $this->get(route('admin.products.index'))
        ->assertOk()
        ->assertSee('Rp 40,000')
        ->assertSee('≈ RM 10.00')
        ->assertSee('≈ $2.67')
        ->assertSee('value="40,000"', false)
        ->assertSee('Save prices')
        ->assertSee('Status for Editable Product')
        ->assertSee(route('admin.products.variant-prices', $product), false);
});

it('renders accessible actions and inline editor controls in the product list', function () {
    $this->actingAs(User::factory()->create());
    $product = Product::factory()->create([
        'name' => 'Accessible Product',
        'status' => 'active',
    ]);

    $this->get(route('admin.products.index'))
        ->assertOk()
        ->assertSee('data-price-cancel', false)
        ->assertSee('product-status-active', false)
        ->assertSee('Change status')
        ->assertSee('<option value="" selected disabled>Change status</option>', false)
        ->assertDontSee('<option value="active" selected>Active</option>', false)
        ->assertSee('<option value="">All</option>', false)
        ->assertDontSee('All games')
        ->assertDontSee('All statuses')
        ->assertDontSee('All stock')
        ->assertSee('data-selected-product-count', false)
        ->assertSee('aria-label="Edit Accessible Product"', false)
        ->assertSee('aria-label="Delete Accessible Product"', false)
        ->assertSee('title="View product"', false)
        ->assertSee('title="Edit product"', false)
        ->assertSee('title="Delete product"', false)
        ->assertDontSee('<span>View</span>', false)
        ->assertDontSee('<span>Edit</span>', false)
        ->assertDontSee('<span>Delete</span>', false);
});

it('renders stock editors for each variant in the product list', function () {
    $this->actingAs(User::factory()->create());
    $product = Product::factory()->create(['name' => 'Stock Editable Product']);
    $firstVariant = $product->variants()->firstOrFail();
    $firstVariant->update(['stock' => 5, 'maximum_quantity' => 5]);
    $secondVariant = ProductVariant::factory()->for($product)->create([
        'name' => 'Premium',
        'stock' => 7,
        'maximum_quantity' => 7,
    ]);

    $this->get(route('admin.products.index'))
        ->assertOk()
        ->assertSee('Stock')
        ->assertSee('Default')
        ->assertSee('Premium')
        ->assertSee('Save stock')
        ->assertSee(route('admin.products.variant-stock', $product), false)
        ->assertSee('name="variants[0][stock]"', false)
        ->assertSee('name="variants[1][stock]"', false);
});

it('creates products active with their variants in one request', function () {
    $this->actingAs(User::factory()->create());
    $gameCategory = GameCategory::factory()->create();
    $itemCategory = ItemCategory::factory()->create();

    $input = productInput($gameCategory, $itemCategory, [
        variantInput(),
        variantInput(['name' => '2x Fruit', 'sort_order' => '1']),
    ]);
    $input['status'] = 'inactive';

    $this->post(route('admin.products.store'), $input)->assertRedirect();

    $product = Product::query()->where('name', 'Blox Fruit Account')->firstOrFail();
    expect($product->status)->toBe('active')
        ->and($product->variants)->toHaveCount(2);
    $this->assertDatabaseHas('product_variants', [
        'product_id' => $product->id,
        'name' => '2x Fruit',
        'sort_order' => 1,
    ]);
    expect($product->is_featured)->toBeTrue();
});

it('saves selected product badges and applies the discount only when its badge is enabled', function () {
    $this->actingAs(User::factory()->create());
    $gameCategory = GameCategory::factory()->create();
    $itemCategory = ItemCategory::factory()->create();
    $input = productInput($gameCategory, $itemCategory, [variantInput()]);
    $input['badges'] = ['promo', 'trending', 'hot', 'discount'];
    $input['discount_percent'] = '15';

    $this->post(route('admin.products.store'), $input)->assertRedirect();

    $product = Product::query()->where('name', 'Blox Fruit Account')->firstOrFail();
    expect($product->badges)->toBe(['promo', 'trending', 'hot', 'discount'])
        ->and((float) $product->discount_percent)->toBe(15.0);

    $this->get(route('admin.products.edit', $product))
        ->assertSee('id="badge-promo" name="badges[]" type="checkbox" value="promo" checked', false)
        ->assertSee('id="badge-discount" name="badges[]" type="checkbox" value="discount" checked', false);
});

it('removes the saved product discount when its badge is unchecked', function () {
    $this->actingAs(User::factory()->create());
    $gameCategory = GameCategory::factory()->create();
    $itemCategory = ItemCategory::factory()->create();
    $product = Product::factory()->create([
        'game_category_id' => $gameCategory->id,
        'item_category_id' => $itemCategory->id,
        'badges' => ['promo', 'discount'],
        'discount_percent' => '15.00',
    ]);
    $variant = $product->variants()->firstOrFail();
    $input = productInput($gameCategory, $itemCategory, [
        variantInput(['id' => (string) $variant->id]),
    ]);

    $this->put(route('admin.products.update', $product), $input)
        ->assertRedirect(route('admin.products.edit', $product));

    expect($product->fresh()->badges)->toBe([])
        ->and($product->fresh()->discount_percent)->toBeNull()
        ->and($product->fresh()->hasDiscount())->toBeFalse();
});

it('requires a valid discount percentage when the discount badge is selected', function () {
    $this->actingAs(User::factory()->create());
    $gameCategory = GameCategory::factory()->create();
    $itemCategory = ItemCategory::factory()->create();
    $input = productInput($gameCategory, $itemCategory, [variantInput()]);
    $input['badges'] = ['discount'];

    $this->post(route('admin.products.store'), $input)
        ->assertInvalid(['discount_percent']);

    expect(Product::query()->exists())->toBeFalse();
});

it('rejects a discount percentage when the discount badge is not selected', function () {
    $this->actingAs(User::factory()->create());
    $gameCategory = GameCategory::factory()->create();
    $itemCategory = ItemCategory::factory()->create();
    $input = productInput($gameCategory, $itemCategory, [variantInput()]);
    $input['discount_percent'] = '15';

    $this->post(route('admin.products.store'), $input)
        ->assertInvalid(['discount_percent']);

    expect(Product::query()->exists())->toBeFalse();
});

it('rejects an unsupported product badge', function () {
    $this->actingAs(User::factory()->create());
    $gameCategory = GameCategory::factory()->create();
    $itemCategory = ItemCategory::factory()->create();
    $input = productInput($gameCategory, $itemCategory, [variantInput()]);
    $input['badges'] = ['unverified'];

    $this->post(route('admin.products.store'), $input)
        ->assertInvalid(['badges.0']);

    expect(Product::query()->exists())->toBeFalse();
});

it('saves a custom account form for a product', function () {
    $this->actingAs(User::factory()->create());
    $gameCategory = GameCategory::factory()->create();
    $itemCategory = ItemCategory::factory()->create();
    $input = productInput($gameCategory, $itemCategory, [variantInput()]);
    $input['purchase_fields'] = [
        ['key' => 'username', 'label' => 'Game username', 'type' => 'text'],
        ['key' => 'password', 'label' => 'Game password', 'type' => 'password'],
        ['key' => 'email', 'label' => 'Game email', 'type' => 'email'],
    ];

    $this->post(route('admin.products.store'), $input)->assertRedirect();

    $product = Product::query()->where('name', 'Blox Fruit Account')->firstOrFail();
    expect($product->purchaseFields())->toBe([
        ['key' => 'username', 'label' => 'Game username', 'type' => 'text'],
        ['key' => 'password', 'label' => 'Game password', 'type' => 'password'],
        ['key' => 'email', 'label' => 'Game email', 'type' => 'email'],
    ]);

    $this->get(route('admin.products.edit', $product))
        ->assertSee('name="purchase_fields[0][key]" value="username"', false)
        ->assertSee('name="purchase_fields[1][type]"', false)
        ->assertSee('Game password');
});

it('rejects duplicate or unsupported custom account form fields', function () {
    $this->actingAs(User::factory()->create());
    $gameCategory = GameCategory::factory()->create();
    $itemCategory = ItemCategory::factory()->create();
    $input = productInput($gameCategory, $itemCategory, [variantInput()]);
    $input['purchase_fields'] = [
        ['key' => 'username', 'label' => 'Username', 'type' => 'text'],
        ['key' => 'username', 'label' => 'Password', 'type' => 'password'],
    ];

    $this->post(route('admin.products.store'), $input)
        ->assertInvalid(['purchase_fields.1.key']);

    expect(Product::query()->count())->toBe(0);

    $input['purchase_fields'][1] = ['key' => 'password', 'label' => 'Password', 'type' => 'hidden'];
    $this->post(route('admin.products.store'), $input)
        ->assertInvalid(['purchase_fields.1.type']);

    expect(Product::query()->count())->toBe(0);

    $input['purchase_fields'][1] = ['key' => 'purchase_details', 'label' => 'Nested field', 'type' => 'text'];
    $this->post(route('admin.products.store'), $input)
        ->assertInvalid(['purchase_fields.1.key']);

    expect(Product::query()->count())->toBe(0);
});

it('toggles product status from the listing action', function () {
    $this->actingAs(User::factory()->create());
    $product = Product::factory()->create(['status' => 'draft']);

    $this->patch(route('admin.products.status', $product))->assertRedirect();

    expect($product->fresh()->status)->toBe('active');
});

it('sets an explicit product status from the listing', function () {
    $this->actingAs(User::factory()->create());
    $product = Product::factory()->create(['status' => 'draft']);

    $this->patch(route('admin.products.status', $product), ['status' => 'inactive'])
        ->assertRedirect();

    expect($product->fresh()->status)->toBe('inactive');
});

it('keeps an out-of-stock product active when activating it from the listing', function () {
    $this->actingAs(User::factory()->create());
    $product = Product::factory()->create(['status' => 'inactive']);
    $product->variants()->firstOrFail()->update(['stock' => 0, 'maximum_quantity' => 0]);

    $this->patch(route('admin.products.status', $product), ['status' => 'active'])
        ->assertRedirect();

    expect($product->fresh()->status)->toBe('active');
});

it('updates variant prices from the product listing endpoint', function () {
    $this->actingAs(User::factory()->create());
    $product = Product::factory()->create();
    $variant = $product->variants()->firstOrFail();

    $this->patch(route('admin.products.variant-prices', $product), [
        'variants' => [
            ['id' => $variant->id, 'price' => '18.75'],
        ],
    ])->assertRedirect();

    expect($variant->fresh()->price)->toBe('18.75');
});

it('updates stock per variant from the product listing and keeps quantity limits aligned', function () {
    $this->actingAs(User::factory()->create());
    $product = Product::factory()->create();
    $firstVariant = $product->variants()->firstOrFail();
    $firstVariant->update([
        'stock' => 5,
        'minimum_quantity' => 3,
        'maximum_quantity' => 5,
    ]);
    $secondVariant = ProductVariant::factory()->for($product)->create([
        'name' => 'Premium',
        'stock' => 7,
        'minimum_quantity' => 2,
        'maximum_quantity' => 7,
    ]);

    $this->patch(route('admin.products.variant-stock', $product), [
        'variants' => [
            ['id' => $firstVariant->id, 'stock' => 2],
            ['id' => $secondVariant->id, 'stock' => 4],
        ],
    ])->assertRedirect();

    expect($firstVariant->fresh()->stock)->toBe(2)
        ->and($firstVariant->fresh()->minimum_quantity)->toBe(2)
        ->and($firstVariant->fresh()->maximum_quantity)->toBe(2)
        ->and($secondVariant->fresh()->stock)->toBe(4)
        ->and($product->fresh()->status)->toBe('active');

    $this->patch(route('admin.products.variant-stock', $product), [
        'variants' => [
            ['id' => $firstVariant->id, 'stock' => 0],
            ['id' => $secondVariant->id, 'stock' => 0],
        ],
    ])->assertRedirect();

    expect($product->fresh()->status)->toBe('active');
});

it('protects product stock updates with admin access and variant ownership validation', function () {
    $product = Product::factory()->create();
    $variant = $product->variants()->firstOrFail();
    $variant->update(['stock' => 5, 'minimum_quantity' => 1, 'maximum_quantity' => 5]);

    $this->patch(route('admin.products.variant-stock', $product), [
        'variants' => [['id' => $variant->id, 'stock' => 8]],
    ])->assertRedirectToRoute('login');

    $this->actingAs(User::factory()->create(['is_admin' => false]))
        ->patch(route('admin.products.variant-stock', $product), [
            'variants' => [['id' => $variant->id, 'stock' => 8]],
        ])
        ->assertForbidden();

    $this->actingAs(User::factory()->create());
    $otherVariant = Product::factory()->create()->variants()->firstOrFail();

    $this->patch(route('admin.products.variant-stock', $product), [
        'variants' => [['id' => $otherVariant->id, 'stock' => 8]],
    ])->assertInvalid(['variants.0.id']);

    $this->patch(route('admin.products.variant-stock', $product), [
        'variants' => [['id' => $variant->id, 'stock' => -1]],
    ])->assertInvalid(['variants.0.stock']);

    expect($variant->fresh()->stock)->toBe(5);
});

it('updates currency rates from the dedicated rates menu and persists toggles', function () {
    $this->actingAs(User::factory()->create());
    expect(ProductCurrencyRate::current()->idr_per_gamepass_bobux)->toBe('150.0000');

    $gameCategory = GameCategory::factory()->create();
    $itemCategory = ItemCategory::factory()->create();
    $product = Product::factory()->create([
        'game_category_id' => $gameCategory->id,
        'item_category_id' => $itemCategory->id,
    ]);
    $product->variants()->firstOrFail()->update(['price' => '40000.00']);

    $this->patch(route('admin.rates.update'), [
        'idr_per_myr' => '4000',
        'idr_per_usd' => '15000',
        'idr_per_robux' => '120',
        'idr_per_gamepass_bobux' => '155',
        'idr_per_send_bobux' => '135',
        'bobux_gift_ingame_enabled' => '1',
        'bobux_gamepass_5_days_enabled' => '1',
        'bobux_login_enabled' => '1',
        'bobux_send_enabled' => '1',
    ])->assertRedirect();

    expect(ProductCurrencyRate::current()->idr_per_myr)->toBe('4000.0000');
    expect(ProductCurrencyRate::current()->idr_per_usd)->toBe('15000.0000');
    expect(ProductCurrencyRate::current()->idr_per_robux)->toBe('120.0000');
    expect(ProductCurrencyRate::current()->idr_per_gamepass_bobux)->toBe('155.0000');
    expect(ProductCurrencyRate::current()->idr_per_send_bobux)->toBe('135.0000');
    expect(ProductCurrencyRate::current()->bobux_gift_ingame_enabled)->toBeTrue()
        ->and(ProductCurrencyRate::current()->bobux_gamepass_5_days_enabled)->toBeTrue()
        ->and(ProductCurrencyRate::current()->bobux_login_enabled)->toBeTrue()
        ->and(ProductCurrencyRate::current()->bobux_send_enabled)->toBeTrue();

    $this->get(route('admin.rates.index'))
        ->assertOk()
        ->assertSee(route('admin.rates.index'), false)
        ->assertSee(route('admin.rates.update'), false)
        ->assertSee('1 RM = IDR')
        ->assertSee('value="4000"', false)
        ->assertSee('value="15000"', false)
        ->assertSee('value="120"', false)
        ->assertSee('value="155"', false)
        ->assertSee('value="135"', false)
        ->assertSee('name="bobux_gift_ingame_enabled"', false)
        ->assertSee('id="bobux_gift_ingame_enabled"', false)
        ->assertSee('name="bobux_send_enabled"', false)
        ->assertSee('Bobux via Send')
        ->assertSee('Bobux Gamepass 5 hari')
        ->assertSee('Bobux via Login');

    $this->patch(route('admin.rates.update'), [
        'idr_per_myr' => '4000',
        'idr_per_usd' => '15000',
        'idr_per_robux' => '120',
        'idr_per_gamepass_bobux' => '155',
        'idr_per_send_bobux' => '135',
        'bobux_gift_ingame_enabled' => '0',
        'bobux_gamepass_5_days_enabled' => '0',
        'bobux_login_enabled' => '0',
        'bobux_send_enabled' => '0',
    ])->assertRedirect();

    expect(ProductCurrencyRate::current()->bobux_gift_ingame_enabled)->toBeFalse()
        ->and(ProductCurrencyRate::current()->bobux_gamepass_5_days_enabled)->toBeFalse()
        ->and(ProductCurrencyRate::current()->bobux_login_enabled)->toBeFalse()
        ->and(ProductCurrencyRate::current()->bobux_send_enabled)->toBeFalse();

    $this->get(route('admin.rates.index'))
        ->assertOk()
        ->assertDontSee('id="bobux_gift_ingame_enabled" name="bobux_gift_ingame_enabled" type="checkbox" value="1" role="switch" checked', false)
        ->assertDontSee('id="bobux_gamepass_5_days_enabled" name="bobux_gamepass_5_days_enabled" type="checkbox" value="1" role="switch" checked', false)
        ->assertDontSee('id="bobux_login_enabled" name="bobux_login_enabled" type="checkbox" value="1" role="switch" checked', false)
        ->assertDontSee('id="bobux_send_enabled" name="bobux_send_enabled" type="checkbox" value="1" role="switch" checked', false);
});

it('rejects zero or negative currency rates', function (string $rate) {
    $this->actingAs(User::factory()->create());

    $this->patch(route('admin.rates.update'), [
        'idr_per_myr' => $rate,
        'idr_per_usd' => '15000',
        'idr_per_robux' => '120',
        'idr_per_gamepass_bobux' => '150',
        'idr_per_send_bobux' => '120',
        'bobux_gift_ingame_enabled' => '1',
        'bobux_gamepass_5_days_enabled' => '1',
        'bobux_login_enabled' => '1',
        'bobux_send_enabled' => '1',
    ])->assertInvalid(['idr_per_myr']);
})->with(['zero' => '0', 'negative' => '-1']);

it('rejects a non-positive Gamepass Bobux rate', function (string $rate) {
    $this->actingAs(User::factory()->create());

    $this->patch(route('admin.rates.update'), [
        'idr_per_myr' => '4000',
        'idr_per_usd' => '15000',
        'idr_per_robux' => '120',
        'idr_per_gamepass_bobux' => $rate,
        'idr_per_send_bobux' => '120',
        'bobux_gift_ingame_enabled' => '1',
        'bobux_gamepass_5_days_enabled' => '1',
        'bobux_login_enabled' => '1',
        'bobux_send_enabled' => '1',
    ])->assertInvalid(['idr_per_gamepass_bobux']);
})->with(['zero' => '0', 'negative' => '-1']);

it('rejects a non-positive Bobux via Send rate', function (string $rate) {
    $this->actingAs(User::factory()->create());

    $this->patch(route('admin.rates.update'), [
        'idr_per_myr' => '4000',
        'idr_per_usd' => '15000',
        'idr_per_robux' => '120',
        'idr_per_gamepass_bobux' => '150',
        'idr_per_send_bobux' => $rate,
        'bobux_gift_ingame_enabled' => '1',
        'bobux_gamepass_5_days_enabled' => '1',
        'bobux_login_enabled' => '1',
        'bobux_send_enabled' => '1',
    ])->assertInvalid(['idr_per_send_bobux']);
})->with(['zero' => '0', 'negative' => '-1']);

it('marks item categories for Bobux pricing and shows their converted price in the product list', function () {
    $this->actingAs(User::factory()->create());
    $gameCategory = GameCategory::factory()->create(['name' => 'Blox Fruit']);

    $this->post(route('admin.item-categories.store'), [
        'name' => 'Permanent',
        'game_category_id' => $gameCategory->id,
        'uses_robux' => '1',
    ])->assertRedirectToRoute('admin.item-categories.index');

    $itemCategory = ItemCategory::query()->where('name', 'Permanent')->firstOrFail();
    $gameCategory->itemCategories()->syncWithoutDetaching($itemCategory->id);
    $product = Product::factory()->create([
        'game_category_id' => $gameCategory->id,
        'item_category_id' => $itemCategory->id,
        'name' => 'Blox Fruit Permanent',
    ]);
    $product->variants()->firstOrFail()->update(['price' => '100.00']);

    $this->get(route('admin.products.index'))
        ->assertOk()
        ->assertSee('Blox Fruit Permanent')
        ->assertSee('Default (Bobux)')
        ->assertSee('Rp 12,000');

    expect($itemCategory->uses_robux)->toBeTrue();
});

it('creates login Bobux products with manual Rupiah prices and a Bobux amount per variant', function () {
    $this->actingAs(User::factory()->create());
    $gameCategory = GameCategory::factory()->create();
    $itemCategory = ItemCategory::factory()->create([
        'bobux_type' => 'login',
        'uses_robux' => false,
    ]);
    $input = productInput($gameCategory, $itemCategory, [
        variantInput(['price' => '25000', 'bobux_amount' => '1200']),
    ]);

    $this->post(route('admin.products.store'), $input)->assertRedirect();

    $variant = ProductVariant::query()->whereHas('product', fn ($query) => $query->where('name', 'Blox Fruit Account'))->sole();
    expect($variant->price)->toBe('25000.00')
        ->and($variant->bobux_amount)->toBe('1200.00');

    $this->get(route('admin.products.edit', $variant->product))
        ->assertOk()
        ->assertSee('Bobux amount')
        ->assertSee('name="variants[0][bobux_amount]" type="number" min="1" step="1" value="1200.00"', false);

    $this->get(route('product-details.show', $variant->product))
        ->assertOk()
        ->assertSee('Rp 25,000')
        ->assertSee('1,200 Bobux');
});

it('requires a positive integer Bobux amount for login product variants', function () {
    $this->actingAs(User::factory()->create());
    $gameCategory = GameCategory::factory()->create();
    $itemCategory = ItemCategory::factory()->create(['bobux_type' => 'login']);
    $input = productInput($gameCategory, $itemCategory, [variantInput()]);

    $this->from(route('admin.products.create'))
        ->post(route('admin.products.store'), $input)
        ->assertSessionHasErrors('variants.0.bobux_amount');

    $input['variants'][0]['bobux_amount'] = '0';
    $this->from(route('admin.products.create'))
        ->post(route('admin.products.store'), $input)
        ->assertSessionHasErrors('variants.0.bobux_amount');

    expect(Product::query()->where('name', 'Blox Fruit Account')->exists())->toBeFalse();
});

it('rejects variant price updates for another product', function () {
    $this->actingAs(User::factory()->create());
    $product = Product::factory()->create();
    $otherProduct = Product::factory()->create();
    $otherVariant = $otherProduct->variants()->firstOrFail();

    $this->patch(route('admin.products.variant-prices', $product), [
        'variants' => [
            ['id' => $otherVariant->id, 'price' => '18.75'],
        ],
    ])->assertInvalid(['variants.0.id']);

    expect($otherVariant->fresh()->price)->not->toBe('18.75');
});

it('stores an optional product image on the public disk', function () {
    Storage::fake('public');
    $this->actingAs(User::factory()->create());
    $gameCategory = GameCategory::factory()->create();
    $itemCategory = ItemCategory::factory()->create();

    $this->post(route('admin.products.store'), array_merge(
        productInput($gameCategory, $itemCategory, [variantInput()]),
        ['image' => UploadedFile::fake()->createWithContent(
            'product.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC'),
        )],
    ))->assertRedirect();

    $product = Product::query()->where('name', 'Blox Fruit Account')->firstOrFail();
    expect($product->image)->not->toBeNull();
    Storage::disk('public')->assertExists($product->image);
});

it('lets admins replace a product photo from the product list', function () {
    Storage::fake('public');
    $admin = User::factory()->create(['is_admin' => true]);
    $oldImage = 'products/old-product.png';
    Storage::disk('public')->put($oldImage, 'old image');
    $product = Product::factory()->create(['image' => $oldImage]);

    $this->actingAs($admin)
        ->get(route('admin.products.index'))
        ->assertSee(route('admin.products.image', $product), false)
        ->assertSee('data-product-image-trigger', false)
        ->assertSee('data-product-image-input', false)
        ->assertSee('data-product-image-save', false);

    $this->withHeader('Accept', 'application/json')
        ->patch(route('admin.products.image', $product), [
            'image' => UploadedFile::fake()->createWithContent(
                'replacement.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC'),
            ),
        ])->assertOk()
        ->assertJsonPath('message', 'Product image updated.')
        ->assertJsonPath('image_url', Storage::disk('public')->url($product->fresh()->image));

    expect($product->fresh()->image)->not->toBe($oldImage);
    Storage::disk('public')->assertExists($product->fresh()->image);
    Storage::disk('public')->assertMissing($oldImage);
});

it('rejects invalid product photo replacements without changing the saved image', function () {
    Storage::fake('public');
    $this->actingAs(User::factory()->create(['is_admin' => true]));
    $oldImage = 'products/old-product.png';
    Storage::disk('public')->put($oldImage, 'old image');
    $product = Product::factory()->create(['image' => $oldImage]);

    $this->withHeader('Accept', 'application/json')
        ->patch(route('admin.products.image', $product), [
            'image' => UploadedFile::fake()->create('notes.txt', 1, 'text/plain'),
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('image')
        ->assertJsonPath('errors.image.0', 'The image field must be an image.');

    expect($product->fresh()->image)->toBe($oldImage);
    Storage::disk('public')->assertExists($oldImage);
});

it('protects product photo updates from guests and non-admin users', function () {
    $product = Product::factory()->create();

    $this->patch(route('admin.products.image', $product))
        ->assertRedirectToRoute('login');

    $this->actingAs(User::factory()->create(['is_admin' => false]))
        ->patch(route('admin.products.image', $product))
        ->assertForbidden();

    expect($product->fresh()->image)->toBeNull();
});

it('points the public storage link at the configured public disk root', function () {
    expect(array_values(config('filesystems.links')))
        ->toContain(config('filesystems.disks.public.root'));
});

it('reports a storage error when a product image cannot be stored', function () {
    $gameCategory = GameCategory::factory()->create();
    $itemCategory = ItemCategory::factory()->create();
    $disk = Mockery::mock(FilesystemAdapter::class);
    $disk->shouldReceive('putFileAs')->once()->andReturn(false);
    Storage::shouldReceive('disk')->once()->with('public')->andReturn($disk);

    $this->actingAs(User::factory()->create())
        ->from(route('admin.products.create'))
        ->post(route('admin.products.store'), array_merge(
            productInput($gameCategory, $itemCategory, [variantInput()]),
            ['image' => UploadedFile::fake()->createWithContent(
                'product.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC'),
            )],
        ))
        ->assertRedirect(route('admin.products.create'))
        ->assertSessionHasErrors('image');

    expect(Product::query()->exists())->toBeFalse();
});

it('rejects products without a variant and leaves no product behind', function () {
    $this->actingAs(User::factory()->create());
    $gameCategory = GameCategory::factory()->create();
    $itemCategory = ItemCategory::factory()->create();
    $input = productInput($gameCategory, $itemCategory, []);
    unset($input['variants']);

    $this->post(route('admin.products.store'), $input)->assertInvalid(['variants']);

    expect(Product::query()->count())->toBe(0);
});

it('rejects a maximum quantity below the minimum quantity', function () {
    $this->actingAs(User::factory()->create());
    $gameCategory = GameCategory::factory()->create();
    $itemCategory = ItemCategory::factory()->create();

    $this->post(route('admin.products.store'), productInput($gameCategory, $itemCategory, [
        variantInput(['minimum_quantity' => '5', 'maximum_quantity' => '4']),
    ]))->assertInvalid(['variants.0.maximum_quantity']);

    expect(Product::query()->count())->toBe(0);
});

it('requires maximum quantity to match stock and keeps zero-stock products active', function () {
    $this->actingAs(User::factory()->create());
    $gameCategory = GameCategory::factory()->create();
    $itemCategory = ItemCategory::factory()->create();

    $this->post(route('admin.products.store'), productInput($gameCategory, $itemCategory, [
        variantInput(['stock' => '8', 'maximum_quantity' => '7']),
    ]))->assertInvalid(['variants.0.maximum_quantity']);

    $this->post(route('admin.products.store'), productInput($gameCategory, $itemCategory, [
        variantInput(['stock' => '0']),
    ]))->assertRedirect();

    $this->assertDatabaseHas('product_variants', [
        'name' => 'Default',
        'stock' => 0,
        'maximum_quantity' => 0,
    ]);
    expect(Product::query()->where('name', 'Blox Fruit Account')->value('status'))->toBe('active');
});

it('seeds the requested categories, products, and variants', function () {
    config([
        'store.seed_admin.name' => 'Seeder Admin',
        'store.seed_admin.email' => 'seeder-admin@example.test',
        'store.seed_admin.password' => 'local-seeder-admin-password',
    ]);

    $this->seed(DatabaseSeeder::class);

    expect(GameCategory::query()->count())->toBe(4);
    expect(ItemCategory::query()->count())->toBe(4);
    expect(Product::query()->count())->toBe(4);
    expect(ProductVariant::query()->count())->toBe(6);

    $admin = User::query()->where('email', 'seeder-admin@example.test')->firstOrFail();
    expect($admin->is_admin)->toBeTrue();
    expect(Hash::check('local-seeder-admin-password', $admin->password))->toBeTrue();

    $this->post(route('login.store'), [
        'email' => 'seeder-admin@example.test',
        'password' => 'local-seeder-admin-password',
    ])->assertRedirectToRoute('home');

    $this->assertAuthenticatedAs($admin);
    $this->get(route('admin.products.index'))->assertOk();

    config(['store.seed_admin.password' => 'a-different-local-admin-password']);
    $this->seed(DatabaseSeeder::class);

    expect(Hash::check('local-seeder-admin-password', $admin->fresh()->password))->toBeTrue();
});

it('rejects a short password when seeding an admin account', function () {
    config([
        'store.seed_admin.email' => 'seeder-admin@example.test',
        'store.seed_admin.password' => 'short-password',
    ]);

    expect(fn () => $this->seed(DatabaseSeeder::class))
        ->toThrow(RuntimeException::class, 'at least 16 characters');
});

it('requires configured credentials when seeding an admin account', function () {
    config([
        'store.seed_admin.email' => null,
        'store.seed_admin.password' => null,
    ]);

    expect(fn () => $this->seed(DatabaseSeeder::class))
        ->toThrow(RuntimeException::class, 'STORE_SEED_ADMIN_EMAIL');
});

it('does not promote an existing customer while seeding an admin account', function () {
    config([
        'store.seed_admin.email' => 'existing-customer@example.test',
        'store.seed_admin.password' => 'local-seeder-admin-password',
    ]);
    $customer = User::factory()->create([
        'email' => 'existing-customer@example.test',
        'is_admin' => false,
    ]);

    expect(fn () => $this->seed(DatabaseSeeder::class))
        ->toThrow(RuntimeException::class, 'belongs to a non-admin user');

    expect($customer->fresh()->is_admin)->toBeFalse();
});

it('updates variants and removes omitted variants', function () {
    $this->actingAs(User::factory()->create());
    $gameCategory = GameCategory::factory()->create();
    $itemCategory = ItemCategory::factory()->create();
    $product = Product::factory()->create([
        'game_category_id' => $gameCategory->id,
        'item_category_id' => $itemCategory->id,
    ]);
    $variant = $product->variants()->firstOrFail();
    ProductVariant::factory()->for($product)->create(['name' => 'Remove me']);

    $input = productInput($gameCategory, $itemCategory, [
        variantInput(['id' => (string) $variant->id, 'name' => 'Updated Default']),
    ]);
    $input['meta_description'] = 'Updated SEO description for the product.';

    $this->put(route('admin.products.update', $product), $input)
        ->assertRedirect(route('admin.products.edit', $product));

    expect($product->variants()->count())->toBe(1);
    expect($variant->fresh()->name)->toBe('Updated Default');
    expect($product->fresh()->meta_description)->toBe('Updated SEO description for the product.');
    $this->assertDatabaseMissing('product_variants', [
        'product_id' => $product->id,
        'name' => 'Remove me',
    ]);

    $updatedInput = productInput($gameCategory, $itemCategory, [
        variantInput(['id' => (string) $variant->id, 'name' => 'Updated Default']),
    ]);
    unset($updatedInput['is_featured']);

    $this->put(route('admin.products.update', $product), $updatedInput)->assertRedirect();

    expect($product->fresh()->is_featured)->toBeFalse();
});

it('renders saved variants on product edit and detail pages', function () {
    $this->actingAs(User::factory()->create());
    $product = Product::factory()->create(['name' => 'Saved Product']);
    $variant = $product->variants()->firstOrFail();

    $this->get(route('admin.products.edit', $product))
        ->assertOk()
        ->assertSee('Edit Product')
        ->assertSee($variant->name);

    $this->get(route('admin.products.show', $product))
        ->assertOk()
        ->assertSee('Saved Product')
        ->assertSee($variant->name)
        ->assertDontSee('SKU');
});

it('does not allow removing the final product variant', function () {
    $this->actingAs(User::factory()->create());
    $gameCategory = GameCategory::factory()->create();
    $itemCategory = ItemCategory::factory()->create();
    $product = Product::factory()->create([
        'game_category_id' => $gameCategory->id,
        'item_category_id' => $itemCategory->id,
    ]);
    $input = productInput($gameCategory, $itemCategory, []);

    $this->put(route('admin.products.update', $product), $input)->assertInvalid(['variants']);

    expect($product->variants()->count())->toBe(1);
});

it('filters the product listing without omitting related category names', function () {
    $this->actingAs(User::factory()->create());
    $gameCategory = GameCategory::factory()->create(['name' => 'Roblox']);
    $itemCategory = ItemCategory::factory()->create(['name' => 'Account']);
    Product::factory()->create([
        'game_category_id' => $gameCategory->id,
        'item_category_id' => $itemCategory->id,
        'name' => 'Roblox Account',
        'status' => 'active',
        'is_featured' => true,
    ]);
    Product::factory()->create(['name' => 'Other Product']);

    $this->get(route('admin.products.index', [
        'game_category_id' => $gameCategory->id,
        'status' => 'active',
        'featured' => '1',
    ]))
        ->assertOk()
        ->assertSee('aria-label="Product filters"', false)
        ->assertSee('Apply filters')
        ->assertSee('3 active filters')
        ->assertSee('Clear filters')
        ->assertSee('Roblox Account')
        ->assertSee('Roblox')
        ->assertSee('Account')
        ->assertDontSee('Other Product');
});

it('omits variant counts and creation dates from the product listing', function () {
    $this->actingAs(User::factory()->create());
    Product::factory()->create();

    $this->get(route('admin.products.index'))
        ->assertDontSee('<th>Variants</th>', false)
        ->assertDontSee('<th>Created</th>', false);
});

it('filters products with no variants in stock', function () {
    $this->actingAs(User::factory()->create());
    $outOfStockProduct = Product::factory()->create(['name' => 'Out of stock product']);
    $outOfStockProduct->variants()->firstOrFail()->update(['stock' => 0]);

    $availableProduct = Product::factory()->create(['name' => 'Available product']);
    $availableProduct->variants()->firstOrFail()->update(['stock' => 5]);

    $partiallyAvailableProduct = Product::factory()->create(['name' => 'Partially available product']);
    $emptyVariant = $partiallyAvailableProduct->variants()->firstOrFail();
    $emptyVariant->update(['stock' => 0]);
    $availableVariant = ProductVariant::factory()->for($partiallyAvailableProduct)->create([
        'stock' => 2,
        'maximum_quantity' => 2,
    ]);

    $this->get(route('admin.products.index', ['stock' => 'out_of_stock']))
        ->assertSee('Out of stock product')
        ->assertDontSee('Available product')
        ->assertSee('Partially available product')
        ->assertSee('value="out_of_stock" selected', false)
        ->assertSee('id="stock-'.$partiallyAvailableProduct->id.'-'.$emptyVariant->id.'"', false)
        ->assertDontSee('id="stock-'.$partiallyAvailableProduct->id.'-'.$availableVariant->id.'"', false)
        ->assertSee('type="text" inputmode="numeric"', false)
        ->assertSee('input.addEventListener(\'focus\', () => input.select());', false);
});

it('keeps a product active when its last in-stock variant is set to zero', function () {
    $this->actingAs(User::factory()->create());
    $gameCategory = GameCategory::factory()->create();
    $itemCategory = ItemCategory::factory()->create();
    $product = Product::factory()->create([
        'game_category_id' => $gameCategory->id,
        'item_category_id' => $itemCategory->id,
        'status' => 'active',
    ]);
    $variant = $product->variants()->firstOrFail();
    $variant->update(['stock' => 4, 'maximum_quantity' => 4]);

    $this->put(route('admin.products.update', $product), productInput($gameCategory, $itemCategory, [
        variantInput(['id' => (string) $variant->id, 'stock' => '0']),
    ]))->assertRedirect(route('admin.products.edit', $product));

    expect($product->fresh()->status)->toBe('active');
});

it('keeps a product active when another variant remains in stock', function () {
    $this->actingAs(User::factory()->create());
    $gameCategory = GameCategory::factory()->create();
    $itemCategory = ItemCategory::factory()->create();
    $product = Product::factory()->create([
        'game_category_id' => $gameCategory->id,
        'item_category_id' => $itemCategory->id,
        'status' => 'active',
    ]);
    $firstVariant = $product->variants()->firstOrFail();
    $firstVariant->update(['stock' => 4, 'maximum_quantity' => 4]);
    $secondVariant = ProductVariant::factory()->for($product)->create([
        'name' => 'Second variant',
        'stock' => 2,
        'maximum_quantity' => 2,
    ]);

    $this->put(route('admin.products.update', $product), productInput($gameCategory, $itemCategory, [
        variantInput(['id' => (string) $firstVariant->id, 'stock' => '0']),
        variantInput(['id' => (string) $secondVariant->id, 'name' => 'Second variant', 'stock' => '2']),
    ]))->assertRedirect(route('admin.products.edit', $product));

    expect($product->fresh()->status)->toBe('active');
});

it('renders multi-select and delete controls for products and categories', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('admin.products.index'))
        ->assertOk()
        ->assertSee('id="bulk-product-form"', false)
        ->assertSee('id="select-all-products"', false)
        ->assertSee('name="ids[]"', false)
        ->assertSee('value="activate"', false)
        ->assertSee('value="set_purchase_fields"', false)
        ->assertSee('Remove from store (keep ratings)', false)
        ->assertSee('name="purchase_fields[0][key]"', false)
        ->assertSee('same fields will replace the existing buyer fields', false);

    $this->get(route('admin.game-categories.index'))
        ->assertOk()
        ->assertSee('id="bulk-category-form"', false)
        ->assertSee('id="select-all-categories"', false)
        ->assertSee('name="ids[]"', false)
        ->assertSee('Permanently delete', false);
});

it('archives selected products without changing unselected products', function () {
    $this->actingAs(User::factory()->create());
    $selectedProducts = Product::factory()->count(2)->create();
    $unselectedProduct = Product::factory()->create();

    $this->post(route('admin.products.bulk'), [
        'action' => 'archive',
        'ids' => $selectedProducts->modelKeys(),
    ])->assertRedirect();

    foreach ($selectedProducts as $product) {
        expect($product->fresh()->status)->toBe('inactive');
    }
    expect($unselectedProduct->fresh()->status)->toBe('active');
});

it('activates selected products without changing unselected products', function () {
    $this->actingAs(User::factory()->create());
    $selectedProducts = Product::factory()->count(2)->create(['status' => 'inactive']);
    $unselectedProduct = Product::factory()->create(['status' => 'inactive']);

    $this->post(route('admin.products.bulk'), [
        'action' => 'activate',
        'ids' => $selectedProducts->modelKeys(),
    ])->assertRedirect()
        ->assertSessionHas('success', 'Selected products activated.');

    foreach ($selectedProducts as $product) {
        expect($product->fresh()->status)->toBe('active');
    }
    expect($unselectedProduct->fresh()->status)->toBe('inactive');
});

it('replaces buyer fields on all selected products without changing unselected products', function () {
    $this->actingAs(User::factory()->create());
    $existingFields = [['key' => 'old_field', 'label' => 'Old field', 'type' => 'text']];
    $firstProduct = Product::factory()->create(['purchase_fields' => $existingFields]);
    $secondProduct = Product::factory()->create(['purchase_fields' => $existingFields]);
    $unselectedProduct = Product::factory()->create(['purchase_fields' => $existingFields]);
    $newFields = [
        ['key' => 'game_id', 'label' => 'Game ID', 'type' => 'text'],
        ['key' => 'server_id', 'label' => 'Server ID', 'type' => 'text'],
    ];

    $this->post(route('admin.products.bulk'), [
        'action' => 'set_purchase_fields',
        'ids' => [$firstProduct->id, $secondProduct->id],
        'purchase_fields' => $newFields,
    ])->assertRedirect()
        ->assertSessionHas('success', 'Customer fields replaced for selected products.');

    expect($firstProduct->fresh()->purchaseFields())->toBe($newFields)
        ->and($secondProduct->fresh()->purchaseFields())->toBe($newFields)
        ->and($unselectedProduct->fresh()->purchaseFields())->toBe($existingFields);
});

it('requires buyer fields when bulk replacing product fields', function () {
    $this->actingAs(User::factory()->create());
    $existingFields = [['key' => 'old_field', 'label' => 'Old field', 'type' => 'text']];
    $product = Product::factory()->create(['purchase_fields' => $existingFields]);

    $this->post(route('admin.products.bulk'), [
        'action' => 'set_purchase_fields',
        'ids' => [$product->id],
    ])->assertInvalid(['purchase_fields']);

    expect($product->fresh()->purchaseFields())->toBe($existingFields);
});

it('rejects duplicate buyer fields when bulk replacing product fields', function () {
    $this->actingAs(User::factory()->create());
    $existingFields = [['key' => 'old_field', 'label' => 'Old field', 'type' => 'text']];
    $product = Product::factory()->create(['purchase_fields' => $existingFields]);

    $this->post(route('admin.products.bulk'), [
        'action' => 'set_purchase_fields',
        'ids' => [$product->id],
        'purchase_fields' => [
            ['key' => 'game_id', 'label' => 'Game ID', 'type' => 'text'],
            ['key' => 'game_id', 'label' => 'Duplicate ID', 'type' => 'text'],
        ],
    ])->assertInvalid(['purchase_fields.1.key']);

    expect($product->fresh()->purchaseFields())->toBe($existingFields);
});

it('removes selected products from the store while keeping their images and variants', function () {
    Storage::fake('public');
    $this->actingAs(User::factory()->create());
    $firstProduct = Product::factory()->create(['image' => 'products/first.png']);
    $secondProduct = Product::factory()->create(['image' => 'products/second.png']);
    Storage::disk('public')->put('products/first.png', 'first');
    Storage::disk('public')->put('products/second.png', 'second');
    $variantIds = $firstProduct->variants()->pluck('id')->all();

    $this->post(route('admin.products.bulk'), [
        'action' => 'delete',
        'ids' => [$firstProduct->id, $secondProduct->id],
    ])->assertRedirect();

    expect(Product::query()->find($firstProduct->id))->toBeNull()
        ->and(Product::query()->find($secondProduct->id))->toBeNull()
        ->and(Product::withTrashed()->findOrFail($firstProduct->id)->trashed())->toBeTrue()
        ->and(Product::withTrashed()->findOrFail($secondProduct->id)->trashed())->toBeTrue();
    $this->assertDatabaseHas('product_variants', ['id' => $variantIds[0]]);
    Storage::disk('public')->assertExists('products/first.png');
    Storage::disk('public')->assertExists('products/second.png');
});

it('removes products with order history while preserving their ratings', function () {
    $user = User::factory()->create();
    $this->actingAs($user);
    $products = collect();
    $reviews = collect();

    foreach (['Individual delete product', 'Bulk delete product'] as $name) {
        $product = Product::factory()->create(['name' => $name]);
        $variant = $product->variants()->firstOrFail();
        $order = Order::query()->create([
            'user_id' => $user->id,
            'status' => 'completed',
            'total' => $variant->price,
            'completed_at' => now(),
            'customer_completed_at' => now(),
        ]);
        $order->items()->create([
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'product_name' => $product->name,
            'variant_name' => $variant->name,
            'quantity' => 1,
            'unit_price' => $variant->price,
        ]);
        $reviews->push(ProductReview::query()->create([
            'product_id' => $product->id,
            'user_id' => $user->id,
            'order_id' => $order->id,
            'rating' => 5,
            'is_anonymous' => false,
            'is_hidden' => false,
            'comment' => 'Product rating remains after deletion.',
        ]));
        $products->push($product);
    }

    $this->delete(route('admin.products.destroy', $products[0]))
        ->assertRedirect(route('admin.products.index'))
        ->assertSessionHas('success', 'Product removed from the store. Its ratings and order history were kept.');
    $this->post(route('admin.products.bulk'), [
        'action' => 'delete',
        'ids' => [$products[1]->id],
    ])->assertRedirect()
        ->assertSessionHas('success', 'Selected products removed from the store. Their ratings and order history were kept.');

    foreach ($products as $index => $product) {
        $review = $reviews[$index]->fresh();

        expect(Product::query()->find($product->id))->toBeNull()
            ->and(Product::withTrashed()->findOrFail($product->id)->trashed())->toBeTrue()
            ->and($review->product->name)->toBe($product->name);
        $this->assertDatabaseHas('product_reviews', [
            'id' => $review->id,
            'product_id' => $product->id,
            'rating' => 5,
        ]);
        $this->assertDatabaseHas('order_items', ['product_id' => $product->id]);
    }

    $this->get(route('admin.products.index'))
        ->assertDontSee('Individual delete product')
        ->assertDontSee('Bulk delete product');
    $this->get(route('reviews.index'))
        ->assertSee('Individual delete product')
        ->assertSee('Bulk delete product')
        ->assertSee('Product rating remains after deletion.');
    $this->get(route('product-details.show', $products[0]))
        ->assertNotFound();
});

it('keeps deleted products detached when their categories are removed', function () {
    $this->actingAs(User::factory()->create());
    $gameCategory = GameCategory::factory()->create();
    $itemCategory = ItemCategory::factory()->create();
    $gameCategory->itemCategories()->attach($itemCategory);
    $product = Product::factory()->create([
        'game_category_id' => $gameCategory->id,
        'item_category_id' => $itemCategory->id,
    ]);
    $product->delete();

    $this->delete(route('admin.game-categories.destroy', $gameCategory))
        ->assertRedirect(route('admin.game-categories.index'));

    $this->assertDatabaseHas('products', [
        'id' => $product->id,
        'game_category_id' => null,
        'item_category_id' => $itemCategory->id,
    ]);

    $this->delete(route('admin.item-categories.destroy', $itemCategory))
        ->assertRedirect(route('admin.item-categories.index'));

    $this->assertDatabaseHas('products', [
        'id' => $product->id,
        'game_category_id' => null,
        'item_category_id' => null,
    ]);
    expect(Product::withTrashed()->findOrFail($product->id)->trashed())->toBeTrue();
});

it('does not reuse the slug of a removed product', function () {
    $removedProduct = Product::factory()->create(['name' => 'Removed product']);
    $removedProduct->delete();

    $replacementProduct = Product::factory()->create(['name' => 'Removed product']);

    expect($replacementProduct->slug)->not->toBe($removedProduct->slug);
});

it('archives selected item categories and deactivates their products', function () {
    $this->actingAs(User::factory()->create());
    $firstCategory = ItemCategory::factory()->create();
    $secondCategory = ItemCategory::factory()->create();
    $firstProduct = Product::factory()->create(['item_category_id' => $firstCategory->id]);
    $secondProduct = Product::factory()->create(['item_category_id' => $secondCategory->id]);
    $unselectedCategory = ItemCategory::factory()->create();
    $unselectedProduct = Product::factory()->create(['item_category_id' => $unselectedCategory->id]);

    $this->post(route('admin.item-categories.bulk'), [
        'action' => 'archive',
        'ids' => [$firstCategory->id, $secondCategory->id],
    ])->assertRedirect();

    expect($firstCategory->fresh()->status)->toBe('inactive')
        ->and($secondCategory->fresh()->status)->toBe('inactive')
        ->and($firstProduct->fresh()->status)->toBe('inactive')
        ->and($secondProduct->fresh()->status)->toBe('inactive')
        ->and($unselectedCategory->fresh()->status)->toBe('active')
        ->and($unselectedProduct->fresh()->status)->toBe('active');
});

it('deletes a game category and deactivates its linked item categories and products', function () {
    $this->actingAs(User::factory()->create());
    $gameCategory = GameCategory::factory()->create();
    $otherGameCategory = GameCategory::factory()->create();
    $itemCategory = ItemCategory::factory()->create();
    $gameCategory->itemCategories()->attach($itemCategory);
    $otherGameCategory->itemCategories()->attach($itemCategory);
    $gameProduct = Product::factory()->create([
        'game_category_id' => $gameCategory->id,
        'item_category_id' => $itemCategory->id,
    ]);
    $sharedItemProduct = Product::factory()->create([
        'game_category_id' => $otherGameCategory->id,
        'item_category_id' => $itemCategory->id,
    ]);
    $unrelatedProduct = Product::factory()->create(['game_category_id' => $otherGameCategory->id]);

    $this->delete(route('admin.game-categories.destroy', $gameCategory))
        ->assertRedirectToRoute('admin.game-categories.index');

    $this->assertDatabaseMissing('game_categories', ['id' => $gameCategory->id]);
    $this->assertDatabaseMissing('game_category_item_category', [
        'game_category_id' => $gameCategory->id,
        'item_category_id' => $itemCategory->id,
    ]);
    expect($itemCategory->fresh()->status)->toBe('inactive');
    expect($gameProduct->fresh()->status)->toBe('inactive');
    expect($gameProduct->fresh()->game_category_id)->toBeNull();
    expect($sharedItemProduct->fresh()->status)->toBe('inactive');
    expect($sharedItemProduct->fresh()->game_category_id)->toBe($otherGameCategory->id);
    expect($unrelatedProduct->fresh()->status)->toBe('active');
});

it('bulk deletes game categories and deactivates products before detaching their game references', function () {
    $this->actingAs(User::factory()->create());
    $gameCategory = GameCategory::factory()->create();
    $itemCategory = ItemCategory::factory()->create();
    $gameCategory->itemCategories()->attach($itemCategory);
    $product = Product::factory()->create([
        'game_category_id' => $gameCategory->id,
        'item_category_id' => $itemCategory->id,
    ]);
    $unrelatedGame = GameCategory::factory()->create();
    $unrelatedProduct = Product::factory()->create(['game_category_id' => $unrelatedGame->id]);

    $this->post(route('admin.game-categories.bulk'), [
        'action' => 'delete',
        'ids' => [$gameCategory->id],
    ])->assertRedirect();

    $this->assertDatabaseMissing('game_categories', ['id' => $gameCategory->id]);
    expect($itemCategory->fresh()->status)->toBe('inactive');
    expect($product->fresh()->status)->toBe('inactive');
    expect($product->fresh()->game_category_id)->toBeNull();
    expect($unrelatedProduct->fresh()->status)->toBe('active');
});

it('deletes an item category and deactivates its product without deleting order history', function () {
    $user = User::factory()->create();
    $this->actingAs($user);
    $itemCategory = ItemCategory::factory()->create();
    $product = Product::factory()->create(['item_category_id' => $itemCategory->id]);
    $variant = $product->variants()->firstOrFail();
    $order = Order::query()->create([
        'user_id' => $user->id,
        'status' => 'pending',
        'total' => $variant->price,
    ]);
    $orderItem = $order->items()->create([
        'product_id' => $product->id,
        'product_variant_id' => $variant->id,
        'product_name' => $product->name,
        'variant_name' => $variant->name,
        'quantity' => 1,
        'unit_price' => $variant->price,
    ]);

    $this->delete(route('admin.item-categories.destroy', $itemCategory))
        ->assertRedirectToRoute('admin.item-categories.index');

    $this->assertDatabaseMissing('item_categories', ['id' => $itemCategory->id]);
    expect($product->fresh()->status)->toBe('inactive');
    expect($product->fresh()->item_category_id)->toBeNull();
    $this->assertDatabaseHas('order_items', ['id' => $orderItem->id, 'product_id' => $product->id]);
});

it('bulk deletes item categories and deactivates linked products', function () {
    $this->actingAs(User::factory()->create());
    $firstItemCategory = ItemCategory::factory()->create();
    $secondItemCategory = ItemCategory::factory()->create();
    $firstProduct = Product::factory()->create(['item_category_id' => $firstItemCategory->id]);
    $secondProduct = Product::factory()->create(['item_category_id' => $secondItemCategory->id]);
    $unselectedItemCategory = ItemCategory::factory()->create();
    $unselectedProduct = Product::factory()->create(['item_category_id' => $unselectedItemCategory->id]);

    $this->post(route('admin.item-categories.bulk'), [
        'action' => 'delete',
        'ids' => [$firstItemCategory->id, $secondItemCategory->id],
    ])->assertRedirect();

    $this->assertDatabaseMissing('item_categories', ['id' => $firstItemCategory->id]);
    $this->assertDatabaseMissing('item_categories', ['id' => $secondItemCategory->id]);
    expect($firstProduct->fresh()->status)->toBe('inactive');
    expect($firstProduct->fresh()->item_category_id)->toBeNull();
    expect($secondProduct->fresh()->status)->toBe('inactive');
    expect($secondProduct->fresh()->item_category_id)->toBeNull();
    expect($unselectedItemCategory->fresh()->status)->toBe('active');
    expect($unselectedProduct->fresh()->status)->toBe('active');
    expect($unselectedProduct->fresh()->item_category_id)->toBe($unselectedItemCategory->id);
});

it('allows viewing and editing a product after its game category has been deleted', function () {
    $this->actingAs(User::factory()->create());
    $gameCategory = GameCategory::factory()->create();
    $itemCategory = ItemCategory::factory()->create();
    $gameCategory->itemCategories()->attach($itemCategory);
    $product = Product::factory()->create([
        'game_category_id' => $gameCategory->id,
        'item_category_id' => $itemCategory->id,
        'status' => 'inactive',
    ]);

    $this->delete(route('admin.game-categories.destroy', $gameCategory))->assertRedirect();

    $this->get(route('admin.products.edit', $product))
        ->assertOk()
        ->assertSee('Choose a game', false);
    $this->get(route('admin.products.show', $product))
        ->assertOk()
        ->assertSee('Game category')
        ->assertSee('—');
});
