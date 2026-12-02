<?php

use App\Models\Expense;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

it('uses the admin root URL as the performance dashboard', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->get('/admin')
        ->assertOk()
        ->assertSee('Penjualan terbayar');
});

it('shows monthly expenses and a combined transaction history for the store-local month', function () {
    $this->travelTo(Carbon::parse('2026-12-01 10:00:00', 'Asia/Makassar'));

    $admin = User::factory()->create(['is_admin' => true]);
    $buyer = User::factory()->create();
    $storeTimeInUtc = fn (string $dateTime): Carbon => Carbon::parse($dateTime, 'Asia/Makassar')->utc();
    $recordPaidOrder = function (
        string $status,
        string $total,
        ?Carbon $paymentConfirmedAt,
        string $source = 'storefront',
        ?string $cashierActualRevenue = null,
    ) use ($buyer): Order {
        return Order::query()->create([
            'user_id' => $buyer->id,
            'status' => $status,
            'source' => $source,
            'total' => $total,
            'cashier_actual_revenue' => $cashierActualRevenue,
            'payment_confirmed_at' => $paymentConfirmedAt,
        ]);
    };

    $storefrontOrder = $recordPaidOrder('completed', '20000.00', $storeTimeInUtc('2026-12-01 01:00:00'));
    $cashierOrder = $recordPaidOrder('completed', '50000.00', $storeTimeInUtc('2026-12-01 09:00:00'), 'cashier', '25000.00');
    $recordPaidOrder('completed', '7000.00', $storeTimeInUtc('2026-11-30 23:59:59'));
    $recordPaidOrder('completed', '9000.00', $storeTimeInUtc('2026-12-02 00:00:00'));
    $recordPaidOrder('payment_submitted', '99000.00', null);

    $recordExpense = function (string $description, int $quantity, string $unitPrice, string $createdAt): void {
        $expense = Expense::factory()->create([
            'description' => $description,
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
        ]);
        $expense->forceFill([
            'created_at' => Carbon::parse($createdAt, 'Asia/Makassar')->utc(),
        ])->save();
    };
    $recordExpense('Payment services', 2, '3000.00', '2026-12-01 03:00:00');
    $recordExpense('Office supplies', 1, '4000.00', '2026-12-01 06:00:00');
    $recordExpense('Last month expense', 2, '2500.00', '2026-11-30 23:59:59');
    $recordExpense('Future expense', 1, '8000.00', '2026-12-02 00:00:00');

    $response = $this->actingAs($admin)->get(route('admin.performance.index'))
        ->assertSee('Pengeluaran bulan ini')
        ->assertSee('Riwayat transaksi')
        ->assertSee('Omset harian')
        ->assertDontSee('Top product')
        ->assertDontSee('Expenses today')
        ->assertDontSee('data-performance-daily-cashflow')
        ->assertSee('Rp 45.000')
        ->assertSee('Rp 10.000')
        ->assertSee('Pesanan #'.$cashierOrder->public_number)
        ->assertSee('Pesanan #'.$storefrontOrder->public_number)
        ->assertSee('href="'.route('admin.cashier.history').'#cashier-order-'.$cashierOrder->id.'"', false)
        ->assertSee('href="'.route('admin.orders.show', $storefrontOrder).'"', false)
        ->assertSee('Payment services')
        ->assertSee('Office supplies')
        ->assertSee('+ Rp 25.000')
        ->assertSee('- Rp 4.000')
        ->assertSee('- Rp 6.000')
        ->assertSee('+ Rp 20.000')
        ->assertViewHas('todayIncome', 45000.0)
        ->assertViewHas('monthlyExpenses', 10000.0)
        ->assertViewHas('monthlyProfit', 35000.0)
        ->assertViewHas('transactions', fn ($transactions): bool => $transactions->total() === 4
            && $transactions->getCollection()->map(
                fn ($transaction): array => [
                    $transaction->entry_type,
                    $transaction->origin,
                    (float) $transaction->amount,
                ],
            )->all() === [
                ['income', 'cashier', 25000.0],
                ['expense', 'expense', -4000.0],
                ['expense', 'expense', -6000.0],
                ['income', 'storefront', 20000.0],
            ]);

    $html = $response->getContent();
    expect(strpos($html, 'Pengeluaran bulan ini'))
        ->toBeLessThan(strpos($html, 'class="panel performance-products"'));
});

it('shows paid sales for the current month and ranks products by units sold', function () {
    $this->travelTo(Carbon::parse('2026-11-25 12:00:00'));

    $admin = User::factory()->create(['is_admin' => true]);
    $buyer = User::factory()->create();
    $bestSeller = Product::factory()->create(['name' => 'Monthly best seller']);
    $secondSeller = Product::factory()->create(['name' => 'Monthly second seller']);

    $createOrder = function (string $status, string $total, ?Carbon $paymentConfirmedAt) use ($buyer): Order {
        return Order::query()->create([
            'user_id' => $buyer->id,
            'status' => $status,
            'total' => $total,
            'payment_confirmed_at' => $paymentConfirmedAt,
        ]);
    };

    $firstPaidOrder = $createOrder('payment_confirmed', '12000.00', now()->subDays(3));
    $firstPaidOrder->items()->create([
        'product_id' => $bestSeller->id,
        'product_name' => $bestSeller->name,
        'variant_name' => 'Default',
        'quantity' => 3,
        'unit_price' => '4000.00',
    ]);

    $secondPaidOrder = $createOrder('completed', '8000.00', now()->subDay());
    $secondPaidOrder->items()->create([
        'product_id' => $bestSeller->id,
        'product_name' => $bestSeller->name,
        'variant_name' => 'Default',
        'quantity' => 2,
        'unit_price' => '4000.00',
    ]);

    $thirdPaidOrder = $createOrder('completed', '3000.00', now());
    $thirdPaidOrder->items()->create([
        'product_id' => $secondSeller->id,
        'product_name' => $secondSeller->name,
        'variant_name' => 'Default',
        'quantity' => 1,
        'unit_price' => '3000.00',
    ]);

    $unconfirmedOrder = $createOrder('payment_submitted', '99000.00', null);
    $unconfirmedOrder->items()->create([
        'product_id' => $secondSeller->id,
        'product_name' => $secondSeller->name,
        'variant_name' => 'Default',
        'quantity' => 99,
        'unit_price' => '1000.00',
    ]);

    $lastMonthOrder = $createOrder('completed', '100000.00', now()->subMonth());
    $lastMonthOrder->items()->create([
        'product_id' => $bestSeller->id,
        'product_name' => $bestSeller->name,
        'variant_name' => 'Default',
        'quantity' => 100,
        'unit_price' => '1000.00',
    ]);

    $response = $this->actingAs($admin)->get(route('admin.performance.index'));

    $response
        ->assertSee('Penjualan terbayar')
        ->assertSee('Best-selling products')
        ->assertSee('Rp 23.000')
        ->assertSee('Rp 7.667')
        ->assertSee('Rp 20.000')
        ->assertSee('Designed &amp; developed by', false)
        ->assertSee('https://datadropx.net', false)
        ->assertViewHas('salesRevenue', 23000.0)
        ->assertViewHas('paidOrderCount', 3)
        ->assertViewHas('topProducts', fn ($products): bool => $products->map(
            fn ($product): array => [$product->product_name, (int) $product->units_sold],
        )->all() === [
            ['Monthly best seller', 5],
            ['Monthly second seller', 1],
        ]);
});

it('starts the monthly performance period at store midnight before UTC midnight', function () {
    $this->travelTo(Carbon::parse('2026-11-30 18:00:00', 'UTC'));

    $admin = User::factory()->create(['is_admin' => true]);
    $buyer = User::factory()->create();
    $lastMonthProduct = Product::factory()->create(['name' => 'November product']);
    $currentMonthProduct = Product::factory()->create(['name' => 'December product']);

    $lastMonthOrder = Order::query()->create([
        'user_id' => $buyer->id,
        'status' => 'completed',
        'total' => '50000.00',
        'payment_confirmed_at' => Carbon::parse('2026-11-30 15:59:59', 'UTC'),
    ]);
    $lastMonthOrder->items()->create([
        'product_id' => $lastMonthProduct->id,
        'product_name' => $lastMonthProduct->name,
        'variant_name' => 'Default',
        'quantity' => 100,
        'unit_price' => '500.00',
    ]);

    $currentMonthOrder = Order::query()->create([
        'user_id' => $buyer->id,
        'status' => 'completed',
        'total' => '12000.00',
        'payment_confirmed_at' => Carbon::parse('2026-11-30 16:00:00', 'UTC'),
    ]);
    $currentMonthOrder->items()->create([
        'product_id' => $currentMonthProduct->id,
        'product_name' => $currentMonthProduct->name,
        'variant_name' => 'Default',
        'quantity' => 2,
        'unit_price' => '6000.00',
    ]);

    $response = $this->actingAs($admin)->get(route('admin.performance.index'));
    $expectedMonthLabel = Carbon::parse('2026-12-01 00:00:00', 'UTC')
        ->locale(app()->getLocale())
        ->translatedFormat('F Y');

    $response
        ->assertSee($expectedMonthLabel)
        ->assertViewHas('monthLabel', $expectedMonthLabel)
        ->assertViewHas('salesRevenue', 12000.0)
        ->assertViewHas('paidOrderCount', 1)
        ->assertViewHas('topProducts', fn ($products): bool => $products->map(
            fn ($product): array => [$product->product_name, (int) $product->units_sold],
        )->all() === [
            ['December product', 2],
        ]);
});

it('forbids non-admin users from viewing sales performance', function () {
    $this->actingAs(User::factory()->create(['is_admin' => false]))
        ->get(route('admin.performance.index'))
        ->assertForbidden();
});

it('shows an alert on Orders for submitted payments awaiting confirmation and paid orders awaiting fulfillment', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $buyer = User::factory()->create();
    $createOrder = function (string $status, string $source = 'storefront') use ($buyer): Order {
        return Order::query()->create([
            'user_id' => $buyer->id,
            'status' => $status,
            'source' => $source,
            'total' => '10000.00',
        ]);
    };

    $createOrder('completed');
    $createOrder('pending', 'telegram');

    $this->actingAs($admin)
        ->get(route('admin.performance.index'))
        ->assertDontSee('data-order-action-alert', false);

    $order = $createOrder('pending');
    $this->get(route('admin.performance.index'))
        ->assertDontSee('data-order-action-alert', false);

    $order->update(['status' => 'payment_submitted']);
    $submittedResponse = $this->get(route('admin.performance.index'));
    $submittedResponse
        ->assertSee('data-order-action-alert', false)
        ->assertSee(route('admin.orders.index'));

    $order->update(['status' => 'payment_confirmed']);
    $response = $this->get(route('admin.performance.index'));
    $response
        ->assertSee('data-order-action-alert', false)
        ->assertSee('aria-label="Orders require admin action"', false)
        ->assertSee(route('admin.orders.index'));

    $html = $response->getContent();
    $ordersLinkPosition = strpos($html, 'href="'.route('admin.orders.index').'"');
    $ordersLinkEnd = strpos($html, '</a>', $ordersLinkPosition);
    $queueLinkPosition = strpos($html, 'href="'.route('admin.orders.queue').'"');
    $alertPosition = strpos($html, 'data-order-action-alert');

    expect($ordersLinkPosition)->toBeInt();
    expect($ordersLinkEnd)->toBeInt();
    expect($queueLinkPosition)->toBeInt();
    expect($alertPosition)->toBeGreaterThan($ordersLinkPosition);
    expect($alertPosition)->toBeLessThan($ordersLinkEnd);
    expect($alertPosition)->toBeLessThan($queueLinkPosition);

    $order->update(['status' => 'completed']);
    $this->get(route('admin.performance.index'))
        ->assertDontSee('data-order-action-alert', false);
});
