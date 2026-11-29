<?php

namespace App\Models;

use Database\Factories\LeaderboardRewardFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LeaderboardReward extends Model
{
    /** @use HasFactory<LeaderboardRewardFactory> */
    use HasFactory;

    protected $fillable = [
        'period_start',
        'rank',
        'product_id',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(LeaderboardRewardHistory::class);
    }
}
