<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Services\BlogPostHtmlSanitizer;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class BlogPostController extends Controller
{
    public function storeArticleImage(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);
        $imagePath = $validated['image']->store('blog-article-images', 'public');

        if (! is_string($imagePath)) {
            throw new RuntimeException('Unable to store the pasted article image.');
        }

        return response()->json([
            'url' => url(Storage::disk('public')->url($imagePath)),
        ], 201);
    }

    public function index(Request $request): View
    {
        $search = $request->query('search');
        $search = is_string($search) ? trim($search) : '';
        $status = $request->query('status');
        $status = is_string($status) && in_array($status, ['draft', 'published'], true) ? $status : '';

        $blogPosts = BlogPost::query()
            ->whereColumn('locale', 'source_locale')
            ->with('categories:id,name')
            ->with('translations:id,translation_group_id,locale,status,published_at')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('title', 'like', '%'.$search.'%')
                        ->orWhere('slug', 'like', '%'.$search.'%')
                        ->orWhereHas('translations', fn (Builder $translations) => $translations
                            ->where('title', 'like', '%'.$search.'%')
                            ->orWhere('slug', 'like', '%'.$search.'%'));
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
        $blogPost = new BlogPost;
        $translationVersions = collect();

        return view('admin.blog-posts.form', [
            'blogPost' => $blogPost,
            'translationVersions' => $translationVersions,
            'bodyHtmlByLocale' => $this->editorBodies($request, $translationVersions, $contentSanitizer),
            'categories' => BlogCategory::active()->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, BlogPostHtmlSanitizer $contentSanitizer): RedirectResponse
    {
        $validated = $this->validatedData($request);
        $translations = $this->sanitizeTranslations($validated['translations'], collect(), $contentSanitizer);
        $sourceLocale = (string) array_key_first($translations);
        $coverImage = $request->hasFile('cover_image')
            ? $request->file('cover_image')->store('blog-covers', 'public')
            : null;

        $this->persistTranslations(
            $translations,
            $validated,
            collect(),
            (string) Str::uuid(),
            $sourceLocale,
            $coverImage,
            null,
        );

        return redirect()
            ->route('admin.blog-posts.index')
            ->with('success', 'Blog post created successfully.');
    }

    public function edit(
        Request $request,
        BlogPost $blogPost,
        BlogPostHtmlSanitizer $contentSanitizer,
    ): View {
        $translationVersions = $this->translationVersions($blogPost);
        $blogPost = $this->sourcePost($blogPost, $translationVersions)->load('categories');

        return view('admin.blog-posts.form', [
            'blogPost' => $blogPost,
            'translationVersions' => $translationVersions,
            'bodyHtmlByLocale' => $this->editorBodies($request, $translationVersions, $contentSanitizer),
            'categories' => BlogCategory::query()->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function update(
        Request $request,
        BlogPost $blogPost,
        BlogPostHtmlSanitizer $contentSanitizer,
    ): RedirectResponse {
        $translationVersions = $this->translationVersions($blogPost);
        $sourcePost = $this->sourcePost($blogPost, $translationVersions);
        $validated = $this->validatedData($request, $translationVersions);
        $translations = $this->sanitizeTranslations($validated['translations'], $translationVersions, $contentSanitizer);
        $previousCoverImages = $translationVersions->pluck('cover_image')->filter()->unique()->values();
        $coverImage = $request->hasFile('cover_image')
            ? $request->file('cover_image')->store('blog-covers', 'public')
            : null;

        $this->persistTranslations(
            $translations,
            $validated,
            $translationVersions,
            $sourcePost->translation_group_id,
            $sourcePost->locale,
            $coverImage,
            $sourcePost,
        );

        foreach ($previousCoverImages as $previousCoverImage) {
            if (! BlogPost::query()->where('cover_image', $previousCoverImage)->exists()) {
                Storage::disk('public')->delete($previousCoverImage);
            }
        }

        return redirect()
            ->route('admin.blog-posts.index')
            ->with('success', 'Blog post updated successfully.');
    }

    public function destroy(BlogPost $blogPost): RedirectResponse
    {
        $translationVersions = $this->translationVersions($blogPost);
        $coverImages = $translationVersions->pluck('cover_image')->filter()->unique()->values();

        DB::transaction(function () use ($translationVersions): void {
            foreach ($translationVersions as $translation) {
                $translation->categories()->detach();
                $translation->delete();
            }
        });

        foreach ($coverImages as $coverImage) {
            if (! BlogPost::query()->where('cover_image', $coverImage)->exists()) {
                Storage::disk('public')->delete($coverImage);
            }
        }

        return redirect()
            ->route('admin.blog-posts.index')
            ->with('success', 'Blog post deleted successfully.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedData(Request $request, ?Collection $existingVersions = null): array
    {
        $submittedTranslations = $request->input('translations', []);

        if (is_array($submittedTranslations)) {
            foreach (BlogPost::LOCALES as $locale) {
                $slug = $submittedTranslations[$locale]['slug'] ?? null;

                if (is_string($slug)) {
                    $submittedTranslations[$locale]['slug'] = filled($slug) ? Str::slug($slug) : null;
                }
            }

            $request->merge(['translations' => $submittedTranslations]);
        }

        $rules = [
            'translations' => ['required', 'array:'.implode(',', BlogPost::LOCALES)],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'published_at' => ['prohibited'],
            'categories' => ['sometimes', 'array'],
            'categories.*' => ['required', 'integer', 'distinct', Rule::exists('blog_categories', 'id')],
        ];

        foreach (BlogPost::LOCALES as $locale) {
            $localeData = is_array($submittedTranslations) ? ($submittedTranslations[$locale] ?? []) : [];
            $hasAnyLocaleData = is_array($localeData)
                && collect($localeData)->contains(fn (mixed $value): bool => filled($value));
            $contentRule = $hasAnyLocaleData ? 'required' : 'nullable';
            $prefix = 'translations.'.$locale;
            $existingVersion = $existingVersions?->get($locale);
            $uniqueSlug = Rule::unique('blog_posts', 'slug');

            if ($existingVersion instanceof BlogPost) {
                $uniqueSlug->ignore($existingVersion->id);
            }

            $rules[$prefix] = ['sometimes', 'array:title,slug,excerpt,body,seo_title,meta_description,focus_keyword'];
            $rules[$prefix.'.title'] = [$contentRule, 'string', 'max:255'];
            $rules[$prefix.'.excerpt'] = [$contentRule, 'string', 'max:320'];
            $rules[$prefix.'.body'] = [$contentRule, 'string', 'max:100000'];
            $rules[$prefix.'.slug'] = ['nullable', 'string', 'max:255', 'alpha_dash', $uniqueSlug];
            $rules[$prefix.'.seo_title'] = ['nullable', 'string', 'max:255'];
            $rules[$prefix.'.meta_description'] = ['nullable', 'string', 'max:320'];
            $rules[$prefix.'.focus_keyword'] = ['nullable', 'string', 'max:255'];
        }

        $validated = $request->validate($rules);
        $submittedSlugs = collect($validated['translations'])
            ->pluck('slug')
            ->filter(fn (mixed $slug): bool => filled($slug));

        if ($submittedSlugs->unique()->count() !== $submittedSlugs->count()) {
            throw ValidationException::withMessages([
                'translations' => 'Each language must use a different URL slug.',
            ]);
        }

        return $validated;
    }

    /**
     * @param  array<string, mixed>  $submittedTranslations
     * @param  Collection<string, BlogPost>  $existingVersions
     * @return array<string, array<string, mixed>>
     */
    private function sanitizeTranslations(
        array $submittedTranslations,
        Collection $existingVersions,
        BlogPostHtmlSanitizer $contentSanitizer,
    ): array {
        $translations = [];

        foreach (BlogPost::LOCALES as $locale) {
            $content = $submittedTranslations[$locale] ?? [];

            if (! is_array($content) || blank($content['title'] ?? null)) {
                continue;
            }

            $existingVersion = $existingVersions->get($locale);
            $body = $this->sanitizeBody(
                (string) $content['body'],
                'translations.'.$locale.'.body',
                $contentSanitizer,
            );
            $slug = filled($content['slug'] ?? null)
                ? (string) $content['slug']
                : ($existingVersion?->slug ?? $this->uniqueSlug((string) $content['title'], $locale));

            $translations[$locale] = [
                'title' => (string) $content['title'],
                'slug' => $slug,
                'excerpt' => (string) $content['excerpt'],
                'body' => $body,
                'seo_title' => $content['seo_title'] ?? null,
                'meta_description' => $content['meta_description'] ?? null,
                'focus_keyword' => $content['focus_keyword'] ?? null,
            ];
        }

        if ($translations === []) {
            throw ValidationException::withMessages([
                'translations' => 'Add article content in at least one language.',
            ]);
        }

        return $translations;
    }

    /**
     * @param  array<string, array<string, mixed>>  $translations
     * @param  array<string, mixed>  $validated
     * @param  Collection<string, BlogPost>  $existingVersions
     */
    private function persistTranslations(
        array $translations,
        array $validated,
        Collection $existingVersions,
        string $translationGroupId,
        string $sourceLocale,
        ?string $coverImage,
        ?BlogPost $sourcePost,
    ): void {
        $locales = array_values(array_unique([
            ...$existingVersions->keys()->all(),
            ...array_keys($translations),
        ]));
        $publicationAttributes = $this->publicationAttributes($validated, $sourcePost);

        DB::transaction(function () use (
            $translations,
            $validated,
            $existingVersions,
            $locales,
            $translationGroupId,
            $sourceLocale,
            $coverImage,
            $publicationAttributes,
        ): void {
            foreach ($locales as $locale) {
                $translation = $existingVersions->get($locale) ?? new BlogPost;
                $content = $translations[$locale] ?? null;

                if ($content !== null) {
                    $translation->fill($content);
                }

                $translation->fill([
                    'translation_group_id' => $translationGroupId,
                    'locale' => $locale,
                    'source_locale' => $sourceLocale,
                    ...$publicationAttributes,
                    'cover_image' => $coverImage ?? $translation->cover_image,
                ]);
                $translation->save();
                $translation->categories()->sync($validated['categories'] ?? []);
            }
        });
    }

    /**
     * @param  Collection<string, BlogPost>  $translationVersions
     * @return array<string, string>
     */
    private function editorBodies(
        Request $request,
        Collection $translationVersions,
        BlogPostHtmlSanitizer $contentSanitizer,
    ): array {
        $bodies = [];

        foreach (BlogPost::LOCALES as $locale) {
            $existingBody = $translationVersions->get($locale)?->body ?? '';
            $body = $request->old('translations.'.$locale.'.body', $existingBody);
            $bodies[$locale] = $contentSanitizer->forEditor(is_string($body) ? $body : '');
        }

        return $bodies;
    }

    /**
     * @return Collection<string, BlogPost>
     */
    private function translationVersions(BlogPost $blogPost): Collection
    {
        return $blogPost->translations()->get()->keyBy('locale');
    }

    /**
     * @param  Collection<string, BlogPost>  $translationVersions
     */
    private function sourcePost(BlogPost $blogPost, Collection $translationVersions): BlogPost
    {
        return $translationVersions->get($blogPost->source_locale) ?? $blogPost;
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function publicationAttributes(array $validated, ?BlogPost $blogPost = null): array
    {
        $publishedAt = $blogPost?->published_at;

        return [
            'status' => $validated['status'],
            'published_at' => $validated['status'] === 'published'
                ? ($publishedAt !== null && $publishedAt->lte(now()) ? $publishedAt : now())
                : null,
        ];
    }

    private function sanitizeBody(
        string $body,
        string $attribute,
        BlogPostHtmlSanitizer $contentSanitizer,
    ): string {
        $body = $contentSanitizer->sanitize($body);
        $plainText = html_entity_decode(strip_tags($body), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        if (blank($plainText) && ! str_contains($body, '<img')) {
            throw ValidationException::withMessages([
                $attribute => 'The article body must contain text or an image.',
            ]);
        }

        return $body;
    }

    private function uniqueSlug(string $title, string $locale): string
    {
        $baseSlug = Str::slug($title);

        if ($baseSlug === '') {
            $baseSlug = 'article';
        }

        $baseSlug .= '-'.$locale;

        $slug = $baseSlug;
        $suffix = 2;

        while (BlogPost::query()
            ->where('slug', $slug)
            ->exists()) {
            $slug = $baseSlug.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }
}
