<?php

namespace App\Actions;

use App\Models\Order;
use App\Models\OrderMessage;
use App\Models\TelegramAccountDraft;
use App\Services\TelegramBotApi;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class SendOrderTelegramNotification
{
    public function __construct(private TelegramBotApi $telegram) {}

    public function notifyPaymentProofSubmitted(Order $order): void
    {
        if ($order->status !== 'payment_submitted') {
            return;
        }

        $order->loadMissing(['user', 'items.product']);
        $buyerName = $order->user?->name ?? 'Tidak tersedia';
        $buyerEmail = $order->contact_email ?? $order->user?->email ?? 'Tidak tersedia';
        $productSummary = $order->items
            ->groupBy('product_name')
            ->map(fn ($items, $productName): string => $productName.' × '.$items->sum('quantity'))
            ->take(10)
            ->join("\n");
        $accountProductIds = $order->items
            ->filter(fn ($item): bool => $item->product?->is_account_listing === true)
            ->pluck('product_id')
            ->filter()
            ->all();
        $accountUsernames = collect();
        if ($accountProductIds !== []) {
            $accountUsernames = TelegramAccountDraft::query()
                ->whereIn('product_id', $accountProductIds)
                ->get(['data'])
                ->map(fn (TelegramAccountDraft $draft): mixed => $draft->data['username'] ?? null)
                ->filter(fn (mixed $username): bool => is_string($username) && trim($username) !== '')
                ->unique()
                ->values();
        }
        $paymentDetails = $order->payment_details ?? [];
        $paymentAmountValue = $order->paymentAmount($paymentDetails);
        if ($paymentAmountValue <= 0) {
            return;
        }

        $currency = strtoupper((string) ($paymentDetails['currency'] ?? 'idr'));
        $paymentAmount = number_format($paymentAmountValue, 2, '.', ',');
        $messageLines = [
            'Bukti pembayaran masuk',
            'Nomor transaksi: '.$order->publicNumber(),
            'Nama pembeli: '.$buyerName,
            'Email pembeli: '.$buyerEmail,
        ];

        if (filled($order->contact_phone)) {
            $messageLines[] = 'No telp: '.$order->contact_phone;
        }

        $messageLines[] = 'Produk:';
        $messageLines[] = $productSummary !== '' ? $productSummary : 'Tidak tersedia';
        if ($accountUsernames->isNotEmpty()) {
            $messageLines[] = 'Username akun: '.$accountUsernames->join(', ');
        }
        $messageLines[] = 'Jumlah pembayaran: '.$currency.' '.$paymentAmount;
        $messageLines[] = 'Status: Menunggu verifikasi pembayaran';
        $messageLines[] = 'Lihat pesanan: '.route('admin.orders.show', $order);

        $this->send($order, 'payment_proof_submitted', implode("\n", $messageLines));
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
