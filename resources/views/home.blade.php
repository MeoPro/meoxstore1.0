    <!DOCTYPE html>
    <html lang="{{ app()->getLocale() }}">

    <head>

        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@100;200;300;400;500;600;700;800;900&display=swap" rel="stylesheet">

        <title>Meoxstore | Toko Game</title>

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
        <link rel="stylesheet"href="https://unpkg.com/swiper@7/swiper-bundle.min.css"/>
        <style>
            .home-trending-items .shop-product-card { background: #fff; border: 1px solid #e6eaf2; box-shadow: 0 12px 30px rgba(30, 56, 90, .07); display: flex; flex-direction: column; height: auto; position: relative; transition: transform .2s ease, box-shadow .2s ease; width: 100%; }
            .home-trending-items .shop-product-card .thumb { aspect-ratio: 1 / 1; flex: 0 0 auto; overflow: hidden; position: relative; }
            .home-trending-items .shop-product-card .thumb > a, .home-trending-items .shop-product-card .thumb img { display: block; height: 100%; width: 100%; }
            .home-trending-items .shop-product-card .thumb img { object-fit: cover; }
            .home-trending-items .shop-product-badges { align-items: flex-start; display: flex; flex-wrap: wrap; gap: 6px; left: 12px; position: absolute; right: 12px; top: 12px; z-index: 1; }
            .home-trending-items .shop-product-badge { border-radius: 999px; color: #fff; font-size: 11px; font-weight: 700; padding: 7px 12px; text-transform: uppercase; }
            .home-trending-items .shop-product-badge--promo, .home-trending-items .shop-product-badge--discount { background: #ee626b; }
            .home-trending-items .shop-product-badge--trending { background: #0071f8; }
            .home-trending-items .shop-product-badge--hot { background: #f97316; }
            .home-trending-items .shop-product-card .down-content { display: flex; flex: 0 0 auto; flex-direction: column; padding: 12px; }
            .home-trending-items .shop-product-card .down-content .category { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
            .home-trending-items .shop-product-card .down-content h4 { display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 2; font-size: 16px !important; line-height: 1.3; max-height: 2.6em; min-height: 2.6em; overflow: hidden; text-overflow: ellipsis; }
            .home-trending-items .shop-product-price { align-items: baseline; display: flex; flex-wrap: wrap; gap: 4px 8px; margin-top: 12px; }
            .home-trending-items .shop-product-price-current { color: #0071f8; font-size: 18px; font-weight: 700; }
            .home-trending-items .shop-product-price-before { color: #8790a0; font-size: 12px; text-decoration: line-through; }
            .home-trending-items .shop-product-stats { align-items: flex-start; color: #727b89; display: flex; flex-direction: column; font-size: 12px; gap: 3px; margin-top: 8px; padding-top: 0; }
            .home-trending-items .shop-product-rating-line { align-items: center; display: flex; gap: 8px; justify-content: space-between; width: 100%; }
            .home-trending-items .shop-product-rating { align-items: center; color: #edae22; display: inline-flex; gap: 4px; white-space: nowrap; }
            .home-trending-items .shop-product-rating-value, .home-trending-items .shop-rating-empty { color: #727b89; }
            .home-category-grid { display: grid; gap: 24px; grid-template-columns: repeat(5, minmax(0, 1fr)); }
            .home-category-card { background: #fff; border: 1px solid #e6eaf2; border-radius: 14px; height: 100%; overflow: hidden; }
            .home-category-card-image { display: block; }
            .home-category-card-image img { aspect-ratio: 1 / 1; display: block; object-fit: cover; width: 100%; }
            .home-category-card-content { padding: 16px; }
            .home-category-card h3 { font-size: 17px; margin: 0 0 8px; }
            .home-category-card p { color: #7a7a7a; font-size: 13px; margin: 0 0 10px; }
            .home-category-card-link { color: #ee626b; font-size: 13px; font-weight: 600; text-decoration: none; }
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
            @media (min-width: 768px) and (max-width: 1199.98px) {
                .home-trending-items .trending-items { width: 33.333333%; }
            }
            @media (min-width: 1200px) {
                .home-trending-items .trending-items { width: 20%; }
            }
            @media (max-width: 767.98px) {
                .home-trending-items .trending-items { width: 50%; }
            }
            @media (hover: hover) and (prefers-reduced-motion: no-preference) {
                .home-trending-items .shop-product-card:hover { box-shadow: 0 20px 42px rgba(30, 56, 90, .16); transform: scale(1.035); z-index: 2; }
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
            <a href="#">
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
            <a href="#">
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
            <a href="#">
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
            <a href="#">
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
                @php
                    $availableVariants = $product->variants->where('stock', '>', 0);
                    $priceVariants = $availableVariants->isNotEmpty() ? $availableVariants : $product->variants;
                    $startingPrice = $priceVariants->min(
                        fn ($variant) => $product->priceInIdr((float) $variant->price, $currencyRates),
                    );
                    $startingPriceBeforeDiscount = $priceVariants->min(
                        fn ($variant) => $product->priceBeforeDiscountInIdr((float) $variant->price, $currencyRates),
                    );
                    $stockCount = $product->variants->sum('stock');
                    $fallbackImage = asset('images/trending-0'.(($loop->index % 4) + 1).'.jpg');
                @endphp
                <div class="col-6 col-md-6 col-lg-3 trending-items" data-scroll-reveal style="--scroll-reveal-delay: {{ min($loop->index, 4) * 75 }}ms">
                    <div class="item shop-product-card">
                        <div class="thumb">
                            <a href="{{ route('product-details.show', ['product' => $product->slug]) }}">
                                <img src="{{ $product->image ? \Illuminate\Support\Facades\Storage::disk('public')->url($product->image) : $fallbackImage }}" alt="{{ $product->localizedName() }}">
                            </a>
                            @if ($product->badges !== [])
                                <div class="shop-product-badges">
                                    @foreach ($product->badges as $badge)
                                        <span class="shop-product-badge shop-product-badge--{{ $badge }}">
                                            @if ($badge === 'discount')
                                                {{ __('store.discount_badge', ['percent' => rtrim(rtrim(number_format((float) $product->discount_percent, 2, '.', ''), '0'), '.')]) }}
                                            @else
                                                {{ __('store.badge_'.$badge) }}
                                            @endif
                                        </span>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                        <div class="down-content">
                            <span class="category">{{ $product->gameCategory?->name ?? $product->itemCategory?->localizedName() }}@if ($product->gameCategory && $product->itemCategory) / {{ $product->itemCategory->localizedName() }}@endif @if ($product->itemSubcategories->isNotEmpty())/ {{ $product->itemSubcategories->map(fn ($subcategory) => $subcategory->localizedName())->join(', ') }}@endif</span>
                            <h4>{{ $product->localizedName() }}</h4>
                            <div class="shop-product-price">
                                @if ($product->hasDiscount())
                                    <span class="shop-product-price-before">Rp {{ rtrim(rtrim(number_format($startingPriceBeforeDiscount, 2, '.', ','), '0'), '.') }}</span>
                                @endif
                                <span class="shop-product-price-current">Rp {{ rtrim(rtrim(number_format($startingPrice, 2, '.', ','), '0'), '.') }}</span>
                            </div>
                            <div class="shop-product-stats">
                                <span>{{ __('store.stock_count', ['count' => number_format($stockCount)]) }}</span>
                                <div class="shop-product-rating-line">
                                    <span>{{ __('store.sold_count', ['count' => number_format((int) ($product->sold_quantity ?? 0))]) }}</span>
                                    <span class="shop-product-rating" aria-label="{{ __('store.rating_out_of_five', ['rating' => number_format((float) ($product->reviews_avg_rating ?? 0), 1)]) }}">
                                        <span @class(['shop-product-rating-star', 'shop-rating-empty' => round((float) ($product->reviews_avg_rating ?? 0)) < 1]) aria-hidden="true">★</span>
                                        <span class="shop-product-rating-value">{{ number_format((float) ($product->reviews_avg_rating ?? 0), 1) }}</span>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <p class="text-center text-secondary">{{ __('store.trending_items_empty') }}</p>
                </div>
            @endforelse
        </div>
        </div>
    </div>

    <div class="section most-played home-popular-games">
        <div class="container">
        <div class="row">
                <div class="col-lg-12">
                    <div class="section-heading">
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
                                <article class="home-category-card">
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
                <div class="section-heading">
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
                            <article class="home-category-card">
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
                    <div class="section-heading">
                    <h6>Our Shop</h6>
                    <h2>Go Pre-Order Buy & Get Best <em>Prices</em> For You!</h2>
                    </div>
                    <p>Lorem ipsum dolor consectetur adipiscing, sed do eiusmod tempor incididunt.</p>
                    <div class="main-button">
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