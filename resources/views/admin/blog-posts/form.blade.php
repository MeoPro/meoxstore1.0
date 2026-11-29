@extends('admin.layout')

@php($isEditing = $blogPost->exists)

@section('title', $isEditing ? 'Edit blog post' : 'Write a blog post')

@section('content')
    <div class="page-heading">
        <div>
            <h1>{{ $isEditing ? 'Edit blog post' : 'Write a blog post' }}</h1>
            <p>Write the Indonesian, English, and Malay versions manually. Shared settings apply to every language.</p>
        </div>
        <a class="btn btn-light border" href="{{ route('admin.blog-posts.index') }}">Back to blog posts</a>
    </div>

    <form id="blog-post-form" class="panel p-4" method="POST" enctype="multipart/form-data" action="{{ $isEditing ? route('admin.blog-posts.update', $blogPost) : route('admin.blog-posts.store') }}">
        @csrf
        @if ($isEditing)
            @method('PUT')
        @endif

        <div class="row g-3" style="max-width: 1000px">
            <div class="col-12">
                <div class="alert alert-info mb-0" role="status">
                    Article content is saved as sanitized HTML. Each language version has its own SEO metadata.
                </div>
            </div>
            <div class="col-12">
                <label class="form-label" for="slug">URL slug</label>
                <input class="form-control @error('slug') is-invalid @enderror" id="slug" name="slug" value="{{ old('slug', $blogPost->slug) }}" maxlength="255" pattern="[A-Za-z0-9-]*" aria-describedby="slug-help">
                <div class="form-text" id="slug-help">Leave blank to create a readable URL from the Indonesian title. Changing a published slug changes its link.</div>
                @error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12">
                <label class="form-label" for="categories">Categories</label>
                <select class="form-select @error('categories') is-invalid @enderror @error('categories.*') is-invalid @enderror" id="categories" name="categories[]" multiple size="5" aria-describedby="categories-help">
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(in_array($category->id, old('categories', $blogPost->categories->modelKeys()), false))>{{ $category->name }}{{ $category->is_active ? '' : ' (inactive)' }}</option>
                    @endforeach
                </select>
                <div class="form-text" id="categories-help">Select one or more categories. Hold Ctrl (Windows) or Command (Mac) to select several.</div>
                @error('categories')<div class="invalid-feedback">{{ $message }}</div>@enderror
                @error('categories.*')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-12">
                <h2 class="h5 mb-1">Article content and SEO</h2>
                <p class="form-text mb-0">Use the toolbar to format content. Headings and text sizes appear as they will in the article.</p>
                <noscript>
                    <div class="alert alert-warning mt-3">JavaScript is required to use the article editor.</div>
                </noscript>
            </div>

            @foreach (['id' => 'Bahasa Indonesia', 'en' => 'English', 'ms' => 'Bahasa Melayu'] as $locale => $languageLabel)
                @php($languageVersion = $languageVersions[$locale])
                <div class="col-12">
                    <fieldset class="blog-language-panel border rounded-3 p-3 p-md-4" lang="{{ $locale }}">
                        <legend class="float-none w-auto px-2 fs-6 mb-1">{{ $languageLabel }}</legend>
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label" for="title-{{ $locale }}">Article title</label>
                                <input class="form-control @error("translations.$locale.title") is-invalid @enderror" id="title-{{ $locale }}" name="translations[{{ $locale }}][title]" value="{{ old('translations.'.$locale.'.title', $languageVersion->title) }}" required maxlength="255" @if ($locale === 'id') autofocus @endif>
                                @error("translations.$locale.title")<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="excerpt-{{ $locale }}">Short summary</label>
                                <textarea class="form-control @error("translations.$locale.excerpt") is-invalid @enderror" id="excerpt-{{ $locale }}" name="translations[{{ $locale }}][excerpt]" rows="2" maxlength="320" required>{{ old('translations.'.$locale.'.excerpt', $languageVersion->excerpt) }}</textarea>
                                <div class="form-text">Used on the blog list and as the default search result description.</div>
                                @error("translations.$locale.excerpt")<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-12">
                                <label class="form-label" id="body-label-{{ $locale }}">Article body</label>
                                <div class="blog-editor-shell @error("translations.$locale.body") is-invalid @enderror">
                                    <div class="blog-editor-toolbar" data-blog-toolbar="{{ $locale }}" role="toolbar" aria-label="{{ $languageLabel }} article formatting">
                                        <select class="ql-header" aria-label="Paragraph style">
                                            <option value="1">Heading 1</option>
                                            <option value="2">Heading 2</option>
                                            <option value="3">Heading 3</option>
                                            <option value="4">Heading 4</option>
                                            <option selected>Paragraph</option>
                                        </select>
                                        <select class="ql-size" aria-label="Font size">
                                            @foreach ([14, 16, 18, 20, 24, 28, 32] as $fontSize)
                                                <option value="{{ $fontSize }}px" @selected($fontSize === 16)>{{ $fontSize }}px</option>
                                            @endforeach
                                        </select>
                                        <button class="ql-bold" type="button" aria-label="Bold">B</button>
                                        <button class="ql-italic" type="button" aria-label="Italic">I</button>
                                        <button class="ql-underline" type="button" aria-label="Underline">U</button>
                                        <button class="ql-strike" type="button" aria-label="Strikethrough">S</button>
                                        <select class="ql-align" aria-label="Text alignment">
                                            <option selected></option>
                                            <option value="center">Center</option>
                                            <option value="right">Right</option>
                                            <option value="justify">Justify</option>
                                        </select>
                                        <button class="ql-list" value="bullet" type="button" aria-label="Bullet list">Bullets</button>
                                        <button class="ql-list" value="ordered" type="button" aria-label="Numbered list">1. List</button>
                                        <button class="ql-list" value="alpha" type="button" aria-label="Alphabetical list">A. List</button>
                                        <button class="ql-indent" value="-1" type="button" aria-label="Decrease list indent">Outdent</button>
                                        <button class="ql-indent" value="+1" type="button" aria-label="Increase list indent">Indent</button>
                                        <button class="ql-blockquote" type="button" aria-label="Blockquote">Quote</button>
                                        <button class="ql-link" type="button" aria-label="Insert link">Link</button>
                                        <button class="ql-image" type="button" aria-label="Insert image">Image</button>
                                        <button class="ql-undo" type="button" aria-label="Undo">Undo</button>
                                        <button class="ql-redo" type="button" aria-label="Redo">Redo</button>
                                        <button class="ql-clean" type="button" aria-label="Remove formatting">Clear</button>
                                    </div>
                                    <div class="blog-wysiwyg-editor" id="body-editor-{{ $locale }}" data-blog-editor="{{ $locale }}" data-locale="{{ $locale }}" role="textbox" aria-multiline="true" aria-labelledby="body-label-{{ $locale }}" lang="{{ $locale }}">{!! $languageBodies[$locale] !!}</div>
                                </div>
                                <textarea class="d-none" id="body-{{ $locale }}" name="translations[{{ $locale }}][body]" data-blog-body="{{ $locale }}" maxlength="100000">{{ old('translations.'.$locale.'.body', $languageVersion->body) }}</textarea>
                                @error("translations.$locale.body")<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                <div class="form-text">Links and images accept HTTP or HTTPS URLs. Nested lists use the Indent controls.</div>
                            </div>

                            <div class="col-12">
                                <div class="blog-seo-panel rounded-3 p-3 p-md-4">
                                    <h3 class="h6 mb-3">SEO settings</h3>
                                    <div class="row g-3">
                                        <div class="col-12 col-lg-6">
                                            <label class="form-label" for="seo-title-{{ $locale }}">SEO title</label>
                                            <input class="form-control @error("translations.$locale.seo_title") is-invalid @enderror" id="seo-title-{{ $locale }}" name="translations[{{ $locale }}][seo_title]" value="{{ old('translations.'.$locale.'.seo_title', $languageVersion->seo_title) }}" maxlength="255" data-seo-title="{{ $locale }}">
                                            <div class="form-text"><span data-seo-title-count="{{ $locale }}">0</span> / 255 characters</div>
                                            @error("translations.$locale.seo_title")<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        </div>
                                        <div class="col-12 col-lg-6">
                                            <label class="form-label" for="focus-keyword-{{ $locale }}">Focus keyword</label>
                                            <input class="form-control @error("translations.$locale.focus_keyword") is-invalid @enderror" id="focus-keyword-{{ $locale }}" name="translations[{{ $locale }}][focus_keyword]" value="{{ old('translations.'.$locale.'.focus_keyword', $languageVersion->focus_keyword) }}" maxlength="255">
                                            <div class="form-text">A reminder for your primary search phrase; it is not shown in the article.</div>
                                            @error("translations.$locale.focus_keyword")<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label" for="meta-description-{{ $locale }}">Meta description</label>
                                            <textarea class="form-control @error("translations.$locale.meta_description") is-invalid @enderror" id="meta-description-{{ $locale }}" name="translations[{{ $locale }}][meta_description]" rows="2" maxlength="320" data-meta-description="{{ $locale }}">{{ old('translations.'.$locale.'.meta_description', $languageVersion->meta_description) }}</textarea>
                                            <div class="form-text"><span data-meta-description-count="{{ $locale }}">0</span> / 320 characters</div>
                                            @error("translations.$locale.meta_description")<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        </div>
                                        <div class="col-12">
                                            <div class="blog-search-preview" data-search-preview="{{ $locale }}" data-url-pattern="{{ route('blog.show', '__slug__') }}">
                                                <div class="small text-secondary mb-2">Google search preview</div>
                                                <div class="blog-search-preview-url" data-preview-url="{{ $locale }}"></div>
                                                <div class="blog-search-preview-title" data-preview-title="{{ $locale }}"></div>
                                                <div class="blog-search-preview-description" data-preview-description="{{ $locale }}"></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </fieldset>
                </div>
            @endforeach

            <div class="col-12">
                <label class="form-label" for="cover_image">Cover image</label>
                @if ($blogPost->cover_image)
                    <div class="mb-2">
                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($blogPost->cover_image) }}" alt="Current cover for {{ $blogPost->title }}" style="height: 120px; max-width: 220px; object-fit: cover; border-radius: 8px;">
                    </div>
                @endif
                <input class="form-control @error('cover_image') is-invalid @enderror" id="cover_image" name="cover_image" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                <div class="form-text">Optional. JPG, PNG, or WebP; maximum 4 MB.</div>
                @error('cover_image')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12 col-md-6">
                <label class="form-label" for="status">Status</label>
                <select class="form-select @error('status') is-invalid @enderror" id="status" name="status" required>
                    <option value="draft" @selected(old('status', $blogPost->status ?? 'draft') === 'draft')>Draft</option>
                    <option value="published" @selected(old('status', $blogPost->status ?? 'draft') === 'published')>Published</option>
                </select>
                @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12 col-md-6">
                <label class="form-label" for="published_at">Publish date and time</label>
                <input class="form-control @error('published_at') is-invalid @enderror" id="published_at" name="published_at" type="datetime-local" value="{{ old('published_at', $blogPost->published_at?->format('Y-m-d\TH:i')) }}">
                <div class="form-text">Leave blank to publish immediately. Future dates keep the article hidden until then.</div>
                @error('published_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12 d-flex flex-wrap gap-2 pt-2">
                <button class="btn btn-accent" type="submit">{{ $isEditing ? 'Save changes' : 'Create article' }}</button>
                <a class="btn btn-light border" href="{{ route('admin.blog-posts.index') }}">Cancel</a>
            </div>
        </div>
    </form>

    @vite('resources/js/blog-editor.js')
@endsection
