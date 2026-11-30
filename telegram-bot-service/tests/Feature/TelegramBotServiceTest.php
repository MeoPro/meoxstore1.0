<?php

namespace Tests\Feature;

use App\Jobs\ProcessTelegramUpdate;
use App\Jobs\PublishTelegramAccountListing;
use App\Models\TelegramAccountDraft;
use App\Models\TelegramUpdate;
use App\Services\AccountListingFormatter;
use App\Services\TelegramAccountPostingBot;
use App\Services\TelegramAccountRates;
use App\Services\TelegramBotApi;
use App\Services\WebsiteApiClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

class TelegramBotServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_webhook_authenticates_and_queues_allowed_admin_updates(): void
    {
        config([
            'services.telegram.admin_ids' => ['12345'],
            'services.telegram.webhook_secret' => 'webhook-secret',
        ]);
        Queue::fake([ProcessTelegramUpdate::class]);

        $response = $this->postJson('/api/telegram/webhook', [
            'update_id' => 100,
            'message' => [
                'from' => ['id' => 12345],
                'chat' => ['id' => 12345, 'type' => 'private'],
                'text' => '/start',
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => 'webhook-secret',
        ]);

        $response->assertOk()->assertExactJson(['ok' => true]);
        $this->assertDatabaseHas('telegram_updates', [
            'telegram_update_id' => 100,
            'status' => 'pending',
        ]);
        Queue::assertPushed(ProcessTelegramUpdate::class);
    }

    public function test_webhook_rejects_an_invalid_secret(): void
    {
        config([
            'services.telegram.admin_ids' => ['12345'],
            'services.telegram.webhook_secret' => 'webhook-secret',
        ]);

        $this->postJson('/api/telegram/webhook', ['update_id' => 100], [
            'X-Telegram-Bot-Api-Secret-Token' => 'wrong-secret',
        ])->assertForbidden();
    }

    public function test_website_api_returns_games_and_rates_using_the_service_token(): void
    {
        config([
            'services.website_api.url' => 'https://meoxstore.test',
            'services.website_api.token' => 'service-token',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'https://meoxstore.test/api/v1/telegram-bot/games' => Http::response([
                'data' => [['id' => 7, 'name' => 'Blox Fruits', 'slug' => 'blox-fruits']],
            ]),
            'https://meoxstore.test/api/v1/telegram-bot/rates' => Http::response([
                'data' => ['idr_per_myr' => '3600', 'idr_per_usd' => '15000'],
            ]),
        ]);

        $client = app(WebsiteApiClient::class);

        $this->assertSame(
            [['id' => 7, 'name' => 'Blox Fruits', 'slug' => 'blox-fruits']],
            $client->gameCategories(),
        );
        $this->assertSame(
            ['idr_per_myr' => '3600', 'idr_per_usd' => '15000'],
            $client->rates(),
        );
        Http::assertSent(fn (Request $request): bool => $request->hasHeader('Authorization', 'Bearer service-token'));
    }

    public function test_new_draft_uses_website_game_categories_without_repeating_the_api_request(): void
    {
        config(['services.telegram.admin_ids' => ['12345']]);
        $update = TelegramUpdate::query()->create([
            'telegram_update_id' => 101,
            'payload' => [
                'message' => [
                    'from' => ['id' => 12345],
                    'chat' => ['id' => 12345, 'type' => 'private'],
                    'text' => '/new',
                ],
            ],
        ]);
        $telegram = Mockery::mock(TelegramBotApi::class);
        $telegram->shouldReceive('sendMessage')
            ->once()
            ->with('12345', 'Pilih kategori game untuk akun ini:', [
                'inline_keyboard' => [[[
                    'text' => 'Blox Fruits',
                    'callback_data' => 'game:7',
                ]]],
            ])
            ->andReturn([]);
        $websiteApi = Mockery::mock(WebsiteApiClient::class);
        $websiteApi->shouldReceive('gameCategories')
            ->once()
            ->andReturn([['id' => 7, 'name' => 'Blox Fruits', 'slug' => 'blox-fruits']]);

        $bot = new TelegramAccountPostingBot(
            $telegram,
            Mockery::mock(AccountListingFormatter::class),
            Mockery::mock(TelegramAccountRates::class),
            $websiteApi,
        );
        $bot->handle($update);

        $this->assertDatabaseHas('telegram_account_drafts', [
            'telegram_user_id' => '12345',
            'status' => 'active',
            'step' => 'game',
        ]);
    }

    public function test_product_creation_sends_local_photos_to_the_website_api(): void
    {
        $requestId = 'a4d543e3-1a55-49fb-a0dc-3e041b7da5ee';
        $capturedRequest = [];
        config([
            'services.website_api.url' => 'https://meoxstore.test',
            'services.website_api.token' => 'service-token',
        ]);
        Http::preventStrayRequests();
        Http::fake(function (Request $request) use (&$capturedRequest, $requestId) {
            $capturedRequest = [
                'url' => $request->url(),
                'authenticated' => $request->hasHeader('Authorization', 'Bearer service-token'),
                'includes_request_id' => str_contains($request->body(), $requestId),
                'includes_image' => $request->hasFile('images[0]'),
            ];

            return Http::response([
                'data' => [
                    'product_id' => 50,
                    'product_url' => 'https://meoxstore.test/product-details/account',
                ],
            ], 201);
        });
        Storage::fake('public');
        Storage::disk('public')->put('products/account.jpg', 'photo-bytes');
        $draft = TelegramAccountDraft::query()->create([
            'external_id' => $requestId,
            'telegram_user_id' => '12345',
            'chat_id' => '12345',
            'status' => 'active',
            'step' => 'preview',
            'data' => [
                'game_category_id' => 7,
                'username' => 'test-account',
                'website_title' => 'Account title',
                'description' => 'Account details',
                'price_idr' => 80000,
            ],
            'images' => ['products/account.jpg'],
            'processed_message_ids' => [],
        ]);

        $product = app(WebsiteApiClient::class)->createAccountProduct($draft);

        $this->assertSame([
            'product_id' => 50,
            'product_url' => 'https://meoxstore.test/product-details/account',
        ], $product);
        $this->assertSame([
            'url' => 'https://meoxstore.test/api/v1/telegram-bot/products',
            'authenticated' => true,
            'includes_request_id' => true,
            'includes_image' => true,
        ], $capturedRequest);
    }

    public function test_listing_job_posts_images_and_notifies_the_website_api(): void
    {
        config(['services.telegram.channel_id' => '-10012345']);
        $draft = TelegramAccountDraft::query()->create([
            'external_id' => 'a4d543e3-1a55-49fb-a0dc-3e041b7da5ee',
            'telegram_user_id' => '12345',
            'chat_id' => '12345',
            'status' => 'publishing',
            'step' => 'preview',
            'data' => ['username' => 'test-account'],
            'images' => ['products/account.jpg'],
            'processed_message_ids' => [],
            'product_id' => 50,
            'product_url' => 'https://meoxstore.test/product-details/account',
        ]);
        $telegram = Mockery::mock(TelegramBotApi::class);
        $telegram->shouldReceive('sendPhotoGroup')
            ->once()
            ->with('-10012345', ['products/account.jpg'], 'caption')
            ->andReturn([]);
        $telegram->shouldReceive('sendMessage')
            ->once()
            ->with('12345', 'Posting selesai. Produk website dan channel sudah tayang: https://meoxstore.test/product-details/account')
            ->andReturn([]);
        $formatter = Mockery::mock(AccountListingFormatter::class);
        $formatter->shouldReceive('telegramHtml')->once()->andReturn('caption');
        $rates = Mockery::mock(TelegramAccountRates::class);
        $rates->shouldReceive('current')->once()->andReturn([
            'idr_per_myr' => '3600',
            'idr_per_usd' => '15000',
        ]);
        $websiteApi = Mockery::mock(WebsiteApiClient::class);
        $websiteApi->shouldReceive('markListingPublished')
            ->once()
            ->with($draft->external_id);

        (new PublishTelegramAccountListing($draft->id))->handle(
            $telegram,
            $formatter,
            $rates,
            $websiteApi,
        );

        $this->assertDatabaseHas('telegram_account_drafts', [
            'id' => $draft->id,
            'status' => 'published',
            'channel_media_offset' => 1,
        ]);
    }

    public function test_webhook_command_registers_the_api_route_with_telegram(): void
    {
        config([
            'services.telegram.bot_token' => 'bot-token',
            'services.telegram.admin_ids' => ['12345'],
            'services.telegram.channel_id' => '-10012345',
            'services.telegram.webhook_secret' => 'webhook-secret',
            'services.telegram.webhook_url' => 'https://bot.example.test/api/telegram/webhook',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'https://api.telegram.org/botbot-token/setWebhook' => Http::response(['ok' => true]),
        ]);

        $this->artisan('telegram:set-webhook')->assertSuccessful();

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.telegram.org/botbot-token/setWebhook'
            && $request->data()['url'] === 'https://bot.example.test/api/telegram/webhook'
            && $request->data()['secret_token'] === 'webhook-secret');
    }
}
