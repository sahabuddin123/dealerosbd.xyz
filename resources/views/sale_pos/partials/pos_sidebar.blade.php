<!-- POS Product Catalog & Fast Filtering -->
<div class="pos-catalog-header">
    <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px;">
        <!-- Segmented Tab Switcher -->
        <div class="pos-nav-tabs-segmented" style="flex: 1;">
            <button type="button" class="tab-btn active" id="tab_categories_btn" onclick="switchCatalogTab('categories')">
                <i class="fa fa-th-large text-primary"></i> @lang('category.category')
            </button>
            <button type="button" class="tab-btn" id="tab_brands_btn" onclick="switchCatalogTab('brands')">
                <i class="fa fa-tags text-success"></i> @lang('brand.brands')
            </button>
        </div>

        @if (!empty($featured_products))
            <button type="button" class="pos-btn-tool" id="show_featured_products" style="height: 32px; padding: 0 8px; font-size: 11px; color: #2563eb;">
                <i class="fa fa-star text-warning"></i> Featured
            </button>
        @endif
    </div>

    <!-- Category Filter Chips Bar -->
    <div id="catalog_categories_bar" class="pos-filter-chips-bar">
        <span class="pos-filter-chip active main-category" data-value="all" data-parent="0">All Categories</span>
        @if (!empty($categories))
            @foreach ($categories as $category)
                <span class="pos-filter-chip main-category" data-value="{{ $category['id'] }}" data-parent="0">
                    {{ $category['name'] }}
                </span>
            @endforeach
        @endif
    </div>

    <!-- Brands Filter Chips Bar (hidden by default until tab selected) -->
    <div id="catalog_brands_bar" class="pos-filter-chips-bar" style="display: none;">
        <span class="pos-filter-chip active product_brand" data-value="all">All Brands</span>
        @if (!empty($brands))
            @foreach ($brands as $key => $brand)
                @if($key !== 'all')
                    <span class="pos-filter-chip product_brand" data-value="{{ $key }}">
                        {{ $brand }}
                    </span>
                @endif
            @endforeach
        @endif
    </div>
</div>

<div class="row" id="featured_products_box" style="display: none;">
    @if (!empty($featured_products))
        @include('sale_pos.partials.featured_products')
    @endif
</div>

<!-- Scrollable Product Catalog Grid -->
<div class="pos-product-grid-wrap">
    <input type="hidden" id="suggestion_page" value="1">
    <input type="hidden" id="selected_category" value="all">
    <input type="hidden" id="selected_brand" value="all">

    <div id="product_list_body" class="pos-product-grid"></div>

    <div class="col-md-12 text-center" id="suggestion_page_loader" style="display: none; padding: 20px;">
        <i class="fa fa-spinner fa-spin fa-2x text-primary"></i>
    </div>
</div>
