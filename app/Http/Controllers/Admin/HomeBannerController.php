<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StoreSetting;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class HomeBannerController extends Controller
{
    public function index(): View
    {
        $banners = StoreSetting::current()->homeBanners();

        return view('admin.home-banners.index', compact('banners'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'banners' => ['required', 'array', 'min:1', 'max:10'],
            'banners.*.id' => ['nullable', 'string', 'max:80'],
            'banners.*.alt' => ['required', 'string', 'max:160'],
            'banners.*.desktop_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'banners.*.mobile_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'banners.*.remove_mobile_image' => ['sometimes', 'boolean'],
        ]);

        $storeSetting = StoreSetting::current();
        $previousHomeBanners = $storeSetting->homeBanners();
        $previousBanners = collect($previousHomeBanners)->keyBy('id');

        foreach ($validated['banners'] as $index => $banner) {
            $previousBanner = $previousBanners->get($banner['id'] ?? '');
            if (
                ! ($request->file("banners.{$index}.desktop_image") instanceof UploadedFile)
                && ! is_string($previousBanner['desktop_image'] ?? null)
            ) {
                throw ValidationException::withMessages([
                    "banners.{$index}.desktop_image" => 'Upload a desktop image for each banner.',
                ]);
            }
        }

        $uploadedPaths = [];
        $homeBanners = [];

        try {
            foreach ($validated['banners'] as $index => $banner) {
                $previousBanner = $previousBanners->get($banner['id'] ?? '') ?? [];
                $desktopUpload = $request->file("banners.{$index}.desktop_image");
                $mobileUpload = $request->file("banners.{$index}.mobile_image");
                $desktopImage = $desktopUpload instanceof UploadedFile
                    ? $this->storeImage($desktopUpload, $uploadedPaths)
                    : $previousBanner['desktop_image'];
                $mobileImage = $mobileUpload instanceof UploadedFile
                    ? $this->storeImage($mobileUpload, $uploadedPaths)
                    : (! empty($banner['remove_mobile_image']) ? null : ($previousBanner['mobile_image'] ?? null));

                $homeBanners[] = [
                    'id' => $previousBanner['id'] ?? (string) Str::uuid(),
                    'desktop_image' => $desktopImage,
                    'mobile_image' => $mobileImage,
                    'alt' => trim($banner['alt']),
                ];
            }

            DB::transaction(fn (): bool => $storeSetting->update(['home_banners' => $homeBanners]));
        } catch (Throwable $exception) {
            if ($uploadedPaths !== []) {
                Storage::disk('public')->delete($uploadedPaths);
            }

            throw $exception;
        }

        $previousImagePaths = collect($previousHomeBanners)
            ->flatMap(fn (array $banner): array => [$banner['desktop_image'] ?? null, $banner['mobile_image'] ?? null])
            ->filter(fn ($path): bool => is_string($path) && ! str_starts_with($path, 'asset:'))
            ->unique()
            ->values()
            ->all();
        $currentImagePaths = collect($homeBanners)
            ->flatMap(fn (array $banner): array => [$banner['desktop_image'], $banner['mobile_image']])
            ->filter(fn ($path): bool => is_string($path) && ! str_starts_with($path, 'asset:'))
            ->unique()
            ->values()
            ->all();
        $removedImagePaths = array_values(array_diff($previousImagePaths, $currentImagePaths));

        if ($removedImagePaths !== []) {
            Storage::disk('public')->delete($removedImagePaths);
        }

        return redirect()
            ->route('admin.home-banners.index')
            ->with('success', 'Homepage banners saved successfully.');
    }

    /**
     * @param  array<int, string>  $uploadedPaths
     */
    private function storeImage(UploadedFile $image, array &$uploadedPaths): string
    {
        $path = $image->store('home-banners', 'public');
        if (! is_string($path) || $path === '') {
            throw new RuntimeException('The homepage banner image could not be stored.');
        }

        $uploadedPaths[] = $path;

        return $path;
    }
}
