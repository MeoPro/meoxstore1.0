@extends('admin.layout')

@section('title', 'SEO Templates')

@section('content')
    <div class="page-heading">
        <div>
            <h1>SEO templates</h1>
            <p class="text-muted mb-0">Set the final fallback for product titles and descriptions. Category-specific templates are configured in each game, item category, or subcategory form.</p>
        </div>
    </div>

    <form class="panel p-4" method="POST" action="{{ route('admin.seo-settings.update') }}">
        @csrf
        @method('PUT')
        <div class="row g-3">
            <div class="col-12">
                <label class="form-label" for="seo_templates_product_title">Global product meta title</label>
                <input class="form-control @error('seo_templates.product_title') is-invalid @enderror" id="seo_templates_product_title" name="seo_templates[product_title]" value="{{ old('seo_templates.product_title', $templates['product_title']) }}" maxlength="255" list="seo-template-placeholders" data-seo-template-input="product-title" required>
                <div class="form-text">Preview: <span data-seo-template-preview="product-title"></span></div>
                @error('seo_templates.product_title')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12">
                <label class="form-label" for="seo_templates_product_description">Global product meta description</label>
                <textarea class="form-control @error('seo_templates.product_description') is-invalid @enderror" id="seo_templates_product_description" name="seo_templates[product_description]" rows="3" maxlength="320" data-seo-template-input="product-description" required>{{ old('seo_templates.product_description', $templates['product_description']) }}</textarea>
                <div class="form-text">Preview: <span data-seo-template-preview="product-description"></span></div>
                @error('seo_templates.product_description')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            @include('admin.seo-settings._placeholders')
            <div class="col-12 d-flex gap-2 pt-2">
                <button class="btn btn-accent" type="submit">Save SEO templates</button>
            </div>
        </div>
    </form>
@endsection
