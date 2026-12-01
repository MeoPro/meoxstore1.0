<?php

use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('allows administrators to save global product SEO templates', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->get(route('admin.seo-settings.index'))
        ->assertOk()
        ->assertSee('{product_name}')
        ->assertSee('name="seo_templates[product_title]"', false);

    $this->actingAs($admin)
        ->put(route('admin.seo-settings.update'), [
            'seo_templates' => [
                'product_title' => '{game_name} {product_name} {year}',
                'product_description' => 'Find {product_name} in {game_name}.',
            ],
        ])
        ->assertRedirectToRoute('admin.seo-settings.index');

    expect(StoreSetting::current()->seoTemplates())->toBe([
        'product_title' => '{game_name} {product_name} {year}',
        'product_description' => 'Find {product_name} in {game_name}.',
    ]);
});

it('rejects unknown placeholders and prevents non-admin access to SEO settings', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $initialTemplates = StoreSetting::current()->seoTemplates();

    $this->put(route('admin.seo-settings.update'), [
        'seo_templates' => [
            'product_title' => '{unknown} {product_name}',
            'product_description' => 'Find {product_name}.',
        ],
    ])->assertRedirectToRoute('login');

    $this->actingAs($admin)
        ->put(route('admin.seo-settings.update'), [
            'seo_templates' => [
                'product_title' => '{unknown} {product_name}',
                'product_description' => 'Find {product_name}.',
            ],
        ])
        ->assertSessionHasErrors(['seo_templates.product_title']);

    expect(StoreSetting::current()->seoTemplates())->toBe($initialTemplates);

    $this->actingAs(User::factory()->create(['is_admin' => false]))
        ->get(route('admin.seo-settings.index'))
        ->assertForbidden();
});
