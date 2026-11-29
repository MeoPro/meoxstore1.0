@extends('admin.layout')

@php($isEditing = $blogPost->exists)

@section('title', $isEditing ? 'Edit blog post' : 'Write a blog post')

@section('content')
    <div class="page-heading">
        <div>
            <h1>{{ $isEditing ? 'Edit blog post' : 'Write a blog post' }}</h1>
            <p>Enter the Indonesian, English, and Malay versions manually, then publish or schedule them together.</p>
        </div>
        <a class="btn btn-light border" href="{{ route('admin.blog-posts.index') }}">Back to blog posts</a>
    </div>

    <form class="panel p-4" method="POST" enctype="multipart/form-data" action="{{ $isEditing ? route('admin.blog-posts.update', $blogPost) : route('admin.blog-posts.store') }}">
        @csrf
        @if ($isEditing)
            @method('PUT')
        @endif

        <div class="row g-3" style="max-width: 900px">
            <div class="col-12">
                <div class="alert alert-info mb-0" role="status">
                    Fill in each language version below. The cover image, categories, and publication status are shared, and no translation service is used.
                </div>
            </div>
            <div class="col-12">
                <label class="form-label" for="slug">URL slug</label>
                <input class="form-control @error('slug') is-invalid @enderror" id="slug" name="slug" value="{{ old('slug', $blogPost->slug) }}" maxlength="255" pattern="[A-Za-z0-9-]*" aria-describedby="slug-help">
                <div class="form-text" id="slug-help">Leave blank to create a readable URL from the source-language title. Changing a published slug changes its link.</div>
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
                <label class="form-label">Article content and formatting</label>
                <fieldset class="border rounded-3 p-3 mb-2">
                    <legend class="float-none w-auto px-2 fs-6 mb-1">Text formatting</legend>
                    <div id="blog-format-toolbar" class="d-flex flex-wrap gap-2" role="toolbar" aria-label="Article text formatting">
                        <button class="btn btn-sm btn-light border" type="button" data-markdown-wrap="**" aria-label="Bold" title="Bold"><strong>B</strong> Bold</button>
                        <button class="btn btn-sm btn-light border" type="button" data-markdown-wrap="*" aria-label="Italic" title="Italic"><em>I</em> Italic</button>
                        <button class="btn btn-sm btn-light border" type="button" data-markdown-wrap="~~" aria-label="Strikethrough" title="Strikethrough"><s>S</s></button>
                        <button class="btn btn-sm btn-light border" style="font-size: 1.65rem; line-height: 1.1; font-weight: 700;" type="button" data-markdown-block="# " aria-label="Heading 1" title="Heading 1 preview">H1</button>
                        <button class="btn btn-sm btn-light border" style="font-size: 1.4rem; line-height: 1.1; font-weight: 700;" type="button" data-markdown-block="## " aria-label="Heading 2" title="Heading 2 preview">H2</button>
                        <button class="btn btn-sm btn-light border" style="font-size: 1.2rem; line-height: 1.1; font-weight: 700;" type="button" data-markdown-block="### " aria-label="Heading 3" title="Heading 3 preview">H3</button>
                        <button class="btn btn-sm btn-light border" type="button" data-markdown-block="" aria-label="Normal paragraph" title="Normal paragraph">Normal</button>
                        <button class="btn btn-sm btn-light border" type="button" data-markdown-block="> " aria-label="Quote" title="Quote">Quote</button>
                    </div>
                    <div class="row g-2 align-items-end mt-2">
                        <div class="col-12 col-sm-4">
                            <label class="form-label mb-1" for="blog-font-size">Font size</label>
                            <select class="form-select form-select-sm" id="blog-font-size">
                                @foreach ([12, 14, 16, 18, 20, 24, 28, 32, 36, 48] as $fontSize)
                                    <option value="{{ $fontSize }}" @selected($fontSize === 16)>{{ $fontSize }} px</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-sm-auto">
                            <button class="btn btn-sm btn-light border" id="apply-blog-font-size" type="button">Apply to selected text</button>
                        </div>
                        <div class="col-12 col-sm">
                            <span class="form-text">Preview:</span>
                            <span id="blog-font-size-preview" aria-live="polite">Sample text</span>
                        </div>
                    </div>
                    <div class="form-text">Focus a language's article body before formatting. Select text on one line to change its size. The H1–H3 buttons show their approximate published size.</div>
                    <div class="small mt-1" id="blog-font-size-feedback" role="status" aria-live="polite"></div>
                    <div class="d-flex flex-wrap gap-2 mt-2" role="group" aria-label="List styles">
                        <button class="btn btn-sm btn-light border" type="button" data-markdown-list="disc" aria-label="Filled circle bullets" title="Filled circle bullets">● Bullets</button>
                        <button class="btn btn-sm btn-light border" type="button" data-markdown-list="circle" aria-label="Hollow circle bullets" title="Hollow circle bullets">○ Circles</button>
                        <button class="btn btn-sm btn-light border" type="button" data-markdown-list="square" aria-label="Square bullets" title="Square bullets">▪ Squares</button>
                        <button class="btn btn-sm btn-light border" type="button" data-markdown-list="decimal" aria-label="Numbered list" title="Numbered list">1. Numbers</button>
                        <button class="btn btn-sm btn-light border" type="button" data-markdown-list="lower-alpha" aria-label="Lowercase letter list" title="Lowercase letters">a. Letters</button>
                        <button class="btn btn-sm btn-light border" type="button" data-markdown-list="upper-alpha" aria-label="Uppercase letter list" title="Uppercase letters">A. Letters</button>
                    </div>
                    <div class="form-text">Select one or more lines to make a list. Font size applies to selected text; H1–H3 apply to the current line.</div>
                </fieldset>
                <fieldset class="border rounded-3 p-3 mb-2">
                    <legend class="float-none w-auto px-2 fs-6 mb-1">Insert a link or backlink</legend>
                    <div class="row g-2 align-items-end">
                        <div class="col-12 col-md-4">
                            <label class="form-label mb-1" for="blog-link-label">Link text</label>
                            <input class="form-control" id="blog-link-label" type="text" maxlength="255" autocomplete="off">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label mb-1" for="blog-link-url">URL</label>
                            <input class="form-control" id="blog-link-url" type="text" inputmode="url" placeholder="https://example.com">
                        </div>
                        <div class="col-12 col-md-2 d-grid">
                            <button class="btn btn-light border" id="insert-blog-link" type="button">Insert link</button>
                        </div>
                    </div>
                    <div class="form-text">Focus a language's article body and select text, then insert a link on that text. Otherwise enter a link label above. Only HTTP and HTTPS links are allowed.</div>
                    <div class="small mt-1" id="blog-link-feedback" role="status" aria-live="polite"></div>
                </fieldset>
                <div class="row g-3">
                    @foreach (['id' => 'Bahasa Indonesia', 'en' => 'English', 'ms' => 'Bahasa Melayu'] as $locale => $languageLabel)
                        @php($languageVersion = $languageVersions[$locale])
                        <div class="col-12">
                            <fieldset class="border rounded-3 p-3" lang="{{ $locale }}">
                                <legend class="float-none w-auto px-2 fs-6 mb-1">{{ $languageLabel }}</legend>
                                <div class="row g-3">
                                    <div class="col-12">
                                        <label class="form-label" for="title-{{ $locale }}">Article title</label>
                                        <input class="form-control @error("translations.$locale.title") is-invalid @enderror" id="title-{{ $locale }}" name="translations[{{ $locale }}][title]" value="{{ old('translations.'.$locale.'.title', $languageVersion->title) }}" required maxlength="255" @if ($locale === 'id') autofocus @endif>
                                        @error("translations.$locale.title")<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label" for="excerpt-{{ $locale }}">Short summary</label>
                                        <textarea class="form-control @error("translations.$locale.excerpt") is-invalid @enderror" id="excerpt-{{ $locale }}" name="translations[{{ $locale }}][excerpt]" rows="3" maxlength="320" required>{{ old('translations.'.$locale.'.excerpt', $languageVersion->excerpt) }}</textarea>
                                        <div class="form-text">Used on the blog list and as the default search result description. Maximum 320 characters.</div>
                                        @error("translations.$locale.excerpt")<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label" for="body-{{ $locale }}">Article body</label>
                                        <textarea class="form-control font-monospace @error("translations.$locale.body") is-invalid @enderror" id="body-{{ $locale }}" name="translations[{{ $locale }}][body]" data-blog-body rows="12" maxlength="100000" required>{{ old('translations.'.$locale.'.body', $languageVersion->body) }}</textarea>
                                        <div class="form-text">Formatting controls insert Markdown or supported font-size markers. You can also type Markdown directly; raw HTML is not rendered.</div>
                                        @error("translations.$locale.body")<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label" for="seo-title-{{ $locale }}">SEO title</label>
                                        <input class="form-control @error("translations.$locale.seo_title") is-invalid @enderror" id="seo-title-{{ $locale }}" name="translations[{{ $locale }}][seo_title]" value="{{ old('translations.'.$locale.'.seo_title', $languageVersion->seo_title) }}" maxlength="255">
                                        <div class="form-text">Optional. The article title is used when this is blank.</div>
                                        @error("translations.$locale.seo_title")<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label" for="meta-description-{{ $locale }}">Meta description</label>
                                        <textarea class="form-control @error("translations.$locale.meta_description") is-invalid @enderror" id="meta-description-{{ $locale }}" name="translations[{{ $locale }}][meta_description]" rows="2" maxlength="320">{{ old('translations.'.$locale.'.meta_description', $languageVersion->meta_description) }}</textarea>
                                        <div class="form-text">Optional. The short summary is used when this is blank.</div>
                                        @error("translations.$locale.meta_description")<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                </div>
                            </fieldset>
                        </div>
                    @endforeach
                </div>
            </div>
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

    <script>
        (() => {
            const bodies = [...document.querySelectorAll('[data-blog-body]')];
            let activeBody = bodies[0] ?? null;
            const labelInput = document.getElementById('blog-link-label');
            const urlInput = document.getElementById('blog-link-url');
            const insertButton = document.getElementById('insert-blog-link');
            const feedback = document.getElementById('blog-link-feedback');
            const fontSizeSelect = document.getElementById('blog-font-size');
            const fontSizePreview = document.getElementById('blog-font-size-preview');
            const fontSizeFeedback = document.getElementById('blog-font-size-feedback');
            const applyFontSizeButton = document.getElementById('apply-blog-font-size');

            const updateFontSizePreview = () => {
                fontSizePreview.style.fontSize = `${fontSizeSelect.value}px`;
            };

            updateFontSizePreview();
            fontSizeSelect.addEventListener('change', updateFontSizePreview);

            bodies.forEach((body) => {
                body.addEventListener('focus', () => {
                    activeBody = body;
                });
            });

            const notifyBodyChanged = () => {
                if (!activeBody) {
                    return;
                }

                activeBody.dispatchEvent(new Event('input', { bubbles: true }));
                activeBody.focus();
            };

            document.querySelectorAll('[data-markdown-wrap]').forEach((button) => {
                button.addEventListener('click', () => {
                    if (!activeBody) {
                        return;
                    }

                    const start = activeBody.selectionStart;
                    const end = activeBody.selectionEnd;
                    const selectedText = activeBody.value.slice(start, end);
                    const text = selectedText || 'text';
                    const marker = button.dataset.markdownWrap;

                    activeBody.setRangeText(`${marker}${text}${marker}`, start, end, 'select');
                    activeBody.setSelectionRange(start + marker.length, start + marker.length + text.length);
                    notifyBodyChanged();
                });
            });

            document.querySelectorAll('[data-markdown-block]').forEach((button) => {
                button.addEventListener('click', () => {
                    if (!activeBody) {
                        return;
                    }

                    const value = activeBody.value;
                    const start = activeBody.selectionStart;
                    const end = activeBody.selectionEnd;
                    const previousNewline = value.lastIndexOf('\n', start - 1);
                    const nextNewline = value.indexOf('\n', end);
                    const lineStart = previousNewline === -1 ? 0 : previousNewline + 1;
                    const lineEnd = nextNewline === -1 ? value.length : nextNewline;
                    const prefix = button.dataset.markdownBlock;
                    const formattedLines = value.slice(lineStart, lineEnd)
                        .split('\n')
                        .map((line) => `${prefix}${line.replace(/^ {0,3}(?:#{1,6}\s+|>\s?|[-*+]\s+|\d+\.\s+|[A-Za-z]+\.\s+)/, '')}`)
                        .join('\n');

                    activeBody.setRangeText(formattedLines, lineStart, lineEnd, 'select');
                    activeBody.setSelectionRange(lineStart, lineStart + formattedLines.length);
                    notifyBodyChanged();
                });
            });

            applyFontSizeButton.addEventListener('click', () => {
                if (!activeBody) {
                    return;
                }

                const start = activeBody.selectionStart;
                const end = activeBody.selectionEnd;
                const selectedText = activeBody.value.slice(start, end);

                if (selectedText.includes('\n')) {
                    fontSizeFeedback.textContent = 'Select text on a single line to change its size.';
                    return;
                }

                const text = selectedText || 'text';
                const openingTag = `{size:${fontSizeSelect.value}}`;
                const closingTag = '{/size}';

                activeBody.setRangeText(`${openingTag}${text}${closingTag}`, start, end, 'select');
                activeBody.setSelectionRange(start + openingTag.length, start + openingTag.length + text.length);
                fontSizeFeedback.textContent = '';
                notifyBodyChanged();
            });

            const alphabeticLabel = (index, uppercase) => {
                let label = '';

                do {
                    label = String.fromCharCode((index % 26) + 97) + label;
                    index = Math.floor(index / 26) - 1;
                } while (index >= 0);

                return uppercase ? label.toUpperCase() : label;
            };

            document.querySelectorAll('[data-markdown-list]').forEach((button) => {
                button.addEventListener('click', () => {
                    if (!activeBody) {
                        return;
                    }

                    const value = activeBody.value;
                    const start = activeBody.selectionStart;
                    const end = activeBody.selectionEnd;
                    const previousNewline = value.lastIndexOf('\n', start - 1);
                    const nextNewline = value.indexOf('\n', end);
                    const lineStart = previousNewline === -1 ? 0 : previousNewline + 1;
                    const lineEnd = nextNewline === -1 ? value.length : nextNewline;
                    const listStyle = button.dataset.markdownList;
                    let listIndex = 0;
                    const formattedLines = value.slice(lineStart, lineEnd)
                        .split('\n')
                        .map((line) => {
                            const content = line.replace(/^ {0,3}(?:#{1,6}\s+|>\s?|[-*+]\s+|\d+\.\s+|[A-Za-z]+\.\s+)/, '');

                            if (content.trim() === '') {
                                return '';
                            }

                            let prefix;

                            switch (listStyle) {
                                case 'circle':
                                    prefix = '+ ';
                                    break;
                                case 'square':
                                    prefix = '* ';
                                    break;
                                case 'decimal':
                                    prefix = '1. ';
                                    break;
                                case 'lower-alpha':
                                    prefix = `${alphabeticLabel(listIndex, false)}. `;
                                    break;
                                case 'upper-alpha':
                                    prefix = `${alphabeticLabel(listIndex, true)}. `;
                                    break;
                                default:
                                    prefix = '- ';
                            }

                            listIndex += 1;
                            return `${prefix}${content}`;
                        })
                        .join('\n');

                    activeBody.setRangeText(formattedLines, lineStart, lineEnd, 'select');
                    activeBody.setSelectionRange(lineStart, lineStart + formattedLines.length);
                    notifyBodyChanged();
                });
            });

            insertButton.addEventListener('click', () => {
                if (!activeBody) {
                    feedback.textContent = 'Select a language article body first.';
                    return;
                }

                const start = activeBody.selectionStart;
                const end = activeBody.selectionEnd;
                const selectedText = activeBody.value.slice(start, end).replace(/\s+/g, ' ').trim();
                const label = (selectedText || labelInput.value).trim();
                let url;

                if (!label) {
                    feedback.textContent = 'Select article text or enter a link label first.';
                    labelInput.focus();
                    return;
                }

                try {
                    url = new URL(urlInput.value.trim());
                } catch {
                    feedback.textContent = 'Enter a valid HTTP or HTTPS URL.';
                    urlInput.focus();
                    return;
                }

                if (!['http:', 'https:'].includes(url.protocol)) {
                    feedback.textContent = 'Only HTTP and HTTPS links are allowed.';
                    urlInput.focus();
                    return;
                }

                const escapedLabel = label
                    .replace(/\\/g, '\\\\')
                    .replace(/\[/g, '\\[')
                    .replace(/\]/g, '\\]');
                const markdownLink = `[${escapedLabel}](<${url.href}>)`;

                activeBody.setRangeText(markdownLink, start, end, 'end');
                notifyBodyChanged();
                feedback.textContent = 'Link inserted into the article.';
            });
        })();
    </script>
@endsection
