<?php

namespace App\Services;

class SeoTemplateRenderer
{
    public const PLACEHOLDERS = [
        'product_name' => 'Product name',
        'game_name' => 'Game name',
        'item_category' => 'Item category name',
        'subcategory_name' => 'Item subcategory name',
        'month' => 'Current month name',
        'year' => 'Current year',
    ];

    /**
     * @param  array<string, string>  $values
     */
    public function render(?string $template, array $values): ?string
    {
        if (! filled($template)) {
            return null;
        }

        $placeholders = [];
        foreach (array_keys(self::PLACEHOLDERS) as $placeholder) {
            $placeholders['{'.$placeholder.'}'] = $values[$placeholder] ?? '';
        }

        $rendered = trim(strtr($template, $placeholders));

        return $rendered !== '' ? $rendered : null;
    }

    /**
     * @param  array<int, string|null>  $templates
     * @param  array<string, string>  $values
     */
    public function renderFirst(array $templates, array $values): ?string
    {
        foreach ($templates as $template) {
            $rendered = $this->render($template, $values);
            if ($rendered !== null) {
                return $rendered;
            }
        }

        return null;
    }

    /**
     * @return array<string, string>
     */
    public function values(
        string $productName = '',
        string $gameName = '',
        string $itemCategoryName = '',
        string $subcategoryName = '',
    ): array {
        return [
            'product_name' => $productName,
            'game_name' => $gameName,
            'item_category' => $itemCategoryName,
            'subcategory_name' => $subcategoryName,
            'month' => now()->locale(app()->getLocale())->translatedFormat('F'),
            'year' => now()->format('Y'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function placeholderDescriptions(): array
    {
        $descriptions = [];
        foreach (self::PLACEHOLDERS as $placeholder => $description) {
            $descriptions['{'.$placeholder.'}'] = $description;
        }

        return $descriptions;
    }
}
