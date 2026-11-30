export const createPurchaseSheetScrollLock = ({
	body,
	getScrollY,
	scrollTo,
}) => {
	let scrollPosition = null;
	let originalTop = '';

	return {
		lock() {
			if (scrollPosition !== null) {
				return;
			}

			scrollPosition = getScrollY();
			originalTop = body.style.top;
			body.style.top = `-${scrollPosition}px`;
			body.classList.add('purchase-sheet-scroll-locked');
		},

		unlock() {
			if (scrollPosition === null) {
				return;
			}

			const savedScrollPosition = scrollPosition;
			scrollPosition = null;
			body.classList.remove('purchase-sheet-scroll-locked');
			if (originalTop) {
				body.style.top = originalTop;
			} else {
				body.style.removeProperty('top');
			}
			originalTop = '';
			scrollTo(savedScrollPosition, { behavior: 'instant' });
		},
	};
};
