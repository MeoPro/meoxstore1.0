<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ __('store.cart_title') }} | Meoxstore</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet" media="(max-width: 767.98px)">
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
        .cart-page { display: flex; flex-direction: column; min-height: 100vh; min-height: 100dvh; }
        .cart-page main.cart-main { flex: 1 0 auto; margin-top: 0; min-height: 18rem; width: 100%; }
        .cart-page > .storefront-footer { flex: 0 0 auto; margin-top: auto; }
        .cart-empty-state {
            align-items: flex-start;
            background: #fff;
            border: 1px solid #e6eaef;
            border-radius: 16px;
            display: flex;
            flex-direction: column;
            gap: 12px;
            max-width: 640px;
            padding: 24px;
        }
        .cart-empty-state h1 { color: #182230; font-size: 22px; font-weight: 650; margin: 0; }
        .cart-empty-description { color: #697586; margin: 0 !important; }
        .cart-empty-button { align-items: center; display: inline-flex; min-height: 44px; }
        .cart-layout { align-items: start; display: grid; gap: 36px; grid-template-columns: minmax(0, 2fr) minmax(280px, 1fr); }
        .cart-items { min-width: 0; }
        .cart-toolbar { align-items: center; border-bottom: 1px solid #e3e7ec; display: flex; gap: 18px; justify-content: space-between; padding: 14px 0; }
        .cart-toolbar-actions { align-items: center; display: flex; gap: 16px; }
        .cart-toolbar .form-check { margin: 0; }
        .cart-item { align-items: center; border-bottom: 1px solid #e3e7ec; display: grid; gap: 16px; grid-template-columns: minmax(0, 1fr) auto; padding: 22px 0; }
        .cart-item-main { align-items: center; display: flex; gap: 12px; min-width: 0; }
        .cart-item-main img { background: #f5f6f8; border-radius: 9px; flex: 0 0 auto; height: 96px; object-fit: cover; width: 96px; }
        .cart-item-main h2 { font-size: 16px; font-weight: 650; margin: 0 0 5px; }
        .cart-item-main .form-check-input { flex: 0 0 auto; margin: 0; }
        .cart-item-price { color: #1976bd; font-size: 18px; font-weight: 700; }
        .cart-item-subtotal { color: #798394; display: block; font-size: 12px; font-weight: 400; margin-top: 4px; }
        .cart-actions { align-items: center; display: flex; flex-wrap: wrap; gap: 8px; }
        .cart-quantity-form { align-items: center; display: inline-flex; gap: 0; }
        .cart-quantity-form form { display: flex; margin: 0; }
        .cart-quantity { border: 1px solid #dce3ec; border-left: 0; border-radius: 0; border-right: 0; display: inline-flex; font-weight: 650; justify-content: center; min-height: 38px; padding: 5px 3px; text-align: center; width: 44px; }
        .cart-quantity-step { align-items: center; background: #fff; border: 1px solid #dce3ec; color: #344054; display: inline-flex; font-size: 17px; height: 38px; justify-content: center; width: 36px; }
        .cart-quantity-step[data-quantity-decrease] { border-radius: 8px 0 0 8px; }
        .cart-quantity-step[data-quantity-increase] { border-radius: 0 8px 8px 0; }
        .cart-quantity-step:hover:not(:disabled) { background: #f1f6fd; color: #2877c9; }
        .cart-quantity-step:disabled { color: #aab3c0; }
        .cart-item-details { position: relative; }
        .cart-item-details summary { color: #536174; cursor: pointer; font-size: 12px; font-weight: 600; white-space: nowrap; }
        .cart-item-details form { background: #f8f9fb; border: 1px solid #e3e7ec; border-radius: 12px; margin-top: 10px; padding: 14px; position: absolute; right: 0; top: 100%; width: min(380px, 80vw); z-index: 3; }
        .cart-item-details .form-control { background: #fff; }
        .cart-seller-note { color: #697586; font-size: 13px; margin: 8px 0 0; overflow-wrap: anywhere; }
        .cart-summary { background: #fff; border: 1px solid #dce3ec; border-radius: 5px; padding: 22px; position: sticky; top: 20px; }
        .cart-summary-title { font-size: 16px; font-weight: 650; margin: 0 0 22px; }
        .cart-summary-total { border-bottom: 1px solid #e3e7ec; display: flex; font-size: 14px; justify-content: space-between; padding-bottom: 18px; }
        .cart-summary-bill { display: flex; font-size: 17px; font-weight: 700; justify-content: space-between; padding: 18px 0; }
        .cart-summary .btn-checkout { background: #009b69; border: 0; border-radius: 5px; color: #fff; font-weight: 650; min-height: 48px; }
        .cart-summary .btn-checkout:hover:not(:disabled) { background: #00845a; color: #fff; }
        .cart-summary .btn-checkout:disabled { cursor: not-allowed; opacity: .55; }
        .cart-continue-shopping { display: none; }
        .cart-items-warning { margin: 12px 0 0; }
        .cart-action-bar { background: rgba(255, 255, 255, .98); border-top: 1px solid #e6eaef; bottom: var(--keyboard-inset, 0px); box-shadow: 0 -5px 20px rgba(24, 34, 48, .08); display: none; left: 0; padding: 12px 0 calc(12px + env(safe-area-inset-bottom, 0px)); position: fixed; right: 0; z-index: 1030; }
        .cart-action-inner { align-items: center; display: flex; gap: 20px; justify-content: space-between; margin: 0 auto; max-width: 1120px; padding: 0 20px; }
        .cart-action-total { display: grid; gap: 2px; min-width: 0; }
        .cart-action-total-label { color: #697586; font-size: 12px; }
        .cart-action-total strong { color: #182230; font-size: 20px; line-height: 1.25; white-space: nowrap; }
        .cart-action-bar .btn-checkout { background: #009b69; border: 0; border-radius: 9px; color: #fff; font-weight: 650; min-height: 48px; min-width: 170px; padding: 0 22px; white-space: nowrap; }
        .cart-action-bar .btn-checkout:hover:not(:disabled) { background: #00845a; color: #fff; }
        .cart-action-bar .btn-checkout:disabled { background: #aab3c0; color: #fff; cursor: not-allowed; opacity: 1; }
        .cart-action-bar .btn-checkout:focus-visible { box-shadow: 0 0 0 3px rgba(0, 155, 105, .25); outline: 0; }
        .page-heading.header-text { border-radius: 0 0 56px 56px; padding: 108px 0 22px; }
        .page-heading.header-text h3 { font-size: 26px; margin: 10px 0; }
        @media (max-width: 900px) { .cart-layout { grid-template-columns: 1fr; } .cart-summary { position: static; } }
        .cart-item-variant.cart-item-variant-single { display: none; }
        .cart-desktop-purchase-summary { display: none; }
        @media (min-width: 992px) {
            .cart-page .page-heading.header-text {
                background: #fff;
                border-radius: 0;
                color: #182230;
                padding: 128px 0 12px;
                text-align: left;
            }
            .cart-page .page-heading.header-text h3 { color: #182230; font-size: 26px; margin: 0; text-transform: none; }
            .cart-page .page-heading.header-text .breadcrumb,
            .cart-items > h1 { display: none; }
            .cart-page main.section { margin-top: 0; }
            .cart-toolbar .form-check-input { accent-color: #2877c9; }
            .cart-toolbar-actions [data-delete-selected] { color: #2877c9 !important; font-size: 15px; font-weight: 600; }
            .cart-item-price { text-align: right; }
            .cart-unit-price-desktop { color: #697586; font-size: 13px; }
            .cart-item-subtotal { color: #1976bd; font-size: 20px; font-weight: 700; }
            .cart-actions {
                align-items: start;
                display: grid;
                gap: 0 16px;
                grid-column: 1 / -1;
                grid-template-columns: minmax(0, 1fr) auto auto;
            }
            .cart-actions .cart-quantity-form { grid-column: 3; grid-row: 1; justify-self: end; }
            .cart-item-details { grid-column: 1; grid-row: 1; min-width: 0; position: static; width: 100%; }
            .cart-item-details > details > summary { display: none; }
            .cart-item-details form {
                margin-top: 12px;
                position: static;
                width: 100%;
                z-index: auto;
            }
            .cart-item-remove-form { grid-column: 2; grid-row: 1; justify-self: end; position: static; }
            .cart-item-remove-button {
                align-items: center;
                background: transparent;
                border: 0;
                color: #536174 !important;
                display: inline-flex;
                height: 38px;
                justify-content: center;
                padding: 0;
                width: 38px;
            }
            .cart-item-remove-button .fa-trash { font-size: 18px; }
            .cart-stock-badge {
                border: 1px solid #e87524;
                border-radius: 6px;
                color: #c04a12;
                display: inline-flex;
                font-size: 12px;
                font-weight: 500;
                margin-bottom: 8px;
                padding: 3px 8px;
            }
            .cart-desktop-purchase-summary { display: block; }
            .cart-desktop-purchase-heading {
                align-items: center;
                display: flex;
                justify-content: space-between;
            }
            .cart-desktop-purchase-heading strong { color: #344054; font-size: 15px; font-weight: 650; }
            .cart-desktop-details-toggle {
                background: transparent;
                border: 0;
                color: #2877c9;
                font-size: 14px;
                font-weight: 600;
                min-height: 36px;
                padding: 0 8px;
            }
            .cart-desktop-details-toggle:focus-visible { outline: 2px solid #2877c9; outline-offset: 2px; }
            .cart-desktop-purchase-rows { display: grid; gap: 8px; margin-top: 4px; }
            .cart-desktop-purchase-row {
                color: #697586;
                display: grid;
                font-size: 13px;
                gap: 16px;
                grid-template-columns: minmax(160px, 40%) minmax(0, 1fr);
            }
            .cart-desktop-purchase-row span:last-child { color: #344054; overflow-wrap: anywhere; }
        }
        @media (max-width: 767.98px) {
            body.cart-page {
                --accent: #1d5fe0;
                background: #fff;
                color: #111827;
                font-family: Inter, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            }
            .cart-page .header-area,
            .cart-page .page-heading.header-text { display: none !important; }
            .cart-page main.cart-main { padding-top: 76px; }
            .cart-empty-state { border-radius: 16px; padding: 20px; }
            .cart-empty-state h1 { font-size: 19px; }
            .cart-mobile-topbar {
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
            .cart-mobile-topbar a {
                align-items: center;
                color: #111827;
                display: inline-flex;
                height: 44px;
                justify-content: center;
                width: 44px;
            }
            .cart-mobile-topbar a { border-radius: 12px; text-decoration: none; }
            .cart-mobile-topbar a:focus-visible {
                outline: 2px solid var(--accent);
                outline-offset: 2px;
            }
            .cart-mobile-menu-toggle {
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
            .cart-mobile-menu-toggle:focus-visible {
                outline: 2px solid var(--accent);
                outline-offset: 2px;
            }
            .cart-mobile-menu {
                background: #fff;
                border: 1px solid #eef0f3;
                border-radius: 12px;
                box-shadow: 0 4px 14px rgba(17, 24, 39, .1);
                display: grid;
                gap: 2px;
                padding: 6px;
                position: absolute;
                right: 24px;
                top: calc(100% + 8px);
                width: min(220px, calc(100vw - 48px));
            }
            .cart-mobile-menu[hidden] { display: none; }
            .cart-mobile-menu a {
                border-radius: 8px;
                color: #111827;
                font-size: 14px;
                justify-content: flex-start;
                min-height: 44px;
                padding: 0 12px;
                text-decoration: none;
                width: 100%;
            }
            .cart-mobile-menu a:hover { background: #f7f8fa; }
            .cart-mobile-topbar-title {
                color: #111827;
                font-size: 15px;
                font-weight: 600;
                line-height: 1.2;
                text-align: center;
            }
            .cart-page main.section { margin: 0; padding: 56px 0 0; }
            .cart-page main.section > .container { max-width: 100%; padding: 0 24px; }
            .cart-layout { display: block; gap: 0; }
            .cart-summary,
            .cart-items > h1 { display: none; }
            .cart-toolbar {
                align-items: center;
                border-bottom: 1px solid #eef0f3;
                display: flex;
                gap: 8px;
                height: 44px;
                justify-content: space-between;
                padding: 0;
            }
            .cart-toolbar .form-check { align-items: center; display: flex; gap: 8px; min-width: 0; padding: 0; white-space: nowrap; }
            .cart-toolbar .form-check-input,
            .cart-item-main .form-check-input {
                accent-color: var(--accent);
                height: 20px;
                width: 20px;
            }
            .cart-toolbar .form-check-input { flex: 0 0 20px; margin: 0; position: static; }
            .cart-toolbar .form-check span {
                color: #111827;
                font-size: 14px;
                font-weight: 500;
                overflow: hidden;
                text-overflow: ellipsis;
            }
            .cart-toolbar-actions { flex: 0 0 auto; gap: 8px; }
            .cart-toolbar-actions [data-selected-count] { display: none; }
            .cart-toolbar-actions [data-delete-selected] {
                align-items: center;
                color: #b91c1c !important;
                display: inline-flex;
                font-size: 14px;
                font-weight: 500;
                height: 44px;
                max-width: 45vw;
                overflow: hidden;
                padding: 0;
                text-decoration: none;
                text-overflow: ellipsis;
                white-space: nowrap;
            }
            .cart-toolbar-actions [data-delete-selected]:disabled { color: #9ca3af !important; }
            .cart-item {
                align-items: start;
                border-bottom: 1px solid #eef0f3;
                display: grid;
                gap: 0 8px;
                grid-template-columns: 20px 56px minmax(0, 1fr);
                padding: 16px 0;
                position: relative;
            }
            .cart-item-main {
                align-items: start;
                display: grid;
                gap: 8px;
                grid-column: 1 / -1;
                grid-template-columns: 20px 56px minmax(0, 1fr);
                min-width: 0;
            }
            .cart-item-main .form-check-input { margin: 3px 0 0; }
            .cart-item-main img {
                background: #f3f6fb;
                border-radius: 14px;
                height: 56px;
                object-fit: contain;
                width: 56px;
            }
            .cart-item-main-info { min-width: 0; padding-right: 44px; }
            .cart-item-main h2 {
                color: #111827;
                display: -webkit-box;
                font-size: 15px;
                font-weight: 600;
                line-height: 1.35;
                margin: 0 0 4px;
                overflow: hidden;
                text-overflow: ellipsis;
                -webkit-box-orient: vertical;
                -webkit-line-clamp: 2;
            }
            .cart-item-variant-line {
                color: #5b6472;
                font-size: 12px;
                line-height: 1.4;
                overflow-wrap: anywhere;
            }
            .cart-item-variant { display: inline; }
            .cart-unit-price-mobile { color: #5b6472; white-space: nowrap; }
            .cart-seller-note { color: #5b6472; font-size: 12px; margin: 6px 0 0; }
            .cart-item-price { display: none; }
            .cart-actions {
                align-items: center;
                display: flex;
                flex-wrap: wrap;
                gap: 10px 8px;
                grid-column: 3;
                margin-top: 10px;
                min-width: 0;
            }
            .cart-quantity-form {
                align-items: center;
                background: #f3f4f6;
                border-radius: 999px;
                display: inline-flex;
                flex: 0 0 auto;
                gap: 0;
                height: 44px;
                padding: 0 4px;
            }
            .cart-quantity-form form { display: flex; margin: 0; }
            .cart-quantity-step {
                align-items: center;
                background: transparent;
                border: 0;
                border-radius: 50%;
                color: #111827;
                display: inline-flex;
                flex: 0 0 44px;
                font-size: 0;
                height: 44px;
                justify-content: center;
                padding: 0;
                position: relative;
                width: 44px;
            }
            .cart-quantity-step::before {
                background: #fff;
                border-radius: 50%;
                content: "";
                height: 30px;
                position: absolute;
                width: 30px;
            }
            .cart-quantity-step::after {
                content: "−";
                font-size: 18px;
                line-height: 1;
                position: relative;
            }
            .cart-quantity-step[data-quantity-increase]::before { background: var(--accent); }
            .cart-quantity-step[data-quantity-increase]::after { color: #fff; content: "+"; }
            .cart-quantity-step:disabled::before { background: #e5e7eb; }
            .cart-quantity-step:disabled::after { color: #5b6472; }
            .cart-quantity {
                background: transparent;
                border: 0;
                color: #111827;
                flex: 0 0 32px;
                font-size: 14px;
                font-weight: 600;
                height: 32px;
                min-height: 32px;
                padding: 0;
                width: 32px;
            }
            .cart-item-subtotal-mobile {
                color: #111827;
                font-size: 15px;
                font-weight: 700;
                margin-left: auto;
                white-space: nowrap;
            }
            .cart-item-details { flex: 1 0 100%; margin-top: 0; min-width: 0; position: static; }
            .cart-item-details-toggle {
                align-items: center;
                background: #fff;
                border: 1.5px solid #d5dae1;
                border-radius: 12px;
                color: #5b6472;
                display: flex;
                gap: 8px;
                height: 44px;
                padding: 0 12px;
                text-align: left;
                width: 100%;
            }
            .cart-item-details-toggle:focus-visible {
                outline: 2px solid var(--accent);
                outline-offset: 2px;
            }
            .cart-item-details-toggle > .fa-user { color: #5b6472; font-size: 16px; }
            .cart-details-summary-value {
                color: #111827;
                flex: 1 1 auto;
                font-size: 14px;
                font-weight: 600;
                min-width: 0;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }
            .cart-details-summary-placeholder { color: #5b6472; flex: 1 1 auto; font-size: 14px; }
            .cart-details-required {
                background: #fef2f2;
                border-radius: 999px;
                color: #b91c1c;
                flex: 0 0 auto;
                font-size: 11px;
                font-weight: 600;
                line-height: 1.2;
                padding: 4px 8px;
            }
            .cart-details-chevron { color: #5b6472; transition: transform .18s ease; }
            .cart-item-details-toggle[aria-expanded="true"] .cart-details-chevron { transform: rotate(180deg); }
            .cart-item-details > details { width: 100%; }
            .cart-item-details > details > summary { display: none; }
            .cart-item-details form {
                background: #f7f8fa;
                border: 0;
                border-radius: 12px;
                margin: 8px 0 0;
                padding: 12px;
                position: static;
                width: 100%;
            }
            .cart-item-details form .mb-3 { margin: 0 0 10px !important; }
            .cart-item-details .form-label { color: #111827; font-size: 12px; font-weight: 600; margin-bottom: 6px; }
            .cart-required-mark { color: #b91c1c; }
            .cart-item-details .form-control {
                background: #fff;
                border: 1px solid #d5dae1;
                border-radius: 10px;
                color: #111827;
                font-size: 14px;
                min-height: 44px;
            }
            .cart-item-details form textarea.form-control { min-height: 72px; }
            .cart-item-details form .btn[data-cart-details-save] {
                background: var(--accent);
                border: 0;
                border-radius: 12px;
                color: #fff;
                font-size: 14px;
                font-weight: 600;
                height: 40px;
                width: 100%;
            }
            .cart-item-details form .btn[data-cart-details-save]:disabled {
                background: #e5e7eb;
                color: #5b6472;
                cursor: not-allowed;
                opacity: 1;
            }
            .cart-item-remove-form { position: absolute; right: 0; top: 16px; }
            .cart-item-remove-button {
                align-items: center;
                background: transparent;
                border: 0;
                color: #b91c1c;
                display: inline-flex;
                height: 44px;
                justify-content: center;
                padding: 0;
                width: 44px;
            }
            .cart-item-remove-button .fa-trash { font-size: 18px; }
            .cart-continue-shopping {
                align-items: center;
                color: var(--accent);
                display: inline-flex;
                font-size: 14px;
                font-weight: 600;
                gap: 8px;
                height: 44px;
                margin-top: 8px;
                text-decoration: none;
            }
            .cart-panel {
                background: #f7f8fa;
                border: 1px solid #eef0f3;
                border-radius: 16px;
                padding: 16px;
            }
            .cart-panel > h1 { color: #111827; font-size: 18px; font-weight: 600; }
            .cart-panel .btn-primary {
                align-items: center;
                background: var(--accent);
                border: 0;
                border-radius: 12px;
                display: inline-flex;
                min-height: 44px;
                padding: 0 16px;
            }
            .cart-action-bar {
                background: #fff;
                border-top: 1px solid #eef0f3;
                box-shadow: none;
                display: block;
                padding: 12px 0 calc(28px + env(safe-area-inset-bottom, 0px));
                z-index: 1050;
            }
            .cart-action-inner { gap: 12px; max-width: none; padding: 0 24px; }
            .cart-action-total { flex: 0 0 auto; gap: 2px; }
            .cart-action-total-label { color: #5b6472; font-size: 12px; }
            .cart-action-total strong { color: #111827; font-size: 20px; font-weight: 700; }
            .cart-action-bar .btn-checkout {
                background: var(--accent);
                border: 0;
                border-radius: 14px;
                color: #fff;
                flex: 1 1 auto;
                font-size: 16px;
                font-weight: 600;
                height: 52px;
                min-height: 52px;
                min-width: 0;
                padding: 0 12px;
            }
            .cart-action-bar .btn-checkout:hover:not(:disabled) { background: #174fbd; color: #fff; }
            .cart-action-bar .btn-checkout:disabled {
                background: #e5e7eb;
                color: #5b6472;
                cursor: not-allowed;
                opacity: 1;
            }
            .cart-action-bar .btn-checkout:focus-visible {
                box-shadow: 0 0 0 3px rgba(29, 95, 224, .25);
                outline: 0;
            }
            body.has-cart-action-bar { padding-bottom: calc(104px + env(safe-area-inset-bottom, 0px)); }
            .cart-page.has-cart-action-bar .storefront-whatsapp-float {
                bottom: calc(88px + env(safe-area-inset-bottom, 0px) + var(--keyboard-inset, 0px));
                height: 48px;
                right: 24px;
                width: 48px;
            }
        }
    </style>
</head>
<body class="storefront-page cart-page {{ $items->isNotEmpty() ? 'has-cart-action-bar' : '' }}">
    <x-storefront-header />
    <nav class="cart-mobile-topbar d-md-none" aria-label="{{ __('store.cart_title') }}">
        <a href="{{ route('shop') }}" aria-label="{{ __('store.continue_shopping') }}">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
        </a>
        <span class="cart-mobile-topbar-title">{{ __('store.cart_title') }}</span>
        <button class="cart-mobile-menu-toggle" type="button" aria-label="{{ __('store.toggle_navigation') }}" aria-expanded="false" aria-controls="cart-mobile-menu" data-cart-mobile-menu-toggle>
            <i class="fa-solid fa-bars" aria-hidden="true"></i>
        </button>
        <div class="cart-mobile-menu" id="cart-mobile-menu" hidden>
            <a href="{{ route('home') }}">{{ __('store.home') }}</a>
            <a href="{{ route('shop') }}">{{ __('store.shop') }}</a>
            <a href="{{ route('orders.lookup') }}">{{ __('store.track_order') }}</a>
            <a href="{{ route('cart.index') }}">{{ __('store.cart') }}</a>
        </div>
    </nav>
    <div class="page-heading header-text">
        <div class="container"><div class="row"><div class="col-lg-12">
            <h3>{{ __('store.cart_title') }}</h3>
            <span class="breadcrumb"><a href="{{ route('home') }}">{{ __('store.home') }}</a> &gt; {{ __('store.cart') }}</span>
        </div></div></div>
    </div>
    <main class="section cart-main">
        <div class="container">
            @if (session('success'))
                <div class="alert alert-success" role="status">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
            @endif
            <div class="alert alert-danger" role="alert" data-cart-quantity-error hidden></div>
            <section>
                @if ($items->isEmpty())
                    <div class="cart-panel cart-empty-state">
                        <h1 class="h3">{{ __('store.cart_title') }}</h1>
                        <p class="cart-empty-description">{{ __('store.empty_cart') }}</p>
                        <a class="btn btn-primary rounded-pill cart-empty-button" href="{{ route('shop') }}">{{ __('store.continue_shopping') }}</a>
                    </div>
                @else
                    <form id="cart-checkout-form" method="POST" action="{{ route('cart.checkout') }}">
                        @csrf
                        <input type="hidden" name="currency" value="{{ $currency }}">
                    </form>
                    @php($availableItems = $items->filter(fn (array $item): bool => $item['available']))
                    @php($selectedTotal = $availableItems->sum('displaySubtotal'))
                    @php($selectedProductCount = $availableItems->sum('quantity'))
                    @php($selectedItemsHaveRequiredDetails = $availableItems->every(fn (array $item): bool => collect($item['purchaseFields'])->every(fn (array $field): bool => filled($item['details']['purchase_details'][$field['key']] ?? $item['details'][$field['key']] ?? null))))
                    <div class="cart-layout">
                        <div class="cart-items">
                            <h1 class="h3 mb-2">{{ __('store.cart_title') }}</h1>
                            <div class="cart-toolbar">
                                <label class="form-check d-flex align-items-center gap-2" for="cart-select-all">
                                    <input class="form-check-input mt-0" id="cart-select-all" type="checkbox" data-cart-select-all @checked($availableItems->isNotEmpty())>
                                    <span>{{ __('store.select_all_products') }}</span>
                                </label>
                                <div class="cart-toolbar-actions">
                                    <span class="text-secondary small" data-selected-count>{{ $selectedProductCount }}</span>
                                    <button class="btn btn-link text-danger btn-sm p-0" type="submit" form="cart-checkout-form" formaction="{{ route('cart.items.selected.destroy') }}" formmethod="POST" data-delete-selected>
                                        {{ __('store.remove_selected') }}
                                    </button>
                                </div>
                            </div>
                            @if ($hasUnavailableItems)
                                <div class="alert alert-warning cart-items-warning" role="status">{{ __('store.cart_item_unavailable') }}</div>
                            @endif
                            @foreach ($items as $item)
                                @php($variant = $item['variant'])
                                @php($purchaseFields = $item['purchaseFields'])
                                @php($purchaseSummaryField = collect($purchaseFields)->first(fn (array $field): bool => $field['type'] !== 'password'))
                                @php($purchaseSummaryValue = $purchaseSummaryField ? ($item['details']['purchase_details'][$purchaseSummaryField['key']] ?? $item['details'][$purchaseSummaryField['key']] ?? '') : '')
                                @php($purchaseDetailsComplete = collect($purchaseFields)->every(fn (array $field): bool => filled($item['details']['purchase_details'][$field['key']] ?? $item['details'][$field['key']] ?? null)))
                                @php($sellerNote = $item['details']['seller_note'] ?? '')
                                @php($purchaseDetailsId = 'cart-purchase-details-'.$item['variantId'].'-'.$item['unitIndex'])
                                <article class="cart-item">
                                    <div class="cart-item-main">
                                        <input
                                            class="form-check-input"
                                            form="cart-checkout-form"
                                            type="checkbox"
                                            name="items[{{ $item['variantId'] }}][{{ $item['unitIndex'] }}]"
                                            value="1"
                                            aria-label="{{ __('store.select_for_checkout') }}"
                                            data-cart-select
                                            data-subtotal="{{ $item['displaySubtotal'] }}"
                                            data-selected-quantity="{{ $item['quantity'] }}"
                                            data-purchase-details-complete="{{ $purchaseDetailsComplete ? 'true' : 'false' }}"
                                            @checked($variant && $item['available'])
                                            @disabled(! $variant || ! $item['available'])
                                        >
                                        @if ($variant?->product?->image)
                                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($variant->product->image) }}" alt="{{ $variant->product->localizedName() }}">
                                        @else
                                            <img src="{{ asset('images/trending-01.jpg') }}" alt="">
                                        @endif
                                        <div class="cart-item-main-info">
                                            <h2>{{ $variant?->product?->localizedName() ?? __('store.unavailable') }}</h2>
                                            <div class="cart-item-variant-line">
                                                <span class="cart-item-variant {{ $variant?->product?->variants_count == 1 ? 'cart-item-variant-single' : '' }}">{{ $variant?->name ?? __('store.unavailable') }}</span>
                                                @if ($variant)
                                                    <span class="cart-unit-price-desktop d-none d-md-inline">@if ($variant->product->variants_count > 1) · @endif {{ $item['currencySymbol'] }} {{ number_format($item['displayUnitPrice'], $item['currency'] === 'idr' ? 0 : 2, ',', '.') }}</span>
                                                    <span class="cart-unit-price-mobile d-md-none">@if ($variant->product->variants_count > 1) · @endif {{ $item['currencySymbol'] }} {{ number_format($item['displayUnitPrice'], $item['currency'] === 'idr' ? 0 : 2, ',', '.') }}</span>
                                                @endif
                                            </div>
                                            @unless ($item['available'])
                                                <div class="text-danger small">
                                                    {{ $item['robuxUnavailable'] ? __('store.robux_transactions_disabled') : __('store.unavailable') }}
                                                </div>
                                            @endunless
                                            @if ($item['details']['seller_note'] ?? false)
                                                <p class="cart-seller-note"><strong>{{ __('store.seller_note') }}:</strong> {{ $item['details']['seller_note'] }}</p>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="cart-item-price">
                                        @if ($variant && $item['available'])
                                            <span class="cart-stock-badge d-none d-lg-inline-flex">Stok {{ $variant->stock }}</span>
                                        @endif
                                        <span class="cart-item-subtotal">{{ $item['currencySymbol'] }} {{ number_format($item['displaySubtotal'], $item['currency'] === 'idr' ? 0 : 2, ',', '.') }}</span>
                                    </div>
                                    <div class="cart-actions">
                                        @if ($variant && $item['canChangeQuantity'])
                                            <div
                                                class="cart-quantity-form"
                                                data-cart-quantity-controls
                                                data-variant-id="{{ $item['variantId'] }}"
                                                data-group-quantity="{{ $item['groupQuantity'] }}"
                                                data-variant-quantity="{{ $item['variantQuantity'] }}"
                                                data-unit-indexes="{{ json_encode($item['unitIndexes']) }}"
                                                data-unit-price="{{ $item['displayUnitPrice'] }}"
                                                data-minimum-quantity="{{ $variant->minimum_quantity }}"
                                                data-maximum-quantity="{{ $item['maximumQuantity'] }}"
                                            >
                                                <form method="POST" action="{{ route('cart.items.update', $variant) }}" data-cart-quantity-form>
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="quantity" value="{{ max(0, $item['groupQuantity'] - 1) }}">
                                                    <input type="hidden" name="unit_index" value="{{ $item['unitIndex'] }}">
                                                    <button class="cart-quantity-step" type="submit" data-quantity-decrease aria-label="{{ __('store.quantity_decrease') }}" @disabled(! $item['canDecreaseQuantity'])>−</button>
                                                </form>
                                                <span class="cart-quantity" aria-live="polite">{{ $item['quantity'] }}</span>
                                                <form method="POST" action="{{ route('cart.items.update', $variant) }}" data-cart-quantity-form>
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="quantity" value="{{ $item['groupQuantity'] > 0 ? $item['groupQuantity'] + 1 : max(1, $variant->minimum_quantity) }}">
                                                    <input type="hidden" name="unit_index" value="{{ $item['unitIndex'] }}">
                                                    <button class="cart-quantity-step" type="submit" data-quantity-increase aria-label="{{ __('store.quantity_increase') }}" @disabled(! $item['canIncreaseQuantity'])>+</button>
                                                </form>
                                            </div>
                                        @elseif ($variant && $item['groupQuantity'] === 0)
                                            <div class="cart-quantity-form is-disabled">
                                                <span class="cart-quantity" aria-live="polite">0</span>
                                            </div>
                                        @endif
                                        <strong class="cart-item-subtotal-mobile d-md-none">{{ $item['currencySymbol'] }} {{ number_format($item['displaySubtotal'], $item['currency'] === 'idr' ? 0 : 2, ',', '.') }}</strong>
                                        @if ($variant)
                                            <div class="cart-item-details">
                                                @if ($item['groupQuantity'] > 0 || $item['canChangeQuantity'])
                                                    <button class="cart-item-details-toggle d-md-none" type="button" aria-expanded="false" aria-controls="{{ $purchaseDetailsId }}" data-cart-purchase-toggle>
                                                        <i class="fa-regular fa-user" aria-hidden="true"></i>
                                                        @if (filled($purchaseSummaryValue))
                                                            <span class="cart-details-summary-value">{{ $purchaseSummaryValue }}</span>
                                                        @else
                                                            <span class="cart-details-summary-placeholder">Isi data order</span>
                                                        @endif
                                                        @if (! $purchaseDetailsComplete && $purchaseFields !== [])
                                                            <span class="cart-details-required">Wajib</span>
                                                        @endif
                                                        <i class="fa-solid fa-chevron-down cart-details-chevron" aria-hidden="true"></i>
                                                    </button>
                                                    <div class="cart-desktop-purchase-summary">
                                                        <div class="cart-desktop-purchase-heading">
                                                            <strong>{{ __('store.order_information') }}</strong>
                                                            <button class="cart-desktop-details-toggle" type="button" aria-expanded="false" aria-controls="{{ $purchaseDetailsId }}" data-cart-purchase-toggle data-cart-desktop-purchase-toggle>Atur</button>
                                                        </div>
                                                        <div class="cart-desktop-purchase-rows">
                                                            @foreach (collect($purchaseFields)->filter(fn (array $field): bool => $field['type'] !== 'password')->take(2) as $field)
                                                                @php($savedFieldValue = $item['details']['purchase_details'][$field['key']] ?? $item['details'][$field['key']] ?? '')
                                                                <div class="cart-desktop-purchase-row">
                                                                    <span>{{ $field['label'] }}</span>
                                                                    <span>{{ filled($savedFieldValue) ? $savedFieldValue : '-' }}</span>
                                                                </div>
                                                            @endforeach
                                                            <div class="cart-desktop-purchase-row">
                                                                <span>{{ __('store.seller_note') }}</span>
                                                                <span>{{ filled($sellerNote) ? $sellerNote : '-' }}</span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <details id="{{ $purchaseDetailsId }}" data-cart-purchase-details>
                                                        <summary>{{ __('store.purchase_details') }}</summary>
                                                        <form method="POST" action="{{ route('cart.items.details.update', $variant) }}" data-cart-purchase-form>
                                                            @csrf
                                                            @method('PATCH')
                                                            <input type="hidden" name="unit_index" value="{{ $item['unitIndex'] }}">
                                                            @foreach ($purchaseFields as $field)
                                                                @php($savedFieldValue = $item['details']['purchase_details'][$field['key']] ?? $item['details'][$field['key']] ?? '')
                                                                @php($hasSavedFieldValue = filled($savedFieldValue))
                                                                <div class="mb-3">
                                                                    <label class="form-label" for="purchase-field-{{ $item['variantId'] }}-{{ $item['unitIndex'] }}-{{ $field['key'] }}">
                                                                        {{ $field['label'] }}
                                                                        @if ($field['type'] !== 'password' || ! $hasSavedFieldValue)
                                                                            <span class="cart-required-mark d-md-none" aria-hidden="true">*</span>
                                                                        @endif
                                                                    </label>
                                                                    <input class="form-control" id="purchase-field-{{ $item['variantId'] }}-{{ $item['unitIndex'] }}-{{ $field['key'] }}" name="purchase_details[{{ $field['key'] }}]" type="{{ $field['type'] }}" autocomplete="{{ $field['type'] === 'password' ? 'new-password' : 'off' }}" value="{{ $field['type'] === 'password' ? '' : $savedFieldValue }}" maxlength="255" {{ $field['type'] !== 'password' || ! $hasSavedFieldValue ? 'required' : '' }}>
                                                                    @if ($field['type'] === 'password')
                                                                        <small class="form-text">{{ ! $hasSavedFieldValue ? __('store.password_missing') : __('store.password_unchanged_help') }}</small>
                                                                    @endif
                                                                </div>
                                                            @endforeach
                                                            <div class="mb-3">
                                                                <label class="form-label" for="seller-note-{{ $item['variantId'] }}-{{ $item['unitIndex'] }}">{{ __('store.seller_note') }}</label>
                                                                <textarea class="form-control" id="seller-note-{{ $item['variantId'] }}-{{ $item['unitIndex'] }}" name="seller_note" rows="2">{{ $sellerNote }}</textarea>
                                                            </div>
                                                            <button class="btn btn-outline-primary btn-sm d-none d-md-inline-block" type="submit" data-cart-details-save>{{ __('store.save_details') }}</button>
                                                            <button class="btn btn-outline-primary btn-sm d-md-none" type="submit" data-cart-details-save @disabled(! $purchaseDetailsComplete)>Simpan</button>
                                                        </form>
                                                    </details>
                                                @endif
                                            </div>
                                        @endif
                                        <form method="POST" action="{{ $variant && $item['groupQuantity'] > 0 ? route('cart.items.units.destroy', ['variant' => $variant, 'unitIndex' => $item['unitIndex']]) : route('cart.items.destroy', $item['variantId']) }}" class="cart-item-remove-form">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-link text-danger btn-sm cart-item-remove-button" type="submit" aria-label="{{ __('store.remove') }}">
                                                <span class="d-none d-md-inline d-lg-none">{{ __('store.remove') }}</span>
                                                <i class="fa-solid fa-trash d-md-none d-lg-inline" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                        <aside class="cart-summary">
                            <h2 class="cart-summary-title">{{ __('store.cart_summary') }}</h2>
                            <div class="cart-summary-total">
                                <span>{{ __('store.cart_total') }} (<span data-selected-item-label>{{ $selectedProductCount }}</span>)</span>
                                <strong><span data-selected-total>{{ $currencySymbol }} {{ number_format((float) $selectedTotal, $currency === 'idr' ? 0 : 2, ',', '.') }}</span></strong>
                            </div>
                            <div class="cart-summary-bill">
                                <span>{{ __('store.total') }}</span>
                                <strong><span data-selected-total-copy>{{ $currencySymbol }} {{ number_format((float) $selectedTotal, $currency === 'idr' ? 0 : 2, ',', '.') }}</span></strong>
                            </div>
                            @if ($hasUnavailableItems)
                                <p class="text-danger small">{{ __('store.cart_item_unavailable') }}</p>
                            @endif
                            <button class="btn btn-checkout w-100" type="submit" form="cart-checkout-form" data-checkout-button @disabled($selectedProductCount === 0 || ! $selectedItemsHaveRequiredDetails)>
                                {{ __('store.buy_selected') }} (<span data-selected-item-label>{{ $selectedProductCount }}</span>)
                            </button>
                            <a class="d-block text-center mt-3" href="{{ route('shop') }}">{{ __('store.continue_shopping') }}</a>
                        </aside>
                    </div>
                    <a class="cart-continue-shopping" href="{{ route('shop') }}">
                        <i class="fa-solid fa-arrow-left d-md-none" aria-hidden="true"></i>
                        {{ __('store.continue_shopping') }}
                    </a>
                @endif
            </section>
        </div>
    </main>
    @if ($items->isNotEmpty())
        <div class="cart-action-bar" data-viewport-action-bar role="region" aria-label="{{ __('store.cart_summary') }}">
            <div class="cart-action-inner">
                <div class="cart-action-total" aria-live="polite">
                    <span class="cart-action-total-label">{{ __('store.total') }} (<span data-selected-item-label>{{ $selectedProductCount }}</span>)</span>
                    <strong data-selected-total>{{ $currencySymbol }} {{ number_format((float) $selectedTotal, $currency === 'idr' ? 0 : 2, ',', '.') }}</strong>
                </div>
                <button class="btn btn-checkout" type="submit" form="cart-checkout-form" data-checkout-button data-mobile-checkout @disabled($selectedProductCount === 0 || ! $selectedItemsHaveRequiredDetails)>
                    {{ __('store.checkout') }}
                </button>
            </div>
        </div>
    @endif
    <x-storefront-footer />
    <script src="{{ asset('vendor/jquery/jquery.min.js') }}"></script>
    <script src="{{ asset('vendor/bootstrap/js/bootstrap.min.js') }}"></script>
    <script>
        (() => {
            const checkboxes = [...document.querySelectorAll('[data-cart-select]')];
            const selectAll = document.querySelector('[data-cart-select-all]');
            const countNodes = document.querySelectorAll('[data-selected-item-label]');
            const countDisplay = document.querySelector('[data-selected-count]');
            const deleteButton = document.querySelector('[data-delete-selected]');
            const checkoutButtons = document.querySelectorAll('[data-checkout-button]');
            const mobileMenuToggle = document.querySelector('[data-cart-mobile-menu-toggle]');
            const mobileMenu = document.getElementById('cart-mobile-menu');
            const totalNodes = document.querySelectorAll('[data-selected-total], [data-selected-total-copy]');
            const currency = @js($currency);
            const currencySymbol = @js($currencySymbol);
            const decimals = currency === 'idr' ? 0 : 2;
            let cartQuantityUpdateQueue = Promise.resolve();

            const formatPrice = (value) => {
                const [integer, fraction] = Number(value).toFixed(decimals).split('.');
                const formattedInteger = integer.replace(/\B(?=(\d{3})+(?!\d))/g, '.');

                return fraction ? `${formattedInteger},${fraction}` : formattedInteger;
            };

            if (mobileMenuToggle) {
                if (!mobileMenu) {
                    throw new Error('Cart mobile navigation menu was not found.');
                }

                const closeMobileMenu = () => {
                    mobileMenu.hidden = true;
                    mobileMenuToggle.setAttribute('aria-expanded', 'false');
                };

                mobileMenuToggle.addEventListener('click', () => {
                    const isExpanded = mobileMenuToggle.getAttribute('aria-expanded') === 'true';
                    mobileMenu.hidden = isExpanded;
                    mobileMenuToggle.setAttribute('aria-expanded', String(!isExpanded));
                });
                document.addEventListener('click', (event) => {
                    if (!mobileMenuToggle.contains(event.target) && !mobileMenu.contains(event.target)) {
                        closeMobileMenu();
                    }
                });
                document.addEventListener('keydown', (event) => {
                    if (event.key === 'Escape') {
                        closeMobileMenu();
                    }
                });
            }

            document.querySelectorAll('[data-cart-purchase-toggle]').forEach((toggle) => {
                const detailsId = toggle.getAttribute('aria-controls');
                const details = detailsId ? document.getElementById(detailsId) : null;
                if (!details) {
                    throw new Error('Cart purchase-details panel was not found.');
                }

                toggle.addEventListener('click', () => {
                    details.open = !details.open;
                    toggle.setAttribute('aria-expanded', String(details.open));
                });
            });

            document.querySelectorAll('[data-cart-purchase-form]').forEach((form) => {
                const saveButtons = [...form.querySelectorAll('[data-cart-details-save]')];
                if (saveButtons.length === 0) {
                    throw new Error('Cart purchase-details save button was not found.');
                }

                const updateSaveButton = () => {
                    saveButtons.forEach((saveButton) => {
                        saveButton.disabled = !form.checkValidity();
                    });
                };

                form.addEventListener('input', updateSaveButton);
                form.addEventListener('change', updateSaveButton);
                updateSaveButton();
            });

            const updateSelection = () => {
                const selected = checkboxes.filter((checkbox) => checkbox.checked);
                const selectedCount = selected.reduce(
                    (count, checkbox) => count + Number(checkbox.dataset.selectedQuantity ?? 1),
                    0,
                );
                const selectedTotal = selected.reduce((total, checkbox) => total + Number(checkbox.dataset.subtotal), 0);
                const selectedDetailsComplete = selected.every((checkbox) => checkbox.dataset.purchaseDetailsComplete === 'true');

                countNodes.forEach((node) => { node.textContent = selectedCount; });
                if (countDisplay) {
                    countDisplay.textContent = selectedCount;
                }
                totalNodes.forEach((node) => { node.textContent = `${currencySymbol} ${formatPrice(selectedTotal)}`; });
                if (selectAll) {
                    const available = checkboxes.filter((checkbox) => !checkbox.disabled);
                    selectAll.checked = available.length > 0 && available.every((checkbox) => checkbox.checked);
                    selectAll.indeterminate = available.some((checkbox) => checkbox.checked) && !selectAll.checked;
                }
                if (deleteButton) {
                    deleteButton.disabled = selected.length === 0;
                }
                checkoutButtons.forEach((button) => {
                    button.disabled = selected.length === 0 || !selectedDetailsComplete;
                });
            };

            checkboxes.forEach((checkbox) => checkbox.addEventListener('change', updateSelection));
            selectAll?.addEventListener('change', () => {
                checkboxes.filter((checkbox) => !checkbox.disabled).forEach((checkbox) => { checkbox.checked = selectAll.checked; });
                updateSelection();
            });
            document.querySelectorAll('[data-cart-quantity-form]').forEach((form) => {
                form.addEventListener('submit', async (event) => {
                    event.preventDefault();

                    const controls = form.closest('[data-cart-quantity-controls]');
                    const item = form.closest('.cart-item');
                    const quantityInput = form.querySelector('input[name="quantity"]');
                    const currentGroupQuantity = Number(controls?.dataset.groupQuantity);
                    const targetGroupQuantity = Number(quantityInput?.value);
                    const currentVariantQuantity = Number(controls?.dataset.variantQuantity);
                    const targetVariantQuantity = currentVariantQuantity + targetGroupQuantity - currentGroupQuantity;

                    if (
                        !controls
                        || !item
                        || !quantityInput
                        || !Number.isInteger(currentGroupQuantity)
                        || !Number.isInteger(targetGroupQuantity)
                        || !Number.isInteger(currentVariantQuantity)
                    ) {
                        throw new TypeError('Cart quantity form is missing valid quantity data.');
                    }

                    const variantId = controls.dataset.variantId;
                    const affectedControls = [...document.querySelectorAll('[data-cart-quantity-controls]')]
                        .filter((element) => element.dataset.variantId === variantId);
                    const affectedItems = affectedControls.map((element) => element.closest('.cart-item'));
                    const buttons = affectedControls.flatMap((element) => [...element.querySelectorAll('button')]);
                    buttons.forEach((button) => { button.disabled = true; });
                    controls.setAttribute('aria-busy', 'true');

                    const body = new FormData(form);
                    const updateRequest = cartQuantityUpdateQueue.then(async () => {
                        const response = await fetch(form.action, {
                            method: 'POST',
                            body,
                            credentials: 'same-origin',
                            headers: {
                                Accept: 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                        });
                        const result = await response.json();
                        if (!response.ok) {
                            throw new Error(result.errors?.quantity?.[0] || result.message || '{{ __('store.cart_update_error') }}');
                        }

                        if (result.quantity !== targetVariantQuantity) {
                            throw new Error('{{ __('store.cart_update_error') }}');
                        }

                        return result;
                    });
                    cartQuantityUpdateQueue = updateRequest.then(() => undefined, () => undefined);

                    try {
                        await updateRequest;
                        const currentIndexes = JSON.parse(controls.dataset.unitIndexes);
                        const removedIndexes = targetGroupQuantity < currentGroupQuantity
                            ? currentIndexes.slice(targetGroupQuantity).sort((left, right) => right - left)
                            : [];

                        affectedControls.forEach((affectedControl, index) => {
                            const affectedItem = affectedItems[index];
                            const indexes = JSON.parse(affectedControl.dataset.unitIndexes);
                            let nextIndexes = indexes
                                .filter((unitIndex) => !removedIndexes.includes(unitIndex))
                                .map((unitIndex) => unitIndex - removedIndexes.filter((removedIndex) => removedIndex < unitIndex).length);

                            if (affectedControl === controls && targetGroupQuantity > currentGroupQuantity) {
                                nextIndexes = [
                                    ...nextIndexes,
                                    ...Array.from(
                                        { length: targetGroupQuantity - currentGroupQuantity },
                                        (_, addedIndex) => currentVariantQuantity + addedIndex,
                                    ),
                                ];
                            }

                            const groupQuantity = affectedControl === controls
                                ? targetGroupQuantity
                                : nextIndexes.length;
                            const previousUnitIndex = indexes[0];
                            const firstUnitIndex = nextIndexes[0];
                            const quantityDisplay = affectedControl.querySelector('.cart-quantity');
                            const subtotal = Number(affectedControl.dataset.unitPrice) * groupQuantity;
                            const checkbox = affectedItem.querySelector('[data-cart-select]');
                            const details = affectedItem.querySelector('[data-cart-purchase-details]');
                            const removeForm = affectedItem.querySelector('.cart-item-remove-form');

                            affectedControl.dataset.unitIndexes = JSON.stringify(nextIndexes);
                            affectedControl.dataset.groupQuantity = String(groupQuantity);
                            affectedControl.dataset.variantQuantity = String(targetVariantQuantity);
                            quantityDisplay.textContent = String(groupQuantity);
                            affectedItem.querySelector('.cart-item-subtotal').textContent = `${currencySymbol} ${formatPrice(subtotal)}`;
                            affectedItem.querySelector('.cart-item-subtotal-mobile').textContent = `${currencySymbol} ${formatPrice(subtotal)}`;

                            checkbox.dataset.subtotal = String(subtotal);
                            checkbox.dataset.selectedQuantity = String(groupQuantity);
                            checkbox.disabled = targetVariantQuantity < Number(affectedControl.dataset.minimumQuantity);
                            if (firstUnitIndex !== undefined) {
                                checkbox.name = `items[${variantId}][${firstUnitIndex}]`;
                            }

                            affectedItem.querySelectorAll('input[name="unit_index"]').forEach((input) => {
                                input.value = String(firstUnitIndex ?? 0);
                            });
                            if (details && firstUnitIndex !== undefined) {
                                const detailsId = `cart-purchase-details-${variantId}-${firstUnitIndex}`;
                                details.id = detailsId;
                                affectedItem.querySelectorAll('[data-cart-purchase-toggle]').forEach((toggle) => {
                                    toggle.setAttribute('aria-controls', detailsId);
                                });
                                details.querySelectorAll('[id]').forEach((element) => {
                                    if (element.id.startsWith(`purchase-field-${variantId}-${previousUnitIndex}-`)) {
                                        element.id = element.id.replace(
                                            `purchase-field-${variantId}-${previousUnitIndex}-`,
                                            `purchase-field-${variantId}-${firstUnitIndex}-`,
                                        );
                                    } else if (element.id === `seller-note-${variantId}-${previousUnitIndex}`) {
                                        element.id = `seller-note-${variantId}-${firstUnitIndex}`;
                                    }
                                });
                                details.querySelectorAll('label[for]').forEach((label) => {
                                    if (label.htmlFor.startsWith(`purchase-field-${variantId}-${previousUnitIndex}-`)) {
                                        label.htmlFor = label.htmlFor.replace(
                                            `purchase-field-${variantId}-${previousUnitIndex}-`,
                                            `purchase-field-${variantId}-${firstUnitIndex}-`,
                                        );
                                    } else if (label.htmlFor === `seller-note-${variantId}-${previousUnitIndex}`) {
                                        label.htmlFor = `seller-note-${variantId}-${firstUnitIndex}`;
                                    }
                                });
                            }

                            const decreaseForm = affectedControl.querySelector('[data-quantity-decrease]')?.closest('form');
                            const increaseForm = affectedControl.querySelector('[data-quantity-increase]')?.closest('form');
                            if (decreaseForm) {
                                decreaseForm.querySelector('input[name="quantity"]').value = String(Math.max(0, groupQuantity - 1));
                                decreaseForm.querySelector('input[name="unit_index"]').value = String(firstUnitIndex ?? 0);
                            }
                            if (increaseForm) {
                                increaseForm.querySelector('input[name="quantity"]').value = String(
                                    groupQuantity > 0 ? groupQuantity + 1 : Number(affectedControl.dataset.minimumQuantity),
                                );
                                increaseForm.querySelector('input[name="unit_index"]').value = String(firstUnitIndex ?? 0);
                            }
                            if (removeForm && firstUnitIndex !== undefined) {
                                removeForm.action = removeForm.action.replace(/\/units\/\d+$/, `/units/${firstUnitIndex}`);
                            }

                            if (groupQuantity === 0) {
                                checkbox.checked = false;
                                checkbox.disabled = true;
                                affectedItem.remove();
                                return;
                            }

                            const decreaseButton = affectedControl.querySelector('[data-quantity-decrease]');
                            const increaseButton = affectedControl.querySelector('[data-quantity-increase]');
                            decreaseButton.disabled = targetVariantQuantity <= Number(affectedControl.dataset.minimumQuantity);
                            increaseButton.disabled = targetVariantQuantity >= Number(affectedControl.dataset.maximumQuantity);
                        });

                        document.querySelectorAll('[data-cart-quantity-controls]').forEach((affectedControl) => {
                            if (affectedControl.dataset.variantId === variantId) {
                                affectedControl.removeAttribute('aria-busy');
                            }
                        });
                        document.querySelector('[data-cart-quantity-error]')?.setAttribute('hidden', '');
                        updateSelection();
                    } catch (error) {
                        affectedControls.forEach((affectedControl) => {
                            const decreaseButton = affectedControl.querySelector('[data-quantity-decrease]');
                            const increaseButton = affectedControl.querySelector('[data-quantity-increase]');
                            decreaseButton.disabled = currentVariantQuantity <= Number(affectedControl.dataset.minimumQuantity);
                            increaseButton.disabled = currentVariantQuantity >= Number(affectedControl.dataset.maximumQuantity);
                            affectedControl.removeAttribute('aria-busy');
                        });
                        const notice = document.querySelector('[data-cart-quantity-error]');
                        if (notice) {
                            notice.textContent = error.message || '{{ __('store.cart_update_error') }}';
                            notice.hidden = false;
                        }
                    }
                });
            });
            updateSelection();
        })();
    </script>
</body>
</html>
