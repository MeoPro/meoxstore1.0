<?php

namespace Database\Factories;

use App\Models\LeaderboardReward;
use App\Models\LeaderboardRewardHistory;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LeaderboardRewardHistory>
 */
class LeaderboardRewardHistoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'period_start' => now('Asia/Makassar')->startOfMonth()->toDateString(),
            'rank' => 1,
            'leaderboard_reward_id' => LeaderboardReward::factory(),
            'user_id' => User::factory(),
            'winner_name' => fake()->name(),
            'winner_username' => fake()->userName(),
            'product_id' => Product::factory(),
            'product_name' => fake()->words(3, true),
            'status' => 'pending',
        ];
    }
}
