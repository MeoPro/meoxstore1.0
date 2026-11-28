<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaymentSetting extends Model
{
    protected $fillable = [
        'type',
        'currency',
        'name',
        'bank_name',
        'account_name',
        'account_number',
        'logo_path',
        'qr_code_path',
        'instructions',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function currencies(): HasMany
    {
        return $this->hasMany(PaymentSettingCurrency::class);
    }

    public function isTng(): bool
    {
        return strcasecmp(trim((string) $this->name), 'TNG') === 0;
    }

    public function supportsCurrency(string $currency): bool
    {
        return $this->currency === $currency
            || $this->currencies()->where('currency', $currency)->exists();
    }

    #[Scope]
    protected function supportingCurrency(Builder $query, string $currency): void
    {
        $query->where(function (Builder $query) use ($currency): void {
            $query->whereHas('currencies', function (Builder $currencyQuery) use ($currency): void {
                $currencyQuery->where('currency', $currency);
            })->orWhere('currency', $currency);
        });
    }
}
