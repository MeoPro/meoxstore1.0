import './bootstrap';
import './custom';

const buyerTimezone = Intl.DateTimeFormat().resolvedOptions().timeZone;
document.querySelectorAll('[data-buyer-timezone]').forEach((input) => {
    input.value = buyerTimezone;
});

const localDateTimeFormatter = new Intl.DateTimeFormat(undefined, {
    year: 'numeric',
    month: 'short',
    day: 'numeric',
    hour: 'numeric',
    minute: '2-digit',
    timeZoneName: 'short',
});

const checkoutForm = document.querySelector('[data-checkout-form]');
const checkoutSubmitAmount = checkoutForm?.querySelector('[data-checkout-submit-amount]');
const qrisWarnings = document.querySelectorAll('[data-qris-warning]');
checkoutForm?.querySelectorAll('input[name="payment_method_id"]').forEach((input) => {
    const updateCheckoutAmounts = () => {
        if (!input.checked) {
            return;
        }

        const isTngPayment = input.dataset.paymentIsTng === 'true';
        document.querySelectorAll('[data-checkout-amount]').forEach((element) => {
            element.textContent = isTngPayment
                ? element.dataset.tngDisplay
                : element.dataset.defaultDisplay;
        });
        qrisWarnings.forEach((warning) => {
            warning.hidden = isTngPayment;
        });

        if (input.checked && checkoutSubmitAmount) {
            checkoutSubmitAmount.textContent = input.dataset.paymentDisplayAmount;
        }
    };

    input.addEventListener('change', updateCheckoutAmounts);
    if (input.checked) {
        updateCheckoutAmounts();
    }
});

document.querySelectorAll('time[data-local-time]').forEach((element) => {
    const date = new Date(element.dateTime);

    if (!Number.isNaN(date.getTime())) {
        element.textContent = localDateTimeFormatter.format(date);
    }
});

document.querySelectorAll('[data-payment-countdown]').forEach((countdown) => {
    const deadline = Date.parse(countdown.dataset.deadline);
    const value = countdown.querySelector('[data-payment-countdown-value]');

    if (!Number.isFinite(deadline) || !value) {
        console.error('Unable to start payment countdown: invalid deadline or display element.');
        return;
    }

    let intervalId;
    const updateCountdown = () => {
        const remainingSeconds = Math.max(0, Math.ceil((deadline - Date.now()) / 1000));

        if (remainingSeconds === 0) {
            value.textContent = countdown.dataset.expiredLabel;
            countdown.closest('.order-card')
                ?.querySelector('[data-payment-proof-form]')
                ?.querySelectorAll('input, button')
                .forEach((element) => {
                    element.disabled = true;
                });
            window.clearInterval(intervalId);
            return;
        }

        const hours = Math.floor(remainingSeconds / 3600);
        const minutes = Math.floor((remainingSeconds % 3600) / 60);
        const seconds = remainingSeconds % 60;

        value.textContent = [hours, minutes, seconds]
            .map((part) => String(part).padStart(2, '0'))
            .join(':');
    };

    intervalId = window.setInterval(updateCountdown, 1000);
    updateCountdown();
});
