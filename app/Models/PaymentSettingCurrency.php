<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentSettingCurrency extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'currency',
    ];

    public function paymentSetting(): BelongsTo
    {
        return $this->belongsTo(PaymentSetting::class);
    }
}
