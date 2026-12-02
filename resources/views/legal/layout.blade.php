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
                    <h1 class="page-heading-title">@yield('title')</h1>
                    <span class="breadcrumb"><a href="{{ route('home') }}">Beranda</a> &gt; @yield('title')</span>
                </div>
            </div>
        </div>
    </div>
    <main class="section">
        <div class="container legal-page-container">
            <article class="bg-white rounded-4 p-4 p-md-5 shadow-sm legal-document">
                <p class="legal-last-updated">Terakhir diperbarui: 2 Desember 2026</p>
                <p class="legal-language-note">Dokumen ini disusun dalam Bahasa Indonesia. Apabila tersedia terjemahan ke bahasa lain, versi Bahasa Indonesia akan menjadi acuan utama apabila terdapat perbedaan penafsiran.</p>
                @yield('content')
            </article>
        </div>
    </main>
    <x-storefront-footer />
    <script src="{{ asset('vendor/jquery/jquery.min.js') }}"></script>
    <script src="{{ asset('vendor/bootstrap/js/bootstrap.min.js') }}"></script>
</body>
</html>
