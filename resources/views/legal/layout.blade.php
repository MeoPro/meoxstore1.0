<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="@yield('meta_description')">
    <title>@yield('title') | Meoxstore</title>
    <link href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
    @vite([
        'resources/css/app.css',
        'resources/css/fontawesome.css',
        'resources/css/templatemo-lugx-gaming.css',
        'resources/css/owl.css',
        'resources/css/animate.css',
        'resources/js/app.js',
    ])
</head>
<body class="storefront-page legal-page">
    <x-storefront-header />
    <div class="page-heading header-text">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <h1 class="h3">@yield('title')</h1>
                    <span class="breadcrumb"><a href="{{ route('home') }}">Beranda</a> &gt; @yield('title')</span>
                </div>
            </div>
        </div>
    </div>
    <main class="section">
        <div class="container legal-page-container">
            <article class="bg-white rounded-4 p-4 p-md-5 shadow-sm legal-document">
                <p class="legal-last-updated">Terakhir diperbarui: 2 Desember 2026</p>
                <p class="legal-language-note">Dokumen ini ditulis dalam Bahasa Indonesia. Jika tersedia terjemahan, versi Bahasa Indonesia menjadi acuan.</p>
                @yield('content')
            </article>
        </div>
    </main>
    <x-storefront-footer />
</body>
</html>
