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

    <form id="blog-post-form" class="panel p-4" method="POST" enctype="multipart/form-data" action="{{ $isEditing ? route('admin.blog-posts.update', $blogPost) : route('admin.blog-posts.store') }}">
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
                <style>
                    .blog-wysiwyg-editor { min-height: 18rem; overflow-wrap: anywhere; }
                    .blog-wysiwyg-editor h1 { font-size: 2rem; line-height: 1.2; }
                    .blog-wysiwyg-editor h2 { font-size: 1.5rem; line-height: 1.25; }
                    .blog-wysiwyg-editor h3 { font-size: 1.25rem; line-height: 1.3; }
                    .blog-wysiwyg-editor a { background: transparent !important; color: #0d6efd !important; text-decoration: underline; }
                    .blog-wysiwyg-editor blockquote { border-left: 3px solid #d1d5db; color: #6b7280; margin-left: 0; padding-left: 1rem; }
                    .blog-wysiwyg-editor[hidden] { display: none !important; }
                </style>
                <fieldset class="border rounded-3 p-3 mb-2">
                    <legend class="float-none w-auto px-2 fs-6 mb-1">Text formatting</legend>
                    <div id="blog-format-toolbar" class="d-flex flex-wrap gap-2" role="toolbar" aria-label="Article text formatting">
                        <button class="btn btn-sm btn-light border" type="button" data-editor-command="bold" aria-label="Bold" title="Bold"><strong>B</strong> Bold</button>
                        <button class="btn btn-sm btn-light border" type="button" data-editor-command="italic" aria-label="Italic" title="Italic"><em>I</em> Italic</button>
                        <button class="btn btn-sm btn-light border" type="button" data-editor-command="strikeThrough" aria-label="Strikethrough" title="Strikethrough"><s>S</s></button>
                        <button class="btn btn-sm btn-light border" style="font-size: 2rem; line-height: 1.2; font-weight: 700;" type="button" data-editor-block="h1" aria-label="Heading 1" title="Heading 1 preview">H1</button>
                        <button class="btn btn-sm btn-light border" style="font-size: 1.5rem; line-height: 1.25; font-weight: 700;" type="button" data-editor-block="h2" aria-label="Heading 2" title="Heading 2 preview">H2</button>
                        <button class="btn btn-sm btn-light border" style="font-size: 1.25rem; line-height: 1.3; font-weight: 700;" type="button" data-editor-block="h3" aria-label="Heading 3" title="Heading 3 preview">H3</button>
                        <button class="btn btn-sm btn-light border" type="button" data-editor-block="p" aria-label="Normal paragraph" title="Normal paragraph">Normal</button>
                        <button class="btn btn-sm btn-light border" type="button" data-editor-block="blockquote" aria-label="Quote" title="Quote">Quote</button>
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
                        <button class="btn btn-sm btn-light border" type="button" data-editor-list="disc" aria-label="Filled circle bullets" title="Filled circle bullets">● Bullets</button>
                        <button class="btn btn-sm btn-light border" type="button" data-editor-list="circle" aria-label="Hollow circle bullets" title="Hollow circle bullets">○ Circles</button>
                        <button class="btn btn-sm btn-light border" type="button" data-editor-list="square" aria-label="Square bullets" title="Square bullets">▪ Squares</button>
                        <button class="btn btn-sm btn-light border" type="button" data-editor-list="decimal" aria-label="Numbered list" title="Numbered list">1. Numbers</button>
                        <button class="btn btn-sm btn-light border" type="button" data-editor-list="lower-alpha" aria-label="Lowercase letter list" title="Lowercase letters">a. Letters</button>
                        <button class="btn btn-sm btn-light border" type="button" data-editor-list="upper-alpha" aria-label="Uppercase letter list" title="Uppercase letters">A. Letters</button>
                    </div>
                    <div class="form-text">Formatting is shown directly in the editor and saved as Markdown.</div>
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
                    <div class="form-text">Select text in the editor, enter a URL, and insert a link on that text. Otherwise enter a link label above. Links appear blue; hover over one to see its URL. Only HTTP and HTTPS links are allowed.</div>
                    <div class="small mt-1" id="blog-link-feedback" role="status" aria-live="polite"></div>
                </fieldset>
                <noscript>
                    <style>
                        [data-blog-body] { display: block !important; }
                        [data-blog-editor] { display: none !important; }
                    </style>
                </noscript>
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
                                        <label class="form-label" id="body-label-{{ $locale }}">Article body</label>
                                        <textarea class="form-control font-monospace @error("translations.$locale.body") is-invalid @enderror" id="body-{{ $locale }}" name="translations[{{ $locale }}][body]" data-blog-body data-locale="{{ $locale }}" rows="12" maxlength="100000" hidden>{{ old('translations.'.$locale.'.body', $languageVersion->body) }}</textarea>
                                        <div class="form-control blog-wysiwyg-editor @error("translations.$locale.body") is-invalid @enderror" id="body-editor-{{ $locale }}" data-blog-editor data-locale="{{ $locale }}" contenteditable="true" role="textbox" aria-multiline="true" aria-labelledby="body-label-{{ $locale }}" lang="{{ $locale }}">{!! $languageBodies[$locale] !!}</div>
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
            const form = document.getElementById('blog-post-form');
            const bodies = [...document.querySelectorAll('[data-blog-body]')];
            const editors = [...document.querySelectorAll('[data-blog-editor]')];
            let activeEditor = editors[0] ?? null;
            let savedRange = null;
            const labelInput = document.getElementById('blog-link-label');
            const urlInput = document.getElementById('blog-link-url');
            const insertButton = document.getElementById('insert-blog-link');
            const feedback = document.getElementById('blog-link-feedback');
            const fontSizeSelect = document.getElementById('blog-font-size');
            const fontSizePreview = document.getElementById('blog-font-size-preview');
            const fontSizeFeedback = document.getElementById('blog-font-size-feedback');
            const applyFontSizeButton = document.getElementById('apply-blog-font-size');

            const bodyForEditor = (editor) => bodies.find((body) => body.dataset.locale === editor.dataset.locale);

            editors.forEach((editor) => {
                editor.hidden = false;
                bodyForEditor(editor).hidden = true;
                bodyForEditor(editor).required = false;
                editor.querySelectorAll('a').forEach((link) => {
                    link.style.color = '#0d6efd';
                    link.title = link.href;
                });
                editor.addEventListener('focus', () => {
                    activeEditor = editor;
                });
                editor.addEventListener('keyup', saveSelection);
                editor.addEventListener('mouseup', saveSelection);
                editor.addEventListener('input', saveSelection);
                editor.addEventListener('click', (event) => {
                    if (event.target instanceof Element && event.target.closest('a')) {
                        event.preventDefault();
                    }
                });
            });

            document.addEventListener('selectionchange', saveSelection);

            function saveSelection() {
                const selection = window.getSelection();

                if (!activeEditor || !selection || selection.rangeCount === 0) {
                    return;
                }

                const range = selection.getRangeAt(0);

                if (activeEditor.contains(range.commonAncestorContainer)) {
                    savedRange = range.cloneRange();
                }
            }

            const restoreSelection = () => {
                if (!activeEditor) {
                    return null;
                }

                activeEditor.focus();
                const selection = window.getSelection();

                if (savedRange && activeEditor.contains(savedRange.commonAncestorContainer)) {
                    selection.removeAllRanges();
                    selection.addRange(savedRange);
                }

                if (selection.rangeCount > 0 && activeEditor.contains(selection.anchorNode)) {
                    return selection.getRangeAt(0);
                }

                const range = document.createRange();
                range.selectNodeContents(activeEditor);
                range.collapse(false);
                selection.removeAllRanges();
                selection.addRange(range);
                savedRange = range.cloneRange();

                return range;
            };

            const focusAfterRange = (range) => {
                const selection = window.getSelection();
                selection.removeAllRanges();
                selection.addRange(range);
                savedRange = range.cloneRange();
                activeEditor.focus();
            };

            document.querySelectorAll('[data-editor-command], [data-editor-block], [data-editor-list], #apply-blog-font-size, #insert-blog-link')
                .forEach((button) => {
                    button.addEventListener('mousedown', (event) => event.preventDefault());
                });

            const updateFontSizePreview = () => {
                fontSizePreview.style.fontSize = `${fontSizeSelect.value}px`;
            };

            updateFontSizePreview();
            fontSizeSelect.addEventListener('change', updateFontSizePreview);

            document.querySelectorAll('[data-editor-command]').forEach((button) => {
                button.addEventListener('click', () => {
                    if (!restoreSelection()) {
                        return;
                    }

                    document.execCommand(button.dataset.editorCommand, false);
                    saveSelection();
                });
            });

            document.querySelectorAll('[data-editor-block]').forEach((button) => {
                button.addEventListener('click', () => {
                    if (!restoreSelection()) {
                        return;
                    }

                    document.execCommand('formatBlock', false, `<${button.dataset.editorBlock}>`);
                    saveSelection();
                });
            });

            document.querySelectorAll('[data-editor-list]').forEach((button) => {
                button.addEventListener('click', () => {
                    const range = restoreSelection();

                    if (!range) {
                        return;
                    }

                    const listStyle = button.dataset.editorList;
                    const isOrdered = ['decimal', 'lower-alpha', 'upper-alpha'].includes(listStyle);
                    const targetTag = isOrdered ? 'ol' : 'ul';
                    const command = isOrdered ? 'insertOrderedList' : 'insertUnorderedList';
                    let container = range.startContainer;

                    if (container.nodeType !== Node.ELEMENT_NODE) {
                        container = container.parentElement;
                    }

                    const existingList = container?.closest('ol, ul');

                    if (!existingList || existingList.tagName.toLowerCase() !== targetTag) {
                        document.execCommand(command, false);
                    }

                    const currentRange = window.getSelection().getRangeAt(0);
                    container = currentRange.startContainer;

                    if (container.nodeType !== Node.ELEMENT_NODE) {
                        container = container.parentElement;
                    }

                    const list = container?.closest(targetTag);

                    if (list) {
                        list.style.listStyleType = listStyle;
                    }

                    saveSelection();
                });
            });

            applyFontSizeButton.addEventListener('click', () => {
                const range = restoreSelection();

                if (!range) {
                    return;
                }

                const selectedText = range.toString();

                if (selectedText.includes('\n')) {
                    fontSizeFeedback.textContent = 'Select text on a single line to change its size.';
                    return;
                }

                const styledText = document.createElement('span');
                styledText.style.fontSize = `${fontSizeSelect.value}px`;

                if (range.collapsed) {
                    styledText.textContent = 'text';
                } else {
                    styledText.appendChild(range.extractContents());
                }

                range.insertNode(styledText);
                range.selectNodeContents(styledText);
                focusAfterRange(range);
                fontSizeFeedback.textContent = '';
            });

            const alphabeticLabel = (index, uppercase) => {
                let label = '';

                do {
                    label = String.fromCharCode((index % 26) + 97) + label;
                    index = Math.floor(index / 26) - 1;
                } while (index >= 0);

                return uppercase ? label.toUpperCase() : label;
            };

            insertButton.addEventListener('click', () => {
                const range = restoreSelection();

                if (!range) {
                    feedback.textContent = 'Select a language article body first.';
                    return;
                }

                const selectedText = range.toString().replace(/\s+/g, ' ').trim();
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

                const link = document.createElement('a');
                link.href = url.href;
                link.title = url.href;
                link.style.color = '#0d6efd';

                if (range.collapsed) {
                    link.textContent = label;
                } else {
                    link.appendChild(range.extractContents());
                }

                range.insertNode(link);
                range.setStartAfter(link);
                range.collapse(true);
                focusAfterRange(range);
                feedback.textContent = 'Link inserted. Hover over it to see the URL.';
            });

            const escapeMarkdownText = (text) => text.replace(/([\\`*_{}\[\]()#+.!|>~-])/g, '\\$1');

            const serializeInline = (node) => {
                if (node.nodeType === Node.TEXT_NODE) {
                    return escapeMarkdownText(node.nodeValue);
                }

                if (node.nodeType !== Node.ELEMENT_NODE) {
                    return '';
                }

                const tag = node.tagName.toLowerCase();
                const children = [...node.childNodes].map(serializeInline).join('');

                if (tag === 'br') {
                    return '  \n';
                }

                if (tag === 'strong' || tag === 'b') {
                    return `**${children}**`;
                }

                if (tag === 'em' || tag === 'i') {
                    return `*${children}*`;
                }

                if (tag === 's' || tag === 'del' || tag === 'strike') {
                    return `~~${children}~~`;
                }

                if (tag === 'code') {
                    return `\`${node.textContent.replace(/`/g, '\\`')}\``;
                }

                if (tag === 'a') {
                    let url;

                    try {
                        url = new URL(node.getAttribute('href'), window.location.origin);
                    } catch {
                        return children;
                    }

                    if (!['http:', 'https:'].includes(url.protocol)) {
                        return children;
                    }

                    return `[${children}](<${url.href}>)`;
                }

                if (tag === 'span') {
                    const fontSize = Number.parseInt(node.style.fontSize, 10);

                    if ([12, 14, 16, 18, 20, 24, 28, 32, 36, 48].includes(fontSize)) {
                        return `{size:${fontSize}}${children}{/size}`;
                    }
                }

                return children;
            };

            const serializeList = (list) => {
                const isOrdered = list.tagName.toLowerCase() === 'ol';
                const listStyle = list.style.listStyleType || (isOrdered ? 'decimal' : 'disc');

                return [...list.children]
                    .filter((item) => item.tagName.toLowerCase() === 'li')
                    .map((item, index) => {
                        let content = '';
                        const nestedLists = [];

                        [...item.childNodes].forEach((child) => {
                            if (child.nodeType === Node.ELEMENT_NODE && ['ol', 'ul'].includes(child.tagName.toLowerCase())) {
                                nestedLists.push(serializeList(child));
                            } else {
                                content += serializeInline(child);
                            }
                        });

                        let prefix = '- ';

                        if (isOrdered) {
                            prefix = listStyle === 'lower-alpha'
                                ? `${alphabeticLabel(index, false)}. `
                                : listStyle === 'upper-alpha'
                                    ? `${alphabeticLabel(index, true)}. `
                                    : `${index + 1}. `;
                        } else if (listStyle === 'circle') {
                            prefix = '+ ';
                        } else if (listStyle === 'square') {
                            prefix = '* ';
                        }

                        const nestedContent = nestedLists
                            .map((nestedList) => nestedList.split('\n').map((line) => `  ${line}`).join('\n'))
                            .join('\n');

                        return `${prefix}${content.trim()}${nestedContent ? `\n${nestedContent}` : ''}`;
                    })
                    .join('\n');
            };

            const serializeBlock = (node) => {
                if (node.nodeType === Node.TEXT_NODE) {
                    return node.nodeValue.trim() === '' ? '' : escapeMarkdownText(node.nodeValue);
                }

                if (node.nodeType !== Node.ELEMENT_NODE) {
                    return '';
                }

                const tag = node.tagName.toLowerCase();

                if (/^h[1-6]$/.test(tag)) {
                    return `${'#'.repeat(Number(tag[1]))} ${[...node.childNodes].map(serializeInline).join('')}`;
                }

                if (tag === 'p') {
                    return [...node.childNodes].map(serializeInline).join('').trim();
                }

                if (tag === 'blockquote') {
                    return [...node.childNodes]
                        .map(serializeBlock)
                        .join('\n')
                        .split('\n')
                        .map((line) => `> ${line}`)
                        .join('\n');
                }

                if (tag === 'ul' || tag === 'ol') {
                    return serializeList(node);
                }

                if (tag === 'pre') {
                    return `\`\`\`\n${node.textContent.replace(/\n$/, '')}\n\`\`\``;
                }

                if (tag === 'hr') {
                    return '---';
                }

                return [...node.childNodes].map(serializeBlock).filter(Boolean).join('\n\n');
            };

            form.addEventListener('submit', () => {
                editors.forEach((editor) => {
                    bodyForEditor(editor).value = [...editor.childNodes]
                        .map(serializeBlock)
                        .filter(Boolean)
                        .join('\n\n');
                });
            });
        })();
    </script>
@endsection
