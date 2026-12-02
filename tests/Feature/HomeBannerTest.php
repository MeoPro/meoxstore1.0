<?php

use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('replaces the legacy homepage banner placeholder with descriptive alternative text', function () {
    StoreSetting::current()->update([
        'home_banners' => [[
            'id' => 'legacy-assassin-creed',
            'desktop_image' => 'asset:images/banner-image.jpg',
            'mobile_image' => null,
            'alt' => 'Assassin Creed artwork',
        ]],
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('alt="Banner promosi game Meoxstore"', false)
        ->assertDontSee('alt="Assassin Creed artwork"', false);
});

it('restricts homepage banner management to administrators and shows design sizes', function () {
    $this->get(route('admin.home-banners.index'))
        ->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create(['is_admin' => false]))
        ->get(route('admin.home-banners.index'))
        ->assertForbidden();

    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->get(route('admin.home-banners.index'))
        ->assertOk()
        ->assertSee('Homepage Banners')
        ->assertSee('900 x 1350 px')
        ->assertSee('23.81 x 35.72 cm')
        ->assertSee('1200 x 480 px')
        ->assertSee('31.75 x 12.70 cm')
        ->assertSee('Add banner');
});

it('saves paired desktop and mobile images and displays them in the homepage carousel', function () {
    Storage::fake('public');
    $admin = User::factory()->create(['is_admin' => true]);
    $pngContent = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/lscAAAAASUVORK5CYII=');
    $desktopImage = UploadedFile::fake()->createWithContent('desktop.png', $pngContent);
    $mobileImage = UploadedFile::fake()->createWithContent('mobile.png', $pngContent);

    $this->actingAs($admin)
        ->put(route('admin.home-banners.update'), [
            'banners' => [
                [
                    'id' => 'legacy-assassin-creed',
                    'alt' => 'Assassin Creed artwork',
                    'desktop_image' => null,
                    'mobile_image' => null,
                ],
                [
                    'id' => '',
                    'alt' => 'New Meoxstore promotion',
                    'desktop_image' => $desktopImage,
                    'mobile_image' => $mobileImage,
                ],
            ],
        ])
        ->assertRedirectToRoute('admin.home-banners.index');

    $banners = StoreSetting::current()->homeBanners();
    expect($banners)->toHaveCount(2)
        ->and($banners[1]['alt'])->toBe('New Meoxstore promotion');
    Storage::disk('public')->assertExists($banners[1]['desktop_image']);
    Storage::disk('public')->assertExists($banners[1]['mobile_image']);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('data-home-banner-carousel', false)
        ->assertSee('data-home-banner-slide', false)
        ->assertSee(Storage::disk('public')->url($banners[1]['desktop_image']), false)
        ->assertSee('<source media="(max-width: 767.98px)" srcset="'.Storage::disk('public')->url($banners[1]['mobile_image']).'">', false)
        ->assertSee('alt="New Meoxstore promotion"', false)
        ->assertSee('data-home-banner-next', false);
});

it('replaces banner artwork and removes mobile artwork when requested', function () {
    Storage::fake('public');
    $admin = User::factory()->create(['is_admin' => true]);
    $pngContent = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/lscAAAAASUVORK5CYII=');

    $this->actingAs($admin)
        ->put(route('admin.home-banners.update'), [
            'banners' => [
                [
                    'id' => 'legacy-assassin-creed',
                    'alt' => 'Assassin Creed artwork',
                    'desktop_image' => null,
                ],
                [
                    'id' => '',
                    'alt' => 'First version',
                    'desktop_image' => UploadedFile::fake()->createWithContent('first.png', $pngContent),
                    'mobile_image' => UploadedFile::fake()->createWithContent('mobile.png', $pngContent),
                ],
            ],
        ])
        ->assertRedirectToRoute('admin.home-banners.index');

    $banners = StoreSetting::current()->homeBanners();
    $oldDesktopImage = $banners[1]['desktop_image'];
    $oldMobileImage = $banners[1]['mobile_image'];

    $this->put(route('admin.home-banners.update'), [
        'banners' => [
            [
                'id' => 'legacy-assassin-creed',
                'alt' => 'Assassin Creed artwork',
                'desktop_image' => null,
            ],
            [
                'id' => $banners[1]['id'],
                'alt' => 'Updated promotion',
                'desktop_image' => UploadedFile::fake()->createWithContent('updated.png', $pngContent),
                'remove_mobile_image' => '1',
            ],
        ],
    ])->assertRedirectToRoute('admin.home-banners.index');

    $updatedBanners = StoreSetting::current()->homeBanners();
    expect($updatedBanners[1]['mobile_image'])->toBeNull()
        ->and($updatedBanners[1]['desktop_image'])->not->toBe($oldDesktopImage);
    Storage::disk('public')->assertMissing($oldDesktopImage);
    Storage::disk('public')->assertMissing($oldMobileImage);
    Storage::disk('public')->assertExists($updatedBanners[1]['desktop_image']);
});

it('requires desktop artwork and rejects non-image mobile uploads', function () {
    Storage::fake('public');
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->put(route('admin.home-banners.update'), [
            'banners' => [
                [
                    'id' => '',
                    'alt' => 'Missing desktop image',
                ],
            ],
        ])
        ->assertSessionHasErrors(['banners.0.desktop_image']);

    $this->put(route('admin.home-banners.update'), [
        'banners' => [
            [
                'id' => 'legacy-assassin-creed',
                'alt' => 'Assassin Creed artwork',
                'mobile_image' => UploadedFile::fake()->create('banner.pdf', 20, 'application/pdf'),
            ],
        ],
    ])->assertInvalid(['banners.0.mobile_image']);

    Storage::disk('public')->assertDirectoryEmpty('home-banners');
});
