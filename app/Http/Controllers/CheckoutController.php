<?php

namespace App\Http\Controllers;

use App\Actions\CancelOrder;
use App\Actions\QueueBuyerOrderUpdate;
use App\Actions\SendOrderTelegramNotification;
use App\Enums\BuyerOrderUpdateType;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\PaymentSetting;
use App\Models\ProductCurrencyRate;
use App\Models\ProductVariant;
use App\Models\StoreSetting;
use App\Services\CartUnits;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function __construct(
        private QueueBuyerOrderUpdate $queueBuyerOrderUpdate,
        private SendOrderTelegramNotification $sendOrderTelegramNotification,
        private CancelOrder $cancelOrder,
        private CartUnits $cartUnits,
    ) {}

    public function fromCart(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'currency' => ['sometimes', 'string', Rule::in(['idr', 'myr', 'usd'])],
        ]);
        $cart = $request->session()->get('cart', []);
        $cartDetails = $request->session()->get('cart_details', []);
        $variants = ProductVariant::query()
            ->with(['product.gameCategory:id,name', 'product.itemCategory:id,bobux_type,uses_robux'])
            ->whereIn('id', array_map('intval', array_keys($validated['items'])))
            ->get()
            ->keyBy('id');
        $checkoutItems = [];
        $unitIndexes = [];

        foreach ($validated['items'] as $variantId => $selection) {
            $variantId = (int) $variantId;
            if (! array_key_exists($variantId, $cart)) {
                throw ValidationException::withMessages([
                    'items' => __('store.cart_item_unavailable'),
                ]);
            }

            $variant = $variants->get($variantId);
            if ($variant === null) {
                throw ValidationException::withMessages([
                    'items' => __('store.cart_item_unavailable'),
                ]);
            }

            $cartQuantity = (int) $cart[$variantId];
            $unitDetails = $this->cartUnits->decryptDetails(
                $cartDetails[$variantId] ?? null,
                $cartQuantity,
            );
            $selectedIndexes = $this->cartUnits->selectedIndexes($selection, $cartQuantity, $unitDetails);
            foreach ($selectedIndexes as $unitIndex) {
                foreach ($variant->product->purchaseFields() as $field) {
                    if (! filled($unitDetails[$unitIndex]['purchase_details'][$field['key']] ?? null)) {
                        throw ValidationException::withMessages([
                            'items' => __('store.cart_item_unavailable'),
                        ]);
                    }
                }
            }

            $checkoutItems[$variantId] = count($selectedIndexes);
            $unitIndexes[$variantId] = $selectedIndexes;
        }

        $currencyRates = ProductCurrencyRate::current();
        if ($this->containsDisabledBobuxProducts($checkoutItems, $currencyRates)) {
            throw ValidationException::withMessages([
                'items' => __('store.robux_transactions_disabled'),
            ]);
        }

        $cartCurrency = $this->currency($validated['currency'] ?? $request->session()->get('cart_currency', 'idr'));
        $request->session()->put('cart_currency', $cartCurrency);
        $checkoutCurrencies = collect($checkoutItems)->mapWithKeys(
            fn ($quantity, $variantId): array => [$variantId => $cartCurrency],
        );

        $request->session()->put('checkout', [
            'source' => 'cart',
            'items' => $checkoutItems,
            'unit_indexes' => $unitIndexes,
            'currencies' => $checkoutCurrencies->all(),
        ]);

        return redirect()->route('checkout.show');
    }

    public function direct(Request $request): RedirectResponse
    {
        $validatedVariant = $request->validate([
            'variant_id' => ['required', 'integer', 'exists:product_variants,id'],
        ]);
        $variant = ProductVariant::query()
            ->with(['product.gameCategory:id,name', 'product.itemCategory:id,bobux_type,uses_robux'])
            ->whereKey($validatedVariant['variant_id'])
            ->where('status', 'active')
            ->whereHas('product', fn ($query) => $query->where('status', 'active'))
            ->firstOrFail();
        $currencyRates = ProductCurrencyRate::current();
        if (
            $variant->product->usesRobuxPricing()
            && ! $currencyRates->bobuxTransactionsEnabled($variant->product->bobuxType())
        ) {
            throw ValidationException::withMessages([
                'variant_id' => __('store.robux_transactions_disabled'),
            ]);
        }

        $purchaseFields = $variant->product->purchaseFields();
        $validated = $request->validate(array_merge([
            'quantity' => ['required', 'integer', 'min:1'],
            'currency' => ['sometimes', 'string', Rule::in(['idr', 'myr', 'usd'])],
            'seller_note' => ['nullable', 'string'],
        ], $this->purchaseFieldRules($purchaseFields)));

        $quantity = (int) $validated['quantity'];
        $this->validateQuantity($variant, $quantity);

        $purchaseDetails = [];
        if ($purchaseFields !== []) {
            $purchaseDetails['purchase_details'] = $validated['purchase_details'];
        }
        if (filled($validated['seller_note'] ?? null)) {
            $purchaseDetails['seller_note'] = $validated['seller_note'];
        }

        $request->session()->put('checkout', [
            'source' => 'direct',
            'items' => [$variant->id => $quantity],
            'currencies' => [$variant->id => $validated['currency'] ?? 'idr'],
            'details' => [
                $variant->id => Crypt::encryptString(json_encode($purchaseDetails, JSON_THROW_ON_ERROR)),
            ],
        ]);

        return redirect()->route('checkout.show');
    }

    public function show(Request $request): View|RedirectResponse
    {
        $checkout = $request->session()->get('checkout');
        if (! is_array($checkout) || ($checkout['items'] ?? []) === []) {
            return redirect()->route('cart.index')->withErrors([
                'cart' => __('store.cart_empty'),
            ]);
        }

        $currencyRates = ProductCurrencyRate::current();
        if ($this->containsDisabledBobuxProducts($checkout['items'], $currencyRates)) {
            $request->session()->forget('checkout');

            return redirect()->route('cart.index')->withErrors([
                'cart' => __('store.robux_transactions_disabled'),
            ]);
        }

        $variants = ProductVariant::query()
            ->with('product:id,name,image,description,status,item_category_id')
            ->with('product.itemCategory:id,bobux_type,uses_robux')
            ->whereIn('id', array_keys($checkout['items']))
            ->orderBy('id')
            ->get()
            ->keyBy('id');

        if ($variants->count() !== count($checkout['items'])) {
            return redirect()->route('cart.index')->withErrors([
                'cart' => __('store.cart_item_unavailable'),
            ]);
        }

        foreach ($checkout['items'] as $variantId => $quantity) {
            $variant = $variants->get($variantId);

            if (
                $variant === null
                || $variant->status !== 'active'
                || $variant->product->status !== 'active'
                || $quantity < $variant->minimum_quantity
                || $quantity > $variant->maximum_quantity
                || $quantity > $variant->stock
            ) {
                $request->session()->forget('checkout');

                return redirect()->route('cart.index')->withErrors([
                    'cart' => __('store.cart_item_unavailable'),
                ]);
            }
        }

        $currencyRates = ProductCurrencyRate::current();
        $items = collect($checkout['items'])->map(function (int $quantity, int|string $variantId) use ($variants, $checkout, $currencyRates): array {
            $variant = $variants->get($variantId);
            $currency = $this->currency($checkout['currencies'][$variantId] ?? 'idr');
            $unitPriceInIdr = $variant->product->priceInIdr((float) $variant->price, $currencyRates);
            $idrSubtotal = $unitPriceInIdr * $quantity;
            $displayUnitPrice = $currencyRates->convertIdrTo($unitPriceInIdr, $currency);
            $displaySubtotal = $displayUnitPrice * $quantity;
            $tngSubtotal = $currencyRates->convertIdrTo($unitPriceInIdr, 'myr') * $quantity;

            return [
                'variant' => $variant,
                'quantity' => $quantity,
                'subtotal' => $idrSubtotal,
                'unitPriceInIdr' => $unitPriceInIdr,
                'displaySubtotal' => $displaySubtotal,
                'tngSubtotal' => $tngSubtotal,
                'currency' => $currency,
                'currencySymbol' => $this->currencySymbol($currency),
            ];
        });
        $totalCurrency = $this->checkoutCurrency($checkout);
        $idrTotal = $items->sum('subtotal');
        $displayTotal = $items->sum('displaySubtotal');
        $couponCode = $request->session()->get('checkout_coupon_code');
        $coupon = is_string($couponCode)
            ? Coupon::query()->where('code', $couponCode)->first()
            : null;
        $couponUnavailable = $couponCode !== null
            && (! is_string($couponCode) || $coupon === null || ! $coupon->isAvailable());
        $couponDiscountInIdr = $couponUnavailable || $coupon === null
            ? 0.0
            : $coupon->discountAmountFor($idrTotal);
        $couponDiscount = $currencyRates->convertIdrTo($couponDiscountInIdr, $totalCurrency);
        $displayTotal = max(0, $displayTotal - $couponDiscount);
        $totalCurrencySymbol = $this->currencySymbol($totalCurrency);
        $tngSubtotal = $items->sum('tngSubtotal');
        $tngCouponDiscount = $currencyRates->convertIdrTo($couponDiscountInIdr, 'myr');
        $tngPaymentAmount = max(0, $tngSubtotal - $tngCouponDiscount);

        $buyer = $request->user();
        $paymentSettings = PaymentSetting::query()
            ->where('is_active', true)
            ->where(function ($query) use ($totalCurrency): void {
                $query->where(function ($query) use ($totalCurrency): void {
                    $query->supportingCurrency($totalCurrency)
                        ->where(function ($query): void {
                            $query->whereNull('name')
                                ->orWhereRaw('UPPER(TRIM(name)) != ?', ['TNG']);
                        });
                })->orWhere(function ($query): void {
                    $query->whereRaw('UPPER(TRIM(name)) = ?', ['TNG'])
                        ->supportingCurrency('myr');
                });
            })
            ->where(function ($query): void {
                $query->whereNotNull('name')->orWhereNotNull('bank_name');
            })
            ->when($totalCurrency !== 'idr', fn ($query) => $query->where('type', '!=', 'qris'))
            ->orderBy('name')
            ->orderBy('id')
            ->get();
        $paymentMethods = $paymentSettings->map(function (PaymentSetting $paymentSetting) use ($totalCurrency, $displayTotal, $tngPaymentAmount): array {
            $paymentCurrency = $paymentSetting->isTng() ? 'myr' : $totalCurrency;

            return [
                'setting' => $paymentSetting,
                'currency' => $paymentCurrency,
                'amount' => $paymentSetting->isTng() ? $tngPaymentAmount : $displayTotal,
                'currencySymbol' => $this->currencySymbol($paymentCurrency),
            ];
        });

        return view('checkout.show', [
            'items' => $items,
            'total' => $displayTotal,
            'subtotal' => $items->sum('displaySubtotal'),
            'coupon' => $couponUnavailable ? null : $coupon,
            'couponCodeInput' => is_string($couponCode) ? $couponCode : '',
            'couponUnavailable' => $couponUnavailable,
            'couponDiscountInIdr' => $couponDiscountInIdr,
            'couponDiscount' => $couponDiscount,
            'tngSubtotal' => $tngSubtotal,
            'tngCouponDiscount' => $tngCouponDiscount,
            'tngPaymentAmount' => $tngPaymentAmount,
            'totalCurrencySymbol' => $totalCurrencySymbol,
            'totalCurrency' => $totalCurrency,
            'checkoutCurrency' => $totalCurrency,
            'customerEmail' => $buyer?->email ?? '',
            'customerPhone' => $buyer?->phone ?? '',
            'storeSetting' => StoreSetting::current(),
            'paymentMethods' => $paymentMethods,
            'qrisUnavailableForCurrency' => $totalCurrency !== 'idr'
                && PaymentSetting::query()
                    ->where('is_active', true)
                    ->where('type', 'qris')
                    ->exists(),
        ]);
    }

    public function applyCoupon(Request $request): RedirectResponse
    {
        $checkout = $request->session()->get('checkout');
        if (! is_array($checkout) || ($checkout['items'] ?? []) === []) {
            return redirect()->route('cart.index')->withErrors([
                'cart' => __('store.cart_empty'),
            ]);
        }

        $submittedCouponCode = $request->input('coupon_code');
        if (is_string($submittedCouponCode)) {
            $request->merge(['coupon_code' => trim($submittedCouponCode)]);
        }

        $validated = $request->validate([
            'coupon_code' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9_-]+$/'],
        ]);
        $couponCode = Str::upper(trim($validated['coupon_code']));
        $coupon = Coupon::query()->where('code', $couponCode)->first();

        if ($coupon === null || ! $coupon->isAvailable()) {
            throw ValidationException::withMessages([
                'coupon_code' => __('store.coupon_unavailable'),
            ]);
        }

        $request->session()->put('checkout_coupon_code', $coupon->code);

        return redirect()->route('checkout.show');
    }

    public function removeCoupon(Request $request): RedirectResponse
    {
        $request->session()->forget('checkout_coupon_code');

        return redirect()->route('checkout.show');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'payment_method_id' => ['nullable', 'integer', 'exists:payment_settings,id'],
            'customer_email' => ['required_without:customer_phone', 'nullable', 'string', 'email', 'max:255'],
            'customer_phone' => ['required_without:customer_email', 'nullable', 'string', 'regex:/^[+0-9][0-9\s().-]{6,39}$/'],
            'buyer_timezone' => ['nullable', 'string', 'timezone'],
        ], [
            'customer_email.required_without' => __('store.checkout_contact_required'),
            'customer_phone.regex' => __('store.checkout_phone_invalid'),
            'customer_phone.required_without' => __('store.checkout_contact_required'),
        ]);
        $customerEmail = $validated['customer_email'] ?? null;
        $customerPhone = $validated['customer_phone'] ?? null;
        $checkout = $request->session()->get('checkout');

        if (! is_array($checkout) || ($checkout['items'] ?? []) === []) {
            throw ValidationException::withMessages([
                'cart' => __('store.cart_empty'),
            ]);
        }

        $checkoutCurrency = $this->checkoutCurrency($checkout);
        $currencyRates = ProductCurrencyRate::current();
        $cartDetails = $request->session()->get('cart_details', []);
        $cart = $request->session()->get('cart', []);
        $couponCode = $request->session()->get('checkout_coupon_code');

        $order = DB::transaction(function () use ($request, $validated, $customerEmail, $customerPhone, $checkout, $cartDetails, $cart, $checkoutCurrency, $currencyRates, $couponCode): Order {
            $currencyRates = ProductCurrencyRate::query()
                ->whereKey($currencyRates->id)
                ->lockForUpdate()
                ->firstOrFail();
            $selectedPaymentSetting = PaymentSetting::query()
                ->whereKey($validated['payment_method_id'] ?? null)
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();
            $paymentCurrency = $selectedPaymentSetting?->isTng() ? 'myr' : $checkoutCurrency;
            $idrPerCurrencyUnit = match ($paymentCurrency) {
                'myr' => (float) $currencyRates->idr_per_myr,
                'usd' => (float) $currencyRates->idr_per_usd,
                default => 1.0,
            };

            $variants = ProductVariant::query()
                ->with(['product.itemCategory:id,bobux_type,uses_robux'])
                ->whereIn('id', array_keys($checkout['items']))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($variants->count() !== count($checkout['items'])) {
                throw ValidationException::withMessages([
                    'cart' => __('store.cart_item_unavailable'),
                ]);
            }

            $total = 0.0;
            $paymentAmount = 0.0;
            foreach ($checkout['items'] as $variantId => $quantity) {
                $variant = $variants->get($variantId);
                if (
                    $variant->status !== 'active'
                    || $variant->product->status !== 'active'
                    || ($variant->product->usesRobuxPricing()
                        && ! $currencyRates->bobuxTransactionsEnabled($variant->product->bobuxType()))
                    || $quantity < $variant->minimum_quantity
                    || $quantity > $variant->maximum_quantity
                    || $quantity > $variant->stock
                ) {
                    throw ValidationException::withMessages([
                        'cart' => __('store.cart_item_unavailable'),
                    ]);
                }

                if ($checkout['source'] === 'cart') {
                    $cartQuantity = (int) ($cart[$variantId] ?? 0);
                    $indexes = $checkout['unit_indexes'][$variantId] ?? range(0, $quantity - 1);
                    if (! is_array($indexes) || count($indexes) !== $quantity) {
                        throw ValidationException::withMessages([
                            'cart' => __('store.cart_item_unavailable'),
                        ]);
                    }

                    $unitDetails = $this->cartUnits->decryptDetails(
                        $cartDetails[$variantId] ?? null,
                        $cartQuantity,
                    );
                    foreach ($indexes as $unitIndex) {
                        if (! is_int($unitIndex) || $unitIndex < 0 || $unitIndex >= $cartQuantity) {
                            throw ValidationException::withMessages([
                                'cart' => __('store.cart_item_unavailable'),
                            ]);
                        }

                        foreach ($variant->product->purchaseFields() as $field) {
                            if (! filled($unitDetails[$unitIndex]['purchase_details'][$field['key']] ?? null)) {
                                throw ValidationException::withMessages([
                                    'cart' => __('store.cart_item_unavailable'),
                                ]);
                            }
                        }
                    }
                }

                $unitPriceInIdr = $variant->product->priceInIdr((float) $variant->price, $currencyRates);
                $total += $unitPriceInIdr * $quantity;
                $paymentAmount += $currencyRates->convertIdrTo($unitPriceInIdr, $paymentCurrency) * $quantity;
            }

            $coupon = null;
            $couponDiscountInIdr = 0.0;
            $couponDiscount = 0.0;
            if ($couponCode !== null) {
                if (! is_string($couponCode)) {
                    throw ValidationException::withMessages([
                        'coupon_code' => __('store.coupon_unavailable'),
                    ]);
                }

                $coupon = Coupon::query()
                    ->where('code', $couponCode)
                    ->lockForUpdate()
                    ->first();

                if ($coupon === null || ! $coupon->isAvailable()) {
                    throw ValidationException::withMessages([
                        'coupon_code' => __('store.coupon_unavailable'),
                    ]);
                }

                $couponDiscountInIdr = $coupon->discountAmountFor($total);
                $couponDiscount = $currencyRates->convertIdrTo($couponDiscountInIdr, $paymentCurrency);
                $total -= $couponDiscountInIdr;
                $paymentAmount = max(0, $paymentAmount - $couponDiscount);
            }

            $paymentSetting = null;
            if ($paymentAmount > 0) {
                $paymentSetting = $selectedPaymentSetting;
                if ($paymentSetting === null || ! $paymentSetting->supportsCurrency($paymentCurrency)) {
                    throw ValidationException::withMessages([
                        'payment_method_id' => __('store.payment_method_unavailable'),
                    ]);
                }

                if ($paymentSetting->type === 'qris' && $paymentCurrency !== 'idr') {
                    throw ValidationException::withMessages([
                        'payment_method_id' => __('store.checkout_idr_qris_warning'),
                    ]);
                }
            }

            $orderCurrency = $paymentSetting === null ? $checkoutCurrency : $paymentCurrency;
            if ($paymentSetting === null) {
                $idrPerCurrencyUnit = match ($orderCurrency) {
                    'myr' => (float) $currencyRates->idr_per_myr,
                    'usd' => (float) $currencyRates->idr_per_usd,
                    default => 1.0,
                };
            }
            $orderStatus = $paymentAmount > 0 ? 'pending' : 'payment_confirmed';
            $order = Order::query()->create([
                'user_id' => $request->user()?->id,
                'contact_email' => $customerEmail,
                'contact_phone' => $customerPhone,
                'status' => $orderStatus,
                'total' => round($total, 2),
                'coupon_id' => $coupon?->id,
                'coupon_code' => $coupon?->code,
                'coupon_discount_amount' => $couponDiscountInIdr,
                'coupon_usage_status' => $coupon === null
                    ? null
                    : ($orderStatus === 'payment_confirmed' ? 'redeemed' : 'reserved'),
                'payment_confirmed_at' => $orderStatus === 'payment_confirmed' ? now() : null,
                'payment_details' => [
                    'type' => $paymentSetting?->type ?? 'free',
                    'currency' => $orderCurrency,
                    'idr_per_unit' => $idrPerCurrencyUnit,
                    'payment_amount' => round($paymentAmount, 2),
                    'name' => $paymentSetting?->name ?? $paymentSetting?->bank_name ?? __('store.no_payment_required'),
                    'bank_name' => $paymentSetting?->bank_name,
                    'account_name' => $paymentSetting?->account_name,
                    'account_number' => $paymentSetting?->account_number,
                    'qr_code_path' => $paymentSetting?->qr_code_path,
                    'instructions' => $paymentSetting?->instructions,
                    'buyer_timezone' => $validated['buyer_timezone'] ?? config('app.timezone'),
                ],
            ]);

            if ($coupon !== null) {
                $coupon->increment($orderStatus === 'payment_confirmed' ? 'redeemed_uses' : 'reserved_uses');
            }

            foreach ($checkout['items'] as $variantId => $quantity) {
                $variant = $variants->get($variantId);
                $variant->decrement('stock', $quantity);

                if ($checkout['source'] === 'direct') {
                    $encryptedDetails = $checkout['details'][$variantId] ?? null;
                    $savedDetails = $encryptedDetails === null
                        ? []
                        : json_decode(Crypt::decryptString($encryptedDetails), true, 512, JSON_THROW_ON_ERROR);
                    $orderUnits = [[$quantity, $savedDetails]];
                } else {
                    $cartQuantity = (int) ($cart[$variantId] ?? 0);
                    $unitDetails = $this->cartUnits->decryptDetails(
                        $cartDetails[$variantId] ?? null,
                        $cartQuantity,
                    );
                    $selectedIndexes = $checkout['unit_indexes'][$variantId] ?? range(0, $quantity - 1);
                    $orderUnits = array_map(
                        fn (int $unitIndex): array => [1, $unitDetails[$unitIndex]],
                        $selectedIndexes,
                    );
                }

                foreach ($orderUnits as [$unitQuantity, $savedDetails]) {
                    $customerDetails = [
                        'contact_email' => $customerEmail,
                        'contact_phone' => $customerPhone,
                    ];

                    if (isset($savedDetails['purchase_details'])) {
                        $customerDetails['purchase_details'] = $savedDetails['purchase_details'];
                    }
                    if (isset($savedDetails['seller_note'])) {
                        $customerDetails['seller_note'] = $savedDetails['seller_note'];
                    }

                    $order->items()->create([
                        'product_id' => $variant->product_id,
                        'product_variant_id' => $variant->id,
                        'product_name' => $variant->product->name,
                        'product_description' => $variant->product->description,
                        'variant_name' => $variant->name,
                        'quantity' => $unitQuantity,
                        'unit_price' => $variant->product->priceInIdr((float) $variant->price, $currencyRates),
                        'robux_amount' => $variant->product->usesRobuxPricing()
                            ? (float) $variant->product->bobuxAmount(
                                (float) $variant->price,
                                $variant->bobux_amount === null ? null : (float) $variant->bobux_amount,
                            ) * $unitQuantity
                            : null,
                        'customer_details' => $customerDetails,
                        'customer_password_field_keys' => $variant->product->passwordPurchaseFieldKeys(),
                    ]);
                }
            }

            return $order;
        });

        $this->sendOrderTelegramNotification->notifyOrderCreated($order);

        if ($checkout['source'] === 'cart') {
            $cart = $request->session()->get('cart', []);
            $cartDetails = $request->session()->get('cart_details', []);
            $cartCurrencies = $request->session()->get('cart_currencies', []);
            foreach ($checkout['items'] as $variantId => $quantity) {
                $cartQuantity = (int) ($cart[$variantId] ?? 0);
                $unitIndexes = $checkout['unit_indexes'][$variantId] ?? range(0, $quantity - 1);
                $units = $this->cartUnits->decryptDetails(
                    $cartDetails[$variantId] ?? null,
                    $cartQuantity,
                );
                foreach (array_reverse($unitIndexes) as $unitIndex) {
                    array_splice($units, $unitIndex, 1);
                }

                if ($units === []) {
                    unset($cart[$variantId], $cartDetails[$variantId], $cartCurrencies[$variantId]);
                } else {
                    $cart[$variantId] = count($units);
                    $cartDetails[$variantId] = $this->cartUnits->encryptDetails($units);
                }
            }
            if ($cart === []) {
                $request->session()->forget(['cart', 'cart_details', 'cart_currencies', 'cart_currency']);
            } else {
                $request->session()->put('cart', $cart);
                $request->session()->put('cart_details', $cartDetails);
                $request->session()->put('cart_currencies', $cartCurrencies);
            }
        }

        $request->session()->forget(['checkout', 'checkout_coupon_code']);

        $this->queueBuyerOrderUpdate->handle(
            $order,
            $order->status === 'payment_confirmed'
                ? BuyerOrderUpdateType::PaymentConfirmed
                : BuyerOrderUpdateType::PaymentRequired,
        );

        if ($order->user_id === null) {
            $verifiedOrders = $request->session()->get('verified_orders', []);
            $verifiedOrders[$order->id] = true;
            $request->session()->put('verified_orders', $verifiedOrders);
        }

        return redirect()->route('orders.show', $order)->with('success', __('store.order_created'));
    }

    /**
     * @param  array<int, array{key: string, label: string, type: string}>  $purchaseFields
     * @return array<string, array<int, string>>
     */
    private function purchaseFieldRules(array $purchaseFields): array
    {
        if ($purchaseFields === []) {
            return ['purchase_details' => ['prohibited']];
        }

        $keys = array_column($purchaseFields, 'key');
        $rules = [
            'purchase_details' => ['required', 'array:'.implode(',', $keys)],
        ];

        foreach ($purchaseFields as $field) {
            $fieldRules = ['required', 'string', 'max:255'];
            if ($field['type'] === 'email') {
                $fieldRules[] = 'email';
            }
            $rules['purchase_details.'.$field['key']] = $fieldRules;
        }

        return $rules;
    }

    private function validateQuantity(ProductVariant $variant, int $quantity): void
    {
        if ($quantity < $variant->minimum_quantity || $quantity > $variant->maximum_quantity) {
            throw ValidationException::withMessages([
                'quantity' => __('store.cart_quantity_invalid'),
            ]);
        }

        if ($quantity > $variant->stock) {
            throw ValidationException::withMessages([
                'quantity' => __('store.stock_not_enough'),
            ]);
        }
    }

    private function currency(string $currency): string
    {
        return in_array($currency, ['idr', 'myr', 'usd'], true) ? $currency : 'idr';
    }

    private function currencySymbol(string $currency): string
    {
        return match ($currency) {
            'idr' => 'Rp',
            'myr' => 'RM',
            'usd' => '$',
            default => throw new InvalidArgumentException('Unsupported currency: '.$currency),
        };
    }

    private function checkoutCurrency(array $checkout): string
    {
        $currencies = collect($checkout['items'] ?? [])
            ->map(fn ($quantity, $variantId): string => $this->currency($checkout['currencies'][$variantId] ?? 'idr'))
            ->unique();

        if ($currencies->count() !== 1) {
            throw ValidationException::withMessages([
                'items' => __('store.checkout_currency_mismatch'),
            ]);
        }

        return $currencies->sole();
    }

    /**
     * @param  array<int|string, int>  $items
     */
    private function containsDisabledBobuxProducts(array $items, ProductCurrencyRate $currencyRates): bool
    {
        return ProductVariant::query()
            ->with('product.itemCategory:id,bobux_type,uses_robux')
            ->whereIn('id', array_keys($items))
            ->get()
            ->contains(fn (ProductVariant $variant): bool => $variant->product->usesRobuxPricing()
                && ! $currencyRates->bobuxTransactionsEnabled($variant->product->bobuxType()));
    }
}
