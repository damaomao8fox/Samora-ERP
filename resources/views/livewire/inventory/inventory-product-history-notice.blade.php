<div class="alert alert-info" role="status">
    <h2 class="h5">{{ $product->name }}</h2>
    <p>此商品缺少旧版库存明细所需的跟踪设置或期初资料，无法根据历史购销单据推算结存。</p>
    <a class="alert-link" href="{{ route('inventory.warehouses', ['item'=>$product->product_id, 'q'=>$product->product_id]) }}">查看分仓结存及库存流水</a>
</div>
