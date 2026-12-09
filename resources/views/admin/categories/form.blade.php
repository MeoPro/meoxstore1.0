@extends('admin.layout')

@section('title', $title)

@section('content')
    @php($selectedParentCategoryId = old('parent_id', $category->parent_id ?? ''))
    <div class="page-heading">
        <div><h1>{{ $title }}</h1></div>
        <a class="btn btn-light border" href="{{ route($routePrefix.'.index') }}">Back to list</a>
    </div>

    <form class="panel p-4" method="POST" enctype="multipart/form-data" action="{{ $category->exists ? route($routePrefix.'.update', $category) : route($routePrefix.'.store') }}">
        @csrf
        @if ($category->exists)
            @method('PUT')
        @endif
        <div class="row g-3" style="max-width: 720px">
            <div class="col-12">
                <label class="form-label" for="name">Name</label>
                <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $category->name) }}" required maxlength="255" autofocus>
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12">
                <label class="form-label" for="meta_description">SEO meta description <span class="text-muted">(optional)</span></label>
                <textarea class="form-control @error('meta_description') is-invalid @enderror" id="meta_description" name="meta_description" rows="3" maxlength="320">{{ old('meta_description', $category->meta_description) }}</textarea>
                <div class="form-text">
                    Used for search results when this game, category, or subcategory is selected. Leave blank for an automatic description.
                    @if ($categoryType === 'item')
                        Category-page placeholders <code>[kategori item]</code>, <code>[nama produk]</code>, and <code>[nama game]</code> are supported. Product metadata uses the SEO templates below, not this category description.
                    @endif
                </div>
                @error('meta_description')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12">
                <h2 class="fs-6 fw-semibold mb-1">SEO templates</h2>
                <p class="form-text">These templates control this category page and can be used as product metadata fallbacks. Leave either field blank to continue to the next fallback level.</p>
            </div>
            <div class="col-12">
                <label class="form-label" for="seo_title_template">Meta title template <span class="text-muted">(optional)</span></label>
                <input class="form-control @error('seo_title_template') is-invalid @enderror" id="seo_title_template" name="seo_title_template" value="{{ old('seo_title_template', $category->seo_title_template) }}" maxlength="255" list="seo-template-placeholders" data-seo-template-input="category-title">
                <div class="form-text">Preview: <span data-seo-template-preview="category-title"></span></div>
                @error('seo_title_template')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12">
                <label class="form-label" for="seo_description_template">Meta description template <span class="text-muted">(optional)</span></label>
                <textarea class="form-control @error('seo_description_template') is-invalid @enderror" id="seo_description_template" name="seo_description_template" rows="3" maxlength="320" list="seo-template-placeholders" data-seo-template-input="category-description">{{ old('seo_description_template', $category->seo_description_template) }}</textarea>
                <div class="form-text">Preview: <span data-seo-template-preview="category-description"></span></div>
                @error('seo_description_template')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            @include('admin.seo-settings._placeholders')
            @if ($categoryType === 'item')
                <div class="col-12 col-md-6">
                    <label class="form-label" for="game_category_id">Game</label>
                    <select class="form-select @error('game_category_id') is-invalid @enderror" id="game_category_id" name="game_category_id" required>
                        <option value="">Choose a game</option>
                        @foreach ($gameCategories as $gameCategory)
                            <option value="{{ $gameCategory->id }}" @selected((string) old('game_category_id', $selectedGameCategoryId) === (string) $gameCategory->id)>{{ $gameCategory->name }}</option>
                        @endforeach
                    </select>
                    <div class="form-text">This category can be linked to multiple games.</div>
                    @error('game_category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label" for="parent_id">Parent item category <span class="text-muted">(optional)</span></label>
                    <select class="form-select @error('parent_id') is-invalid @enderror" id="parent_id" name="parent_id">
                        <option value="">Main category</option>
                        @foreach ($parentCategories as $parentCategory)
                            <option value="{{ $parentCategory->id }}" @selected((string) $selectedParentCategoryId === (string) $parentCategory->id)>
                                {{ $parentCategory->name }} ({{ $parentCategory->gameCategories->pluck('name')->join(', ') }})
                            </option>
                        @endforeach
                    </select>
                    <div class="form-text" data-subcategory-note hidden>Subcategories inherit the game association and pricing of their main category.</div>
                    @error('parent_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12" data-main-category-pricing>
                    <label class="form-label" for="bobux_type">Bobux pricing type</label>
                    <select class="form-select @error('bobux_type') is-invalid @enderror" id="bobux_type" name="bobux_type">
                        <option value="" @selected(old('bobux_type', $category->bobux_type ?? '') === '')>Regular product (IDR price)</option>
                        <option value="gift_ingame" @selected(old('bobux_type', $category->bobux_type ?? '') === 'gift_ingame')>Bobux gift in-game (rate-based)</option>
                        <option value="gamepass_5_days" @selected(old('bobux_type', $category->bobux_type ?? '') === 'gamepass_5_days')>Bobux Gamepass 5 days (separate rate)</option>
                        <option value="send" @selected(old('bobux_type', $category->bobux_type ?? '') === 'send')>Bobux via Send (separate rate)</option>
                        <option value="login" @selected(old('bobux_type', $category->bobux_type ?? '') === 'login')>Bobux via login (manual price and Bobux amount)</option>
                    </select>
                    <div class="form-text">Gift in-game, Gamepass, and via Send prices use their configured rates. Via login uses a manual IDR price and a Bobux amount entered for each variant.</div>
                    @error('bobux_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            @endif
            <div class="col-12 col-md-6">
                <label class="form-label" for="status">Status</label>
                <select class="form-select @error('status') is-invalid @enderror" id="status" name="status">
                    <option value="active" @selected(old('status', $category->status ?? 'active') === 'active')>Active</option>
                    <option value="inactive" @selected(old('status', $category->status ?? 'active') === 'inactive')>Inactive</option>
                </select>
                @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12">
                <label class="form-label" for="image">{{ ucfirst($categoryType) }} category image</label>
                @if ($category->image)
                    <div class="mb-2"><img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($category->image) }}" alt="{{ $category->name }}" style="height: 100px; max-width: 180px; object-fit: cover; border-radius: 8px;"></div>
                @endif
                <input class="form-control @error('image') is-invalid @enderror" id="image" name="image" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                <div class="form-text">Optional. JPG, PNG, or WebP; maximum 2 MB.</div>
                @error('image')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12 d-flex gap-2 pt-2">
                <button class="btn btn-accent" type="submit">{{ $category->exists ? 'Save changes' : 'Create category' }}</button>
                <a class="btn btn-light border" href="{{ route($routePrefix.'.index') }}">Cancel</a>
            </div>
        </div>
    </form>
    @if ($categoryType === 'item')
        <script>
            (() => {
                const parentSelect = document.getElementById('parent_id');
                const pricingSettings = document.querySelector('[data-main-category-pricing]');
                const subcategoryNote = document.querySelector('[data-subcategory-note]');
                const syncParentCategoryFields = () => {
                    const isSubcategory = parentSelect.value !== '';
                    pricingSettings.hidden = isSubcategory;
                    subcategoryNote.hidden = !isSubcategory;
                };

                parentSelect.addEventListener('change', syncParentCategoryFields);
                syncParentCategoryFields();
            })();
        </script>
    @endif
@endsection
