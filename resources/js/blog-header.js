export function initializeBlogHeader() {
    const header = document.querySelector('body.blog-storefront-page > header');
    const headerText = document.querySelector('.header-text');

    if (!header || !headerText) {
        return;
    }

    const updateHeader = () => {
        const scroll = window.scrollY;
        const threshold = headerText.offsetHeight - header.offsetHeight;

        header.classList.toggle('background-header', scroll >= threshold);
    };

    updateHeader();
    window.addEventListener('scroll', updateHeader, { passive: true });
}
