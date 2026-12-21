<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StoreSetting extends Model
{
    /**
     * @var array{product_title: string, product_description: string}
     */
    private const DEFAULT_SEO_TEMPLATES = [
        'product_title' => 'Meoxstore - {product_name} {item_category} {game_name}',
        'product_description' => 'Beli {product_name} {item_category} untuk game {game_name} di Meoxstore. Cek varian, harga, stok, dan detail pesanan sebelum membeli.',
    ];

    /**
     * @var array{product_title: string, product_description: string}
     */
    private const LEGACY_DEFAULT_SEO_TEMPLATES = [
        'product_title' => '{game_name} {item_category} {product_name} {month} {year} Terpercaya | Meo Xstore',
        'product_description' => 'Dapatkan {product_name} untuk game {game_name} dengan harga terbaik, aman, dan terpercaya hanya di Meo Xstore.',
    ];

    /**
     * @var array<string, string>
     */
    private const DEFAULT_TELEGRAM_ACCOUNT_CATEGORIES = [
        'sword' => 'Sword',
        'gun' => 'Gun',
        'fruit' => 'Fruit',
        'gamepass' => 'Gamepass',
        'perm' => 'Perm',
        'awaken' => 'Awaken',
        'race' => 'Race',
    ];

    protected $fillable = [
        'is_online',
        'availability_mode',
        'telegram_account_defaults',
        'telegram_account_rates',
        'telegram_account_categories',
        'home_banners',
        'seo_templates',
    ];

    protected function casts(): array
    {
        return [
            'is_online' => 'boolean',
            'telegram_account_defaults' => 'array',
            'telegram_account_rates' => 'array',
            'telegram_account_categories' => 'array',
            'home_banners' => 'array',
            'seo_templates' => 'array',
        ];
    }

    public static function current(): self
    {
        return static::query()->firstOrCreate(
            ['id' => 1],
            ['is_online' => true],
        );
    }

    /**
     * @return array{product_title: string, product_description: string}
     */
    public function seoTemplates(): array
    {
        $storedTemplates = $this->seo_templates ?? [];
        foreach (self::LEGACY_DEFAULT_SEO_TEMPLATES as $key => $legacyTemplate) {
            if (($storedTemplates[$key] ?? null) === $legacyTemplate) {
                unset($storedTemplates[$key]);
            }
        }

        return array_replace(self::DEFAULT_SEO_TEMPLATES, $storedTemplates);
    }

    /**
     * @return array{idr_per_myr: string, idr_per_usd: string}
     */
    public function telegramAccountRates(): array
    {
        $storedRates = $this->telegram_account_rates ?? [];
        $websiteRates = ProductCurrencyRate::current();

        return [
            'idr_per_myr' => (string) ($storedRates['idr_per_myr'] ?? $websiteRates->idr_per_myr),
            'idr_per_usd' => (string) ($storedRates['idr_per_usd'] ?? $websiteRates->idr_per_usd),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function telegramAccountCategories(): array
    {
        return array_replace(
            self::DEFAULT_TELEGRAM_ACCOUNT_CATEGORIES,
            $this->telegram_account_categories ?? [],
        );
    }

    /**
     * @return array<int, array{id: string, desktop_image: string, mobile_image: ?string, alt: string}>
     */
    public function homeBanners(): array
    {
        $banners = $this->home_banners ?? [[
            'id' => 'legacy-assassin-creed',
            'desktop_image' => 'asset:images/banner-image.jpg',
            'mobile_image' => null,
            'alt' => 'Banner promosi game Meoxstore',
        ]];

        return array_map(static function (array $banner): array {
            if (
                ($banner['id'] ?? null) === 'legacy-assassin-creed'
                && ($banner['alt'] ?? null) === 'Assassin Creed artwork'
            ) {
                $banner['alt'] = 'Banner promosi game Meoxstore';
            }

            return $banner;
        }, $banners);
    }
}
