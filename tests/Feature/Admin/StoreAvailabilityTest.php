<?php

use App\Models\StoreSetting;
use App\Models\User;
use App\Services\StoreAvailability;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('opens the store for administrator login and closes it after logout', function () {
    StoreSetting::current()->update(['is_online' => false]);
    $customer = User::factory()->create(['is_admin' => false]);

    $this->post(route('login.store'), [
        'email' => $customer->email,
        'password' => 'password',
    ])->assertRedirectToRoute('home');

    expect(StoreSetting::current()->is_online)->toBeFalse();

    $this->post(route('logout'))->assertRedirectToRoute('home');

    $admin = User::factory()->create(['is_admin' => true]);
    $this->post(route('login.store'), [
        'email' => $admin->email,
        'password' => 'password',
    ])->assertRedirectToRoute('home');

    expect(StoreSetting::current()->is_online)->toBeTrue();

    $this->get(route('admin.products.index'))
        ->assertOk()
        ->assertSee('Automatic')
        ->assertDontSee('role="switch"', false);

    $this->post(route('logout'))->assertRedirectToRoute('home');

    expect(StoreSetting::current()->is_online)->toBeFalse();
});

it('keeps the store open for another active administrator and closes it after all sessions expire', function () {
    $this->travelTo(Carbon::parse('2026-10-04 12:00:00'));
    $firstAdmin = User::factory()->create(['is_admin' => true]);
    $loggingOutAdmin = User::factory()->create(['is_admin' => true]);
    DB::table('sessions')->insert([
        [
            'id' => 'active-admin-session',
            'user_id' => $firstAdmin->id,
            'ip_address' => null,
            'user_agent' => null,
            'payload' => 'payload',
            'last_activity' => now()->subMinutes(30)->timestamp,
        ],
        [
            'id' => 'logging-out-admin-session',
            'user_id' => $loggingOutAdmin->id,
            'ip_address' => null,
            'user_agent' => null,
            'payload' => 'payload',
            'last_activity' => now()->timestamp,
        ],
    ]);

    StoreSetting::current()->update(['is_online' => false]);
    $storeAvailability = app(StoreAvailability::class);
    $storeAvailability->synchronize('logging-out-admin-session');

    expect(StoreSetting::current()->is_online)->toBeTrue();

    DB::table('sessions')
        ->where('id', 'active-admin-session')
        ->update(['last_activity' => now()->subMinutes(31)->timestamp]);

    $storeAvailability->synchronize('logging-out-admin-session');

    expect(StoreSetting::current()->is_online)->toBeFalse();

    $this->artisan('app:sync-store-availability')->assertSuccessful();
});
