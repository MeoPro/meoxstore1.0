@props([
    'product',
    'currencyRates',
    'index' => 0,
    'dailyPick' => false,
])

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
    $fallbackImage = asset('images/trending-0'.(($index % 4) + 1).'.jpg');
@endphp

<div class="col-6 col-md-6 col-lg-3 trending-items" data-scroll-reveal style="--scroll-reveal-delay: {{ min($index, 4) * 75 }}ms">
    <div class="item shop-product-card">
        <div class="thumb">
            <a href="{{ route('product-details.show', ['product' => $product->slug]) }}">
                <img src="{{ $product->image ? \Illuminate\Support\Facades\Storage::disk('public')->url($product->image) : $fallbackImage }}" alt="{{ $product->localizedName() }}">
            </a>
            @if ($dailyPick || $product->badges !== [])
                <div class="shop-product-badges">
                    @if ($dailyPick)
                        <span class="shop-product-badge shop-product-badge--daily-pick">{{ __('store.daily_pick_badge') }}</span>
                    @endif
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
            <span class="category">{{ $product->gameCategory?->name ?? $product->itemCategory?->localizedName() }}@if ($product->gameCategory && $product->itemCategory) / {{ $product->itemCategory?->localizedName() }}@endif @if ($product->itemSubcategories->isNotEmpty())/ {{ $product->itemSubcategories->map(fn ($subcategory) => $subcategory->localizedName())->join(', ') }}@endif</span>
            <h4>{{ $product->localizedName() }}</h4>
            <div class="shop-product-price">
                @if ($product->hasDiscount())
                    <span class="shop-product-price-before">Rp {{ rtrim(rtrim(number_format($startingPriceBeforeDiscount, 2, '.', ','), '0'), '.') }}</span>
                @else
                    <span class="shop-product-price-before shop-product-price-before--placeholder" aria-hidden="true">&nbsp;</span>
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
