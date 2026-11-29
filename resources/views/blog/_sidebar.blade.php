@if (($showSearchForm ?? false) || $recentBlogPosts->isNotEmpty() || $sidebarBlocks->isNotEmpty())
    <aside class="sidebar" aria-label="{{ __('store.blog_sidebar') }}">
        @if ($showSearchForm ?? false)
            <section class="sidebar-item search">
                <form id="search_form" name="gs" method="GET" action="{{ route('blog.posts') }}">
                    <input type="text" name="q" class="searchText" value="{{ request()->query('q', '') }}" placeholder="{{ __('store.search') }}" autocomplete="off" aria-label="{{ __('store.search') }}">
                </form>
            </section>
        @endif

        @if ($recentBlogPosts->isNotEmpty())
            <section class="sidebar-item recent-posts">
                <div class="sidebar-heading">
                    <h2>{{ __('store.blog_latest') }}</h2>
                </div>
                <div class="content">
                    <ul>
                        @foreach ($recentBlogPosts as $recentBlogPost)
                            <li>
                                <a href="{{ route('blog.show', ['locale' => $recentBlogPost->locale, 'blogPost' => $recentBlogPost->slug]) }}">
                                    <h5>{{ $recentBlogPost->title }}</h5>
                                    <span><time datetime="{{ $recentBlogPost->published_at->toAtomString() }}">{{ $recentBlogPost->published_at->format('M j, Y') }}</time></span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </section>
        @endif

        @foreach ($sidebarBlocks as $block)
            <section @class([
                'sidebar-item',
                'categories' => in_array($block->type, [
                    \App\Models\BlogSidebarBlock::TYPE_BLOG_CATEGORIES,
                    \App\Models\BlogSidebarBlock::TYPE_GAME_CATEGORIES,
                    \App\Models\BlogSidebarBlock::TYPE_ITEM_CATEGORIES,
                ], true),
            ])>
                <div class="sidebar-heading">
                    <h2>{{ $block->title }}</h2>
                </div>

                @if ($block->type === \App\Models\BlogSidebarBlock::TYPE_PRODUCT && $block->product)
                    <a class="blog-sidebar-product" href="{{ route('product-details.show', ['product' => $block->product->slug]) }}">
                        @if ($block->product->image)
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($block->product->image) }}" alt="" loading="lazy">
                        @endif
                        <span>{{ $block->product->localizedName() }}</span>
                        <span class="blog-sidebar-link">{{ __('store.view_product', ['product' => $block->product->localizedName()]) }} →</span>
                    </a>
                @elseif ($block->type === \App\Models\BlogSidebarBlock::TYPE_POSTER && $block->image_path)
                    @if ($block->link_url)
                        <a class="blog-sidebar-poster" href="{{ $block->link_url }}" target="_blank" rel="noopener noreferrer">
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($block->image_path) }}" alt="{{ $block->title }}" loading="lazy">
                        </a>
                    @else
                        <div class="blog-sidebar-poster">
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($block->image_path) }}" alt="{{ $block->title }}" loading="lazy">
                        </div>
                    @endif
                @elseif ($block->type === \App\Models\BlogSidebarBlock::TYPE_BLOG_CATEGORIES)
                    <div class="content">
                        <ul class="blog-sidebar-links">
                            @foreach ($sidebarBlogCategories as $category)
                                <li><a href="{{ route('blog.categories.show', $category->slug) }}">{{ $category->name }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                @elseif ($block->type === \App\Models\BlogSidebarBlock::TYPE_GAME_CATEGORIES)
                    <div class="content">
                        <ul class="blog-sidebar-links">
                            @foreach ($sidebarGameCategories as $category)
                                <li><a href="{{ route('shop.category', ['game' => $category->slug]) }}">{{ $category->name }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                @elseif ($block->type === \App\Models\BlogSidebarBlock::TYPE_ITEM_CATEGORIES)
                    <div class="content">
                        <ul class="blog-sidebar-links">
                            @foreach ($sidebarItemCategories as $category)
                                <li><a href="{{ route('shop', ['item_category' => $category->slug]) }}">{{ $category->localizedName() }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </section>
        @endforeach
    </aside>
@endif
