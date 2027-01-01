<?php

namespace App\Http\Controllers\Admin;

use App\Actions\CancelOrder;
use App\Actions\QueueBuyerOrderUpdate;
use App\Actions\UpdateCouponOrderUsage;
use App\Enums\BuyerOrderUpdateType;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderController extends Controller
{
    private const QUEUE_STATUSES = ['pending'];

    private const STATUS_TRANSITIONS = [
        'pending' => ['cancelled'],
        'payment_submitted' => ['payment_confirmed', 'cancelled'],
        'payment_confirmed' => ['completed', 'cancelled'],
    ];

    private const ACCOUNT_SECURITY_NOTE_LINES = [
        'Cara Amankan akun :',
        '- Tautkan Email + Verify Email',
        '- Ganti Password',
        '- Aktifkan 2 Step Verifikasi (Email / Authenticator)',
        '- Hubungkan passkey (scan jari / muka)',
        '- Tautkan link parent (jika umur -13)',
        '',
        '⚠️AKUN HILANG ATAU MASALAH APAPUN TIDAK ADA GARANSI',
    ];

    public function __construct(
        private QueueBuyerOrderUpdate $queueBuyerOrderUpdate,
        private CancelOrder $cancelOrder,
        private UpdateCouponOrderUsage $updateCouponOrderUsage,
    ) {}

    public function index(): View
    {
        return $this->orderList('history');
    }

    public function queue(): View
    {
        return $this->orderList('queue');
    }

    public function cancelled(): View
    {
        return $this->orderList('cancelled');
    }

    private function orderList(string $list): View
    {
        $statuses = match ($list) {
            'queue' => self::QUEUE_STATUSES,
            'cancelled' => ['cancelled'],
            default => ['payment_submitted', 'payment_confirmed', 'completed'],
        };
        $title = match ($list) {
            'queue' => 'In Queue Orders',
            'cancelled' => 'Cancelled Orders',
            default => 'Orders',
        };
        $description = match ($list) {
            'queue' => 'Review payments and orders that still need attention.',
            'cancelled' => 'Review storefront orders that were cancelled.',
            default => 'Review submitted payments, paid orders, and completed storefront orders.',
        };

        $orders = Order::query()
            ->where('source', 'storefront')
            ->whereIn('status', $statuses)
            ->with('user:id,name,email')
            ->withCount('items')
            ->latest()
            ->paginate(20);

        return view('admin.orders.index', [
            'orders' => $orders,
            'statusTransitions' => self::STATUS_TRANSITIONS,
            'ordersList' => $list,
            'ordersTitle' => $title,
            'ordersDescription' => $description,
            'showBulkActions' => $list === 'queue',
        ]);
    }

    public function show(Order $order): View
    {
        $proofMimeType = null;
        if (
            $order->payment_proof_path !== null
            && Storage::disk('local')->exists($order->payment_proof_path)
        ) {
            $proofMimeType = Storage::disk('local')->mimeType($order->payment_proof_path);
        }

        $order->load(['user:id,name,email,username', 'items.product.gameCategory', 'messages']);
        $customerDetailsByItemId = [];
        $unavailableCustomerDetailsItemIds = [];

        foreach ($order->items as $item) {
            try {
                $customerDetailsByItemId[$item->id] = $item->customer_details ?? [];
            } catch (DecryptException $exception) {
                Log::warning('Stored buyer details could not be decrypted for an order item.', [
                    'order_id' => $order->id,
                    'order_item_id' => $item->id,
                    'exception' => $exception,
                ]);
                $customerDetailsByItemId[$item->id] = [];
                $unavailableCustomerDetailsItemIds[] = $item->id;
            }
        }

        return view('admin.orders.show', [
            'order' => $order,
            'customerDetailsByItemId' => $customerDetailsByItemId,
            'unavailableCustomerDetailsItemIds' => $unavailableCustomerDetailsItemIds,
            'proofMimeType' => $proofMimeType,
            'ordersBackRoute' => match ($order->status) {
                'pending' => 'admin.orders.queue',
                'payment_submitted' => 'admin.orders.index',
                'payment_confirmed' => 'admin.orders.index',
                'cancelled' => 'admin.orders.cancelled',
                default => 'admin.orders.index',
            },
        ]);
    }

    public function paymentProof(Order $order): StreamedResponse
    {
        abort_unless(
            $order->payment_proof_path !== null
            && Storage::disk('local')->exists($order->payment_proof_path),
            404,
        );

        return Storage::disk('local')->response(
            $order->payment_proof_path,
            null,
            ['X-Content-Type-Options' => 'nosniff'],
            'inline',
        );
    }

    public function updateDeliveryDetails(Request $request, Order $order): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'delivery_details' => ['nullable', 'array', 'max:20'],
            'delivery_details.*' => ['required', 'array:label,value'],
            'delivery_details.*.label' => ['required', 'string', 'max:100'],
            'delivery_details.*.value' => ['required', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($order, $validated): void {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (! in_array($lockedOrder->status, ['payment_confirmed', 'completed'], true)) {
                abort(422, __('store.delivery_details_not_available'));
            }

            $deliveryDetails = array_values($validated['delivery_details'] ?? []);
            $lockedOrder->update([
                'delivery_details' => $deliveryDetails === [] ? null : $deliveryDetails,
            ]);
        });

        if ($request->expectsJson()) {
            return response()->json([
                'message' => __('store.delivery_details_saved'),
            ]);
        }

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('success', __('store.delivery_details_saved'));
    }

    public function updateStatus(
        Request $request,
        Order $order,
    ): RedirectResponse {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['payment_confirmed', 'completed', 'cancelled'])],
            'return_to' => ['sometimes', Rule::in(['index', 'queue', 'cancelled', 'show'])],
        ]);

        $statusChanged = DB::transaction(function () use ($order, $validated): bool {
            $lockedOrder = Order::query()->with('items.product')->lockForUpdate()->findOrFail($order->id);

            if (
                $validated['status'] === $lockedOrder->status
                && $lockedOrder->fully_refunded_at === null
            ) {
                return false;
            }

            if (! in_array($validated['status'], self::STATUS_TRANSITIONS[$lockedOrder->status] ?? [], true)) {
                abort(422, 'Perubahan status pesanan tidak diizinkan.');
            }

            $this->applyStatusTransition($lockedOrder, $validated['status']);

            return true;
        });

        if ($statusChanged && $validated['status'] === 'payment_confirmed') {
            $confirmedOrder = $order->refresh();
            $this->queueBuyerOrderUpdate->handle($confirmedOrder, BuyerOrderUpdateType::PaymentConfirmed);
        } elseif ($statusChanged && $validated['status'] === 'completed' && filled($order->refresh()->delivery_details)) {
            $this->queueBuyerOrderUpdate->handle(
                $order,
                BuyerOrderUpdateType::DeliveryReady,
            );
        }

        $destination = $validated['return_to'] ?? 'show';

        return match ($destination) {
            'index' => redirect()->route('admin.orders.index')->with('success', 'Status pesanan diperbarui.'),
            'queue' => redirect()->route('admin.orders.queue')->with('success', 'Status pesanan diperbarui.'),
            'cancelled' => redirect()->route('admin.orders.cancelled')->with('success', 'Status pesanan diperbarui.'),
            default => redirect()->route('admin.orders.show', $order)->with('success', 'Status pesanan diperbarui.'),
        };
    }

    public function markFullyRefunded(Order $order): RedirectResponse
    {
        abort_unless(
            $order->source === 'storefront'
                && in_array($order->status, ['payment_confirmed', 'completed'], true),
            422,
            'Only paid storefront orders can be marked fully refunded.',
        );

        DB::transaction(function () use ($order): void {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

            abort_unless(
                $lockedOrder->source === 'storefront'
                    && in_array($lockedOrder->status, ['payment_confirmed', 'completed'], true),
                422,
                'Only paid storefront orders can be marked fully refunded.',
            );

            abort_if($lockedOrder->fully_refunded_at !== null, 409, 'This order is already marked fully refunded.');

            $lockedOrder->update(['fully_refunded_at' => now()]);
        });

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('success', 'Order marked fully refunded and excluded from customer rankings.');
    }

    public function bulkUpdateStatus(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['required', 'integer', 'distinct', Rule::exists('orders', 'id')],
            'status' => ['required', Rule::in(['payment_confirmed', 'completed', 'cancelled'])],
        ]);

        $orderIds = DB::transaction(function () use ($validated): array {
            $orders = Order::query()
                ->with('items.product')
                ->whereKey($validated['ids'])
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($orders->count() !== count($validated['ids'])) {
                throw ValidationException::withMessages([
                    'ids' => 'One or more selected orders no longer exist.',
                ]);
            }

            foreach ($orders as $order) {
                if (! in_array($validated['status'], self::STATUS_TRANSITIONS[$order->status] ?? [], true)) {
                    throw ValidationException::withMessages([
                        'status' => 'Perubahan status pesanan tidak diizinkan untuk semua pesanan terpilih.',
                    ]);
                }
            }

            foreach ($orders as $order) {
                $this->applyStatusTransition($order, $validated['status']);
            }

            return $orders->modelKeys();
        });

        if (in_array($validated['status'], ['payment_confirmed', 'completed'], true)) {
            Order::query()->whereKey($orderIds)->get()->each(function (Order $order) use ($validated): void {
                if ($validated['status'] === 'payment_confirmed') {
                    $this->queueBuyerOrderUpdate->handle($order, BuyerOrderUpdateType::PaymentConfirmed);
                } elseif (filled($order->delivery_details)) {
                    $this->queueBuyerOrderUpdate->handle($order, BuyerOrderUpdateType::DeliveryReady);
                }
            });
        }

        $destination = match ($validated['status']) {
            'completed' => 'index',
            'cancelled' => 'cancelled',
            default => 'queue',
        };

        return redirect()->route('admin.orders.'.$destination)->with('success', 'Selected order statuses updated.');
    }

    private function applyStatusTransition(Order $order, string $nextStatus): void
    {
        abort_if($order->fully_refunded_at !== null, 422, 'A fully refunded order cannot be changed.');

        if ($nextStatus === 'cancelled') {
            $this->cancelOrder->handle($order);

            return;
        }

        if ($nextStatus === 'payment_confirmed') {
            $this->updateCouponOrderUsage->redeem($order);
        }

        $order->update([
            'status' => $nextStatus,
            'payment_confirmed_at' => $nextStatus === 'payment_confirmed'
                ? now()
                : $order->payment_confirmed_at,
            'completed_at' => $nextStatus === 'completed' ? now() : null,
        ]);

        if ($nextStatus === 'completed') {
            $this->appendAccountSecurityNote($order);
            $this->clearBuyerPasswordFields($order);
        }
    }

    private function appendAccountSecurityNote(Order $order): void
    {
        $hasAccountListing = $order->items->contains(
            fn (OrderItem $item): bool => $item->product?->is_account_listing === true,
        );

        if (! $hasAccountListing) {
            return;
        }

        $deliveryDetails = array_values($order->delivery_details ?? []);
        foreach ($deliveryDetails as $deliveryDetail) {
            if (($deliveryDetail['label'] ?? null) === 'WAJIB BACA!!') {
                return;
            }
        }

        $deliveryDetails[] = [
            'label' => 'WAJIB BACA!!',
            'value' => implode("\n", self::ACCOUNT_SECURITY_NOTE_LINES),
        ];

        $order->update(['delivery_details' => $deliveryDetails]);
    }

    private function clearBuyerPasswordFields(Order $order): void
    {
        foreach ($order->items as $item) {
            $passwordFieldKeys = $item->customer_password_field_keys
                ?? $item->product?->passwordPurchaseFieldKeys()
                ?? [];
            $customerDetails = $item->customer_details ?? [];
            $purchaseDetails = $customerDetails['purchase_details'] ?? [];
            $originalPurchaseDetails = $purchaseDetails;

            foreach ($passwordFieldKeys as $fieldKey) {
                if (is_string($fieldKey) && array_key_exists($fieldKey, $purchaseDetails)) {
                    unset($purchaseDetails[$fieldKey]);
                }
            }

            $attributes = [];
            if ($passwordFieldKeys !== [] && $item->customer_password_field_keys !== null) {
                $attributes['customer_password_field_keys'] = null;
            }

            if ($purchaseDetails !== $originalPurchaseDetails) {
                if ($purchaseDetails === []) {
                    unset($customerDetails['purchase_details']);
                } else {
                    $customerDetails['purchase_details'] = $purchaseDetails;
                }

                $attributes['customer_details'] = $customerDetails;
            }

            if ($attributes !== []) {
                $item->update($attributes);
            }
        }
    }
}
