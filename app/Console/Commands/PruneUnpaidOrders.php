<?php

namespace App\Console\Commands;

use App\Actions\UpdateCouponOrderUsage;
use App\Models\Order;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PruneUnpaidOrders extends Command
{
    protected $signature = 'app:prune-unpaid-orders';

    protected $description = 'Cancel unpaid orders after the payment window and restore reserved stock';

    public function handle(UpdateCouponOrderUsage $updateCouponOrderUsage): int
    {
        $expiredBefore = now()->subHours(Order::PAYMENT_WINDOW_HOURS);
        $cancelledOrders = 0;

        Order::query()
            ->where('status', 'pending')
            ->whereNull('payment_proof_path')
            ->where('created_at', '<=', $expiredBefore)
            ->select('id')
            ->chunkById(100, function ($orders) use ($expiredBefore, &$cancelledOrders, $updateCouponOrderUsage): void {
                foreach ($orders as $order) {
                    $wasCancelled = DB::transaction(function () use ($order, $expiredBefore, $updateCouponOrderUsage): bool {
                        $lockedOrder = Order::query()
                            ->with('items')
                            ->lockForUpdate()
                            ->find($order->id);

                        if (
                            $lockedOrder === null
                            || $lockedOrder->status !== 'pending'
                            || $lockedOrder->payment_proof_path !== null
                            || $lockedOrder->created_at->gt($expiredBefore)
                        ) {
                            return false;
                        }

                        foreach ($lockedOrder->items as $item) {
                            if ($item->product_variant_id !== null) {
                                $item->variant()->lockForUpdate()->first()?->increment('stock', $item->quantity);
                            }
                        }

                        $updateCouponOrderUsage->release($lockedOrder);
                        $lockedOrder->status = 'cancelled';
                        $lockedOrder->save();

                        return true;
                    });

                    if ($wasCancelled) {
                        $cancelledOrders++;
                    }
                }
            });

        $this->info("Cancelled {$cancelledOrders} expired unpaid order(s).");

        return self::SUCCESS;
    }
}
