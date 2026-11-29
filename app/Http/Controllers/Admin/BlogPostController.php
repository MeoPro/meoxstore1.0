<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Services\BlogPostHtmlSanitizer;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BlogPostController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->query('search');
        $search = is_string($search) ? trim($search) : '';
        $status = $request->query('status');
        $status = is_string($status) && in_array($status, ['draft', 'published'], true) ? $status : '';

        $blogPosts = BlogPost::query()
            ->whereColumn('locale', 'source_locale')
            ->with('categories:id,name')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('title', 'like', '%'.$search.'%')
                        ->orWhere('slug', 'like', '%'.$search.'%');
                });
            })
            ->when($status !== '', fn (Builder $query) => $query->where('status', $status))
            ->latest('updated_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.blog-posts.index', compact('blogPosts', 'search', 'status'));
    }

    public function create(Request $request, BlogPostHtmlSanitizer $contentSanitizer): View
    {
        $languageVersions = $this->languageVersions();

        return view('admin.blog-posts.form', [
            'blogPost' => new BlogPost([
                'locale' => BlogPost::LOCALES[0],
                'source_locale' => BlogPost::LOCALES[0],
            ]),
            'languageVersions' => $languageVersions,
            'languageBodies' => $this->languageBodies($request, $languageVersions, $contentSanitizer),
            'categories' => BlogCategory::active()->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, BlogPostHtmlSanitizer $contentSanitizer): RedirectResponse
    {
        $validated = $this->validatedData($request);
        $translations = $this->sanitizeTranslations($validated['translations'], $contentSanitizer);
        $translationGroupId = (string) Str::uuid();
        $coverImage = $request->hasFile('cover_image')
            ? $request->file('cover_image')->store('blog-covers', 'public')
            : null;
        $sourceLocale = $validated['source_locale'];
        $sourceSlug = $this->sourceSlug($validated, $translations[$sourceLocale]['title']);

        DB::transaction(function () use ($validated, $translations, $translationGroupId, $coverImage, $sourceLocale, $sourceSlug): void {
            $sharedAttributes = $this->sharedAttributes($validated);

            foreach ($translations as $locale => $content) {
                $blogPost = new BlogPost([
                    ...$content,
                    ...$sharedAttributes,
                    'translation_group_id' => $translationGroupId,
                    'locale' => $locale,
                    'source_locale' => $sourceLocale,
                    'cover_image' => $coverImage,
                    'slug' => $locale === $sourceLocale
                        ? $sourceSlug
                        : $this->uniqueSlug($content['title'], $locale),
                ]);

                $blogPost->save();
                $blogPost->categories()->sync($validated['categories'] ?? []);
            }
        });

        return redirect()
            ->route('admin.blog-posts.index')
            ->with('success', 'Blog post created in Indonesian, Malay, and English.');
    }

    public function edit(Request $request, BlogPost $blogPost, BlogPostHtmlSanitizer $contentSanitizer): View
    {
        $this->ensureSourcePost($blogPost);
        $languageVersions = $this->languageVersions($blogPost);

        return view('admin.blog-posts.form', [
            'blogPost' => $blogPost->load('categories'),
            'languageVersions' => $languageVersions,
            'languageBodies' => $this->languageBodies($request, $languageVersions, $contentSanitizer),
            'categories' => BlogCategory::query()->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function update(
        Request $request,
        BlogPost $blogPost,
        BlogPostHtmlSanitizer $contentSanitizer,
    ): RedirectResponse
    {
        $this->ensureSourcePost($blogPost);
        $validated = $this->validatedData($request, $blogPost);
        $existingTranslations = $blogPost->translations()->get()->keyBy('locale');
        $translations = $this->sanitizeTranslations($validated['translations'], $contentSanitizer);

        $previousCoverImage = $blogPost->cover_image;
        $coverImage = $request->hasFile('cover_image')
            ? $request->file('cover_image')->store('blog-covers', 'public')
            : $previousCoverImage;
        $translationGroupId = $blogPost->translation_group_id;
        $translationIds = $existingTranslations->modelKeys();
        $sourceSlug = $this->sourceSlug(
            $validated,
            $translations[$blogPost->source_locale]['title'],
            $blogPost,
        );

        DB::transaction(function () use (
            $blogPost,
            $validated,
            $translations,
            $existingTranslations,
            $translationGroupId,
            $translationIds,
            $sourceSlug,
            $coverImage,
        ): void {
            $sharedAttributes = $this->sharedAttributes($validated);

            foreach ($translations as $locale => $content) {
                $translation = $existingTranslations->get($locale) ?? new BlogPost;
                $translation->fill([
                    ...$content,
                    ...$sharedAttributes,
                    'translation_group_id' => $translationGroupId,
                    'locale' => $locale,
                    'source_locale' => $blogPost->source_locale,
                    'cover_image' => $coverImage,
                    'slug' => $locale === $blogPost->source_locale
                        ? $sourceSlug
                        : $this->uniqueSlug($content['title'], $locale, $translationIds),
                ]);
                $translation->save();
                $translation->categories()->sync($validated['categories'] ?? []);
            }
        });

        if ($previousCoverImage !== null && $coverImage !== $previousCoverImage) {
            Storage::disk('public')->delete($previousCoverImage);
        }

        return redirect()
            ->route('admin.blog-posts.index')
            ->with('success', 'Blog post updated successfully.');
    }

    public function destroy(BlogPost $blogPost): RedirectResponse
    {
        $this->ensureSourcePost($blogPost);

        $coverImage = $blogPost->cover_image;
        BlogPost::query()
            ->where('translation_group_id', $blogPost->translation_group_id)
            ->delete();

        if ($coverImage !== null) {
            Storage::disk('public')->delete($coverImage);
        }

        return redirect()
            ->route('admin.blog-posts.index')
            ->with('success', 'Blog post deleted successfully.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedData(Request $request, ?BlogPost $blogPost = null): array
    {
        $request->merge(['source_locale' => $blogPost?->source_locale ?? BlogPost::LOCALES[0]]);

        $slug = $request->input('slug');

        if (is_string($slug)) {
            $request->merge([
                'slug' => filled($slug) ? Str::slug($slug) : null,
            ]);
        }

        $uniqueSlug = Rule::unique('blog_posts', 'slug');

        if ($blogPost !== null) {
            $uniqueSlug->ignore($blogPost->id);
        }

        return $request->validate([
            'translations' => ['required', 'array:'.implode(',', BlogPost::LOCALES)],
            ...$this->translationValidationRules(),
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash', $uniqueSlug],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'published_at' => ['nullable', 'date'],
            'categories' => ['sometimes', 'array'],
            'categories.*' => ['required', 'integer', 'distinct', Rule::exists('blog_categories', 'id')],
            'source_locale' => ['required', 'string', Rule::in([$blogPost?->source_locale ?? BlogPost::LOCALES[0]])],
        ]);
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function translationValidationRules(): array
    {
        $rules = [];

        foreach (BlogPost::LOCALES as $locale) {
            $rules["translations.{$locale}"] = [
                'required',
                'array:title,excerpt,body,seo_title,meta_description,focus_keyword',
            ];
            $rules["translations.{$locale}.title"] = ['required', 'string', 'max:255'];
            $rules["translations.{$locale}.excerpt"] = ['required', 'string', 'max:320'];
            $rules["translations.{$locale}.body"] = ['required', 'string', 'max:100000'];
            $rules["translations.{$locale}.seo_title"] = ['present', 'nullable', 'string', 'max:255'];
            $rules["translations.{$locale}.meta_description"] = ['present', 'nullable', 'string', 'max:320'];
            $rules["translations.{$locale}.focus_keyword"] = ['sometimes', 'nullable', 'string', 'max:255'];
        }

        return $rules;
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function sharedAttributes(array $validated): array
    {
        return [
            'status' => $validated['status'],
            'published_at' => $validated['status'] === 'published'
                ? ($validated['published_at'] ?? now())
                : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function sourceSlug(array $validated, string $sourceTitle, ?BlogPost $blogPost = null): string
    {
        $slug = $validated['slug'] ?? null;

        return blank($slug)
            ? ($blogPost?->slug ?? $this->uniqueSlug($sourceTitle))
            : $slug;
    }

    /**
     * @return array<string, BlogPost>
     */
    private function languageVersions(?BlogPost $sourcePost = null): array
    {
        $versions = $sourcePost?->translations()->get()->keyBy('locale') ?? collect();

        return collect(BlogPost::LOCALES)
            ->mapWithKeys(fn (string $locale): array => [
                $locale => $versions->get($locale) ?? new BlogPost([
                    'locale' => $locale,
                    'source_locale' => $sourcePost?->source_locale ?? BlogPost::LOCALES[0],
                ]),
            ])
            ->all();
    }

    /**
     * @param  array<string, BlogPost>  $languageVersions
     * @return array<string, string>
     */
    private function languageBodies(
        Request $request,
        array $languageVersions,
        BlogPostHtmlSanitizer $contentSanitizer,
    ): array {
        $languageBodies = [];

        foreach ($languageVersions as $locale => $languageVersion) {
            $body = $request->old("translations.{$locale}.body", $languageVersion->body ?? '');
            $languageBodies[$locale] = $contentSanitizer->forEditor(is_string($body) ? $body : '');
        }

        return $languageBodies;
    }

    /**
     * @param  array<string, array<string, string|null>>  $translations
     * @return array<string, array<string, string|null>>
     */
    private function sanitizeTranslations(array $translations, BlogPostHtmlSanitizer $contentSanitizer): array
    {
        foreach ($translations as $locale => &$translation) {
            $body = $contentSanitizer->sanitize($translation['body']);
            $plainText = html_entity_decode(strip_tags($body), ENT_QUOTES | ENT_HTML5, 'UTF-8');

            if (blank($plainText) && ! str_contains($body, '<img')) {
                throw ValidationException::withMessages([
                    "translations.{$locale}.body" => 'The article body must contain text or an image.',
                ]);
            }

            $translation['body'] = $body;
        }

        return $translations;
    }

    /**
     * @param  array<int, int>  $ignoreIds
     */
    private function uniqueSlug(string $title, ?string $locale = null, array $ignoreIds = []): string
    {
        $baseSlug = Str::slug($title);

        if ($baseSlug === '') {
            if ($locale === null) {
                throw ValidationException::withMessages([
                    'slug' => 'Enter a URL slug because one could not be generated from the title.',
                ]);
            }

            $baseSlug = 'article';
        }

        if ($locale !== null) {
            $baseSlug .= '-'.$locale;
        }

        $slug = $baseSlug;
        $suffix = 2;

        while (BlogPost::query()
            ->where('slug', $slug)
            ->when($ignoreIds !== [], fn (Builder $query) => $query->whereNotIn('id', $ignoreIds))
            ->exists()) {
            $slug = $baseSlug.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }

    private function ensureSourcePost(BlogPost $blogPost): void
    {
        abort_unless($blogPost->locale === $blogPost->source_locale, 404);
    }
}
