<?php

namespace App\Actions;

use App\Models\LeaderboardReward;
use App\Models\LeaderboardRewardHistory;
use App\Services\CustomerPurchaseRanking;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class GenerateLeaderboardAwards
{
    public function __construct(private CustomerPurchaseRanking $ranking) {}

    public function handle(CarbonImmutable $periodStart): int
    {
        return DB::transaction(function () use ($periodStart): int {
            $periodDate = $periodStart->toDateString();
            $rewards = LeaderboardReward::query()
                ->with('product')
                ->whereDate('period_start', $periodDate)
                ->orderBy('rank')
                ->lockForUpdate()
                ->get();

            $created = 0;

            foreach ($rewards as $reward) {
                if (LeaderboardRewardHistory::query()
                    ->whereDate('period_start', $periodDate)
                    ->where('rank', $reward->rank)
                    ->exists()) {
                    continue;
                }

                $winner = $this->ranking->userAtPosition($reward->rank, $periodStart);
                if ($winner === null) {
                    continue;
                }

                LeaderboardRewardHistory::query()->create([
                    'period_start' => $periodDate,
                    'rank' => $reward->rank,
                    'leaderboard_reward_id' => $reward->id,
                    'user_id' => $winner->id,
                    'winner_name' => $winner->name,
                    'winner_username' => $winner->username,
                    'product_id' => $reward->product_id,
                    'product_name' => $reward->product->name,
                    'status' => 'pending',
                ]);

                $created++;
            }

            return $created;
        });
    }
}
