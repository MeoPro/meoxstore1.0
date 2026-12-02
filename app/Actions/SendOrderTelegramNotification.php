<?php

namespace App\Actions;

use App\Models\Order;
use App\Models\OrderMessage;
use App\Services\TelegramBotApi;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class SendOrderTelegramNotification
{
    public function __construct(private TelegramBotApi $telegram) {}

    public function notifyOrderCreated(Order $order): void
    {
        $order->loadMissing(['user', 'items']);
        $buyerName = $order->user?->name ?? $order->contact_email ?? 'Tidak tersedia';
        $buyerEmail = $order->contact_email ?? $order->user?->email ?? 'Tidak tersedia';
        $productSummary = $order->items
            ->groupBy('product_name')
            ->map(fn ($items, $productName): string => $productName.' × '.$items->sum('quantity'))
            ->take(10)
            ->join("\n");
        $paymentDetails = $order->payment_details ?? [];
        $currency = strtoupper((string) ($paymentDetails['currency'] ?? 'idr'));
        $paymentAmount = number_format($order->paymentAmount($paymentDetails), 2, '.', ',');
        $status = match ($order->status) {
            'pending' => 'Menunggu pembayaran',
            'payment_submitted' => 'Bukti diunggah - menunggu verifikasi admin',
            'payment_confirmed' => 'Pembayaran terkonfirmasi',
            'completed' => 'Pesanan selesai',
            default => ucfirst(str_replace('_', ' ', $order->status)),
        };

        $this->send(
            $order,
            'order_created',
            implode("\n", [
                'Pesanan baru masuk',
                'Nomor transaksi: '.$order->publicNumber(),
                'Nama pembeli: '.$buyerName,
                'Email pembeli: '.$buyerEmail,
                'Produk:',
                $productSummary !== '' ? $productSummary : 'Tidak tersedia',
                'Jumlah pembayaran: '.$currency.' '.$paymentAmount,
                'Status: '.$status,
                'Lihat pesanan: '.route('admin.orders.show', $order),
            ]),
        );
    }

    public function notifyBuyerMessage(OrderMessage $message): void
    {
        $message->loadMissing(['order.user', 'user']);
        $order = $message->order;
        $buyerName = $message->user?->name
            ?? $order->user?->name
            ?? $order->contact_email
            ?? 'Tidak tersedia';

        $this->send(
            $order,
            'buyer_message',
            implode("\n", [
                'Pesan chat baru dari pembeli',
                'Nomor transaksi: '.$order->publicNumber(),
                'Nama pembeli: '.$buyerName,
                'Pesan: '.$message->body,
                'Percakapan: '.route('admin.orders.show', $order),
            ]),
        );
    }

    public function notifyPaymentProofUploaded(Order $order): void
    {
        $order->loadMissing(['user', 'items']);
        $buyerName = $order->user?->name ?? $order->contact_email ?? 'Tidak tersedia';
        $productNames = $order->items->pluck('product_name')->filter()->unique()->join(', ');
        $paymentDetails = $order->payment_details ?? [];
        $currency = strtoupper((string) ($paymentDetails['currency'] ?? 'idr'));
        $paymentAmount = number_format($order->paymentAmount($paymentDetails), 2, '.', ',');
        $status = match ($order->status) {
            'pending' => 'Menunggu pembayaran',
            'payment_submitted' => 'Bukti diunggah - menunggu verifikasi admin',
            'payment_confirmed' => 'Pembayaran terverifikasi',
            'payment_rejected' => 'Pembayaran ditolak',
            default => $order->status,
        };

        $this->send(
            $order,
            'payment_proof_uploaded',
            implode("\n", [
                'Bukti pembayaran berhasil diunggah',
                'Nomor transaksi: '.$order->publicNumber(),
                'Nama pembeli: '.$buyerName,
                'Produk: '.($productNames !== '' ? $productNames : 'Tidak tersedia'),
                'Jumlah pembayaran: '.$currency.' '.$paymentAmount,
                'Waktu unggah: '.($order->updated_at?->format('Y-m-d H:i:s T') ?? now()->format('Y-m-d H:i:s T')),
                'Status: '.$status,
                'Lihat bukti: '.route('admin.orders.payment-proof', $order),
            ]),
        );
    }

    private function send(Order $order, string $event, string $message): void
    {
        $chatId = config('services.telegram.admin_chat_id');
        if (! is_string($chatId) || $chatId === '') {
            $adminIds = config('services.telegram.admin_ids', []);
            $chatId = is_array($adminIds) ? ($adminIds[0] ?? null) : null;
        }
        if (! filled(config('services.telegram.bot_token')) || ! is_string($chatId) || $chatId === '') {
            Log::warning('Telegram order notification was not sent because Telegram admin credentials are incomplete.', [
                'event' => $event,
                'order_id' => $order->id,
            ]);

            return;
        }

        try {
            $this->telegram->sendMessage($chatId, $message, timeout: 8);
        } catch (RuntimeException $exception) {
            Log::error('Telegram order notification delivery failed.', [
                'event' => $event,
                'order_id' => $order->id,
                'error' => $exception->getMessage(),
            ]);
        }
    }
}
