<?php

use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('redirects guests away from blog post management', function () {
    $this->get(route('admin.blog-posts.index'))
        ->assertRedirectToRoute('login');

    $this->post(route('admin.blog-posts.store'))
        ->assertRedirectToRoute('login');
});

it('forbids non-admins from managing blog posts', function () {
    $this->actingAs(User::factory()->create(['is_admin' => false]));

    $this->get(route('admin.blog-posts.index'))->assertForbidden();
    $this->post(route('admin.blog-posts.store'))->assertForbidden();

    expect(BlogPost::query()->count())->toBe(0);
});

it('provides formatting and backlink tools for all three languages', function () {
    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->get(route('admin.blog-posts.create'))
        ->assertSee('id="blog-link-label"', false)
        ->assertSee('id="blog-link-url"', false)
        ->assertSee('id="insert-blog-link"', false)
        ->assertSee('id="blog-format-toolbar"', false)
        ->assertSee('id="blog-post-form"', false)
        ->assertSee('data-editor-command="bold"', false)
        ->assertSee('data-editor-block="h1"', false)
        ->assertSee('data-editor-block="p"', false)
        ->assertSee('id="blog-font-size"', false)
        ->assertSee('id="apply-blog-font-size"', false)
        ->assertSee('style="font-size: 2rem; line-height: 1.2; font-weight: 700;"', false)
        ->assertSee('data-editor-list="circle"', false)
        ->assertSee('data-editor-list="decimal"', false)
        ->assertSee('data-editor-list="lower-alpha"', false)
        ->assertSee('data-editor-list="upper-alpha"', false)
        ->assertSee('contenteditable="true"', false)
        ->assertSee('name="translations[id][title]"', false)
        ->assertSee('name="translations[en][title]"', false)
        ->assertSee('name="translations[ms][title]"', false)
        ->assertSee('no translation service is used');
});

it('creates and updates the three manual language versions with a shared cover image', function () {
    Storage::fake('public');

    $admin = User::factory()->create(['is_admin' => true]);
    $this->actingAs($admin);

    $this->post(route('admin.blog-posts.store'), [
        'translations' => [
            'id' => [
                'title' => 'Panduan akun game',
                'excerpt' => 'Cara memeriksa akun sebelum membeli.',
                'body' => "## Periksa detail akun\n\nTinjau informasi akun dengan cermat.",
                'seo_title' => 'Panduan akun game Indonesia',
                'meta_description' => 'Periksa detail akun game sebelum membeli.',
            ],
            'en' => [
                'title' => 'A guide to game accounts',
                'excerpt' => 'Learn what to check before buying a game account.',
                'body' => "## Check account details\n\nReview the account information carefully. [Meoxstore](https://meoxstore.com/)\n\n{size:32}Larger text{/size}",
                'seo_title' => 'Game account buying guide',
                'meta_description' => 'Check a game account carefully before buying.',
            ],
            'ms' => [
                'title' => 'Panduan akaun permainan',
                'excerpt' => 'Perkara yang perlu diperiksa sebelum membeli akaun.',
                'body' => "## Semak butiran akaun\n\nPeriksa maklumat akaun dengan teliti.",
                'seo_title' => 'Panduan membeli akaun permainan',
                'meta_description' => 'Semak akaun permainan sebelum membuat pembelian.',
            ],
        ],
        'status' => 'published',
        'cover_image' => UploadedFile::fake()->createWithContent(
            'cover.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/lscAAAAASUVORK5CYII='),
        ),
    ])->assertRedirectToRoute('admin.blog-posts.index');

    $blogPost = BlogPost::query()->where('title', 'Panduan akun game')->firstOrFail();
    expect($blogPost->slug)->toBe('panduan-akun-game')
        ->and($blogPost->status)->toBe('published')
        ->and($blogPost->published_at)->not->toBeNull();
    $translations = $blogPost->translations()->orderBy('locale')->get();
    expect($translations->pluck('locale')->all())->toBe(['en', 'id', 'ms'])
        ->and($translations->pluck('status')->unique()->all())->toBe(['published'])
        ->and($translations->pluck('source_locale')->unique()->all())->toBe(['id'])
        ->and($translations->firstWhere('locale', 'en')->body)->toBe("## Check account details\n\nReview the account information carefully. [Meoxstore](https://meoxstore.com/)\n\n{size:32}Larger text{/size}")
        ->and($translations->firstWhere('locale', 'ms')->seo_title)->toBe('Panduan membeli akaun permainan');
    Storage::disk('public')->assertExists($blogPost->cover_image);

    $editResponse = $this->get(route('admin.blog-posts.edit', $blogPost))
        ->assertSee('value="Panduan akun game"', false)
        ->assertSee('value="A guide to game accounts"', false)
        ->assertSee('value="Panduan akaun permainan"', false)
        ->assertSee('<h2>Check account details</h2>', false)
        ->assertSee('<a href="https://meoxstore.com/" style="color: #0d6efd" title="https://meoxstore.com/">Meoxstore</a>', false)
        ->assertSee('<span style="font-size: 32px">Larger text</span>', false)
        ->assertSee('id="body-editor-en"', false)
        ->assertSee('id="body-en" name="translations[en][body]" data-blog-body data-locale="en" rows="12" maxlength="100000" hidden', false);

    $editHtml = $editResponse->getContent();
    $englishEditorStart = strpos($editHtml, 'id="body-editor-en"');
    expect($englishEditorStart)->toBeInt();
    $englishEditorEnd = strpos($editHtml, '</div>', $englishEditorStart);
    expect($englishEditorEnd)->toBeInt()
        ->and(substr($editHtml, $englishEditorStart, $englishEditorEnd - $englishEditorStart))->not->toContain('{size:32}');

    $this->post(route('admin.blog-posts.store'), [
        'translations' => [
            'id' => ['title' => 'Panduan akun game', 'excerpt' => 'Ringkasan kedua.', 'body' => 'Artikel kedua.', 'seo_title' => '', 'meta_description' => ''],
            'en' => ['title' => 'A second game account guide', 'excerpt' => 'A second summary.', 'body' => 'A second article.', 'seo_title' => '', 'meta_description' => ''],
            'ms' => ['title' => 'Panduan akaun kedua', 'excerpt' => 'Ringkasan kedua.', 'body' => 'Artikel kedua.', 'seo_title' => '', 'meta_description' => ''],
        ],
        'status' => 'draft',
    ])->assertRedirectToRoute('admin.blog-posts.index');

    $duplicatePost = BlogPost::query()
        ->where('title', 'Panduan akun game')
        ->where('id', '!=', $blogPost->id)
        ->firstOrFail();
    expect($duplicatePost->slug)->toBe('panduan-akun-game-2');

    $this->put(route('admin.blog-posts.update', $blogPost), [
        'slug' => 'panduan-akun-game-aman',
        'translations' => [
            'id' => [
                'title' => 'Panduan akun game yang aman',
                'excerpt' => 'Panduan terbaru untuk pembeli.',
                'body' => 'Periksa detail akun sebelum membeli.',
                'seo_title' => 'Panduan aman Indonesia',
                'meta_description' => 'Panduan terbaru untuk pembeli akun.',
            ],
            'en' => [
                'title' => 'A safer guide to game accounts',
                'excerpt' => 'Updated buying guidance.',
                'body' => 'Review the account details before buying.',
                'seo_title' => 'A safer game account guide',
                'meta_description' => 'Updated guidance for game account buyers.',
            ],
            'ms' => [
                'title' => 'Panduan akaun permainan yang lebih selamat',
                'excerpt' => 'Panduan pembelian yang dikemas kini.',
                'body' => 'Semak butiran akaun sebelum membeli.',
                'seo_title' => 'Panduan akaun lebih selamat',
                'meta_description' => 'Panduan terkini untuk pembeli akaun.',
            ],
        ],
        'status' => 'draft',
    ])->assertRedirectToRoute('admin.blog-posts.index');

    expect($blogPost->fresh()->slug)->toBe('panduan-akun-game-aman')
        ->and($blogPost->fresh()->status)->toBe('draft')
        ->and($blogPost->fresh()->published_at)->toBeNull();
    expect($blogPost->translations()->pluck('status')->unique()->all())->toBe(['draft'])
        ->and($blogPost->translations()->where('locale', 'en')->value('title'))->toBe('A safer guide to game accounts')
        ->and($blogPost->translations()->where('locale', 'ms')->value('title'))->toBe('Panduan akaun permainan yang lebih selamat')
        ->and($blogPost->translations()->where('locale', 'en')->value('seo_title'))->toBe('A safer game account guide');
    Storage::disk('public')->assertExists($blogPost->cover_image);
});

it('rejects duplicate slugs and invalid cover images without creating a post', function () {
    $this->actingAs(User::factory()->create(['is_admin' => true]));
    BlogPost::factory()->create(['slug' => 'account-guide']);

    $this->post(route('admin.blog-posts.store'), [
        'translations' => [
            'id' => ['title' => 'Another account guide', 'excerpt' => 'A short excerpt.', 'body' => 'Some article content.', 'seo_title' => '', 'meta_description' => ''],
            'en' => ['title' => 'Another account guide', 'excerpt' => 'A short excerpt.', 'body' => 'Some article content.', 'seo_title' => '', 'meta_description' => ''],
            'ms' => ['title' => 'Panduan akaun lain', 'excerpt' => 'Ringkasan pendek.', 'body' => 'Kandungan artikel.', 'seo_title' => '', 'meta_description' => ''],
        ],
        'slug' => 'account-guide',
        'status' => 'draft',
        'cover_image' => UploadedFile::fake()->create('cover.pdf', 20, 'application/pdf'),
    ])->assertInvalid(['slug', 'cover_image']);

    expect(BlogPost::query()->count())->toBe(1);
});

it('syncs multiple categories when a blog post is created and updated', function () {
    $this->actingAs(User::factory()->create(['is_admin' => true]));
    $firstCategory = BlogCategory::factory()->create();
    $secondCategory = BlogCategory::factory()->create();

    $makeTranslations = static fn (string $title): array => [
        'id' => ['title' => $title, 'excerpt' => 'Ringkasan artikel.', 'body' => 'Isi artikel.', 'seo_title' => '', 'meta_description' => ''],
        'en' => ['title' => 'A categorized article', 'excerpt' => 'A short article summary.', 'body' => 'Article body.', 'seo_title' => '', 'meta_description' => ''],
        'ms' => ['title' => 'Artikel berkategori', 'excerpt' => 'Ringkasan artikel pendek.', 'body' => 'Isi artikel.', 'seo_title' => '', 'meta_description' => ''],
    ];

    $this->post(route('admin.blog-posts.store'), [
        'translations' => $makeTranslations('Artikel berkategori'),
        'status' => 'draft',
        'categories' => [$firstCategory->id, $secondCategory->id],
    ])->assertRedirectToRoute('admin.blog-posts.index');

    $blogPost = BlogPost::query()->where('title', 'Artikel berkategori')->firstOrFail();
    expect(collect($blogPost->categories->modelKeys())->sort()->values()->all())
        ->toBe([$firstCategory->id, $secondCategory->id]);

    $this->put(route('admin.blog-posts.update', $blogPost), [
        'translations' => $makeTranslations('Artikel berkategori'),
        'status' => 'draft',
        'categories' => [$secondCategory->id],
    ])->assertRedirectToRoute('admin.blog-posts.index');

    expect($blogPost->fresh()->categories->modelKeys())->toBe([$secondCategory->id]);
});

it('does not save any language version when a manual translation is missing', function () {
    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->from(route('admin.blog-posts.create'))
        ->post(route('admin.blog-posts.store'), [
            'translations' => [
                'id' => ['title' => 'Panduan akun game', 'excerpt' => 'Ringkasan artikel.', 'body' => 'Isi artikel.', 'seo_title' => '', 'meta_description' => ''],
                'en' => ['title' => 'A game account guide', 'excerpt' => 'A short summary.', 'seo_title' => '', 'meta_description' => ''],
                'ms' => ['title' => 'Panduan akaun permainan', 'excerpt' => 'Ringkasan pendek.', 'body' => 'Kandungan artikel.', 'seo_title' => '', 'meta_description' => ''],
            ],
            'status' => 'published',
        ])
        ->assertRedirect(route('admin.blog-posts.create'))
        ->assertSessionHasErrors('translations.en.body');

    expect(BlogPost::query()->count())->toBe(0);
});

it('deletes blog posts and their cover images', function () {
    Storage::fake('public');
    $coverImage = 'blog-covers/account-guide.png';
    Storage::disk('public')->put($coverImage, 'image content');
    $blogPost = BlogPost::factory()->create(['cover_image' => $coverImage]);

    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->delete(route('admin.blog-posts.destroy', $blogPost))
        ->assertRedirectToRoute('admin.blog-posts.index');

    $this->assertDatabaseMissing('blog_posts', ['id' => $blogPost->id]);
    Storage::disk('public')->assertMissing($coverImage);
});
