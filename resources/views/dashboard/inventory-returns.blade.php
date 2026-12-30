@extends(auth()->user()->role === 'admin' ? 'layouts.app' : 'layouts.staff')
@section('content')
<main class="container py-4">
  @if($canViewStock)<a href="{{ route('inventory.warehouses') }}">← 返回仓库与库存</a>@elseif(!$admin)<a href="{{ route('staff.index') }}">← 返回岗位工作台</a>@endif
  <h1 class="h3 mt-3">销售与采购退货</h1>
  <p>销售退货把货品加回实际收货仓；采购退货从实际发货仓扣减。每笔退货必须关联已完成的原单明细。</p>
  <p class="text-muted">旧版原单可能没有逐笔库存流水。若商品曾更换基础商品或计量换算，请先核对原单与实际退货件数，再确认过账。</p>
  <div class="alert alert-info">这里只登记货物。不会自动退款、冲减应收应付或更改原单金额；请按退货单号另行核对财务。</div>
  @if(session('return_status'))<p class="alert alert-success" role="status">{{ session('return_status') }}</p>@endif
  @if($errors->any())<div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

  <section class="card card-body mb-3" aria-labelledby="lookup">
    <h2 id="lookup" class="h5">查找原单</h2>
    <form method="get" action="{{ route('inventory.returns.index') }}" class="form-inline">
      <label for="return-warehouse">实际收发仓库</label>
      <select id="return-warehouse" name="warehouse_id" class="form-control mx-2">
        @foreach($warehouses as $w)<option value="{{ $w->id }}" @selected($w->id == $warehouse->id)>{{ $w->name }}</option>@endforeach
      </select>
      <label for="kind">业务类型</label>
      <select id="kind" name="kind" class="form-control mx-2">
        <option value="sale" @selected($kind === 'sale')>销售退货（入库）</option>
        <option value="purchase" @selected($kind === 'purchase')>采购退货（出库）</option>
      </select>
      <label for="document_id">原单号</label>
      <input class="form-control mx-2" type="number" min="1" name="document_id" id="document_id" value="{{ $docId }}">
      <button class="btn btn-primary" type="submit">查询明细</button>
    </form>
    <div class="mt-3">
      @foreach(['sale'=>'最近销售单','purchase'=>'最近采购单'] as $k=>$label)
        <div>{{ $label }}：
          @forelse($recent[$k] as $number)
            <a class="mr-2" href="{{ route('inventory.returns.index',['kind'=>$k,'document_id'=>$number,'warehouse_id'=>$warehouse->id]) }}">#{{ $number }}</a>
          @empty 暂无已完成单据 @endforelse
        </div>
      @endforeach
    </div>
  </section>
  @if($docId && ! $head)
    <p class="alert alert-warning">未找到已完成的原单。请核对单号和业务类型，草稿不能退货。</p>
  @elseif($head)
    <section class="card card-body mb-3" aria-labelledby="items">
      <h2 class="h5" id="items">{{ $kind === 'sale' ? '销售单' : '采购单' }} #{{ $docId }} 的商品明细</h2>
      @forelse($lines as $line)
        @php($remaining = max(0, round($line->quantity - $line->returned, 2)))
        <article class="border-top py-3">
          <h3 class="h6">{{ $line->name }} <small>明细 #{{ $line->line_id }}</small></h3>
          <p>原单数量 {{ $line->quantity }} {{ $line->unit }} · {{ $admin ? '已退' : '本仓已退' }} {{ $line->returned }} @if($admin)· 可退 <strong>{{ $remaining }}</strong>@else · 跨仓累计可退量在过账时核对 @endif · 原单单价 {{ $line->unit_price ?? '未记录' }}</p>
          @if($canPost && $remaining > 0)
            <form method="post" action="{{ route('inventory.returns.store') }}">
              @csrf
              <input type="hidden" name="operation_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
              <input type="hidden" name="kind" value="{{ $kind }}">
              <input type="hidden" name="document_id" value="{{ $docId }}">
              <input type="hidden" name="line_id" value="{{ $line->line_id }}">
              <div class="form-row align-items-end">
                <label class="col-md-3">实际{{ $kind === 'sale' ? '收货' : '发货' }}仓库
                  @if($admin)<select name="warehouse_id" class="form-control" required>
                    @foreach($warehouses as $w)<option value="{{ $w->id }}" @selected($w->id == $warehouse->id)>{{ $w->name }}{{ $w->is_default ? '（默认）' : '' }}</option>@endforeach
                  </select>@else
                    <input type="hidden" name="warehouse_id" value="{{ $warehouse->id }}">
                    <span class="form-control-plaintext">{{ $warehouse->name }}</span>
                  @endif
                </label>
                <label class="col-md-2">本次退货数量
                  <input type="number" step="0.01" min="0.01" max="{{ $remaining }}" name="quantity" class="form-control" required>
                </label>
                <label class="col-md-5">退货原因
                  <input type="text" maxlength="200" name="reason" class="form-control" required placeholder="例如：客户退回未使用商品">
                </label>
                <div class="col-md-2 mb-2"><button type="submit" class="btn btn-primary">确认{{ $kind === 'sale' ? '退货入库' : '退货出库' }}</button></div>
              </div>
            </form>
          @elseif($remaining <= 0)
            <p class="text-muted mb-0">本明细已全部退货。</p>
          @else
            <p class="text-muted mb-0">当前岗位仅可查看此原单。</p>
          @endif
        </article>
      @empty<p>此原单没有可显示的商品明细。</p>@endforelse
      @if($lines->hasPages())
        <nav aria-label="明细翻页">@if($lines->previousPageUrl())<a href="{{ $lines->previousPageUrl() }}">上一页明细</a>@endif
          @if($lines->nextPageUrl())<a href="{{ $lines->nextPageUrl() }}">下一页明细</a>@endif</nav>
      @endif
    </section>
  @endif
  <section class="card card-body" aria-labelledby="history">
    <h2 id="history" class="h5">退货记录</h2>
    <div class="table-responsive">
      <table class="table table-sm"><thead><tr><th>退货单号</th><th>时间</th><th>原单 / 明细</th><th>商品</th><th>退货数量</th><th>实际仓库</th><th>原因</th></tr></thead><tbody>
        @forelse($history as $r)
          <tr><td>#{{ $r->id }}</td><td>{{ $r->created_at }}</td>
            <td><a href="{{ route('inventory.returns.index',['kind'=>$r->kind,'document_id'=>$r->document_id,'warehouse_id'=>$r->warehouse_id]) }}">{{ $r->kind === 'sale' ? '销售' : '采购' }} #{{ $r->document_id }}</a> / #{{ $r->sale_invoice_item_id ?? $r->purchase_item_id }}</td>
            <td>{{ $r->product_name }}</td><td>{{ $r->quantity }} {{ $r->unit }}</td><td>{{ $r->warehouse_name }}</td><td>{{ $r->reason }}</td></tr>
        @empty<tr><td colspan="7">尚无退货记录。</td></tr>@endforelse
      </tbody></table>
    </div>
    @if($history->hasPages())
      <nav aria-label="退货记录翻页">@if($history->previousPageUrl())<a href="{{ $history->previousPageUrl() }}">上一页记录</a>@endif
        @if($history->nextPageUrl())<a href="{{ $history->nextPageUrl() }}">下一页记录</a>@endif</nav>
    @endif
  </section>
</main>
@endsection
