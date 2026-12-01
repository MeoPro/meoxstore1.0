<?php

use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function blogTranslation(string $title, string $excerpt, string $body, string $slug = ''): array
{
    return [
        'title' => $title,
        'slug' => $slug,
        'excerpt' => $excerpt,
        'body' => $body,
        'seo_title' => $title.' | Meoxstore',
        'meta_description' => $excerpt,
        'focus_keyword' => null,
    ];
}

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

it('uses a concise All option in the blog post status filter', function () {
    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->get(route('admin.blog-posts.index'))
        ->assertOk()
        ->assertSee('<option value="">All</option>', false)
        ->assertDontSee('All statuses');
});

it('provides three independent rich text and SEO editors', function () {
    $response = $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->get(route('admin.blog-posts.create'))
        ->assertOk();

    $html = $response->getContent();
    $requiredFragments = [
        'id="blog-post-form"',
        'data-article-image-upload-url="',
        'name="translations[id][title]"',
        'name="translations[en][title]"',
        'name="translations[ms][title]"',
        'data-blog-editor',
        'data-blog-toolbar="id"',
        'data-blog-toolbar="en"',
        'data-blog-toolbar="ms"',
        'class="ql-bold"',
        'class="ql-underline"',
        'class="ql-strike"',
        'class="ql-align"',
        'class="ql-header"',
        'class="ql-size"',
        'value="alpha"',
        'class="ql-indent"',
        'class="ql-link"',
        'class="ql-image"',
        'class="ql-blockquote"',
        'class="ql-undo"',
        'class="ql-redo"',
        'class="ql-clean"',
        'data-seo-title-count="id"',
        'data-meta-description-count="en"',
        'data-search-preview="ms"',
        'Create article group',
    ];
    $missingFragments = array_filter(
        $requiredFragments,
        fn (string $fragment): bool => ! str_contains($html, $fragment),
    );

    expect($missingFragments)->toBe([])
        ->and($html)->not->toContain('name="published_at"');
});

it('uploads valid pasted article images for admins and returns a public URL', function () {
    Storage::fake('public');
    $image = UploadedFile::fake()->createWithContent(
        'pasted-image.png',
        base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/lscAAAAASUVORK5CYII='),
    );

    $response = $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->withHeader('Accept', 'application/json')
        ->post(route('admin.blog-posts.article-images.store'), ['image' => $image])
        ->assertCreated();

    $imagePaths = Storage::disk('public')->allFiles('blog-article-images');
    expect($imagePaths)->toHaveCount(1);
    Storage::disk('public')->assertExists($imagePaths[0]);
    expect($response->json('url'))->toBe(url(Storage::disk('public')->url($imagePaths[0])));
});

it('rejects invalid pasted article images without storing a file', function () {
    Storage::fake('public');
    $invalidImage = UploadedFile::fake()->create('pasted-image.pdf', 20, 'application/pdf');

    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->withHeader('Accept', 'application/json')
        ->post(route('admin.blog-posts.article-images.store'), ['image' => $invalidImage])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('image');

    expect(Storage::disk('public')->allFiles('blog-article-images'))->toBe([]);
});

it('keeps pasted article image uploads behind admin authorization', function () {
    $this->post(route('admin.blog-posts.article-images.store'))
        ->assertRedirectToRoute('login');

    $this->actingAs(User::factory()->create(['is_admin' => false]))
        ->postJson(route('admin.blog-posts.article-images.store'))
        ->assertForbidden();
});

it('creates one linked article per provided language with separate slugs and immediate publication', function () {
    Storage::fake('public');
    $this->actingAs(User::factory()->create(['is_admin' => true]));

    $publishTime = now()->startOfSecond();
    $this->travelTo($publishTime);
    $translations = [
        'id' => blogTranslation('Panduan akun game', 'Periksa akun sebelum membeli.', '<h1>Panduan Indonesia</h1><p>Isi <strong>penting</strong>.</p>'),
        'en' => blogTranslation('Game account guide', 'Check an account before buying.', '<h1>English guide</h1><p>Review the account details.</p>'),
        'ms' => blogTranslation('Panduan akaun game', 'Semak akaun sebelum membeli.', '<h1>Panduan Malaysia</h1><p>Semak butiran akaun.</p>'),
    ];
    $translations['id']['focus_keyword'] = 'akun game';
    $cover = UploadedFile::fake()->createWithContent(
        'cover.png',
        base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/lscAAAAASUVORK5CYII='),
    );

    $this->post(route('admin.blog-posts.store'), [
        'translations' => $translations,
        'status' => 'published',
        'cover_image' => $cover,
    ])->assertRedirectToRoute('admin.blog-posts.index');

    $posts = BlogPost::query()->orderBy('locale')->get()->keyBy('locale');
    $groupIds = $posts->pluck('translation_group_id')->unique();

    expect($posts)->toHaveCount(3)
        ->and($groupIds)->toHaveCount(1)
        ->and($posts->get('id')->slug)->toBe('panduan-akun-game-id')
        ->and($posts->get('en')->slug)->toBe('game-account-guide-en')
        ->and($posts->get('ms')->slug)->toBe('panduan-akaun-game-ms')
        ->and($posts->get('id')->source_locale)->toBe('id')
        ->and($posts->get('id')->focus_keyword)->toBe('akun game')
        ->and($posts->every(fn (BlogPost $post): bool => $post->status === 'published'))
        ->and($posts->every(fn (BlogPost $post): bool => $post->published_at->toDateTimeString() === $publishTime->toDateTimeString()))
        ->and($posts->get('id')->cover_image)->not->toBeNull();

    Storage::disk('public')->assertExists($posts->get('id')->cover_image);

    foreach ([
        'id' => ['title' => 'Panduan akun game', 'body' => '<h1>Panduan Indonesia</h1>'],
        'en' => ['title' => 'Game account guide', 'body' => '<h1>English guide</h1>'],
        'ms' => ['title' => 'Panduan akaun game', 'body' => '<h1>Panduan Malaysia</h1>'],
    ] as $locale => $expected) {
        $this->get(route('blog.show', ['locale' => $locale, 'blogPost' => $posts->get($locale)->slug]))
            ->assertOk()
            ->assertSee($expected['title'])
            ->assertSee($expected['body'], false);
    }

    $index = $this->get(route('admin.blog-posts.index'))
        ->assertOk()
        ->assertSee('Bahasa Indonesia')
        ->assertSee('English')
        ->assertSee('Bahasa Malaysia')
        ->getContent();

    expect(substr_count($index, '<tr>'))->toBe(2);

    $this->get(route('admin.blog-posts.edit', $posts->get('id')))
        ->assertOk()
        ->assertSee('value="Game account guide"', false)
        ->assertSee('<h1>English guide</h1>', false)
        ->assertSee('value="game-account-guide-en"', false)
        ->assertSee('name="translations[ms][body]"', false);
});

it('updates one language slug without changing the others or creating duplicate rows', function () {
    $this->actingAs(User::factory()->create(['is_admin' => true]));
    $translationGroupId = 'slug-independence-group';
    $posts = collect([
        'id' => BlogPost::factory()->create([
            'translation_group_id' => $translationGroupId,
            'source_locale' => 'id',
            'locale' => 'id',
            'slug' => 'game-guide-id',
            'title' => 'Panduan game',
        ]),
        'en' => BlogPost::factory()->create([
            'translation_group_id' => $translationGroupId,
            'source_locale' => 'id',
            'locale' => 'en',
            'slug' => 'game-guide-en',
            'title' => 'Game guide',
        ]),
        'ms' => BlogPost::factory()->create([
            'translation_group_id' => $translationGroupId,
            'source_locale' => 'id',
            'locale' => 'ms',
            'slug' => 'game-guide-ms',
            'title' => 'Panduan permainan',
        ]),
    ]);

    $payloadForGroup = function () use ($posts): array {
        $translations = [];

        foreach ($posts as $locale => $post) {
            $post = $post->fresh();
            $translations[$locale] = [
                'title' => $post->title,
                'slug' => $post->slug,
                'excerpt' => $post->excerpt,
                'body' => $post->body,
                'seo_title' => $post->seo_title,
                'meta_description' => $post->meta_description,
                'focus_keyword' => $post->focus_keyword,
            ];
        }

        return ['translations' => $translations, 'status' => 'draft'];
    };

    $idUpdate = $payloadForGroup();
    $idUpdate['translations']['id']['slug'] = 'panduan-game-aman';
    $this->put(route('admin.blog-posts.update', $posts->get('id')), $idUpdate)
        ->assertRedirectToRoute('admin.blog-posts.index');

    expect($posts->get('id')->fresh()->slug)->toBe('panduan-game-aman')
        ->and($posts->get('en')->fresh()->slug)->toBe('game-guide-en')
        ->and($posts->get('ms')->fresh()->slug)->toBe('game-guide-ms')
        ->and(BlogPost::query()->count())->toBe(3);

    $enUpdate = $payloadForGroup();
    $enUpdate['translations']['en']['slug'] = 'safer-game-guide';
    $this->put(route('admin.blog-posts.update', $posts->get('id')), $enUpdate)
        ->assertRedirectToRoute('admin.blog-posts.index');

    expect($posts->get('id')->fresh()->slug)->toBe('panduan-game-aman')
        ->and($posts->get('en')->fresh()->slug)->toBe('safer-game-guide')
        ->and($posts->get('ms')->fresh()->slug)->toBe('game-guide-ms')
        ->and(BlogPost::query()->count())->toBe(3);
});

it('stores and reloads sanitized rich text HTML and per-language SEO fields', function () {
    $this->actingAs(User::factory()->create(['is_admin' => true]));
    $pastedHtml = '<h1>Heading utama</h1><p>Paragraf pertama.</p><p><strong>Teks tebal</strong> <em>teks miring</em> <u>garis bawah</u> <s>coret</s> <a href="https://example.com/guide">tautan aman</a></p><ol><li data-list="ordered">Nomor pertama</li></ol><ul><li data-list="bullet">Butir pertama</li></ul><p><a href="javascript:alert(1)">tautan tidak aman</a><script>alert(1)</script><img src="https://example.com/article.jpg" onerror="alert(1)"></p>';

    $this->post(route('admin.blog-posts.store'), [
        'translations' => [
            'id' => blogTranslation('Artikel rich text', 'Ringkasan Indonesia.', $pastedHtml),
        ],
        'status' => 'draft',
    ])->assertRedirectToRoute('admin.blog-posts.index');

    $blogPost = BlogPost::query()->firstOrFail();
    expect($blogPost->body)
        ->toContain('<h1>Heading utama</h1>')
        ->toContain('<p>Paragraf pertama.</p>')
        ->toContain('<strong>Teks tebal</strong>')
        ->toContain('<em>teks miring</em>')
        ->toContain('<u>garis bawah</u>')
        ->toContain('<s>coret</s>')
        ->toContain('href="https://example.com/guide"')
        ->toContain('data-list="ordered"')
        ->toContain('data-list="bullet"')
        ->toContain('<img src="https://example.com/article.jpg"')
        ->not->toContain('<script')
        ->not->toContain('javascript:')
        ->not->toContain('onerror=');

    $this->get(route('admin.blog-posts.edit', $blogPost))
        ->assertOk()
        ->assertSee('<h1>Heading utama</h1>', false)
        ->assertSee('data-list="ordered"', false)
        ->assertSee('name="translations[id][body]"', false)
        ->assertSee('value="Artikel rich text | Meoxstore"', false);
});

it('rejects article content that becomes empty after HTML sanitization', function () {
    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->from(route('admin.blog-posts.create'))
        ->post(route('admin.blog-posts.store'), [
            'translations' => [
                'en' => blogTranslation('Guide', 'Summary.', '<script>alert(1)</script>'),
            ],
            'status' => 'draft',
        ])
        ->assertRedirect(route('admin.blog-posts.create'))
        ->assertSessionHasErrors('translations.en.body');

    expect(BlogPost::query()->count())->toBe(0);
});

it('rejects duplicate slugs and invalid cover images without creating a group', function () {
    $this->actingAs(User::factory()->create(['is_admin' => true]));
    BlogPost::factory()->create(['slug' => 'account-guide']);

    $this->post(route('admin.blog-posts.store'), [
        'translations' => [
            'id' => blogTranslation('Panduan akaun', 'Ringkasan pendek.', 'Isi artikel.', 'account-guide'),
        ],
        'status' => 'draft',
        'cover_image' => UploadedFile::fake()->create('cover.pdf', 20, 'application/pdf'),
    ])->assertInvalid(['translations.id.slug', 'cover_image']);

    expect(BlogPost::query()->count())->toBe(1);
});

it('rejects the same custom slug entered for multiple languages', function () {
    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->from(route('admin.blog-posts.create'))
        ->post(route('admin.blog-posts.store'), [
            'translations' => [
                'id' => blogTranslation('Panduan akun', 'Ringkasan Indonesia.', 'Isi Indonesia.', 'shared-guide'),
                'en' => blogTranslation('Account guide', 'English summary.', 'English content.', 'shared-guide'),
            ],
            'status' => 'draft',
        ])
        ->assertRedirect(route('admin.blog-posts.create'))
        ->assertSessionHasErrors('translations');

    expect(BlogPost::query()->count())->toBe(0);
});

it('syncs categories across every article version when a group is updated', function () {
    $this->actingAs(User::factory()->create(['is_admin' => true]));
    $firstCategory = BlogCategory::factory()->create();
    $secondCategory = BlogCategory::factory()->create();
    $translations = [
        'id' => blogTranslation('Artikel berkategori', 'Ringkasan Indonesia.', 'Isi Indonesia.'),
        'en' => blogTranslation('Categorized article', 'English summary.', 'English content.'),
    ];

    $this->post(route('admin.blog-posts.store'), [
        'translations' => $translations,
        'status' => 'draft',
        'categories' => [$firstCategory->id, $secondCategory->id],
    ])->assertRedirectToRoute('admin.blog-posts.index');

    $posts = BlogPost::query()->get();
    expect($posts)->toHaveCount(2);
    foreach ($posts as $post) {
        expect(collect($post->categories->modelKeys())->sort()->values()->all())
            ->toBe([$firstCategory->id, $secondCategory->id]);
    }

    $translations['en']['title'] = 'Categorized article updated';
    $this->put(route('admin.blog-posts.update', $posts->first()), [
        'translations' => $translations,
        'status' => 'draft',
        'categories' => [$secondCategory->id],
    ])->assertRedirectToRoute('admin.blog-posts.index');

    foreach ($posts as $post) {
        expect($post->fresh()->categories->modelKeys())->toBe([$secondCategory->id]);
    }
});

it('allows a group to contain only the languages that have been written', function () {
    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->from(route('admin.blog-posts.create'))
        ->post(route('admin.blog-posts.store'), [
            'translations' => [
                'ms' => blogTranslation('Panduan akaun permainan', 'Ringkasan ringkas.', 'Kandungan artikel.'),
            ],
            'status' => 'draft',
        ])
        ->assertRedirectToRoute('admin.blog-posts.index');

    expect(BlogPost::query()->count())->toBe(1)
        ->and(BlogPost::query()->firstOrFail()->locale)->toBe('ms')
        ->and(BlogPost::query()->firstOrFail()->source_locale)->toBe('ms');
});

it('rejects scheduled publication dates', function () {
    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->from(route('admin.blog-posts.create'))
        ->post(route('admin.blog-posts.store'), [
            'translations' => [
                'id' => blogTranslation('Artikel terjadwal', 'Ringkasan.', 'Isi artikel.'),
            ],
            'status' => 'published',
            'published_at' => now()->addDay(),
        ])
        ->assertRedirect(route('admin.blog-posts.create'))
        ->assertInvalid(['published_at' => 'The published at field is prohibited.']);

    expect(BlogPost::query()->count())->toBe(0);
});

it('rejects unsupported translation languages', function () {
    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->from(route('admin.blog-posts.create'))
        ->post(route('admin.blog-posts.store'), [
            'translations' => [
                'xx' => blogTranslation('An article', 'A summary.', 'Article body.'),
            ],
            'status' => 'draft',
        ])
        ->assertRedirect(route('admin.blog-posts.create'))
        ->assertSessionHasErrors('translations');

    expect(BlogPost::query()->count())->toBe(0);
});

it('deletes the complete article group and removes an unused shared cover image', function () {
    Storage::fake('public');
    $coverImage = 'blog-covers/account-guide.png';
    Storage::disk('public')->put($coverImage, 'image content');
    $translationGroupId = 'legacy-language-group';
    $indonesianPost = BlogPost::factory()->create([
        'cover_image' => $coverImage,
        'translation_group_id' => $translationGroupId,
    ]);
    $englishPost = BlogPost::factory()->create([
        'cover_image' => $coverImage,
        'translation_group_id' => $translationGroupId,
        'locale' => 'en',
        'source_locale' => 'id',
    ]);

    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->delete(route('admin.blog-posts.destroy', $indonesianPost))
        ->assertRedirectToRoute('admin.blog-posts.index');

    $this->assertDatabaseMissing('blog_posts', ['id' => $indonesianPost->id]);
    $this->assertDatabaseMissing('blog_posts', ['id' => $englishPost->id]);
    Storage::disk('public')->assertMissing($coverImage);
});
