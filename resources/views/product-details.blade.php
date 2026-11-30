<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
  @php
    $productPageTitle = $product->localizedName();
    $gameCategoryName = $product->gameCategory?->name;

    if ($gameCategoryName !== null && mb_stripos($productPageTitle, $gameCategoryName) === false) {
        $productPageTitle .= ' '.$gameCategoryName;
    }

    $productPageTitle = __('store.product_seo_title', [
        'product' => $productPageTitle,
        'period' => now()->locale(app()->getLocale())->translatedFormat('F Y'),
    ]);
  @endphp
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ $productPageTitle }} | Meoxstore</title>
  <meta name="description" content="{{ $metaDescription }}">
  <meta property="og:description" content="{{ $metaDescription }}">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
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
    .product-detail-panel { background: #fff; border: 1px solid #e6eaf2; border-radius: 24px; box-shadow: 0 16px 40px rgba(30, 56, 90, .08); }
    .product-detail-panel { padding: 28px; }
    .product-purchase-form { min-width: 0; width: 100%; }
    .product-detail-image { aspect-ratio: 1 / 1; align-items: center; background: #f7f8fb; border-radius: 20px; display: flex; justify-content: center; overflow: hidden; width: 100%; }
    .product-detail-image img { height: 100%; object-fit: contain; width: 100%; }
    .product-detail-gallery { display: grid; gap: 10px; grid-template-columns: repeat(auto-fill, minmax(64px, 1fr)); margin-top: 12px; }
    .product-detail-gallery button { background: #fff; border: 2px solid transparent; border-radius: 10px; cursor: pointer; overflow: hidden; padding: 0; }
    .product-detail-gallery button[aria-pressed="true"] { border-color: #0071f8; }
    .product-detail-gallery img { aspect-ratio: 1; display: block; object-fit: cover; width: 100%; }
    .product-detail-mobile-benefits,
    .product-mobile-topbar,
    .product-detail-discount { display: none; }
    .product-detail-title { font-size: clamp(26px, 4vw, 38px); line-height: 1.25; margin: 12px 0; overflow-wrap: anywhere; }
    .product-detail-highlights { margin: 0 0 24px; }
    .product-detail-rating { align-items: center; color: #344054; display: flex; flex: 0 0 auto; font-size: 14px; gap: 6px; }
    .product-detail-rating-star { color: #f3a712; font-size: 18px; line-height: 1; }
    .product-detail-review-count { color: #778499; font-size: 13px; }
    .product-detail-review-count-mobile { display: none; }
    .product-detail-account-features { align-items: center; display: flex; flex-wrap: wrap; gap: 10px 18px; list-style: none; margin: 0; padding: 0; }
    .product-detail-highlights .product-detail-account-features { margin: 0; }
    .single-product .product-detail-account-features li { align-items: center; color: #111; display: flex; font-size: 13px; font-weight: 600; gap: 8px; }
    .product-detail-highlights .product-detail-account-features li { margin: 0; }
    .single-product .product-detail-account-features li span { color: #111; display: inline; width: auto; }
    .product-detail-account-features i { color: #0071f8; font-size: 16px; }
    .product-detail-account-features li:nth-child(2) i { color: #ee626b; }
    .product-detail-price { color: #0071f8; font-size: 30px; font-weight: 700; }
    .product-detail-controls { display: grid; gap: 16px; }
    .purchase-sheet .product-detail-controls { margin: 20px 0; }
    .product-purchase-form .purchase-account-fields { display: grid; gap: 18px; }
    .product-purchase-form .purchase-account-field label { color: #303b4a; font-size: 14px; margin: 0 0 8px; }
    .product-purchase-form .purchase-account-field input { background: #fff; border: 1px solid #dce3ee; border-radius: 14px; color: #182230; font-size: 15px; min-height: 54px; padding: 12px 16px; text-align: left; transition: border-color .18s ease, box-shadow .18s ease; width: 100%; }
    .product-purchase-form .purchase-account-field input:focus { border-color: #779df7; box-shadow: 0 0 0 4px rgba(89, 132, 245, .14); outline: 0; }
    .product-detail-controls label { color: #1e1e1e; font-size: 14px; font-weight: 600; }
    .product-detail-variants { display: grid; gap: 10px; }
    .product-detail-variant { align-items: center; background: #fff; border: 1px solid #e3e8f1; border-radius: 16px; color: #1e1e1e; cursor: pointer; display: flex; justify-content: space-between; min-height: 62px; padding: 16px 18px; text-align: left; transition: border-color .2s, background-color .2s, box-shadow .2s, transform .2s; width: 100%; }
    .single-product .product-detail-variant { background: #fff; }
    .single-product .product-detail-variant,
    .single-product .product-detail-variant .product-detail-variant-name,
    .single-product .product-detail-variant .product-detail-variant-stock { color: #1e1e1e; }
    .product-detail-variant:hover:not(:disabled) { border-color: #a7bdf7; transform: translateY(-1px); }
    .single-product .product-detail-controls .product-detail-variant[aria-pressed="true"] { background: #0071f8; border-color: #0071f8; box-shadow: 0 0 0 3px rgba(0, 113, 248, .16); }
    .single-product .product-detail-variant:disabled,
    .single-product .product-detail-variant:disabled:hover {
      background: #f1f3f5;
      border-color: #e4e7ec;
      box-shadow: none;
      color: #98a2b3;
      cursor: not-allowed;
      transform: none;
    }
    .single-product .product-detail-variant:disabled .product-detail-variant-name,
    .single-product .product-detail-variant:disabled .product-detail-variant-stock,
    .single-product .product-detail-variant:disabled .product-detail-variant-bobux { color: #98a2b3; }
    .product-detail-variant-name { font-size: 14px; font-weight: 600; }
    .product-detail-variant-stock { color: #7a7a7a; font-size: 12px; margin-left: 12px; white-space: nowrap; }
    .product-detail-variant-bobux { color: #7a7a7a; display: block; font-size: 12px; }
    .product-detail-stock { color: #18864b; font-size: 14px; font-weight: 600; }
    .product-detail-stock.is-unavailable { color: #c0392b; }
    .product-detail-summary { align-items: center; display: flex; flex-wrap: wrap; gap: 12px 18px; margin-top: 12px; }
    .product-detail-stars, .review-stars { color: #f3a712; letter-spacing: 2px; }
    .product-detail-stars .is-empty, .review-stars .is-empty { color: #d8dde3; }
    .product-detail-sold { color: #7a7a7a; font-size: 13px; }
    .product-detail-description { color: #6a6a6a; line-height: 1.9; overflow-wrap: anywhere; white-space: pre-line; }
    .product-detail-description-copy { max-height: 7.6em; overflow: hidden; position: relative; }
    .product-detail-description-copy:not(.is-expanded)::after { background: linear-gradient(transparent, #f7f8fb); bottom: 0; content: ""; height: 2em; left: 0; pointer-events: none; position: absolute; right: 0; }
    .product-detail-description-copy.is-expanded { max-height: none; }
    .product-detail-description-toggle { background: none; border: 0; color: #0071f8; cursor: pointer; font-weight: 600; margin-top: 8px; padding: 0; }
    .product-detail-currency { align-items: center; display: flex; flex-wrap: wrap; gap: 10px; }
    .product-detail-description-card { background: #f7f8fb; border-radius: 20px; margin-top: 20px; padding: 28px; }
    .product-detail-description-card h5 { margin-bottom: 6px; }
    .product-detail-description-card .product-detail-description { margin-top: 0; }
    .product-detail-buy { margin-top: 26px; }
    .product-detail-buy-actions[data-mobile-purchase-bar] { display: none; }
    .product-detail-buy-actions { display: grid; gap: 12px; grid-template-columns: minmax(0, .9fr) minmax(0, 1.3fr); }
    .product-detail-buy > div { min-width: 0; }
    .product-detail-buy-actions > * { min-width: 0; }
    .product-detail-buy label { color: #1e1e1e; display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; }
    .product-detail-quantity-control { align-items: center; background: #fff; border: 1px solid #dce3ee; border-radius: 14px; display: grid; grid-template-columns: 38px minmax(0, 1fr) 38px; max-width: 180px; min-height: 54px; overflow: hidden; width: 100%; }
    .product-detail-quantity-control:focus-within { border-color: #779df7; box-shadow: 0 0 0 4px rgba(89, 132, 245, .14); }
    .product-detail-quantity-control input::-webkit-inner-spin-button,
    .product-detail-quantity-control input::-webkit-outer-spin-button { appearance: none; margin: 0; }
    .product-detail-quantity-control input[type="number"] { -moz-appearance: textfield; }
    .single-product .product-detail-buy button { align-items: center; background: #ee626b; border: 0; border-radius: 16px; box-sizing: border-box; color: #fff; cursor: pointer; display: inline-flex; height: 56px; justify-content: center; line-height: 1; font-weight: 700; padding: 10px; text-align: center; transition: background-color .2s, box-shadow .2s, transform .2s; vertical-align: middle; }
    .single-product .product-detail-buy .product-detail-quantity-button { background: #f3f6fa; border: 0; border-radius: 10px; color: #34445a; height: 36px; margin: auto; padding: 0; width: 36px; }
    .single-product .product-detail-buy .product-detail-quantity-button:hover:not(:disabled) { background: #e7edf5; color: #1e5c9b; }
    .single-product .product-detail-buy .product-detail-quantity-button:disabled { background: #f8f9fb; color: #aab4c2; cursor: not-allowed; opacity: 1; }
    .single-product .product-detail-buy .product-detail-add-cart { font-size: 14px; padding: 8px 10px; width: 100%; }
    .single-product .product-detail-buy .product-detail-add-cart i { display: inline-block; line-height: 1; margin: 0; }
    .single-product .product-detail-buy .product-detail-buy-now { box-shadow: 0 8px 18px rgba(238, 98, 107, .2); font-size: 16px; min-width: 0; padding: 10px 16px; width: 100%; }
    .product-detail-buy button:hover { background: #0071f8; }
    .single-product .product-detail-buy .product-detail-add-cart { background: #fff; border: 1px solid #ee626b; color: #ee626b; }
    .single-product .product-detail-buy .product-detail-add-cart:hover:not(:disabled) { background: #fff; border-color: #d94f5a; color: #d94f5a; }
    .product-detail-buy button:disabled { cursor: not-allowed; opacity: .55; }
    .purchase-sheet { border: 0; border-radius: 24px 24px 0 0; box-shadow: 0 -12px 40px rgba(15, 23, 42, .2); color: #182230; inset: auto 0 0; margin: 0; max-height: min(90dvh, 760px); max-width: none; overflow-y: auto; overscroll-behavior: contain; -webkit-overflow-scrolling: touch; padding: 20px 20px calc(22px + env(safe-area-inset-bottom)); position: fixed; transition: transform .18s ease-out; transform: translateY(var(--purchase-sheet-drag-offset, 0px)); width: 100%; }
    body.purchase-sheet-scroll-locked { left: 0; overflow: hidden; position: fixed; right: 0; width: 100%; }
    .purchase-sheet.is-dragging { transition: none; }
    .purchase-sheet::backdrop { background: rgba(15, 23, 42, .52); }
    .purchase-sheet-desktop-title { display: none; }
    .purchase-sheet-handle { background: #d0d5dd; border-radius: 99px; height: 6px; margin: 0 auto 20px; touch-action: none; width: 72px; }
    .single-product form .purchase-sheet-close { align-items: center; background: transparent; background-color: transparent; border: 0; border-radius: 50%; color: #344054; display: inline-flex; height: 36px; justify-content: center; padding: 0; position: absolute; right: 16px; text-transform: none; top: 16px; width: 36px; z-index: 1; }
    .single-product form .purchase-sheet-close i { margin: 0; }
    .single-product form .purchase-sheet-close:hover { background: transparent; background-color: transparent; color: #344054; }
    .purchase-sheet-product { align-items: center; background: #f7f8fb; border-radius: 12px; display: flex; gap: 14px; margin-bottom: 20px; padding: 14px; }
    .purchase-sheet-product img, .purchase-sheet-image-placeholder { background: #fff; border: 1px solid #e6eaf2; border-radius: 10px; flex: 0 0 84px; height: 84px; object-fit: contain; width: 84px; }
    .purchase-sheet-image-placeholder { align-items: center; color: #7c8999; display: flex; font-size: 28px; justify-content: center; }
    .purchase-sheet-product-copy { min-width: 0; }
    .purchase-sheet-product h2 { font-size: 16px; line-height: 1.45; margin: 0 36px 5px 0; overflow-wrap: anywhere; }
    .purchase-sheet-product-price { color: #00845a; display: block; font-size: 18px; font-weight: 700; }
    .purchase-sheet-product-stock { color: #667085; display: block; font-size: 13px; margin-top: 3px; }
    .purchase-sheet .purchase-account-fields { margin-bottom: 18px; }
    .purchase-sheet .purchase-seller-note { margin-bottom: 18px; }
    .purchase-sheet-quantity { align-items: center; display: flex; gap: 16px; justify-content: space-between; }
    .purchase-sheet-quantity .product-detail-quantity-control { flex: 0 1 190px; }
    .purchase-sheet .product-detail-quantity-control input { background: transparent; border: 0; border-radius: 0; font-size: 16px; font-weight: 700; min-height: 52px; padding: 8px 0; text-align: center; width: 100%; }
    .purchase-sheet .product-detail-quantity-button { align-items: center; background: #f3f6fa; border: 0; border-radius: 10px; color: #34445a; display: inline-flex; height: 36px; justify-content: center; margin: auto; padding: 0; width: 36px; }
    .purchase-sheet .product-detail-quantity-button:disabled { color: #aab4c2; cursor: not-allowed; }
    .purchase-sheet-subtotal { display: grid; gap: 2px; justify-items: end; }
    .purchase-sheet-subtotal span { color: #667085; font-size: 12px; }
    .purchase-sheet-subtotal strong { color: #00845a; font-size: 20px; }
    .purchase-sheet-actions { display: grid; gap: 10px; grid-template-columns: minmax(0, 1fr); margin-top: 20px; }
    .purchase-sheet-actions button { align-items: center; background: #009b69; border: 0; border-radius: 9px; color: #fff; display: inline-flex; font-size: 14px; font-weight: 700; justify-content: center; min-height: 48px; padding: 10px; }
    .purchase-sheet-actions .purchase-sheet-add-cart { background: #fff; border: 1px solid #ee626b; color: #ee626b; }
    .purchase-sheet-actions button[hidden] { display: none; }
    .purchase-sheet-actions button:disabled { cursor: not-allowed; opacity: .55; }
    .product-recommendations, .product-reviews { margin-top: 56px; }
    .product-recommendation-header { align-items: flex-end; display: flex; gap: 16px; justify-content: space-between; }
    .product-recommendation-header .section-heading { flex: 1 1 auto; margin-bottom: 0; min-width: 0; }
    .product-recommendation-controls { display: flex; flex: 0 0 auto; gap: 8px; padding-bottom: 4px; }
    .product-recommendation-controls[hidden] { display: none; }
    .product-recommendation-controls button { align-items: center; background: #fff; border: 1px solid #dfe5ef; border-radius: 50%; color: #1769d2; cursor: pointer; display: inline-flex; font-size: 30px; height: 40px; justify-content: center; line-height: 1; padding: 0 0 4px; width: 40px; }
    .product-recommendation-controls button:hover:not(:disabled) { background: #1769d2; border-color: #1769d2; color: #fff; }
    .product-recommendation-controls button:focus-visible { outline: 3px solid rgba(23, 105, 210, .3); outline-offset: 2px; }
    .product-recommendation-controls button:disabled { color: #aab4c2; cursor: not-allowed; }
    .product-recommendation-track { display: flex; gap: 16px; overflow-x: auto; overscroll-behavior-inline: contain; padding: 4px 3px 14px; scroll-snap-type: x mandatory; scrollbar-width: none; }
    .product-recommendation-track::-webkit-scrollbar { display: none; }
    .product-recommendation-track > .product-recommendation-item,
    .product-recommendation-track > .category-recommendation-item { flex: 0 0 calc((100% - 64px) / 5); max-width: calc((100% - 64px) / 5); min-width: 0; scroll-snap-align: start; }
    .review-rating { display: flex; flex-direction: row-reverse; gap: 5px; justify-content: flex-end; margin: 4px 0 14px; }
    .review-rating input { height: 1px; opacity: 0; position: absolute; width: 1px; }
    .review-rating label { color: #cbd3de; cursor: pointer; font-size: 30px; line-height: 1; transition: color .15s ease, transform .15s ease; }
    .review-rating label:hover, .review-rating label:hover ~ label,
    .review-rating input:checked ~ label { color: #f3a712; }
    .review-rating label:hover { transform: scale(1.12); }
    .review-rating input:focus-visible + label { outline: 3px solid #7aa7e8; outline-offset: 4px; }
    .product-recommendation-card,
    .category-recommendation-card { background: #fff; border: 1px solid #e6eaf2; box-shadow: none; }
    .product-recommendation-card,
    .category-recommendation-card { position: relative; transition: transform .2s ease; }
    .product-recommendation-card { border-radius: 18px; height: 100%; overflow: hidden; }
    @media (hover: hover) and (prefers-reduced-motion: no-preference) {
      .product-recommendation-card:hover,
      .category-recommendation-card:hover { box-shadow: none; transform: scale(1.035); z-index: 2; }
    }
    .product-recommendation-card > a { color: inherit; display: block; text-decoration: none; }
    .product-recommendation-card img { aspect-ratio: 1 / 1; background: #f7f8fb; height: auto; object-fit: cover; width: 100%; }
    .product-recommendation-copy { padding: 16px; }
    .product-recommendation-copy span { color: #7a7a7a; font-size: 12px; }
    .product-recommendation-copy h3 { font-size: 16px; margin: 6px 0; overflow-wrap: anywhere; }
    .product-recommendation-price { color: #0071f8; font-weight: 700; }
    .category-recommendation-card { border-radius: 18px; height: 100%; overflow: hidden; }
    .category-recommendation-card img { aspect-ratio: 1 / 1; background: #f7f8fb; display: block; height: auto; object-fit: cover; width: 100%; }
    .category-recommendation-card h3 { font-size: 17px; padding: 16px; }
    .review-summary { align-items: center; display: flex; flex-wrap: wrap; gap: 8px 14px; }
    .product-reviews { background: #fff; border: 1px solid #e6eaf2; border-radius: 18px; padding: 28px; }
    .product-review-overview { align-items: center; border-bottom: 1px solid #e5e7eb; display: grid; gap: 24px; grid-template-columns: minmax(140px, .7fr) minmax(0, 3fr); padding-bottom: 24px; }
    .product-review-average { align-items: center; display: flex; flex-direction: column; justify-content: center; }
    .product-review-average-rating { align-items: center; display: flex; gap: 10px; }
    .product-review-average-star { color: #f3a712; font-size: 34px; line-height: 1; }
    .product-review-average-rating strong { color: #182230; font-size: 40px; line-height: 1; }
    .product-review-average-count { color: #667085; font-size: 14px; margin-top: 8px; }
    .product-review-distribution { display: grid; gap: 5px; }
    .product-review-distribution-row { align-items: center; color: #4b5563; display: grid; gap: 8px; grid-template-columns: 16px 12px minmax(0, 1fr) 42px; }
    .product-review-distribution-star { color: #f3a712; font-size: 18px; line-height: 1; }
    .product-review-distribution-bar { background: #e5e7eb; border-radius: 99px; height: 10px; overflow: hidden; }
    .product-review-distribution-bar span { background: #ffad00; border-radius: inherit; display: block; height: 100%; }
    .product-review-distribution-count { color: #778499; font-size: 13px; text-align: right; }
    .product-review-latest { margin-top: 20px; }
    .product-review-latest h3 { color: #344054; font-size: 18px; margin: 0 0 14px; }
    .product-review-list { display: flex; gap: 16px; overflow-x: auto; overscroll-behavior-inline: contain; padding: 0 0 8px; scroll-snap-type: x mandatory; }
    .product-review-card { background: #fff; border: 1px solid #dfe3e8; border-radius: 14px; flex: 0 0 min(370px, 85vw); min-height: 150px; padding: 20px; scroll-snap-align: start; }
    .product-review-card-header { align-items: center; display: flex; gap: 10px; justify-content: space-between; }
    .product-review-card-name { color: #111; font-size: 14px; font-weight: 700; }
    .product-review-card-date { color: #8992a1; font-size: 12px; white-space: nowrap; }
    .product-review-card-stars { color: #f3a712; letter-spacing: 2px; margin-top: 8px; }
    .product-review-card-stars .is-empty { color: #d8dde3; }
    .product-review-card-comment { color: #526071; font-size: 14px; line-height: 1.65; margin: 10px 0 0; overflow-wrap: anywhere; }
    .product-review-empty { color: #667085; margin: 0; }
    .review-form { background: #f7f8fb; border-radius: 18px; margin-top: 24px; padding: 24px; }
    .review-form .form-control, .review-form .form-select { border-color: #e7e7e7; border-radius: 10px; }
    .review-form button { background: #ee626b; border: 0; border-radius: 22px; color: #fff; font-weight: 600; padding: 10px 18px; }
    .review-form button:hover { background: #0071f8; }
    .product-detail-page .header-area {
      background-color: #0071f8 !important;
      border-radius: 0 0 25px 25px;
      box-shadow: 0 0 10px rgba(0, 0, 0, .15) !important;
      height: 80px !important;
      position: fixed !important;
      top: 0 !important;
      transition: transform .25s ease, background-color .5s ease, box-shadow .5s ease;
    }
    .product-detail-page .header-area.header-hidden { transform: translateY(-100%); }
    .product-detail-page .header-area .main-nav .logo { margin-top: 18px; }
    .product-detail-page .header-area .main-nav .logo img { max-width: 110px; }
    .product-detail-breadcrumb { color: #667085; font-size: 16px; margin-bottom: 26px; }
    .product-detail-breadcrumb ol { align-items: center; display: flex; flex-wrap: nowrap; gap: 8px; list-style: none; margin: 0; overflow: hidden; padding: 0; }
    .product-detail-breadcrumb li { color: #182230; flex: 0 0 auto; font-size: inherit; margin: 0; }
    .product-detail-breadcrumb li:last-child { flex: 1 1 auto; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .product-detail-breadcrumb li + li::before { color: #667085; content: "›"; margin-right: 8px; }
    .product-detail-breadcrumb a { color: #667085; text-decoration: none; }
    .product-detail-breadcrumb a:hover { color: #0071f8; }
    .product-detail-page .header-area.header-has-storefront-rating ~ .single-product.section { margin-top: 160px; }
    @media (min-width: 768px) and (max-width: 1199.98px) {
      .product-recommendation-track > .product-recommendation-item,
      .product-recommendation-track > .category-recommendation-item { flex-basis: calc((100% - 32px) / 3); max-width: calc((100% - 32px) / 3); }
    }
    @media (max-width: 767.98px) {
      .product-recommendation-header { align-items: flex-start; }
      .product-recommendation-track > .product-recommendation-item,
      .product-recommendation-track > .category-recommendation-item { flex-basis: calc((100% - 16px) / 2); max-width: calc((100% - 16px) / 2); }
      .product-reviews { padding: 20px; }
      .product-review-overview { gap: 18px; grid-template-columns: 1fr; }
      .product-review-average { align-items: flex-start; }
      .product-review-average-rating { flex-direction: row; }
    }
    @media (max-width: 767.98px) {
      .product-detail-page .single-product.section { margin-top: 88px; }
      .product-detail-page .header-area.header-has-storefront-rating ~ .single-product.section { margin-top: 128px; }
      .product-detail-page .single-product > .container {
        display: flex;
        flex-direction: column;
        max-width: 100%;
        overflow-x: clip;
      }
      .product-detail-page .single-product > .container > .row,
      .product-detail-page .single-product > .container > .row > .col-12.col-md-7,
      .product-detail-page .product-detail-panel,
      .product-detail-page .product-detail-panel > .row,
      .product-detail-page .product-detail-panel > .row > .col-md-5,
      .product-detail-page .product-detail-panel > .row > .col-md-7 {
        display: contents;
      }
      .product-detail-page .product-detail-panel > .row > .col-md-5,
      .product-detail-page .product-detail-panel > .row > .col-md-7,
      .product-detail-page .product-purchase-form {
        padding-left: 0;
        padding-right: 0;
      }
      .product-detail-page .product-detail-breadcrumb {
        font-size: 12px;
        line-height: 1.35;
        margin: 0 0 6px;
        min-width: 0;
        order: 0;
        width: 100%;
      }
      .product-detail-page .product-detail-breadcrumb ol { gap: 4px; min-width: 0; }
      .product-detail-page .product-detail-breadcrumb li:first-child { flex: 0 0 auto; }
      .product-detail-page .product-detail-breadcrumb li:not(:first-child):not(:last-child) {
        flex: 0 1 auto;
        max-width: 22%;
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
      }
      .product-detail-page .product-detail-breadcrumb li:last-child { max-width: none; }
      .product-detail-page .product-detail-breadcrumb li + li::before { margin-right: 4px; }
      .product-detail-page .product-detail-breadcrumb a {
        display: inline-block;
        max-width: 100%;
        overflow: hidden;
        text-overflow: ellipsis;
        vertical-align: bottom;
      }
      .product-detail-page .product-detail-image {
        aspect-ratio: auto;
        border-radius: 12px;
        height: min(68vw, 280px);
        order: 1;
      }
      .product-detail-page .product-detail-gallery {
        display: flex;
        gap: 6px;
        margin: 4px 0 8px;
        max-width: 100%;
        order: 3;
        overflow-x: auto;
        padding: 0 0 2px;
      }
      .product-detail-page .product-detail-gallery button { border-width: 1px; border-radius: 8px; flex: 0 0 44px; height: 44px; }
      .product-detail-page .product-detail-title {
        font-size: clamp(18px, 5vw, 20px) !important;
        line-height: 1.25 !important;
        margin: 0 0 2px;
        order: 4;
      }
      .product-detail-page .product-detail-summary { display: contents; }
      .product-detail-page .product-detail-rating {
        font-size: 12px;
        gap: 4px;
        margin: 0;
        order: 5;
      }
      .product-detail-page .product-detail-rating-star { font-size: 15px; }
      .product-detail-page .product-detail-review-count { font-size: 12px; }
      .product-detail-page .product-detail-currency { margin: 4px 0 0; order: 6; }
      .single-product .product-detail-currency .product-currency-switch button {
        font-size: 11px;
        height: 32px;
        min-width: 48px;
        padding: 0 8px;
      }
      .product-detail-page .product-detail-price {
        font-size: clamp(24px, 7vw, 28px);
        line-height: 1.2;
        margin-top: 0 !important;
        order: 7;
      }
      .product-detail-page .product-detail-highlights {
        border-bottom: 1px solid #eef1f5;
        border-top: 1px solid #eef1f5;
        margin: 6px 0 2px;
        order: 8;
        padding: 8px 0;
        width: 100%;
      }
      .product-detail-page .product-detail-account-features {
        display: grid;
        gap: 4px;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        margin: 0;
        width: 100%;
      }
      .single-product .product-detail-account-features li {
        align-items: center;
        flex-direction: column;
        font-size: 10px;
        gap: 4px;
        justify-content: flex-start;
        line-height: 1.2;
        min-width: 0;
        text-align: center;
      }
      .single-product .product-detail-account-features li span {
        color: #667085;
        display: block;
        font-size: 10px;
        line-height: 1.2;
        width: auto;
      }
      .product-detail-page .product-detail-account-features i { font-size: 16px; }
      .product-detail-page .product-detail-stock { font-size: 12px; margin-top: 2px; order: 9; }
      .product-detail-page .product-detail-sold { font-size: 12px; order: 10; }
      .product-detail-page .product-detail-description-card {
        background: transparent;
        border-top: 1px solid #eef1f5;
        border-radius: 0;
        margin: 8px 0 0;
        order: 11;
        padding: 12px 0 0;
      }
      .product-detail-page .product-detail-description-card h5 { font-size: 14px; margin: 0 0 6px; }
      .single-product .product-detail-description { font-size: 13px; line-height: 1.6; margin: 0; }
      .product-detail-page .product-purchase-form { display: block; margin: 0; order: 12; width: 100%; }
      .product-detail-page .single-product > .container > .product-reviews { order: 13; }
      .product-detail-page .single-product > .container > .product-recommendations { order: 14; }
      .product-detail-page { padding-bottom: calc(76px + env(safe-area-inset-bottom)); }
      .product-detail-buy { margin: 0; padding-bottom: 0; }
      .product-detail-buy label { font-size: 11px; margin-bottom: 4px; }
      .product-detail-buy-actions[data-mobile-purchase-bar] {
        align-items: center;
        background: #fff;
        border-top: 1px solid #e6eaf2;
        bottom: 0;
        box-shadow: 0 -8px 24px rgba(30, 56, 90, .12);
        display: grid;
        gap: 8px;
        grid-template-columns: minmax(0, .9fr) minmax(0, 1.3fr);
        left: 0;
        padding: 6px 12px calc(6px + env(safe-area-inset-bottom));
        position: fixed;
        right: 0;
        z-index: 1050;
      }
      .single-product .product-detail-buy .product-detail-buy-now { height: 44px; min-height: 44px; }
      .single-product .product-detail-buy .product-detail-add-cart { font-size: 13px; height: 44px; min-height: 44px; }
      .single-product .product-detail-buy .product-detail-buy-now { font-size: 14px; padding: 8px 10px; }
      .product-detail-page .storefront-whatsapp-float { bottom: calc(76px + env(safe-area-inset-bottom)); }
    }
    @media (min-width: 768px) {
      .single-product .product-purchase-form.col-md-5 { width: 41.66666667%; }
      .purchase-sheet {
        background: #fff;
        border: 1px solid #e6eaf2;
        border-radius: 24px;
        box-shadow: 0 16px 40px rgba(30, 56, 90, .08);
        color: #182230;
        inset: auto;
        margin: 0;
        max-height: none;
        max-width: none;
        overflow: visible;
        padding: clamp(26px, 3vw, 38px);
        position: static;
        transform: none;
        width: 100%;
      }
      .purchase-sheet-handle,
      .purchase-sheet-close,
      .purchase-sheet-product { display: none; }
      .purchase-sheet-desktop-title { color: #182230; display: block; font-size: clamp(24px, 2.2vw, 30px); font-weight: 700; letter-spacing: -.6px; margin: 0; }
      .purchase-sheet .product-detail-controls { margin-bottom: 26px; }
      .purchase-sheet .purchase-seller-note { margin-bottom: 18px; }
      .purchase-sheet-quantity { align-items: center; }
      .purchase-sheet-actions { grid-template-columns: 56px minmax(0, 1fr); }
      .purchase-sheet-actions .purchase-sheet-add-cart { font-size: 20px; padding: 0; }
      .product-detail-page .product-detail-buy-actions[data-mobile-purchase-bar] { display: none; }
    }
    @media (max-width: 767.98px) {
      body.product-detail-page {
        --accent: #1d5fe0;
        background: #fff;
        color: #111827;
        font-family: Inter, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
      }
      body.product-detail-page .header-area,
      body.product-detail-page .header-area.header-has-storefront-rating {
        background: #fff !important;
        border-radius: 0 !important;
        box-shadow: none !important;
        height: 56px !important;
        left: 0;
        overflow: visible;
        position: fixed !important;
        right: 0;
        top: 0 !important;
        z-index: 1090;
      }
      .product-detail-page .header-area .storefront-rating-banner { display: none !important; }
      .product-detail-page .header-area > .container,
      .product-detail-page .header-area > .container > .row,
      .product-detail-page .header-area > .container > .row > .col-12,
      .product-detail-page .header-area .main-nav { display: contents !important; }
      .product-detail-page .header-area .main-nav .logo,
      .product-detail-page .header-area .main-nav > .menu-trigger { display: none !important; }
      .product-detail-page .header-area .main-nav > .nav {
        align-items: stretch;
        background: #fff;
        border: 1px solid #eef0f3;
        border-radius: 0 0 16px 16px;
        box-shadow: 0 8px 20px rgba(17, 24, 39, .08);
        display: none;
        flex-direction: column;
        gap: 0;
        left: 0;
        margin: 0 !important;
        max-height: calc(100dvh - 56px);
        overflow-y: auto;
        padding: 8px 24px 16px;
        position: fixed;
        right: 0;
        top: 56px;
        width: 100%;
        z-index: 1095;
      }
      .product-detail-page .header-area .main-nav > .nav > li {
        border-bottom: 1px solid #eef0f3;
        min-height: 44px;
        width: 100%;
      }
      .product-detail-page .header-area .main-nav > .nav > li:last-child { border-bottom: 0; }
      .product-detail-page .header-area .main-nav > .nav > li > a {
        align-items: center;
        color: #111827 !important;
        display: flex;
        font-family: Inter, system-ui, sans-serif;
        font-size: 14px;
        justify-content: flex-start;
        min-height: 44px;
        padding: 10px 0;
        text-align: left;
      }
      .product-mobile-topbar {
        align-items: center;
        background: #fff;
        border-bottom: 1px solid #eef0f3;
        display: grid;
        grid-template-columns: 44px minmax(0, 1fr) 44px;
        height: 56px;
        left: 0;
        padding: 0 24px;
        position: fixed;
        right: 0;
        top: 0;
        z-index: 1100;
      }
      .product-mobile-topbar a,
      .product-mobile-menu-trigger {
        align-items: center;
        background: transparent;
        border: 0;
        border-radius: 12px;
        color: #111827;
        display: inline-flex;
        height: 44px;
        justify-content: center;
        padding: 0;
        width: 44px;
      }
      .product-mobile-topbar a:focus-visible,
      .product-mobile-menu-trigger:focus-visible {
        outline: 2px solid var(--accent);
        outline-offset: 2px;
      }
      .product-mobile-topbar a svg { height: 20px; width: 20px; }
      .product-mobile-topbar-title {
        color: #111827;
        font-size: 15px;
        font-weight: 600;
        line-height: 1.2;
        text-align: center;
      }
      .product-mobile-menu-trigger { cursor: pointer; position: relative; }
      .product-mobile-menu-icon,
      .product-mobile-menu-icon::before,
      .product-mobile-menu-icon::after {
        background: #111827;
        border-radius: 2px;
        content: "";
        height: 2px;
        position: absolute;
        transition: transform .18s ease, background-color .18s ease;
        width: 20px;
      }
      .product-mobile-menu-icon { left: 50%; top: 50%; transform: translate(-50%, -50%); }
      .product-mobile-menu-icon::before { top: -6px; }
      .product-mobile-menu-icon::after { top: 6px; }
      .product-mobile-menu-trigger.active .product-mobile-menu-icon { background: transparent; }
      .product-mobile-menu-trigger.active .product-mobile-menu-icon::before { transform: translateY(6px) rotate(45deg); }
      .product-mobile-menu-trigger.active .product-mobile-menu-icon::after { transform: translateY(-6px) rotate(-45deg); }
      .product-detail-page .single-product.section,
      .product-detail-page .header-area.header-has-storefront-rating ~ .single-product.section {
        margin-top: 56px !important;
        padding-top: 16px;
      }
      .product-detail-page .single-product > .container {
        padding: 0 24px 112px;
      }
      .product-detail-page .product-detail-panel {
        background: #fff;
        border: 0;
        border-radius: 0;
        box-shadow: none;
        padding: 0;
      }
      .product-detail-page .product-detail-breadcrumb {
        color: #5b6472;
        font-size: 12px;
        line-height: 1.4;
        margin: 0 0 16px;
        order: 0;
        width: 100%;
      }
      .product-detail-page .product-detail-breadcrumb ol { gap: 4px; }
      .product-detail-page .product-detail-breadcrumb li:first-child,
      .product-detail-page .product-detail-breadcrumb li:nth-child(n+4) { display: none; }
      .product-detail-page .product-detail-breadcrumb li { color: #5b6472; }
      .product-detail-page .product-detail-breadcrumb li + li::before {
        color: #5b6472;
        content: "/";
        margin-right: 4px;
      }
      .product-detail-page .product-detail-breadcrumb li:nth-child(2)::before {
        content: none;
        margin: 0;
      }
      .product-detail-page .product-detail-breadcrumb li:nth-child(n+4)::before { content: none; }
      .product-detail-page .product-detail-breadcrumb a { color: #5b6472; }
      .product-detail-page .product-detail-highlights { display: none; }
      .product-detail-page .product-detail-panel > .row > .col-md-7 {
        column-gap: 8px;
        display: grid;
        grid-template-areas:
          "title"
          "summary"
          "currency"
          "price";
        grid-template-columns: minmax(0, 1fr);
        order: 3;
        row-gap: 8px;
      }
      .product-detail-page .product-detail-image {
        aspect-ratio: auto;
        background: #f3f6fb;
        border: 0;
        border-radius: 20px;
        height: 300px;
        order: 1;
        width: 100%;
      }
      .product-detail-page .product-detail-gallery {
        gap: 8px;
        margin: 8px 0 0;
        order: 2;
      }
      .product-detail-page .product-detail-gallery button { border-color: #eef0f3; }
      .product-detail-page .product-detail-title {
        color: #111827;
        font-size: 24px !important;
        font-weight: 700;
        grid-area: title;
        letter-spacing: -.02em;
        line-height: 1.25 !important;
        margin: 0;
        order: 3;
      }
      .product-detail-page .product-detail-summary {
        align-items: center;
        display: flex;
        flex-wrap: nowrap;
        gap: 8px;
        grid-area: summary;
        margin: 0;
        min-width: 0;
        order: 4;
      }
      .product-detail-page .product-detail-rating {
        color: #5b6472;
        font-size: 13px;
        gap: 4px;
        grid-area: rating;
        margin: 0;
        order: 4;
        white-space: nowrap;
      }
      .product-detail-page .product-detail-rating > span:nth-child(2) { color: #111827; font-weight: 700; }
      .product-detail-page .product-detail-rating-star { color: #f59e0b; font-size: 15px; }
      .product-detail-page .product-detail-review-count { color: #5b6472; font-size: 13px; }
      .product-detail-page .product-detail-review-count-desktop { display: none; }
      .product-detail-page .product-detail-review-count-mobile { display: inline; }
      .product-detail-page .product-detail-sold,
      .product-detail-page .product-detail-stock {
        align-items: center;
        color: #5b6472;
        display: inline-flex;
        font-size: 13px;
        gap: 0;
        margin: 0;
        white-space: nowrap;
      }
      .product-detail-page .product-detail-sold { grid-area: sold; order: 5; }
      .product-detail-page .product-detail-stock {
        font-weight: 700;
        grid-area: stock;
        order: 6;
      }
      .product-detail-page .product-detail-stock:not(.is-unavailable) { color: #15803d; }
      .product-detail-page .product-detail-sold::before,
      .product-detail-page .product-detail-stock::before {
        background: #9ca3af;
        border-radius: 50%;
        content: "";
        flex: 0 0 3px;
        height: 3px;
        margin-right: 4px;
      }
      .product-detail-page .product-detail-currency {
        grid-area: currency;
        margin: 4px 0 0;
        order: 7;
      }
      .product-detail-page .product-currency-switch {
        align-items: center;
        background: #f3f4f6;
        border-radius: 999px;
        display: inline-flex;
        height: 40px;
        padding: 4px;
        position: relative;
      }
      .product-detail-page .product-currency-indicator { display: none !important; }
      .single-product .product-detail-currency .product-currency-switch button {
        background: transparent !important;
        border: 0 !important;
        border-radius: 999px !important;
        box-shadow: none !important;
        color: #5b6472 !important;
        font-family: Inter, system-ui, sans-serif;
        font-size: 13px;
        font-weight: 500;
        height: 32px;
        min-width: 56px;
        padding: 0 12px;
      }
      .single-product .product-detail-currency .product-currency-switch button[aria-pressed="true"] {
        background: #fff !important;
        box-shadow: 0 1px 2px rgba(0, 0, 0, .08) !important;
        color: var(--accent) !important;
        font-weight: 700;
      }
      .product-detail-page .product-detail-price-row {
        align-items: center;
        display: flex;
        flex-wrap: nowrap;
        gap: 8px;
        grid-area: price;
        margin-top: 0;
        min-width: 0;
        order: 8;
      }
      .product-detail-page .product-detail-price {
        color: var(--accent);
        font-size: 30px;
        font-weight: 700;
        letter-spacing: -.02em;
        line-height: 1.2;
        margin: 0 !important;
        order: 0;
        white-space: nowrap;
      }
      .product-detail-page .product-detail-discount {
        align-items: center;
        background: #e8f0fe;
        border-radius: 999px;
        color: #1d4fb8;
        display: inline-flex;
        flex: 0 0 auto;
        font-size: 12px;
        font-weight: 600;
        line-height: 1.2;
        order: 1;
        padding: 4px 10px;
        white-space: nowrap;
      }
      .product-detail-mobile-benefits {
        align-items: start;
        background: #f7f8fa;
        border-radius: 16px;
        display: grid;
        gap: 4px;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        margin: 16px 0 0;
        order: 9;
        padding: 16px 8px;
        width: 100%;
      }
      .product-detail-mobile-benefit {
        align-items: center;
        color: #5b6472;
        display: flex;
        flex-direction: column;
        font-size: 11px;
        font-weight: 500;
        gap: 8px;
        justify-content: flex-start;
        line-height: 1.35;
        min-width: 0;
        text-align: center;
      }
      .product-detail-mobile-benefit svg {
        color: var(--accent);
        flex: 0 0 22px;
        height: 22px;
        stroke: currentColor;
        stroke-linecap: round;
        stroke-linejoin: round;
        stroke-width: 1.8;
        width: 22px;
      }
      .product-detail-page .product-detail-description-card {
        background: transparent;
        border: 0;
        border-radius: 0;
        margin: 24px 0 0;
        order: 10;
        padding: 0;
      }
      .product-detail-page .product-detail-description-card h5 {
        color: #111827;
        font-size: 16px;
        font-weight: 600;
        margin: 0 0 8px;
      }
      .product-detail-page .product-detail-description-copy:not(.is-expanded)::after {
        display: none;
      }
      .single-product .product-detail-description {
        color: #374151;
        font-size: 14px;
        line-height: 22px;
        margin: 0;
      }
      .product-detail-page .product-purchase-form { order: 11; }
      .product-detail-page .product-detail-buy-actions[data-mobile-purchase-bar] {
        align-items: center;
        background: #fff;
        border-top: 1px solid #eef0f3;
        bottom: 0;
        box-shadow: none;
        display: grid;
        gap: 12px;
        grid-template-columns: 52px minmax(0, 1fr);
        left: 0;
        padding: 12px 24px calc(28px + env(safe-area-inset-bottom));
        position: fixed;
        right: 0;
        z-index: 1050;
      }
      .single-product .product-detail-buy .product-detail-add-cart {
        background: #fff;
        border: 1.5px solid #d5dae1;
        border-radius: 14px;
        color: #111827;
        height: 52px;
        min-height: 52px;
        padding: 0;
        width: 52px;
      }
      .single-product .product-detail-buy .product-detail-add-cart:hover:not(:disabled) {
        background: #f3f4f6;
        border-color: #d5dae1;
        color: #111827;
      }
      .single-product .product-detail-buy .product-detail-buy-now {
        background: var(--accent);
        border-radius: 14px;
        box-shadow: none;
        font-size: 16px;
        font-weight: 600;
        height: 52px;
        min-height: 52px;
        padding: 0 16px;
        width: 100%;
      }
      .single-product .product-detail-buy .product-detail-buy-now:hover:not(:disabled) { background: #174fc2; }
      .product-detail-page .storefront-whatsapp-float {
        bottom: calc(104px + env(safe-area-inset-bottom));
        height: 48px;
        right: 24px;
        width: 48px;
        z-index: 1040;
      }
      .product-detail-page .purchase-sheet-actions button,
      .product-detail-page .purchase-sheet-actions .purchase-sheet-buy-now {
        background: var(--accent);
        border-color: var(--accent);
        border-radius: 14px;
        color: #fff;
      }
      .product-detail-page .purchase-sheet-actions .purchase-sheet-add-cart {
        background: #fff;
        border: 1px solid #d5dae1;
        color: #111827;
      }
      .product-detail-page .product-detail-variant[aria-pressed="true"] {
        background: var(--accent);
        border-color: var(--accent);
      }
      .product-detail-page .product-reviews { margin-top: 32px; }
    }
    @media (max-width: 359.98px) {
      .product-detail-page .product-detail-panel > .row > .col-md-7 { column-gap: 4px; }
      .product-detail-page .product-detail-rating,
      .product-detail-page .product-detail-review-count,
      .product-detail-page .product-detail-sold,
      .product-detail-page .product-detail-stock { font-size: 11px; }
      .product-detail-page .product-detail-sold::before,
      .product-detail-page .product-detail-stock::before { margin-right: 4px; }
      .product-detail-page .product-detail-price { font-size: 26px; }
      .product-detail-page .product-detail-discount { font-size: 11px; padding: 4px 8px; }
    }
  </style>
</head>
<body class="product-detail-page storefront-page">
  <div id="js-preloader" class="js-preloader">
    <div class="preloader-inner">
      <span class="dot"></span>
      <div class="dots"><span></span><span></span><span></span></div>
    </div>
  </div>

  <x-storefront-header />
  <nav class="product-mobile-topbar" aria-label="Navigasi produk">
    <a href="{{ route('shop') }}" aria-label="Kembali ke toko">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
        <path d="M19 12H5M12 19l-7-7 7-7" />
      </svg>
    </a>
    <span class="product-mobile-topbar-title">Detail Produk</span>
    <button
      class="menu-trigger product-mobile-menu-trigger"
      type="button"
      aria-label="{{ __('store.toggle_navigation') }}"
      aria-expanded="false"
      aria-controls="storefront-main-navigation"
    ><span class="product-mobile-menu-icon" aria-hidden="true"></span></button>
  </nav>

  @php
    $isAccountProduct = $product->is_account_listing
        || in_array(
            $product->itemCategory?->localizedName(),
            [__('item_categories.account'), __('item_categories.akun')],
            true,
        );
    $productImages = array_map(
        fn ($image) => \Illuminate\Support\Facades\Storage::disk('public')->url($image),
        $product->galleryImages(),
    );
    $productImage = $productImages[0] ?? asset('images/trending-01.jpg');
    $productGalleryImages = array_values(array_filter($productImages, fn ($image) => $image !== $productImage));
    $variantCount = $product->variants->count();
    $showVariantSelector = $variantCount > 1;
    $hasAvailableVariant = $product->variants->where('stock', '>', 0)->isNotEmpty();
    $selectedIdrPrice = 'Rp '.rtrim(rtrim(number_format($product->priceInIdr((float) $selectedVariant->price, $currencyRates), 2, ',', '.'), '0'), ',');
    $discountPercent = rtrim(rtrim(number_format((float) $product->discount_percent, 2, '.', ''), '0'), '.');
    $robuxTransactionsDisabled = $product->usesRobuxPricing()
        && ! $currencyRates->bobuxTransactionsEnabled($product->bobuxType());
  @endphp

  <main class="single-product section">
    <div class="container">
      <nav class="product-detail-breadcrumb" aria-label="Breadcrumb">
        <ol>
          <li><a href="{{ route('home') }}">{{ __('store.home') }}</a></li>
          <li><a href="{{ route('shop', ['currency' => $selectedCurrency === 'idr' ? null : $selectedCurrency]) }}">{{ __('store.shop') }}</a></li>
          <li><a href="{{ route('shop.category', ['game' => $product->gameCategory->slug, 'currency' => $selectedCurrency === 'idr' ? null : $selectedCurrency]) }}">{{ $product->gameCategory->name }}</a></li>
          @if ($product->itemCategory)
            <li><a href="{{ route('shop.category', ['game' => $product->gameCategory->slug, 'item_category' => $product->itemCategory->slug, 'currency' => $selectedCurrency === 'idr' ? null : $selectedCurrency]) }}">{{ $product->itemCategory->localizedName() }}</a></li>
          @endif
          @foreach ($product->itemSubcategories as $itemSubcategory)
            <li><a href="{{ route('shop.category', ['game' => $product->gameCategory->slug, 'item_category' => $product->itemCategory->slug, 'item_subcategory' => $itemSubcategory->slug, 'currency' => $selectedCurrency === 'idr' ? null : $selectedCurrency]) }}">{{ $itemSubcategory->localizedName() }}</a></li>
          @endforeach
          <li aria-current="page">{{ $product->localizedName() }}</li>
        </ol>
      </nav>
      @if ($isAccountProduct)
        <div class="product-detail-highlights">
          <ul class="product-detail-account-features" aria-label="{{ __('store.account_features') }}">
            <li><i class="fa fa-shield" aria-hidden="true"></i><span>{{ __('store.account_security') }}</span></li>
            <li><i class="fa fa-user-secret" aria-hidden="true"></i><span>{{ __('store.account_anti_hackback') }}</span></li>
            <li><i class="fa fa-check-circle" aria-hidden="true"></i><span>{{ __('store.account_full_selection') }}</span></li>
          </ul>
        </div>
      @else
        <div class="product-detail-highlights">
          <ul class="product-detail-account-features" aria-label="{{ __('store.product_benefits') }}">
            <li><i class="fa fa-shield" aria-hidden="true"></i><span>{{ __('store.buyer_protection') }}</span></li>
            <li><i class="fa fa-hand-holding-usd" aria-hidden="true"></i><span>{{ __('store.money_back_guarantee') }}</span></li>
            <li><i class="fa fa-headset" aria-hidden="true"></i><span>{{ __('store.customer_service_availability') }}</span></li>
          </ul>
        </div>
      @endif
      <section class="product-detail-mobile-benefits" aria-label="{{ __('store.product_benefits') }}">
        <div class="product-detail-mobile-benefit">
          <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <path d="M12 3 19 6v5c0 4.5-3 8-7 10-4-2-7-5.5-7-10V6l7-3Z" />
            <path d="m9 12 2 2 4-4" />
          </svg>
          <span>{{ __('store.buyer_protection') }}</span>
        </div>
        <div class="product-detail-mobile-benefit">
          <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <path d="M20 7v5h-5M4 17v-5h5" />
            <path d="M5.7 9a7 7 0 0 1 11.6-2L20 9M4 15l2.7 2a7 7 0 0 0 11.6-2" />
            <path d="M12 8.5v7m2-5.5c0-1.1-.9-2-2-2s-2 .7-2 1.7 1 1.5 2 1.8 2 .8 2 1.8-.9 1.7-2 1.7-2-.9-2-2" />
          </svg>
          <span>{{ __('store.money_back_guarantee') }}</span>
        </div>
        <div class="product-detail-mobile-benefit">
          <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <path d="M4 13v-2a8 8 0 0 1 16 0v2" />
            <path d="M4 13h3v6H6a2 2 0 0 1-2-2v-4Zm16 0h-3v6h1a2 2 0 0 0 2-2v-4ZM17 19a5 5 0 0 1-5 3h-1" />
          </svg>
          <span>{{ __('store.customer_service_availability') }}</span>
        </div>
      </section>
      <div class="row align-items-start g-4">
        <div class="col-12 col-md-7">
          <div class="product-detail-panel">
            <div class="row g-4 {{ $isAccountProduct ? 'align-items-start' : 'align-items-center' }}">
                <div class="col-md-5">
                  <div class="product-detail-image">
                    <img src="{{ $productImage }}" alt="{{ $product->localizedName() }}" data-product-gallery-main>
                  </div>
                  @if (count($productGalleryImages) > 0)
                    <div class="product-detail-gallery" aria-label="Product images">
                      @foreach ($productGalleryImages as $image)
                        <button type="button" aria-label="Show product image {{ $loop->iteration + 1 }}" aria-pressed="false" data-product-gallery-thumbnail data-image-url="{{ $image }}">
                          <img src="{{ $image }}" alt="">
                        </button>
                      @endforeach
                    </div>
                  @endif
                </div>
                <div class="col-md-7">
                  <h1 @class(['product-detail-title', 'mt-0' => $isAccountProduct])>{{ $product->localizedName() }}</h1>
                  <div class="product-detail-currency" data-product-currency-toggle role="group" aria-label="Pilih mata uang">
                    <div class="product-currency-switch" data-product-currency-switch>
                      <span class="product-currency-indicator" data-product-currency-indicator aria-hidden="true"></span>
                      <button class="btn btn-sm" type="button" data-product-currency="idr" aria-pressed="{{ $selectedCurrency === 'idr' ? 'true' : 'false' }}">IDR</button>
                      <button class="btn btn-sm" type="button" data-product-currency="myr" aria-pressed="{{ $selectedCurrency === 'myr' ? 'true' : 'false' }}">RM</button>
                      <button class="btn btn-sm" type="button" data-product-currency="usd" aria-pressed="{{ $selectedCurrency === 'usd' ? 'true' : 'false' }}">USD</button>
                    </div>
                  </div>
                  <div class="product-detail-price-row">
                    <div class="product-detail-price mt-2" data-product-price aria-live="polite">{{ match ($selectedCurrency) {
                      'myr' => 'RM '.number_format($product->priceInMyr((float) $selectedVariant->price, $currencyRates), 2),
                      'usd' => '$'.number_format($product->priceInUsd((float) $selectedVariant->price, $currencyRates), 2),
                      default => $selectedIdrPrice,
                    } }}</div>
                    @if ($product->hasDiscount())
                      <span class="product-detail-discount">Diskon {{ $discountPercent }}%</span>
                    @endif
                  </div>
                  <div class="product-detail-summary">
                    <div class="product-detail-rating" aria-label="Rating {{ number_format($averageRating, 1) }} dari 5">
                      <span class="product-detail-rating-star" aria-hidden="true">★</span>
                      <span>{{ number_format($averageRating, 1) }}</span>
                      <span class="product-detail-review-count" aria-label="{{ __('store.review_count', ['count' => $reviewCount]) }}"><span class="product-detail-review-count-desktop">({{ __('store.review_count', ['count' => $reviewCount]) }})</span><span class="product-detail-review-count-mobile">{{ number_format($reviewCount) }}</span></span>
                    </div>
                    <span class="product-detail-sold">{{ __('store.sold_count', ['count' => number_format($soldCount)]) }}</span>
                    <div
                      class="product-detail-stock {{ $selectedVariant->stock < 1 ? 'is-unavailable' : '' }}"
                      data-product-stock
                      data-available-label="{{ __('store.stock_count', ['count' => '']) }}"
                      data-unavailable-label="{{ __('store.stock_empty') }}"
                      aria-live="polite"
                    >
                      {{ $selectedVariant->stock > 0 ? __('store.stock_count', ['count' => number_format($selectedVariant->stock, 0, ',', '.')]) : __('store.stock_empty') }}
                    </div>
                  </div>
                </div>
            </div>
          </div>
          <section class="product-detail-description-card" aria-labelledby="product-description-heading" data-scroll-reveal>
            <h5 id="product-description-heading">{{ __('store.description') }}</h5>
            <div
              id="product-description-copy"
              class="product-detail-description-copy {{ \Illuminate\Support\Str::length($productDescription) > 320 ? '' : 'is-expanded' }}"
              data-product-description
            >
              <p class="product-detail-description mb-0">{{ $productDescription }}</p>
            </div>
            @if (\Illuminate\Support\Str::length($productDescription) > 320)
              <button
                class="product-detail-description-toggle"
                type="button"
                aria-expanded="false"
                aria-controls="product-description-copy"
                data-product-description-toggle
                data-show-more-label="{{ __('store.show_more') }}"
                data-show-less-label="{{ __('store.show_less') }}"
              >{{ __('store.show_more') }}</button>
            @endif
          </section>
        </div>
        <form class="product-purchase-form col-12 col-md-5" method="POST" action="{{ route('cart.items.store') }}" data-cart-add data-added-label="{{ __('store.added_to_cart') }}" data-adding-label="{{ __('store.adding_to_cart') }}" data-request-error-label="{{ __('store.cart_add_failed') }}">
          @csrf
          <input type="hidden" name="variant_id" value="{{ $selectedVariant->id }}" data-order-variant-id>
          <input type="hidden" name="currency" value="{{ $selectedCurrency }}" data-order-currency>
          @php
                $selectedUnitPrice = $currencyRates->convertIdrTo(
                    $product->priceInIdr((float) $selectedVariant->price, $currencyRates),
                    $selectedCurrency,
                );
                $selectedCurrencySymbol = match ($selectedCurrency) {
                    'myr' => 'RM',
                    'usd' => '$',
                    default => 'Rp',
                };
              @endphp
          <dialog class="purchase-sheet purchase-details-panel product-purchase-card" id="purchase-sheet" data-purchase-sheet aria-label="{{ $product->localizedName() }}">
                <div class="purchase-sheet-handle" aria-hidden="true" data-purchase-sheet-handle></div>
                <button class="purchase-sheet-close" type="button" aria-label="{{ __('store.close') }}" data-close-purchase-sheet>
                  <i class="fa fa-times" aria-hidden="true"></i>
                </button>
                <h2 class="purchase-sheet-desktop-title">{{ __('store.purchase_details_title') }}</h2>
                <div class="purchase-sheet-product">
                  @if ($product->image)
                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($product->image) }}" alt="">
                  @else
                    <span class="purchase-sheet-image-placeholder" aria-hidden="true"><i class="fa fa-gamepad"></i></span>
                  @endif
                  <div class="purchase-sheet-product-copy">
                    <h2>{{ $product->localizedName() }}</h2>
                    <strong class="purchase-sheet-product-price" data-purchase-sheet-price>{{ match ($selectedCurrency) {
                        'myr' => 'RM '.number_format($product->priceInMyr((float) $selectedVariant->price, $currencyRates), 2),
                        'usd' => '$'.number_format($product->priceInUsd((float) $selectedVariant->price, $currencyRates), 2),
                        default => $selectedIdrPrice,
                    } }}</strong>
                    <span class="purchase-sheet-product-stock" data-purchase-sheet-stock>{{ $selectedVariant->stock > 0 ? __('store.stock_count', ['count' => number_format($selectedVariant->stock)]) : __('store.stock_empty') }}</span>
                  </div>
                </div>

                <div class="product-detail-controls">
                  <div @class(['product-detail-variants', 'd-none' => ! $showVariantSelector]) role="group" aria-label="{{ __('store.choose_variant') }}">
                    <label class="form-label mb-0">{{ __('store.choose_variant') }}</label>
                    @foreach ($product->variants as $variant)
                      @php
                        $idrPriceInIdr = $product->priceInIdr((float) $variant->price, $currencyRates);
                        $idrPrice = 'Rp '.rtrim(rtrim(number_format($idrPriceInIdr, 2, ',', '.'), '0'), ',');
                        $myrPriceValue = $product->priceInMyr((float) $variant->price, $currencyRates);
                        $usdPriceValue = $product->priceInUsd((float) $variant->price, $currencyRates);
                        $myrPrice = 'RM '.number_format($myrPriceValue, 2);
                        $usdPrice = '$'.number_format($usdPriceValue, 2);
                      @endphp
                      <button
                        class="product-detail-variant"
                        type="button"
                        data-product-variant
                        value="{{ $variant->id }}"
                        data-idr="{{ $idrPrice }}"
                        data-myr="{{ $myrPrice }}"
                        data-usd="{{ $usdPrice }}"
                        data-idr-value="{{ $idrPriceInIdr }}"
                        data-myr-value="{{ $myrPriceValue }}"
                        data-usd-value="{{ $usdPriceValue }}"
                        data-stock="{{ $variant->stock }}"
                        data-minimum="{{ $variant->minimum_quantity }}"
                        data-maximum="{{ min($variant->maximum_quantity, $variant->stock) }}"
                        aria-pressed="{{ $variant->id === $selectedVariant->id ? 'true' : 'false' }}"
                        aria-disabled="{{ $variant->stock < 1 ? 'true' : 'false' }}"
                        @disabled($variant->stock < 1)
                      >
                        <span class="product-detail-variant-name">{{ $variant->name }}</span>
                        <span class="product-detail-variant-stock">{{ $variant->stock > 0 ? __('store.stock_count', ['count' => number_format($variant->stock)]) : __('store.stock_empty') }}</span>
                        @if ($product->bobuxType() === 'login')
                          <span class="product-detail-variant-bobux">{{ __('store.bobux_amount', ['count' => number_format((float) $variant->bobux_amount)]) }}</span>
                        @endif
                      </button>
                    @endforeach
                  </div>
                </div>

                <div class="purchase-account-fields" data-purchase-fields>
                  @foreach ($product->purchaseFields() as $field)
                    <div class="purchase-account-field">
                      <label for="purchase-field-{{ $field['key'] }}">{{ $field['label'] }}</label>
                      <input
                        id="purchase-field-{{ $field['key'] }}"
                        name="purchase_details[{{ $field['key'] }}]"
                        type="{{ $field['type'] }}"
                        maxlength="255"
                        autocomplete="{{ $field['type'] === 'password' ? 'new-password' : 'off' }}"
                        required
                      >
                    </div>
                  @endforeach
                </div>

                <div class="purchase-seller-note">
                  <label for="seller-note">{{ __('store.seller_note') }}</label>
                  <textarea
                    class="form-control"
                    id="seller-note"
                    name="seller_note"
                    rows="3"
                    placeholder="{{ __('store.seller_note_placeholder') }}"
                  ></textarea>
                </div>

                <div class="purchase-sheet-quantity">
                  <div class="product-detail-quantity" data-quantity-stepper>
                    <label class="visually-hidden" for="order-quantity">{{ __('store.quantity') }}</label>
                    <div class="product-detail-quantity-control">
                      <button class="product-detail-quantity-button" type="button" aria-label="{{ __('store.decrease_quantity') }}" data-quantity-step="decrease" data-quantity-decrement disabled>
                        <i class="fa fa-minus" aria-hidden="true"></i>
                      </button>
                      <input id="order-quantity" name="quantity" type="number" inputmode="numeric" min="{{ $selectedVariant->minimum_quantity }}" max="{{ min($selectedVariant->maximum_quantity, $selectedVariant->stock) }}" step="1" value="{{ $selectedVariant->minimum_quantity }}" required data-order-quantity data-stock="{{ $selectedVariant->stock }}" data-stock-error-label="{{ __('store.stock_not_enough') }}">
                      <button class="product-detail-quantity-button" type="button" aria-label="{{ __('store.increase_quantity') }}" data-quantity-step="increase" data-quantity-increment @disabled($selectedVariant->minimum_quantity >= min($selectedVariant->maximum_quantity, $selectedVariant->stock))>
                        <i class="fa fa-plus" aria-hidden="true"></i>
                      </button>
                    </div>
                  </div>
                  <div class="purchase-sheet-subtotal">
                    <span>{{ __('store.subtotal') }}</span>
                    <strong data-purchase-sheet-subtotal>{{ $selectedCurrencySymbol }} {{ number_format($selectedUnitPrice * $selectedVariant->minimum_quantity, $selectedCurrency === 'idr' ? 0 : 2, ',', '.') }}</strong>
                  </div>
                </div>

                @if ($robuxTransactionsDisabled)
                  <p class="text-danger small mb-2" role="status">{{ __('store.robux_transactions_disabled') }}</p>
                @endif

                <div class="purchase-sheet-actions">
                  <button class="purchase-sheet-add-cart" type="submit" aria-label="{{ __('store.add_product_to_cart', ['product' => $product->localizedName()]) }}" title="{{ __('store.add_to_cart') }}" data-purchase-sheet-action="cart" data-order-submit @disabled($selectedVariant->stock < 1 || $robuxTransactionsDisabled)>
                    <i class="fa fa-shopping-cart" aria-hidden="true"></i>
                    <span class="visually-hidden">{{ __('store.add_to_cart') }}</span>
                  </button>
                  <button class="purchase-sheet-buy-now" type="submit" formaction="{{ route('checkout.direct') }}" data-checkout-submit data-purchase-sheet-action="buy" data-order-submit @disabled($selectedVariant->stock < 1 || $robuxTransactionsDisabled)>{{ __('store.buy_now') }}</button>
                </div>
              </dialog>

              <div class="product-detail-buy">
                <div class="product-detail-buy-actions" data-mobile-purchase-bar>
                  <button class="product-detail-add-cart" type="button" aria-label="{{ __('store.add_product_to_cart', ['product' => $product->localizedName()]) }}" aria-haspopup="dialog" aria-controls="purchase-sheet" data-open-purchase-sheet data-purchase-action="cart" data-order-submit @disabled(! $hasAvailableVariant || $robuxTransactionsDisabled)>
                    <i class="fa fa-shopping-cart" aria-hidden="true"></i>
                  </button>
                  <button class="product-detail-buy-now" type="button" aria-haspopup="dialog" aria-controls="purchase-sheet" data-open-purchase-sheet data-purchase-action="buy" data-order-submit @disabled(! $hasAvailableVariant || $robuxTransactionsDisabled)>{{ __('store.buy_now_mobile') }}</button>
                </div>
              </div>
        </form>
      </div>

      @include('components.product-reviews', [
          'product' => $product,
          'averageRating' => $averageRating,
          'reviewCount' => $reviewCount,
          'reviewRatingCounts' => $reviewRatingCounts,
          'canReviewOrder' => $canReviewOrder,
          'hasReviewed' => $hasReviewed,
      ])

      @if ($recommendedProducts->isNotEmpty())
        <section class="product-recommendations" aria-labelledby="item-recommendations-heading" data-recommendation-carousel data-scroll-reveal>
          <div class="product-recommendation-header">
            <div class="section-heading">
              <h6>{{ __('store.similar_products') }}</h6>
              <h2 id="item-recommendations-heading">{{ __('store.more_category_products', ['category' => $product->itemCategory->localizedName()]) }}</h2>
            </div>
            <div class="product-recommendation-controls" data-recommendation-controls hidden>
              <button type="button" aria-label="{{ __('store.carousel_previous') }}" aria-controls="recommended-products-track" data-recommendation-previous disabled>
                <span aria-hidden="true">&lsaquo;</span>
              </button>
              <button type="button" aria-label="{{ __('store.carousel_next') }}" aria-controls="recommended-products-track" data-recommendation-next disabled>
                <span aria-hidden="true">&rsaquo;</span>
              </button>
            </div>
          </div>
          <div class="product-recommendation-track product-recommendation-items" id="recommended-products-track" role="region" aria-labelledby="item-recommendations-heading" tabindex="0" data-recommendation-track>
            @foreach ($recommendedProducts as $recommendedProduct)
              @php
                $availableVariants = $recommendedProduct->variants->where('stock', '>', 0);
                $priceVariants = $availableVariants->isNotEmpty() ? $availableVariants : $recommendedProduct->variants;
                $recommendedPrice = $priceVariants->min(fn ($variant) => $recommendedProduct->priceInIdr((float) $variant->price, $currencyRates));
                $recommendedImage = $recommendedProduct->image
                    ? \Illuminate\Support\Facades\Storage::disk('public')->url($recommendedProduct->image)
                    : asset('images/trending-0'.(($loop->index % 4) + 1).'.jpg');
              @endphp
              <div class="product-recommendation-item">
                <article class="product-recommendation-card">
                  <a href="{{ route('product-details.show', ['product' => $recommendedProduct->slug, 'currency' => $selectedCurrency === 'idr' ? null : $selectedCurrency]) }}">
                    <img src="{{ $recommendedImage }}" alt="{{ $recommendedProduct->name }}">
                    <div class="product-recommendation-copy">
                      <span>{{ $recommendedProduct->gameCategory->name }}</span>
                      <h3>{{ $recommendedProduct->name }}</h3>
                      <div class="product-recommendation-price">{{ __('store.starts_at') }} Rp {{ number_format((float) $recommendedPrice, 0, ',', '.') }}</div>
                    </div>
                  </a>
                </article>
              </div>
            @endforeach
          </div>
        </section>
      @endif

      @if ($recommendedGameProducts->isNotEmpty())
        <section class="product-recommendations" aria-labelledby="game-product-recommendations-heading" data-recommendation-carousel data-scroll-reveal>
          <div class="product-recommendation-header">
            <div class="section-heading">
              <h6>{{ __('store.explore_other_products') }}</h6>
              <h2 id="game-product-recommendations-heading">{{ __('store.recommended_products') }}</h2>
            </div>
            <div class="product-recommendation-controls" data-recommendation-controls hidden>
              <button type="button" aria-label="{{ __('store.carousel_previous') }}" aria-controls="recommended-game-products-track" data-recommendation-previous disabled>
                <span aria-hidden="true">&lsaquo;</span>
              </button>
              <button type="button" aria-label="{{ __('store.carousel_next') }}" aria-controls="recommended-game-products-track" data-recommendation-next disabled>
                <span aria-hidden="true">&rsaquo;</span>
              </button>
            </div>
          </div>
          <div class="product-recommendation-track product-recommendation-items" id="recommended-game-products-track" role="region" aria-labelledby="game-product-recommendations-heading" tabindex="0" data-recommendation-track>
            @foreach ($recommendedGameProducts as $recommendedProduct)
              @php
                $availableVariants = $recommendedProduct->variants->where('stock', '>', 0);
                $priceVariants = $availableVariants->isNotEmpty() ? $availableVariants : $recommendedProduct->variants;
                $recommendedPrice = $priceVariants->min(fn ($variant) => $recommendedProduct->priceInIdr((float) $variant->price, $currencyRates));
                $recommendedImage = $recommendedProduct->image
                    ? \Illuminate\Support\Facades\Storage::disk('public')->url($recommendedProduct->image)
                    : asset('images/trending-0'.(($loop->index % 4) + 1).'.jpg');
              @endphp
              <div class="product-recommendation-item">
                <article class="product-recommendation-card">
                  <a href="{{ route('product-details.show', ['product' => $recommendedProduct->slug, 'currency' => $selectedCurrency === 'idr' ? null : $selectedCurrency]) }}">
                    <img src="{{ $recommendedImage }}" alt="{{ $recommendedProduct->name }}">
                    <div class="product-recommendation-copy">
                      <span>{{ $recommendedProduct->gameCategory->name }}</span>
                      <h3>{{ $recommendedProduct->name }}</h3>
                      <div class="product-recommendation-price">{{ __('store.starts_at') }} Rp {{ number_format((float) $recommendedPrice, 0, ',', '.') }}</div>
                    </div>
                  </a>
                </article>
              </div>
            @endforeach
          </div>
        </section>
      @endif

      @if ($recommendedItemCategories->isNotEmpty())
        <section class="product-recommendations" aria-labelledby="item-category-recommendations-heading" data-recommendation-carousel data-scroll-reveal>
          <div class="product-recommendation-header">
            <div class="section-heading">
              <h6>{{ __('store.explore_other_items') }}</h6>
              <h2 id="item-category-recommendations-heading">{{ __('store.recommended_item_categories') }}</h2>
            </div>
            <div class="product-recommendation-controls" data-recommendation-controls hidden>
              <button type="button" aria-label="{{ __('store.carousel_previous') }}" aria-controls="recommended-item-categories-track" data-recommendation-previous disabled>
                <span aria-hidden="true">&lsaquo;</span>
              </button>
              <button type="button" aria-label="{{ __('store.carousel_next') }}" aria-controls="recommended-item-categories-track" data-recommendation-next disabled>
                <span aria-hidden="true">&rsaquo;</span>
              </button>
            </div>
          </div>
          <div class="product-recommendation-track" id="recommended-item-categories-track" role="region" aria-labelledby="item-category-recommendations-heading" tabindex="0" data-recommendation-track>
            @foreach ($recommendedItemCategories as $recommendedCategory)
              @php
                $categoryImage = $recommendedCategory->image
                    ? \Illuminate\Support\Facades\Storage::disk('public')->url($recommendedCategory->image)
                    : ($recommendedCategory->products->first()?->image
                        ? \Illuminate\Support\Facades\Storage::disk('public')->url($recommendedCategory->products->first()->image)
                        : asset('images/categories-0'.(($loop->index % 5) + 1).'.jpg'));
              @endphp
              <div class="category-recommendation-item">
                <a class="category-recommendation-card d-block text-decoration-none" href="{{ route('shop', ['currency' => $selectedCurrency === 'idr' ? null : $selectedCurrency, 'item_category' => $recommendedCategory->slug]) }}">
                  <img src="{{ $categoryImage }}" alt="{{ $recommendedCategory->localizedName() }}">
                  <h3>{{ $recommendedCategory->localizedName() }}</h3>
                </a>
              </div>
            @endforeach
          </div>
        </section>
      @endif

    </div>
  </main>

  <x-storefront-footer />

  <script src="{{ asset('vendor/jquery/jquery.min.js') }}"></script>
  <script src="{{ asset('vendor/bootstrap/js/bootstrap.min.js') }}"></script>
</body>
</html>
