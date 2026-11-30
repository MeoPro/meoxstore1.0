<?php

namespace App\Http\Controllers;

use App\Models\ProductCurrencyRate;
use App\Models\ProductVariant;
use App\Services\CartUnits;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class CartController extends Controller
{
    public function __construct(private readonly CartUnits $cartUnits) {}

    public function index(Request $request): View
    {
        $cart = $request->session()->get('cart', []);
        $cartDetails = $request->session()->get('cart_details', []);
        $variants = ProductVariant::query()
            ->with([
                'product' => fn ($query) => $query
                    ->select('id', 'name', 'image', 'status', 'game_category_id', 'item_category_id', 'purchase_fields')
                    ->withCount('variants'),
                'product.gameCategory:id,name',
                'product.itemCategory:id,bobux_type,uses_robux',
            ])
            ->whereIn('id', array_keys($cart))
            ->get()
            ->keyBy('id');

        $cartChanged = false;
        foreach ($cart as $variantId => $quantity) {
            $variant = $variants->get($variantId);
            if ($variant === null) {
                continue;
            }

            $quantity = max(0, (int) $quantity);
            $availableQuantity = min($quantity, (int) $variant->stock);
            if ($availableQuantity === $quantity) {
                continue;
            }

            $cart[$variantId] = $availableQuantity;
            $cartChanged = true;

            if ($availableQuantity > 0) {
                $units = $this->cartUnits->decryptDetails(
                    $cartDetails[$variantId] ?? null,
                    $quantity,
                );
                $cartDetails[$variantId] = $this->cartUnits->encryptDetails(
                    array_slice($units, 0, $availableQuantity),
                );
            }
        }

        if ($cartChanged) {
            $request->session()->put('cart', $cart);
            $request->session()->put('cart_details', $cartDetails);
        }

        $cartCurrencies = $request->session()->get('cart_currencies', []);
        $firstCartVariantId = array_key_first($cart);
        $currency = $this->currency($request->query('currency', $request->session()->get(
            'cart_currency',
            $firstCartVariantId === null ? 'idr' : ($cartCurrencies[$firstCartVariantId] ?? 'idr'),
        )));
        if ($request->query('currency') !== null) {
            $request->session()->put('cart_currency', $currency);
        }

        $currencyRates = ProductCurrencyRate::current();
        $items = collect($cart)->flatMap(function (int $quantity, string $variantId) use ($variants, $cartDetails, $currency, $currencyRates): array {
            $quantity = max(0, $quantity);
            $variant = $variants->get($variantId);
            $isRobuxUnavailable = $variant !== null
                && $variant->product->usesRobuxPricing()
                && ! $currencyRates->bobuxTransactionsEnabled($variant->product->bobuxType());
            $canChangeQuantity = $variant !== null
                && $variant->status === 'active'
                && $variant->product->status === 'active'
                && $variant->stock > 0
                && ! $isRobuxUnavailable;
            $maximumQuantity = $variant === null
                ? 0
                : min((int) $variant->maximum_quantity, (int) $variant->stock);
            $isAvailable = $canChangeQuantity
                && $quantity > 0
                && $quantity >= $variant->minimum_quantity
                && $quantity <= $maximumQuantity;
            $purchaseFields = $variant?->product->purchaseFields() ?? [];
            $unitDetails = $this->cartUnits->decryptDetails(
                $cartDetails[$variantId] ?? null,
                max(1, $quantity),
            );
            $displayUnits = $variant === null
                ? array_slice($unitDetails, 0, 1)
                : ($quantity > 0 ? $unitDetails : array_slice($unitDetails, 0, 1));
            $unitPrice = $variant === null
                ? 0
                : $variant->product->priceInIdr((float) $variant->price, $currencyRates);
            [$displayUnitPrice, $currencySymbol] = $this->convertPrice($unitPrice, $currency, $currencyRates);
            $items = [];

            foreach ($this->cartUnits->groupedDetails($displayUnits) as $group) {
                $unitIndexes = $quantity > 0 ? $group['indexes'] : [];
                $groupQuantity = $variant === null
                    ? $quantity
                    : count($unitIndexes);
                $unitIndex = $group['indexes'][0] ?? 0;
                $displaySubtotal = $groupQuantity > 0 ? $displayUnitPrice * $groupQuantity : 0;
                $items[] = [
                    'variant' => $variant,
                    'variantId' => (int) $variantId,
                    'unitIndex' => $unitIndex,
                    'unitIndexes' => $unitIndexes,
                    'quantity' => $variant === null ? 1 : $groupQuantity,
                    'groupQuantity' => $groupQuantity,
                    'variantQuantity' => $quantity,
                    'available' => $isAvailable,
                    'canChangeQuantity' => $canChangeQuantity,
                    'canDecreaseQuantity' => $canChangeQuantity && $quantity > $variant->minimum_quantity,
                    'canIncreaseQuantity' => $canChangeQuantity && $quantity < $maximumQuantity,
                    'maximumQuantity' => $maximumQuantity,
                    'robuxUnavailable' => $isRobuxUnavailable,
                    'displayUnitPrice' => $displayUnitPrice,
                    'displaySubtotal' => $displaySubtotal,
                    'details' => $group['details'],
                    'purchaseFields' => $purchaseFields,
                    'currency' => $currency,
                    'currencySymbol' => $currencySymbol,
                ];
            }

            return $items;
        })->values();
        $currencySymbol = $this->currencySymbol($currency);

        return view('cart.index', [
            'items' => $items,
            'total' => $items->sum('displaySubtotal'),
            'currency' => $currency,
            'currencySymbol' => $currencySymbol,
            'hasUnavailableItems' => $items->contains(fn (array $item): bool => ! $item['available']),
        ]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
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
        $cart = $request->session()->get('cart', []);
        $existingQuantity = (int) ($cart[$variant->id] ?? 0);
        $quantity = $existingQuantity + (int) $validated['quantity'];

        $this->validateQuantity($variant, $quantity);

        $customerDetails = [];
        if ($purchaseFields !== []) {
            $customerDetails['purchase_details'] = $validated['purchase_details'];
        }
        if (filled($validated['seller_note'] ?? null)) {
            $customerDetails['seller_note'] = $validated['seller_note'];
        }

        $cart[$variant->id] = $quantity;
        $request->session()->put('cart', $cart);
        $cartDetails = $request->session()->get('cart_details', []);
        $units = $this->cartUnits->decryptDetails(
            $cartDetails[$variant->id] ?? null,
            $existingQuantity,
        );
        $units = array_merge(
            $units,
            array_fill(0, (int) $validated['quantity'], $customerDetails),
        );
        $cartDetails[$variant->id] = $this->cartUnits->encryptDetails($units);
        $request->session()->put('cart_details', $cartDetails);
        $cartCurrencies = $request->session()->get('cart_currencies', []);
        $cartCurrencies[$variant->id] = $validated['currency'] ?? 'idr';
        $request->session()->put('cart_currencies', $cartCurrencies);
        $request->session()->put('cart_currency', $validated['currency'] ?? 'idr');

        if ($request->expectsJson()) {
            return response()->json([
                'message' => __('store.cart_added'),
                'cart_count' => array_sum($cart),
            ], 201);
        }

        return redirect()->route('cart.index')->with('success', __('store.cart_added'));
    }

    public function update(Request $request, ProductVariant $variant): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', $request->exists('unit_index') ? 'min:0' : 'min:1'],
            'unit_index' => ['sometimes', 'required', 'integer', 'min:0'],
        ]);

        $cart = $request->session()->get('cart', []);
        abort_unless(array_key_exists($variant->id, $cart), 404);
        $currentQuantity = (int) $cart[$variant->id];
        $cartDetails = $request->session()->get('cart_details', []);
        $units = $this->cartUnits->decryptDetails(
            $cartDetails[$variant->id] ?? null,
            $currentQuantity,
        );

        if (array_key_exists('unit_index', $validated)) {
            $unitIndex = (int) $validated['unit_index'];
            $targetGroupQuantity = (int) $validated['quantity'];
            if ($currentQuantity === 0 && $unitIndex === 0 && $targetGroupQuantity > 0) {
                $quantity = $targetGroupQuantity;
                $this->validateQuantity($variant, $quantity);
                $units = array_fill(0, $quantity, []);
            } elseif ($unitIndex >= $currentQuantity) {
                abort(404);
            } else {
                $groupIndexes = $this->cartUnits->groupIndexes($units, $unitIndex);
                $currentGroupQuantity = count($groupIndexes);
                $quantity = $currentQuantity + $targetGroupQuantity - $currentGroupQuantity;
                $this->validateQuantity($variant, $quantity);

                if ($targetGroupQuantity < $currentGroupQuantity) {
                    $indexesToRemove = array_slice(
                        array_reverse($groupIndexes),
                        0,
                        $currentGroupQuantity - $targetGroupQuantity,
                    );
                    foreach ($indexesToRemove as $indexToRemove) {
                        array_splice($units, $indexToRemove, 1);
                    }
                } elseif ($targetGroupQuantity > $currentGroupQuantity) {
                    $units = array_merge(
                        $units,
                        array_fill(0, $targetGroupQuantity - $currentGroupQuantity, $units[$unitIndex]),
                    );
                }
            }
        } else {
            $quantity = (int) $validated['quantity'];
            $this->validateQuantity($variant, $quantity);
            $units = array_slice($units, 0, $quantity);
            while (count($units) < $quantity) {
                $units[] = [];
            }
        }

        $cart[$variant->id] = $quantity;
        $request->session()->put('cart', $cart);
        $cartDetails[$variant->id] = $this->cartUnits->encryptDetails($units);
        $request->session()->put('cart_details', $cartDetails);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => __('store.cart_updated'),
                'quantity' => $cart[$variant->id],
            ]);
        }

        return redirect()->route('cart.index')->with('success', __('store.cart_updated'));
    }

    public function updateDetails(Request $request, ProductVariant $variant): RedirectResponse
    {
        $cart = $request->session()->get('cart', []);
        abort_unless(array_key_exists($variant->id, $cart) && (int) $cart[$variant->id] > 0, 404);

        $variant->load('product.gameCategory');
        $quantity = (int) $cart[$variant->id];
        $validatedUnit = $request->validate([
            'unit_index' => ['sometimes', 'required', 'integer', 'min:0'],
        ]);
        $unitIndex = (int) ($validatedUnit['unit_index'] ?? 0);
        if ($unitIndex >= $quantity) {
            abort(404);
        }

        $cartDetails = $request->session()->get('cart_details', []);
        $units = $this->cartUnits->decryptDetails($cartDetails[$variant->id] ?? null, $quantity);
        $existingDetails = $units[$unitIndex];
        $cartCurrencies = $request->session()->get('cart_currencies', []);
        if (! isset($cartCurrencies[$variant->id]) && isset($existingDetails['currency'])) {
            $cartCurrencies[$variant->id] = $existingDetails['currency'];
        }
        $purchaseFields = $variant->product->purchaseFields();
        $existingPurchaseDetails = $existingDetails['purchase_details']
            ?? Arr::only($existingDetails, array_column($purchaseFields, 'key'));
        $purchaseRules = $this->purchaseFieldRules($purchaseFields, $existingPurchaseDetails);
        foreach ($purchaseFields as $field) {
            if ($field['type'] === 'password' && filled($existingPurchaseDetails[$field['key']] ?? null)) {
                $purchaseRules['purchase_details.'.$field['key']][0] = 'nullable';
            }
        }

        $validated = $request->validate(array_merge($purchaseRules, [
            'unit_index' => ['sometimes', 'required', 'integer', 'min:0'],
            'seller_note' => ['nullable', 'string'],
        ]));

        $updatedDetails = [];
        if ($purchaseFields !== []) {
            $updatedPurchaseDetails = $existingPurchaseDetails;
            foreach ($purchaseFields as $field) {
                $fieldKey = $field['key'];
                if (filled($validated['purchase_details'][$fieldKey] ?? null)) {
                    $updatedPurchaseDetails[$fieldKey] = $validated['purchase_details'][$fieldKey];
                }
            }

            $updatedDetails['purchase_details'] = Arr::only(
                $updatedPurchaseDetails,
                array_column($purchaseFields, 'key'),
            );
        }
        $sellerNote = $validated['seller_note'] ?? null;
        if (filled($sellerNote)) {
            $updatedDetails['seller_note'] = $sellerNote;
        }

        foreach ($this->cartUnits->groupIndexes($units, $unitIndex) as $groupIndex) {
            $units[$groupIndex] = $updatedDetails;
        }
        $cartDetails[$variant->id] = $this->cartUnits->encryptDetails($units);
        $request->session()->put('cart_details', $cartDetails);
        if (isset($cartCurrencies[$variant->id])) {
            $request->session()->put('cart_currencies', $cartCurrencies);
        }

        return redirect()->route('cart.index')->with('success', __('store.cart_details_updated'));
    }

    public function destroy(Request $request, int $variantId): RedirectResponse
    {
        $cart = $request->session()->get('cart', []);
        $cartDetails = $request->session()->get('cart_details', []);
        $cartCurrencies = $request->session()->get('cart_currencies', []);
        $cartCurrency = $request->session()->get('cart_currency');
        unset($cart[$variantId], $cartDetails[$variantId], $cartCurrencies[$variantId]);
        $request->session()->put('cart', $cart);
        $request->session()->put('cart_details', $cartDetails);
        $request->session()->put('cart_currencies', $cartCurrencies);
        if ($cart === []) {
            $request->session()->forget('cart_currency');
        } elseif ($cartCurrency !== null) {
            $request->session()->put('cart_currency', $cartCurrency);
        }

        return redirect()->route('cart.index')->with('success', __('store.cart_removed'));
    }

    public function destroyUnit(Request $request, ProductVariant $variant, int $unitIndex): RedirectResponse
    {
        $cart = $request->session()->get('cart', []);
        abort_unless(array_key_exists($variant->id, $cart), 404);

        $quantity = (int) $cart[$variant->id];
        abort_unless($quantity > 0 && $unitIndex >= 0 && $unitIndex < $quantity, 404);

        $cartDetails = $request->session()->get('cart_details', []);
        $units = $this->cartUnits->decryptDetails($cartDetails[$variant->id] ?? null, $quantity);
        $groupIndexes = $this->cartUnits->groupIndexes($units, $unitIndex);
        foreach (array_reverse($groupIndexes) as $groupIndex) {
            array_splice($units, $groupIndex, 1);
        }
        $cartCurrencies = $request->session()->get('cart_currencies', []);
        if ($units === []) {
            unset($cart[$variant->id], $cartDetails[$variant->id], $cartCurrencies[$variant->id]);
        } else {
            $cart[$variant->id] = count($units);
            $cartDetails[$variant->id] = $this->cartUnits->encryptDetails($units);
        }

        $request->session()->put('cart', $cart);
        $request->session()->put('cart_details', $cartDetails);
        $request->session()->put('cart_currencies', $cartCurrencies);
        if ($cart === []) {
            $request->session()->forget('cart_currency');
        }

        return redirect()->route('cart.index')->with('success', __('store.cart_removed'));
    }

    public function destroySelected(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
        ]);

        $cart = $request->session()->get('cart', []);
        $cartDetails = $request->session()->get('cart_details', []);
        $cartCurrencies = $request->session()->get('cart_currencies', []);
        foreach ($validated['items'] as $variantId => $selection) {
            if (! array_key_exists($variantId, $cart)) {
                throw ValidationException::withMessages([
                    'items' => __('store.cart_item_unavailable'),
                ]);
            }

            $quantity = (int) $cart[$variantId];
            $units = $this->cartUnits->decryptDetails($cartDetails[$variantId] ?? null, $quantity);
            $selectedIndexes = $this->cartUnits->selectedIndexes($selection, $quantity, $units);
            foreach (array_reverse($selectedIndexes) as $unitIndex) {
                array_splice($units, $unitIndex, 1);
            }

            if ($units === []) {
                unset($cart[$variantId], $cartDetails[$variantId], $cartCurrencies[$variantId]);
            } else {
                $cart[$variantId] = count($units);
                $cartDetails[$variantId] = $this->cartUnits->encryptDetails($units);
            }
        }

        $request->session()->put('cart', $cart);
        $request->session()->put('cart_details', $cartDetails);
        $request->session()->put('cart_currencies', $cartCurrencies);
        if ($cart === []) {
            $request->session()->forget('cart_currency');
        }

        return redirect()->route('cart.index')->with('success', __('store.cart_removed'));
    }

    private function validateQuantity(ProductVariant $variant, int $quantity): void
    {
        if (
            $variant->status !== 'active'
            || $variant->product->status !== 'active'
            || $quantity < $variant->minimum_quantity
        ) {
            throw ValidationException::withMessages([
                'quantity' => __('store.cart_quantity_invalid'),
            ]);
        }

        if ($quantity > $variant->stock) {
            throw ValidationException::withMessages([
                'quantity' => __('store.stock_not_enough'),
            ]);
        }

        if ($quantity > $variant->maximum_quantity) {
            throw ValidationException::withMessages([
                'quantity' => __('store.cart_quantity_invalid'),
            ]);
        }
    }

    private function currency(string $currency): string
    {
        return in_array($currency, ['idr', 'myr', 'usd'], true) ? $currency : 'idr';
    }

    /**
     * @return array{float, string}
     */
    private function convertPrice(float $idrPrice, string $currency, ProductCurrencyRate $rates): array
    {
        return [$rates->convertIdrTo($idrPrice, $currency), $this->currencySymbol($currency)];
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

    /**
     * @param  array<int, array{key: string, label: string, type: string}>  $purchaseFields
     * @param  array<string, string>  $existingPurchaseDetails
     * @return array<string, array<int, string>>
     */
    private function purchaseFieldRules(array $purchaseFields, array $existingPurchaseDetails = []): array
    {
        if ($purchaseFields === []) {
            return ['purchase_details' => ['prohibited']];
        }

        $keys = array_column($purchaseFields, 'key');
        $rules = [
            'purchase_details' => ['required', 'array:'.implode(',', $keys)],
        ];

        foreach ($purchaseFields as $field) {
            $fieldRules = [
                $field['type'] === 'password' && filled($existingPurchaseDetails[$field['key']] ?? null)
                    ? 'nullable'
                    : 'required',
                'string',
                'max:255',
            ];

            if ($field['type'] === 'email') {
                $fieldRules[] = 'email';
            }

            $rules['purchase_details.'.$field['key']] = $fieldRules;
        }

        return $rules;
    }
}
