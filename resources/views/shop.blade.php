<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
@php
    $shopUrl = static function (array $filters = []) use ($selectedGameCategory, $selectedItemCategory, $selectedItemSubcategory): string {
        if ($selectedGameCategory) {
            return route('shop.category', array_merge([
                'game' => $selectedGameCategory->slug,
                'item_category' => $selectedItemCategory?->slug,
                'item_subcategory' => $selectedItemSubcategory?->slug,
            ], $filters));
        }

        return route('shop', $filters);
    };
    $gameFilterValues = array_filter([
        'search' => $searchTerm !== '' ? $searchTerm : null,
        'min_price' => $minimumPriceFilter,
        'max_price' => $maximumPriceFilter,
        'sort' => $selectedSort,
        'currency' => $selectedCurrency === 'idr' ? null : $selectedCurrency,
    ], fn ($value): bool => $value !== null && $value !== '');
    $gameShopUrl = static function ($gameCategory = null) use ($gameFilterValues): string {
        if ($gameCategory) {
            return route('shop.category', array_merge([
                'game' => $gameCategory->slug,
            ], $gameFilterValues));
        }

        return route('shop', $gameFilterValues);
    };
@endphp

  <head>

    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@100;200;300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <title>{{ $metaTitle }}</title>
    <meta name="description" content="{{ $metaDescription }}">
    <link rel="canonical" href="{{ $canonicalUrl }}">
    @if ($shouldNoIndexShopPage)
      <meta name="robots" content="noindex,follow">
    @endif
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Meoxstore">
    <meta property="og:title" content="{{ $metaTitle }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:image" content="{{ asset('images/logo.png') }}">
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="{{ $metaTitle }}">
    <meta name="twitter:description" content="{{ $metaDescription }}">
    <script type="application/ld+json">@json($shopBreadcrumbSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)</script>
    <script type="application/ld+json">@json($shopCollectionSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)</script>

    <!-- Bootstrap core CSS -->
    <link href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
    @vite([
        'resources/css/app.css',
        'resources/css/fontawesome.css',
        'resources/css/templatemo-lugx-gaming.css',
        'resources/css/owl.css',
        'resources/css/animate.css',
        'resources/js/app.js',
        'resources/js/shop.js',
    ])
    <style>
      .shop-page-heading { padding: 108px 0 22px; }
      .shop-page-heading h3 { font-size: 26px; margin: 8px 0 12px; }
      .shop-page-section { margin-top: 30px; }
      .shop-toolbar { align-items: center; display: flex; flex-wrap: wrap; gap: 12px 24px; justify-content: space-between; margin-bottom: 24px; }
      .shop-currency-toggle { align-items: center; display: flex; flex: 0 0 auto; gap: 10px; justify-content: center; margin: 0 auto; }
      .shop-category-filters { margin: 0; }
      .shop-category-filter-row { align-items: center; display: flex; flex-wrap: wrap; gap: 4px 12px; justify-content: flex-end; }
      .shop-category-filter-label { color: #7a7a7a; font-size: 12px; font-weight: 600; text-transform: uppercase; }
      .shop-category-filters { width: 100%; }
      .shop-category-filter-row { justify-content: center; width: 100%; }
      .shop-category-filter-label { display: none; }
      .shop-discovery-controls { align-items: center; display: flex; flex-wrap: wrap; gap: 8px; justify-content: center; margin: 0 auto 16px; max-width: 100%; width: 100%; }
      .shop-sort-form { align-items: center; display: flex; flex: 0 0 auto; justify-content: center; margin: 0; width: auto; }
      .shop-sort-dropdown { flex: 0 0 auto; position: relative; }
      .shop-sort-trigger { align-items: center; background: #fff; border: 1px solid #e1e7f0; border-radius: 999px; color: #334155; cursor: pointer; display: flex; gap: 12px; list-style: none; min-height: 44px; padding: 10px 16px; transition: background .18s ease, border-color .18s ease, box-shadow .18s ease; }
      .shop-sort-trigger::-webkit-details-marker { display: none; }
      .shop-sort-trigger::marker { content: ""; }
      .shop-sort-trigger:hover, .shop-sort-dropdown[open] .shop-sort-trigger { background: #f8fbff; border-color: #cbd9ed; }
      .shop-sort-trigger:focus-visible { outline: 3px solid rgba(0, 113, 248, .24); outline-offset: 2px; }
      .shop-sort-trigger > span { font-size: 13px; font-weight: 600; white-space: nowrap; }
      .shop-sort-trigger > i { color: #718096; font-size: 11px; transition: transform .18s ease; }
      .shop-sort-dropdown[open] .shop-sort-trigger > i { transform: rotate(180deg); }
      .shop-sort-options { background: #fff; border: 1px solid #e5eaf2; border-radius: 14px; box-shadow: 0 14px 36px rgba(30, 56, 90, .14); display: grid; gap: 3px; min-width: 190px; padding: 6px; position: absolute; right: 0; top: calc(100% + 8px); z-index: 30; }
      .shop-sort-option { align-items: center; background: transparent; border: 0; border-radius: 9px; color: #475467; cursor: pointer; display: flex; font-size: 13px; justify-content: space-between; min-height: 38px; padding: 8px 10px; text-align: left; transition: background .15s ease, color .15s ease; width: 100%; }
      .shop-sort-option:hover, .shop-sort-option:focus-visible { background: #f3f7fd; color: #175cd3; outline: 0; }
      .shop-sort-option[aria-pressed="true"] { background: #eff6ff; color: #175cd3; font-weight: 600; }
      .shop-sort-option > i { color: #175cd3; font-size: 12px; }
      .shop-disclosure { flex: 0 1 160px; max-width: 160px; min-width: 0; transition: flex-basis .3s ease, max-width .3s ease; }
      .shop-disclosure.is-open { flex: 1 1 340px; max-width: 340px; }
      .shop-disclosure-trigger { align-items: center; background: #fff; border: 1px solid #dfe5ec; border-radius: 999px; color: #334155; display: flex; gap: 10px; justify-content: center; min-height: 44px; padding: 10px 16px; transition: background .2s ease, border-color .2s ease, color .2s ease; width: 100%; }
      .shop-disclosure-trigger:focus-visible { outline: 3px solid rgba(0, 113, 248, .28); outline-offset: 2px; }
      .shop-disclosure.is-open .shop-disclosure-trigger { background: #0071f8; border-color: #0071f8; color: #fff; justify-content: space-between; }
      .shop-disclosure-status { background: rgba(0, 113, 248, .09); border-radius: 999px; color: #0071f8; font-size: 11px; font-weight: 600; padding: 3px 8px; }
      .shop-disclosure.is-open .shop-disclosure-status { background: rgba(255, 255, 255, .18); color: #fff; }
      .shop-disclosure-panel { max-height: 0; opacity: 0; overflow: hidden; padding-top: 0; transform: translateY(-4px); transition: max-height .3s ease, opacity .2s ease, padding-top .3s ease, transform .3s ease, visibility 0s linear .3s; visibility: hidden; }
      .shop-disclosure.is-open .shop-disclosure-panel { max-height: 220px; opacity: 1; padding-top: 10px; transform: translateY(0); transition-delay: 0s; visibility: visible; }
      .shop-search-disclosure.is-open { flex: 1 1 340px; max-width: 380px; }
      .shop-search-disclosure.is-open .shop-disclosure-trigger { display: none; }
      .shop-search-inline-form .form-control { border-radius: 999px; flex: 1 1 auto; min-height: 44px; min-width: 0; }
      .shop-search-action { align-items: center; border-radius: 50%; display: inline-flex; flex: 0 0 42px; height: 42px; justify-content: center; padding: 0; width: 42px; }
      .shop-search-form { align-items: stretch; display: flex; flex-direction: column; gap: 10px; margin: 0; width: 100%; }
      .shop-search-form .form-control { min-width: 0; }
      .shop-search-disclosure .shop-search-inline-form { align-items: center; display: none; flex-direction: row; gap: 6px; margin: 0; width: 100%; }
      .shop-search-disclosure.is-open .shop-search-inline-form { display: flex; }
      .shop-price-filter-fields { align-items: end; display: grid; gap: 8px; grid-template-columns: repeat(2, minmax(0, 1fr)); }
      .shop-price-filter-field { min-width: 0; }
      .shop-price-filter-field > span { color: #64748b; display: block; font-size: 12px; font-weight: 600; margin-bottom: 5px; }
      .shop-price-filter-buttons { align-items: center; display: flex; flex-wrap: wrap; gap: 8px; }
      .shop-price-filter-buttons { grid-column: 1 / -1; }
      .shop-price-filter-buttons .btn { white-space: nowrap; }
      .trending .shop-category-filter-row ul.trending-filter { display: flex; flex: 0 1 auto; flex-wrap: nowrap; gap: 8px; margin: 0 auto; max-width: 100%; min-width: 0; overflow-x: auto; overflow-y: hidden; padding: 4px 2px 10px; scrollbar-width: thin; text-align: left; white-space: nowrap; width: max-content; -webkit-overflow-scrolling: touch; }
      .shop-category-filter-row .trending-filter li { margin-top: 0; margin-bottom: 0; }
      .shop-category-filter-row .trending-filter li { flex: 0 0 auto; margin: 0; }
      .trending ul.trending-filter li[hidden] { display: none; }
      .trending .shop-product-card { background: #fff; border: 1px solid #e6eaf2; box-shadow: 0 12px 30px rgba(30, 56, 90, .07); display: flex; flex-direction: column; height: auto; position: relative; transition: transform .2s ease, box-shadow .2s ease; width: 100%; }
      @media (hover: hover) and (prefers-reduced-motion: no-preference) {
        .trending .shop-product-card:hover { box-shadow: 0 20px 42px rgba(30, 56, 90, .16); transform: scale(1.035); z-index: 2; }
      }
      .shop-product-card .thumb { aspect-ratio: 1 / 1; flex: 0 0 auto; position: relative; }
      .shop-product-card .thumb > a { display: block; height: 100%; }
      .shop-product-card .thumb > a > img { height: 100%; object-fit: cover; width: 100%; }
      .shop-product-card.is-sold-out { border-color: #b7bec8; }
      .shop-product-card.is-sold-out .thumb > a > img { filter: brightness(.42) saturate(.72); }
      .shop-product-card.is-sold-out .down-content { background: #edf0f4; }
      .shop-product-card.is-sold-out .down-content .category,
      .shop-product-card.is-sold-out .down-content h4,
      .shop-product-card.is-sold-out .shop-product-stats,
      .shop-product-card.is-sold-out .shop-product-price-current { color: #707987; }
      .shop-product-sold-badge { background: #e05260; border-radius: 999px; color: #fff; font-size: 13px; font-weight: 800; left: 50%; letter-spacing: .08em; line-height: 1; padding: 10px 20px; pointer-events: none; position: absolute; text-transform: uppercase; top: 50%; transform: translate(-50%, -50%); z-index: 2; }
      .shop-product-badges { align-items: flex-start; display: flex; flex-wrap: wrap; gap: 6px; left: 12px; position: absolute; right: 12px; top: 12px; z-index: 1; }
      .shop-product-badge { border-radius: 999px; color: #fff; font-size: 11px; font-weight: 700; padding: 7px 12px; text-transform: uppercase; }
      .shop-product-badge--promo { background: #ee626b; }
      .shop-product-badge--trending { background: #0071f8; }
      .shop-product-badge--hot { background: #f97316; }
      .shop-product-badge--discount { background: #ee626b; }
      .shop-product-card .down-content { display: flex; flex: 0 0 auto; flex-direction: column; }
      .shop-product-card .down-content .category { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
      .trending .shop-product-card .down-content { padding: 12px; }
      .trending .shop-product-card .down-content h4 { display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 2; font-size: 16px !important; line-height: 1.3; max-height: 2.6em; min-height: 2.6em; overflow: hidden; text-overflow: ellipsis; }
      .shop-product-price { align-items: flex-start; display: flex; flex-direction: column; gap: 0; margin-top: 12px; min-height: 2.5em; }
      .shop-product-price-current { color: #0071f8; font-size: 18px; font-weight: 700; line-height: 1.3; }
      .shop-product-price-before { color: #8790a0; font-size: 12px; line-height: 1.2; text-decoration: line-through; }
      .shop-product-price-before--placeholder { visibility: hidden; }
      .shop-product-stats { align-items: stretch; color: #727b89; display: flex; flex-direction: column; font-size: 12px; gap: 3px; margin-top: 8px; padding-top: 0; }
      .shop-product-rating-line { align-items: center; display: flex; gap: 6px; justify-content: space-between; width: 100%; }
      .shop-product-rating { align-items: center; color: #edae22; display: inline-flex; gap: 2px; white-space: nowrap; }
      .shop-product-rating-value { color: #727b89; }
      .shop-product-rating .shop-rating-empty { color: #d8dde3; }
      .shop-page-section .shop-product-results ul.pagination { align-items: center; display: flex; flex-wrap: wrap; gap: 8px; justify-content: center; margin: 32px 0 0; padding-left: 0; width: 100%; }
      .shop-page-section .shop-product-results .shop-pagination-mobile { display: none !important; }
      .shop-page-section .shop-product-results ul.pagination > li { display: block; flex: 0 0 auto; margin: 0; }
      .shop-page-section .shop-product-results ul.pagination .page-link { align-items: center; background: transparent; border: 0; border-radius: 0; color: #667085; display: inline-flex; font-size: 14px; font-weight: 600; height: 36px; justify-content: center; line-height: 1; min-width: 36px; padding: 0 8px; transition: color .18s ease, background-color .18s ease; white-space: nowrap; }
      .shop-page-section .shop-product-results ul.pagination .page-item.active .page-link { background: transparent; border: 0; color: #0071f8; text-decoration: underline; text-underline-offset: 6px; }
      .shop-page-section .shop-product-results ul.pagination .page-item:not(.active):not(.disabled) .page-link:hover { background: transparent; color: #0071f8; }
      .shop-page-section .shop-product-results ul.pagination .page-item.disabled .page-link { background: transparent; border: 0; color: #98a2b3; }
      .shop-page-section .shop-product-results ul.pagination .page-link:focus-visible { box-shadow: 0 0 0 3px rgba(0, 113, 248, .2); outline: 0; position: relative; z-index: 2; }
      @media (max-width: 575.98px) {
        .shop-page-section .shop-product-results ul.pagination { gap: 4px; margin-top: 24px; }
        .shop-page-section .shop-product-results .shop-pagination-desktop { display: none !important; }
        .shop-page-section .shop-product-results .shop-pagination-mobile { display: flex !important; }
        .shop-page-section .shop-product-results ul.pagination .page-link { height: 34px; min-width: 34px; padding: 0 6px; }
      }
      .shop-product-results .shop-product-list { display: grid; gap: 16px; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); margin-left: 0; margin-right: 0; }
      .shop-product-list .trending-items { display: flex; max-width: none; padding-left: 0; padding-right: 0; width: 100%; }
      .shop-product-list > .trending-items { margin-bottom: 16px; }
      @media (min-width: 768px) and (max-width: 1199.98px) {
        .shop-product-list > .trending-items { width: 33.333333%; }
      }
      @media (min-width: 1200px) {
        .shop-product-list > .trending-items { width: 20%; }
      }
      @media (max-width: 767.98px) {
        .shop-page-heading { padding: 120px 0 18px; }
        .shop-page-heading h3 { font-size: 22px; }
        .shop-page-section { margin-top: 24px; }
        .shop-toolbar { align-items: flex-start; flex-direction: column; gap: 10px; margin-bottom: 18px; }
        .shop-discovery-controls { flex-wrap: nowrap; }
        .shop-disclosure { flex: 1 1 0; max-width: none; }
        .shop-disclosure-trigger { gap: 6px; padding: 8px; }
        .shop-sort-trigger { padding: 8px; }
        .shop-disclosure-status { display: none; }
        .shop-search-disclosure.is-open { flex: 1 1 0; max-width: none; }
        .shop-search-disclosure .shop-search-inline-form { gap: 4px; }
        .shop-search-inline-form .form-control { padding: 6px 8px; }
        .shop-search-action { flex-basis: 32px; height: 32px; width: 32px; }

        .shop-product-list > .trending-items { width: 50%; }
        .shop-product-rating-line { gap: 4px; }
        .shop-product-rating, .shop-product-rating-value { font-size: 10.5px; }
        .shop-product-rating { gap: 1px; }
        .shop-product-rating-line > span:last-child { font-size: 11px; white-space: nowrap; }
      }
      @media (prefers-reduced-motion: reduce) {
        .shop-disclosure, .shop-disclosure-trigger, .shop-disclosure-panel { transition: none; }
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

  <div class="page-heading header-text shop-page-heading">
    <div class="container">
      <div class="row">
        <div class="col-lg-12">
          <h3>{{ $selectedGameCategory?->name ?? $metaTitle }}</h3>
          <span class="breadcrumb">
            @foreach ($shopBreadcrumbs as $breadcrumb)
              @if ($loop->last)
                <span aria-current="page">{{ $breadcrumb['name'] }}</span>
              @else
                <a href="{{ $breadcrumb['url'] }}">{{ $breadcrumb['name'] }}</a>
                &gt;
              @endif
            @endforeach
          </span>
        </div>
      </div>
    </div>
  </div>

  <div class="section trending shop-page-section">
    <div class="container">
      <div class="shop-toolbar">
        <div class="shop-currency-toggle" data-shop-currency-toggle role="group" aria-label="{{ __('store.price_currency') }}">
          <div class="product-currency-switch" data-shop-currency-switch>
            <span class="product-currency-indicator" data-shop-currency-indicator aria-hidden="true"></span>
            <button class="btn" type="button" data-shop-currency="idr" aria-pressed="{{ $selectedCurrency === 'idr' ? 'true' : 'false' }}">IDR</button>
            <button class="btn" type="button" data-shop-currency="myr" aria-pressed="{{ $selectedCurrency === 'myr' ? 'true' : 'false' }}">RM</button>
            <button class="btn" type="button" data-shop-currency="usd" aria-pressed="{{ $selectedCurrency === 'usd' ? 'true' : 'false' }}">USD</button>
          </div>
        </div>
        <div class="shop-category-filters">
          <div class="shop-discovery-controls" data-shop-disclosures>
            <section class="shop-disclosure shop-search-disclosure" data-shop-disclosure>
              <button
                class="shop-disclosure-trigger"
                type="button"
                aria-expanded="false"
                aria-controls="shop-search-form"
                data-shop-disclosure-trigger
              >
                <i class="fa fa-search" aria-hidden="true"></i>
                <span>{{ __('store.search') }}</span>
                @if ($searchTerm !== '')
                  <span class="shop-disclosure-status">{{ __('store.filter_active') }}</span>
                @endif
              </button>
              <form id="shop-search-form" class="shop-search-form shop-search-inline-form" method="GET" action="{{ $shopUrl() }}" role="search" aria-hidden="true" inert data-shop-search-form data-shop-async-form>
                @if ($minimumPriceFilter !== null)
                  <input type="hidden" name="min_price" value="{{ $minimumPriceFilter }}">
                @endif
                @if ($maximumPriceFilter !== null)
                  <input type="hidden" name="max_price" value="{{ $maximumPriceFilter }}">
                @endif
                <input type="hidden" name="sort" value="{{ $selectedSort }}">
                <input type="hidden" name="currency" value="{{ $selectedCurrency }}" data-shop-filter-currency>
                <label class="visually-hidden" for="product-search">{{ __('store.search_products') }}</label>
                <input class="form-control" id="product-search" name="search" type="search" value="{{ $searchTerm }}" placeholder="{{ __('store.search_products') }}">
                @if ($searchTerm !== '')
                  <button class="btn btn-light border shop-search-action" type="submit" name="clear_search" value="1" aria-label="{{ __('store.clear_search') }}" title="{{ __('store.clear_search') }}">
                    <i class="fa fa-times" aria-hidden="true"></i>
                  </button>
                @endif
                <button class="btn btn-primary shop-search-action" type="submit" aria-label="{{ __('store.search') }}" title="{{ __('store.search') }}">
                  <i class="fa fa-search" aria-hidden="true"></i>
                </button>
              </form>
            </section>
            <section class="shop-disclosure" data-shop-disclosure>
              <button
                class="shop-disclosure-trigger"
                type="button"
                aria-expanded="false"
                aria-controls="shop-price-panel"
                data-shop-disclosure-trigger
              >
                <i class="fa fa-filter" aria-hidden="true"></i>
                <span>{{ __('store.filter') }}</span>
                @if ($minimumPriceFilter !== null || $maximumPriceFilter !== null)
                  <span class="shop-disclosure-status">{{ __('store.filter_active') }}</span>
                @endif
              </button>
              <div id="shop-price-panel" class="shop-disclosure-panel" aria-hidden="true" inert data-shop-disclosure-panel>
                <form class="shop-search-form" method="GET" action="{{ $shopUrl() }}" data-shop-price-form data-shop-async-form>
                  @if ($searchTerm !== '')
                    <input type="hidden" name="search" value="{{ $searchTerm }}">
                  @endif
                  <input type="hidden" name="currency" value="{{ $selectedCurrency }}" data-shop-filter-currency>
                  <input type="hidden" name="sort" value="{{ $selectedSort }}">
                  <div class="shop-price-filter-fields">
                    <label class="shop-price-filter-field" for="product-min-price">
                      <span>{{ __('store.minimum_price') }} (<span data-shop-filter-price-currency>{{ strtoupper($selectedCurrency) }}</span>)</span>
                      <input class="form-control" id="product-min-price" name="min_price" type="text" inputmode="decimal" maxlength="18" pattern="[0-9]{1,3}(,[0-9]{3})*(\.[0-9]{1,2})?|[0-9]+(\.[0-9]{1,2})?" placeholder="{{ match ($selectedCurrency) { 'myr' => '10.00', 'usd' => '1.00', default => '10,000' } }}" data-placeholder-idr="10,000" data-placeholder-myr="10.00" data-placeholder-usd="1.00" data-shop-price-input value="{{ $minimumPriceFilter }}">
                    </label>
                    <label class="shop-price-filter-field" for="product-max-price">
                      <span>{{ __('store.maximum_price') }} (<span data-shop-filter-price-currency>{{ strtoupper($selectedCurrency) }}</span>)</span>
                      <input class="form-control" id="product-max-price" name="max_price" type="text" inputmode="decimal" maxlength="18" pattern="[0-9]{1,3}(,[0-9]{3})*(\.[0-9]{1,2})?|[0-9]+(\.[0-9]{1,2})?" placeholder="{{ match ($selectedCurrency) { 'myr' => '10.00', 'usd' => '1.00', default => '10,000' } }}" data-placeholder-idr="10,000" data-placeholder-myr="10.00" data-placeholder-usd="1.00" data-shop-price-input value="{{ $maximumPriceFilter }}">
                    </label>
                    <div class="shop-price-filter-buttons">
                      <button class="btn btn-outline-primary" type="submit">{{ __('store.apply_filters') }}</button>
                      @if ($minimumPriceFilter !== null || $maximumPriceFilter !== null)
                        <a class="btn btn-outline-secondary" href="{{ $shopUrl([
                            'search' => $searchTerm !== '' ? $searchTerm : null,
                            'sort' => $selectedSort,
                            'currency' => $selectedCurrency === 'idr' ? null : $selectedCurrency,
                        ]) }}">{{ __('store.clear_price_filter') }}</a>
                      @endif
                    </div>
                  </div>
                </form>
              </div>
            </section>
            @php
              $sortOptions = [
                  'recommended' => __('store.sort_recommended'),
                  'price_asc' => __('store.sort_price_ascending'),
                  'price_desc' => __('store.sort_price_descending'),
                  'best_selling' => __('store.sort_best_selling'),
                  'newest' => __('store.sort_newest'),
              ];
            @endphp
            <form class="shop-sort-form" method="GET" action="{{ $shopUrl() }}" data-shop-category-sync data-shop-sort-form data-shop-async-form>
            @if ($selectedItemCategory)
              <input type="hidden" name="item_category" value="{{ $selectedItemCategory->slug }}">
            @endif
            @if ($selectedItemSubcategory)
              <input type="hidden" name="item_subcategory" value="{{ $selectedItemSubcategory->slug }}">
            @endif
            @if ($searchTerm !== '')
              <input type="hidden" name="search" value="{{ $searchTerm }}">
            @endif
            @if ($minimumPriceFilter !== null)
              <input type="hidden" name="min_price" value="{{ $minimumPriceFilter }}">
            @endif
            @if ($maximumPriceFilter !== null)
              <input type="hidden" name="max_price" value="{{ $maximumPriceFilter }}">
            @endif
            <input type="hidden" name="currency" value="{{ $selectedCurrency }}" data-shop-filter-currency>
            <details class="shop-sort-dropdown" data-shop-sort-menu>
              <summary class="shop-sort-trigger" aria-label="{{ __('store.sort_products') }}">
                <span>{{ $sortOptions[$selectedSort] }}</span>
                <i class="fa fa-chevron-down" aria-hidden="true"></i>
              </summary>
              <div class="shop-sort-options" role="group" aria-label="{{ __('store.sort_products') }}">
                @foreach ($sortOptions as $sortValue => $sortLabel)
                  <button class="shop-sort-option" type="submit" name="sort" value="{{ $sortValue }}" aria-pressed="{{ $selectedSort === $sortValue ? 'true' : 'false' }}">
                    <span>{{ $sortLabel }}</span>
                    @if ($selectedSort === $sortValue)
                      <i class="fa fa-check" aria-hidden="true"></i>
                    @endif
                  </button>
                @endforeach
              </div>
            </details>
            </form>
          </div>
          @if ($selectedGameCategory)
            @if ($itemCategories->isNotEmpty())
              <div data-shop-item-filters>
                <div class="shop-category-filter-row">
                  <span class="shop-category-filter-label">{{ __('store.item') }}</span>
                  <ul class="trending-filter" aria-label="{{ __('store.filter_item_category') }}">
                    <li>
                      <a
                        data-shop-item-category-link
                        @class(['is_active' => $selectedItemCategory === null])
                        href="{{ $shopUrl(array_merge($gameFilterValues, ['item_category' => null, 'item_subcategory' => null])) }}"
                        @if ($selectedItemCategory === null) aria-current="page" @endif
                      >{{ __('store.all_items') }}</a>
                    </li>
                    @foreach ($itemCategories as $itemCategory)
                      <li>
                        <a
                          data-shop-item-category-link
                          @class(['is_active' => $selectedItemCategory?->is($itemCategory)])
                          href="{{ $shopUrl(array_merge($gameFilterValues, ['item_category' => $itemCategory->slug, 'item_subcategory' => null])) }}"
                          @if ($selectedItemCategory?->is($itemCategory)) aria-current="page" @endif
                        >{{ $itemCategory->localizedName() }}</a>
                      </li>
                    @endforeach
                  </ul>
                </div>
              </div>
            @endif
          @else
            <div data-shop-game-filters>
              <div class="shop-category-filter-row">
                <span class="shop-category-filter-label">{{ __('store.game') }}</span>
                <ul class="trending-filter" aria-label="{{ __('store.game') }}">
                  <li>
                    <a
                      data-shop-game-category-link
                      @class(['is_active' => $selectedGameCategory === null])
                      href="{{ $gameShopUrl() }}"
                      @if ($selectedGameCategory === null) aria-current="page" @endif
                    >{{ __('store.all_games') }}</a>
                  </li>
                  @foreach ($gameCategories as $gameCategory)
                    <li>
                      <a
                        data-shop-game-category-link
                        data-game-id="{{ $gameCategory->id }}"
                        @class(['is_active' => $selectedGameCategory?->id === $gameCategory->id])
                        href="{{ $gameShopUrl($gameCategory) }}"
                        @if ($selectedGameCategory?->id === $gameCategory->id) aria-current="page" @endif
                      >{{ $gameCategory->name }}</a>
                    </li>
                  @endforeach
                </ul>
              </div>
            </div>
          @endif
        </div>
      </div>
      <div class="shop-product-results" data-shop-product-results aria-busy="false">
        <div class="row trending-box shop-product-list">
          @forelse ($products as $product)
            @php
              $availableVariants = $product->variants->where('stock', '>', 0);
              $isSoldOut = $availableVariants->isEmpty();
              $priceVariants = $availableVariants->isNotEmpty() ? $availableVariants : $product->variants;
              $minimumPrice = $priceVariants->min(
                fn ($variant) => $product->priceInIdr((float) $variant->price, $currencyRates),
              );
              $minimumPriceBeforeDiscount = $priceVariants->min(
                fn ($variant) => $product->priceBeforeDiscountInIdr((float) $variant->price, $currencyRates),
              );
              $minimumMyrPrice = $priceVariants->min(
                fn ($variant) => $product->priceInMyr((float) $variant->price, $currencyRates),
              );
              $minimumMyrPriceBeforeDiscount = $priceVariants->min(
                fn ($variant) => $product->priceBeforeDiscountInMyr((float) $variant->price, $currencyRates),
              );
              $minimumUsdPrice = $priceVariants->min(
                fn ($variant) => $product->priceInUsd((float) $variant->price, $currencyRates),
              );
              $minimumUsdPriceBeforeDiscount = $priceVariants->min(
                fn ($variant) => $product->priceBeforeDiscountInUsd((float) $variant->price, $currencyRates),
              );
            @endphp
            @php($fallbackImage = asset('images/trending-0'.(($loop->index % 4) + 1).'.jpg'))
            @php($stockCount = $product->variants->sum('stock'))
            <div class="col-6 col-md-6 col-lg-3 trending-items game-{{ $product->game_category_id }} item-{{ $product->item_category_id }}" data-scroll-reveal style="--scroll-reveal-delay: {{ min($loop->index, 4) * 75 }}ms">
              <div @class(['item shop-product-card', 'is-sold-out' => $isSoldOut])>
                <div class="thumb">
                  <a href="{{ route('product-details.show', ['product' => $product->slug, 'currency' => $selectedCurrency === 'idr' ? null : $selectedCurrency]) }}" data-shop-product-link>
                    <img src="{{ $product->image ? \Illuminate\Support\Facades\Storage::disk('public')->url($product->image) : $fallbackImage }}" alt="{{ $product->localizedName() }}">
                  </a>
                  @if ($isSoldOut)
                    <span class="shop-product-sold-badge" role="status">{{ __('store.sold_out_badge') }}</span>
                  @endif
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
                  <span class="category">{{ $product->gameCategory->name }}</span>
                  <h4>{{ $product->localizedName() }}</h4>
                  <div class="shop-product-price">
                    @if ($product->hasDiscount())
                      <span
                        class="shop-product-price-before"
                        data-shop-price
                        data-idr="Rp {{ rtrim(rtrim(number_format($minimumPriceBeforeDiscount, 2, '.', ','), '0'), '.') }}"
                        data-myr="RM {{ number_format($minimumMyrPriceBeforeDiscount, 2) }}"
                        data-usd="${{ number_format($minimumUsdPriceBeforeDiscount, 2) }}"
                      >{{ match ($selectedCurrency) {
                          'myr' => 'RM '.number_format($minimumMyrPriceBeforeDiscount, 2),
                          'usd' => '$'.number_format($minimumUsdPriceBeforeDiscount, 2),
                          default => 'Rp '.rtrim(rtrim(number_format($minimumPriceBeforeDiscount, 2, '.', ','), '0'), '.'),
                      } }}</span>
                    @else
                      <span class="shop-product-price-before shop-product-price-before--placeholder" aria-hidden="true">&nbsp;</span>
                    @endif
                    <span
                      class="shop-product-price-current"
                      data-shop-price
                      data-idr="Rp {{ rtrim(rtrim(number_format($minimumPrice, 2, '.', ','), '0'), '.') }}"
                      data-myr="RM {{ number_format($minimumMyrPrice, 2) }}"
                      data-usd="${{ number_format($minimumUsdPrice, 2) }}"
                    >{{ match ($selectedCurrency) {
                        'myr' => 'RM '.number_format($minimumMyrPrice, 2),
                        'usd' => '$'.number_format($minimumUsdPrice, 2),
                        default => 'Rp '.rtrim(rtrim(number_format($minimumPrice, 2, '.', ','), '0'), '.'),
                    } }}</span>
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
            <div class="col-12 text-center py-5">
              <h4>{{ $searchTerm !== '' || $minimumPriceFilter !== null || $maximumPriceFilter !== null ? __('store.search_no_results') : __('store.no_products') }}</h4>
            </div>
          @endforelse
        </div>
        @if ($products->hasPages())
          <div class="row">
            <div class="col-lg-12">{{ $products->links('pagination.shop') }}</div>
          </div>
        @endif
      </div>
    </div>
  </div>

  <x-storefront-footer />

  <!-- Scripts -->
  <!-- Bootstrap core JavaScript -->
  <script src="{{ asset('vendor/jquery/jquery.min.js') }}"></script>
  <script src="{{ asset('vendor/bootstrap/js/bootstrap.min.js') }}"></script>

  </body>
</html>
