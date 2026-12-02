<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('store.not_found_title') }} | Meoxstore</title>
    <meta name="robots" content="noindex, nofollow">
    <link href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
    @vite([
        'resources/css/app.css',
        'resources/css/fontawesome.css',
        'resources/css/templatemo-lugx-gaming.css',
        'resources/css/owl.css',
        'resources/css/animate.css',
        'resources/js/app.js',
    ])
    @include('components.home-product-card-styles')
</head>
<body class="storefront-page not-found-storefront-page">
    <x-storefront-header />

    <main class="container not-found-page">
        <section class="mx-auto my-4 text-center" style="max-width: 680px">
            <p class="mb-2 fw-bold text-primary">404</p>
            <h1 class="mb-3">{{ __('store.not_found_title') }}</h1>
            <p class="mb-4 text-muted">{{ __('store.not_found_description') }}</p>
            <a class="btn btn-primary" href="{{ route('home') }}">{{ __('store.not_found_home') }}</a>
        </section>

        @if ($recommendedProducts->isNotEmpty())
            <section class="mt-5 home-trending-items" aria-labelledby="not-found-recommendations">
                <h2 class="h4 mb-4" id="not-found-recommendations">{{ __('store.not_found_recommendations') }}</h2>
                <div class="row">
                    @foreach ($recommendedProducts as $product)
                        <x-home-product-card :product="$product" :currency-rates="$currencyRates" :index="$loop->index" />
                    @endforeach
                </div>
            </section>
        @endif
    </main>

    <x-storefront-footer />
    <script src="{{ asset('vendor/jquery/jquery.min.js') }}"></script>
    <script src="{{ asset('vendor/bootstrap/js/bootstrap.min.js') }}"></script>
</body>
</html>
