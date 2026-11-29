<?php

namespace App\Http\Controllers\Admin;

use App\Actions\GenerateLeaderboardAwards;
use App\Http\Controllers\Controller;
use App\Models\LeaderboardReward;
use App\Models\LeaderboardRewardHistory;
use App\Models\Product;
use App\Services\CustomerPurchaseRanking;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LeaderboardController extends Controller
{
    public function index(Request $request, CustomerPurchaseRanking $ranking): View
    {
        $validated = $request->validate([
            'mode' => ['sometimes', Rule::in(['monthly', 'all_time'])],
            'month' => ['sometimes', 'integer', 'between:1,12'],
            'year' => ['sometimes', 'integer', 'between:2000,2100'],
            'search' => ['nullable', 'string', 'max:100'],
            'sort' => ['sometimes', Rule::in(['rank', 'transactions', 'spending', 'name'])],
            'direction' => ['sometimes', Rule::in(['asc', 'desc'])],
        ]);

        $mode = $validated['mode'] ?? 'monthly';
        $currentPeriod = $ranking->currentPeriodStart();
        $periodStart = $mode === 'monthly'
            ? $ranking->periodStart(
                (int) ($validated['year'] ?? $currentPeriod->year),
                (int) ($validated['month'] ?? $currentPeriod->month),
            )
            : null;
        $sort = $validated['sort'] ?? 'rank';
        $direction = $validated['direction'] ?? 'desc';

        return view('admin.leaderboard.index', [
            'mode' => $mode,
            'periodStart' => $periodStart,
            'leaderboard' => $ranking->leaderboard(
                $periodStart,
                $validated['search'] ?? null,
                $sort,
                $direction,
            ),
            'rewards' => $periodStart === null
                ? collect()
                : LeaderboardReward::query()
                    ->with('product')
                    ->whereDate('period_start', $periodStart->toDateString())
                    ->orderBy('rank')
                    ->get(),
            'history' => $periodStart === null
                ? collect()
                : LeaderboardRewardHistory::query()
                    ->whereDate('period_start', $periodStart->toDateString())
                    ->orderBy('rank')
                    ->get(),
            'products' => Product::query()
                ->where('status', 'active')
                ->orderBy('name')
                ->get(['id', 'name']),
            'filters' => [
                'month' => $periodStart?->month ?? $currentPeriod->month,
                'year' => $periodStart?->year ?? $currentPeriod->year,
                'search' => $validated['search'] ?? '',
                'sort' => $sort,
                'direction' => $direction,
            ],
        ]);
    }

    public function storeReward(Request $request, CustomerPurchaseRanking $ranking): RedirectResponse
    {
        $validated = $request->validate([
            'month' => ['required', 'integer', 'between:1,12'],
            'year' => ['required', 'integer', 'between:2000,2100'],
            'rank' => ['required', 'integer', 'between:1,1000'],
            'product_id' => [
                'required',
                'integer',
                Rule::exists('products', 'id')->where('status', 'active'),
            ],
        ]);
        $periodStart = $ranking->periodStart((int) $validated['year'], (int) $validated['month']);

        LeaderboardReward::query()->updateOrCreate(
            [
                'period_start' => $periodStart->toDateString(),
                'rank' => $validated['rank'],
            ],
            ['product_id' => $validated['product_id']],
        );

        return $this->periodRedirect($periodStart)->with('success', 'Monthly reward saved.');
    }

    public function destroyReward(LeaderboardReward $reward): RedirectResponse
    {
        $periodStart = CarbonImmutable::parse($reward->period_start, 'Asia/Makassar')->startOfMonth();
        $reward->delete();

        return $this->periodRedirect($periodStart)->with('success', 'Monthly reward removed.');
    }

    public function generateHistory(
        Request $request,
        CustomerPurchaseRanking $ranking,
        GenerateLeaderboardAwards $generateAwards,
    ): RedirectResponse {
        $validated = $request->validate([
            'month' => ['required', 'integer', 'between:1,12'],
            'year' => ['required', 'integer', 'between:2000,2100'],
        ]);
        $periodStart = $ranking->periodStart((int) $validated['year'], (int) $validated['month']);
        $created = $generateAwards->handle($periodStart);

        return $this->periodRedirect($periodStart)
            ->with('success', $created === 0
                ? 'No new reward history was created. Existing records were kept unchanged.'
                : "{$created} reward history record(s) created.");
    }

    public function updateHistoryStatus(Request $request, LeaderboardRewardHistory $history): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['pending', 'awarded', 'claimed', 'cancelled'])],
        ]);

        $updates = ['status' => $validated['status']];
        if (in_array($validated['status'], ['awarded', 'claimed'], true) && $history->awarded_at === null) {
            $updates['awarded_at'] = now();
        }
        if ($validated['status'] === 'claimed' && $history->claimed_at === null) {
            $updates['claimed_at'] = now();
        }

        $history->update($updates);
        $periodStart = CarbonImmutable::parse($history->period_start, 'Asia/Makassar')->startOfMonth();

        return $this->periodRedirect($periodStart)->with('success', 'Reward status updated.');
    }

    private function periodRedirect(CarbonImmutable $periodStart): RedirectResponse
    {
        return redirect()->route('admin.leaderboard.index', [
            'mode' => 'monthly',
            'month' => $periodStart->month,
            'year' => $periodStart->year,
        ]);
    }
}
