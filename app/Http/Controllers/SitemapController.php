<?php

namespace App\Http\Controllers;

use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\GameCategory;
use App\Models\ItemCategory;
use App\Models\Product;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $staticPages = [
            route('home'),
            route('shop'),
            route('games.index'),
            route('blog.index'),
            route('blog.posts'),
            route('legal.terms'),
            route('legal.privacy'),
            route('legal.refunds'),
        ];

        $blogPosts = BlogPost::published()
            ->latest('published_at')
            ->limit(25000)
            ->get(['locale', 'slug', 'published_at', 'updated_at']);

        $blogCategories = BlogCategory::active()
            ->whereHas('blogPosts', fn ($query) => $query->published())
            ->get(['slug', 'updated_at']);

        $publicProducts = fn ($query) => $query
            ->where('status', 'active')
            ->whereHas('variants', fn ($variants) => $variants->where('status', 'active'));
        $gameCategories = GameCategory::query()
            ->where('status', 'active')
            ->whereHas('products', $publicProducts)
            ->get(['id', 'slug', 'updated_at']);
        $shopCategoryPages = [];

        foreach ($gameCategories as $gameCategory) {
            $shopCategoryPages[] = [
                'url' => route('shop.category', ['game' => $gameCategory->slug]),
                'updated_at' => $gameCategory->updated_at,
            ];
            $itemCategories = ItemCategory::query()
                ->whereNull('parent_id')
                ->where('status', 'active')
                ->where(function ($query) use ($gameCategory, $publicProducts): void {
                    $query
                        ->whereHas('products', fn ($products) => $publicProducts($products)
                            ->where('game_category_id', $gameCategory->id))
                        ->orWhereHas('children', fn ($subcategories) => $subcategories
                            ->where('status', 'active')
                            ->whereHas('subcategoryProducts', fn ($products) => $publicProducts($products)
                                ->where('game_category_id', $gameCategory->id)));
                })
                ->get(['id', 'slug', 'updated_at']);

            foreach ($itemCategories as $itemCategory) {
                $shopCategoryPages[] = [
                    'url' => route('shop.category', [
                        'game' => $gameCategory->slug,
                        'item_category' => $itemCategory->slug,
                    ]),
                    'updated_at' => $itemCategory->updated_at,
                ];
                $itemSubcategories = ItemCategory::query()
                    ->where('parent_id', $itemCategory->id)
                    ->where('status', 'active')
                    ->whereHas('subcategoryProducts', fn ($products) => $publicProducts($products)
                        ->where('game_category_id', $gameCategory->id))
                    ->get(['slug', 'updated_at']);

                foreach ($itemSubcategories as $itemSubcategory) {
                    $shopCategoryPages[] = [
                        'url' => route('shop.category', [
                            'game' => $gameCategory->slug,
                            'item_category' => $itemCategory->slug,
                            'item_subcategory' => $itemSubcategory->slug,
                        ]),
                        'updated_at' => $itemSubcategory->updated_at,
                    ];
                }
            }
        }

        $productSitemapLimit = max(
            0,
            50000 - count($staticPages) - $blogPosts->count() - $blogCategories->count() - count($shopCategoryPages),
        );
        $products = Product::query()
            ->where('status', 'active')
            ->whereHas('variants', fn ($variants) => $variants->where('status', 'active'))
            ->latest('updated_at')
            ->limit($productSitemapLimit)
            ->get(['slug', 'updated_at']);

        return response()
            ->view('sitemap', compact('staticPages', 'blogPosts', 'blogCategories', 'shopCategoryPages', 'products'))
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
