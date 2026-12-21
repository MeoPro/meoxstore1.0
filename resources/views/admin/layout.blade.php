<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Meoxstore Admin') | Meoxstore</title>
    <link href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
    <style>
        :root {
            --ink: #17243b;
            --muted: #64748b;
            --line: #e2e8f0;
            --canvas: #f5f7fb;
            --accent: #2563eb;
            --accent-dark: #1d4ed8;
            --rail: #101b2f;
            --rail-soft: #1c2a42;
            --panel-shadow: 0 2px 8px rgba(15, 23, 42, .045), 0 1px 2px rgba(15, 23, 42, .035);
            --admin-radius: 14px;
            --admin-focus: rgba(37, 99, 235, .2);
        }

        body {
            background: var(--canvas);
            color: var(--ink);
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            font-size: 14px;
        }

        body :is(h1, h2, h3, h4, h5, h6) { line-height: 1.3; }
        body h1 { font-size: 24px; }
        body h2 { font-size: 21px; }
        body h3 { font-size: 18px; }
        body h4 { font-size: 16px; }
        body h5 { font-size: 15px; }
        body h6 { font-size: 14px; }

        .admin-shell { min-height: 100vh; }
        .admin-rail {
            align-self: flex-start;
            background: linear-gradient(180deg, #1a3b3e 0%, var(--rail) 100%);
            color: #fff;
            display: flex;
            flex: 0 0 252px;
            flex-direction: column;
            height: 100vh;
            padding: 26px 16px 18px;
            position: sticky;
            top: 0;
            width: 252px;
        }
        .admin-brand {
            color: #fff;
            display: inline-block;
            font-size: 20px;
            font-weight: 700;
            letter-spacing: -.04em;
            text-decoration: none;
        }
        .admin-brand span { color: #eea07d; }
        .admin-brand-caption {
            color: #9ab0b0;
            font-size: 10px;
            font-weight: 600;
            letter-spacing: .14em;
            margin: 4px 0 0;
            text-transform: uppercase;
        }
        .admin-nav { display: grid; gap: 22px; margin-top: 34px; }
        .admin-nav-group { display: grid; gap: 4px; }
        .admin-nav-label {
            color: #90a9a9;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: .13em;
            margin: 0 10px 6px;
            text-transform: uppercase;
        }
        .admin-nav a {
            align-items: center;
            border: 1px solid transparent;
            border-radius: 10px;
            color: #d1dedd;
            display: flex;
            gap: 11px;
            padding: 10px 12px;
            text-decoration: none;
            transition: background-color .18s ease, border-color .18s ease, color .18s ease;
        }
        .admin-nav a::before {
            border: 1.5px solid currentColor;
            border-radius: 3px;
            content: '';
            height: 8px;
            opacity: .7;
            width: 8px;
        }
        .admin-nav a:hover,
        .admin-nav a.active {
            background: rgba(255, 255, 255, .09);
            border-color: rgba(255, 255, 255, .07);
            color: #fff;
        }
        .admin-nav a.active { font-weight: 600; }
        .admin-nav a.active::before {
            background: #eea07d;
            border-color: #eea07d;
            opacity: 1;
        }
        .admin-nav-alert {
            align-items: center;
            background: #ef4444;
            border-radius: 50%;
            color: #fff;
            display: inline-flex;
            flex: 0 0 18px;
            font-size: 12px;
            font-weight: 800;
            height: 18px;
            justify-content: center;
            line-height: 1;
            margin-left: auto;
            width: 18px;
        }
        .admin-rail-footer { border-top: 1px solid rgba(255, 255, 255, .12); margin-top: auto; padding-top: 16px; }
        .admin-storefront-link {
            align-items: center;
            border-radius: 10px;
            color: #d1dedd;
            display: flex;
            justify-content: space-between;
            padding: 10px 12px;
            text-decoration: none;
        }
        .admin-storefront-link:hover { background: rgba(255, 255, 255, .08); color: #fff; }

        .admin-main { flex: 1; min-width: 0; }
        .admin-topbar {
            align-items: center;
            backdrop-filter: blur(12px);
            background: rgba(255, 255, 255, .94);
            border-bottom: 1px solid var(--line);
            display: flex;
            justify-content: space-between;
            min-height: 78px;
            padding: 13px 34px;
            position: sticky;
            top: 0;
            z-index: 20;
        }
        .admin-topbar-context { display: grid; gap: 2px; }
        .admin-eyebrow {
            color: var(--muted);
            font-size: 10px;
            font-weight: 700;
            letter-spacing: .12em;
            text-transform: uppercase;
        }
        .admin-context-title { font-size: 14px; font-weight: 600; }
        .admin-topbar-actions { align-items: center; display: flex; gap: 24px; }
        .admin-store-status {
            align-items: center;
            display: flex;
            gap: 8px;
            margin: 0;
        }
        .admin-store-status-label { color: var(--ink); font-size: 12px; font-weight: 600; }
        .admin-store-status.is-online .admin-store-status-label::before,
        .admin-store-status:not(.is-online) .admin-store-status-label::before {
            background: #20a36b;
            border-radius: 50%;
            content: '';
            display: inline-block;
            height: 7px;
            margin: 0 7px 1px 0;
            width: 7px;
        }
        .admin-store-status:not(.is-online) .admin-store-status-label::before { background: #d66d4d; }
        .admin-store-status-auto { color: var(--muted); font-size: 10px; }
        .admin-store-status-control { position: relative; }
        .admin-store-status-control > summary { cursor: pointer; list-style: none; }
        .admin-store-status-control > summary::-webkit-details-marker { display: none; }
        .admin-store-status-popover {
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 12px;
            box-shadow: 0 16px 40px rgba(15, 23, 42, .18);
            min-width: 260px;
            padding: 16px;
            position: absolute;
            right: 0;
            top: calc(100% + 12px);
            width: min(320px, calc(100vw - 32px));
            z-index: 50;
        }
        .admin-store-status-popover .form-label { color: var(--ink); font-size: 12px; font-weight: 600; }
        .admin-store-status-help { color: var(--muted); font-size: 11px; line-height: 1.45; margin: 10px 0 0; }
        .admin-account { align-items: center; display: flex; gap: 12px; }
        .admin-account-profile {
            align-items: center;
            color: var(--ink);
            display: flex;
            gap: 10px;
            text-decoration: none;
        }
        .admin-account-profile:hover { color: var(--accent-dark); }
        .admin-avatar {
            align-items: center;
            background: #f7e9e3;
            border: 1px solid #f0d8ce;
            border-radius: 50%;
            color: #a44f35;
            display: inline-flex;
            font-size: 12px;
            font-weight: 700;
            height: 36px;
            justify-content: center;
            width: 36px;
        }
        .admin-account-copy { display: grid; line-height: 1.3; }
        .admin-account-copy strong { font-size: 12px; font-weight: 600; }
        .admin-account-copy small { color: var(--muted); font-size: 10px; }
        .admin-content { margin: 0 auto; max-width: 1600px; padding: 34px 36px 56px; }
        .page-heading {
            align-items: center;
            display: flex;
            justify-content: space-between;
            margin-bottom: 24px;
            min-height: 42px;
        }
        .page-heading h1 { font-size: 25px; font-weight: 600; letter-spacing: -.035em; margin: 0; }
        .page-heading p { color: var(--muted); font-size: 12px; margin: 6px 0 0; }
        .panel {
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 15px;
            box-shadow: var(--panel-shadow);
        }
        .btn {
            border-radius: 9px;
            font-size: 12px;
            font-weight: 600;
            padding: 9px 13px;
            transition: background-color .18s ease, border-color .18s ease, box-shadow .18s ease, transform .18s ease;
        }
        .btn.btn-sm { padding: 7px 10px; }
        .btn:hover { transform: translateY(-1px); }
        .btn:focus-visible,
        .admin-nav a:focus-visible,
        .admin-storefront-link:focus-visible {
            box-shadow: 0 0 0 .2rem rgba(214, 109, 77, .2);
            outline: 0;
        }
        .btn-accent { background: var(--accent); border-color: var(--accent); color: #fff; }
        .btn-accent:hover { background: var(--accent-dark); border-color: var(--accent-dark); color: #fff; }
        .btn-outline-secondary { --bs-btn-color: #4b5563; --bs-btn-border-color: #d1d5db; --bs-btn-hover-bg: #f9fafb; --bs-btn-hover-border-color: #9ca3af; --bs-btn-hover-color: var(--ink); }
        .btn-light { --bs-btn-bg: #f9fafb; --bs-btn-border-color: #e5e7eb; --bs-btn-hover-bg: #f3f4f6; --bs-btn-hover-border-color: #d1d5db; }
        .text-muted,
        .form-text { color: var(--muted) !important; }
        .table { --bs-table-color: var(--ink); --bs-table-hover-bg: #f8faf9; }
        .table thead th {
            background: #f7f9f8;
            border-bottom-color: var(--line);
            color: #647579;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: .06em;
            padding: 13px 15px;
            text-transform: uppercase;
            white-space: nowrap;
        }
        .table tbody td { border-color: #edf1f0; padding: 13px 15px; vertical-align: middle; }
        .table tbody tr:last-child td { border-bottom: 0; }
        .form-label { color: #33484d; font-size: 12px; font-weight: 600; }
        .form-control,
        .form-select {
            border-color: #d7e0de;
            border-radius: 9px;
            min-height: 42px;
        }
        .form-control.form-control-sm,
        .form-select.form-select-sm { min-height: 34px; }
        .form-control:focus,
        .form-select:focus {
            border-color: #80a5a2;
            box-shadow: 0 0 0 .2rem rgba(65, 126, 120, .13);
        }
        .form-control[readonly] { background: #f3f6f5; }
        .form-check-input { border-color: #c5d1cf; }
        .form-check-input:checked { background-color: #32766e; border-color: #32766e; }
        .alert { border: 0; border-radius: 12px; box-shadow: var(--panel-shadow); font-size: 12px; }
        .product-thumb { background: #f3f4f6; border-radius: 10px; height: 48px; object-fit: cover; width: 48px; }
        .admin-product-image { aspect-ratio: 1 / 1; object-fit: cover; width: 100%; }
        .admin-product-placeholder { aspect-ratio: 1 / 1; }
        .variant-row { background: #f9fafb; border: 1px solid var(--line); border-radius: 12px; padding: 16px; }
        .badge-status { font-size: 11px; font-weight: 600; }
        .category-inline-create summary,
        .price-editor summary { color: var(--accent-dark); cursor: pointer; font-size: 12px; font-weight: 600; }
        .category-inline-message.error { color: #b42318; }
        .category-inline-message.success { color: #157347; }
        .currency-preview { color: var(--muted); display: flex; flex-wrap: wrap; font-size: 11px; gap: 2px 10px; margin-top: 4px; }
        .currency-summary { display: grid; gap: 0; }
        .price-editor { min-width: 105px; position: relative; }
        .price-editor-form { background: #fff; border-top: 1px solid var(--line); margin-top: 8px; min-width: 220px; padding: 10px 0 0; }
        .order-row { cursor: pointer; }
        .order-row:focus { outline: 2px solid #a5b4fc; outline-offset: -2px; }
        @media (max-width: 767.98px) {
            .admin-shell { display: block !important; }
            .admin-rail { height: auto; min-height: 0; padding: 14px 16px 12px; position: static; width: 100%; }
            .admin-brand { font-size: 18px; }
            .admin-brand-caption { display: none; }
            .admin-nav { display: flex; gap: 18px; margin: 12px -4px 0; overflow-x: auto; padding-bottom: 2px; }
            .admin-nav-group { display: flex; flex: 0 0 auto; gap: 3px; }
            .admin-nav-label { display: none; }
            .admin-nav a { flex: 0 0 auto; font-size: 12px; padding: 8px 10px; white-space: nowrap; }
            .admin-nav a::before { height: 6px; width: 6px; }
            .admin-rail-footer { display: none; }
            .admin-topbar { align-items: flex-start; gap: 12px; min-height: 0; padding: 12px 16px; }
            .admin-topbar-context { display: none; }
            .admin-topbar-actions { flex: 1; flex-wrap: wrap; gap: 10px 16px; justify-content: space-between; }
            .admin-store-status { flex-wrap: wrap; gap: 4px; }
            .admin-store-status-label { font-size: 11px; }
            .admin-account { gap: 8px; }
            .admin-account-copy { display: none; }
            .admin-content { padding: 22px 16px 36px; }
            .page-heading { align-items: flex-start; gap: 12px; }
            .page-heading h1 { font-size: 21px; }
            .page-heading .btn { flex: 0 0 auto; }
            .panel.p-4 { padding: 1rem !important; }
        }
        @media (min-width: 768px) and (max-width: 1100px) {
            .admin-rail { flex-basis: 224px; width: 224px; }
            .admin-topbar { padding-right: 22px; padding-left: 22px; }
            .admin-content { padding-right: 22px; padding-left: 22px; }
        }

        .admin-shell { display: flex; min-height: 100vh; }
        .admin-rail {
            align-self: stretch;
            background: #fff;
            border-right: 1px solid var(--line);
            color: var(--ink);
            flex: 0 0 252px;
            inset: 0 auto 0 0;
            overflow-y: auto;
            padding: 18px 12px;
            position: fixed;
            transition: width .2s ease, transform .2s ease;
            width: 252px;
            z-index: 50;
        }
        .admin-brand {
            color: var(--ink);
            font-size: 19px;
            letter-spacing: -.045em;
        }
        .admin-brand:hover { color: var(--ink); }
        .admin-brand span { color: var(--accent); }
        .admin-brand .admin-brand-word { color: var(--ink); }
        .admin-brand .admin-brand-accent,
        .admin-brand .admin-brand-mark { color: var(--accent); }
        .admin-brand-mark { display: none; }
        .admin-brand-caption {
            color: var(--muted);
            font-size: 9px;
            letter-spacing: .13em;
            margin: 3px 0 0 1px;
        }
        .admin-nav { display: grid; gap: 20px; margin-top: 28px; }
        .admin-nav-group { display: grid; gap: 3px; }
        .admin-nav-label {
            color: #9ca3af;
            font-size: 10px;
            letter-spacing: .13em;
            margin: 0 10px 6px;
        }
        .admin-nav a {
            border-radius: 8px;
            color: #4b5563;
            font-size: 13px;
            gap: 11px;
            padding: 8px 10px;
        }
        .admin-nav a::before { display: none; }
        .admin-nav a:hover,
        .admin-nav a.active {
            background: #eef2ff;
            border-color: transparent;
            color: var(--accent-dark);
        }
        .admin-nav a.active { font-weight: 600; }
        .admin-nav-icon { color: #9ca3af; flex: 0 0 17px; height: 17px; width: 17px; }
        .admin-nav a:hover .admin-nav-icon,
        .admin-nav a.active .admin-nav-icon { color: var(--accent); }
        .admin-rail-footer { border-top-color: var(--line); }
        .admin-storefront-link { color: #4b5563; }
        .admin-storefront-link:hover { background: #f3f4f6; color: var(--ink); }
        .admin-main { flex: 1; margin-left: 252px; min-width: 0; transition: margin-left .2s ease; }
        .admin-topbar {
            background: rgba(255, 255, 255, .94);
            border-bottom-color: var(--line);
            min-height: 68px;
            padding: 10px 24px;
        }
        .admin-topbar-context { gap: 1px; }
        .admin-eyebrow { color: var(--muted); font-size: 10px; }
        .admin-context-title { font-size: 13px; font-weight: 600; }
        .admin-topbar-actions { gap: 18px; }
        .admin-account { gap: 10px; }
        .admin-avatar {
            background: #eef2ff;
            border-color: #e0e7ff;
            color: var(--accent-dark);
        }
        .admin-content { max-width: 1600px; padding: 28px 30px 34px; }
        .page-heading { margin-bottom: 22px; }
        .page-heading h1 { font-size: 24px; font-weight: 650; letter-spacing: -.04em; }
        .page-heading p { color: var(--muted); font-size: 13px; }
        .panel {
            border-color: var(--line);
            border-radius: 12px;
            box-shadow: var(--panel-shadow);
        }
        .btn { border-radius: 8px; font-size: 12px; }
        .btn-accent,
        .btn-primary {
            --bs-btn-bg: var(--accent);
            --bs-btn-border-color: var(--accent);
            --bs-btn-hover-bg: var(--accent-dark);
            --bs-btn-hover-border-color: var(--accent-dark);
            --bs-btn-active-bg: var(--accent-dark);
            --bs-btn-active-border-color: var(--accent-dark);
            background-color: var(--accent);
            border-color: var(--accent);
            color: #fff;
        }
        .btn-accent:hover,
        .btn-primary:hover { background: var(--accent-dark); border-color: var(--accent-dark); color: #fff; }
        .btn:focus-visible,
        .admin-nav a:focus-visible,
        .admin-storefront-link:focus-visible,
        .admin-sidebar-toggle:focus-visible {
            box-shadow: 0 0 0 .2rem rgba(99, 102, 241, .18);
            outline: 0;
        }
        .table { --bs-table-color: var(--ink); --bs-table-hover-bg: #f9fafb; }
        .table thead th { background: #f9fafb; border-bottom-color: var(--line); color: #6b7280; }
        .table tbody td { border-color: #f3f4f6; }
        .form-label { color: #374151; }
        .form-control,
        .form-select { border-color: #e5e7eb; border-radius: 8px; }
        .form-control:focus,
        .form-select:focus {
            border-color: #a5b4fc;
            box-shadow: 0 0 0 .2rem rgba(99, 102, 241, .12);
        }
        .form-check-input:checked { background-color: var(--accent); border-color: var(--accent); }
        .alert { border: 1px solid var(--line); box-shadow: var(--panel-shadow); }
        .admin-icon { display: inline-block; flex: 0 0 auto; height: 18px; width: 18px; }
        .admin-sidebar-toggle {
            align-items: center;
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 8px;
            color: var(--muted);
            display: inline-flex;
            height: 36px;
            justify-content: center;
            padding: 0;
            width: 36px;
        }
        .admin-sidebar-toggle:hover { background: #f9fafb; color: var(--accent); }
        .admin-sidebar-backdrop { display: none; }
        .admin-shell.sidebar-collapsed .admin-rail {
            flex-basis: 64px;
            padding-left: 8px;
            padding-right: 8px;
            width: 64px;
        }
        .admin-shell.sidebar-collapsed .admin-main { margin-left: 64px; }
        .admin-shell.sidebar-collapsed .admin-brand-caption,
        .admin-shell.sidebar-collapsed .admin-nav-label,
        .admin-shell.sidebar-collapsed .admin-nav-text,
        .admin-shell.sidebar-collapsed .admin-rail-footer { display: none; }
        .admin-shell.sidebar-collapsed .admin-brand-word,
        .admin-shell.sidebar-collapsed .admin-brand-accent { display: none; }
        .admin-shell.sidebar-collapsed .admin-brand-mark {
            display: block;
            font-size: 18px;
            margin: 0 auto;
            text-align: center;
        }
        .admin-shell.sidebar-collapsed .admin-nav a { justify-content: center; padding: 9px 5px; }
        .admin-shell.sidebar-collapsed .admin-nav-icon { flex-basis: 18px; }
        .admin-shell.sidebar-collapsed .admin-nav-alert { margin-left: 0; }
        .admin-sidebar-toggle .admin-icon { height: 17px; width: 17px; }
        .admin-credit {
            border-top: 1px solid var(--line);
            color: var(--muted);
            font-size: 11px;
            margin-top: 28px;
            padding: 14px 0 0;
        }
        .admin-credit a { color: var(--accent-dark); font-weight: 600; text-decoration: none; }
        .admin-credit a:hover { text-decoration: underline; }
        .gradient-primary { background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%); }
        .gradient-success { background: linear-gradient(135deg, #10b981 0%, #059669 100%); }
        .gradient-ocean { background: linear-gradient(135deg, #06b6d4 0%, #0891b2 100%); }
        .gradient-sunset { background: linear-gradient(135deg, #f97316 0%, #ef4444 100%); }
        .gradient-danger { background: linear-gradient(135deg, #ef4444 0%, #b91c1c 100%); }
        .performance-period {
            align-items: center;
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 8px;
            color: #4b5563;
            display: inline-flex;
            font-size: 12px;
            font-weight: 600;
            gap: 8px;
            padding: 8px 11px;
        }
        .performance-period .admin-icon { color: var(--muted); height: 16px; width: 16px; }
        .performance-stat-card {
            align-items: flex-start;
            border-radius: 12px;
            color: #fff;
            display: flex;
            justify-content: space-between;
            min-height: 140px;
            overflow: hidden;
            padding: 18px;
            position: relative;
        }
        .performance-stat-card::after {
            background: rgba(255, 255, 255, .08);
            border-radius: 50%;
            content: '';
            height: 100px;
            position: absolute;
            right: -32px;
            top: -40px;
            width: 100px;
        }
        .performance-stat-card > div { min-width: 0; position: relative; z-index: 1; }
        .performance-stat-card strong { display: block; font-size: 22px; letter-spacing: -.04em; line-height: 1.25; overflow-wrap: anywhere; }
        .performance-stat-card span:not(.performance-stat-icon) { color: rgba(255, 255, 255, .78); display: block; font-size: 11px; margin-top: 8px; }
        .performance-stat-label { color: rgba(255, 255, 255, .82); font-size: 12px; margin: 0 0 8px; }
        .performance-stat-icon {
            align-items: center;
            background: rgba(255, 255, 255, .17);
            border-radius: 9px;
            display: inline-flex;
            flex: 0 0 34px;
            height: 34px;
            justify-content: center;
            position: relative;
            width: 34px;
            z-index: 1;
        }
        .performance-stat-icon .admin-icon { height: 17px; width: 17px; }
        .performance-panel-heading {
            align-items: center;
            display: flex;
            gap: 16px;
            justify-content: space-between;
            padding: 20px 20px 14px;
        }
        .performance-panel-heading h2 { font-size: 16px; font-weight: 650; margin: 0; }
        .performance-panel-heading p { color: var(--muted); font-size: 12px; margin: 5px 0 0; }
        .performance-count {
            background: #eef2ff;
            border-radius: 20px;
            color: var(--accent-dark);
            flex: 0 0 auto;
            font-size: 11px;
            font-weight: 600;
            padding: 5px 9px;
        }
        .performance-products .table { margin-bottom: 0; }
        .performance-products .table thead th { padding: 12px 18px; }
        .performance-products .table tbody td { padding: 13px 18px; }
        .performance-rank {
            align-items: center;
            background: #f3f4f6;
            border-radius: 7px;
            color: #6b7280;
            display: inline-flex;
            font-size: 11px;
            font-weight: 700;
            height: 28px;
            justify-content: center;
            width: 28px;
        }
        .performance-product { align-items: center; display: flex; gap: 11px; min-width: 220px; }
        .performance-product .product-thumb { flex: 0 0 42px; height: 42px; width: 42px; }
        .performance-product-placeholder {
            align-items: center;
            color: #6b7280;
            display: inline-flex;
            font-size: 14px;
            font-weight: 700;
            justify-content: center;
        }
        .performance-product-copy { min-width: 0; width: 100%; }
        .performance-product-copy strong { display: block; font-size: 12px; font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .performance-bar { background: #eef2ff; border-radius: 6px; height: 5px; margin-top: 7px; overflow: hidden; width: 100%; }
        .performance-bar span { background: linear-gradient(90deg, #6366f1, #8b5cf6); border-radius: inherit; display: block; height: 100%; }
        .performance-empty-state { align-items: center; color: var(--muted); display: flex; flex-direction: column; gap: 8px; }
        .performance-empty-state .admin-icon { color: #9ca3af; height: 28px; width: 28px; }
        .performance-empty-state strong { color: var(--ink); font-size: 13px; }
        .performance-empty-state span { font-size: 12px; }
        @media (max-width: 767.98px) {
            .admin-shell { display: flex !important; }
            .admin-rail {
                height: 100vh;
                min-height: 0;
                padding: 16px 12px;
                position: fixed;
                transform: translateX(-100%);
                width: 252px;
            }
            .admin-shell.sidebar-open .admin-rail { transform: translateX(0); }
            .admin-sidebar-backdrop {
                background: rgba(17, 24, 39, .42);
                border: 0;
                inset: 0;
                position: fixed;
                z-index: 40;
            }
            .admin-shell.sidebar-open .admin-sidebar-backdrop { display: block; }
            .admin-main { margin-left: 0; width: 100%; }
            .admin-topbar { align-items: center; gap: 10px; padding: 10px 14px; }
            .admin-topbar-context { display: none; }
            .admin-topbar-actions { flex: 1; flex-wrap: wrap; gap: 8px; justify-content: flex-end; }
            .admin-store-status { flex-wrap: wrap; gap: 4px; }
            .admin-account { gap: 6px; }
            .admin-account-copy { display: none; }
            .admin-content { padding: 22px 15px 28px; }
            .page-heading { align-items: flex-start; }
            .performance-stat-card { min-height: 128px; padding: 15px; }
            .performance-stat-card strong { font-size: 19px; }
            .performance-panel-heading { align-items: flex-start; padding: 17px 15px 12px; }
            .performance-products .table thead th,
            .performance-products .table tbody td { padding-left: 12px; padding-right: 12px; }
        }
        @media (min-width: 768px) {
            .admin-sidebar-toggle { display: inline-flex; }
        }

        body {
            background: var(--canvas);
            color: var(--ink);
            font-size: 14px;
        }
        .admin-rail {
            background: linear-gradient(180deg, #101b2f 0%, #14223a 100%);
            border-right: 1px solid rgba(255, 255, 255, .07);
            box-shadow: 8px 0 24px rgba(15, 23, 42, .08);
            color: #e2e8f0;
        }
        .admin-brand,
        .admin-brand:hover { color: #f8fafc; }
        .admin-brand .admin-brand-word { color: #f8fafc; }
        .admin-brand .admin-brand-accent,
        .admin-brand .admin-brand-mark { color: #60a5fa; }
        .admin-brand-caption,
        .admin-nav-label { color: #94a3b8; }
        .admin-nav a {
            border-radius: 10px;
            color: #cbd5e1;
            min-height: 40px;
            padding: 9px 11px;
        }
        .admin-nav a:hover,
        .admin-nav a.active {
            background: rgba(96, 165, 250, .13);
            border-color: rgba(96, 165, 250, .15);
            color: #fff;
        }
        .admin-nav a.active { box-shadow: inset 3px 0 #60a5fa; }
        .admin-nav-icon { color: #94a3b8; }
        .admin-nav a:hover .admin-nav-icon,
        .admin-nav a.active .admin-nav-icon { color: #93c5fd; }
        .admin-rail-footer { border-top-color: rgba(255, 255, 255, .12); }
        .admin-storefront-link { color: #cbd5e1; }
        .admin-storefront-link:hover { background: rgba(255, 255, 255, .08); color: #fff; }
        .admin-main {
            background: var(--canvas);
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }
        .admin-topbar {
            background: rgba(255, 255, 255, .92);
            border-bottom-color: var(--line);
            box-shadow: 0 1px 3px rgba(15, 23, 42, .025);
        }
        .admin-content {
            display: flex;
            flex: 1;
            flex-direction: column;
            width: 100%;
            padding: clamp(20px, 2.5vw, 36px) clamp(16px, 2.5vw, 36px) 36px;
        }
        .page-heading { align-items: flex-start; gap: 16px; }
        .page-heading h1 { color: var(--ink); font-size: clamp(21px, 2vw, 26px); font-weight: 700; }
        .page-heading p { color: var(--muted); font-size: 13px; }
        .panel,
        .card {
            background: #fff;
            border: 1px solid var(--line);
            border-radius: var(--admin-radius);
            box-shadow: var(--panel-shadow);
        }
        .btn {
            border-radius: 9px;
            font-size: 12px;
            font-weight: 650;
            min-height: 38px;
            padding: 8px 13px;
        }
        .btn.btn-sm { min-height: 32px; padding: 6px 10px; }
        .btn-accent,
        .btn-primary {
            --bs-btn-bg: var(--accent);
            --bs-btn-border-color: var(--accent);
            --bs-btn-hover-bg: var(--accent-dark);
            --bs-btn-hover-border-color: var(--accent-dark);
            --bs-btn-active-bg: var(--accent-dark);
            --bs-btn-active-border-color: var(--accent-dark);
            background-color: var(--accent);
            border-color: var(--accent);
            color: #fff;
        }
        .btn-accent:hover,
        .btn-primary:hover { background: var(--accent-dark); border-color: var(--accent-dark); color: #fff; }
        .btn-outline-secondary {
            --bs-btn-color: #475569;
            --bs-btn-border-color: #cbd5e1;
            --bs-btn-hover-bg: #f1f5f9;
            --bs-btn-hover-border-color: #94a3b8;
            --bs-btn-hover-color: var(--ink);
        }
        .btn-light { --bs-btn-bg: #f8fafc; --bs-btn-border-color: #e2e8f0; --bs-btn-hover-bg: #f1f5f9; }
        .btn:focus-visible,
        .admin-nav a:focus-visible,
        .admin-storefront-link:focus-visible,
        .admin-sidebar-toggle:focus-visible {
            box-shadow: 0 0 0 .2rem var(--admin-focus);
            outline: 0;
        }
        .table { --bs-table-color: var(--ink); --bs-table-hover-bg: #f8fafc; }
        .table thead th {
            background: #f8fafc;
            border-bottom-color: var(--line);
            color: #64748b;
            font-size: 10px;
            font-weight: 750;
            letter-spacing: .07em;
            padding: 13px 15px;
        }
        .table tbody td { border-color: #edf1f6; padding: 13px 15px; }
        .form-label { color: #334155; font-size: 12px; font-weight: 650; }
        .form-control,
        .form-select {
            background-color: #fff;
            border-color: #d7dfeb;
            border-radius: 9px;
            color: var(--ink);
            min-height: 42px;
        }
        .form-control.form-control-sm,
        .form-select.form-select-sm { min-height: 34px; }
        .form-control:focus,
        .form-select:focus {
            border-color: #60a5fa;
            box-shadow: 0 0 0 .2rem var(--admin-focus);
        }
        .admin-content select.form-select:not([multiple]) {
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='none'%3E%3Cpath d='m5 7.5 5 5 5-5' stroke='%2364758b' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.8'/%3E%3C/svg%3E");
            background-position: right 13px center;
            background-size: 15px 15px;
            cursor: pointer;
            padding-right: 40px;
            transition: border-color .16s ease, box-shadow .16s ease, background-color .16s ease;
        }
        .admin-content select.form-select:not([multiple]):not(:disabled):hover {
            border-color: #b7c5d8;
        }
        .admin-content select.form-select option {
            background: #fff;
            color: var(--ink);
        }
        .admin-content select.form-select option:checked {
            background: #eff6ff;
            color: #1d4ed8;
        }
        @supports (appearance: base-select) {
            .admin-content select.form-select:not([multiple]) {
                appearance: base-select;
                background-image: none;
                display: flex;
                align-items: center;
                justify-content: space-between;
                line-height: 1.4;
                padding-right: 12px;
            }
            .admin-content select.form-select:not([multiple])::picker(select) {
                appearance: base-select;
                background: #fff;
                border: 1px solid var(--line);
                border-radius: 12px;
                box-shadow: 0 14px 34px rgba(15, 23, 42, .16), 0 2px 6px rgba(15, 23, 42, .06);
                color: var(--ink);
                margin-block: 6px;
                max-block-size: min(320px, 55vh);
                overflow-y: auto;
                padding: 6px;
            }
            .admin-content select.form-select:not([multiple])::picker-icon {
                align-self: center;
                color: #64748b;
                flex: 0 0 15px;
                height: 15px;
                margin-inline-start: auto;
                transition: transform .16s ease;
                width: 15px;
            }
            .admin-content select.form-select:not([multiple]):open::picker-icon {
                transform: rotate(180deg);
            }
            .admin-content select.form-select:not([multiple]) option {
                border: 0;
                border-radius: 8px;
                display: flex;
                min-height: 40px;
                padding: 9px 11px;
            }
            .admin-content select.form-select:not([multiple]) option:hover {
                background: #f8fafc;
                color: var(--ink);
            }
            .admin-content select.form-select:not([multiple]) option:checked {
                background: #eff6ff;
                color: #1d4ed8;
                font-weight: 650;
            }
            .admin-content select.form-select:not([multiple]) option:disabled {
                color: #94a3b8;
            }
        }
        .form-check-input:checked { background-color: var(--accent); border-color: var(--accent); }
        .alert { border: 1px solid var(--line); border-radius: 12px; box-shadow: var(--panel-shadow); }
        .admin-icon { display: inline-block; flex: 0 0 auto; height: 18px; width: 18px; }
        .admin-sidebar-toggle {
            align-items: center;
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 9px;
            color: #475569;
            display: inline-flex;
            height: 38px;
            justify-content: center;
            padding: 0;
            width: 38px;
        }
        .admin-sidebar-toggle:hover { background: #eff6ff; color: var(--accent); }
        .admin-shell.sidebar-collapsed .admin-nav a { position: relative; }
        .admin-shell.sidebar-collapsed .admin-nav a[title]:hover::after,
        .admin-shell.sidebar-collapsed .admin-nav a[title]:focus-visible::after {
            background: #0f172a;
            border: 1px solid rgba(255, 255, 255, .12);
            border-radius: 7px;
            color: #fff;
            content: attr(title);
            font-size: 11px;
            font-weight: 600;
            left: calc(100% + 10px);
            padding: 7px 10px;
            pointer-events: none;
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            white-space: nowrap;
            z-index: 80;
        }
        .admin-credit { border-top-color: var(--line); color: var(--muted); margin-top: auto; }
        .admin-credit a { color: var(--accent-dark); }
        .gradient-primary { background: linear-gradient(135deg, #2563eb 0%, #4f46e5 100%); }
        .performance-count { background: #eff6ff; color: var(--accent-dark); }
        .performance-rank { background: #f1f5f9; color: #64748b; }
        .performance-bar { background: #eaf0fb; }
        .performance-bar span { background: linear-gradient(90deg, #2563eb, #38bdf8); }
        .price-editor summary {
            align-items: center;
            background: #eff6ff;
            border: 1px solid #dbeafe;
            border-radius: 8px;
            color: #1d4ed8;
            display: inline-flex;
            gap: 7px;
            min-height: 34px;
            padding: 6px 9px;
        }
        .price-editor summary:hover { background: #dbeafe; }
        .price-editor summary::-webkit-details-marker { display: none; }
        .price-editor summary::marker { content: ''; }
        .price-editor-action { align-items: center; display: inline-flex; font-size: 10px; gap: 4px; }
        .price-editor-action .admin-icon { height: 13px; width: 13px; }
        .price-editor[open] { background: #fff; }
        .price-editor-form {
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 10px;
            box-shadow: 0 8px 24px rgba(15, 23, 42, .08);
            margin-top: 8px;
            min-width: 230px;
            padding: 12px;
            position: relative;
            z-index: 5;
        }
        .admin-icon-button {
            align-items: center;
            display: inline-flex;
            gap: 7px;
            justify-content: center;
            min-width: 34px;
            padding: 6px 8px;
        }
        .admin-icon-button .admin-icon { height: 15px; width: 15px; }
        .admin-icon-button-danger { color: #b42318; }
        .admin-icon-button-danger:hover { background: #fff1f0; border-color: #fecdca; color: #912018; }
        .product-status-pill {
            border: 1px solid transparent;
            border-radius: 999px;
            display: inline-flex;
            flex: 0 0 auto;
            font-size: 10px;
            font-weight: 700;
            line-height: 1;
            padding: 6px 8px;
        }
        .product-status-active { background: #ecfdf3; border-color: #d1fadf; color: #027a48; }
        .product-status-draft { background: #fff7e6; border-color: #fce7b2; color: #a15c07; }
        .product-status-inactive { background: #f1f5f9; border-color: #e2e8f0; color: #475569; }
        .admin-proof-dialog {
            background: #0f172a;
            border: 1px solid rgba(255, 255, 255, .12);
            border-radius: 16px;
            color: #f8fafc;
            max-height: 94dvh;
            max-width: min(1120px, 96vw);
            overflow: hidden;
            padding: 0;
            width: min(1120px, 96vw);
        }
        .admin-proof-dialog::backdrop { background: rgba(15, 23, 42, .72); backdrop-filter: blur(3px); }
        .admin-proof-dialog-header,
        .admin-proof-dialog-actions {
            align-items: center;
            display: flex;
            gap: 12px;
            justify-content: space-between;
            padding: 12px 16px;
        }
        .admin-proof-dialog-header { border-bottom: 1px solid rgba(255, 255, 255, .12); }
        .admin-proof-dialog-actions { border-top: 1px solid rgba(255, 255, 255, .12); }
        .admin-proof-dialog-title { font-size: 13px; font-weight: 650; margin: 0; }
        .admin-proof-dialog-stage {
            align-items: center;
            background: #0b1220;
            display: flex;
            justify-content: center;
            max-height: calc(94dvh - 112px);
            min-height: 180px;
            overflow: auto;
        }
        .admin-proof-dialog-image { cursor: zoom-in; display: block; max-height: calc(94dvh - 112px); max-width: 100%; object-fit: contain; transition: transform .18s ease; }
        .admin-proof-dialog-image.is-zoomed { cursor: zoom-out; max-height: none; max-width: none; transform: none; width: 170%; }
        .admin-proof-dialog-frame { border: 0; height: min(76dvh, 760px); width: 100%; }
        .admin-proof-dialog-status { color: #cbd5e1; font-size: 12px; margin: 0; }
        .admin-order-detail { gap: 18px; }
        .order-overview-grid { align-items: stretch; grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .order-proof-card { grid-column: 1 / -1; }
        .order-summary-card,
        .order-proof-card,
        .order-items-card { border-color: var(--line); border-radius: var(--admin-radius); }
        .order-summary-card h2,
        .order-proof-card h2 { color: var(--ink); }
        .order-meta-grid dt { color: var(--muted); }
        .order-meta-grid dd { color: var(--ink); }
        .order-proof-preview { background: #f8fafc; border-color: var(--line); }
        .order-detail-status { background: #eff6ff; border-color: #dbeafe; color: #1d4ed8; }
        .orders-count-card,
        .orders-bulk-form { background: #fff; border-color: var(--line); }
        .orders-count-card strong,
        .order-number,
        .order-customer,
        .order-total { color: var(--ink); }
        .orders-table thead th { background: #f8fafc; border-color: var(--line); color: #64748b; }
        .orders-table tbody td { border-color: #edf1f6; }
        .order-row:hover td { background: #f8fafc; }
        .order-row:focus { outline-color: #60a5fa; }
        @media (max-width: 767.98px) {
            .admin-rail {
                background: linear-gradient(180deg, #101b2f 0%, #14223a 100%);
                width: min(290px, 86vw);
            }
            .admin-topbar { min-height: 58px; }
            .admin-content { padding-bottom: 26px; }
            .order-overview-grid { grid-template-columns: minmax(0, 1fr); }
            .order-proof-card { grid-column: auto; }
            .admin-proof-dialog-header,
            .admin-proof-dialog-actions { align-items: flex-start; flex-wrap: wrap; }
        }
        @media (prefers-reduced-motion: reduce) {
            *,
            *::before,
            *::after { animation-duration: .01ms !important; scroll-behavior: auto !important; transition-duration: .01ms !important; }
        }
    </style>
</head>
<body
    data-webp-processing="{{ __('store.image_webp_processing') }}"
    data-webp-complete="{{ __('store.image_webp_complete') }}"
    data-webp-failed="{{ __('store.image_webp_failed') }}"
>
<div class="admin-shell d-flex" data-admin-shell>
    <aside class="admin-rail">
        <a class="admin-brand" href="{{ route('admin.index') }}" aria-label="MeoXStore admin">
            <span class="admin-brand-mark">M</span><span class="admin-brand-word">Meo</span><span class="admin-brand-accent">X</span><span class="admin-brand-word">Store</span>
        </a>
        <p class="admin-brand-caption">Store administration</p>
        <nav class="admin-nav" id="admin-navigation" aria-label="Admin navigation">
            <div class="admin-nav-group">
                <p class="admin-nav-label">Overview</p>
                <a href="{{ route('admin.index') }}" title="Performance" aria-label="Performance" class="{{ request()->routeIs('admin.index', 'admin.performance.*') ? 'active' : '' }}">
                    <x-admin-icon name="dashboard" class="admin-nav-icon" /><span class="admin-nav-text">Performance</span>
                </a>
                <a href="{{ route('admin.users.index') }}" title="Users" aria-label="Users" class="{{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                    <x-admin-icon name="users" class="admin-nav-icon" /><span class="admin-nav-text">Users</span>
                </a>
                <a href="{{ route('admin.leaderboard.index') }}" title="Leaderboard" aria-label="Leaderboard" class="{{ request()->routeIs('admin.leaderboard.*') ? 'active' : '' }}">
                    <x-admin-icon name="trophy" class="admin-nav-icon" /><span class="admin-nav-text">Leaderboard</span>
                </a>
            </div>
            <div class="admin-nav-group">
                <p class="admin-nav-label">Store</p>
                <a href="{{ route('admin.products.index') }}" title="Products" aria-label="Products" class="{{ request()->routeIs('admin.products.*') ? 'active' : '' }}">
                    <x-admin-icon name="products" class="admin-nav-icon" /><span class="admin-nav-text">Products</span>
                </a>
                <a href="{{ route('admin.cashier.index') }}" title="Cashier" aria-label="Cashier" class="{{ request()->routeIs('admin.cashier.*') ? 'active' : '' }}">
                    <x-admin-icon name="cashier" class="admin-nav-icon" /><span class="admin-nav-text">Cashier</span>
                </a>
                <a href="{{ route('admin.expenses.index') }}" title="Expenses" aria-label="Expenses" class="{{ request()->routeIs('admin.expenses.*') ? 'active' : '' }}">
                    <x-admin-icon name="expenses" class="admin-nav-icon" /><span class="admin-nav-text">Expenses</span>
                </a>
                <a href="{{ route('admin.orders.index') }}" title="Orders" aria-label="Orders" class="{{ request()->routeIs('admin.orders.index', 'admin.orders.show') ? 'active' : '' }}">
                    <x-admin-icon name="orders" class="admin-nav-icon" /><span class="admin-nav-text">Orders</span>
                    @if ($hasOrdersRequiringAdminAction)
                        <span class="admin-nav-alert" role="status" aria-label="Orders require admin action" title="Orders require admin action" data-order-action-alert>!</span>
                    @endif
                </a>
                <a href="{{ route('admin.orders.queue') }}" title="In Queue" aria-label="In Queue" class="{{ request()->routeIs('admin.orders.queue') ? 'active' : '' }}">
                    <x-admin-icon name="clock" class="admin-nav-icon" /><span class="admin-nav-text">In Queue</span>
                </a>
                <a href="{{ route('admin.orders.cancelled') }}" title="Cancelled" aria-label="Cancelled" class="{{ request()->routeIs('admin.orders.cancelled') ? 'active' : '' }}">
                    <x-admin-icon name="cancelled" class="admin-nav-icon" /><span class="admin-nav-text">Cancelled</span>
                </a>
                <a href="{{ route('admin.reviews.index') }}" title="Reviews" aria-label="Reviews" class="{{ request()->routeIs('admin.reviews.*') ? 'active' : '' }}">
                    <x-admin-icon name="reviews" class="admin-nav-icon" /><span class="admin-nav-text">Reviews</span>
                </a>
                <a href="{{ route('admin.coupons.index') }}" title="Coupons" aria-label="Coupons" class="{{ request()->routeIs('admin.coupons.*') ? 'active' : '' }}">
                    <x-admin-icon name="coupon" class="admin-nav-icon" /><span class="admin-nav-text">Coupons</span>
                </a>
            </div>
            <div class="admin-nav-group">
                <p class="admin-nav-label">Catalog</p>
                <a href="{{ route('admin.game-categories.index') }}" title="Game Categories" aria-label="Game Categories" class="{{ request()->routeIs('admin.game-categories.*') ? 'active' : '' }}">
                    <x-admin-icon name="game" class="admin-nav-icon" /><span class="admin-nav-text">Game Categories</span>
                </a>
                <a href="{{ route('admin.item-categories.index') }}" title="Item Categories" aria-label="Item Categories" class="{{ request()->routeIs('admin.item-categories.*') ? 'active' : '' }}">
                    <x-admin-icon name="categories" class="admin-nav-icon" /><span class="admin-nav-text">Item Categories</span>
                </a>
            </div>
            <div class="admin-nav-group">
                <p class="admin-nav-label">Content</p>
                <a href="{{ route('admin.blog-posts.index') }}" title="Blog posts" aria-label="Blog posts" class="{{ request()->routeIs('admin.blog-posts.*') ? 'active' : '' }}">
                    <x-admin-icon name="blog" class="admin-nav-icon" /><span class="admin-nav-text">Blog posts</span>
                </a>
                <a href="{{ route('admin.blog-categories.index') }}" title="Blog categories" aria-label="Blog categories" class="{{ request()->routeIs('admin.blog-categories.*') ? 'active' : '' }}">
                    <x-admin-icon name="categories" class="admin-nav-icon" /><span class="admin-nav-text">Blog categories</span>
                </a>
                <a href="{{ route('admin.blog-sidebar-blocks.index') }}" title="Blog sidebar" aria-label="Blog sidebar" class="{{ request()->routeIs('admin.blog-sidebar-blocks.*') ? 'active' : '' }}">
                    <x-admin-icon name="blog" class="admin-nav-icon" /><span class="admin-nav-text">Blog sidebar</span>
                </a>
                <a href="{{ route('admin.home-banners.index') }}" title="Homepage banners" aria-label="Homepage banners" class="{{ request()->routeIs('admin.home-banners.*') ? 'active' : '' }}">
                    <x-admin-icon name="image" class="admin-nav-icon" /><span class="admin-nav-text">Homepage banners</span>
                </a>
            </div>
            <div class="admin-nav-group">
                <p class="admin-nav-label">Settings</p>
                <a href="{{ route('admin.seo-settings.index') }}" title="SEO Templates" aria-label="SEO Templates" class="{{ request()->routeIs('admin.seo-settings.*') ? 'active' : '' }}">
                    <x-admin-icon name="search" class="admin-nav-icon" /><span class="admin-nav-text">SEO Templates</span>
                </a>
                <a href="{{ route('admin.rates.index') }}" title="Rates" aria-label="Rates" class="{{ request()->routeIs('admin.rates.*') ? 'active' : '' }}">
                    <x-admin-icon name="chart" class="admin-nav-icon" /><span class="admin-nav-text">Rates</span>
                </a>
                <a href="{{ route('admin.payment-settings.index') }}" title="Payment Methods" aria-label="Payment Methods" class="{{ request()->routeIs('admin.payment-settings.*') ? 'active' : '' }}">
                    <x-admin-icon name="payment" class="admin-nav-icon" /><span class="admin-nav-text">Payment Methods</span>
                </a>
                <a href="{{ route('admin.system-status.index') }}" title="System Status" aria-label="System Status" class="{{ request()->routeIs('admin.system-status.*') ? 'active' : '' }}">
                    <x-admin-icon name="settings" class="admin-nav-icon" /><span class="admin-nav-text">System Status</span>
                </a>
                <a href="{{ route('admin.social-links.index') }}" title="Social Media" aria-label="Social Media" class="{{ request()->routeIs('admin.social-links.*') ? 'active' : '' }}">
                    <x-admin-icon name="social" class="admin-nav-icon" /><span class="admin-nav-text">Social Media</span>
                </a>
                <a href="{{ route('admin.google-business-profile.index') }}" title="Google Reviews" aria-label="Google Reviews" class="{{ request()->routeIs('admin.google-business-profile.*') ? 'active' : '' }}">
                    <x-admin-icon name="reviews" class="admin-nav-icon" /><span class="admin-nav-text">Google Reviews</span>
                </a>
            </div>
        </nav>
        <div class="admin-rail-footer">
            <a class="admin-storefront-link" href="{{ route('home') }}">
                <span class="admin-nav-text">Visit storefront</span>
                <span aria-hidden="true">↗</span>
            </a>
        </div>
    </aside>
    <button class="admin-sidebar-backdrop" type="button" data-admin-sidebar-close aria-label="Close admin navigation"></button>
    <div class="admin-main">
        <header class="admin-topbar">
            <button class="admin-sidebar-toggle" type="button" data-admin-sidebar-toggle aria-label="Toggle admin navigation" aria-controls="admin-navigation">
                <x-admin-icon name="menu" />
            </button>
            <div class="admin-topbar-context">
                <span class="admin-eyebrow">Meoxstore</span>
                <span class="admin-context-title">@yield('title', 'Admin workspace')</span>
            </div>
            <div class="admin-topbar-actions">
                <details class="admin-store-status-control">
                    <summary class="admin-store-status {{ $adminStoreSetting->is_online ? 'is-online' : '' }}" aria-label="Manage store availability">
                        <span class="admin-store-status-label">{{ $adminStoreSetting->is_online ? __('store.store_status_online') : __('store.store_status_closed') }}</span>
                        <span class="admin-store-status-auto">{{ ucfirst($adminStoreSetting->availability_mode ?? 'automatic') }}</span>
                    </summary>
                    <form class="admin-store-status-popover" method="POST" action="{{ route('admin.store-status.update') }}">
                        @csrf
                        @method('PATCH')
                        <div class="mb-3">
                            <label class="form-label" for="availability-mode">Availability mode</label>
                            <select class="form-select form-select-sm" id="availability-mode" name="availability_mode" required>
                                <option value="automatic" @selected(($adminStoreSetting->availability_mode ?? 'automatic') === 'automatic')>Automatic</option>
                                <option value="manual" @selected($adminStoreSetting->availability_mode === 'manual')>Manual</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="manual-store-status">Manual status</label>
                            <select class="form-select form-select-sm" id="manual-store-status" name="is_online" required>
                                <option value="1" @selected($adminStoreSetting->is_online)>Online</option>
                                <option value="0" @selected(! $adminStoreSetting->is_online)>Offline</option>
                            </select>
                            <p class="admin-store-status-help">The manual status is used only when Manual mode is selected.</p>
                        </div>
                        <button class="btn btn-sm btn-primary w-100" type="submit">Save availability</button>
                    </form>
                </details>
                <div class="admin-account">
                    <a class="admin-account-profile" href="{{ route('profile.edit') }}">
                        <span class="admin-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                        <span class="admin-account-copy">
                            <strong>{{ auth()->user()->name }}</strong>
                            <small>Administrator</small>
                        </span>
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="btn btn-sm btn-outline-secondary" type="submit">Log out</button>
                    </form>
                </div>
            </div>
        </header>
        <main class="admin-content">
            @if (session('success'))
                <div class="alert alert-success" role="status">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger" role="alert">
                    <div class="fw-semibold mb-1">Please check the highlighted fields.</div>
                    <ul class="mb-0 ps-3">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <div class="alert alert-danger py-2 mb-3" data-admin-ajax-status role="alert" hidden></div>
            @yield('content')
            <footer class="admin-credit">
                &copy; {{ now()->year }} Meoxstore. Designed &amp; developed by
                <a href="https://datadropx.net" target="_blank" rel="noopener noreferrer">DataDropX</a>.
            </footer>
        </main>
    </div>
</div>
<script>
    (() => {
        const shell = document.querySelector('[data-admin-shell]');
        const toggle = document.querySelector('[data-admin-sidebar-toggle]');
        const close = document.querySelector('[data-admin-sidebar-close]');
        const sidebar = document.querySelector('.admin-rail');
        const navigation = document.querySelector('#admin-navigation');
        const sidebarScrollKey = 'admin-sidebar-scroll-top';
        const navigationScrollKey = 'admin-navigation-scroll-left';
        const isMobile = () => window.matchMedia('(max-width: 767.98px)').matches;
        const syncToggleState = () => {
            const isExpanded = isMobile()
                ? shell.classList.contains('sidebar-open')
                : !shell.classList.contains('sidebar-collapsed');
            toggle.setAttribute('aria-expanded', String(isExpanded));
        };

        const savedSidebarScroll = Number(sessionStorage.getItem(sidebarScrollKey));
        const savedNavigationScroll = Number(sessionStorage.getItem(navigationScrollKey));
        if (Number.isFinite(savedSidebarScroll)) {
            sidebar.scrollTop = savedSidebarScroll;
        }
        if (Number.isFinite(savedNavigationScroll)) {
            navigation.scrollLeft = savedNavigationScroll;
        }
        window.addEventListener('pagehide', () => {
            sessionStorage.setItem(sidebarScrollKey, String(sidebar.scrollTop));
            sessionStorage.setItem(navigationScrollKey, String(navigation.scrollLeft));
        });

        toggle.addEventListener('click', () => {
            shell.classList.toggle(isMobile() ? 'sidebar-open' : 'sidebar-collapsed');
            syncToggleState();
        });
        close.addEventListener('click', () => {
            shell.classList.remove('sidebar-open');
            syncToggleState();
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                shell.classList.remove('sidebar-open');
                syncToggleState();
            }
        });
        window.addEventListener('resize', () => {
            if (!isMobile()) {
                shell.classList.remove('sidebar-open');
            }
            syncToggleState();
        });
        syncToggleState();
    })();

    (() => {
        const isConvertibleImage = (file) => file.type === 'image/jpeg'
            || file.type === 'image/png'
            || /\.(jpe?g|png)$/i.test(file.name);

        const isWebpImage = (file) => file.type === 'image/webp' || /\.webp$/i.test(file.name);

        const convertToWebp = async (file) => {
            if (isWebpImage(file) || !isConvertibleImage(file)) {
                return file;
            }

            if (typeof createImageBitmap !== 'function') {
                throw new Error('This browser does not support image decoding.');
            }

            const image = await createImageBitmap(file);

            try {
                const canvas = document.createElement('canvas');
                canvas.width = image.width;
                canvas.height = image.height;
                const context = canvas.getContext('2d');

                if (!context) {
                    throw new Error('The browser could not create an image canvas.');
                }

                context.drawImage(image, 0, 0);
                const webpBlob = await new Promise((resolve, reject) => {
                    canvas.toBlob((blob) => {
                        if (!blob) {
                            reject(new Error('The browser could not encode the image.'));

                            return;
                        }

                        resolve(blob);
                    }, 'image/webp', 0.84);
                });

                if (webpBlob.type !== 'image/webp') {
                    throw new Error('The browser did not produce a WebP image.');
                }

                const filename = file.name.replace(/\.[^.]+$/, '') || file.name;

                return new File([webpBlob], `${filename}.webp`, {
                    type: 'image/webp',
                    lastModified: file.lastModified,
                });
            } finally {
                image.close();
            }
        };

        document.querySelectorAll('form').forEach((form) => {
            const imageInputs = Array.from(form.querySelectorAll(
                'input[type="file"]:not([data-preserve-image-format])',
            ));

            if (imageInputs.length === 0) {
                return;
            }

            let isConverting = false;

            form.addEventListener('submit', async (event) => {
                const inputsToConvert = imageInputs.filter((input) => Array.from(input.files || [])
                    .some((file) => isConvertibleImage(file) && !isWebpImage(file)));

                if (inputsToConvert.length === 0) {
                    return;
                }

                event.preventDefault();

                if (isConverting) {
                    return;
                }

                isConverting = true;
                const status = form.querySelector('[data-image-webp-status]') || document.createElement('div');
                status.className = 'alert alert-info mt-3';
                status.setAttribute('role', 'status');
                status.dataset.imageWebpStatus = '';
                status.textContent = document.body.dataset.webpProcessing;
                status.hidden = false;

                if (!status.parentElement) {
                    form.append(status);
                }

                try {
                    const convertedInputs = await Promise.all(inputsToConvert.map(async (input) => ({
                        input,
                        files: await Promise.all(Array.from(input.files).map(convertToWebp)),
                    })));

                    convertedInputs.forEach(({ input, files }) => {
                        const transfer = new DataTransfer();
                        files.forEach((file) => transfer.items.add(file));
                        input.files = transfer.files;
                    });

                    status.className = 'alert alert-success mt-3';
                    status.textContent = document.body.dataset.webpComplete;
                    isConverting = false;

                    if (event.submitter) {
                        form.requestSubmit(event.submitter);
                    } else {
                        form.requestSubmit();
                    }
                } catch (error) {
                    isConverting = false;
                    status.className = 'alert alert-danger mt-3';
                    status.textContent = document.body.dataset.webpFailed;
                    console.error('Unable to convert uploaded images to WebP.', error);
                }
            });
        });
    })();

    (() => {
        const localDateTimeFormatter = new Intl.DateTimeFormat(undefined, {
            year: 'numeric',
            month: 'short',
            day: 'numeric',
            hour: 'numeric',
            minute: '2-digit',
            timeZoneName: 'short',
        });

        document.querySelectorAll('time[data-local-time]').forEach((element) => {
            const date = new Date(element.dateTime);
            if (!Number.isNaN(date.getTime())) {
                element.textContent = localDateTimeFormatter.format(date);
            }
        });
    })();
</script>
<script>
    (() => {
        const main = document.querySelector('.admin-content');
        const status = main?.querySelector('[data-admin-ajax-status]');

        if (!main || !status) {
            return;
        }

        const pendingRequests = new Map();
        const findResults = (root, target) => Array.from(root.querySelectorAll('[data-admin-ajax-results]'))
            .find((element) => element.dataset.adminAjaxResults === target);
        const findFilterForm = (root, target) => Array.from(root.querySelectorAll('form[data-admin-ajax-filter]'))
            .find((form) => form.dataset.adminAjaxFilter === target);
        const findSummary = (root, key) => Array.from(root.querySelectorAll('[data-admin-ajax-summary]'))
            .find((element) => element.dataset.adminAjaxSummary === key);

        const updateResults = async (target, destination, pushHistory) => {
            const currentResults = findResults(main, target);
            if (!currentResults) {
                return;
            }

            pendingRequests.get(target)?.abort();
            const controller = new AbortController();
            pendingRequests.set(target, controller);
            currentResults.setAttribute('aria-busy', 'true');
            status.hidden = true;
            status.textContent = '';

            try {
                const response = await fetch(destination, {
                    headers: {
                        Accept: 'text/html',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                    signal: controller.signal,
                });

                if (!response.ok) {
                    throw new Error(`The server returned ${response.status}.`);
                }

                const responseUrl = new URL(response.url, window.location.href);
                if (responseUrl.origin !== window.location.origin) {
                    throw new Error('The server redirected to another website.');
                }

                const responseText = await response.text();
                if (pendingRequests.get(target) !== controller) {
                    return;
                }

                const responseDocument = new DOMParser().parseFromString(responseText, 'text/html');
                const nextResults = findResults(responseDocument, target);
                const responseError = responseDocument.querySelector(
                    '.admin-content > .alert-danger:not([data-admin-ajax-status])',
                );

                if (!nextResults) {
                    window.location.assign(responseUrl.href);
                    return;
                }

                const currentForm = findFilterForm(main, target);
                const nextForm = findFilterForm(responseDocument, target);
                if (currentForm && nextForm) {
                    currentForm.replaceWith(nextForm.cloneNode(true));
                }

                main.querySelectorAll('[data-admin-ajax-summary]').forEach((currentSummary) => {
                    const nextSummary = findSummary(responseDocument, currentSummary.dataset.adminAjaxSummary);
                    if (nextSummary) {
                        currentSummary.textContent = nextSummary.textContent;
                        currentSummary.hidden = nextSummary.hidden;
                    }
                });

                currentResults.replaceWith(nextResults.cloneNode(true));

                if (responseError) {
                    status.textContent = responseError.textContent.trim();
                    status.hidden = false;
                }

                if (pushHistory) {
                    const previousState = window.history.state;
                    const state = previousState && typeof previousState === 'object' ? previousState : {};
                    window.history.pushState({ ...state, adminAjaxFilter: target }, '', responseUrl.href);
                }

                document.dispatchEvent(new CustomEvent('admin:results-updated', {
                    detail: { target },
                }));
            } catch (error) {
                if (error.name !== 'AbortError') {
                    console.error('Unable to update admin list results.', error);
                    status.textContent = 'Unable to update results. Please try again.';
                    status.hidden = false;
                }
            } finally {
                if (pendingRequests.get(target) === controller) {
                    pendingRequests.delete(target);
                    findResults(main, target)?.removeAttribute('aria-busy');
                }
            }
        };

        main.addEventListener('submit', (event) => {
            const form = event.target;
            if (!(form instanceof HTMLFormElement) || form.method.toLowerCase() !== 'get') {
                return;
            }

            const target = form.dataset.adminAjaxFilter;
            if (!target || !findResults(main, target)) {
                return;
            }

            const destination = new URL(form.action, window.location.href);
            destination.search = new URLSearchParams(new FormData(form)).toString();
            event.preventDefault();
            updateResults(target, destination.href, true);
        });

        main.addEventListener('click', (event) => {
            const link = event.target instanceof Element ? event.target.closest('a') : null;
            if (
                !link
                || event.defaultPrevented
                || event.button !== 0
                || event.metaKey
                || event.ctrlKey
                || event.shiftKey
                || event.altKey
                || link.target
                || link.hasAttribute('download')
            ) {
                return;
            }

            const pagination = link.closest('.pagination');
            const resultContainer = link.closest('[data-admin-ajax-results]');
            const target = link.dataset.adminAjaxFilterLink
                || (pagination ? resultContainer?.dataset.adminAjaxResults : null);
            if (!target || !findResults(main, target)) {
                return;
            }

            const destination = new URL(link.href, window.location.href);
            if (destination.origin !== window.location.origin) {
                return;
            }

            event.preventDefault();
            updateResults(target, destination.href, true);
        });

        const initialResults = main.querySelector('[data-admin-ajax-results]');
        if (initialResults) {
            const previousState = window.history.state;
            const state = previousState && typeof previousState === 'object' ? previousState : {};
            window.history.replaceState(
                { ...state, adminAjaxFilter: initialResults.dataset.adminAjaxResults },
                '',
                window.location.href,
            );
        }

        window.addEventListener('popstate', (event) => {
            const target = event.state?.adminAjaxFilter;
            if (typeof target === 'string' && findResults(main, target)) {
                updateResults(target, window.location.href, false);
            }
        });
    })();
</script>
</body>
</html>
