<?php

namespace App\Services;

use App\Models\StoreSetting;

class TelegramAccountRates
{
    public function __construct(
        private readonly WebsiteApiClient $websiteApi,
    ) {}

    /**
     * @return array{idr_per_myr: string, idr_per_usd: string}
     */
    public function current(): array
    {
        return StoreSetting::current()->telegramAccountRates($this->websiteApi->rates());
    }
}
