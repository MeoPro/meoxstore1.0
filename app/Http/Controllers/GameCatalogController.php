<?php

namespace App\Http\Controllers;

use App\Models\GameCategory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;

class GameCatalogController extends Controller
{
    public function index(Request $request): View
    {
        $selectedCurrency = $request->query('currency', 'idr');
        if (! in_array($selectedCurrency, ['idr', 'myr', 'usd'], true)) {
            $selectedCurrency = 'idr';
        }

        $searchTerm = $request->query('search', '');
        abort_unless(is_string($searchTerm), 400);
        $searchTerm = trim($searchTerm);
        $availableVariants = fn (Builder $query) => $query
            ->where('status', 'active')
            ->where('stock', '>', 0);
        $availableProducts = fn (Builder $query) => $query
            ->where('status', 'active')
            ->whereHas('variants', $availableVariants);

        $games = GameCategory::query()
            ->where('status', 'active')
            ->when($searchTerm !== '', fn (Builder $query) => $query->where('name', 'like', '%'.$searchTerm.'%'))
            ->whereHas('products', $availableProducts)
            ->withCount(['products as available_products_count' => $availableProducts])
            ->with(['products' => fn (HasMany $query) => $query
                ->where('status', 'active')
                ->whereHas('variants', $availableVariants)
                ->select(['id', 'game_category_id', 'image'])
                ->orderBy('name')
                ->limit(1)])
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'image']);

        $metaTitle = __('store.games_meta_title');
        $canonicalUrl = route('games.index');
        $gameCatalogSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'CollectionPage',
            'name' => $metaTitle,
            'description' => __('store.games_meta_description'),
            'url' => $canonicalUrl,
            'mainEntity' => [
                '@type' => 'ItemList',
                'numberOfItems' => $games->count(),
                'itemListElement' => $games->values()->map(
                    fn (GameCategory $gameCategory, int $index): array => [
                        '@type' => 'ListItem',
                        'position' => $index + 1,
                        'name' => $gameCategory->name,
                        'url' => route('shop.category', ['game' => $gameCategory->slug]),
                    ],
                )->all(),
            ],
        ];
        $gameCatalogBreadcrumbSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                [
                    '@type' => 'ListItem',
                    'position' => 1,
                    'name' => __('store.home'),
                    'item' => route('home'),
                ],
                [
                    '@type' => 'ListItem',
                    'position' => 2,
                    'name' => __('store.all_games'),
                    'item' => $canonicalUrl,
                ],
            ],
        ];

        return view('games.index', [
            'games' => $games,
            'selectedCurrency' => $selectedCurrency,
            'searchTerm' => $searchTerm,
            'metaDescription' => __('store.games_meta_description'),
            'metaTitle' => $metaTitle,
            'canonicalUrl' => $canonicalUrl,
            'gameCatalogSchema' => $gameCatalogSchema,
            'gameCatalogBreadcrumbSchema' => $gameCatalogBreadcrumbSchema,
        ]);
    }
}
