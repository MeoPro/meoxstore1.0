    <!DOCTYPE html>
    <html lang="{{ app()->getLocale() }}">

    <head>

        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
        <meta name="description" content="Belanja akun dan item game di Meoxstore. Pilih produk, selesaikan pembayaran, dan pantau status pesanan dengan bantuan tim kami.">
        <link rel="canonical" href="{{ route('home') }}">
        <meta property="og:type" content="website">
        <meta property="og:site_name" content="Meoxstore">
        <meta property="og:title" content="Meoxstore - Game Store">
        <meta property="og:description" content="Belanja akun dan item game di Meoxstore. Pilih produk, selesaikan pembayaran, dan pantau status pesanan dengan bantuan tim kami.">
        <meta property="og:url" content="{{ route('home') }}">
        <meta property="og:image" content="{{ asset('images/logo.png') }}">
        <meta name="twitter:card" content="summary">
        <meta name="twitter:title" content="Meoxstore - Game Store">
        <meta name="twitter:description" content="Belanja akun dan item game di Meoxstore. Pilih produk, selesaikan pembayaran, dan pantau status pesanan dengan bantuan tim kami.">
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@100;200;300;400;500;600;700;800;900&display=swap" rel="stylesheet">

        <title>Meoxstore - Game Store</title>
        <script type="application/ld+json">@json([
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => 'Meoxstore',
            'url' => route('home'),
            'logo' => asset('images/logo.png'),
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)</script>
        <script type="application/ld+json">@json([
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => 'Meoxstore',
            'url' => route('home'),
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)</script>

        <!-- Bootstrap core CSS -->
        <link href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">


        <!-- Additional CSS Files -->
        @vite([
            'resources/css/app.css',
            'resources/css/fontawesome.css',
            'resources/css/templatemo-lugx-gaming.css',
            'resources/css/owl.css',
            'resources/css/animate.css',
            'resources/js/app.js',
        ])
        @include('components.home-product-card-styles')
        <link rel="stylesheet"href="https://unpkg.com/swiper@7/swiper-bundle.min.css"/>
        <style>
            .home-category-grid { display: grid; gap: 24px; grid-template-columns: repeat(5, minmax(0, 1fr)); }
            .home-category-card { background: #fff; border: 1px solid #e6eaf2; border-radius: 14px; display: flex; flex-direction: column; height: 100%; overflow: hidden; }
            .home-category-card-image { display: block; }
            .home-category-card-image img { aspect-ratio: 1 / 1; display: block; object-fit: cover; width: 100%; }
            .home-category-card-content { display: flex; flex: 1; flex-direction: column; padding: 16px; }
            .home-category-card h3 { font-size: 17px; line-height: 1.35; margin: 0 0 8px; }
            .home-category-card p { color: #7a7a7a; font-size: 13px; line-height: 1.5; margin: auto 0 10px; min-height: 1.5em; }
            .home-category-card-link { color: #ee626b; font-size: 13px; font-weight: 600; line-height: 1.5; margin-top: auto; text-decoration: none; }
            .home-category-card-link:hover { color: #ee626b; }
            @media (min-width: 768px) and (max-width: 1199.98px) {
                .home-category-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            }
            @media (max-width: 767.98px) {
                .home-category-grid { gap: 16px; grid-template-columns: repeat(2, minmax(0, 1fr)); }
                .home-category-card-content { padding: 12px; }
                .home-category-card h3 { font-size: 15px; }
                .home-main-banner .row { display: flex; flex-direction: column; }
                .home-main-banner .home-banner-visual-column { order: 1; }
                .home-main-banner .home-banner-content-column { order: 2; }
                .home-main-banner .home-banner-carousel { aspect-ratio: 5 / 2; border-radius: 16px; }
                .home-main-banner .home-banner-carousel img { border-radius: 16px; }
            }
            .home-store-status { align-items: center; background: #fff; border: 1px solid #e6eaf2; border-radius: 999px; box-shadow: 0 3px 10px rgba(30, 56, 90, .08); color: #344054; display: inline-flex; font-size: 13px; font-weight: 600; gap: 8px; margin-top: 16px; padding: 8px 14px; }
            .home-store-status::before { background: #16a765; border-radius: 50%; content: ''; height: 10px; width: 10px; }
            .home-store-status--closed::before { background: #f79009; }
            .home-store-stats { background: rgba(255, 255, 255, .94); border: 1px solid rgba(255, 255, 255, .55); border-radius: 14px; display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); margin-top: 12px; max-width: 700px; padding: 14px 12px; }
            .home-store-stats > div { min-width: 0; padding: 6px 16px; text-align: center; }
            .home-store-stats > div + div { border-left: 1px solid #dfe4ec; }
            .home-store-stat-label { color: #756a99; display: block; font-size: 14px; }
            .home-store-stat-value { color: #33265d; display: block; font-size: 23px; font-weight: 700; line-height: 1.4; }
            .home-banner-carousel { aspect-ratio: 2 / 3; border-radius: 25px; overflow: hidden; position: relative; width: 100%; }
            .home-banner-slide { inset: 0; opacity: 0; position: absolute; transition: opacity .45s ease; visibility: hidden; }
            .home-banner-slide.is-active { opacity: 1; visibility: visible; z-index: 1; }
            .home-banner-slide picture, .home-banner-slide img { display: block; height: 100%; width: 100%; }
            .home-banner-slide img { object-fit: cover; }
            .home-banner-controls { align-items: center; bottom: 12px; display: flex; gap: 8px; justify-content: center; left: 0; position: absolute; right: 0; z-index: 2; }
            .home-banner-arrow { align-items: center; background: rgba(15, 23, 42, .72); border: 0; border-radius: 50%; color: #fff; display: inline-flex; height: 34px; justify-content: center; width: 34px; }
            .home-banner-indicators { align-items: center; display: flex; gap: 6px; }
            .home-banner-indicator { background: rgba(255, 255, 255, .62); border: 0; border-radius: 999px; height: 8px; padding: 0; transition: background .2s ease, width .2s ease; width: 8px; }
            .home-banner-indicator[aria-pressed="true"] { background: #fff; width: 22px; }
            .home-banner-arrow:focus-visible, .home-banner-indicator:focus-visible { outline: 2px solid #fff; outline-offset: 3px; }
            @media (prefers-reduced-motion: reduce) {
                .home-banner-slide, .home-banner-indicator { transition: none; }
            }
            @media (max-width: 575.98px) {
                .home-store-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
                .home-store-stats > div { padding: 8px; }
                .home-store-stats > div + div { border-left: 0; border-top: 0; }
                .home-store-stats > div:nth-child(even) { border-left: 1px solid #dfe4ec; }
                .home-store-stats > div:nth-child(3) { border-top: 1px solid #dfe4ec; grid-column: 1 / -1; }
            }
            .store-closed-warning { background: #fff7e8; border: 1px solid #f6d79c; border-radius: 10px; color: #7a4b00; font-size: 14px; line-height: 1.55; margin: 16px auto 0; max-width: 1080px; padding: 12px 16px; }
            .main-banner.home-main-banner { padding: 140px 0 165px; }
            .home-main-banner + .home-following-sections > .features { margin-top: -80px; }
            .home-store-advantages .col-lg-3 > a { display: block; height: 100%; }
            .home-store-advantages .item { height: 100%; }
            .home-store-advantages .item h4 { align-items: center; display: flex; justify-content: center; line-height: 1.3; min-height: 2.6em; }
            .home-store-advantages .item p { color: #7a7a7a; font-size: 13px; line-height: 1.6; margin: 0; min-height: 9.6em; }
            .home-store-advantages .image i { color: #fff; font-size: 38px; line-height: 1; }
            @media (max-width: 1200px) {
                .main-banner.home-main-banner { padding: 160px 0 165px; }
            }
            @media (max-width: 991.98px) {
                .home-main-banner .right-image { margin-top: 32px; }
            }
            @media (max-width: 767.98px) {
                .main-banner.home-main-banner { padding-bottom: 140px; }
            }
            @media (max-width: 767.98px) {
                .home-main-banner .home-mobile-intro { display: none; }
                .home-main-banner .right-image { display: block; margin-top: 0; }
                .main-banner.home-main-banner { padding: 132px 0 28px; }
                .home-main-banner + .home-following-sections { display: flex; flex-direction: column; }
                .home-main-banner + .home-following-sections > .features { margin-top: 0; }
                .home-main-banner + .home-following-sections > .home-popular-games { margin-top: 0; order: -1; padding: 32px 0; }
                .home-popular-games .section-heading { margin-bottom: 24px; }
                .home-popular-games .section-heading h2 { font-size: 25px; line-height: 1.3; }
                .home-store-stat-value { font-size: clamp(18px, 5vw, 23px); font-variant-numeric: tabular-nums; }
            }
        </style>
    <!--

    TemplateMo 589 lugx gaming

    https://templatemo.com/tm-589-lugx-gaming

    -->
    </head>

    <body class="storefront-page">

    <!-- ***** Preloader Start ***** -->
    <div id="js-preloader" class="js-preloader">
        <div class="preloader-inner">
        <span class="dot"></span>
        <div class="dots">
            <span></span>
            <span></span>
            <span></span>
        </div>
        </div>
    </div>
    <!-- ***** Preloader End ***** -->

    <!-- ***** Header Area Start ***** -->
    <x-storefront-header />
    <!-- ***** Header Area End ***** -->

    <div class="main-banner home-main-banner">
        <div class="container">
        <div class="row">
            <div class="col-lg-6 align-self-center home-banner-content-column">
            <div class="caption header-text home-mobile-intro">
                <h6>Welcome to MeoXStore</h6>
                <h2>BEST GAMING SITE EVER!</h2>
                <p>MeoXStore telah hadir sejak 2019, menyediakan berbagai kebutuhan gaming dengan layanan cepat, aman, dan terpercaya. Temukan produk dan layanan terbaik untuk pengalaman gaming yang lebih seru.</p>
                <div class="main-button">
                    <a href="{{ route('games.index') }}">{{ __('store.browse_games') }}</a>
                </div>
            </div>
            <div @class(['home-store-status', 'home-store-status--closed' => ! $storeSetting->is_online]) role="status">
                {{ $storeSetting->is_online ? __('store.home_system_online') : __('store.home_system_offline') }}
            </div>
            <div class="home-store-stats" aria-label="{{ __('store.store_statistics') }}">
                <div>
                    <span class="home-store-stat-label">{{ __('store.items_sold') }}</span>
                    <strong class="home-store-stat-value" data-home-count-up data-count-target="{{ $completedSoldItemCount }}" data-count-suffix="">{{ number_format($completedSoldItemCount) }}</strong>
                </div>
                <div>
                    <span class="home-store-stat-label">{{ __('store.robux_sold') }}</span>
                    <strong class="home-store-stat-value" data-home-count-up data-count-target="{{ (int) round($robuxSoldCount) }}" data-count-suffix="+">{{ $robuxSoldDisplay }}+</strong>
                </div>
                <div>
                    <span class="home-store-stat-label">{{ __('store.order_queue') }}</span>
                    <strong class="home-store-stat-value" data-home-count-up data-count-target="{{ $activeOrderQueueCount }}" data-count-suffix="">{{ number_format($activeOrderQueueCount) }}</strong>
                </div>
            </div>
            @unless ($storeSetting->is_online)
                <p class="store-closed-warning" role="status">{{ __('store.store_closed_warning') }}</p>
            @endunless
            </div>
            <div class="col-lg-4 offset-lg-2 home-banner-visual-column">
            <div class="right-image home-banner-carousel" data-home-banner-carousel role="region" aria-roledescription="carousel" aria-label="{{ __('store.home_banner_carousel') }}">
                @foreach ($homeBanners as $banner)
                    @php
                        $desktopImageUrl = str_starts_with($banner['desktop_image'], 'asset:')
                            ? asset(substr($banner['desktop_image'], 6))
                            : \Illuminate\Support\Facades\Storage::disk('public')->url($banner['desktop_image']);
                        $mobileImageUrl = filled($banner['mobile_image'] ?? null)
                            ? (\Illuminate\Support\Str::startsWith($banner['mobile_image'], 'asset:')
                                ? asset(substr($banner['mobile_image'], 6))
                                : \Illuminate\Support\Facades\Storage::disk('public')->url($banner['mobile_image']))
                            : null;
                    @endphp
                    <div
                        class="home-banner-slide {{ $loop->first ? 'is-active' : '' }}"
                        data-home-banner-slide
                        role="group"
                        aria-roledescription="slide"
                        aria-hidden="{{ $loop->first ? 'false' : 'true' }}"
                        aria-label="{{ $loop->iteration }} of {{ count($homeBanners) }}"
                    >
                        <picture>
                            @if ($mobileImageUrl)
                                <source media="(max-width: 767.98px)" srcset="{{ $mobileImageUrl }}">
                            @endif
                            <img src="{{ $desktopImageUrl }}" alt="{{ $banner['alt'] }}" @if (! $loop->first) loading="lazy" @endif>
                        </picture>
                    </div>
                @endforeach
                @if (count($homeBanners) > 1)
                    <div class="home-banner-controls">
                        <button class="home-banner-arrow" type="button" data-home-banner-previous aria-label="{{ __('store.home_banner_previous') }}">
                            <i class="fa fa-chevron-left" aria-hidden="true"></i>
                        </button>
                        <div class="home-banner-indicators">
                            @foreach ($homeBanners as $banner)
                                <button
                                    class="home-banner-indicator"
                                    type="button"
                                    data-home-banner-indicator="{{ $loop->index }}"
                                    aria-label="{{ __('store.home_banner_go_to', ['number' => $loop->iteration]) }}"
                                    aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                                ></button>
                            @endforeach
                        </div>
                        <button class="home-banner-arrow" type="button" data-home-banner-next aria-label="{{ __('store.home_banner_next') }}">
                            <i class="fa fa-chevron-right" aria-hidden="true"></i>
                        </button>
                    </div>
                @endif
            </div>
            </div>
        </div>
        </div>
    </div>

    <div class="home-following-sections">
    <div class="features home-store-advantages">
        <div class="container">
        <div class="row">
            <div class="col-lg-3 col-md-6" data-scroll-reveal style="--scroll-reveal-delay: 0ms">
            <a href="{{ route('reviews.index') }}">
                <div class="item">
                <div class="image">
                    <i class="fa-solid fa-shield-alt" aria-hidden="true"></i>
                </div>
                <h4>{{ __('store.home_advantage_trusted') }}</h4>
                <p>{{ __('store.home_advantage_trusted_description') }}</p>
                </div>
            </a>
            </div>
            <div class="col-lg-3 col-md-6" data-scroll-reveal style="--scroll-reveal-delay: 75ms">
            <a href="{{ route('orders.lookup') }}">
                <div class="item">
                <div class="image">
                    <i class="fa-solid fa-bolt" aria-hidden="true"></i>
                </div>
                <h4>{{ __('store.home_advantage_speed') }}</h4>
                <p>{{ __('store.home_advantage_speed_description') }}</p>
                </div>
            </a>
            </div>
            <div class="col-lg-3 col-md-6" data-scroll-reveal style="--scroll-reveal-delay: 150ms">
            <a href="{{ route('shop') }}">
                <div class="item">
                <div class="image">
                    <i class="fa-solid fa-tags" aria-hidden="true"></i>
                </div>
                <h4>{{ __('store.home_advantage_affordable') }}</h4>
                <p>{{ __('store.home_advantage_affordable_description') }}</p>
                </div>
            </a>
            </div>
            <div class="col-lg-3 col-md-6" data-scroll-reveal style="--scroll-reveal-delay: 225ms">
            <a href="{{ route('contact') }}">
                <div class="item">
                <div class="image">
                    <i class="fa-solid fa-headset" aria-hidden="true"></i>
                </div>
                <h4>{{ __('store.home_advantage_24_7') }}</h4>
                <p>{{ __('store.home_advantage_24_7_description') }}</p>
                </div>
            </a>
            </div>
        </div>
        </div>
    </div>

    <div class="section trending home-trending-items">
        <div class="container">
        <div class="row">
            <div class="col-lg-6">
            <div class="section-heading" data-scroll-reveal>
                <h6>{{ __('store.trending_items_label') }}</h6>
                <h2>{{ __('store.trending_items_title') }}</h2>
            </div>
            </div>
            <div class="col-lg-6">
            <div class="main-button" data-scroll-reveal>
                <a href="{{ route('shop', ['sort' => 'best_selling']) }}">{{ __('store.view_all_products') }}</a>
            </div>
            </div>
            @forelse ($trendingItems as $product)
                <x-home-product-card :product="$product" :currency-rates="$currencyRates" :index="$loop->index" />
            @empty
                <div class="col-12">
                    <p class="text-center text-secondary">{{ __('store.trending_items_empty') }}</p>
                </div>
            @endforelse
        </div>
        </div>
    </div>

    <section class="section trending home-trending-items home-daily-picks" aria-labelledby="daily-picks-heading" data-daily-picks>
        <div class="container">
            <div class="row">
                <div class="col-lg-6">
                    <div class="section-heading" data-scroll-reveal>
                        <h6>{{ __('store.daily_picks_label') }}</h6>
                        <h2 id="daily-picks-heading">{{ __('store.daily_picks_title') }}</h2>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="main-button" data-scroll-reveal>
                        <a href="{{ route('shop') }}">{{ __('store.view_all_products') }}</a>
                    </div>
                </div>
                @forelse ($dailyPicks as $product)
                    <x-home-product-card :product="$product" :currency-rates="$currencyRates" :index="$loop->index" :daily-pick="true" />
                @empty
                    <div class="col-12">
                        <p class="text-center text-secondary">{{ __('store.daily_picks_empty') }}</p>
                    </div>
                @endforelse
            </div>
        </div>
    </section>

    <div class="section most-played home-popular-games">
        <div class="container">
        <div class="row">
                <div class="col-lg-12">
                    <div class="section-heading" data-scroll-reveal>
                        <h6>{{ __('store.game') }}</h6>
                        <h2>{{ __('store.best_selling_game_categories') }}</h2>
                    </div>
            </div>
                <div class="col-lg-12">
                    @if ($bestSellingGameCategories->isEmpty())
                        <p class="text-center text-secondary">{{ __('store.best_selling_categories_empty') }}</p>
                    @else
                        <div class="home-category-grid">
                            @foreach ($bestSellingGameCategories as $gameCategory)
                                @php($representativeProduct = $gameCategory->products->first())
                                @php($gameImage = $gameCategory->image
                                    ? \Illuminate\Support\Facades\Storage::disk('public')->url($gameCategory->image)
                                    : ($representativeProduct?->image
                                        ? \Illuminate\Support\Facades\Storage::disk('public')->url($representativeProduct->image)
                                        : asset('images/categories-0'.(($loop->index % 5) + 1).'.jpg')))
                                <article class="home-category-card" data-scroll-reveal style="--scroll-reveal-delay: {{ min($loop->index, 4) * 75 }}ms">
                                    <a class="home-category-card-image" href="{{ route('shop.category', ['game' => $gameCategory->slug]) }}">
                                        <img src="{{ $gameImage }}" alt="{{ $gameCategory->name }}">
                                    </a>
                                    <div class="home-category-card-content">
                                        <h3>{{ $gameCategory->name }}</h3>
                                        <p>{{ __('store.products_available', ['count' => $gameCategory->available_products_count]) }}</p>
                                        <a class="home-category-card-link" href="{{ route('shop.category', ['game' => $gameCategory->slug]) }}">
                                            {{ __('store.view_products') }} <i class="fa fa-arrow-right" aria-hidden="true"></i>
                                        </a>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
            </div>
        </div>
    </div>

    <div class="section categories">
        <div class="container">
        <div class="row">
            <div class="col-lg-12 text-center">
                <div class="section-heading" data-scroll-reveal>
                    <h6>{{ __('store.item') }}</h6>
                    <h2>{{ __('store.best_selling_item_categories') }}</h2>
                </div>
            </div>
            <div class="col-lg-12">
                @if ($bestSellingItemCategories->isEmpty())
                    <p class="text-center text-secondary">{{ __('store.best_selling_categories_empty') }}</p>
                @else
                    <div class="home-category-grid">
                        @foreach ($bestSellingItemCategories as $itemCategory)
                            @php($representativeProduct = $itemCategory->products->first())
                            @php($itemImage = $itemCategory->image
                                ? \Illuminate\Support\Facades\Storage::disk('public')->url($itemCategory->image)
                                : ($representativeProduct?->image
                                    ? \Illuminate\Support\Facades\Storage::disk('public')->url($representativeProduct->image)
                                    : asset('images/categories-0'.(($loop->index % 5) + 1).'.jpg')))
                            <article class="home-category-card" data-scroll-reveal style="--scroll-reveal-delay: {{ min($loop->index, 4) * 75 }}ms">
                                <a class="home-category-card-image" href="{{ route('shop', ['item_category' => $itemCategory->slug]) }}">
                                    <img src="{{ $itemImage }}" alt="{{ $itemCategory->localizedName() }}">
                                </a>
                                <div class="home-category-card-content">
                                    <h3>{{ $itemCategory->localizedName() }}</h3>
                                    <p>{{ __('store.products_available', ['count' => $itemCategory->available_products_count]) }}</p>
                                    <a class="home-category-card-link" href="{{ route('shop', ['item_category' => $itemCategory->slug]) }}">
                                        {{ __('store.view_products') }} <i class="fa fa-arrow-right" aria-hidden="true"></i>
                                    </a>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
        </div>
    </div>
    
    <div class="section cta">
        <div class="container">
        <div class="row">
            <div class="col-lg-6 mx-auto">
            <div class="shop">
                <div class="row">
                <div class="col-lg-12">
                    <div class="section-heading" data-scroll-reveal>
                    <h6>{{ __('store.our_shop_title') }}</h6>
                    <h2>{{ __('store.our_shop_heading') }} <em>{{ __('store.our_shop_highlight') }}</em></h2>
                    </div>
                    <p data-scroll-reveal>{{ __('store.our_shop_description') }}</p>
                    <div class="main-button" data-scroll-reveal>
                    <a href="{{ route('shop') }}">Shop Now</a>
                    </div>
                </div>
                </div>
            </div>
            </div>
        </div>
        </div>
    </div>
    </div>

    <x-storefront-footer :show-template-credit="true" />

    <!-- Scripts -->
    <!-- Bootstrap core JavaScript -->
    <script src="{{ asset('vendor/jquery/jquery.min.js') }}"></script>
    <script src="{{ asset('vendor/bootstrap/js/bootstrap.min.js') }}"></script>

    </body>
    </html>
