@forelse($products as $product)
    @php
        $price = $product->selling_price;
        $active_tier = 'TP';
        if (!empty($product->tp) && $product->tp > 0) {
            $price = $product->tp;
            $active_tier = 'TP';
        } elseif (!empty($product->mrp) && $product->mrp > 0) {
            $price = $product->mrp;
            $active_tier = 'MRP';
        }
        
        $stock_qty = (float)($product->qty_available ?? 0);
        $unit_str = $product->unit ?? 'pcs';
        $stock_formatted = (floor($stock_qty) == $stock_qty) ? (int)$stock_qty : number_format($stock_qty, 2, '.', ',');
        
        if ($stock_qty > 10) {
            $stock_class = 'stock-in';
            $stock_label = $stock_formatted . ' ' . $unit_str . ' in stock';
        } elseif ($stock_qty > 0 && $stock_qty <= 10) {
            $stock_class = 'stock-low';
            $stock_label = $stock_formatted . ' ' . $unit_str . ' (Low)';
        } elseif ($stock_qty == 0) {
            $stock_class = 'stock-zero';
            $stock_label = '0 ' . $unit_str . ' (Out of stock)';
        } else {
            $stock_class = 'stock-negative';
            $stock_label = $stock_formatted . ' ' . $unit_str . ' (Negative)';
        }
    @endphp

    <div class="pos-product-card product_box" data-variation_id="{{$product->id}}" title="{{$product->name}} @if($product->type == 'variable')- {{$product->variation}} @endif ({{$product->sub_sku}})">
        <!-- Live Accurate Stock Badge -->
        @if($product->enable_stock)
            <span class="card-stock-badge {{$stock_class}}">
                {{ $stock_label }}
            </span>
        @endif

        <!-- Product Image -->
        <div class="card-thumb" style="background-image: url(
            @if(count($product->media) > 0)
                '{{$product->media->first()->display_url}}'
            @elseif(!empty($product->product_image))
                '{{asset('/uploads/img/' . rawurlencode($product->product_image))}}'
            @else
                '{{asset('/img/default.png')}}'
            @endif
        );"></div>

        <!-- Product Details -->
        <div class="card-title">
            {{$product->name}}
            @if($product->type == 'variable')
                - {{$product->variation}}
            @endif
        </div>

        <div class="card-sku">
            SKU: {{$product->sub_sku}}
        </div>

        <!-- Dynamic Price -->
        <div class="card-price">
            @format_currency($price)
            <small style="font-size: 10px; font-weight: 700; color: #64748b;">/ {{$active_tier}}</small>
        </div>
    </div>
@empty
    <input type="hidden" id="no_products_found">
    <div style="grid-column: 1 / -1; padding: 40px 20px; text-align: center; color: #94a3b8;">
        <i class="fas fa-boxes fa-3x" style="color: #cbd5e1; margin-bottom: 10px;"></i>
        <div style="font-weight: 700; font-size: 14px; color: #64748b;">@lang('lang_v1.no_products_to_display')</div>
        <div style="font-size: 12px; color: #94a3b8;">Try changing company, category, or search filters.</div>
    </div>
@endforelse