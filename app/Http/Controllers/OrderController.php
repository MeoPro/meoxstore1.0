<?php

namespace App\Http\Controllers;

use App\Actions\AuthorizeOrderAccess;
use App\Actions\CancelOrder;
use App\Actions\QueueBuyerOrderUpdate;
use App\Actions\SendOrderTelegramNotification;
use App\Enums\BuyerOrderUpdateType;
use App\Models\Order;
use App\Models\PaymentSetting;
use App\Models\Product;
use App\Models\ProductCurrencyRate;
use App\Models\ProductReview;
use App\Models\ProductVariant;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function __construct(
        private QueueBuyerOrderUpdate $queueBuyerOrderUpdate,
        private AuthorizeOrderAccess $authorizeOrderAccess,
        private SendOrderTelegramNotification $sendOrderTelegramNotification,
    ) {}

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $order = DB::transaction(function () use ($request, $validated): Order {
            $product = Product::query()
                ->whereKey($validated['product_id'])
                ->with('itemCategory:id,bobux_type,uses_robux')
                ->where('status', 'active')
                ->firstOrFail();
            $variant = ProductVariant::query()
                ->whereKey($validated['variant_id'])
                ->where('product_id', $product->id)
                ->where('status', 'active')
                ->lockForUpdate()
                ->firstOrFail();
            $quantity = (int) $validated['quantity'];

            if (
                $quantity < $variant->minimum_quantity
                || $quantity > $variant->maximum_quantity
                || $quantity > $variant->stock
            ) {
                throw ValidationException::withMessages([
                    'quantity' => 'Jumlah pembelian tidak sesuai stok atau batas varian.',
                ]);
            }

            $variant->decrement('stock', $quantity);
            $unitPrice = $product->priceInIdr((float) $variant->price, ProductCurrencyRate::current());
            $order = Order::query()->create([
                'user_id' => $request->user()->id,
                'status' => 'pending',
                'total' => $unitPrice * $quantity,
            ]);
            $order->items()->create([
                'product_id' => $product->id,
                'product_variant_id' => $variant->id,
                'product_name' => $product->name,
                'product_description' => $product->description,
                'variant_name' => $variant->name,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
            ]);

            return $order;
        });

        return redirect()
            ->route('orders.show', $order)
            ->with('success', __('store.order_created'));
    }

    public function cancel(
        Request $request,
        Order $order,
        CancelOrder $cancelOrder,
    ): RedirectResponse {
        $userId = $request->user()->id;
        abort_unless($order->user_id === $userId, 404);

        DB::transaction(function () use ($order, $userId, $cancelOrder): void {
            $lockedOrder = Order::query()
                ->with('items')
                ->lockForUpdate()
                ->findOrFail($order->id);

            abort_unless($lockedOrder->user_id === $userId, 404);

            if ($lockedOrder->status !== 'pending') {
                throw ValidationException::withMessages([
                    'order' => __('store.order_cancel_not_allowed'),
                ]);
            }

            $cancelOrder->handle($lockedOrder);
        });

        return redirect()
            ->route('profile.edit')
            ->with('success', __('store.order_cancelled'));
    }

    public function show(
        Request $request,
        Order $order,
    ): View|RedirectResponse {
        if (
            $order->user_id === null
            && ! isset($request->session()->get('verified_orders', [])[$order->id])
        ) {
            return redirect()->route('orders.lookup', [
                'order_number' => $order->publicNumber(),
            ]);
        }

        $this->authorizeOrderAccess->handle($request, $order);
        $paymentDetails = $order->payment_details ?? [];

        if ($paymentDetails === []) {
            $legacyPaymentSetting = PaymentSetting::query()
                ->where('is_active', true)
                ->where(function ($query): void {
                    $query->where(function ($accountQuery): void {
                        $accountQuery->whereNotNull('bank_name')->whereNotNull('account_number');
                    })->orWhereNotNull('qr_code_path');
                })
                ->first();
            $paymentDetails = $legacyPaymentSetting?->only([
                'type',
                'currency',
                'name',
                'bank_name',
                'account_name',
                'account_number',
                'qr_code_path',
                'instructions',
            ]);
        }

        $order->load(['items.product', 'messages']);
        $products = $order->items->pluck('product')->filter()->unique('id')->values();

        return view('orders.show', [
            'order' => $order,
            'paymentDetails' => $paymentDetails,
            'reviewedProducts' => ProductReview::query()
                ->where('order_id', $order->id)
                ->get()
                ->keyBy('product_id'),
            'reviewableProducts' => $products,
        ]);
    }

    public function submitPaymentProof(Request $request, Order $order, CancelOrder $cancelOrder): RedirectResponse
    {
        $this->authorizeOrderAccess->handle($request, $order);

        if ($order->status === 'payment_submitted') {
            return redirect()
                ->route('orders.show', $order)
                ->with('success', __('store.payment_proof_submitted'));
        }

        if (
            $order->payment_details === null
            && ! PaymentSetting::query()
                ->where('is_active', true)
                ->where(function ($query): void {
                    $query->where(function ($accountQuery): void {
                        $accountQuery->whereNotNull('bank_name')->whereNotNull('account_number');
                    })->orWhereNotNull('qr_code_path');
                })
                ->exists()
        ) {
            throw ValidationException::withMessages([
                'payment_proof' => __('store.payment_not_configured'),
            ]);
        }

        if ($order->status !== 'pending') {
            throw ValidationException::withMessages([
                'payment_proof' => __('store.payment_proof_not_allowed'),
            ]);
        }

        $validated = $request->validate([
            'payment_proof' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
        ]);

        $path = $validated['payment_proof']->store('payment-proofs', 'local');
        if ($path === false) {
            throw new \RuntimeException('Unable to store the uploaded payment proof.');
        }

        $orderExpired = false;
        try {
            $orderExpired = DB::transaction(function () use ($order, $path, $cancelOrder): bool {
                $lockedOrder = Order::query()
                    ->with('items')
                    ->lockForUpdate()
                    ->findOrFail($order->id);
                if ($lockedOrder->status !== 'pending') {
                    throw ValidationException::withMessages([
                        'payment_proof' => __('store.payment_proof_not_allowed'),
                    ]);
                }

                if ($lockedOrder->paymentDeadline()->lte(now())) {
                    $cancelOrder->handle($lockedOrder);

                    return true;
                }

                $lockedOrder->update([
                    'payment_proof_path' => $path,
                    'status' => 'payment_submitted',
                ]);

                return false;
            });
        } catch (ModelNotFoundException|ValidationException $exception) {
            Storage::disk('local')->delete($path);

            throw $exception;
        }

        if ($orderExpired) {
            Storage::disk('local')->delete($path);

            throw ValidationException::withMessages([
                'payment_proof' => __('store.payment_countdown_expired'),
            ]);
        }

        $order->refresh();
        $this->sendOrderTelegramNotification->notifyPaymentProofSubmitted($order);
        $this->queueBuyerOrderUpdate->handle($order, BuyerOrderUpdateType::PaymentSubmitted);

        return redirect()->route('orders.show', $order)->with('success', __('store.payment_proof_submitted'));
    }
}
