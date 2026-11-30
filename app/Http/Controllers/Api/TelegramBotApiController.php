<?php

namespace App\Http\Controllers\Api;

use App\Actions\CreateTelegramAccountProduct;
use App\Http\Controllers\Controller;
use App\Models\GameCategory;
use App\Models\Product;
use App\Models\StoreSetting;
use App\Models\TelegramAccountDraft;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class TelegramBotApiController extends Controller
{
    public function games(): JsonResponse
    {
        return response()->json([
            'data' => GameCategory::query()
                ->where('status', 'active')
                ->orderBy('name')
                ->get(['id', 'name', 'slug']),
        ]);
    }

    public function rates(): JsonResponse
    {
        return response()->json([
            'data' => StoreSetting::current()->telegramAccountRates(),
        ]);
    }

    public function storeProduct(Request $request, CreateTelegramAccountProduct $createProduct): JsonResponse
    {
        $validated = $request->validate([
            'request_id' => ['required', 'uuid'],
            'telegram_user_id' => ['required', 'string', 'max:32'],
            'chat_id' => ['required', 'string', 'max:32'],
            'game_category_id' => ['required', 'integer', 'exists:game_categories,id'],
            'username' => ['required', 'string', 'max:255'],
            'website_title' => ['nullable', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:10000'],
            'price_idr' => ['required', 'numeric', 'gt:0'],
            'images' => ['required', 'array', 'min:1', 'max:20'],
            'images.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:20480'],
        ]);

        $gameCategoryIsActive = GameCategory::query()
            ->whereKey($validated['game_category_id'])
            ->where('status', 'active')
            ->exists();
        abort_unless($gameCategoryIsActive, 422, 'The selected game is not active.');

        $draft = TelegramAccountDraft::query()
            ->where('external_id', $validated['request_id'])
            ->first();

        if ($draft?->product_id !== null) {
            return $this->productResponse(Product::query()->findOrFail($draft->product_id));
        }

        if ($draft === null) {
            $imagePaths = [];
            foreach ($validated['images'] as $image) {
                $imagePath = $image->store('products', 'public');
                if (! is_string($imagePath) || $imagePath === '') {
                    throw new RuntimeException('Unable to store a Telegram account image.');
                }

                $imagePaths[] = $imagePath;
            }

            $draft = TelegramAccountDraft::query()->create([
                'external_id' => $validated['request_id'],
                'telegram_user_id' => $validated['telegram_user_id'],
                'chat_id' => $validated['chat_id'],
                'status' => 'active',
                'step' => 'preview',
                'data' => [
                    'game_category_id' => $validated['game_category_id'],
                    'username' => $validated['username'],
                    'website_title' => $validated['website_title'] ?? null,
                    'description' => $validated['description'],
                    'price_idr' => $validated['price_idr'],
                ],
                'images' => $imagePaths,
                'processed_message_ids' => [],
            ]);
        }

        $product = $createProduct->execute($draft);

        return $this->productResponse($product, 201);
    }

    public function markListingPublished(string $requestId): JsonResponse
    {
        $draft = TelegramAccountDraft::query()
            ->where('external_id', $requestId)
            ->firstOrFail();

        abort_if($draft->product_id === null, 409, 'The Telegram listing has no website product.');

        $draft->update(['status' => 'published']);

        return response()->json(['ok' => true]);
    }

    private function productResponse(Product $product, int $status = 200): JsonResponse
    {
        return response()->json([
            'data' => [
                'product_id' => $product->id,
                'product_url' => route('product-details.show', ['product' => $product->slug]),
            ],
        ], $status);
    }
}
