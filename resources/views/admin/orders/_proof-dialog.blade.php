<dialog class="admin-proof-dialog" data-proof-dialog aria-labelledby="admin-proof-dialog-title">
    <div class="admin-proof-dialog-header">
        <h2 class="admin-proof-dialog-title" id="admin-proof-dialog-title" data-proof-title>Payment proof</h2>
        <button class="btn btn-sm btn-outline-light" type="button" data-proof-close aria-label="Close payment proof preview" autofocus>
            <x-admin-icon name="cancelled" />
            <span>Close</span>
        </button>
    </div>
    <div class="admin-proof-dialog-stage">
        <img class="admin-proof-dialog-image" src="" alt="" data-proof-image hidden>
        <iframe class="admin-proof-dialog-frame" src="about:blank" title="Payment proof document" data-proof-frame hidden></iframe>
    </div>
    <div class="admin-proof-dialog-actions">
        <p class="admin-proof-dialog-status" role="status" aria-live="polite" data-proof-status>Use zoom to inspect an image or open the original file.</p>
        <div class="d-flex flex-wrap gap-2">
            <button class="btn btn-sm btn-outline-light" type="button" data-proof-zoom hidden aria-pressed="false">
                <x-admin-icon name="zoom" />
                <span>Zoom</span>
            </button>
            <a class="btn btn-sm btn-light" href="#" target="_blank" rel="noopener noreferrer" data-proof-open-original>
                <x-admin-icon name="external" />
                <span>Open original</span>
            </a>
        </div>
    </div>
</dialog>

<script>
    (() => {
        const dialog = document.querySelector('[data-proof-dialog]');
        const image = dialog.querySelector('[data-proof-image]');
        const frame = dialog.querySelector('[data-proof-frame]');
        const title = dialog.querySelector('[data-proof-title]');
        const status = dialog.querySelector('[data-proof-status]');
        const zoomButton = dialog.querySelector('[data-proof-zoom]');
        const originalLink = dialog.querySelector('[data-proof-open-original]');

        const resetPreview = () => {
            image.classList.remove('is-zoomed');
            image.hidden = true;
            image.removeAttribute('src');
            image.alt = '';
            frame.hidden = true;
            frame.src = 'about:blank';
            zoomButton.hidden = true;
            zoomButton.setAttribute('aria-pressed', 'false');
            zoomButton.querySelector('span').textContent = 'Zoom';
        };

        document.addEventListener('click', (event) => {
            const trigger = event.target.closest('[data-proof-open]');
            if (!trigger) {
                return;
            }

            const proofUrl = trigger.dataset.proofUrl;
            if (!proofUrl) {
                throw new Error('Payment proof preview is missing its URL.');
            }

            resetPreview();
            title.textContent = trigger.dataset.proofTitle || 'Payment proof';
            originalLink.href = proofUrl;

            if (trigger.dataset.proofKind === 'image') {
                image.src = proofUrl;
                image.alt = trigger.dataset.proofAlt || 'Payment proof';
                image.hidden = false;
                zoomButton.hidden = false;
                status.textContent = 'Select the image or use Zoom to inspect it.';
            } else {
                frame.src = proofUrl;
                frame.hidden = false;
                status.textContent = 'Document preview. Open the original if your browser cannot display it here.';
            }

            dialog.showModal();
        });

        dialog.querySelector('[data-proof-close]').addEventListener('click', () => dialog.close());
        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) {
                dialog.close();
            }
        });
        dialog.addEventListener('close', resetPreview);

        const toggleZoom = () => {
            const isZoomed = image.classList.toggle('is-zoomed');
            zoomButton.setAttribute('aria-pressed', String(isZoomed));
            zoomButton.querySelector('span').textContent = isZoomed ? 'Reset zoom' : 'Zoom';
            status.textContent = isZoomed ? 'Image zoomed in. Select it again to reset.' : 'Select the image or use Zoom to inspect it.';
        };

        image.addEventListener('click', toggleZoom);
        zoomButton.addEventListener('click', toggleZoom);
    })();
</script>
