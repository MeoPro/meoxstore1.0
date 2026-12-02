import { shouldHideHeader, shouldShowHeader } from './storefront-header-visibility';

export function initializeBlogHeader() {
    const header = document.querySelector('body.blog-storefront-page > header');
    const headerText = document.querySelector('.header-text');

    if (!header || !headerText) {
        return;
    }

    let previousScroll = window.scrollY;
    const updateHeader = () => {
        const scroll = window.scrollY;
        const threshold = headerText.offsetHeight - header.offsetHeight;

        header.classList.toggle('background-header', scroll >= threshold);

        if (shouldShowHeader(scroll, previousScroll)) {
            header.classList.remove('header-hidden');
        } else if (shouldHideHeader(scroll, previousScroll, header.offsetHeight)) {
            header.classList.add('header-hidden');
        }

        previousScroll = scroll;
    };

    updateHeader();
    window.addEventListener('scroll', updateHeader, { passive: true });
}
