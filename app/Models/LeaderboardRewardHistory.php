<?php

namespace App\Models;

use Database\Factories\LeaderboardRewardHistoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaderboardRewardHistory extends Model
{
    /** @use HasFactory<LeaderboardRewardHistoryFactory> */
    use HasFactory;

    protected $fillable = [
        'period_start',
        'rank',
        'leaderboard_reward_id',
        'user_id',
        'winner_name',
        'winner_username',
        'product_id',
        'product_name',
        'status',
        'awarded_at',
        'claimed_at',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'awarded_at' => 'datetime',
            'claimed_at' => 'datetime',
        ];
    }

    public function reward(): BelongsTo
    {
        return $this->belongsTo(LeaderboardReward::class, 'leaderboard_reward_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
