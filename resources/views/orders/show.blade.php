<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('store.order_details') }} {{ $order->publicNumber() }} | Meoxstore</title>
    @if (! in_array($order->status, ['completed', 'cancelled'], true))
        <meta http-equiv="refresh" content="60">
    @endif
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
        body.order-detail-page { background: #f3f6fa; font-size: 14px; }
        .order-page { margin: 0 auto; max-width: 1160px; padding: 126px 16px 64px; }
        .order-topline { align-items: center; display: flex; gap: 12px; margin-bottom: 20px; }
        .order-back { align-items: center; background: #fff; border: 1px solid #b9d4fa; border-radius: 11px; color: #2877c9; display: inline-flex; flex: 0 0 44px; height: 44px; justify-content: center; text-decoration: none; transition: background .18s ease, transform .18s ease; width: 44px; }
        .order-back:hover { background: #eaf3ff; color: #1b5fa9; transform: translateX(-2px); }
        .order-topline h1 { color: #172b4d; font-size: clamp(19px, 3.2vw, 24px); font-weight: 700; letter-spacing: -.025em; margin: 0; }
        .order-layout { align-items: start; display: grid; gap: 20px; grid-template-columns: minmax(0, 1.35fr) minmax(300px, .85fr); }
        .order-main-column, .order-side-column { display: grid; gap: 16px; min-width: 0; }
        .order-card { animation: order-enter .38s ease both; background: #fff; border: 1px solid #e5eaf1; border-radius: 14px; box-shadow: 0 6px 20px rgba(28, 48, 75, .045); padding: clamp(17px, 2.5vw, 24px); }
        body.order-detail-page .order-card h2 { color: #1c2c43; font-size: 15px !important; font-weight: 650; line-height: 1.35 !important; margin-bottom: 10px; }
        .order-card-heading { align-items: center; display: flex; flex-wrap: wrap; gap: 10px; justify-content: space-between; margin-bottom: 13px; }
        .order-status-pill { background: #eaf2ff; border-radius: 999px; color: #2468b5; font-size: 11px; font-weight: 650; padding: 6px 10px; }
        .order-status-pill.is-success { background: #e8f7ef; color: #16834a; }
        .order-status-pill.is-warning { background: #fff5df; color: #a96300; }
        .order-status-pill.is-danger { background: #ffeded; color: #b42318; }
        .order-timeline { align-items: flex-start; display: grid; grid-template-columns: repeat(4, 1fr); margin: 24px 0; }
        .order-step { color: #8b96a6; font-size: 11px; font-weight: 550; position: relative; text-align: center; }
        .order-step:not(:last-child)::after { background: #e1e7ef; content: ""; height: 3px; left: calc(50% + 17px); position: absolute; right: calc(-50% + 17px); top: 14px; }
        .order-step.is-done:not(:last-child)::after { background: #347bd1; }
        .order-step-dot { align-items: center; background: #e9edf2; border-radius: 50%; color: #8792a1; display: flex; font-size: 12px; height: 29px; justify-content: center; margin: 0 auto 8px; position: relative; width: 29px; z-index: 1; }
        .order-step.is-done { color: #24364e; }
        .order-step.is-done .order-step-dot { background: #347bd1; color: #fff; }
        .order-meta { border-top: 1px solid #edf0f4; display: grid; gap: 12px; padding-top: 17px; }
        .order-meta-row { align-items: center; display: flex; flex-wrap: wrap; gap: 8px 18px; justify-content: space-between; }
        .order-meta-label { color: #7d899a; }
        .order-number-value { align-items: center; display: inline-flex; font-weight: 650; gap: 8px; }
        .copy-order-number { background: transparent; border: 0; color: #2877c9; padding: 2px 5px; }
        .order-details-disclosure { margin-top: 8px; }
        .order-details-disclosure > summary { color: #2877c9; cursor: pointer; font-weight: 650; list-style: none; width: fit-content; }
        .order-details-disclosure > summary::-webkit-details-marker { display: none; }
        .order-details-disclosure > summary::after { content: ' +'; }
        .order-details-disclosure[open] > summary::after { content: ' −'; }
        .order-details-disclosure > p { background: #f7f8fb; border-radius: 8px; color: #637083; line-height: 1.6; margin: 8px 0 0; overflow-wrap: anywhere; padding: 10px 12px; white-space: pre-line; }
        .order-item { align-items: center; border-bottom: 1px solid #edf0f4; display: flex; gap: 12px; justify-content: space-between; padding: 12px 0; }
        .order-product-image, .order-product-placeholder { background: #eef2f6; border-radius: 9px; flex: 0 0 56px; height: 56px; object-fit: cover; width: 56px; }
        .order-product-placeholder { align-items: center; color: #7c8999; display: flex; font-size: 22px; justify-content: center; }
        .order-item-info { min-width: 0; }
        .order-item-info span { display: block; }
        .order-item-info { font-size: 13px; line-height: 1.5; }
        .order-item-info .fw-semibold, .order-item > strong { font-size: 13px; }
        .order-review h3 { font-size: 15px; font-weight: 650; }
        .order-total { align-items: center; border-top: 1px solid #edf0f4; display: flex; font-size: 15px; justify-content: space-between; padding-top: 14px; }
        .order-total strong { color: #e36b29; }
        .payment-card { background: #f8fafc; border: 1px solid #edf0f4; border-radius: 12px; margin-top: 14px; padding: 15px; }
        .payment-card p { font-size: 13px; }
        .order-note { color: #778397; font-size: 13px; line-height: 1.55; }
        .order-review { border-top: 1px solid #edf0f4; margin-top: 16px; padding-top: 16px; }
        .order-review .form-control { border-color: #dfe5ec; border-radius: 9px; }
        .order-rating { display: flex; flex-direction: row-reverse; gap: 5px; justify-content: flex-end; margin: 4px 0 14px; }
        .order-rating input { height: 1px; opacity: 0; position: absolute; width: 1px; }
        .order-rating label { color: #cbd3de; cursor: pointer; font-size: 30px; line-height: 1; transition: color .15s ease, transform .15s ease; }
        .order-rating label:hover, .order-rating label:hover ~ label,
        .order-rating input:checked ~ label { color: #f2a900; }
        .order-rating label:hover { transform: scale(1.12); }
        .order-rating input:focus-visible + label { outline: 3px solid #7aa7e8; outline-offset: 4px; }
        .payment-details-list { display: grid; gap: 0; margin: 12px 0 18px; }
        .payment-detail-row { align-items: start; border-bottom: 1px solid #e8edf3; display: grid; gap: 10px; grid-template-columns: minmax(105px, .75fr) minmax(0, 1.25fr); padding: 10px 0; }
        .payment-detail-label { color: #778397; }
        .payment-detail-value { font-weight: 650; overflow-wrap: anywhere; text-align: right; }
        .payment-detail-copy { align-items: center; background: #fff; border: 1px solid #d5dfeb; border-radius: 7px; color: #2877c9; display: inline-flex; font-size: 11px; gap: 5px; line-height: 1; padding: 6px 8px; }
        .payment-detail-copy:hover { background: #edf5ff; border-color: #a9c8ef; }
        .payment-copy-status { display: block; }
        .payment-qr-preview { cursor: zoom-in; display: block; margin: 0 auto 12px; max-width: 100%; width: 340px; }
        .payment-qr-image { border-radius: 10px; display: block; height: auto; max-height: 360px; max-width: 100%; object-fit: contain; width: 100%; }
        .payment-qr-dialog { border: 0; border-radius: 16px; box-shadow: 0 24px 80px rgba(0, 0, 0, .3); max-height: 90vh; max-width: 90vw; overflow: visible; padding: 24px; position: relative; }
        .payment-qr-dialog::backdrop { background: rgba(15, 23, 42, .76); }
        .payment-qr-dialog img { display: block; height: auto; max-height: 82vh; max-width: 84vw; object-fit: contain; width: min(80vw, 680px); }
        .payment-qr-dialog-close { align-items: center; background: #fff; border: 1px solid #d5dfeb; border-radius: 50%; color: #344054; display: inline-flex; height: 38px; justify-content: center; position: absolute; right: 8px; top: 8px; width: 38px; z-index: 1; }
        .order-delivery-details-list { display: grid; margin: 12px 0 0; }
        .order-delivery-detail-row { align-items: flex-start; border-bottom: 1px solid #e8edf3; display: flex; gap: 8px; padding: 10px 0; }
        .order-delivery-detail-label { color: #778397; flex: 0 0 auto; }
        .order-delivery-detail-value { align-items: flex-start; display: flex; flex: 1; font-weight: 650; gap: 8px; justify-content: space-between; margin: 0; overflow-wrap: anywhere; }
        .order-delivery-detail-text { flex: 1; white-space: pre-line; }
        .order-delivery-detail-copy { align-items: center; background: #fff; border: 1px solid #d5dfeb; border-radius: 7px; color: #2877c9; display: inline-flex; flex: 0 0 auto; font-size: 11px; gap: 5px; line-height: 1; padding: 6px 8px; }
        .order-delivery-detail-copy:hover { background: #edf5ff; border-color: #a9c8ef; }
        .order-delivery-detail-copy-status { color: #5b687a; font-size: 11px; font-weight: 400; }
        .order-action { border-radius: 10px; font-weight: 650; min-height: 43px; }
        .order-detail-page .alert-info { background: #eaf5ff !important; border-color: #cfe5fa !important; color: #205176 !important; }
        @keyframes order-enter { from { opacity: 0; transform: translateY(9px); } to { opacity: 1; transform: translateY(0); } }
        @media (max-width: 767.98px) { .order-layout { grid-template-columns: 1fr; } .order-page { padding-top: 136px; } }
        @media (prefers-reduced-motion: reduce) { .order-card { animation: none; } .order-back { transition: none; } }
    </style>
</head>
<body class="order-detail-page storefront-page">
    <x-storefront-header />
    <main class="order-page">
        <div class="order-topline">
            <a class="order-back" href="{{ auth()->check() ? route('profile.edit') : route('orders.lookup') }}" aria-label="{{ __('store.back_to_orders') }}"><i class="fa fa-arrow-left" aria-hidden="true"></i></a>
            <h1>{{ __('store.order_details') }}</h1>
        </div>
        <div class="order-layout">
        <div class="order-main-column">
        <section class="order-card">
            @php
                $paymentCurrency = $paymentDetails['currency'] ?? 'idr';
                $paymentCurrencySymbol = match ($paymentCurrency) {
                    'myr' => 'RM',
                    'usd' => '$',
                    default => 'Rp',
                };
            @endphp
            @if (session('success'))
                <div class="alert alert-success" role="status">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
            @endif
            @if (session('warning'))
                <div class="alert alert-warning" role="status">{{ session('warning') }}</div>
            @endif
            <div class="order-card-heading">
                <div>
                    <h2 class="mb-1">{{ __('store.status_'.$order->status) }}</h2>
                    <p class="order-note mb-0">{{ __('store.order_refresh_hint') }}</p>
                </div>
                <span class="order-status-pill {{ $order->status === 'completed' ? 'is-success' : ($order->status === 'cancelled' ? 'is-danger' : ($order->status === 'pending' ? 'is-warning' : '')) }}">{{ __('store.status_'.$order->status) }}</span>
            </div>
            @php
                $progress = match ($order->status) {
                    'payment_submitted' => 0,
                    'payment_confirmed' => 1,
                    'completed' => $order->customer_completed_at === null ? 2 : 3,
                    default => -1,
                };
            @endphp
            <div class="order-timeline" aria-label="{{ __('store.order_progress') }}">
                @foreach (['payment_submitted', 'payment_confirmed', 'processing_delivery', 'completed'] as $step => $stepStatus)
                    <div class="order-step{{ $progress >= $step ? ' is-done' : '' }}">
                        <span class="order-step-dot"><i class="fa {{ $progress >= $step ? 'fa-check' : 'fa-circle' }}" aria-hidden="true"></i></span>
                        {{ __('store.order_step_'.$stepStatus) }}
                    </div>
                @endforeach
            </div>
            <div class="order-meta">
                <div class="order-meta-row">
                    <span class="order-meta-label">{{ __('store.order_number') }}</span>
                    <span class="order-number-value">{{ $order->publicNumber() }}
                        <button class="copy-order-number" type="button" data-copy-order="{{ $order->publicNumber() }}" aria-label="{{ __('store.copy_order_number') }}"><i class="fa fa-copy" aria-hidden="true"></i></button>
                    </span>
                </div>
                <div class="order-meta-row"><span class="order-meta-label">{{ __('store.order_date') }}</span><time datetime="{{ $order->created_at->copy()->utc()->toIso8601String() }}" data-local-time>{{ $order->created_at->copy()->utc()->format('d M Y, H:i') }} UTC</time></div>
                @if ($order->customer_completed_at)
                    <div class="order-meta-row"><span class="order-meta-label">{{ __('store.order_customer_completed_at') }}</span><time datetime="{{ $order->customer_completed_at->copy()->utc()->toIso8601String() }}" data-local-time>{{ $order->customer_completed_at->copy()->utc()->format('d M Y, H:i') }} UTC</time></div>
                @endif
            </div>
            @if ($order->status === 'completed' && $order->customer_completed_at === null)
                <form method="POST" action="{{ route('orders.complete', $order) }}" class="mt-4">
                    @csrf
                    <button class="btn btn-success order-action" type="submit">{{ __('store.confirm_order_complete') }}</button>
                    <p class="order-note mt-2 mb-0">{{ __('store.confirm_order_complete_help') }}</p>
                </form>
            @elseif ($order->customer_completed_at)
                <p class="alert alert-success mt-4 mb-0">{{ __('store.order_customer_completed') }}</p>
            @endif
        </section>
        @if (in_array($order->status, ['payment_submitted', 'payment_confirmed', 'completed'], true) || $order->messages->isNotEmpty())
            @include('components.order-conversation', [
                'order' => $order,
                'isAdmin' => false,
                'canSendMessages' => in_array($order->status, ['payment_submitted', 'payment_confirmed'], true),
            ])
        @endif
        @if (in_array($order->status, ['payment_confirmed', 'completed'], true))
            <section class="order-card">
                <h2>{{ __('store.delivery_details') }}</h2>
                @if ($order->delivery_details)
                    <dl class="order-delivery-details-list">
                        @foreach ($order->delivery_details as $deliveryDetail)
                            <div class="order-delivery-detail-row">
                                <dt class="order-delivery-detail-label">{{ $deliveryDetail['label'] }}</dt>
                                <dd class="order-delivery-detail-value">
                                    <span class="order-delivery-detail-text">{{ $deliveryDetail['value'] }}</span>
                                    <button class="order-delivery-detail-copy" type="button" data-copy-delivery-detail="{{ $deliveryDetail['value'] }}" data-copied-label="{{ __('store.copied') }}" data-copy-failed-label="{{ __('store.copy_failed') }}" aria-label="{{ __('store.copy_delivery_detail', ['label' => $deliveryDetail['label']]) }}">
                                        <i class="fa fa-copy" aria-hidden="true"></i>
                                        {{ __('store.copy') }}
                                    </button>
                                    <span class="order-delivery-detail-copy-status" role="status" aria-live="polite" hidden></span>
                                </dd>
                            </div>
                        @endforeach
                    </dl>
                @else
                    <p class="order-note mb-0">{{ $order->status === 'completed' ? __('store.delivery_details_empty') : __('store.delivery_details_waiting') }}</p>
                @endif
            </section>
        @endif
        <section class="order-card">
            <h2>{{ __('store.order_items') }}</h2>
            @foreach ($order->items as $item)
                @php
                    $productDescription = $item->product_description ?: $item->product?->description;
                @endphp
                <div class="order-item">
                    <div class="align-items-center d-flex gap-3">
                        @if ($item->product?->image)
                            <img class="order-product-image" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($item->product->image) }}" alt="{{ $item->product_name }}">
                        @else
                            <span class="order-product-placeholder" aria-hidden="true"><i class="fa fa-gamepad"></i></span>
                        @endif
                        <div class="order-item-info">
                            <span class="fw-semibold">{{ $item->product?->localizedName() ?? $item->product_name }}</span>
                            <span class="order-note">{{ $item->variant_name }} × {{ $item->quantity }}</span>
                            @if (filled($productDescription))
                                <details class="order-details-disclosure order-item-description">
                                    <summary>{{ __('store.description') }}</summary>
                                    <p>{{ $productDescription }}</p>
                                </details>
                            @endif
                        </div>
                    </div>
                    <strong>{{ $paymentCurrencySymbol }} {{ number_format($order->itemPaymentAmount($item, $paymentDetails), $paymentCurrency === 'idr' ? 0 : 2, ',', '.') }}</strong>
                </div>
            @endforeach
            @if ($order->coupon_code)
                <div class="order-total">
                    <span>{{ __('store.coupon_discount') }} ({{ $order->coupon_code }})</span>
                    <strong>− {{ $paymentCurrencySymbol }} {{ number_format($order->couponDiscountPaymentAmount($paymentDetails), $paymentCurrency === 'idr' ? 0 : 2, ',', '.') }}</strong>
                </div>
            @endif
            <div class="order-total"><span>{{ __('store.total') }}</span><strong>{{ $paymentCurrencySymbol }} {{ number_format($order->paymentAmount($paymentDetails), $paymentCurrency === 'idr' ? 0 : 2, ',', '.') }}</strong></div>
        </section>
        @if ($order->customer_completed_at)
            <section class="order-card">
                <h2>{{ __('store.product_reviews') }}</h2>
                <details class="order-details-disclosure order-review-description">
                    <summary>{{ __('store.view_details') }}</summary>
                    <p>{{ __('store.review_order_intro') }}</p>
                </details>
                @foreach ($reviewableProducts as $product)
                    @if ($reviewedProducts->has($product->id))
                        @php
                            $review = $reviewedProducts->get($product->id);
                        @endphp
                        <div class="order-review">
                            <h3 class="h6">{{ $product->localizedName() }}</h3>
                            <div class="text-warning" aria-label="{{ __('store.rating_out_of_five', ['rating' => $review->rating]) }}">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</div>
                            @if (filled($review->comment))
                                <p class="mb-0">{{ $review->comment }}</p>
                            @endif
                        </div>
                    @endif
                @endforeach
                @php
                    $productsAwaitingReview = $reviewableProducts->reject(fn ($product) => $reviewedProducts->has($product->id))->values();
                @endphp
                @if ($productsAwaitingReview->isNotEmpty())
                    <div class="alert mt-3" data-order-review-status role="status" aria-live="polite" hidden></div>
                    <form method="POST" action="{{ route('orders.reviews.batch', $order) }}" data-order-review-form data-error-text="{{ __('store.review_submission_failed') }}" data-submitting-text="{{ __('store.review_submitting') }}">
                        @csrf
                        @error('reviews')
                            <div class="alert alert-danger mt-3" role="alert">{{ $message }}</div>
                        @enderror
                        @foreach ($productsAwaitingReview as $reviewIndex => $product)
                            <div class="order-review">
                                <h3 class="h6">{{ $product->localizedName() }}</h3>
                                <input type="hidden" name="reviews[{{ $reviewIndex }}][product_id]" value="{{ $product->id }}">
                                <fieldset class="border-0 m-0 p-0">
                                    <legend class="form-label small">{{ __('store.give_stars') }}</legend>
                                    <div class="order-rating" role="radiogroup" aria-label="{{ __('store.give_stars') }}">
                                        @foreach (range(5, 1) as $rating)
                                            <input id="order-rating-{{ $product->id }}-{{ $rating }}" type="radio" name="reviews[{{ $reviewIndex }}][rating]" value="{{ $rating }}" aria-label="{{ __('store.stars', ['count' => $rating]) }}" required @checked(old('reviews.'.$reviewIndex.'.rating') == $rating)>
                                            <label for="order-rating-{{ $product->id }}-{{ $rating }}" title="{{ __('store.stars', ['count' => $rating]) }}" aria-hidden="true">★</label>
                                        @endforeach
                                    </div>
                                    @error('reviews.'.$reviewIndex.'.rating')
                                        <div class="text-danger small mb-2">{{ $message }}</div>
                                    @enderror
                                </fieldset>
                                <label class="form-label small" for="review-comment-{{ $product->id }}">{{ __('store.review') }}</label>
                                <textarea class="form-control mb-2" id="review-comment-{{ $product->id }}" name="reviews[{{ $reviewIndex }}][comment]" rows="3" maxlength="2000">{{ old('reviews.'.$reviewIndex.'.comment') }}</textarea>
                                @if (auth()->check())
                                    <div class="form-check mb-2">
                                        <input type="hidden" name="reviews[{{ $reviewIndex }}][is_anonymous]" value="0">
                                        <input class="form-check-input" id="review-anonymous-{{ $product->id }}" name="reviews[{{ $reviewIndex }}][is_anonymous]" type="checkbox" value="1" @checked(old('reviews.'.$reviewIndex.'.is_anonymous'))>
                                        <label class="form-check-label small" for="review-anonymous-{{ $product->id }}">{{ __('store.post_review_anonymously') }}</label>
                                    </div>
                                @endif
                                @error('reviews.'.$reviewIndex.'.comment')
                                    <div class="text-danger small mb-2">{{ $message }}</div>
                                @enderror
                            </div>
                        @endforeach
                        <button class="btn btn-primary order-action mt-3" type="submit" data-review-submit>{{ __('store.send_all_reviews') }}</button>
                    </form>
                @endif
            </section>
        @endif
        </div>
        <aside class="order-side-column">
            @if ($order->status === 'pending')
                <section class="order-card">
                    <h2 class="h5">{{ __('store.payment') }}</h2>
                    @php
                        $paymentDeadline = $order->paymentDeadline();
                        $remainingPaymentSeconds = max(0, $paymentDeadline->getTimestamp() - now()->getTimestamp());
                    @endphp
                    <div class="alert alert-warning mb-3"
                        data-payment-countdown
                        data-deadline="{{ $paymentDeadline->toIso8601String() }}"
                        data-expired-label="{{ __('store.payment_countdown_expired') }}"
                    >
                        <strong>{{ __('store.payment_countdown_title') }}</strong>
                        <span class="d-block fs-3 fw-bold" data-payment-countdown-value role="timer">
                            {{ sprintf('%02d:%02d:%02d', intdiv($remainingPaymentSeconds, 3600), intdiv($remainingPaymentSeconds % 3600, 60), $remainingPaymentSeconds % 60) }}
                        </span>
                        <small>{{ __('store.payment_countdown_help') }}</small>
                    </div>
                    @if ($order->contact_email || $order->contact_phone)
                        <div class="mb-3">
                            <strong>{{ __('store.customer_contact') }}</strong>
                            @if ($order->contact_email)
                                <div>{{ $order->contact_email }}</div>
                            @endif
                            @if ($order->contact_phone)
                                <div>{{ $order->contact_phone }}</div>
                            @endif
                        </div>
                    @endif
                    @if ($paymentDetails && (($paymentDetails['name'] ?? $paymentDetails['bank_name'] ?? null) || ($paymentDetails['qr_code_path'] ?? null)))
                        <p class="mb-1">{{ __('store.transfer_to') }}:</p>
                        <div class="payment-details-list">
                            <div class="payment-detail-row">
                                <span class="payment-detail-label">{{ __('store.payment') }}</span>
                                <span class="payment-detail-value">{{ $paymentDetails['name'] ?? $paymentDetails['bank_name'] ?? '—' }}</span>
                            </div>
                            @if ($paymentDetails['account_name'] ?? null)
                                <div class="payment-detail-row"><span class="payment-detail-label">{{ __('store.account_name') }}</span><span class="payment-detail-value">{{ $paymentDetails['account_name'] }}</span></div>
                            @endif
                            @if ($paymentDetails['account_number'] ?? null)
                                <div class="payment-detail-row">
                                    <span class="payment-detail-label">{{ __('store.payment_to') }}</span>
                                    <strong class="payment-detail-value">
                                        {{ $paymentDetails['account_number'] }}
                                        <button class="payment-detail-copy" type="button" data-copy-payment="{{ $paymentDetails['account_number'] }}" data-copied-label="{{ __('store.copied') }}" data-copy-failed-label="{{ __('store.copy_failed') }}" aria-label="{{ __('store.copy_payment_detail', ['label' => __('store.payment_to')]) }}">
                                            <i class="fa fa-copy" aria-hidden="true"></i><span>{{ __('store.copy') }}</span>
                                        </button>
                                        <span class="payment-copy-status visually-hidden" data-payment-copy-status aria-live="polite"></span>
                                    </strong>
                                </div>
                            @endif
                        </div>
                        @if ($paymentDetails['qr_code_path'] ?? null)
                            @php($paymentQrUrl = \Illuminate\Support\Facades\Storage::disk('public')->url($paymentDetails['qr_code_path']))
                            @php($paymentQrFilename = basename($paymentDetails['qr_code_path']))
                        @else
                            @php($paymentQrUrl = null)
                            @php($paymentQrFilename = null)
                        @endif
                        @if ($paymentQrUrl)
                            <a class="payment-qr-preview" href="{{ $paymentQrUrl }}" data-payment-qr-open aria-haspopup="dialog" aria-controls="payment-qr-dialog" aria-label="{{ __('store.enlarge_payment_qr') }}">
                                <img class="payment-qr-image rounded border p-2" src="{{ $paymentQrUrl }}" alt="{{ __('store.payment') }} QR code">
                            </a>
                            <dialog class="payment-qr-dialog" id="payment-qr-dialog" data-payment-qr-dialog aria-label="{{ __('store.enlarge_payment_qr') }}">
                                <button class="payment-qr-dialog-close" type="button" data-payment-qr-close aria-label="{{ __('store.close') }}"><i class="fa fa-times" aria-hidden="true"></i></button>
                                <img src="{{ $paymentQrUrl }}" alt="{{ __('store.payment') }} QR code">
                            </dialog>
                            <a class="btn btn-outline-primary btn-sm d-flex align-items-center justify-content-center gap-2 mx-auto mb-3" href="{{ $paymentQrUrl }}" download="{{ $paymentQrFilename }}" aria-label="{{ __('store.download_payment_qr') }}">
                                <i class="fa fa-download" aria-hidden="true"></i><span>{{ __('store.download_qr') }}</span>
                            </a>
                        @endif
                        @if ($paymentDetails['instructions'] ?? null)
                            <details class="order-details-disclosure payment-instructions-disclosure">
                                <summary>{{ __('store.payment_instructions') }}</summary>
                                <p>{{ $paymentDetails['instructions'] }}</p>
                            </details>
                        @endif
                        <div class="payment-details-list">
                            <div class="payment-detail-row">
                                <span class="payment-detail-label">{{ __('store.total') }}</span>
                                <strong class="payment-detail-value">{{ $paymentCurrencySymbol }} {{ number_format($order->paymentAmount($paymentDetails), $paymentCurrency === 'idr' ? 0 : 2, ',', '.') }}</strong>
                            </div>
                        </div>
                    @else
                        <div class="alert alert-warning">{{ __('store.payment_not_configured') }}</div>
                    @endif
                    @if (
                        $paymentDetails
                        && (($paymentDetails['name'] ?? $paymentDetails['bank_name'] ?? null) || ($paymentDetails['qr_code_path'] ?? null))
                    )
                        <form method="POST" action="{{ route('orders.payment-proof', $order) }}" enctype="multipart/form-data" data-payment-proof-form>
                            @csrf
                            <label class="form-label" for="payment-proof">{{ __('store.payment_proof') }}</label>
                            <input class="form-control @error('payment_proof') is-invalid @enderror" id="payment-proof" name="payment_proof" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf" data-preserve-image-format required>
                            @error('payment_proof')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text">{{ __('store.payment_proof_help') }}</div>
                            <button class="btn btn-primary rounded-pill mt-3" type="submit">{{ __('store.upload_payment_proof') }}</button>
                        </form>
                    @endif
                </section>
            @endif
            @if ($order->status === 'payment_submitted')
                <section class="order-card"><p class="alert alert-info mb-0">{{ __('store.status_payment_submitted') }}</p></section>
            @endif
            @if ($order->status !== 'pending')
                <section class="order-card">
                    <h2>{{ __('store.payment_details') }}</h2>
                    @if ($paymentDetails)
                        <div class="order-meta">
                            <div class="order-meta-row"><span class="order-meta-label">{{ __('store.payment') }}</span><strong>{{ $paymentDetails['name'] ?? $paymentDetails['bank_name'] ?? '—' }}</strong></div>
                            @if ($paymentDetails['account_number'] ?? null)
                                <div class="order-meta-row"><span class="order-meta-label">{{ __('store.payment_to') }}</span><strong>{{ $paymentDetails['account_number'] }}</strong></div>
                            @endif
                            <div class="order-meta-row"><span class="order-meta-label">{{ __('store.total') }}</span><strong>{{ $paymentCurrencySymbol }} {{ number_format($order->paymentAmount($paymentDetails), $paymentCurrency === 'idr' ? 0 : 2, ',', '.') }}</strong></div>
                        </div>
                    @else
                        <p class="order-note mb-0">{{ __('store.payment_not_configured') }}</p>
                    @endif
                </section>
            @endif
            <section class="order-card d-flex flex-wrap align-items-center justify-content-between gap-3">
                <span>{{ __('store.order_help_prompt') }}</span>
                <a class="btn btn-outline-secondary order-action" href="{{ route('contact') }}">{{ __('store.contact_us') }}</a>
            </section>
        </aside>
        </div>
    </main>
    <x-storefront-footer />
    <script src="{{ asset('vendor/jquery/jquery.min.js') }}"></script>
    <script src="{{ asset('vendor/bootstrap/js/bootstrap.min.js') }}"></script>
    <script>
        document.querySelector('[data-copy-order]')?.addEventListener('click', async function () {
            const value = this.dataset.copyOrder;
            if (navigator.clipboard?.writeText) {
                await navigator.clipboard.writeText(value);
            } else {
                const input = document.createElement('textarea');
                input.value = value;
                input.style.position = 'fixed';
                input.style.opacity = '0';
                document.body.append(input);
                input.select();
                document.execCommand('copy');
                input.remove();
            }
            this.innerHTML = '<i class="fa fa-check" aria-hidden="true"></i>';
        });

        document.querySelectorAll('[data-copy-payment]').forEach((button) => {
            button.addEventListener('click', async () => {
                const status = button.parentElement.querySelector('[data-payment-copy-status]');

                try {
                    if (navigator.clipboard?.writeText) {
                        await navigator.clipboard.writeText(button.dataset.copyPayment);
                    } else {
                        const input = document.createElement('textarea');
                        input.value = button.dataset.copyPayment;
                        input.style.position = 'fixed';
                        input.style.opacity = '0';
                        document.body.append(input);
                        try {
                            input.select();
                            const copied = document.execCommand('copy');

                            if (!copied) {
                                throw new Error('The browser did not copy the payment detail.');
                            }
                        } finally {
                            input.remove();
                        }
                    }

                    status.textContent = button.dataset.copiedLabel;
                } catch (error) {
                    console.error('Unable to copy payment detail.', error);
                    status.textContent = button.dataset.copyFailedLabel;
                }
            });
        });

        document.querySelectorAll('[data-copy-delivery-detail]').forEach((button) => {
            button.addEventListener('click', async () => {
                const status = button.parentElement.querySelector('.order-delivery-detail-copy-status');

                try {
                    if (navigator.clipboard?.writeText) {
                        await navigator.clipboard.writeText(button.dataset.copyDeliveryDetail);
                    } else {
                        const input = document.createElement('textarea');
                        input.value = button.dataset.copyDeliveryDetail;
                        input.style.position = 'fixed';
                        input.style.opacity = '0';
                        document.body.append(input);
                        try {
                            input.select();
                            const copied = document.execCommand('copy');

                            if (!copied) {
                                throw new Error('The browser did not copy the delivery detail.');
                            }
                        } finally {
                            input.remove();
                        }
                    }

                    status.hidden = false;
                    status.textContent = button.dataset.copiedLabel;
                } catch (error) {
                    console.error('Unable to copy delivery detail.', error);
                    status.hidden = false;
                    status.textContent = button.dataset.copyFailedLabel;
                }
            });
        });

        const paymentQrDialog = document.querySelector('[data-payment-qr-dialog]');
        document.querySelector('[data-payment-qr-open]')?.addEventListener('click', (event) => {
            if (!paymentQrDialog || typeof paymentQrDialog.showModal !== 'function') {
                return;
            }

            event.preventDefault();
            paymentQrDialog.showModal();
        });
        document.querySelector('[data-payment-qr-close]')?.addEventListener('click', () => {
            paymentQrDialog?.close();
        });
        paymentQrDialog?.addEventListener('click', (event) => {
            if (event.target === paymentQrDialog) {
                paymentQrDialog.close();
            }
        });

        const orderReviewForm = document.querySelector('[data-order-review-form]');
        const orderReviewStatus = document.querySelector('[data-order-review-status]');

        orderReviewForm?.addEventListener('submit', async (event) => {
            event.preventDefault();

            const submitButton = orderReviewForm.querySelector('[data-review-submit]');
            submitButton.disabled = true;
            orderReviewStatus.hidden = false;
            orderReviewStatus.className = 'alert alert-info mt-3';
            orderReviewStatus.textContent = orderReviewForm.dataset.submittingText;

            try {
                const response = await fetch(orderReviewForm.action, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: new FormData(orderReviewForm),
                    credentials: 'same-origin',
                });
                const result = await response.json();

                if (!response.ok) {
                    const validationMessage = Object.values(result.errors || {}).flat()[0];
                    orderReviewStatus.className = 'alert alert-danger mt-3';
                    orderReviewStatus.textContent = validationMessage || result.message || orderReviewForm.dataset.errorText;

                    return;
                }

                orderReviewStatus.className = 'alert alert-success mt-3';
                orderReviewStatus.textContent = result.message;
                orderReviewForm.hidden = true;
            } catch {
                orderReviewStatus.className = 'alert alert-danger mt-3';
                orderReviewStatus.textContent = orderReviewForm.dataset.errorText;
            } finally {
                submitButton.disabled = false;
            }
        });
    </script>
</body>
</html>
