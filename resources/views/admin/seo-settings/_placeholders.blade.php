<div class="col-12">
    <h2 class="fs-6 fw-semibold mb-2">Available placeholders</h2>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-2">
            <tbody>
                @foreach ($placeholderDescriptions as $placeholder => $description)
                    <tr>
                        <td><code>{{ $placeholder }}</code></td>
                        <td>{{ $description }}</td>
                        <td class="text-end"><button class="btn btn-sm btn-outline-secondary" type="button" data-copy-seo-placeholder="{{ $placeholder }}">Copy</button></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <datalist id="seo-template-placeholders">
        @foreach ($placeholderDescriptions as $placeholder => $description)
            <option value="{{ $placeholder }}">{{ $description }}</option>
        @endforeach
    </datalist>
    <p class="form-text mb-0" data-seo-template-status role="status">Use exact tokens without spaces inside braces. Unknown placeholders are rejected when saving.</p>
</div>

<script>
    (() => {
        const values = {
            product_name: 'Joki Pedang',
            game_name: 'Blox Fruits',
            item_category: 'Joki',
            subcategory_name: 'Joki Pedang',
            month: new Intl.DateTimeFormat('id-ID', { month: 'long' }).format(new Date()),
            year: String(new Date().getFullYear()),
        };
        const status = document.querySelector('[data-seo-template-status]');

        document.querySelectorAll('[data-seo-template-input]').forEach((input) => {
            const preview = document.querySelector(`[data-seo-template-preview="${input.dataset.seoTemplateInput}"]`);
            if (!preview) {
                return;
            }

            const updatePreview = () => {
                preview.textContent = input.value.replace(/\{([^{}]+)\}/g, (placeholder, key) => values[key] ?? placeholder);
            };

            input.addEventListener('input', updatePreview);
            updatePreview();
        });

        document.querySelectorAll('[data-copy-seo-placeholder]').forEach((button) => {
            button.addEventListener('click', () => {
                if (!navigator.clipboard?.writeText) {
                    status.textContent = 'Clipboard access is unavailable in this browser.';
                    return;
                }

                navigator.clipboard.writeText(button.dataset.copySeoPlaceholder)
                    .then(() => {
                        status.textContent = `${button.dataset.copySeoPlaceholder} copied.`;
                    })
                    .catch(() => {
                        status.textContent = 'Unable to copy the placeholder.';
                    });
            });
        });
    })();
</script>
