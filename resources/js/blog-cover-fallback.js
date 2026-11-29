export function initializeBlogCoverFallbacks(images = document.querySelectorAll('img[data-blog-cover]')) {
    images.forEach((image) => {
        const applyFallback = () => {
            if (image.dataset.blogFallbackApplied === 'true') {
                return;
            }

            image.dataset.blogFallbackApplied = 'true';
            image.src = image.dataset.fallbackSrc;
        };

        image.addEventListener('error', applyFallback);

        if (image.complete && image.naturalWidth === 0) {
            applyFallback();
        }
    });
}
