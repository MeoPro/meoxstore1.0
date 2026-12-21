<?php

use App\Http\Controllers\Admin\BlogCategoryController;
use App\Http\Controllers\Admin\BlogPostController;
use App\Http\Controllers\Admin\BlogSidebarBlockController;
use App\Http\Controllers\Admin\CashierController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\ExpenseController;
use App\Http\Controllers\Admin\GameCategoryController;
use App\Http\Controllers\Admin\GoogleBusinessProfileController;
use App\Http\Controllers\Admin\HomeBannerController;
use App\Http\Controllers\Admin\ItemCategoryController;
use App\Http\Controllers\Admin\LeaderboardController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\PaymentSettingsController;
use App\Http\Controllers\Admin\PerformanceController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductCurrencyRateController;
use App\Http\Controllers\Admin\ProductReviewController as AdminProductReviewController;
use App\Http\Controllers\Admin\SeoSettingsController;
use App\Http\Controllers\Admin\SocialLinkController;
use App\Http\Controllers\Admin\StoreStatusController;
use App\Http\Controllers\Admin\SystemStatusController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\GameCatalogController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderMessageController;
use App\Http\Controllers\OrderTrackingController;
use App\Http\Controllers\ProductDetailsController;
use App\Http\Controllers\ProductReviewController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\StoreReviewController;
use App\Http\Controllers\TelegramWebhookController;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/blog', [BlogController::class, 'home'])->name('blog.index');
Route::get('/blog/posts', [BlogController::class, 'index'])->name('blog.posts');
Route::get('/blog/category/{blogCategory:slug}', [BlogController::class, 'category'])->name('blog.categories.show');
Route::view('/blog/about-us', 'about')->name('about');
Route::get('/{locale}/blog/{blogPost:slug}', [BlogController::class, 'show'])
    ->where('locale', 'id|en|ms')
    ->name('blog.show');
Route::get('/blog/{blogPost:slug}', [BlogController::class, 'redirectLegacy'])->name('blog.legacy.show');
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('/robots.txt', function (): Response {
    return response(
        "User-agent: *\nDisallow:\nSitemap: ".route('sitemap')."\n",
        200,
        ['Content-Type' => 'text/plain; charset=UTF-8'],
    );
})->name('robots');

Route::get('/shop', [ShopController::class, 'index'])->name('shop');
Route::get('/shop/{game}/{item_category?}/{item_subcategory?}', [ShopController::class, 'index'])
    ->where('game', '[a-zA-Z0-9-]+')
    ->where('item_category', '[a-zA-Z0-9-]+')
    ->where('item_subcategory', '[a-zA-Z0-9-]+')
    ->name('shop.category');
Route::get('/games', [GameCatalogController::class, 'index'])->name('games.index');
Route::get('/reviews', [StoreReviewController::class, 'index'])->name('reviews.index');
Route::get('/product-details', [ProductDetailsController::class, 'index'])->name('product-details');
Route::get('/product-details/{product}', [ProductDetailsController::class, 'show'])->name('product-details.show');
Route::view('/about', 'about');
Route::view('/contact', 'contact')->name('contact');
Route::view('/terms-and-conditions', 'legal.terms')->name('legal.terms');
Route::view('/privacy-policy', 'legal.privacy')->name('legal.privacy');
Route::view('/refund-policy', 'legal.refunds')->name('legal.refunds');
Route::post('/locale', [LocaleController::class, 'update'])->name('locale.update');
Route::post('/telegram/webhook', TelegramWebhookController::class)->name('telegram.webhook');
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart/items', [CartController::class, 'store'])->name('cart.items.store');
Route::patch('/cart/items/{variant}', [CartController::class, 'update'])->name('cart.items.update');
Route::patch('/cart/items/{variant}/details', [CartController::class, 'updateDetails'])->name('cart.items.details.update');
Route::delete('/cart/items/{variant}/units/{unitIndex}', [CartController::class, 'destroyUnit'])->whereNumber('unitIndex')->name('cart.items.units.destroy');
Route::post('/cart/items/selected/destroy', [CartController::class, 'destroySelected'])->name('cart.items.selected.destroy');
Route::delete('/cart/items/{variantId}', [CartController::class, 'destroy'])->whereNumber('variantId')->name('cart.items.destroy');
Route::post('/cart/checkout', [CheckoutController::class, 'fromCart'])->name('cart.checkout');
Route::post('/checkout/direct', [CheckoutController::class, 'direct'])->name('checkout.direct');
Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
Route::post('/checkout/coupon', [CheckoutController::class, 'applyCoupon'])
    ->middleware('throttle:10,1')
    ->name('checkout.coupon.store');
Route::delete('/checkout/coupon', [CheckoutController::class, 'removeCoupon'])->name('checkout.coupon.destroy');
Route::post('/checkout', [CheckoutController::class, 'store'])
    ->middleware('throttle:checkout')
    ->name('checkout.store');
Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
Route::post('/orders/{order}/payment-proof', [OrderController::class, 'submitPaymentProof'])
    ->middleware('throttle:10,1')
    ->name('orders.payment-proof');
Route::get('/orders/{order}/messages', [OrderMessageController::class, 'poll'])
    ->middleware('throttle:60,1')
    ->name('orders.messages.poll');
Route::post('/orders/{order}/messages', [OrderMessageController::class, 'store'])
    ->middleware('throttle:30,1')
    ->name('orders.messages.store');
Route::patch('/orders/{order}/messages/{message}', [OrderMessageController::class, 'update'])
    ->scopeBindings()
    ->middleware('throttle:30,1')
    ->name('orders.messages.update');
Route::delete('/orders/{order}/messages/{message}', [OrderMessageController::class, 'destroy'])
    ->scopeBindings()
    ->middleware('throttle:30,1')
    ->name('orders.messages.destroy');
Route::get('/order-tracking', [OrderTrackingController::class, 'index'])->name('orders.lookup');
Route::post('/order-tracking', [OrderTrackingController::class, 'lookup'])->middleware('throttle:5,1')->name('orders.lookup.submit');
Route::post('/orders/{order}/complete', [OrderTrackingController::class, 'complete'])->name('orders.complete');
Route::post('/orders/{order}/reviews', [OrderTrackingController::class, 'storeReviews'])->name('orders.reviews.batch');
Route::post('/orders/{order}/products/{product}/reviews', [OrderTrackingController::class, 'storeReview'])->name('orders.reviews.store');

Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
Route::get('/login/verify', [AuthenticatedSessionController::class, 'verificationChallenge'])->name('login.verify');
Route::post('/login/verify', [AuthenticatedSessionController::class, 'verify'])->middleware('throttle:10,1')->name('login.verify.submit');
Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
Route::post('/register', [RegisteredUserController::class, 'store'])->middleware('throttle:5,1')->name('register.store');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::get('/settings', [ProfileController::class, 'settings'])->name('profile.settings');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/orders', [OrderController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('orders.store');
    Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
    Route::post('/products/{product}/reviews', [ProductReviewController::class, 'store'])->name('products.reviews.store');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::patch('store-status', [StoreStatusController::class, 'update'])->name('store-status.update');
    Route::get('system-status', [SystemStatusController::class, 'index'])->name('system-status.index');
    Route::get('seo-settings', [SeoSettingsController::class, 'index'])->name('seo-settings.index');
    Route::put('seo-settings', [SeoSettingsController::class, 'update'])->name('seo-settings.update');
    Route::get('home-banners', [HomeBannerController::class, 'index'])->name('home-banners.index');
    Route::put('home-banners', [HomeBannerController::class, 'update'])->name('home-banners.update');
    Route::post('system-status/email-test', [SystemStatusController::class, 'sendTestEmail'])
        ->middleware('throttle:3,1')
        ->name('system-status.email-test');
    Route::post('system-status/telegram-webhook', [SystemStatusController::class, 'registerTelegramWebhook'])
        ->middleware('throttle:3,1')
        ->name('system-status.telegram-webhook');
    Route::post('system-status/telegram-test', [SystemStatusController::class, 'sendTelegramTest'])
        ->middleware('throttle:3,1')
        ->name('system-status.telegram-test');
    Route::post('system-status/process-queue', [SystemStatusController::class, 'processQueue'])
        ->middleware('throttle:2,1')
        ->name('system-status.process-queue');
    Route::get('', PerformanceController::class)->name('index');
    Route::get('performance', PerformanceController::class)->name('performance.index');
    Route::get('users', [UserController::class, 'index'])->name('users.index');
    Route::get('users/{user}', [UserController::class, 'show'])->name('users.show');
    Route::patch('users/{user}/username', [UserController::class, 'updateUsername'])->name('users.username.update');
    Route::patch('users/{user}/status', [UserController::class, 'updateStatus'])->name('users.status');
    Route::get('leaderboard', [LeaderboardController::class, 'index'])->name('leaderboard.index');
    Route::put('leaderboard/rewards', [LeaderboardController::class, 'storeReward'])->name('leaderboard.rewards.store');
    Route::delete('leaderboard/rewards/{reward}', [LeaderboardController::class, 'destroyReward'])->name('leaderboard.rewards.destroy');
    Route::post('leaderboard/rewards/generate-history', [LeaderboardController::class, 'generateHistory'])
        ->name('leaderboard.rewards.generate-history');
    Route::patch('leaderboard/history/{history}/status', [LeaderboardController::class, 'updateHistoryStatus'])
        ->name('leaderboard.history.status');
    Route::get('cashier', [CashierController::class, 'index'])->name('cashier.index');
    Route::post('cashier', [CashierController::class, 'store'])->name('cashier.store');
    Route::get('cashier/history', [CashierController::class, 'history'])->name('cashier.history');
    Route::patch('cashier/{order}/revenue', [CashierController::class, 'updateRevenue'])->name('cashier.revenue.update');
    Route::delete('cashier/{order}', [CashierController::class, 'destroy'])->name('cashier.destroy');
    Route::get('expenses', [ExpenseController::class, 'index'])->name('expenses.index');
    Route::post('expenses', [ExpenseController::class, 'store'])->name('expenses.store');
    Route::delete('expenses/{expense}', [ExpenseController::class, 'destroy'])->name('expenses.destroy');
    Route::patch('coupons/{coupon}/status', [CouponController::class, 'toggleStatus'])->name('coupons.status');
    Route::get('coupons/{coupon}/history', [CouponController::class, 'history'])->name('coupons.history');
    Route::resource('coupons', CouponController::class)->except(['show', 'destroy']);
    Route::post('blog-posts/article-images', [BlogPostController::class, 'storeArticleImage'])
        ->name('blog-posts.article-images.store');
    Route::resource('blog-posts', BlogPostController::class)->except(['show']);
    Route::resource('blog-categories', BlogCategoryController::class)->except(['show']);
    Route::resource('blog-sidebar-blocks', BlogSidebarBlockController::class)->except(['show']);
    Route::get('orders', [AdminOrderController::class, 'index'])->name('orders.index');
    Route::get('orders/queue', [AdminOrderController::class, 'queue'])->name('orders.queue');
    Route::get('orders/cancelled', [AdminOrderController::class, 'cancelled'])->name('orders.cancelled');
    Route::post('orders/bulk-status', [AdminOrderController::class, 'bulkUpdateStatus'])->name('orders.bulk-status');
    Route::get('orders/{order}/messages', [OrderMessageController::class, 'poll'])
        ->middleware('throttle:60,1')
        ->name('orders.messages.poll');
    Route::post('orders/{order}/messages', [OrderMessageController::class, 'store'])
        ->middleware('throttle:30,1')
        ->name('orders.messages.store');
    Route::patch('orders/{order}/messages/{message}', [OrderMessageController::class, 'update'])
        ->scopeBindings()
        ->middleware('throttle:30,1')
        ->name('orders.messages.update');
    Route::delete('orders/{order}/messages/{message}', [OrderMessageController::class, 'destroy'])
        ->scopeBindings()
        ->middleware('throttle:30,1')
        ->name('orders.messages.destroy');
    Route::get('orders/{order}', [AdminOrderController::class, 'show'])->name('orders.show');
    Route::patch('orders/{order}/status', [AdminOrderController::class, 'updateStatus'])->name('orders.status');
    Route::post('orders/{order}/fully-refunded', [AdminOrderController::class, 'markFullyRefunded'])
        ->name('orders.fully-refunded');
    Route::patch('orders/{order}/delivery-details', [AdminOrderController::class, 'updateDeliveryDetails'])
        ->name('orders.delivery-details');
    Route::get('orders/{order}/payment-proof', [AdminOrderController::class, 'paymentProof'])->name('orders.payment-proof');
    Route::get('reviews', [AdminProductReviewController::class, 'index'])->name('reviews.index');
    Route::get('rates', [ProductCurrencyRateController::class, 'index'])->name('rates.index');
    Route::patch('rates', [ProductCurrencyRateController::class, 'update'])->name('rates.update');
    Route::patch('reviews/{review}/reply', [AdminProductReviewController::class, 'reply'])->name('reviews.reply');
    Route::patch('reviews/{review}/visibility', [AdminProductReviewController::class, 'visibility'])->name('reviews.visibility');
    Route::delete('reviews/{review}', [AdminProductReviewController::class, 'destroy'])->name('reviews.destroy');
    Route::post('payment-settings/bulk', [PaymentSettingsController::class, 'bulk'])->name('payment-settings.bulk');
    Route::resource('payment-settings', PaymentSettingsController::class)->except(['show']);
    Route::resource('social-links', SocialLinkController::class)->except(['show']);
    Route::get('google-business-profile', [GoogleBusinessProfileController::class, 'index'])
        ->name('google-business-profile.index');
    Route::get('google-business-profile/authorize', [GoogleBusinessProfileController::class, 'authorize'])
        ->name('google-business-profile.authorize');
    Route::get('google-business-profile/callback', [GoogleBusinessProfileController::class, 'callback'])
        ->name('google-business-profile.callback');
    Route::put('google-business-profile/location', [GoogleBusinessProfileController::class, 'updateLocation'])
        ->name('google-business-profile.location.update');
    Route::delete('google-business-profile', [GoogleBusinessProfileController::class, 'disconnect'])
        ->name('google-business-profile.disconnect');
    Route::get('game-categories/{game_category}/item-categories', [GameCategoryController::class, 'itemCategories'])
        ->name('game-categories.item-categories');
    Route::post('game-categories/bulk', [GameCategoryController::class, 'bulk'])->name('game-categories.bulk');
    Route::delete('game-categories/{game_category}', [GameCategoryController::class, 'destroy'])->name('game-categories.destroy');
    Route::patch('game-categories/{game_category}/status', [GameCategoryController::class, 'toggleStatus'])
        ->name('game-categories.status');
    Route::resource('game-categories', GameCategoryController::class)->except(['destroy']);

    Route::post('item-categories/bulk', [ItemCategoryController::class, 'bulk'])->name('item-categories.bulk');
    Route::delete('item-categories/{item_category}', [ItemCategoryController::class, 'destroy'])->name('item-categories.destroy');
    Route::patch('item-categories/{item_category}/status', [ItemCategoryController::class, 'toggleStatus'])
        ->name('item-categories.status');
    Route::resource('item-categories', ItemCategoryController::class)->except(['destroy']);

    Route::post('products/bulk', [ProductController::class, 'bulk'])->name('products.bulk');
    Route::delete('products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');
    Route::patch('products/{product}/image', [ProductController::class, 'updateImage'])->name('products.image');
    Route::patch('products/{product}/status', [ProductController::class, 'toggleStatus'])
        ->name('products.status');
    Route::patch('products/{product}/variant-prices', [ProductController::class, 'updateVariantPrices'])
        ->name('products.variant-prices');
    Route::patch('products/{product}/variant-stock', [ProductController::class, 'updateVariantStock'])
        ->name('products.variant-stock');
    Route::resource('products', ProductController::class)->except(['destroy']);
});
