<?php

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('allows ten checkout attempts per customer before applying the checkout limit', function () {
    $customer = User::factory()->create();

    foreach (range(1, 10) as $attempt) {
        $this->actingAs($customer)
            ->post(route('checkout.store'), [
                'customer_email' => 'buyer@example.com',
            ])->assertSessionHasErrors('cart');
    }

    $this->actingAs($customer)
        ->post(route('checkout.store'), [
            'customer_email' => 'buyer@example.com',
        ])->assertTooManyRequests();

    $this->assertDatabaseCount('orders', 0);
});

it('keeps an aggregate checkout limit across customer accounts on the same IP address', function () {
    foreach (range(1, 30) as $attempt) {
        $this->actingAs(User::factory()->create())
            ->post(route('checkout.store'), [
                'customer_email' => 'buyer@example.com',
            ])->assertSessionHasErrors('cart');
    }

    $this->actingAs(User::factory()->create())
        ->post(route('checkout.store'), [
            'customer_email' => 'buyer@example.com',
        ])->assertTooManyRequests();

    $this->assertDatabaseCount('orders', 0);
});

it('rate limits repeated payment proof uploads from the same IP address', function () {
    $buyer = User::factory()->create();
    $order = Order::query()->create([
        'user_id' => $buyer->id,
        'status' => 'pending',
        'total' => '12000.00',
        'payment_details' => [
            'type' => 'qris',
            'currency' => 'idr',
            'name' => 'Store QRIS',
            'payment_amount' => 12000,
            'instructions' => 'Upload proof.',
        ],
    ]);

    foreach (range(1, 10) as $attempt) {
        $response = $this->actingAs($buyer)
            ->post(route('orders.payment-proof', $order), []);

        if ($attempt <= 9) {
            $response->assertSessionHasErrors('payment_proof');
        }
    }

    $this->actingAs($buyer)
        ->post(route('orders.payment-proof', $order), [])
        ->assertTooManyRequests();
});

it('rate limits repeated direct order submissions from one signed-in buyer', function () {
    $buyer = User::factory()->create();
    $product = Product::factory()->create(['status' => 'active']);
    $variant = $product->variants()->firstOrFail();
    $variant->update(['stock' => 10, 'maximum_quantity' => 10]);

    foreach (range(1, 5) as $attempt) {
        $this->actingAs($buyer)
            ->post(route('orders.store'), [
                'product_id' => $product->id,
                'variant_id' => $variant->id,
                'quantity' => 1,
            ])
            ->assertRedirect();
    }

    $this->post(route('orders.store'), [
        'product_id' => $product->id,
        'variant_id' => $variant->id,
        'quantity' => 1,
    ])->assertTooManyRequests();

    $this->assertDatabaseCount('orders', 5);
    expect($variant->fresh()->stock)->toBe(5);
});

it('hides unpaid orders from the admin list but keeps them in the buyer history', function () {
    $buyer = User::factory()->create();
    $admin = User::factory()->create(['is_admin' => true]);
    $order = Order::query()->create([
        'user_id' => $buyer->id,
        'status' => 'pending',
        'total' => '12000.00',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.orders.index'))
        ->assertOk()
        ->assertDontSee('data-order-url="'.route('admin.orders.show', $order).'"', false);

    $this->actingAs($buyer)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSee($order->publicNumber())
        ->assertSee('data-local-time', false);
});

it('renders static QR payment details and the order timestamp', function () {
    Storage::fake('public');
    Storage::disk('public')->put('payment-methods/store-qris.png', 'static QR code');
    $buyer = User::factory()->create();
    $order = Order::query()->create([
        'user_id' => $buyer->id,
        'status' => 'pending',
        'total' => '12000.00',
        'payment_details' => [
            'type' => 'qris',
            'currency' => 'idr',
            'name' => 'Store QRIS',
            'payment_amount' => 12000,
            'qr_code_path' => 'payment-methods/store-qris.png',
            'instructions' => 'Scan the static QR and upload your payment proof.',
        ],
    ]);

    $this->actingAs($buyer)
        ->get(route('orders.show', $order))
        ->assertOk()
        ->assertSee('datetime="'.$order->created_at->utc()->toIso8601String().'" data-local-time', false)
        ->assertSee(Storage::disk('public')->url('payment-methods/store-qris.png'), false)
        ->assertSee('Scan the static QR and upload your payment proof.')
        ->assertSee(route('orders.payment-proof', $order), false);
});
