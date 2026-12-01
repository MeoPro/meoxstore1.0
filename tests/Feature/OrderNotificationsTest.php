<?php

use App\Enums\BuyerOrderUpdateType;
use App\Mail\BuyerOrderUpdate;
use App\Mail\PaymentProofReceived;
use App\Models\Order;
use App\Models\PaymentSetting;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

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

it('notifies Telegram after a payment proof is stored without emailing the admin', function () {
    config()->set('services.telegram.bot_token', 'test-bot-token');
    config()->set('services.telegram.admin_chat_id', '-100123456789');
    Http::fake([
        'api.telegram.org/*' => Http::response(['ok' => true, 'result' => []]),
    ]);
    Http::preventStrayRequests();
    Mail::fake();
    Storage::fake('local');

    $buyer = User::factory()->create(['name' => 'Receipt Buyer', 'email' => 'buyer@example.com']);
    $product = Product::factory()->create(['name' => 'Fruit Pack']);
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

    Http::assertSent(fn (Request $request): bool => str_contains($request['text'], $order->publicNumber())
        && str_contains($request['text'], 'Receipt Buyer')
        && str_contains($request['text'], 'Fruit Pack')
        && str_contains($request['text'], 'IDR 12,000.00')
        && str_contains($request['text'], 'menunggu verifikasi admin')
        && str_contains($request['text'], route('admin.orders.payment-proof', $order)));

    $this->actingAs($buyer)
        ->post(route('orders.payment-proof', $order), [
            'payment_proof' => UploadedFile::fake()->createWithContent(
                'receipt.pdf',
                "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF",
            ),
        ])
        ->assertUnprocessable();

    Http::assertSentCount(1);
});
