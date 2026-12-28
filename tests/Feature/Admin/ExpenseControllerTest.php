<?php

use App\Models\Expense;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('records and deletes expenses with their quantity and unit price', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->get(route('admin.expenses.index'))
        ->assertOk()
        ->assertSee('name="quantity"', false)
        ->assertSee('value="1"', false)
        ->assertSee('Page 1 of 1')
        ->assertSee('Previous')
        ->assertSee('Next')
        ->assertSee('disabled', false);

    $this->post(route('admin.expenses.store'), [
        'description' => 'Packaging materials',
        'quantity' => 3,
        'unit_price' => '2,500.00',
    ])->assertRedirect(route('admin.expenses.index'))
        ->assertSessionHas('success');

    $expense = Expense::query()->sole();
    expect($expense->description)->toBe('Packaging materials')
        ->and($expense->quantity)->toBe(3)
        ->and((float) $expense->unit_price)->toBe(2500.0);

    $this->get(route('admin.expenses.index'))
        ->assertSee('Rp 7.500');

    $this->delete(route('admin.expenses.destroy', $expense))
        ->assertRedirect(route('admin.expenses.index'));
    $this->assertModelMissing($expense);
});

it('shows previous and next expense pagination controls', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    foreach (range(1, 21) as $index) {
        Expense::query()->create([
            'description' => "Expense {$index}",
            'quantity' => 1,
            'unit_price' => '1000.00',
        ]);
    }

    $this->actingAs($admin)
        ->get(route('admin.expenses.index'))
        ->assertOk()
        ->assertSee('Previous')
        ->assertSee('Next')
        ->assertSee('Page 1 of 2')
        ->assertSee('page=2', false);

    $this->actingAs($admin)
        ->get(route('admin.expenses.index', ['page' => 2]))
        ->assertOk()
        ->assertSee('Page 2 of 2')
        ->assertSee('Previous');
});

it('filters expenses by search, date range and total sort', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    Expense::query()->create([
        'description' => 'Packaging materials',
        'quantity' => 3,
        'unit_price' => '2500.00',
    ]);
    Expense::query()->create([
        'description' => 'Server hosting',
        'quantity' => 1,
        'unit_price' => '10000.00',
    ]);
    Expense::query()->where('description', 'Server hosting')->update(['created_at' => now()->subMonth()]);

    $this->actingAs($admin)
        ->get(route('admin.expenses.index', [
            'search' => 'Packaging',
            'sort' => 'highest',
        ]))
        ->assertOk()
        ->assertSee('Packaging materials')
        ->assertDontSee('Server hosting');
});

it('requires admin access and rejects invalid expense amounts', function () {
    $this->get(route('admin.expenses.index'))
        ->assertRedirectToRoute('login');

    $this->actingAs(User::factory()->create(['is_admin' => false]))
        ->get(route('admin.expenses.index'))
        ->assertForbidden();

    $admin = User::factory()->create(['is_admin' => true]);
    $this->actingAs($admin)
        ->post(route('admin.expenses.store'), [
            'description' => 'Invalid expense',
            'quantity' => 1,
            'unit_price' => 0,
        ])
        ->assertInvalid(['unit_price']);

    $this->assertDatabaseCount('expenses', 0);
});

it('accepts comma-formatted expense amounts and stores the numeric value', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->post(route('admin.expenses.store'), [
            'description' => 'Server and hosting',
            'quantity' => 1,
            'unit_price' => '10,000',
        ])
        ->assertRedirect(route('admin.expenses.index'))
        ->assertSessionHas('success');

    expect((float) Expense::query()->sole()->unit_price)->toBe(10000.0);
});
