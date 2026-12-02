<?php

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('renders AJAX filter targets for filtered admin lists', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    Product::factory()->create();
    $this->actingAs($admin);

    $pages = [
        ['url' => route('admin.products.index'), 'target' => 'products'],
        ['url' => route('admin.blog-posts.index'), 'target' => 'blog-posts'],
        ['url' => route('admin.blog-categories.index'), 'target' => 'blog-categories'],
        ['url' => route('admin.game-categories.index'), 'target' => 'categories'],
        ['url' => route('admin.item-categories.index'), 'target' => 'categories'],
        ['url' => route('admin.leaderboard.index'), 'target' => 'leaderboard'],
        ['url' => route('admin.users.index'), 'target' => 'users'],
        ['url' => route('admin.cashier.index'), 'target' => 'cashier-products'],
    ];

    foreach ($pages as $page) {
        $this->get($page['url'])
            ->assertSee('data-admin-ajax-filter="'.$page['target'].'"', false)
            ->assertSee('data-admin-ajax-results="'.$page['target'].'"', false);
    }

    $this->get(route('admin.leaderboard.index', ['mode' => 'all_time']))
        ->assertSee('data-admin-ajax-results="leaderboard"', false)
        ->assertDontSee('Monthly reward configuration');
});
