<?php

namespace App\Services;

use App\Models\ProductCurrencyRate;
use App\Support\BobuxTerminology;

class AccountListingFormatter
{
    /**
     * @var array<string, string>
     */
    private const STYLIZED_UPPERCASE_LETTERS = [
        'A' => '𝘼',
        'B' => '𝘽',
        'C' => '𝘾',
        'D' => '𝘿',
        'E' => '𝙀',
        'F' => '𝙁',
        'G' => '𝙂',
        'H' => '𝙃',
        'I' => '𝙄',
        'J' => '𝙅',
        'K' => '𝙆',
        'L' => '𝙇',
        'M' => '𝙈',
        'N' => '𝙉',
        'O' => '𝙊',
        'P' => '𝙋',
        'Q' => '𝙌',
        'R' => '𝙍',
        'S' => '𝙎',
        'T' => '𝙏',
        'U' => '𝙐',
        'V' => '𝙑',
        'W' => '𝙒',
        'X' => '𝙓',
        'Y' => '𝙔',
        'Z' => '𝙕',
    ];

    /**
     * @param  array<string, mixed>  $data
     * @param  array{idr_per_myr: float|int|string, idr_per_usd: float|int|string}  $rates
     */
    public function plainText(array $data, array $rates, ?string $productUrl = null): string
    {
        return html_entity_decode(
            strip_tags($this->renderHtml($data, $rates, $productUrl)),
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8',
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array{idr_per_myr: float|int|string, idr_per_usd: float|int|string}  $rates
     */
    public function telegramHtml(array $data, array $rates, ?string $productUrl = null): string
    {
        return $this->renderHtml($data, $rates, $productUrl);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array{idr_per_myr: float|int|string, idr_per_usd: float|int|string}  $rates
     */
    private function renderHtml(array $data, array $rates, ?string $productUrl): string
    {
        $template = $data['account_template'] ?? 'blox_fruit';

        if ($template === 'generic') {
            $html = $this->genericTelegramHtml($data, $rates, $productUrl);
        } elseif ($template === 'fisch') {
            $html = $this->fischTelegramHtml($data, $rates);
        } else {
            $html = $this->bloxFruitTelegramHtml($data, $rates, $productUrl);
        }

        return BobuxTerminology::replaceRobuxWithBobux($html);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array{idr_per_myr: float|int|string, idr_per_usd: float|int|string}  $rates
     */
    private function bloxFruitTelegramHtml(array $data, array $rates, ?string $productUrl): string
    {
        $race = (string) ($data['race'] ?? '-');
        $highlightItems = [(string) ($data['fruit'] ?? '-')];
        if (preg_match('/\bV4\b/i', $race) === 1) {
            $highlightItems[] = $race;
        }
        foreach ([
            'melee' => '🔴',
            'sword' => '⚔️',
            'gun' => '🎸',
            'accessories' => '⚜️',
        ] as $field => $icon) {
            $item = (string) ($data[$field] ?? '-');
            if (trim($item) !== '' && trim($item) !== '-') {
                $highlightItems[] = preg_match('/^\p{So}/u', $item) === 1
                    ? $item
                    : $icon.' '.$item;
            }
        }
        $highlightItems = array_filter(
            $highlightItems,
            fn (string $item): bool => trim($item) !== '' && trim($item) !== '-',
        );

        $lines = [
            '<b>#'.$this->escape($data['status_label'] ?? 'READY✅').'</b>',
        ];

        if ($highlightItems !== []) {
            $lines[] = '';
            $lines[] = '<b>'.implode(' + ', array_map(
                fn (string $item): string => $this->escape($item),
                $highlightItems,
            )).'</b>';
        }

        $statRefund = trim((string) ($data['stat_refund'] ?? '-'));
        $statRefund = $statRefund === '' || $statRefund === '-'
            ? '-'
            : $statRefund.' (KODE)';
        array_push(
            $lines,
            '',
            '💵<b>𝙋𝙍𝙄𝘾𝙀 :</b> '.$this->formattedPrice((float) ($data['price_idr'] ?? 0), $rates),
            '',
            '⚙️<b>𝙎𝙏𝘼𝙏𝙐𝙎 :</b> 🛡'.$this->escape($data['account_status'] ?? '100% SAFE ANTI HB, NO VERIFIKASI'),
            '❌<b>𝙉𝙊𝙍𝙀𝙁𝙁</b>',
            '👀<b>𝙉𝘼𝙈𝙀 :</b> '.$this->escape((string) ($data['username'] ?? '')),
            '➡️<b>𝙇𝙀𝙑𝙀𝙇 :</b> '.$this->escape((string) ($data['level'] ?? '-')),
            '➡️<b>𝙁𝙍𝙐𝙄𝙏 :</b> '.$this->escape((string) ($data['fruit'] ?? '-')),
            '➡️<b>𝘽𝙀𝙇𝙇𝙔 :</b> '.$this->escape((string) ($data['belly'] ?? '-')),
            '➡️<b>𝙁𝙍𝘼𝙂𝙈𝙀𝙉𝙏 :</b> '.$this->escape((string) ($data['fragment'] ?? '-')),
            '',
            '➡️<b>𝙍𝘼𝘾𝙀 :</b> '.$this->escape($race),
            '➡️<b>𝘼𝙒𝙀𝙆𝙀𝙉 :</b> '.$this->escape((string) ($data['awaken'] ?? '-')),
            '➡️<b>𝙋𝙀𝙍𝙈𝘼𝙉𝙀𝙉𝙏 :</b> '.$this->escape((string) ($data['permanent'] ?? '-')),
            '➡️<b>𝙂𝘼𝙈𝙀𝙋𝘼𝙎𝙎 :</b> '.$this->escape((string) ($data['gamepass'] ?? '-')),
            '➡️<b>𝙎𝙏𝘼𝙏 𝙍𝙀𝙁𝙐𝙉𝘿 :</b> '.$this->escape($statRefund),
        );

        $lines[] = '';
        $lines[] = '🌐<b>CHAT :</b> t.me/Meoxstores';
        $lines[] = '📷<b>@akunbloxfruit.store</b>';

        if ($productUrl !== null) {
            $lines[] = '';
            $lines[] = '🛒 <a href="'.$this->escape($productUrl).'">Lihat di website</a>';
        }

        return implode("\n", $lines);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array{idr_per_myr: float|int|string, idr_per_usd: float|int|string}  $rates
     */
    private function fischTelegramHtml(array $data, array $rates): string
    {
        return implode("\n", [
            '<b>#'.$this->escape($data['status_label'] ?? 'READY✅').'</b>',
            '',
            '💵<b>𝙋𝙍𝙄𝘾𝙀 :</b> '.$this->formattedPrice((float) ($data['price_idr'] ?? 0), $rates),
            '',
            '⚙️<b>𝙎𝙏𝘼𝙏𝙐𝙎 :</b> 🛡'.$this->escape($data['account_status'] ?? '100% SAFE ANTI HB, NO VERIFIKASI'),
            '❌<b>𝙉𝙊𝙍𝙀𝙁𝙁</b>',
            '👀<b>𝙉𝘼𝙈𝙀 :</b> '.$this->escape($data['username']),
            '➡️<b>𝙇𝙀𝙑𝙀𝙇 :</b> '.$this->escape((string) ($data['level'] ?? '-')),
            '➡️<b>ROD :</b> '.$this->escape((string) ($data['rod'] ?? '-')),
            '➡️<b>MONEY :</b> 💰'.$this->escape((string) ($data['money'] ?? '-')),
            '➡️<b>AQUARIUM MONEY :</b> '.$this->escape((string) ($data['aquarium_money'] ?? '-')),
            '➡️<b>AQUARIUM EXP :</b> '.$this->escape((string) ($data['aquarium_exp'] ?? '-')),
            '➡️<b>𝙂𝘼𝙈𝙀𝙋𝘼𝙎𝙎 :</b> '.$this->escape((string) ($data['gamepass'] ?? '-')),
            '',
            '💬telegram : <b>t.me/MeoXStores💖</b>',
            '<b>Instagram : akunfisch.store</b>',
        ]);
    }

    public function stylizeCategoryName(string $category): string
    {
        return strtr(mb_strtoupper($category), self::STYLIZED_UPPERCASE_LETTERS);
    }

    public function stylizeAccountCategoryLabels(string $description): string
    {
        $lines = explode("\n", $description);

        foreach ($lines as &$line) {
            if (preg_match('/^➡️([A-Z][A-Z0-9 &_-]*)( : )/u', $line, $matches) !== 1) {
                continue;
            }

            $line = '➡️'.$this->stylizeCategoryName($matches[1]).$matches[2].substr($line, strlen($matches[0]));
        }

        unset($line);

        return implode("\n", $lines);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array{idr_per_myr: float|int|string, idr_per_usd: float|int|string}  $rates
     */
    private function genericTelegramHtml(array $data, array $rates, ?string $productUrl): string
    {
        $gameName = (string) ($data['game_category_name'] ?? 'Game');
        $websiteTitle = (string) ($data['website_title'] ?? $gameName.' Account - '.($data['username'] ?? ''));
        $price = (float) ($data['price_idr'] ?? 0);
        $lines = [
            '<b>'.$this->escape($gameName).' ACCOUNT</b>',
            '',
            '➡️<b>'.$this->escape($websiteTitle).'</b>',
            '👤<b>ACCOUNT : '.$this->escape((string) ($data['username'] ?? '')).'</b>',
            '📝<b>DETAIL : '.$this->escape((string) ($data['details'] ?? '-')).'</b>',
            '',
            '💵<b>𝙋𝙍𝙄𝘾𝙀 : '.$this->formattedPrice($price, $rates).'</b>',
        ];

        if (($data['post_chat'] ?? '') !== '') {
            $lines[] = '🌐<b>CHAT : '.$this->escape((string) $data['post_chat']).'</b>';
        }

        if (($data['post_instagram'] ?? '') !== '') {
            $lines[] = '📷<b>'.$this->escape((string) $data['post_instagram']).'</b>';
        }

        if ($productUrl !== null) {
            $lines[] = '';
            $lines[] = '🛒 <a href="'.$this->escape($productUrl).'">Lihat di website</a>';
        }

        return implode("\n", $lines);
    }

    /**
     * @param  array{idr_per_myr: float|int|string, idr_per_usd: float|int|string}  $rates
     */
    private function formattedPrice(float $price, array $rates): string
    {
        $priceInThousands = number_format($price / 1000, 2, '.', ',');
        $priceInThousands = rtrim(rtrim($priceInThousands, '0'), '.');
        $myrPrice = number_format(
            ProductCurrencyRate::roundToNearestFiveCents($price / (float) $rates['idr_per_myr']),
            2,
        );
        $usdPrice = number_format(
            ProductCurrencyRate::roundToNearestFiveCents(($price + 10_000) / (float) $rates['idr_per_usd']),
            2,
        );

        return $priceInThousands.'K | RM '.$myrPrice.' | $'.$usdPrice;
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
