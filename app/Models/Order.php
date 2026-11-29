<?php

namespace App\Models;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use InvalidArgumentException;

class Order extends Model
{
    public const ADMIN_ACTION_STATUSES = ['payment_submitted', 'payment_confirmed'];

    public const PAYMENT_WINDOW_HOURS = 6;

    protected $fillable = [
        'user_id',
        'contact_email',
        'contact_phone',
        'status',
        'source',
        'total',
        'cashier_actual_revenue',
        'cashier_history_deleted_at',
        'payment_proof_path',
        'payment_details',
        'delivery_details',
        'payment_confirmed_at',
        'completed_at',
        'fully_refunded_at',
        'customer_completed_at',
        'coupon_id',
        'coupon_code',
        'coupon_discount_amount',
        'coupon_usage_status',
    ];

    protected $hidden = [
        'delivery_details',
    ];

    protected function casts(): array
    {
        return [
            'total' => 'decimal:2',
            'cashier_actual_revenue' => 'decimal:2',
            'cashier_history_deleted_at' => 'datetime',
            'coupon_discount_amount' => 'decimal:2',
            'payment_details' => 'array',
            'delivery_details' => 'encrypted:array',
            'payment_confirmed_at' => 'datetime',
            'completed_at' => 'datetime',
            'fully_refunded_at' => 'datetime',
            'customer_completed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Order $order): void {
            if ($order->public_number !== null) {
                return;
            }

            do {
                $publicNumber = 'MEOX-'.Str::upper(Str::random(12));
            } while (self::query()->where('public_number', $publicNumber)->exists());

            $order->public_number = $publicNumber;
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(OrderMessage::class)
            ->orderBy('created_at')
            ->orderBy('id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class);
    }

    public function publicNumber(): string
    {
        return (string) $this->public_number;
    }

    public function buyerTimezone(): DateTimeZone
    {
        $timezone = $this->payment_details['buyer_timezone'] ?? config('app.timezone');
        if (! is_string($timezone) || ! in_array($timezone, timezone_identifiers_list(), true)) {
            $timezone = config('app.timezone');
        }

        return new DateTimeZone($timezone);
    }

    public function paymentDeadline(): Carbon
    {
        return $this->created_at->copy()->addHours(self::PAYMENT_WINDOW_HOURS);
    }

    public function buyerTimezoneAbbreviation(DateTimeInterface $date): string
    {
        $timezone = $this->buyerTimezone();

        return match ($timezone->getName()) {
            'Asia/Jakarta', 'Asia/Pontianak' => 'WIB',
            'Asia/Makassar', 'Asia/Ujung_Pandang' => 'WITA',
            'Asia/Jayapura' => 'WIT',
            'Asia/Kuala_Lumpur', 'Asia/Kuching' => 'MYT',
            default => DateTimeImmutable::createFromInterface($date)
                ->setTimezone($timezone)
                ->format('T'),
        };
    }

    public function buyerCountryCode(): ?string
    {
        return match ($this->buyerTimezone()->getName()) {
            'Asia/Jakarta', 'Asia/Pontianak', 'Asia/Makassar', 'Asia/Ujung_Pandang', 'Asia/Jayapura' => 'ID',
            'Asia/Kuala_Lumpur', 'Asia/Kuching' => 'MY',
            default => null,
        };
    }

    /**
     * @param  array<string, mixed>|null  $paymentDetails
     */
    public function paymentAmount(?array $paymentDetails = null): float
    {
        $paymentDetails ??= $this->payment_details ?? [];

        if (array_key_exists('payment_amount', $paymentDetails)) {
            return (float) $paymentDetails['payment_amount'];
        }

        if ($this->items->isNotEmpty()) {
            return $this->items->sum(
                fn (OrderItem $item): float => $this->itemPaymentAmount($item, $paymentDetails),
            );
        }

        return $this->amountInPaymentCurrency((float) $this->total, $paymentDetails);
    }

    /**
     * @param  array<string, mixed>|null  $paymentDetails
     */
    public function itemPaymentAmount(OrderItem $item, ?array $paymentDetails = null): float
    {
        $paymentDetails ??= $this->payment_details ?? [];

        return $this->amountInPaymentCurrency((float) $item->unit_price, $paymentDetails) * $item->quantity;
    }

    /**
     * @param  array<string, mixed>|null  $paymentDetails
     */
    public function couponDiscountPaymentAmount(?array $paymentDetails = null): float
    {
        $paymentDetails ??= $this->payment_details ?? [];

        return $this->amountInPaymentCurrency((float) $this->coupon_discount_amount, $paymentDetails);
    }

    /**
     * @param  array<string, mixed>  $paymentDetails
     */
    private function amountInPaymentCurrency(float $idrAmount, array $paymentDetails): float
    {
        $currency = $paymentDetails['currency'] ?? 'idr';
        $amount = $idrAmount / (float) ($paymentDetails['idr_per_unit'] ?? 1);

        return match ($currency) {
            'idr' => $amount,
            'myr', 'usd' => ProductCurrencyRate::roundToNearestFiveCents($amount),
            default => throw new InvalidArgumentException('Unsupported currency: '.$currency),
        };
    }
}
