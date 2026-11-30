<?php

namespace App\Services;

use App\Models\TelegramAccountDraft;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class WebsiteApiClient
{
    /**
     * @return list<array{id: int, name: string, slug: string}>
     */
    public function gameCategories(): array
    {
        $response = $this->request()
            ->timeout(15)
            ->get($this->endpoint('games'));
        $response->throw();

        $categories = $response->json('data');
        if (! is_array($categories)) {
            throw new RuntimeException('The website API returned an invalid game category list.');
        }

        $result = [];
        foreach ($categories as $category) {
            if (
                ! is_array($category)
                || ! is_numeric($category['id'] ?? null)
                || ! is_string($category['name'] ?? null)
                || ! is_string($category['slug'] ?? null)
            ) {
                throw new RuntimeException('The website API returned an invalid game category.');
            }

            $result[] = [
                'id' => (int) $category['id'],
                'name' => $category['name'],
                'slug' => $category['slug'],
            ];
        }

        return $result;
    }

    /**
     * @return array{idr_per_myr: float|int|string, idr_per_usd: float|int|string}
     */
    public function rates(): array
    {
        $response = $this->request()
            ->timeout(15)
            ->get($this->endpoint('rates'));
        $response->throw();

        $rates = $response->json('data');
        if (
            ! is_array($rates)
            || ! is_numeric($rates['idr_per_myr'] ?? null)
            || ! is_numeric($rates['idr_per_usd'] ?? null)
        ) {
            throw new RuntimeException('The website API returned invalid Telegram currency rates.');
        }

        return [
            'idr_per_myr' => $rates['idr_per_myr'],
            'idr_per_usd' => $rates['idr_per_usd'],
        ];
    }

    /**
     * @return array{product_id: int, product_url: string}
     */
    public function createAccountProduct(TelegramAccountDraft $draft): array
    {
        if (! is_string($draft->external_id) || $draft->external_id === '') {
            throw new RuntimeException('The account draft has no external request ID.');
        }

        $data = $draft->data;
        $request = $this->request()->timeout(180);
        $streams = [];
        $imagePaths = $draft->images;

        if (! is_array($imagePaths) || $imagePaths === [] || count($imagePaths) > 20) {
            throw new RuntimeException('The account draft must contain between 1 and 20 photos.');
        }

        try {
            foreach ($imagePaths as $index => $imagePath) {
                $stream = Storage::disk('public')->readStream($imagePath);
                if (! is_resource($stream)) {
                    throw new RuntimeException('Unable to read an account photo for website upload.');
                }

                $streams[] = $stream;
                $request = $request->attach('images['.$index.']', $stream, basename($imagePath));
            }

            $response = $request->post($this->endpoint('products'), [
                'request_id' => $draft->external_id,
                'telegram_user_id' => $draft->telegram_user_id,
                'chat_id' => $draft->chat_id,
                'game_category_id' => $data['game_category_id'] ?? null,
                'username' => $data['username'] ?? null,
                'website_title' => $data['website_title'] ?? null,
                'description' => $data['description'] ?? null,
                'price_idr' => $data['price_idr'] ?? null,
            ]);
        } finally {
            foreach ($streams as $stream) {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }
        }

        $response->throw();
        $product = $response->json('data');
        if (
            ! is_array($product)
            || ! is_numeric($product['product_id'] ?? null)
            || ! is_string($product['product_url'] ?? null)
        ) {
            throw new RuntimeException('The website API returned an invalid product response.');
        }

        return [
            'product_id' => (int) $product['product_id'],
            'product_url' => $product['product_url'],
        ];
    }

    public function markListingPublished(string $requestId): void
    {
        $this->request()
            ->timeout(15)
            ->post($this->endpoint('listings/'.$requestId.'/published'))
            ->throw();
    }

    private function request(): PendingRequest
    {
        $token = config('services.website_api.token');
        if (! is_string($token) || $token === '') {
            throw new RuntimeException('WEBSITE_API_TOKEN is not configured.');
        }

        return Http::acceptJson()
            ->withToken($token)
            ->connectTimeout(5);
    }

    private function endpoint(string $path): string
    {
        $baseUrl = config('services.website_api.url');
        if (! is_string($baseUrl) || ! str_starts_with($baseUrl, 'https://')) {
            throw new RuntimeException('WEBSITE_API_URL must be configured with HTTPS.');
        }

        return rtrim($baseUrl, '/').'/api/v1/telegram-bot/'.$path;
    }
}
