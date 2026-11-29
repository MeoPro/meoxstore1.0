import Quill from 'quill';
import 'quill/dist/quill.snow.css';
import '../css/blog-editor.css';

const form = document.getElementById('blog-post-form');

if (form) {
    const SizeStyle = Quill.import('attributors/style/size');
    SizeStyle.whitelist = ['14px', '16px', '18px', '20px', '24px', '28px', '32px'];
    Quill.register(SizeStyle, true);

    const isSafeUrl = (value) => {
        try {
            const url = new URL(value.trim(), window.location.origin);

            return ['http:', 'https:'].includes(url.protocol) ? url.href : null;
        } catch {
            return null;
        }
    };

    const editors = new Map();
    let isPreparingSubmit = false;
    let allowNextSubmit = false;

    form.querySelectorAll('[data-blog-editor]').forEach((editorElement) => {
        const locale = editorElement.dataset.locale;
        const toolbar = form.querySelector(`[data-blog-toolbar="${locale}"]`);
        const bodyField = form.querySelector(`[data-blog-body="${locale}"]`);

        if (!toolbar || !bodyField) {
            console.error(`Unable to initialize the ${locale} article editor.`);
            return;
        }

        const quill = new Quill(editorElement, {
            theme: 'snow',
            formats: [
                'align',
                'bold',
                'blockquote',
                'header',
                'image',
                'indent',
                'italic',
                'link',
                'list',
                'size',
                'strike',
                'underline',
            ],
            modules: {
                history: {
                    delay: 1000,
                    maxStack: 100,
                    userOnly: true,
                },
                toolbar: {
                    container: toolbar,
                    handlers: {
                        image() {
                            const url = window.prompt('Enter an HTTP or HTTPS image URL:');
                            const safeUrl = url ? isSafeUrl(url) : null;

                            if (!safeUrl) {
                                if (url !== null) {
                                    window.alert('Enter a valid HTTP or HTTPS image URL.');
                                }

                                return;
                            }

                            const range = this.quill.getSelection(true);
                            this.quill.insertEmbed(range.index, 'image', safeUrl, 'user');
                            this.quill.setSelection(range.index + 1, 0, 'silent');
                        },
                        link(value) {
                            if (!value) {
                                this.quill.format('link', false, 'user');
                                return;
                            }

                            const url = window.prompt('Enter an HTTP or HTTPS link URL:');
                            const safeUrl = url ? isSafeUrl(url) : null;

                            if (!safeUrl) {
                                if (url !== null) {
                                    window.alert('Enter a valid HTTP or HTTPS link URL.');
                                }

                                return;
                            }

                            this.quill.format('link', safeUrl, 'user');
                        },
                        list(value) {
                            const currentList = this.quill.getFormat().list;

                            this.quill.format('list', currentList === value ? false : value, 'user');
                        },
                        redo() {
                            this.quill.history.redo();
                        },
                        undo() {
                            this.quill.history.undo();
                        },
                    },
                },
            },
        });
        quill.root.lang = editorElement.lang;

        const alphaButton = toolbar.querySelector('.ql-list[value="alpha"]');
        if (alphaButton) {
            alphaButton.textContent = 'A. List';
            alphaButton.title = 'Alphabetical list';
        }

        editors.set(locale, { quill, bodyField });
    });

    const uploadPastedImages = async () => {
        const uploadUrl = form.dataset.articleImageUploadUrl;
        const csrfToken = form.querySelector('input[name="_token"]')?.value;
        const uploadedUrls = new Map();

        for (const { quill } of editors.values()) {
            const images = quill.root.querySelectorAll('img[src^="data:image/"]');

            for (const image of images) {
                const dataUrl = image.getAttribute('src');
                if (!dataUrl) {
                    continue;
                }

                const existingUrl = uploadedUrls.get(dataUrl);
                if (existingUrl) {
                    image.setAttribute('src', existingUrl);
                    continue;
                }

                if (!uploadUrl || !csrfToken) {
                    throw new Error('The article image upload is not configured.');
                }

                const imageResponse = await fetch(dataUrl);
                const imageBlob = await imageResponse.blob();
                const fileExtensions = {
                    'image/jpeg': 'jpg',
                    'image/png': 'png',
                    'image/webp': 'webp',
                };
                const extension = fileExtensions[imageBlob.type];
                if (!extension) {
                    throw new Error('Pasted images must be JPG, PNG, or WebP files.');
                }

                const imageFile = new File([imageBlob], `pasted-image.${extension}`, {
                    type: imageBlob.type,
                });
                const formData = new FormData();
                formData.append('image', imageFile);

                const response = await fetch(uploadUrl, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: formData,
                });
                const result = await response.json();
                if (!response.ok) {
                    const validationMessage = result.errors
                        ? Object.values(result.errors).flat()[0]
                        : result.message;
                    throw new Error(validationMessage || 'The pasted image could not be uploaded.');
                }

                const safeUrl = isSafeUrl(result.url);
                if (!safeUrl) {
                    throw new Error('The image upload returned an invalid URL.');
                }

                uploadedUrls.set(dataUrl, safeUrl);
                image.setAttribute('src', safeUrl);
            }
        }
    };

    form.addEventListener('submit', async (event) => {
        if (allowNextSubmit) {
            allowNextSubmit = false;
            return;
        }

        event.preventDefault();
        if (isPreparingSubmit) {
            return;
        }

        isPreparingSubmit = true;
        try {
            await uploadPastedImages();
            editors.forEach(({ quill, bodyField }) => {
                const content = document.createElement('div');
                content.innerHTML = quill.root.innerHTML;
                content.querySelectorAll('a[href]').forEach((link) => {
                    link.title = link.href;
                });
                bodyField.value = content.innerHTML;
            });

            allowNextSubmit = true;
            if (event.submitter) {
                form.requestSubmit(event.submitter);
            } else {
                form.requestSubmit();
            }
        } catch (error) {
            console.error('Unable to upload pasted article images.', error);
            window.alert(error instanceof Error ? error.message : 'The pasted image could not be uploaded.');
        } finally {
            isPreparingSubmit = false;
        }
    });

    const slugify = (value) => value
        .normalize('NFKD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-|-$/g, '') || 'article';

    const updateSearchPreviews = () => {
        form.querySelectorAll('[data-search-preview]').forEach((preview) => {
            const locale = preview.dataset.searchPreview;
            const title = form.querySelector(`#title-${locale}`);
            const excerpt = form.querySelector(`#excerpt-${locale}`);
            const seoTitle = form.querySelector(`[data-seo-title="${locale}"]`);
            const description = form.querySelector(`[data-meta-description="${locale}"]`);
            const slugField = form.querySelector(`[data-slug-field="${locale}"]`);
            const previewTitle = preview.querySelector(`[data-preview-title="${locale}"]`);
            const previewDescription = preview.querySelector(`[data-preview-description="${locale}"]`);
            const previewUrl = preview.querySelector(`[data-preview-url="${locale}"]`);

            previewTitle.textContent = seoTitle.value.trim() || title.value.trim();
            previewDescription.textContent = description.value.trim() || excerpt.value.trim();

            const slug = slugField.value.trim() ? slugify(slugField.value) : `${slugify(title.value)}-${locale}`;
            previewUrl.textContent = preview.dataset.urlPattern.replace('__slug__', encodeURIComponent(slug));
        });
    };

    form.querySelectorAll('[data-seo-title]').forEach((input) => {
        const counter = form.querySelector(`[data-seo-title-count="${input.dataset.seoTitle}"]`);
        const update = () => {
            counter.textContent = String(input.value.length);
            updateSearchPreviews();
        };

        input.addEventListener('input', update);
        update();
    });

    form.querySelectorAll('[data-meta-description]').forEach((input) => {
        const counter = form.querySelector(`[data-meta-description-count="${input.dataset.metaDescription}"]`);
        const update = () => {
            counter.textContent = String(input.value.length);
            updateSearchPreviews();
        };

        input.addEventListener('input', update);
        update();
    });

    form.querySelectorAll('[id^="title-"], [id^="excerpt-"], [data-slug-field]').forEach((input) => {
        input.addEventListener('input', updateSearchPreviews);
    });
    updateSearchPreviews();
}
