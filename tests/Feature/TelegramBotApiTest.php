<?php

use App\Models\GameCategory;
use App\Models\Product;
use App\Models\TelegramAccountDraft;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config(['services.telegram.service_token' => 'test-telegram-service-token']);
});

it('requires the bot service bearer token', function () {
    $this->getJson('/api/v1/telegram-bot/games')
        ->assertUnauthorized();

    $this->getJson('/api/v1/telegram-bot/games', [
        'Authorization' => 'Bearer incorrect-token',
    ])->assertUnauthorized();
});

it('returns active games and current telegram rates to the bot service', function () {
    $activeGame = GameCategory::factory()->create([
        'name' => 'Active Game',
        'status' => 'active',
    ]);
    GameCategory::factory()->create([
        'name' => 'Inactive Game',
        'status' => 'inactive',
    ]);

    $headers = ['Authorization' => 'Bearer test-telegram-service-token'];

    $this->getJson('/api/v1/telegram-bot/games', $headers)
        ->assertOk()
        ->assertJsonPath('data.0.id', $activeGame->id)
        ->assertJsonCount(1, 'data');

    $this->getJson('/api/v1/telegram-bot/rates', $headers)
        ->assertOk()
        ->assertJsonStructure(['data' => ['idr_per_myr', 'idr_per_usd']]);
});

it('creates an account product once for an idempotent bot request', function () {
    Storage::fake('public');
    $gameCategory = GameCategory::factory()->create([
        'name' => 'Blox Fruit',
        'status' => 'active',
    ]);
    $imageContents = file_get_contents(public_path('images/logo.png'));
    $headers = [
        'Accept' => 'application/json',
        'Authorization' => 'Bearer test-telegram-service-token',
    ];
    $payload = [
        'request_id' => 'a812fbc8-d9ad-4b9f-8aa3-30695d2edc12',
        'telegram_user_id' => '12345',
        'chat_id' => '12345',
        'game_category_id' => $gameCategory->id,
        'username' => 'SampleAccount',
        'website_title' => 'Sample Blox Fruit Account',
        'description' => 'Level 2800 account',
        'price_idr' => 55000,
        'images' => [
            UploadedFile::fake()->createWithContent('account.png', $imageContents),
        ],
    ];

    $firstResponse = $this->post('/api/v1/telegram-bot/products', $payload, $headers)
        ->assertCreated()
        ->assertJsonStructure(['data' => ['product_id', 'product_url']]);
    $productId = $firstResponse->json('data.product_id');

    $this->post('/api/v1/telegram-bot/products', $payload, $headers)
        ->assertOk()
        ->assertJsonPath('data.product_id', $productId);

    $this->assertDatabaseCount('products', 1);
    $this->assertDatabaseCount('telegram_account_drafts', 1);
    $this->assertDatabaseHas('telegram_account_drafts', [
        'external_id' => $payload['request_id'],
        'product_id' => $productId,
    ]);

    $product = Product::query()->findOrFail($productId);
    expect($product->is_account_listing)->toBeTrue()
        ->and($product->variants()->firstOrFail()->price)->toBe('55000.00');
    Storage::disk('public')->assertExists($product->image);

    $this->postJson('/api/v1/telegram-bot/listings/'.$payload['request_id'].'/published', [], $headers)
        ->assertOk();

    expect(TelegramAccountDraft::query()->where('external_id', $payload['request_id'])->value('status'))
        ->toBe('published');
});

it('rejects products for inactive game categories', function () {
    Storage::fake('public');
    $gameCategory = GameCategory::factory()->create(['status' => 'inactive']);
    $headers = [
        'Accept' => 'application/json',
        'Authorization' => 'Bearer test-telegram-service-token',
    ];

    $this->post('/api/v1/telegram-bot/products', [
        'request_id' => 'a812fbc8-d9ad-4b9f-8aa3-30695d2edc12',
        'telegram_user_id' => '12345',
        'chat_id' => '12345',
        'game_category_id' => $gameCategory->id,
        'username' => 'SampleAccount',
        'description' => 'Level 2800 account',
        'price_idr' => 55000,
        'images' => [
            UploadedFile::fake()->createWithContent('account.png', file_get_contents(public_path('images/logo.png'))),
        ],
    ], $headers)->assertUnprocessable();

    $this->assertDatabaseCount('products', 0);
    $this->assertDatabaseCount('telegram_account_drafts', 0);
});
