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
        const timeZone = element.dataset.timezone;
        const formatter = timeZone
            ? new Intl.DateTimeFormat(undefined, {
                year: 'numeric',
                month: 'short',
                day: 'numeric',
                hour: 'numeric',
                minute: '2-digit',
                timeZoneName: 'short',
                timeZone,
            })
            : localDateTimeFormatter;
        element.textContent = formatter.format(date);
    }
});
