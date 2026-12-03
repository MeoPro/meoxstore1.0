<?php

use App\Models\Order;
use App\Models\PaymentSetting;
use App\Models\Product;
use App\Models\ProductCurrencyRate;
use App\Models\ProductReview;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('shows payment logos in checkout while keeping static QR instructions on the order page', function () {
    Storage::fake('public');
    Storage::fake('local');
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->post(route('admin.payment-settings.store'), [
            'type' => 'e_wallet',
            'currency' => 'idr',
            'name' => 'Scan to pay',
            'account_name' => 'Example owner',
            'account_number' => 'QR-987654',
            'instructions' => 'Scan this QR code to pay.',
            'logo' => UploadedFile::fake()->createWithContent(
                'payment-logo.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=', true),
            ),
            'qr_code' => UploadedFile::fake()->createWithContent(
                'store-qr.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=', true),
            ),
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.payment-settings.index'));

    $paymentSetting = PaymentSetting::query()->sole();
    expect($paymentSetting->type)->toBe('e_wallet');
    Storage::disk('public')->assertExists($paymentSetting->qr_code_path);
    Storage::disk('public')->assertExists($paymentSetting->logo_path);

    $product = Product::factory()->create([
        'name' => 'QR-only product',
        'description' => 'A description saved when the order is created.',
        'status' => 'active',
    ]);
    $variant = $product->variants()->firstOrFail();
    $variant->update(['price' => '12500.00', 'stock' => 3, 'maximum_quantity' => 3]);
    $buyer = User::factory()->create();

    $this->actingAs($buyer)
        ->post(route('checkout.direct'), ['variant_id' => $variant->id, 'quantity' => 1])
        ->assertRedirect(route('checkout.show'));
    $this->get(route('checkout.show'))
        ->assertOk()
        ->assertSee('class="btn checkout-submit checkout-submit-desktop w-100 mt-4"', false)
        ->assertSee('display: none;', false)
        ->assertSee('display: block;', false)
        ->assertSee('<details class="checkout-item-description">', false)
        ->assertSee('Scan to pay')
        ->assertSee(Storage::disk('public')->url($paymentSetting->logo_path), false)
        ->assertDontSee(Storage::disk('public')->url($paymentSetting->qr_code_path), false)
        ->assertDontSee('Example owner')
        ->assertDontSee('QR-987654')
        ->assertDontSee('Scan this QR code to pay.')
        ->assertDontSee(__('store.payment_type'))
        ->assertDontSee(__('store.currency'))
        ->assertDontSee(__('store.payment_provider'));

    $this->post(route('checkout.store'), [
        'payment_method_id' => $paymentSetting->id,
        'customer_email' => 'buyer@example.com',
        'customer_phone' => '+628123456789',
    ])->assertRedirect();

    $order = Order::query()->with('items')->sole();
    $originalQrCodePath = $paymentSetting->qr_code_path;
    expect($order->payment_details['qr_code_path'])->toBe($paymentSetting->qr_code_path)
        ->and($order->items->sole()->product_description)->toBe('A description saved when the order is created.');

    $this->actingAs($admin)
        ->put(route('admin.payment-settings.update', $paymentSetting), [
            'type' => 'e_wallet',
            'currency' => 'idr',
            'name' => 'Scan to pay updated',
            'logo' => UploadedFile::fake()->createWithContent(
                'updated-payment-logo.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=', true),
            ),
            'qr_code' => UploadedFile::fake()->createWithContent(
                'updated-store-qr.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=', true),
            ),
            'is_active_present' => '1',
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.payment-settings.index'));
    Storage::disk('public')->assertExists($originalQrCodePath);
    Storage::disk('public')->assertExists($paymentSetting->fresh()->logo_path);
    $replacementQrCodePath = $paymentSetting->fresh()->qr_code_path;

    $this->actingAs($admin)
        ->get(route('admin.payment-settings.edit', $paymentSetting))
        ->assertSee('name="remove_qr_code"', false);
    $this->put(route('admin.payment-settings.update', $paymentSetting), [
        'type' => 'e_wallet',
        'currency' => 'idr',
        'name' => 'Scan to pay updated',
        'remove_qr_code' => '1',
        'is_active_present' => '1',
        'is_active' => '1',
    ])->assertRedirect(route('admin.payment-settings.index'));

    expect($paymentSetting->fresh()->qr_code_path)->toBeNull();
    Storage::disk('public')->assertExists($originalQrCodePath);
    Storage::disk('public')->assertExists($replacementQrCodePath);

    $this->actingAs($buyer);
    $this->get(route('orders.show', $order))
        ->assertOk()
        ->assertSee(Storage::disk('public')->url($originalQrCodePath), false)
        ->assertSee('Example owner')
        ->assertSee('QR-987654')
        ->assertSee('data-preserve-image-format', false)
        ->assertSee('Scan this QR code to pay.')
        ->assertSee('<details class="order-details-disclosure order-item-description">', false)
        ->assertSee('<details class="order-details-disclosure payment-instructions-disclosure">', false)
        ->assertSee('<summary>Noted:</summary>', false)
        ->assertSee('A description saved when the order is created.')
        ->assertDontSee(__('store.payment_type'))
        ->assertDontSee(__('store.currency'))
        ->assertDontSee(__('store.payment_provider'));

    $this->post(route('orders.payment-proof', $order), [
        'payment_proof' => UploadedFile::fake()->createWithContent(
            'proof.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=', true),
        ),
    ])->assertRedirect(route('orders.show', $order));
    $order->refresh();
    Storage::disk('local')->assertExists($order->payment_proof_path);
    $this->get(route('orders.show', $order))
        ->assertSee('src="'.asset('images/wa.png').'"', false)
        ->assertSee('<details class="order-details-disclosure order-contact-description">', false);

    $this->actingAs($admin)
        ->get(route('admin.orders.index'))
        ->assertOk()
        ->assertSee('href="'.route('admin.orders.payment-proof', $order).'"', false)
        ->assertSee('Open proof');
});

it('keeps the selected payment type when a QR image is uploaded', function () {
    Storage::fake('public');
    $admin = User::factory()->create(['is_admin' => true]);

    $paymentSettingsForm = $this->actingAs($admin)
        ->get(route('admin.payment-settings.create'))
        ->assertSee('name="type"', false)
        ->assertSee('value="e_wallet"', false)
        ->assertSee('E-wallet')
        ->assertSee('convertToWebp', false)
        ->assertSee(__('store.image_webp_processing'))
        ->assertSee('id="logo" name="logo" type="file" accept="image/png,image/jpeg,image/webp" data-preserve-image-format', false)
        ->assertSee('id="qr_code" name="qr_code" type="file" accept="image/png,image/jpeg,image/webp" data-preserve-image-format', false);

    $this->actingAs($admin)
        ->post(route('admin.payment-settings.store'), [
            'type' => 'e_wallet',
            'currency' => 'idr',
            'name' => 'DANA',
            'qr_code' => UploadedFile::fake()->createWithContent(
                'dana-qr.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=', true),
            ),
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.payment-settings.index'));

    $paymentSetting = PaymentSetting::query()->sole();
    expect($paymentSetting->type)->toBe('e_wallet');

    $this->get(route('admin.payment-settings.index'))
        ->assertSee('E-wallet');
});

it('allows administrators to configure QRIS with a static payment QR image', function () {
    Storage::fake('public');
    $admin = User::factory()->create(['is_admin' => true]);
    $qrImage = UploadedFile::fake()->createWithContent(
        'store-qris.png',
        base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=', true),
    );

    $this->actingAs($admin)
        ->get(route('admin.payment-settings.create'))
        ->assertSee('Use a static QR image for manual payments.');
    $this->post(route('admin.payment-settings.store'), [
        'type' => 'qris',
        'currency' => 'idr',
        'name' => 'Store QRIS',
        'qr_code' => $qrImage,
        'is_active' => '1',
    ])->assertRedirect(route('admin.payment-settings.index'));

    $paymentSetting = PaymentSetting::query()->sole();
    expect($paymentSetting->type)->toBe('qris')
        ->and($paymentSetting->qr_code_path)->not->toBeNull();
    Storage::disk('public')->assertExists($paymentSetting->qr_code_path);

    $this->put(route('admin.payment-settings.update', $paymentSetting), [
        'type' => 'qris',
        'currency' => 'idr',
        'name' => 'Store QRIS updated',
        'is_active_present' => '1',
        'is_active' => '1',
    ])->assertRedirect(route('admin.payment-settings.index'));

    expect($paymentSetting->fresh()->type)->toBe('qris')
        ->and($paymentSetting->fresh()->qr_code_path)->toBe($paymentSetting->qr_code_path);
    Storage::disk('public')->assertExists($paymentSetting->qr_code_path);
});

it('lets one payment method accept and process multiple currencies', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->post(route('admin.payment-settings.store'), [
            'type' => 'e_wallet',
            'currencies' => ['idr', 'myr'],
            'name' => 'Shared wallet',
            'bank_name' => 'Shared wallet',
            'is_active_present' => '1',
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.payment-settings.index'));

    $paymentSetting = PaymentSetting::query()->with('currencies')->sole();
    expect($paymentSetting->currency)->toBe('idr')
        ->and($paymentSetting->currencies->pluck('currency')->all())->toBe(['idr', 'myr']);

    $this->get(route('admin.payment-settings.index'))
        ->assertSee('IDR, MYR');
    $this->get(route('admin.payment-settings.edit', $paymentSetting))
        ->assertSee('name="currencies[]"', false)
        ->assertSee('value="myr" checked', false);

    $product = Product::factory()->create(['status' => 'active']);
    $variant = $product->variants()->firstOrFail();
    $variant->update(['price' => '10000.00', 'stock' => 2, 'maximum_quantity' => 2]);
    ProductCurrencyRate::current()->update(['idr_per_myr' => '1000.0000']);
    $myrCheckout = [
        'source' => 'direct',
        'items' => [$variant->id => 1],
        'currencies' => [$variant->id => 'myr'],
    ];

    $this->withSession(['checkout' => $myrCheckout, 'checkout_coupon_code' => null])
        ->get(route('checkout.show'))
        ->assertSee('Shared wallet');
    $this->withSession(['checkout' => $myrCheckout, 'checkout_coupon_code' => null])
        ->post(route('checkout.store'), [
            'payment_method_id' => $paymentSetting->id,
            'customer_email' => 'buyer@example.com',
            'customer_phone' => '+60123456789',
        ])
        ->assertRedirect();

    expect(Order::query()->sole()->payment_details['currency'])->toBe('myr');

    $this->actingAs($admin)
        ->put(route('admin.payment-settings.update', $paymentSetting), [
            'type' => 'e_wallet',
            'currencies' => ['usd'],
            'name' => 'Shared wallet',
            'is_active_present' => '1',
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.payment-settings.index'));

    expect($paymentSetting->fresh()->currencies()->pluck('currency')->all())->toBe(['usd']);
});

it('rejects unsupported payment currencies', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->post(route('admin.payment-settings.store'), [
            'type' => 'e_wallet',
            'currencies' => ['idr', 'btc'],
            'name' => 'Unsupported wallet',
        ])
        ->assertSessionHasErrors('currencies.1');

    $this->assertDatabaseCount('payment_settings', 0);
});

it('keeps QRIS payment settings limited to IDR', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->post(route('admin.payment-settings.store'), [
            'type' => 'qris',
            'currencies' => ['idr', 'myr'],
            'name' => 'QRIS',
        ])
        ->assertSessionHasErrors('currencies.1');

    $this->assertDatabaseCount('payment_settings', 0);
});

it('shows product rating and only completed sales in the shop listing', function () {
    $buyer = User::factory()->create();
    $product = Product::factory()->create([
        'name' => 'Rated shop item',
        'status' => 'active',
    ]);
    $variant = $product->variants()->firstOrFail();

    $completedOrder = Order::query()->create([
        'user_id' => $buyer->id,
        'status' => 'completed',
        'total' => 100,
    ]);
    $completedOrder->items()->create([
        'product_id' => $product->id,
        'product_variant_id' => $variant->id,
        'product_name' => $product->name,
        'variant_name' => $variant->name,
        'quantity' => 2,
        'unit_price' => 50,
    ]);
    ProductReview::query()->create([
        'product_id' => $product->id,
        'user_id' => $buyer->id,
        'order_id' => $completedOrder->id,
        'rating' => 4,
        'comment' => 'Good',
    ]);

    $pendingOrder = Order::query()->create([
        'user_id' => $buyer->id,
        'status' => 'pending',
        'total' => 150,
    ]);
    $pendingOrder->items()->create([
        'product_id' => $product->id,
        'product_variant_id' => $variant->id,
        'product_name' => $product->name,
        'variant_name' => $variant->name,
        'quantity' => 3,
        'unit_price' => 50,
    ]);

    $this->get(route('shop'))
        ->assertOk()
        ->assertSee('Rated shop item')
        ->assertSee('class="shop-product-rating-star" aria-hidden="true">★</span>', false)
        ->assertSee('class="shop-product-rating-value">4.0</span>', false)
        ->assertDontSee('4.0 (1)')
        ->assertSee(__('store.sold_count', ['count' => '2']))
        ->assertDontSee('shop-item-category', false)
        ->assertDontSee(__('store.variants'));
});
