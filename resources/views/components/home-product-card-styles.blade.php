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
    .home-trending-items .shop-product-badge--daily-pick { background: #7c3aed; }
    .home-trending-items .shop-product-card .down-content { display: flex; flex: 0 0 auto; flex-direction: column; padding: 12px; }
    .home-trending-items .shop-product-card .down-content .category { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .home-trending-items .shop-product-card .down-content h4 { display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 2; font-size: 16px !important; line-height: 1.3; max-height: 2.6em; min-height: 2.6em; overflow: hidden; text-overflow: ellipsis; }
    .home-trending-items .shop-product-price { align-items: flex-start; display: flex; flex-direction: column; gap: 0; margin-top: 12px; min-height: 2.5em; }
    .home-trending-items .shop-product-price-current { color: #0071f8; font-size: 18px; font-weight: 700; line-height: 1.3; }
    .home-trending-items .shop-product-price-before { color: #8790a0; font-size: 12px; line-height: 1.2; text-decoration: line-through; }
    .home-trending-items .shop-product-price-before--placeholder { visibility: hidden; }
    .home-trending-items .shop-product-stats { align-items: flex-start; color: #727b89; display: flex; flex-direction: column; font-size: 12px; gap: 3px; margin-top: 8px; padding-top: 0; }
    .home-trending-items .shop-product-rating-line { align-items: center; display: flex; gap: 8px; justify-content: space-between; width: 100%; }
    .home-trending-items .shop-product-rating { align-items: center; color: #edae22; display: inline-flex; gap: 4px; white-space: nowrap; }
    .home-trending-items .shop-product-rating-value, .home-trending-items .shop-rating-empty { color: #727b89; }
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
</style>
