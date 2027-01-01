<?php

use App\Enums\BuyerOrderUpdateType;
use App\Mail\BuyerOrderUpdate;
use App\Mail\PaymentProofReceived;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\PaymentSetting;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('renders modern branded buyer and admin order emails with their key details', function () {
    $buyer = User::factory()->create(['name' => 'Test Buyer', 'email' => 'buyer@example.com']);
    $product = Product::factory()->create(['name' => 'Fruit Pack']);
    $order = Order::query()->create([
        'user_id' => $buyer->id,
        'contact_email' => $buyer->email,
        'status' => 'pending',
        'total' => '12000.00',
        'payment_details' => [
            'name' => 'Bank Transfer',
            'account_name' => 'Meoxstore',
            'account_number' => '1234567890',
        ],
    ]);
    $order->items()->create([
        'product_id' => $product->id,
        'product_name' => 'Fruit Pack',
        'variant_name' => 'Kitsune',
        'quantity' => 1,
        'unit_price' => '12000.00',
    ]);

    $buyerEmail = (new BuyerOrderUpdate($order->load(['user', 'items']), BuyerOrderUpdateType::PaymentRequired))->render();
    $adminEmail = (new PaymentProofReceived($order->load(['user', 'items'])))->render();

    expect($buyerEmail)
        ->toContain('Meoxstore', 'data:image/png;base64,', 'Selesaikan pembayaranmu', 'Test Buyer', '12.000', '1234567890', 'Lacak pesanan')
        ->and($adminEmail)
        ->toContain('data:image/png;base64,', 'Bukti pembayaran baru', $order->publicNumber(), 'buyer@example.com', 'Fruit Pack', 'Periksa pesanan di admin');
});

it('treats a repeated admin completion as successful without resending the delivery update', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $order = Order::query()->create([
        'status' => 'payment_confirmed',
        'total' => '10000.00',
        'contact_email' => 'buyer@example.com',
        'delivery_details' => [
            ['label' => 'Account', 'value' => 'buyer-account'],
        ],
    ]);
    Mail::fake();
    $this->travelTo(Carbon::parse('2026-12-23 12:00:00'));

    $this->actingAs($admin)
        ->patch(route('admin.orders.status', $order), ['status' => 'completed'])
        ->assertRedirect(route('admin.orders.show', $order));

    $completedAt = $order->fresh()->completed_at;
    Mail::assertQueued(BuyerOrderUpdate::class, fn (BuyerOrderUpdate $mail): bool => $mail->order->is($order)
        && $mail->type === BuyerOrderUpdateType::DeliveryReady);
    Mail::assertQueuedCount(1);

    $this->travelTo(Carbon::parse('2026-12-23 12:01:00'));
    $this->patch(route('admin.orders.status', $order), ['status' => 'completed'])
        ->assertRedirect(route('admin.orders.show', $order));

    expect($order->fresh()->completed_at)->toEqual($completedAt);
    Mail::assertQueuedCount(1);
});

it('uses the order currency in admin email and embeds the buyer logo as an inline image', function () {
    $buyer = User::factory()->create(['name' => 'Test Buyer', 'email' => 'buyer@example.com']);
    $order = Order::query()->create([
        'user_id' => $buyer->id,
        'contact_email' => $buyer->email,
        'status' => 'payment_submitted',
        'total' => '150000.00',
        'payment_details' => [
            'currency' => 'usd',
            'idr_per_unit' => 15000,
        ],
    ]);

    $adminEmail = (new PaymentProofReceived($order))->render();
    $sentBuyerEmail = (new BuyerOrderUpdate($order, BuyerOrderUpdateType::PaymentSubmitted))
        ->to($buyer->email)
        ->send(Mail::mailer('array'));
    $rawBuyerEmail = $sentBuyerEmail->getSymfonySentMessage()
        ->getOriginalMessage()
        ->toString();

    expect($adminEmail)
        ->toContain('$ 10,00')
        ->not->toContain('Rp 150.000');

    expect($rawBuyerEmail)
        ->toContain('Content-ID:', 'Content-Type: image/png', 'Content-Disposition: inline', 'src=3D"cid:', 'width=3D"100"')
        ->not->toContain('src=3D"data:image/');
});

it('reserves stock for a customer order and counts sales only after completion', function () {
    $buyer = User::factory()->create(['username' => 'fruitbuyer']);
    $product = Product::factory()->create([
        'status' => 'active',
        'name' => 'Fruit Pack',
        'image' => 'products/fruit-pack.webp',
    ]);
    $variant = $product->variants()->firstOrFail();
    $variant->update([
        'name' => 'Kitsune',
        'price' => '40000.00',
        'stock' => 5,
        'minimum_quantity' => 1,
        'maximum_quantity' => 5,
    ]);
    Mail::fake();

    $this->actingAs($buyer)
        ->post(route('orders.store'), [
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => 2,
        ])
        ->assertRedirect();

    $order = Order::query()->firstOrFail();
    expect($order->status)->toBe('pending')
        ->and((float) $order->total)->toBe(80000.0)
        ->and($variant->fresh()->stock)->toBe(3);
    Mail::assertNotQueued(PaymentProofReceived::class);
    $this->assertDatabaseHas('order_items', [
        'order_id' => $order->id,
        'product_name' => 'Fruit Pack',
        'variant_name' => 'Kitsune',
        'quantity' => 2,
    ]);
    $this->get(route('product-details.show', $product))
        ->assertOk()
        ->assertSee('0 terjual');

    $admin = User::factory()->create();
    $this->actingAs($admin)
        ->get(route('admin.orders.index'))
        ->assertOk()
        ->assertDontSee('data-order-url="'.route('admin.orders.show', $order).'"', false);
    $this->get(route('admin.orders.show', $order))
        ->assertOk()
        ->assertSee('Kitsune')
        ->assertSee('fruitbuyer')
        ->assertSee('Payment summary');
    PaymentSetting::query()->create([
        'bank_name' => 'Bank Example',
        'account_name' => 'Meoxstore',
        'account_number' => '1234567890',
    ]);
    Storage::fake('local');
    $this->actingAs($buyer)
        ->post(route('orders.payment-proof', $order), [
            'payment_proof' => UploadedFile::fake()->createWithContent(
                'receipt.pdf',
                "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF"
            ),
        ])
        ->assertRedirect(route('orders.show', $order));
    expect($order->fresh()->status)->toBe('payment_submitted');
    Mail::assertQueued(BuyerOrderUpdate::class, fn (BuyerOrderUpdate $mail): bool => $mail->order->is($order)
        && $mail->type === BuyerOrderUpdateType::PaymentSubmitted
        && $mail->hasTo($buyer->email));
    Mail::assertNotQueued(PaymentProofReceived::class);
    Storage::disk('local')->assertExists($order->fresh()->payment_proof_path);
    $this->get(route('orders.show', $order))
        ->assertSee(Storage::disk('public')->url('products/fruit-pack.webp'), false)
        ->assertSee('https://wa.me/6285933875292', false)
        ->assertSee('+6285933875292');

    $detailResponse = $this->actingAs($admin)
        ->get(route('admin.orders.show', $order))
        ->assertOk()
        ->assertSee('href="'.route('admin.orders.index').'"', false)
        ->assertSee(route('admin.orders.payment-proof', $order))
        ->assertSee('class="order-proof-pdf"', false)
        ->assertSee('class="order-payment-products-grid"', false)
        ->assertSee('class="panel order-proof-card"', false)
        ->assertSee('class="panel order-items-card p-4"', false)
        ->assertSee('grid-template-columns: minmax(240px, .7fr) minmax(0, 1.3fr)', false)
        ->assertSee('max-height: 260px', false)
        ->assertSee('@media (max-width: 900px)', false)
        ->assertSee('data-proof-dialog', false)
        ->assertSee('data-proof-open', false)
        ->assertSee('data-proof-kind="document"', false)
        ->assertSee('data-proof-zoom', false);
    expect(strpos($detailResponse->getContent(), 'id="order-proof-heading"'))
        ->toBeLessThan(strpos($detailResponse->getContent(), 'id="order-items-heading"'));
    $proofResponse = $this->get(route('admin.orders.payment-proof', $order))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');
    expect($proofResponse->headers->get('content-disposition'))->toStartWith('inline;');
    Mail::fake();
    $this->get(route('admin.orders.index'))
        ->assertSee(__('store.accept_order'))
        ->assertSee('value="payment_confirmed"', false)
        ->assertSee('data-proof-open', false)
        ->assertSee('data-proof-dialog', false)
        ->assertSee('data-order-url="'.route('admin.orders.show', $order).'"', false)
        ->assertDontSee('<span>View</span>', false);
    $this->get(route('admin.orders.queue'))
        ->assertDontSee('data-order-url="'.route('admin.orders.show', $order).'"', false);
    $this->patch(route('admin.orders.status', $order), [
        'status' => 'payment_confirmed',
        'return_to' => 'index',
    ])->assertRedirect(route('admin.orders.index'));
    expect($order->fresh()->status)->toBe('payment_confirmed');
    $this->get(route('admin.orders.index'))
        ->assertSee('<input type="hidden" name="status" value="completed">', false)
        ->assertSee('action="'.route('admin.orders.status', $order).'"', false)
        ->assertSee('name="return_to" value="index"', false);
    $this->get(route('admin.orders.show', $order))
        ->assertSee('href="'.route('admin.orders.index').'"', false);
    Mail::assertQueued(BuyerOrderUpdate::class, fn (BuyerOrderUpdate $mail): bool => $mail->order->is($order)
        && $mail->type === BuyerOrderUpdateType::PaymentConfirmed
        && $mail->hasTo($buyer->email));
    $this->patch(route('admin.orders.status', $order), [
        'status' => 'completed',
        'return_to' => 'index',
    ])->assertRedirect(route('admin.orders.index'));
    expect($order->fresh()->status)->toBe('completed');
    $completedOrderPage = $this->get(route('admin.orders.show', $order))->assertOk();
    expect(strpos($completedOrderPage->getContent(), 'id="order-refund-heading"'))
        ->toBeGreaterThan(strpos($completedOrderPage->getContent(), 'id="order-chat-heading"'));
    $this->get(route('product-details.show', $product))
        ->assertOk()
        ->assertSee('2 terjual');
});

it('offers a zoomable dialog for image payment proofs in the orders list', function () {
    Storage::fake('local');
    $admin = User::factory()->create(['is_admin' => true]);
    Order::query()->create([
        'status' => 'payment_submitted',
        'source' => 'storefront',
        'total' => '12000.00',
        'payment_proof_path' => 'payment-proofs/receipt.webp',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.orders.index'))
        ->assertOk()
        ->assertSee('data-proof-kind="image"', false)
        ->assertSee('data-proof-zoom', false)
        ->assertSee('data-proof-open-original', false);
});

it('keeps a product active when a customer reserves its final stock', function () {
    $buyer = User::factory()->create();
    $product = Product::factory()->create(['status' => 'active']);
    $variant = $product->variants()->firstOrFail();
    $variant->update(['stock' => 1, 'maximum_quantity' => 1]);
    Mail::fake();

    $this->actingAs($buyer)
        ->post(route('orders.store'), [
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => 1,
        ])
        ->assertRedirect();

    expect($variant->fresh()->stock)->toBe(0)
        ->and($product->fresh()->status)->toBe('active');
    $this->assertDatabaseCount('orders', 1);
});

it('stores admin delivery information encrypted and emails it to the buyer when the order is completed', function () {
    $buyer = User::factory()->create();
    $admin = User::factory()->create(['is_admin' => true]);
    $order = Order::query()->create([
        'user_id' => $buyer->id,
        'status' => 'payment_submitted',
        'total' => '10000.00',
    ]);
    Mail::fake();

    $this->actingAs($admin)
        ->get(route('admin.orders.index'))
        ->assertSee(__('store.accept_order'));

    $this->patch(route('admin.orders.delivery-details', $order), [
        'delivery_details' => [
            ['label' => 'Username'],
        ],
    ])->assertInvalid(['delivery_details.0.value']);

    $this->patch(route('admin.orders.delivery-details', $order), [
        'delivery_details' => [
            ['label' => 'Username', 'value' => 'buyer-login'],
        ],
    ])->assertUnprocessable();

    $this->patch(route('admin.orders.status', $order), [
        'status' => 'payment_confirmed',
        'return_to' => 'index',
    ])->assertRedirect(route('admin.orders.index'));

    $this->get(route('admin.orders.show', $order))
        ->assertSee(route('admin.orders.delivery-details', $order), false)
        ->assertSee('data-add-delivery-detail', false)
        ->assertSee('data-delivery-details-form', false)
        ->assertSee('data-save-delivery-details', false)
        ->assertSee(__('store.save_delivery_details'));

    $this->withHeader('Accept', 'application/json')
        ->patch(route('admin.orders.delivery-details', $order), [
            'delivery_details' => [
                ['label' => 'Username', 'value' => 'buyer-<script>alert(1)</script>'],
                ['label' => 'Password', 'value' => 'private-password'],
            ],
        ])->assertOk()
        ->assertJson(['message' => __('store.delivery_details_saved')]);
    Mail::assertNotQueued(BuyerOrderUpdate::class, fn (BuyerOrderUpdate $mail): bool => $mail->type === BuyerOrderUpdateType::DeliveryReady);

    $storedOrder = $order->fresh();
    expect($storedOrder->delivery_details)->toBe([
        ['label' => 'Username', 'value' => 'buyer-<script>alert(1)</script>'],
        ['label' => 'Password', 'value' => 'private-password'],
    ])->and($storedOrder->getRawOriginal('delivery_details'))
        ->not->toContain('private-password');

    $this->actingAs($buyer)
        ->get(route('orders.show', $order))
        ->assertSeeInOrder([__('store.delivery_details'), __('store.order_items')])
        ->assertSee('Username')
        ->assertSee('buyer-<script>alert(1)</script>')
        ->assertSee('data-copy-delivery-detail', false)
        ->assertSee(__('store.copy_delivery_detail', ['label' => 'Username']))
        ->assertDontSee('<script>alert(1)</script>', false);

    $this->actingAs($admin)
        ->patch(route('admin.orders.status', $order), ['status' => 'completed'])
        ->assertRedirect(route('admin.orders.show', $order));
    Mail::assertQueued(BuyerOrderUpdate::class, fn (BuyerOrderUpdate $mail): bool => $mail->order->is($order)
        && $mail->type === BuyerOrderUpdateType::DeliveryReady
        && $mail->hasTo($buyer->email)
        && str_contains($mail->render(), 'buyer-&lt;script&gt;alert(1)&lt;/script&gt;')
        && str_contains($mail->render(), 'private-password'));
    expect($order->fresh()->delivery_details)->toHaveCount(2);

    $this->actingAs(User::factory()->create())
        ->get(route('orders.show', $order))
        ->assertNotFound();
});

it('adds the account security note to buyer information when an account order is completed', function () {
    $buyer = User::factory()->create();
    $admin = User::factory()->create(['is_admin' => true]);
    $product = Product::factory()->create([
        'is_account_listing' => true,
    ]);
    $order = Order::query()->create([
        'user_id' => $buyer->id,
        'status' => 'payment_confirmed',
        'total' => '10000.00',
        'delivery_details' => [
            ['label' => 'Username', 'value' => 'AccountOwner'],
        ],
    ]);
    $order->items()->create([
        'product_id' => $product->id,
        'product_name' => $product->name,
        'variant_name' => '1 Account',
        'quantity' => 1,
        'unit_price' => '10000.00',
    ]);
    Mail::fake();

    $this->actingAs($admin)
        ->patch(route('admin.orders.status', $order), ['status' => 'completed'])
        ->assertRedirect(route('admin.orders.show', $order));

    $securityNote = implode("\n", [
        'Cara Amankan akun :',
        '- Tautkan Email + Verify Email',
        '- Ganti Password',
        '- Aktifkan 2 Step Verifikasi (Email / Authenticator)',
        '- Hubungkan passkey (scan jari / muka)',
        '- Tautkan link parent (jika umur -13)',
        '',
        '⚠️AKUN HILANG ATAU MASALAH APAPUN TIDAK ADA GARANSI',
    ]);
    expect($order->fresh()->delivery_details)->toBe([
        ['label' => 'Username', 'value' => 'AccountOwner'],
        ['label' => 'WAJIB BACA!!', 'value' => $securityNote],
    ]);

    Mail::assertQueued(BuyerOrderUpdate::class, fn (BuyerOrderUpdate $mail): bool => $mail->order->is($order)
        && $mail->type === BuyerOrderUpdateType::DeliveryReady
        && str_contains($mail->render(), 'WAJIB BACA!!')
        && str_contains($mail->render(), 'Tautkan Email + Verify Email')
        && str_contains($mail->render(), 'white-space:pre-line'));

    $this->actingAs($buyer)
        ->get(route('orders.show', $order))
        ->assertSee('WAJIB BACA!!')
        ->assertSee('Tautkan Email + Verify Email')
        ->assertSee('⚠️AKUN HILANG ATAU MASALAH APAPUN TIDAK ADA GARANSI');
});

it('removes buyer password fields when an order is completed', function () {
    $buyer = User::factory()->create(['email' => 'buyer@example.test']);
    $admin = User::factory()->create(['is_admin' => true]);
    $product = Product::factory()->create([
        'purchase_fields' => [
            ['key' => 'account_email', 'label' => 'Game account email', 'type' => 'email'],
            ['key' => 'login_secret', 'label' => 'Game password', 'type' => 'password'],
        ],
    ]);
    $password = 'BuyerGamePassword!42';
    $order = Order::query()->create([
        'user_id' => $buyer->id,
        'status' => 'payment_submitted',
        'total' => '10000.00',
    ]);
    $item = $order->items()->create([
        'product_id' => $product->id,
        'product_name' => $product->name,
        'variant_name' => 'Default',
        'quantity' => 1,
        'unit_price' => '10000.00',
        'customer_details' => [
            'contact_email' => $buyer->email,
            'purchase_details' => [
                'account_email' => 'game-account@example.test',
                'login_secret' => $password,
            ],
        ],
    ]);
    Mail::fake();

    $this->actingAs($admin)
        ->patch(route('admin.orders.status', $order), ['status' => 'payment_confirmed'])
        ->assertRedirect(route('admin.orders.show', $order));

    expect($item->fresh()->customer_details['purchase_details']['login_secret'])->toBe($password);
    $this->get(route('admin.orders.show', $order))
        ->assertSee('type="password" value="'.$password.'"', false)
        ->assertSee('data-sensitive-toggle', false)
        ->assertSee('data-sensitive-copy', false);

    $this->patch(route('admin.orders.status', $order), ['status' => 'completed'])
        ->assertRedirect(route('admin.orders.show', $order));

    $item->refresh();
    expect($item->customer_details)->toBe([
        'contact_email' => $buyer->email,
        'purchase_details' => [
            'account_email' => 'game-account@example.test',
        ],
    ]);
    expect($item->getRawOriginal('customer_details'))->not->toContain($password);
    expect($item->customer_password_field_keys)->toBeNull();
    $this->get(route('admin.orders.show', $order))
        ->assertDontSee($password)
        ->assertSee('game-account@example.test');

    Mail::assertQueued(BuyerOrderUpdate::class, fn (BuyerOrderUpdate $mail): bool => $mail->order->is($order)
        && $mail->type === BuyerOrderUpdateType::PaymentConfirmed);
});

it('keeps order details available when saved buyer details cannot be decrypted', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $product = Product::factory()->create(['name' => 'Damaged Account Item']);
    $order = Order::query()->create([
        'status' => 'cancelled',
        'source' => 'storefront',
        'total' => '8000.00',
    ]);
    $item = $order->items()->create([
        'product_id' => $product->id,
        'product_name' => 'Damaged Account Item',
        'variant_name' => 'Default',
        'quantity' => 1,
        'unit_price' => '8000.00',
        'customer_details' => [
            'purchase_details' => ['login_secret' => 'not-rendered-after-corruption'],
        ],
    ]);
    DB::table('order_items')
        ->where('id', $item->id)
        ->update(['customer_details' => 'corrupt-ciphertext']);

    $this->actingAs($admin)
        ->get(route('admin.orders.show', $order))
        ->assertOk()
        ->assertSee('Damaged Account Item')
        ->assertSee('Buyer details for this item could not be decrypted.')
        ->assertDontSee('corrupt-ciphertext');
});

it('restores reserved stock when an administrator cancels an order', function () {
    $buyer = User::factory()->create();
    $product = Product::factory()->create(['status' => 'active']);
    $variant = $product->variants()->firstOrFail();
    $variant->update(['stock' => 4, 'maximum_quantity' => 4]);
    $this->actingAs($buyer)
        ->post(route('orders.store'), [
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => 2,
        ])
        ->assertRedirect();
    $order = Order::query()->firstOrFail();

    $this->actingAs(User::factory()->create())
        ->patch(route('admin.orders.status', $order), ['status' => 'cancelled'])
        ->assertRedirect();

    expect($order->fresh()->status)->toBe('cancelled')
        ->and($variant->fresh()->stock)->toBe(4);
});

it('allows a buyer to cancel an unpaid order and releases its stock and coupon reservation', function () {
    $buyer = User::factory()->create();
    $product = Product::factory()->create(['status' => 'active']);
    $variant = $product->variants()->firstOrFail();
    $variant->update(['stock' => 0, 'maximum_quantity' => 1]);
    $coupon = Coupon::factory()->create([
        'stock' => 1,
        'reserved_uses' => 1,
    ]);
    $order = Order::query()->create([
        'user_id' => $buyer->id,
        'status' => 'pending',
        'total' => '9000.00',
        'coupon_id' => $coupon->id,
        'coupon_code' => $coupon->code,
        'coupon_discount_amount' => '1000.00',
        'coupon_usage_status' => 'reserved',
    ]);
    $order->items()->create([
        'product_id' => $product->id,
        'product_variant_id' => $variant->id,
        'product_name' => $product->name,
        'variant_name' => $variant->name,
        'quantity' => 1,
        'unit_price' => '10000.00',
    ]);

    $this->actingAs($buyer)
        ->get(route('profile.edit'))
        ->assertSee('action="'.route('orders.cancel', $order).'"', false)
        ->assertSee(__('store.cancel_order'));
    $this->post(route('orders.cancel', $order))
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHas('success', __('store.order_cancelled'));

    expect($order->fresh()->status)->toBe('cancelled')
        ->and($order->fresh()->coupon_usage_status)->toBe('released')
        ->and($variant->fresh()->stock)->toBe(1)
        ->and($coupon->fresh()->reserved_uses)->toBe(0);
});

it('requires the order owner to be authenticated before cancellation', function () {
    $buyer = User::factory()->create();
    $order = Order::query()->create([
        'user_id' => $buyer->id,
        'status' => 'pending',
        'total' => '10000.00',
    ]);

    $this->post(route('orders.cancel', $order))
        ->assertRedirectToRoute('login');
    $this->actingAs(User::factory()->create())
        ->post(route('orders.cancel', $order))
        ->assertNotFound();

    expect($order->fresh()->status)->toBe('pending');
});

it('does not allow buyers to cancel an order after payment is submitted', function () {
    $buyer = User::factory()->create();
    $order = Order::query()->create([
        'user_id' => $buyer->id,
        'status' => 'payment_submitted',
        'total' => '10000.00',
    ]);

    $this->actingAs($buyer)
        ->from(route('profile.edit'))
        ->post(route('orders.cancel', $order))
        ->assertSessionHasErrors('order');

    expect($order->fresh()->status)->toBe('payment_submitted');
});

it('shows copy controls and an enlarged downloadable QR for unpaid orders', function () {
    $buyer = User::factory()->create();
    $order = Order::query()->create([
        'user_id' => $buyer->id,
        'status' => 'pending',
        'total' => '12000.00',
        'payment_details' => [
            'currency' => 'idr',
            'name' => 'BCA transfer',
            'account_name' => 'Meoxstore',
            'account_number' => '1234567890',
            'qr_code_path' => 'payment-methods/bca-qr.png',
        ],
    ]);

    $response = $this->actingAs($buyer)
        ->get(route('orders.show', $order))
        ->assertDontSee('data-copy-payment="BCA transfer"', false)
        ->assertDontSee('data-copy-payment="Meoxstore"', false)
        ->assertSee('data-copy-payment="1234567890"', false)
        ->assertSee('data-payment-qr-open', false)
        ->assertSee('<dialog class="payment-qr-dialog"', false)
        ->assertSee('class="payment-qr-image rounded border p-2"', false)
        ->assertSee('max-height: 360px', false)
        ->assertSee('download="bca-qr.png"', false)
        ->assertSee(Storage::disk('public')->url('payment-methods/bca-qr.png'), false);

    expect(substr_count($response->getContent(), 'data-copy-payment='))->toBe(1);
});

it('updates selected order statuses together and returns stock when cancelling them', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $product = Product::factory()->create(['status' => 'active']);
    $variant = $product->variants()->firstOrFail();
    $variant->update(['stock' => 0, 'maximum_quantity' => 5]);
    $pendingOrder = Order::query()->create(['status' => 'pending', 'total' => '10000.00']);
    $submittedOrder = Order::query()->create(['status' => 'payment_submitted', 'total' => '20000.00']);
    foreach ([[$pendingOrder, 1], [$submittedOrder, 2]] as [$order, $quantity]) {
        $order->items()->create([
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'product_name' => $product->name,
            'variant_name' => $variant->name,
            'quantity' => $quantity,
            'unit_price' => '10000.00',
        ]);
    }

    $this->actingAs($admin)
        ->get(route('admin.orders.queue'))
        ->assertSee(route('admin.orders.bulk-status'), false)
        ->assertSee('name="ids[]"', false);
    $this->post(route('admin.orders.bulk-status'), [
        'ids' => [$pendingOrder->id, $submittedOrder->id],
        'status' => 'cancelled',
    ])->assertRedirect(route('admin.orders.cancelled'));

    expect($pendingOrder->fresh()->status)->toBe('cancelled')
        ->and($submittedOrder->fresh()->status)->toBe('cancelled')
        ->and($variant->fresh()->stock)->toBe(3);
});

it('does not partially update orders when a bulk status is invalid for one selection', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $submittedOrder = Order::query()->create(['status' => 'payment_submitted', 'total' => '10000.00']);
    $pendingOrder = Order::query()->create(['status' => 'pending', 'total' => '10000.00']);

    $this->actingAs($admin)
        ->post(route('admin.orders.bulk-status'), [
            'ids' => [$submittedOrder->id, $pendingOrder->id],
            'status' => 'payment_confirmed',
        ])
        ->assertSessionHasErrors('status');

    $this->assertDatabaseHas('orders', ['id' => $submittedOrder->id, 'status' => 'payment_submitted']);
    $this->assertDatabaseHas('orders', ['id' => $pendingOrder->id, 'status' => 'pending']);
});

it('shows a six-hour countdown for unpaid pending orders', function () {
    config(['app.timezone' => 'UTC']);
    $this->travelTo(Carbon::parse('2026-10-04T12:00:00+00:00'));

    $buyer = User::factory()->create();
    $order = Order::query()->create([
        'user_id' => $buyer->id,
        'status' => 'pending',
        'total' => '10000.00',
        'payment_details' => ['name' => 'Bank transfer'],
    ]);

    $this->actingAs($buyer)
        ->get(route('orders.show', $order))
        ->assertSee('data-payment-countdown', false)
        ->assertSee('data-deadline="2026-10-04T18:00:00+00:00"', false)
        ->assertSee('06:00:00')
        ->assertSee(__('store.payment_countdown_title'))
        ->assertSee(__('store.payment_countdown_help'));
});

it('cancels expired unpaid orders after six hours and restores reserved stock', function () {
    $this->travelTo(Carbon::parse('2026-10-04 12:00:00'));
    $product = Product::factory()->create(['status' => 'active']);
    $variant = $product->variants()->firstOrFail();
    $variant->update(['stock' => 3, 'maximum_quantity' => 5]);
    $coupon = Coupon::factory()->create([
        'code' => 'EXPIRED10',
        'stock' => 3,
        'reserved_uses' => 1,
    ]);

    $expiredOrder = Order::query()->create([
        'status' => 'pending',
        'total' => '20000.00',
        'coupon_id' => $coupon->id,
        'coupon_code' => $coupon->code,
        'coupon_discount_amount' => '1000.00',
        'coupon_usage_status' => 'reserved',
    ]);
    $expiredOrder->forceFill([
        'created_at' => now()->subHours(Order::PAYMENT_WINDOW_HOURS),
        'updated_at' => now()->subHours(Order::PAYMENT_WINDOW_HOURS),
    ])->save();
    $expiredOrder->items()->create([
        'product_id' => $product->id,
        'product_variant_id' => $variant->id,
        'product_name' => $product->name,
        'variant_name' => $variant->name,
        'quantity' => 2,
        'unit_price' => '10000.00',
    ]);
    $notExpiredOrder = Order::query()->create([
        'status' => 'pending',
        'total' => '10000.00',
    ]);
    $notExpiredOrder->forceFill([
        'created_at' => now()->subHours(Order::PAYMENT_WINDOW_HOURS)->addSecond(),
        'updated_at' => now()->subHours(Order::PAYMENT_WINDOW_HOURS)->addSecond(),
    ])->save();
    $submittedOrder = Order::query()->create([
        'status' => 'payment_submitted',
        'total' => '10000.00',
        'payment_proof_path' => 'payment-proofs/submitted.pdf',
    ]);
    $submittedOrder->forceFill([
        'created_at' => now()->subDays(2),
        'updated_at' => now()->subDays(2),
    ])->save();

    $this->artisan('app:prune-unpaid-orders')
        ->assertSuccessful();
    $this->artisan('app:prune-unpaid-orders')
        ->assertSuccessful();

    $this->assertDatabaseHas('orders', ['id' => $expiredOrder->id, 'status' => 'cancelled']);
    $this->assertDatabaseHas('orders', ['id' => $expiredOrder->id, 'coupon_usage_status' => 'released']);
    $this->assertDatabaseHas('coupons', ['id' => $coupon->id, 'reserved_uses' => 0]);
    $this->assertDatabaseHas('order_items', ['order_id' => $expiredOrder->id]);
    $this->assertDatabaseMissing('product_reviews', ['order_id' => $expiredOrder->id]);
    $this->assertDatabaseHas('orders', ['id' => $notExpiredOrder->id, 'status' => 'pending']);
    $this->assertDatabaseHas('orders', ['id' => $submittedOrder->id, 'status' => 'payment_submitted']);
    expect($variant->fresh()->stock)->toBe(5);

    $this->get(route('product-details.show', $product))
        ->assertSee('0 terjual');
});

it('cancels an expired order and restores stock when a buyer submits payment proof', function () {
    config(['app.timezone' => 'UTC']);
    Storage::fake('local');
    $this->travelTo(Carbon::parse('2026-10-04T12:00:00+00:00'));

    $buyer = User::factory()->create();
    $product = Product::factory()->create(['status' => 'active']);
    $variant = $product->variants()->firstOrFail();
    $variant->update(['stock' => 1, 'maximum_quantity' => 5]);
    $order = Order::query()->create([
        'user_id' => $buyer->id,
        'status' => 'pending',
        'total' => '10000.00',
        'payment_details' => ['name' => 'Bank transfer'],
    ]);
    $order->forceFill(['created_at' => now()->subHours(Order::PAYMENT_WINDOW_HOURS)])->save();
    $order->items()->create([
        'product_id' => $product->id,
        'product_variant_id' => $variant->id,
        'product_name' => $product->name,
        'variant_name' => 'Default',
        'quantity' => 1,
        'unit_price' => '10000.00',
    ]);

    $this->actingAs($buyer)
        ->post(route('orders.payment-proof', $order), [
            'payment_proof' => UploadedFile::fake()->create('proof.jpg', 1, 'image/jpeg'),
        ])
        ->assertSessionHasErrors('payment_proof');

    expect($order->fresh()->status)->toBe('cancelled')
        ->and($variant->fresh()->stock)->toBe(2)
        ->and(Storage::disk('local')->allFiles('payment-proofs'))->toBe([]);
});

it('allows customers to review each completed purchase once', function () {
    $buyer = User::factory()->create(['name' => 'Fruit Buyer']);
    $otherUser = User::factory()->create();
    $product = Product::factory()->create(['status' => 'active', 'name' => 'Reviewable Fruit']);
    $variant = $product->variants()->firstOrFail();

    $pendingOrder = Order::query()->create([
        'user_id' => $buyer->id,
        'status' => 'pending',
        'total' => '40000.00',
    ]);
    $pendingOrder->items()->create([
        'product_id' => $product->id,
        'product_variant_id' => $variant->id,
        'product_name' => $product->name,
        'variant_name' => $variant->name,
        'quantity' => 1,
        'unit_price' => '40000.00',
    ]);

    $this->actingAs($buyer)
        ->post(route('products.reviews.store', $product), ['rating' => 5, 'comment' => 'Too early'])
        ->assertForbidden();
    $this->actingAs($otherUser)
        ->post(route('products.reviews.store', $product), ['rating' => 5, 'comment' => 'Great'])
        ->assertForbidden();

    $completedOrder = Order::query()->create([
        'user_id' => $buyer->id,
        'status' => 'completed',
        'total' => '40000.00',
        'completed_at' => now(),
        'customer_completed_at' => now(),
    ]);
    $completedOrder->items()->create([
        'product_id' => $product->id,
        'product_variant_id' => $variant->id,
        'product_name' => $product->name,
        'variant_name' => $variant->name,
        'quantity' => 1,
        'unit_price' => '40000.00',
    ]);

    $this->actingAs($buyer)
        ->get(route('product-details.show', $product))
        ->assertOk()
        ->assertSee('type="radio" name="rating"', false)
        ->assertSee('name="is_anonymous"', false)
        ->assertDontSee('name="comment" rows="4" maxlength="2000" required', false);

    $this->actingAs($buyer)
        ->post(route('products.reviews.store', $product), ['rating' => 5, 'comment' => 'Great fruit!'])
        ->assertRedirect(route('product-details.show', ['product' => $product->slug]).'#reviews');

    $this->assertDatabaseHas('product_reviews', [
        'product_id' => $product->id,
        'user_id' => $buyer->id,
        'order_id' => $completedOrder->id,
        'rating' => 5,
        'comment' => 'Great fruit!',
    ]);

    $this->get(route('product-details.show', $product))
        ->assertOk()
        ->assertSee('Fruit Buyer')
        ->assertSee('Great fruit!')
        ->assertSee('1 ulasan');

    $this->post(route('products.reviews.store', $product), ['rating' => 5, 'comment' => 'Again'])
        ->assertInvalid(['rating']);

    $secondCompletedOrder = Order::query()->create([
        'user_id' => $buyer->id,
        'status' => 'completed',
        'total' => '40000.00',
        'completed_at' => now(),
        'customer_completed_at' => now(),
    ]);
    $secondCompletedOrder->items()->create([
        'product_id' => $product->id,
        'product_variant_id' => $variant->id,
        'product_name' => $product->name,
        'variant_name' => $variant->name,
        'quantity' => 1,
        'unit_price' => '40000.00',
    ]);

    $this->get(route('product-details.show', $product))
        ->assertOk()
        ->assertSee('class="review-form"', false);

    $this->post(route('products.reviews.store', $product), ['rating' => 3, 'comment' => 'Second purchase'])
        ->assertRedirect(route('product-details.show', ['product' => $product->slug]).'#reviews');

    $this->assertDatabaseHas('product_reviews', [
        'product_id' => $product->id,
        'user_id' => $buyer->id,
        'order_id' => $secondCompletedOrder->id,
        'rating' => 3,
        'comment' => 'Second purchase',
    ]);
    expect(ProductReview::query()->where('product_id', $product->id)->where('user_id', $buyer->id)->count())->toBe(2);
});

it('lets a guest find an order by email when the order has no phone number', function () {
    $order = Order::query()->create([
        'status' => 'pending',
        'total' => '10000.00',
        'contact_email' => 'guest@example.test',
    ]);

    $this->withSession(['guest_orders' => [$order->id => true]])
        ->get(route('orders.show', $order))
        ->assertRedirect(route('orders.lookup', ['order_number' => $order->publicNumber()]));

    $this->post(route('orders.lookup.submit'), [
        'order_number' => $order->publicNumber(),
        'contact' => 'guest@example.test',
    ])->assertRedirect(route('orders.show', $order));

    $this->get(route('orders.show', $order))
        ->assertOk()
        ->assertSee($order->publicNumber());
});

it('renders purchase details with readable labels and without decorative separators', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $product = Product::factory()->create(['name' => 'Buddha Fruit']);
    $order = Order::query()->create([
        'status' => 'pending',
        'total' => '8000.00',
        'contact_email' => 'buyer@example.test',
        'contact_phone' => '08123456789',
    ]);
    $order->items()->create([
        'product_id' => $product->id,
        'product_name' => 'Buddha Fruit',
        'variant_name' => 'Default',
        'quantity' => 1,
        'unit_price' => '8000.00',
        'customer_details' => [
            'contact_email' => 'buyer@example.test',
            'contact_phone' => '08123456789',
            'username' => 'berasudang',
        ],
    ]);

    $response = $this->actingAs($admin)
        ->get(route('admin.orders.show', $order))
        ->assertOk()
        ->assertSee('Email')
        ->assertSee('Phone')
        ->assertSee('Username')
        ->assertSee('buyer@example.test')
        ->assertSee('berasudang')
        ->assertSee('<span data-order-copy-value>buyer@example.test</span>', false)
        ->assertSee('<span data-order-copy-value>08123456789</span>', false)
        ->assertSee('<span data-order-copy-value>berasudang</span>', false)
        ->assertSee('data-order-copy', false)
        ->assertSee(__('store.quantity').': 1')
        ->assertDontSee('store.contact_email')
        ->assertDontSee('store.contact_phone')
        ->assertDontSee('Default ·', false);

    expect(substr_count($response->getContent(), 'buyer@example.test'))->toBe(1)
        ->and(substr_count($response->getContent(), '08123456789'))->toBe(1);
});

it('lets a guest find an order by order number and phone, complete it, and review its product', function () {
    $product = Product::factory()->create(['name' => 'Guest Review Product', 'status' => 'active']);
    $variant = $product->variants()->firstOrFail();
    $order = Order::query()->create([
        'status' => 'completed',
        'total' => '25000.00',
        'contact_phone' => '08123456789',
        'contact_email' => 'guest@example.test',
        'completed_at' => now(),
    ]);
    $order->items()->create([
        'product_id' => $product->id,
        'product_variant_id' => $variant->id,
        'product_name' => $product->name,
        'variant_name' => $variant->name,
        'quantity' => 1,
        'unit_price' => '25000.00',
    ]);
    $orderNumber = $order->publicNumber();
    expect($orderNumber)->toMatch('/^MEOX-[A-Z0-9]{12}$/');

    $this->get(route('orders.lookup'))
        ->assertSee('name="order_number"', false)
        ->assertSee('name="contact"', false);
    $this->get(route('orders.show', $order))
        ->assertRedirect(route('orders.lookup', ['order_number' => $orderNumber]));
    $this->get(route('orders.lookup', ['order_number' => $orderNumber]))
        ->assertSee('value="'.$orderNumber.'"', false);
    $this->post(route('orders.lookup.submit'), [
        'order_number' => $orderNumber,
        'contact' => '0812-345-6789',
    ])->assertRedirect(route('orders.show', $order));
    $orderDetailResponse = $this->get(route('orders.show', $order));
    $orderDetailResponse->assertSee($orderNumber);
    $orderDetailResponse->assertSee(__('store.confirm_order_complete'));
    $orderDetailResponse->assertDontSee('page-heading header-text', false);

    $this->post(route('orders.complete', $order))
        ->assertRedirect(route('orders.show', $order));
    expect($order->fresh()->customer_completed_at)->not->toBeNull();
    $this->get(route('orders.show', $order))
        ->assertSee(__('store.review_order_intro'))
        ->assertSee('<details class="order-details-disclosure order-review-description">', false)
        ->assertSee(route('orders.reviews.batch', $order), false)
        ->assertSee('name="reviews[0][rating]"', false)
        ->assertDontSee(route('orders.reviews.store', [$order, $product]), false)
        ->assertDontSee('name="comment" rows="3" maxlength="2000" required', false);

    $this->post(route('orders.reviews.store', [$order, $product]), [
        'rating' => 5,
        'comment' => 'Fast and smooth delivery.',
    ])->assertRedirect(route('orders.show', $order));

    $this->assertDatabaseHas('product_reviews', [
        'product_id' => $product->id,
        'user_id' => null,
        'order_id' => $order->id,
        'rating' => 5,
        'comment' => 'Fast and smooth delivery.',
        'is_anonymous' => true,
    ]);
    $this->get(route('product-details.show', $product))
        ->assertSee(__('store.anonymous_reviewer'))
        ->assertDontSee(__('store.verified_buyer'))
        ->assertSee('Fast and smooth delivery.')
        ->assertSee(__('store.sold_count', ['count' => 1]));
});

it('accepts different ratings for multiple products in the same completed order', function () {
    $buyer = User::factory()->create();
    $products = collect([
        Product::factory()->create(['name' => 'First reviewed product', 'status' => 'active']),
        Product::factory()->create(['name' => 'Second reviewed product', 'status' => 'active']),
    ]);
    $order = Order::query()->create([
        'user_id' => $buyer->id,
        'status' => 'completed',
        'total' => '20000.00',
        'completed_at' => now(),
        'customer_completed_at' => now(),
    ]);

    foreach ($products as $product) {
        $variant = $product->variants()->firstOrFail();
        $order->items()->create([
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'product_name' => $product->name,
            'variant_name' => $variant->name,
            'quantity' => 1,
            'unit_price' => '10000.00',
        ]);
    }

    $this->actingAs($buyer)
        ->get(route('orders.show', $order))
        ->assertOk()
        ->assertSee(route('orders.reviews.batch', $order), false)
        ->assertSee('name="reviews[0][rating]"', false)
        ->assertSee('name="reviews[1][rating]"', false)
        ->assertSee('name="reviews[0][is_anonymous]"', false);

    $this->postJson(route('orders.reviews.batch', $order), [
        'reviews' => [
            ['product_id' => $products[0]->id, 'rating' => 2, 'comment' => 'Review 1', 'is_anonymous' => true],
            ['product_id' => $products[1]->id, 'rating' => 4, 'comment' => 'Review 2'],
        ],
    ])
        ->assertOk()
        ->assertJson(['message' => __('store.reviews_submitted')]);

    expect(ProductReview::query()->where('order_id', $order->id)->count())->toBe(2);
    $this->assertDatabaseHas('product_reviews', [
        'product_id' => $products[0]->id,
        'order_id' => $order->id,
        'rating' => 2,
        'comment' => 'Review 1',
        'is_anonymous' => true,
    ]);
    $this->assertDatabaseHas('product_reviews', [
        'product_id' => $products[1]->id,
        'order_id' => $order->id,
        'rating' => 4,
        'comment' => 'Review 2',
    ]);
});

it('hides a signed-in buyer name when a product review is submitted anonymously', function () {
    $buyer = User::factory()->create(['name' => 'Private Review Name']);
    $product = Product::factory()->create(['status' => 'active']);
    $variant = $product->variants()->firstOrFail();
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

    $this->actingAs($buyer)
        ->post(route('products.reviews.store', $product), [
            'rating' => 5,
            'is_anonymous' => '1',
        ])
        ->assertRedirect(route('product-details.show', ['product' => $product->slug]).'#reviews');

    $this->assertDatabaseHas('product_reviews', [
        'product_id' => $product->id,
        'user_id' => $buyer->id,
        'order_id' => $order->id,
        'is_anonymous' => true,
    ]);
    $this->get(route('product-details.show', $product))
        ->assertSee(__('store.anonymous_reviewer'))
        ->assertDontSee('Private Review Name');
});

it('does not save any reviews when a batch includes a product outside the order', function () {
    $buyer = User::factory()->create();
    $purchasedProduct = Product::factory()->create(['status' => 'active']);
    $secondPurchasedProduct = Product::factory()->create(['status' => 'active']);
    $unrelatedProduct = Product::factory()->create(['status' => 'active']);
    $variant = $purchasedProduct->variants()->firstOrFail();
    $secondVariant = $secondPurchasedProduct->variants()->firstOrFail();
    $order = Order::query()->create([
        'user_id' => $buyer->id,
        'status' => 'completed',
        'total' => '20000.00',
        'completed_at' => now(),
        'customer_completed_at' => now(),
    ]);
    foreach ([[$purchasedProduct, $variant], [$secondPurchasedProduct, $secondVariant]] as [$product, $productVariant]) {
        $order->items()->create([
            'product_id' => $product->id,
            'product_variant_id' => $productVariant->id,
            'product_name' => $product->name,
            'variant_name' => $productVariant->name,
            'quantity' => 1,
            'unit_price' => '10000.00',
        ]);
    }

    $this->actingAs($buyer)
        ->postJson(route('orders.reviews.batch', $order), [
            'reviews' => [
                ['product_id' => $purchasedProduct->id, 'rating' => 5],
                ['product_id' => $unrelatedProduct->id, 'rating' => 4],
            ],
        ])
        ->assertNotFound();

    expect(ProductReview::query()->where('order_id', $order->id)->count())->toBe(0);
});

it('rejects duplicate products in one review batch', function () {
    $buyer = User::factory()->create();
    $product = Product::factory()->create(['status' => 'active']);
    $variant = $product->variants()->firstOrFail();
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

    $this->actingAs($buyer)
        ->postJson(route('orders.reviews.batch', $order), [
            'reviews' => [
                ['product_id' => $product->id, 'rating' => 5],
                ['product_id' => $product->id, 'rating' => 4],
            ],
        ])
        ->assertInvalid(['reviews.1.product_id']);

    expect(ProductReview::query()->where('order_id', $order->id)->count())->toBe(0);
});

it('rejects review batches without order access', function () {
    $owner = User::factory()->create();
    $otherBuyer = User::factory()->create();
    $product = Product::factory()->create(['status' => 'active']);
    $variant = $product->variants()->firstOrFail();
    $order = Order::query()->create([
        'user_id' => $owner->id,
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

    $this->actingAs($otherBuyer)
        ->postJson(route('orders.reviews.batch', $order), [
            'reviews' => [
                ['product_id' => $product->id, 'rating' => 5],
            ],
        ])
        ->assertNotFound();

    expect(ProductReview::query()->where('order_id', $order->id)->count())->toBe(0);
});

it('creates an automatic five-star review one day after customer completion and skips existing reviews', function () {
    $this->travelTo(Carbon::parse('2026-10-04 12:00:00'));
    $buyer = User::factory()->create();
    $firstProduct = Product::factory()->create(['status' => 'active']);
    $secondProduct = Product::factory()->create(['status' => 'active']);
    $firstVariant = $firstProduct->variants()->firstOrFail();
    $secondVariant = $secondProduct->variants()->firstOrFail();
    $order = Order::query()->create([
        'user_id' => $buyer->id,
        'status' => 'completed',
        'total' => '20000.00',
        'customer_completed_at' => now()->subDay()->addSecond(),
    ]);

    foreach ([[$firstProduct, $firstVariant], [$secondProduct, $secondVariant]] as [$product, $variant]) {
        $order->items()->create([
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'product_name' => $product->name,
            'variant_name' => $variant->name,
            'quantity' => 1,
            'unit_price' => '10000.00',
        ]);
    }

    $this->artisan('app:auto-complete-order-reviews')->assertSuccessful();
    expect(ProductReview::query()->count())->toBe(0);

    $order->customer_completed_at = now()->subDay();
    $order->save();
    ProductReview::query()->create([
        'product_id' => $firstProduct->id,
        'user_id' => $buyer->id,
        'order_id' => $order->id,
        'rating' => 4,
        'comment' => 'Already reviewed',
    ]);

    $this->artisan('app:auto-complete-order-reviews')->assertSuccessful();

    $this->assertDatabaseHas('product_reviews', [
        'product_id' => $secondProduct->id,
        'user_id' => null,
        'order_id' => $order->id,
        'rating' => 5,
        'comment' => null,
    ]);
    expect(ProductReview::query()->where('order_id', $order->id)->count())->toBe(2);

    $this->artisan('app:auto-complete-order-reviews')->assertSuccessful();
    expect(ProductReview::query()->where('order_id', $order->id)->count())->toBe(2);
});

it('allows a buyer to submit a five-star rating without a review comment', function () {
    $buyer = User::factory()->create();
    $product = Product::factory()->create(['status' => 'active']);
    $variant = $product->variants()->firstOrFail();
    $order = Order::query()->create([
        'user_id' => $buyer->id,
        'status' => 'completed',
        'total' => '10000.00',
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

    $this->actingAs($buyer)
        ->post(route('products.reviews.store', $product), ['rating' => 5])
        ->assertRedirect(route('product-details.show', ['product' => $product->slug]).'#reviews');

    $this->assertDatabaseHas('product_reviews', [
        'product_id' => $product->id,
        'user_id' => $buyer->id,
        'order_id' => $order->id,
        'rating' => 5,
        'comment' => null,
    ]);
});

it('does not reveal a public order when the phone number does not match', function () {
    $order = Order::query()->create([
        'status' => 'pending',
        'total' => '10000.00',
        'contact_phone' => '08123456789',
    ]);

    $this->post(route('orders.lookup.submit'), [
        'order_number' => $order->publicNumber(),
        'contact' => '08111111111',
    ])->assertInvalid(['order_number']);
    $this->get(route('orders.show', $order))
        ->assertRedirect(route('orders.lookup', ['order_number' => $order->publicNumber()]));
});

it('requires admin completion before a buyer can confirm an order', function () {
    $buyer = User::factory()->create();
    $order = Order::query()->create([
        'user_id' => $buyer->id,
        'status' => 'payment_confirmed',
        'total' => '10000.00',
    ]);

    $this->actingAs($buyer)
        ->post(route('orders.complete', $order))
        ->assertUnprocessable();

    expect($order->fresh()->customer_completed_at)->toBeNull();
});

it('validates order stock and prevents customers from viewing another customers order', function () {
    $buyer = User::factory()->create();
    $otherUser = User::factory()->create();
    $product = Product::factory()->create(['status' => 'active']);
    $variant = $product->variants()->firstOrFail();
    $variant->update(['stock' => 1, 'maximum_quantity' => 1]);

    $this->actingAs($buyer)
        ->post(route('orders.store'), [
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => 2,
        ])
        ->assertInvalid(['quantity']);

    expect(Order::query()->count())->toBe(0)
        ->and($variant->fresh()->stock)->toBe(1);

    $order = Order::query()->create([
        'user_id' => $buyer->id,
        'status' => 'pending',
        'total' => '1.00',
    ]);

    $this->actingAs($otherUser)
        ->get(route('orders.show', $order))
        ->assertNotFound();
});
