<?php

use App\Enums\BuyerOrderUpdateType;
use App\Mail\BuyerOrderUpdate;
use App\Mail\PaymentProofReceived;
use App\Models\GameCategory;
use App\Models\Order;
use App\Models\PaymentSetting;
use App\Models\Product;
use App\Models\TelegramAccountDraft;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('does not notify Telegram when a new cart order is waiting for payment', function () {
    config()->set('services.telegram.bot_token', 'test-bot-token');
    config()->set('services.telegram.admin_ids', ['6206373664']);
    config()->set('services.telegram.channel_id', '-100123456789');
    Http::fake([
        'api.telegram.org/*' => Http::response(['ok' => true, 'result' => []]),
    ]);
    Http::preventStrayRequests();
    Mail::fake();

    $buyer = User::factory()->create(['name' => 'New Order Buyer', 'email' => 'buyer@example.com']);
    $gameCategory = GameCategory::factory()->create(['name' => 'Roblox']);
    $product = Product::factory()->create([
        'name' => 'Buddha Fruit',
        'status' => 'active',
        'game_category_id' => $gameCategory->id,
    ]);
    $variant = $product->variants()->firstOrFail();
    $variant->update(['price' => '8000.00', 'stock' => 5, 'maximum_quantity' => 5]);
    $paymentSetting = PaymentSetting::query()->create([
        'type' => 'bank_transfer',
        'name' => 'BCA transfer',
        'bank_name' => 'BCA',
        'account_name' => 'Meoxstore',
        'account_number' => '1234567890',
        'is_active' => true,
    ]);

    $this->actingAs($buyer)
        ->postJson(route('cart.items.store'), [
            'variant_id' => $variant->id,
            'quantity' => 1,
            'purchase_details' => [
                'game_username' => 'buyer-game-account',
                'game_password' => 'example-secret-password',
            ],
        ])
        ->assertCreated();
    $this->post(route('cart.checkout'), [
        'items' => [$variant->id => '1'],
    ])->assertRedirect(route('checkout.show'));
    $this->post(route('checkout.store'), [
        'payment_method_id' => $paymentSetting->id,
        'customer_email' => $buyer->email,
    ])->assertRedirect();

    $order = Order::query()->with('items')->sole();
    expect($order->status)->toBe('pending');
    Mail::assertQueued(BuyerOrderUpdate::class, fn (BuyerOrderUpdate $mail): bool => $mail->order->is($order)
        && $mail->type === BuyerOrderUpdateType::PaymentRequired
        && $mail->hasTo($buyer->email));
    Mail::assertNotQueued(PaymentProofReceived::class);
    Mail::assertQueuedCount(1);
    Http::assertSentCount(0);
});

it('does not notify Telegram when a customer creates a direct order', function () {
    config()->set('services.telegram.bot_token', 'test-bot-token');
    config()->set('services.telegram.admin_chat_id', '-100123456789');
    Http::fake([
        'api.telegram.org/*' => Http::response(['ok' => true, 'result' => []]),
    ]);
    Http::preventStrayRequests();

    $buyer = User::factory()->create(['name' => 'Direct Order Buyer', 'email' => 'direct@example.com']);
    $product = Product::factory()->create(['name' => 'Roblox Account', 'status' => 'active']);
    $variant = $product->variants()->firstOrFail();
    $variant->update(['price' => '15000.00', 'stock' => 2, 'maximum_quantity' => 2]);

    $this->actingAs($buyer)
        ->post(route('orders.store'), [
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => 1,
        ])
        ->assertRedirect();

    $order = Order::query()->with('items')->sole();
    expect($order->status)->toBe('pending');
    Http::assertSentCount(0);
});

it('notifies Telegram only for new buyer chat messages', function () {
    config()->set('services.telegram.bot_token', 'test-bot-token');
    config()->set('services.telegram.admin_chat_id', '-100123456789');
    Http::fake([
        'api.telegram.org/*' => Http::response(['ok' => true, 'result' => []]),
    ]);
    Http::preventStrayRequests();

    $buyer = User::factory()->create(['name' => 'Test Buyer']);
    $admin = User::factory()->create(['is_admin' => true]);
    $order = Order::query()->create([
        'user_id' => $buyer->id,
        'status' => 'payment_submitted',
        'total' => '10000.00',
    ]);

    $this->actingAs($buyer)
        ->postJson(route('orders.messages.store', $order), ['body' => 'Please check my payment.'])
        ->assertCreated();

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.telegram.org/bottest-bot-token/sendMessage'
        && $request['chat_id'] === '-100123456789'
        && str_contains($request['text'], $order->publicNumber())
        && str_contains($request['text'], 'Test Buyer')
        && str_contains($request['text'], 'Please check my payment.')
        && str_contains($request['text'], route('admin.orders.show', $order)));

    $this->actingAs($buyer)
        ->getJson(route('orders.messages.poll', $order))
        ->assertOk();

    $this->actingAs($admin)
        ->postJson(route('admin.orders.messages.store', $order), ['body' => 'We are checking it.'])
        ->assertCreated();

    Http::assertSentCount(1);
    $this->actingAs($buyer)
        ->get(route('orders.show', $order))
        ->assertDontSee('test-bot-token');
});

it('does not notify Telegram when an admin confirms payment or completes an order', function () {
    config([
        'services.telegram.bot_token' => 'test-bot-token',
        'services.telegram.admin_chat_id' => '6206373664',
    ]);
    Http::preventStrayRequests();
    Http::fake([
        'api.telegram.org/bottest-bot-token/sendMessage' => Http::response([
            'ok' => true,
            'result' => ['message_id' => 1],
        ]),
    ]);
    Mail::fake();

    $buyer = User::factory()->create(['name' => 'Paid Buyer', 'email' => 'paid@example.com']);
    $admin = User::factory()->create(['is_admin' => true]);
    $product = Product::factory()->create(['name' => 'Paid Product']);
    $order = Order::query()->create([
        'user_id' => $buyer->id,
        'contact_email' => $buyer->email,
        'contact_phone' => '08123456789',
        'status' => 'payment_submitted',
        'total' => '12000.00',
        'payment_details' => ['currency' => 'idr', 'payment_amount' => 12000],
    ]);
    $order->items()->create([
        'product_id' => $product->id,
        'product_name' => $product->name,
        'variant_name' => 'Default',
        'quantity' => 1,
        'unit_price' => '12000.00',
    ]);

    $this->actingAs($admin)
        ->patch(route('admin.orders.status', $order), ['status' => 'payment_confirmed'])
        ->assertRedirect(route('admin.orders.show', $order));

    Http::assertSentCount(0);

    $this->patch(route('admin.orders.status', $order), ['status' => 'completed'])
        ->assertRedirect(route('admin.orders.show', $order));

    Http::assertSentCount(0);
});

it('does not notify Telegram for a zero-value order marked as paid', function () {
    config([
        'services.telegram.bot_token' => 'test-bot-token',
        'services.telegram.admin_chat_id' => '6206373664',
    ]);
    Http::preventStrayRequests();
    Http::fake([
        'api.telegram.org/bottest-bot-token/sendMessage' => Http::response([
            'ok' => true,
            'result' => ['message_id' => 1],
        ]),
    ]);
    Mail::fake();

    $admin = User::factory()->create(['is_admin' => true]);
    $order = Order::query()->create([
        'status' => 'payment_submitted',
        'total' => '0.00',
        'payment_details' => ['currency' => 'idr', 'payment_amount' => 0],
    ]);

    $this->actingAs($admin)
        ->patch(route('admin.orders.status', $order), ['status' => 'payment_confirmed'])
        ->assertRedirect(route('admin.orders.show', $order));

    Http::assertSentCount(0);
});

it('does not notify Telegram when admins confirm orders through bulk status updates', function () {
    config([
        'services.telegram.bot_token' => 'test-bot-token',
        'services.telegram.admin_chat_id' => '6206373664',
    ]);
    Http::preventStrayRequests();
    Http::fake([
        'api.telegram.org/bottest-bot-token/sendMessage' => Http::response([
            'ok' => true,
            'result' => ['message_id' => 1],
        ]),
    ]);
    Mail::fake();

    $admin = User::factory()->create(['is_admin' => true]);
    $orders = collect(range(1, 2))->map(fn (int $number): Order => Order::query()->create([
        'status' => 'payment_submitted',
        'total' => '12000.00',
        'payment_details' => ['currency' => 'idr', 'payment_amount' => 12000],
    ]));

    $this->actingAs($admin)
        ->post(route('admin.orders.bulk-status'), [
            'ids' => $orders->pluck('id')->all(),
            'status' => 'payment_confirmed',
        ])
        ->assertRedirect(route('admin.orders.queue'));

    Http::assertSentCount(0);
});

it('includes the account username in Telegram when a customer submits payment proof', function () {
    config()->set('services.telegram.bot_token', 'test-bot-token');
    config()->set('services.telegram.admin_chat_id', '6206373664');
    Http::fake([
        'api.telegram.org/*' => Http::response(['ok' => true, 'result' => []]),
    ]);
    Http::preventStrayRequests();
    Mail::fake();
    Storage::fake('local');

    $buyer = User::factory()->create(['name' => 'Receipt Buyer', 'email' => 'buyer@example.com']);
    $admin = User::factory()->create(['is_admin' => true]);
    $product = Product::factory()->create([
        'name' => 'Fruit Pack',
        'is_account_listing' => true,
    ]);
    TelegramAccountDraft::query()->create([
        'external_id' => '82fd67fd-0fc6-4f4a-a982-dc184ad03887',
        'telegram_user_id' => '12345',
        'chat_id' => '12345',
        'status' => 'published',
        'step' => 'published',
        'data' => ['username' => 'FruitAccountOwner'],
        'images' => [],
        'processed_message_ids' => [],
        'product_id' => $product->id,
    ]);
    $order = Order::query()->create([
        'user_id' => $buyer->id,
        'contact_email' => $buyer->email,
        'status' => 'pending',
        'total' => '12000.00',
        'payment_details' => ['currency' => 'idr'],
    ]);
    $order->items()->create([
        'product_id' => $product->id,
        'product_name' => 'Fruit Pack',
        'variant_name' => 'Kitsune',
        'quantity' => 1,
        'unit_price' => '12000.00',
    ]);
    PaymentSetting::query()->create([
        'bank_name' => 'Bank Example',
        'account_name' => 'Meoxstore',
        'account_number' => '1234567890',
    ]);

    $this->actingAs($buyer)
        ->post(route('orders.payment-proof', $order), [
            'payment_proof' => UploadedFile::fake()->createWithContent(
                'receipt.pdf',
                "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF",
            ),
        ])
        ->assertRedirect(route('orders.show', $order));

    $updatedOrder = $order->fresh();
    expect($updatedOrder->status)->toBe('payment_submitted')
        ->and($updatedOrder->payment_proof_path)->not->toBeNull();
    Storage::disk('local')->assertExists($updatedOrder->payment_proof_path);
    Mail::assertQueued(BuyerOrderUpdate::class, fn (BuyerOrderUpdate $mail): bool => $mail->order->is($order)
        && $mail->type === BuyerOrderUpdateType::PaymentSubmitted
        && $mail->hasTo($buyer->email));
    Mail::assertNotQueued(PaymentProofReceived::class);
    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.telegram.org/bottest-bot-token/sendMessage'
        && $request['chat_id'] === '6206373664'
        && str_contains($request['text'], 'Bukti pembayaran masuk')
        && str_contains($request['text'], $order->publicNumber())
        && str_contains($request['text'], 'Receipt Buyer')
        && str_contains($request['text'], 'buyer@example.com')
        && str_contains($request['text'], 'Fruit Pack × 1')
        && str_contains($request['text'], 'Username akun: FruitAccountOwner')
        && str_contains($request['text'], 'IDR 12,000.00')
        && str_contains($request['text'], 'Menunggu verifikasi')
        && str_contains($request['text'], route('admin.orders.show', $order)));

    $this->actingAs($buyer)
        ->post(route('orders.payment-proof', $order), [
            'payment_proof' => UploadedFile::fake()->createWithContent(
                'receipt.pdf',
                "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF",
            ),
        ])
        ->assertRedirect(route('orders.show', $order));

    $this->actingAs($admin)
        ->patch(route('admin.orders.status', $order), ['status' => 'payment_confirmed'])
        ->assertRedirect(route('admin.orders.show', $order));

    Http::assertSentCount(1);
});
