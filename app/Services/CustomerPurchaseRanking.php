<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class CustomerPurchaseRanking
{
    private const TIMEZONE = 'Asia/Makassar';

    public function currentPeriodStart(): CarbonImmutable
    {
        return CarbonImmutable::now(self::TIMEZONE)->startOfMonth();
    }

    public function periodStart(int $year, int $month): CarbonImmutable
    {
        return CarbonImmutable::create($year, $month, 1, 0, 0, 0, self::TIMEZONE);
    }

    public function leaderboard(
        ?CarbonImmutable $periodStart,
        ?string $search,
        string $sort,
        string $direction,
    ): LengthAwarePaginator {
        $query = $this->rankedUsersQuery($periodStart);

        if ($search !== null && $search !== '') {
            $query->where(function (Builder $query) use ($search): void {
                $query->where('users.name', 'like', '%'.$search.'%')
                    ->orWhere('users.username', 'like', '%'.$search.'%')
                    ->orWhere('users.email', 'like', '%'.$search.'%');
            });
        }

        match ($sort) {
            'transactions' => $query->orderBy('ranking_stats.total_transactions', $direction)
                ->orderByDesc('ranking_stats.total_spending')
                ->orderBy('ranking_stats.ranking_position'),
            'spending' => $query->orderBy('ranking_stats.total_spending', $direction)
                ->orderByDesc('ranking_stats.total_transactions')
                ->orderBy('ranking_stats.ranking_position'),
            'name' => $query->orderBy('users.name', $direction)
                ->orderBy('ranking_stats.ranking_position'),
            default => $query->orderBy('ranking_stats.ranking_position'),
        };

        return $query->paginate(25)->withQueryString();
    }

    public function userTotalsSubquery(): Builder
    {
        return $this->eligibleOrdersQuery()
            ->select('user_id')
            ->selectRaw('COUNT(*) as total_transactions')
            ->selectRaw('COALESCE(SUM(total), 0) as total_spending')
            ->groupBy('user_id');
    }

    public function productTotalsSubquery(): Builder
    {
        return $this->eligibleOrdersQuery()
            ->join('order_items', 'order_items.order_id', '=', 'orders.id')
            ->select('orders.user_id')
            ->selectRaw('COUNT(DISTINCT order_items.product_id) as distinct_products')
            ->selectRaw('COALESCE(SUM(order_items.quantity), 0) as total_units')
            ->groupBy('orders.user_id');
    }

    public function totalsForUser(int $userId, ?CarbonImmutable $periodStart = null): object
    {
        return $this->eligibleOrdersQuery($periodStart)
            ->where('user_id', $userId)
            ->selectRaw('COUNT(*) as total_transactions')
            ->selectRaw('COALESCE(SUM(total), 0) as total_spending')
            ->first();
    }

    public function productTotalsForUser(int $userId): object
    {
        return DB::query()
            ->fromSub($this->productTotalsSubquery(), 'product_totals')
            ->where('user_id', $userId)
            ->first() ?? (object) ['distinct_products' => 0, 'total_units' => 0];
    }

    public function productHistoryForUser(int $userId): Builder
    {
        return $this->eligibleOrdersQuery()
            ->join('order_items', 'order_items.order_id', '=', 'orders.id')
            ->leftJoin('products', 'products.id', '=', 'order_items.product_id')
            ->where('orders.user_id', $userId)
            ->select('order_items.product_id', 'order_items.product_name')
            ->selectRaw('COALESCE(products.name, order_items.product_name) as display_name')
            ->selectRaw('SUM(order_items.quantity) as total_quantity')
            ->selectRaw('COUNT(DISTINCT orders.id) as transaction_count')
            ->selectRaw('COALESCE(SUM(order_items.quantity * order_items.unit_price), 0) as total_spending')
            ->groupBy('order_items.product_id', 'order_items.product_name', 'products.name')
            ->orderByDesc('total_quantity')
            ->orderBy('display_name');
    }

    public function positionForUser(int $userId, ?CarbonImmutable $periodStart = null): ?int
    {
        $position = $this->rankedUsersQuery($periodStart)
            ->where('users.id', $userId)
            ->value('ranking_stats.ranking_position');

        return $position === null ? null : (int) $position;
    }

    public function userAtPosition(int $position, CarbonImmutable $periodStart): ?object
    {
        return $this->rankedUsersQuery($periodStart)
            ->where('ranking_stats.ranking_position', $position)
            ->first();
    }

    private function rankedUsersQuery(?CarbonImmutable $periodStart): Builder
    {
        $rankedStats = $this->eligibleOrdersQuery($periodStart)
            ->select('user_id')
            ->selectRaw('COUNT(*) as total_transactions')
            ->selectRaw('COALESCE(SUM(total), 0) as total_spending')
            ->selectRaw(
                'ROW_NUMBER() OVER (ORDER BY COUNT(*) DESC, COALESCE(SUM(total), 0) DESC, user_id ASC) as ranking_position',
            )
            ->groupBy('user_id');

        return DB::query()
            ->fromSub($rankedStats, 'ranking_stats')
            ->join('users', 'users.id', '=', 'ranking_stats.user_id')
            ->select([
                'users.id',
                'users.name',
                'users.username',
                'users.email',
                'ranking_stats.total_transactions',
                'ranking_stats.total_spending',
                'ranking_stats.ranking_position',
            ]);
    }

    private function eligibleOrdersQuery(?CarbonImmutable $periodStart = null): Builder
    {
        $query = DB::table('orders')
            ->whereIn('status', ['payment_confirmed', 'completed'])
            ->where('source', 'storefront')
            ->whereNotNull('user_id')
            ->whereNull('fully_refunded_at')
            ->whereNotNull('payment_confirmed_at');

        if ($periodStart !== null) {
            $localStart = $this->periodStart($periodStart->year, $periodStart->month);
            $start = $localStart->setTimezone('UTC');
            $end = $localStart->addMonth()->setTimezone('UTC');

            $query->where('payment_confirmed_at', '>=', $start)
                ->where('payment_confirmed_at', '<', $end);
        }

        return $query;
    }
}
