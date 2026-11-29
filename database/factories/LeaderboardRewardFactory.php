<?php

namespace Database\Factories;

use App\Models\LeaderboardReward;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LeaderboardReward>
 */
class LeaderboardRewardFactory extends Factory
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
            'rank' => fake()->numberBetween(1, 10),
            'product_id' => Product::factory(),
        ];
    }
}
