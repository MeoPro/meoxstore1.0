<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    @foreach ($staticPages as $url)
        <url>
            <loc>{{ $url }}</loc>
        </url>
    @endforeach
    @foreach ($shopCategoryPages as $shopCategoryPage)
        <url>
            <loc>{{ $shopCategoryPage['url'] }}</loc>
            <lastmod>{{ $shopCategoryPage['updated_at']->toAtomString() }}</lastmod>
        </url>
    @endforeach
    @foreach ($products as $product)
        <url>
            <loc>{{ route('product-details.show', ['product' => $product->slug]) }}</loc>
            <lastmod>{{ $product->updated_at->toAtomString() }}</lastmod>
        </url>
    @endforeach
    @foreach ($blogPosts as $blogPost)
        <url>
            <loc>{{ route('blog.show', ['locale' => $blogPost->locale, 'blogPost' => $blogPost->slug]) }}</loc>
            <lastmod>{{ $blogPost->updated_at->toAtomString() }}</lastmod>
        </url>
    @endforeach
    @foreach ($blogCategories as $blogCategory)
        <url>
            <loc>{{ route('blog.categories.show', $blogCategory->slug) }}</loc>
            <lastmod>{{ $blogCategory->updated_at->toAtomString() }}</lastmod>
        </url>
    @endforeach
</urlset>
