@php($hasCheckoutForm = ! ($total > 0 && $paymentMethods->isEmpty()))
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ __('store.checkout_title') }} | Meoxstore</title>
    <link href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
    @vite([
        'resources/css/app.css',
        'resources/css/fontawesome.css',
        'resources/css/templatemo-lugx-gaming.css',
        'resources/css/owl.css',
        'resources/css/animate.css',
        'resources/js/app.js',
    ])
    <style>
        .checkout-layout { align-items: start; display: grid; gap: 24px; grid-template-columns: minmax(0, 1.1fr) minmax(340px, .9fr); margin: 34px auto 40px; max-width: 1080px; }
        .checkout-review-section { grid-column: 1; grid-row: 1; }
        .checkout-contact-section { grid-column: 2; grid-row: 1; }
        .checkout-section { background: #fff; border: 1px solid #e7ebef; border-radius: 12px; padding: clamp(20px, 3vw, 28px); }
        .checkout-section h1, .checkout-section h2 { color: #182230; font-weight: 650; }
        .checkout-heading { margin-bottom: 20px; }
        .checkout-heading p { color: #77818e; font-size: 14px; margin: 4px 0 0; }
        .checkout-items { border-top: 1px solid #edf0f3; }
        .checkout-item { align-items: flex-start; border-bottom: 1px solid #edf0f3; display: flex; gap: 14px; justify-content: space-between; padding: 15px 0; }
        .checkout-item-main { align-items: flex-start; display: flex; flex: 1 1 auto; gap: 14px; min-width: 0; }
        .checkout-product-image, .checkout-product-placeholder { background: #eef2f6; border-radius: 9px; flex: 0 0 64px; height: 64px; object-fit: cover; width: 64px; }
        .checkout-product-placeholder { align-items: center; color: #7c8999; display: flex; font-size: 22px; justify-content: center; }
        .checkout-item-copy { flex: 1 1 auto; min-width: 0; }
        .checkout-item h2 { font-size: 15px; margin: 0 0 4px; overflow-wrap: anywhere; }
        .checkout-item-price { color: #1976bd; flex: 0 0 auto; font-size: 15px; padding-top: 2px; white-space: nowrap; }
        .checkout-item-description summary { color: #0071f8; cursor: pointer; font-size: 12px; font-weight: 600; list-style: none; margin-top: 8px; width: fit-content; }
        .checkout-item-description summary::-webkit-details-marker { display: none; }
        .checkout-item-description summary::after { content: ' +'; }
        .checkout-item-description[open] summary::after { content: ' −'; }
        .checkout-item-description p { background: #f7f8fb; border-radius: 8px; color: #637083; font-size: 13px; line-height: 1.6; margin: 8px 0 0; overflow-wrap: anywhere; padding: 10px 12px; white-space: pre-line; }
        .checkout-total { align-items: center; display: flex; justify-content: space-between; padding-top: 18px; }
        .checkout-total strong { color: #182230; font-size: 20px; }
        .checkout-contact-note { color: #77818e; font-size: 13px; line-height: 1.6; margin: -6px 0 18px; }
        .checkout-contact-fields { display: grid; gap: 10px; margin-bottom: 16px; }
        .checkout-contact-fields .form-label { font-size: 12px; font-weight: 600; margin-bottom: 4px; }
        .checkout-contact-fields .form-control { border-radius: 8px; font-size: 14px; min-height: 38px; padding: 7px 10px; }
        .checkout-contact-fields .form-text { font-size: 12px; margin-top: 3px; }
        .payment-method { align-items: center; background: #fff; border: 1px solid #e7ebef; border-radius: 9px; cursor: pointer; display: flex; min-height: 64px; padding: 10px 14px; transition: border-color .15s, background-color .15s; }
        .payment-method:has(input:checked) { background: #f3f8ff; border-color: #4d9ce0; }
        .payment-method + .payment-method { margin-top: 9px; }
        .payment-method-choice { align-items: center; display: flex; gap: 14px; width: 100%; }
        .payment-method-choice input { flex: 0 0 auto; margin: 0; }
        .payment-method-logo { flex: 0 0 44px; height: 30px; object-fit: contain; width: 44px; }
        .payment-method-copy { display: grid; gap: 3px; }
        .payment-method-name { color: #182230; font-size: 15px; }
        .checkout-action-bar { background: rgba(255, 255, 255, .98); border-top: 1px solid #e6eaef; bottom: var(--keyboard-inset, 0px); box-shadow: 0 -5px 20px rgba(24, 34, 48, .08); display: none; left: 0; padding: 12px 0 calc(12px + env(safe-area-inset-bottom, 0px)); position: fixed; right: 0; z-index: 1030; }
        .checkout-action-inner { align-items: center; display: flex; gap: 20px; justify-content: space-between; margin: 0 auto; max-width: 1080px; padding: 0 20px; }
        .checkout-action-total { display: grid; gap: 2px; min-width: 0; }
        .checkout-action-total-label { color: #697586; font-size: 12px; }
        .checkout-action-total strong { color: #182230; font-size: 20px; line-height: 1.25; }
        .checkout-submit { background: #009b69; border: 0; border-radius: 9px; color: #fff; font-weight: 650; min-height: 48px; min-width: 180px; padding: 0 22px; white-space: nowrap; }
        .checkout-submit:hover { background: #00845a; color: #fff; }
        .checkout-submit:focus-visible { box-shadow: 0 0 0 3px rgba(0, 155, 105, .25); outline: 0; }
        .store-closed-warning { background: #fff7e8; border: 1px solid #f6d79c; border-radius: 10px; color: #7a4b00; font-size: 14px; line-height: 1.55; margin: 16px auto 0; max-width: 1080px; padding: 12px 16px; }
        .page-heading.header-text { border-radius: 0 0 56px 56px; padding: 108px 0 22px; }
        .page-heading.header-text h3 { font-size: 26px; margin: 10px 0; }
        @media (max-width: 767.98px) {
            .checkout-action-bar { display: block; }
            .checkout-submit-desktop { display: none; }
            body.has-checkout-action-bar { padding-bottom: calc(80px + env(safe-area-inset-bottom, 0px)); }
            .checkout-item { gap: 10px; }
            .checkout-item-main { gap: 10px; }
            .checkout-item-price { font-size: 14px; }
            body.has-checkout-action-bar .storefront-whatsapp-float {
                bottom: calc(84px + env(safe-area-inset-bottom, 0px) + var(--keyboard-inset, 0px));
                height: 48px;
                right: 16px;
                width: 48px;
            }
        }
        @media (min-width: 576px) and (max-width: 767.98px) { .checkout-layout { gap: 16px; grid-template-columns: repeat(2, minmax(0, 1fr)); } .checkout-section { padding: 16px; } }
        @media (max-width: 575.98px) {
            .checkout-layout { gap: 12px; grid-template-columns: 1fr; margin: 12px auto 24px; }
            .checkout-review-section { grid-column: 1; grid-row: 2; }
            .checkout-contact-section { grid-column: 1; grid-row: 1; }
            .checkout-section { border-radius: 10px; padding: 14px; }
            .checkout-heading { margin-bottom: 14px; }
            .checkout-heading p { font-size: 13px; }
            .checkout-contact-note { font-size: 12px; line-height: 1.45; margin: 2px 0 12px; }
            .checkout-contact-fields { gap: 9px; margin-bottom: 14px; }
            .checkout-item { gap: 8px; padding: 11px 0; }
            .checkout-item-main { gap: 9px; }
            .checkout-product-image, .checkout-product-placeholder { flex-basis: 54px; height: 54px; width: 54px; }
            .checkout-item h2 { font-size: 14px; }
            .checkout-item-price { font-size: 13px; }
            .checkout-total { padding-top: 14px; }
            .checkout-total strong { font-size: 17px; }
            .payment-method { min-height: 54px; padding: 8px 10px; }
            .payment-method-choice { gap: 10px; }
            .checkout-action-bar { padding: 8px 0 calc(8px + env(safe-area-inset-bottom, 0px)); }
            .checkout-action-inner { gap: 10px; padding: 0 12px; }
            .checkout-action-total-label { font-size: 11px; }
            .checkout-action-total strong { font-size: 18px; }
            .checkout-submit { min-height: 44px; min-width: 132px; padding: 0 14px; }
            body.has-checkout-action-bar { padding-bottom: calc(72px + env(safe-area-inset-bottom, 0px)); }
            body.has-checkout-action-bar .storefront-whatsapp-float {
                bottom: calc(68px + env(safe-area-inset-bottom, 0px) + var(--keyboard-inset, 0px));
            }
        }
        @media (max-width: 575.98px) { .page-heading.header-text { padding: 120px 0 18px; } .page-heading.header-text h3 { font-size: 22px; } }
    </style>
</head>
<body class="storefront-page {{ $hasCheckoutForm ? 'has-checkout-action-bar' : '' }}">
    <x-storefront-header />
    <div class="page-heading header-text">
        <div class="container"><div class="row"><div class="col-lg-12">
            <h3>{{ __('store.checkout_title') }}</h3>
            <span class="breadcrumb"><a href="{{ route('home') }}">{{ __('store.home') }}</a> &gt; <a href="{{ route('cart.index') }}">{{ __('store.cart') }}</a> &gt; {{ __('store.checkout') }}</span>
        </div></div></div>
    </div>
    <main class="container">
        @unless ($storeSetting->is_online)
            <div class="store-closed-warning" role="status">{{ __('store.store_closed_warning') }}</div>
        @endunless
        <div class="checkout-layout">
            <section class="checkout-section checkout-contact-section">
                @if ($errors->any() && ! $errors->has('customer_email') && ! $errors->has('customer_phone'))
                    <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
                @endif
                @if ($qrisUnavailableForCurrency && $totalCurrency !== 'myr')
                    <div class="alert alert-info" role="status" data-qris-warning>{{ __('store.checkout_idr_qris_warning') }}</div>
                @endif
                @if ($total > 0 && $paymentMethods->isEmpty())
                    <h2 class="h5 mb-3">{{ __('store.choose_payment_method') }}</h2>
                    <div class="alert alert-warning mb-0">{{ __('store.payment_methods_unavailable') }}</div>
                @else
                    <form id="checkout-form" method="POST" action="{{ route('checkout.store') }}" data-checkout-form>
                        @csrf
                        <input type="hidden" name="buyer_timezone" value="" data-buyer-timezone>
                        <div class="checkout-heading">
                            <h2 class="h5 mb-1">{{ __('store.customer_contact') }}</h2>
                            <p class="checkout-contact-note">{{ __('store.checkout_contact_note') }}</p>
                        </div>
                        <div class="checkout-contact-fields">
                            <div>
                                <label class="form-label" for="customer-email">{{ __('store.email') }}</label>
                                <input class="form-control @error('customer_email') is-invalid @enderror" id="customer-email" name="customer_email" type="email" value="{{ old('customer_email', $customerEmail) }}" maxlength="255" autocomplete="email" @if ($errors->has('customer_email')) aria-invalid="true" aria-describedby="customer-email-error" data-checkout-focus-error @endif>
                                <div class="form-text">{{ __('store.checkout_email_required_note') }}</div>
                                @error('customer_email')<div class="invalid-feedback" id="customer-email-error" role="alert">{{ $message }}</div>@enderror
                            </div>
                            <div>
                                <label class="form-label" for="customer-phone">{{ __('store.phone') }}</label>
                                <input class="form-control @error('customer_phone') is-invalid @enderror" id="customer-phone" name="customer_phone" type="tel" value="{{ old('customer_phone', $customerPhone) }}" maxlength="40" autocomplete="tel" @if ($errors->has('customer_phone') && ! $errors->has('customer_email')) aria-invalid="true" aria-describedby="customer-phone-error" data-checkout-focus-error @endif>
                                @error('customer_phone')<div class="invalid-feedback" id="customer-phone-error" role="alert">{{ $message }}</div>@enderror
                            </div>
                        </div>
                        @if ($total > 0)
                            <h2 class="h5 mb-3">{{ __('store.choose_payment_method') }}</h2>
                            @if ($totalCurrency === 'idr' && $paymentMethods->contains(fn (array $paymentMethod) => $paymentMethod['setting']->type === 'qris'))
                                <div class="alert alert-danger" role="status" data-qris-warning>{{ __('store.checkout_malaysia_qris_warning') }}</div>
                            @endif
                            <div>
                                @foreach ($paymentMethods as $paymentMethod)
                                    @php($paymentSetting = $paymentMethod['setting'])
                                    <label class="payment-method">
                                        <span class="payment-method-choice">
                                            <input class="form-check-input" type="radio" name="payment_method_id" value="{{ $paymentSetting->id }}" data-payment-is-tng="{{ $paymentSetting->isTng() ? 'true' : 'false' }}" data-payment-display-amount="{{ $paymentMethod['currencySymbol'] }} {{ number_format($paymentMethod['amount'], $paymentMethod['currency'] === 'idr' ? 0 : 2, ',', '.') }}" @checked(old('payment_method_id') == $paymentSetting->id) required>
                                            @if ($paymentSetting->logo_path)
                                                <img class="payment-method-logo" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($paymentSetting->logo_path) }}" alt="">
                                            @endif
                                            <span class="payment-method-copy">
                                                <strong class="payment-method-name">{{ $paymentSetting->name ?: $paymentSetting->bank_name }}</strong>
                                            </span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        @else
                            <div class="alert alert-success" role="status">{{ __('store.no_payment_required') }}</div>
                        @endif
                        <button class="btn checkout-submit checkout-submit-desktop w-100 mt-4" type="submit">{{ __('store.place_order') }}</button>
                    </form>
                @endif
            </section>
            <section class="checkout-section checkout-review-section">
                <div class="checkout-heading">
                    <h1 class="h4 mb-0">{{ __('store.checkout_review') }}</h1>
                    <p>{{ __('store.checkout_title') }}</p>
                </div>
                <div class="checkout-items">
                    @foreach ($items as $item)
                        <article class="checkout-item">
                            <div class="checkout-item-main">
                                @if ($item['variant']->product->image)
                                    <img class="checkout-product-image" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($item['variant']->product->image) }}" alt="{{ $item['variant']->product->localizedName() }}">
                                @else
                                    <span class="checkout-product-placeholder" aria-hidden="true"><i class="fa fa-gamepad"></i></span>
                                @endif
                                <div class="checkout-item-copy">
                                    <h2>{{ $item['variant']->product->localizedName() }}</h2>
                                    <span class="text-secondary small">{{ $item['variant']->name }} × {{ $item['quantity'] }}</span>
                                    @if (filled($item['variant']->product->description))
                                        <details class="checkout-item-description">
                                            <summary>{{ __('store.description') }}</summary>
                                            <p>{{ $item['variant']->product->description }}</p>
                                        </details>
                                    @endif
                                </div>
                            </div>
                            <strong class="checkout-item-price" data-checkout-amount data-default-display="{{ $item['currencySymbol'] }} {{ number_format($item['displaySubtotal'], $item['currency'] === 'idr' ? 0 : 2, ',', '.') }}" data-tng-display="RM {{ number_format($item['tngSubtotal'], 2, ',', '.') }}">{{ $item['currencySymbol'] }} {{ number_format($item['displaySubtotal'], $item['currency'] === 'idr' ? 0 : 2, ',', '.') }}</strong>
                        </article>
                    @endforeach
                </div>
                <div class="mt-4">
                    <form class="row g-2 align-items-end" method="POST" action="{{ route('checkout.coupon.store') }}">
                        @csrf
                        <div class="col">
                            <label class="form-label mb-1" for="coupon-code">{{ __('store.coupon_code') }}</label>
                            <input class="form-control @error('coupon_code') is-invalid @enderror" id="coupon-code" name="coupon_code" value="{{ old('coupon_code', $couponCodeInput) }}" maxlength="40" autocomplete="off">
                            @error('coupon_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-auto">
                            <button class="btn btn-outline-primary" type="submit">{{ __('store.apply_coupon') }}</button>
                        </div>
                    </form>
                    @if ($couponUnavailable)
                        <div class="alert alert-warning mt-2 mb-0" role="status">{{ __('store.coupon_unavailable') }}</div>
                    @endif
                    @if ($coupon)
                        <div class="align-items-center d-flex flex-wrap gap-2 mt-2">
                            <span class="small text-success">{{ __('store.coupon_applied') }} <strong>{{ $coupon->code }}</strong></span>
                            <form method="POST" action="{{ route('checkout.coupon.destroy') }}">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-link p-0 text-danger" type="submit">{{ __('store.remove_coupon') }}</button>
                            </form>
                        </div>
                    @endif
                </div>
                <div class="checkout-total">
                    <span>{{ __('store.subtotal') }}</span>
                    <strong data-checkout-amount data-default-display="{{ $totalCurrencySymbol }} {{ number_format((float) $subtotal, $totalCurrency === 'idr' ? 0 : 2, ',', '.') }}" data-tng-display="RM {{ number_format((float) $tngSubtotal, 2, ',', '.') }}">{{ $totalCurrencySymbol }} {{ number_format((float) $subtotal, $totalCurrency === 'idr' ? 0 : 2, ',', '.') }}</strong>
                </div>
                @if ($coupon && $couponDiscountInIdr > 0)
                    <div class="checkout-total pt-2">
                        <span>{{ __('store.coupon_discount') }}</span>
                        <strong>− <span data-checkout-amount data-default-display="{{ $totalCurrencySymbol }} {{ number_format((float) $couponDiscount, $totalCurrency === 'idr' ? 0 : 2, ',', '.') }}" data-tng-display="RM {{ number_format((float) $tngCouponDiscount, 2, ',', '.') }}">{{ $totalCurrencySymbol }} {{ number_format((float) $couponDiscount, $totalCurrency === 'idr' ? 0 : 2, ',', '.') }}</span></strong>
                    </div>
                @endif
                <div class="checkout-total">
                    <span>{{ __('store.total') }}</span>
                    <strong data-checkout-amount data-default-display="{{ $totalCurrencySymbol }} {{ number_format((float) $total, $totalCurrency === 'idr' ? 0 : 2, ',', '.') }}" data-tng-display="RM {{ number_format((float) $tngPaymentAmount, 2, ',', '.') }}">{{ $totalCurrencySymbol }} {{ number_format((float) $total, $totalCurrency === 'idr' ? 0 : 2, ',', '.') }}</strong>
                </div>
                <a class="btn btn-link px-0 mt-2 text-decoration-none" href="{{ route('cart.index') }}">← {{ __('store.back_to_cart') }}</a>
            </section>
        </div>
    </main>
    @if ($hasCheckoutForm)
        <div class="checkout-action-bar" data-viewport-action-bar role="region" aria-label="{{ __('store.total') }}">
            <div class="checkout-action-inner">
                <div class="checkout-action-total">
                    <span class="checkout-action-total-label">{{ __('store.total') }}</span>
                    <strong data-checkout-amount data-default-display="{{ $totalCurrencySymbol }} {{ number_format((float) $total, $totalCurrency === 'idr' ? 0 : 2, ',', '.') }}" data-tng-display="RM {{ number_format((float) $tngPaymentAmount, 2, ',', '.') }}">{{ $totalCurrencySymbol }} {{ number_format((float) $total, $totalCurrency === 'idr' ? 0 : 2, ',', '.') }}</strong>
                </div>
                <button class="btn checkout-submit" type="submit" form="checkout-form">{{ __('store.place_order') }}</button>
            </div>
        </div>
    @endif
    <x-storefront-footer />
    <script>
        (() => {
            const invalidField = document.querySelector('[data-checkout-focus-error]');

            if (!invalidField) {
                return;
            }

            invalidField.scrollIntoView({ behavior: 'smooth', block: 'center' });
            invalidField.focus({ preventScroll: true });
        })();
    </script>
    <script src="{{ asset('vendor/jquery/jquery.min.js') }}"></script>
    <script src="{{ asset('vendor/bootstrap/js/bootstrap.min.js') }}"></script>
</body>
</html>
