@extends('admin.layout')

@section('title', 'Homepage Banners')

@section('content')
    @php
        $bannerImageUrl = static function (?string $path): ?string {
            if ($path === null || $path === '') {
                return null;
            }

            return str_starts_with($path, 'asset:')
                ? asset(substr($path, 6))
                : \Illuminate\Support\Facades\Storage::disk('public')->url($path);
        };
    @endphp
    <div class="page-heading">
        <div>
            <h1>Homepage Banners</h1>
            <p>Manage the carousel shown on desktop and mobile. Up to 10 slides.</p>
        </div>
    </div>

    <div class="panel mb-4 p-3">
        <strong class="d-block mb-2">Recommended design sizes</strong>
        <div>Desktop: <strong>900 x 1350 px</strong> (about 23.81 x 35.72 cm at 96 DPI).</div>
        <div>Mobile: <strong>1200 x 480 px</strong> (about 31.75 x 12.70 cm at 96 DPI).</div>
        <div class="form-text mt-2">JPG, PNG, or WEBP up to 8 MB. Mobile artwork is optional; when omitted, the desktop image is used.</div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.home-banners.update') }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <div class="d-grid gap-3" data-home-banner-list data-next-index="{{ count($banners) }}">
            @foreach ($banners as $index => $banner)
                @php
                    $desktopImageUrl = $bannerImageUrl($banner['desktop_image'] ?? null);
                    $mobileImageUrl = $bannerImageUrl($banner['mobile_image'] ?? null);
                @endphp
                <section class="panel p-4" data-home-banner-item>
                    <input type="hidden" name="banners[{{ $index }}][id]" value="{{ old('banners.'.$index.'.id', $banner['id']) }}">
                    <div class="align-items-center d-flex flex-wrap gap-2 justify-content-between mb-3">
                        <h2 class="h5 mb-0">Banner {{ $loop->iteration }}</h2>
                        <div class="d-flex gap-2">
                            <button class="btn btn-sm btn-outline-secondary" type="button" aria-label="Move banner up" data-move-banner="up">Move up</button>
                            <button class="btn btn-sm btn-outline-secondary" type="button" aria-label="Move banner down" data-move-banner="down">Move down</button>
                            <button class="btn btn-sm btn-outline-danger" type="button" data-remove-banner>Remove</button>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="banner-alt-{{ $index }}">Image description</label>
                        <input class="form-control @error('banners.'.$index.'.alt') is-invalid @enderror" id="banner-alt-{{ $index }}" name="banners[{{ $index }}][alt]" value="{{ old('banners.'.$index.'.alt', $banner['alt']) }}" maxlength="160" required>
                        @error('banners.'.$index.'.alt')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="row g-3">
                        <div class="col-12 col-lg-6">
                            <label class="form-label" for="banner-desktop-{{ $index }}">Desktop image</label>
                            <input class="form-control @error('banners.'.$index.'.desktop_image') is-invalid @enderror" id="banner-desktop-{{ $index }}" name="banners[{{ $index }}][desktop_image]" type="file" accept="image/jpeg,image/png,image/webp" data-banner-image-input>
                            <div class="form-text">Portrait layout, 900 x 1350 px recommended.</div>
                            @error('banners.'.$index.'.desktop_image')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            @if ($desktopImageUrl)
                                <img class="border mt-3 rounded" src="{{ $desktopImageUrl }}" alt="" style="height: 180px; max-width: 120px; object-fit: cover; width: 120px" data-banner-preview>
                            @else
                                <img class="border mt-3 rounded" alt="" style="display: none; height: 180px; max-width: 120px; object-fit: cover; width: 120px" data-banner-preview>
                            @endif
                        </div>
                        <div class="col-12 col-lg-6">
                            <label class="form-label" for="banner-mobile-{{ $index }}">Mobile image (optional)</label>
                            <input class="form-control @error('banners.'.$index.'.mobile_image') is-invalid @enderror" id="banner-mobile-{{ $index }}" name="banners[{{ $index }}][mobile_image]" type="file" accept="image/jpeg,image/png,image/webp" data-banner-image-input>
                            <div class="form-text">Wide layout, 1200 x 480 px recommended. Desktop image is used if no mobile artwork is set.</div>
                            @error('banners.'.$index.'.mobile_image')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            @if ($mobileImageUrl)
                                <img class="border mt-3 rounded" src="{{ $mobileImageUrl }}" alt="" style="height: 100px; max-width: 250px; object-fit: cover; width: 250px" data-banner-preview>
                            @else
                                <img class="border mt-3 rounded" alt="" style="display: none; height: 100px; max-width: 250px; object-fit: cover; width: 250px" data-banner-preview>
                            @endif
                            <div class="form-check mt-2">
                                <input class="form-check-input" id="banner-remove-mobile-{{ $index }}" name="banners[{{ $index }}][remove_mobile_image]" type="checkbox" value="1" @checked(old('banners.'.$index.'.remove_mobile_image'))>
                                <label class="form-check-label" for="banner-remove-mobile-{{ $index }}">Remove current mobile image</label>
                            </div>
                        </div>
                    </div>
                </section>
            @endforeach
        </div>

        <template id="home-banner-template">
            <section class="panel p-4" data-home-banner-item>
                <input type="hidden" name="banners[__INDEX__][id]" value="">
                <div class="align-items-center d-flex flex-wrap gap-2 justify-content-between mb-3">
                    <h2 class="h5 mb-0">New banner</h2>
                    <div class="d-flex gap-2">
                        <button class="btn btn-sm btn-outline-secondary" type="button" aria-label="Move banner up" data-move-banner="up">Move up</button>
                        <button class="btn btn-sm btn-outline-secondary" type="button" aria-label="Move banner down" data-move-banner="down">Move down</button>
                        <button class="btn btn-sm btn-outline-danger" type="button" data-remove-banner>Remove</button>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="banner-alt-__INDEX__">Image description</label>
                    <input class="form-control" id="banner-alt-__INDEX__" name="banners[__INDEX__][alt]" maxlength="160" required>
                </div>
                <div class="row g-3">
                    <div class="col-12 col-lg-6">
                        <label class="form-label" for="banner-desktop-__INDEX__">Desktop image</label>
                        <input class="form-control" id="banner-desktop-__INDEX__" name="banners[__INDEX__][desktop_image]" type="file" accept="image/jpeg,image/png,image/webp" required data-banner-image-input>
                        <div class="form-text">Portrait layout, 900 x 1350 px recommended.</div>
                        <img class="border mt-3 rounded" alt="" style="display: none; height: 180px; max-width: 120px; object-fit: cover; width: 120px" data-banner-preview>
                    </div>
                    <div class="col-12 col-lg-6">
                        <label class="form-label" for="banner-mobile-__INDEX__">Mobile image (optional)</label>
                        <input class="form-control" id="banner-mobile-__INDEX__" name="banners[__INDEX__][mobile_image]" type="file" accept="image/jpeg,image/png,image/webp" data-banner-image-input>
                        <div class="form-text">Wide layout, 1200 x 480 px recommended. Desktop image is used if no mobile artwork is set.</div>
                        <img class="border mt-3 rounded" alt="" style="display: none; height: 100px; max-width: 250px; object-fit: cover; width: 250px" data-banner-preview>
                        <input type="hidden" name="banners[__INDEX__][remove_mobile_image]" value="0">
                    </div>
                </div>
            </section>
        </template>

        <div class="d-flex flex-wrap gap-2 mt-3">
            <button class="btn btn-outline-secondary" type="button" data-add-home-banner>Add banner</button>
            <button class="btn btn-accent" type="submit">Save carousel</button>
        </div>
    </form>

    <script>
        (function () {
            const list = document.querySelector('[data-home-banner-list]');
            const template = document.querySelector('#home-banner-template');
            const addButton = document.querySelector('[data-add-home-banner]');
            if (!list || !template || !addButton) {
                return;
            }

            const maximumBanners = 10;
            let nextIndex = Number(list.dataset.nextIndex);
            const refreshList = function () {
                list.querySelectorAll('[data-home-banner-item]').forEach(function (item, index) {
                    item.querySelector('h2').textContent = `Banner ${index + 1}`;
                });
                addButton.disabled = list.querySelectorAll('[data-home-banner-item]').length >= maximumBanners;
            };

            refreshList();
            addButton.addEventListener('click', function () {
                if (list.querySelectorAll('[data-home-banner-item]').length >= maximumBanners) {
                    return;
                }

                const markup = template.innerHTML.replace(/__INDEX__/g, String(nextIndex));
                nextIndex += 1;
                list.insertAdjacentHTML('beforeend', markup);
                list.dataset.nextIndex = String(nextIndex);
                refreshList();
            });

            list.addEventListener('click', function (event) {
                const button = event.target.closest('button');
                const item = button?.closest('[data-home-banner-item]');
                if (!button || !item) {
                    return;
                }

                if (button.matches('[data-remove-banner]')) {
                    item.remove();
                    refreshList();
                    return;
                }

                if (button.matches('[data-move-banner="up"]') && item.previousElementSibling) {
                    list.insertBefore(item, item.previousElementSibling);
                } else if (button.matches('[data-move-banner="down"]') && item.nextElementSibling) {
                    list.insertBefore(item.nextElementSibling, item);
                }
                refreshList();
            });

            list.addEventListener('change', function (event) {
                if (!event.target.matches('[data-banner-image-input]')) {
                    return;
                }

                const file = event.target.files[0];
                const preview = event.target.closest('.col-12').querySelector('[data-banner-preview]');
                if (file && preview) {
                    preview.src = URL.createObjectURL(file);
                    preview.style.display = 'block';
                }
            });
        })();
    </script>
@endsection
