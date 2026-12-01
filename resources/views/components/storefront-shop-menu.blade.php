@php
    $shopCurrency = request()->query('currency', 'idr');
    $shopCurrency = in_array($shopCurrency, ['idr', 'myr', 'usd'], true) ? $shopCurrency : 'idr';
    $currencyQuery = $shopCurrency === 'idr' ? null : $shopCurrency;
    $selectedGame = request()->route('game') ?? request()->query('game');
    $isShopRoute = request()->routeIs('shop', 'shop.category');
    $isShopIndex = request()->routeIs('shop') && ($selectedGame === null || $selectedGame === '');
@endphp
<li class="storefront-shop-menu">
    <div @class(['storefront-shop-trigger-row', 'is-active' => request()->routeIs('shop', 'shop.category', 'games.index')])>
        <a href="{{ route('games.index', ['currency' => $currencyQuery]) }}"
           @class(['active' => request()->routeIs('shop', 'shop.category', 'games.index')])
           @if (request()->routeIs('games.index')) aria-current="page" @endif>
            {{ __('store.shop') }}
        </a>
        <button class="storefront-shop-toggle"
                type="button"
                aria-label="{{ __('store.shop') }} menu"
                aria-expanded="false"
                aria-haspopup="true"
                aria-controls="storefront-shop-dropdown"
                data-storefront-shop-toggle>
            <span class="storefront-shop-toggle-icon" aria-hidden="true"></span>
        </button>
    </div>
    <ul class="storefront-shop-dropdown" id="storefront-shop-dropdown">
        @foreach ($featuredGames as $gameCategory)
            @php($isSelectedGame = $isShopRoute && in_array((string) $selectedGame, [(string) $gameCategory->slug, (string) $gameCategory->id], true))
            <li>
                <a href="{{ route('shop.category', ['game' => $gameCategory->slug, 'currency' => $currencyQuery]) }}"
                   data-shop-category-link
                   @if ($isSelectedGame) class="active" aria-current="page" @endif>
                    {{ $gameCategory->name }}
                </a>
            </li>
        @endforeach
        <li class="storefront-shop-dropdown-more">
            <a href="{{ route('shop', ['currency' => $currencyQuery]) }}"
               @if ($isShopIndex) class="active" aria-current="page" @endif>
                {{ __('store.all_items') }}
            </a>
        </li>
        <li>
            <a href="{{ route('games.index', ['currency' => $currencyQuery]) }}" @if (request()->routeIs('games.index')) aria-current="page" @endif>
                {{ __('store.other_games') }}
            </a>
        </li>
        <li>
            <a href="https://meoxstore.com/blog" @if (request()->routeIs('blog.*')) aria-current="page" @endif>
                {{ __('store.blog') }}
            </a>
        </li>
    </ul>
</li>
