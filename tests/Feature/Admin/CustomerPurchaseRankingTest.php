<?php

use App\Models\LeaderboardReward;
use App\Models\LeaderboardRewardHistory;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function createCustomerRankingOrder(?User $user, array $attributes = []): Order
{
    return Order::query()->create(array_merge([
        'user_id' => $user?->id,
        'status' => 'payment_confirmed',
        'source' => 'storefront',
        'total' => '10000.00',
        'payment_confirmed_at' => now(),
    ], $attributes));
}

it('ranks monthly customers by transaction count then spending in WITA boundaries', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $topBuyer = User::factory()->create(['name' => 'Top Buyer', 'is_admin' => false]);
    $secondBuyer = User::factory()->create(['name' => 'Second Buyer', 'is_admin' => false]);

    createCustomerRankingOrder($topBuyer, [
        'total' => '15000.00',
        'payment_confirmed_at' => '2026-10-31 16:00:00',
    ]);
    createCustomerRankingOrder($topBuyer, [
        'total' => '5000.00',
        'payment_confirmed_at' => '2026-11-15 10:00:00',
    ]);
    createCustomerRankingOrder($secondBuyer, [
        'total' => '20000.00',
        'payment_confirmed_at' => '2026-11-10 10:00:00',
    ]);
    createCustomerRankingOrder($secondBuyer, [
        'total' => '10000.00',
        'payment_confirmed_at' => '2026-11-30 15:59:59',
    ]);
    createCustomerRankingOrder($secondBuyer, [
        'total' => '999999.00',
        'payment_confirmed_at' => '2026-11-30 16:00:00',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.leaderboard.index', [
            'mode' => 'monthly',
            'year' => 2026,
            'month' => 11,
        ]))
        ->assertOk()
        ->assertSeeInOrder(['#1', 'Second Buyer', '#2', 'Top Buyer']);
});

it('excludes guests, cashier orders, unpaid, cancelled, and fully refunded orders', function () {
    $admin = User::factory()->create(['name' => 'Dashboard Admin', 'is_admin' => true]);
    $eligibleBuyer = User::factory()->create(['name' => 'Eligible Buyer', 'is_admin' => false]);
    $cashierUser = User::factory()->create(['name' => 'Cashier Admin', 'is_admin' => true]);
    $unpaidBuyer = User::factory()->create(['name' => 'Unpaid Buyer', 'is_admin' => false]);
    $cancelledBuyer = User::factory()->create(['name' => 'Cancelled Buyer', 'is_admin' => false]);
    $refundedBuyer = User::factory()->create(['name' => 'Refunded Buyer', 'is_admin' => false]);

    createCustomerRankingOrder($eligibleBuyer);
    createCustomerRankingOrder($cashierUser, ['source' => 'cashier']);
    createCustomerRankingOrder(null);
    createCustomerRankingOrder($unpaidBuyer, [
        'status' => 'pending',
        'payment_confirmed_at' => null,
    ]);
    createCustomerRankingOrder($cancelledBuyer, ['status' => 'cancelled']);
    createCustomerRankingOrder($refundedBuyer, ['fully_refunded_at' => now()]);

    $this->actingAs($admin)
        ->get(route('admin.leaderboard.index', ['mode' => 'all_time']))
        ->assertOk()
        ->assertSee('Eligible Buyer')
        ->assertDontSee('Cashier Admin')
        ->assertDontSee('Unpaid Buyer')
        ->assertDontSee('Cancelled Buyer')
        ->assertDontSee('Refunded Buyer');
});

it('shows aggregate user metrics and accumulates the same product across orders', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $customer = User::factory()->create([
        'name' => 'Purchase History Customer',
        'username' => 'purchase-history-customer',
        'is_admin' => false,
    ]);
    $product = Product::factory()->create(['name' => 'Test Product']);

    foreach ([2, 3] as $quantity) {
        $order = createCustomerRankingOrder($customer, ['total' => '25000.00']);
        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'variant_name' => 'Default',
            'quantity' => $quantity,
            'unit_price' => '10000.00',
        ]);
    }

    $this->actingAs($admin)
        ->get(route('admin.users.index', ['sort' => 'transactions']))
        ->assertOk()
        ->assertSee('Purchase History Customer')
        ->assertSee('purchase-history-customer')
        ->assertSee('Rp 50.000');

    $this->get(route('admin.users.show', $customer))
        ->assertOk()
        ->assertSee('Test Product')
        ->assertSee('Purchase history')
        ->assertSee('5')
        ->assertSee('Rp 50.000');
});

it('allows administrators to fill a missing username and suspend a customer account', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $customer = User::factory()->create([
        'username' => null,
        'status' => 'active',
        'is_admin' => false,
    ]);

    $this->actingAs($admin)
        ->patch(route('admin.users.username.update', $customer), [
            'username' => 'New-Customer',
        ])
        ->assertRedirectToRoute('admin.users.show', $customer);

    expect($customer->fresh()->username)->toBe('new-customer');

    $this->patch(route('admin.users.status', $customer), [
        'status' => 'suspended',
    ])->assertRedirectToRoute('admin.users.show', $customer);

    expect($customer->fresh()->status)->toBe('suspended');
});

it('rejects duplicate usernames and prevents an administrator from suspending their own account', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $customer = User::factory()->create([
        'username' => null,
        'is_admin' => false,
    ]);
    User::factory()->create(['username' => 'already-used']);

    $this->actingAs($admin)
        ->patch(route('admin.users.username.update', $customer), [
            'username' => 'Already-Used',
        ])
        ->assertInvalid(['username']);

    $this->patch(route('admin.users.status', $admin), [
        'status' => 'suspended',
    ])->assertUnprocessable();

    expect($customer->fresh()->username)->toBeNull();
    expect($admin->fresh()->status)->toBe('active');
});

it('marks a paid full refund and removes that order from ranking totals', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $customer = User::factory()->create(['name' => 'Refunded Customer', 'is_admin' => false]);
    $order = createCustomerRankingOrder($customer, ['status' => 'payment_confirmed']);

    $this->actingAs($admin)
        ->post(route('admin.orders.fully-refunded', $order))
        ->assertRedirectToRoute('admin.orders.show', $order);

    expect($order->fresh()->fully_refunded_at)->not->toBeNull();
    $this->get(route('admin.orders.show', $order))
        ->assertOk()
        ->assertSee('Fully refunded')
        ->assertDontSee('Mark completed');

    $this->patch(route('admin.orders.status', $order), [
        'status' => 'completed',
    ])->assertUnprocessable();

    $this->get(route('admin.leaderboard.index', ['mode' => 'all_time']))
        ->assertDontSee('Refunded Customer');

    $this->post(route('admin.orders.fully-refunded', $order))->assertConflict();
});

it('creates monthly reward history idempotently and records status timestamps', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $winner = User::factory()->create([
        'name' => 'Monthly Winner',
        'username' => 'monthly-winner',
        'is_admin' => false,
    ]);
    $product = Product::factory()->create(['name' => 'Configured Reward']);
    createCustomerRankingOrder($winner, [
        'total' => '75000.00',
        'payment_confirmed_at' => '2026-11-15 10:00:00',
    ]);

    $this->actingAs($admin)
        ->put(route('admin.leaderboard.rewards.store'), [
            'month' => 11,
            'year' => 2026,
            'rank' => 1,
            'product_id' => $product->id,
        ])
        ->assertRedirect();

    $reward = LeaderboardReward::query()->firstOrFail();
    expect($reward->product_id)->toBe($product->id);
    $this->get(route('admin.leaderboard.index', [
        'mode' => 'monthly',
        'month' => 11,
        'year' => 2026,
    ]))
        ->assertOk()
        ->assertSee('reward-product-search')
        ->assertSee('leaderboard-reward-fields')
        ->assertSee('leaderboard-reward-table')
        ->assertSee('Configured Reward');

    foreach ([1, 2] as $attempt) {
        $this->post(route('admin.leaderboard.rewards.generate-history'), [
            'month' => 11,
            'year' => 2026,
        ])->assertRedirect();
    }

    $history = LeaderboardRewardHistory::query()->firstOrFail();
    expect(LeaderboardRewardHistory::query()->count())->toBe(1);
    expect($history->winner_name)->toBe('Monthly Winner');
    expect($history->product_name)->toBe('Configured Reward');

    $this->patch(route('admin.leaderboard.history.status', $history), [
        'status' => 'claimed',
    ])->assertRedirect();

    expect($history->fresh()->status)->toBe('claimed');
    expect($history->fresh()->awarded_at)->not->toBeNull();
    expect($history->fresh()->claimed_at)->not->toBeNull();
});

it('protects user and leaderboard administration from non-admin accounts', function () {
    $customer = User::factory()->create(['is_admin' => false]);

    $this->actingAs($customer)
        ->get(route('admin.users.index'))
        ->assertForbidden();

    $this->get(route('admin.leaderboard.index'))->assertForbidden();
});
