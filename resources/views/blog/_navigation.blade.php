@php
    $showPostDetails = $showPostDetails ?? false;
    $defaultBlogPostUrl = $defaultBlogPostUrl ?? route('blog.posts');
    $isBlogHome = request()->routeIs('blog.index');
    $isBlogContent = request()->routeIs('blog.posts', 'blog.show', 'blog.categories.show');
@endphp

<header class="">
    <nav class="navbar navbar-expand-lg" aria-label="Blog navigation">
        <div class="container">
            <a class="navbar-brand" href="{{ route('blog.index') }}"><h2>Meoxstore<em>.</em></h2></a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarResponsive" aria-controls="navbarResponsive" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarResponsive">
                <ul class="navbar-nav ms-auto">
                    <li @class(['nav-item', 'active' => $isBlogHome])>
                        <a class="nav-link" href="{{ route('blog.index') }}">Home
                            @if ($isBlogHome)
                                <span class="visually-hidden">(current)</span>
                            @endif
                        </a>
                    </li>
                    <li @class(['nav-item', 'active' => request()->routeIs('about')])>
                        <a class="nav-link" href="{{ route('about') }}">About Us</a>
                    </li>
                    <li @class(['nav-item', 'active' => $isBlogContent])>
                        <a class="nav-link" href="{{ route('blog.posts') }}">Blog Entries
                            @if ($isBlogContent)
                                <span class="visually-hidden">(current)</span>
                            @endif
                        </a>
                    </li>
                    @if ($showPostDetails)
                        <li class="nav-item">
                            <a class="nav-link" href="{{ $defaultBlogPostUrl }}">Post Details</a>
                        </li>
                    @endif
                    <li @class(['nav-item', 'active' => request()->routeIs('contact')])>
                        <a class="nav-link" href="{{ route('contact') }}">Contact Us</a>
                    </li>
                    @guest
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('login') }}">{{ __('store.sign_in') }}</a>
                        </li>
                    @else
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('profile.edit') }}">{{ __('store.profile') }}</a>
                        </li>
                        <li class="nav-item">
                            <form class="blog-nav-logout-form" method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button class="nav-link blog-nav-logout" type="submit">{{ __('store.log_out') }}</button>
                            </form>
                        </li>
                    @endguest
                    <li class="nav-item blog-nav-language">
                        <x-storefront-language-switcher />
                    </li>
                </ul>
            </div>
        </div>
    </nav>
</header>
