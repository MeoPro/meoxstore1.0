export const createPurchaseSheetScrollLock = ({
	body,
	getScrollY,
	requestAnimationFrame,
	scrollTo,
}) => {
	let scrollPosition = null;

	return {
		lock() {
			if (scrollPosition !== null) {
				return;
			}

			scrollPosition = getScrollY();
			body.style.top = `-${scrollPosition}px`;
			body.classList.add('purchase-sheet-scroll-locked');
		},

		unlock(focusTarget) {
			if (scrollPosition === null) {
				return;
			}

			const savedScrollPosition = scrollPosition;
			scrollPosition = null;
			body.classList.remove('purchase-sheet-scroll-locked');
			body.style.removeProperty('top');

			requestAnimationFrame(() => {
				if (focusTarget?.isConnected) {
					focusTarget.focus({ preventScroll: true });
				}

				scrollTo(savedScrollPosition);
			});
		},
	};
};
