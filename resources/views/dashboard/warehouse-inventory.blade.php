@extends(auth()->user()->role === 'admin' ? 'layouts.app' : 'layouts.staff')
@section('content')
@php
    $mode = request()->query('mode');
    $mode = is_string($mode) && isset($modes[$mode]) ? $mode : array_key_first($modes);
    $url = fn ($params = []) => route('inventory.warehouses', array_merge([
        'warehouse_id' => $warehouse->id, 'q' => $keyword ?: null, 'type' => $type ?: null,
        'stock_page' => $products->currentPage(), 'ledger_page' => $movements->currentPage()
    ], $params));
    $qty = static function ($value) {
        $value = (string) ($value ?? '0');
        return str_contains($value, '.') ? rtrim(rtrim($value, '0'), '.') : $value;
    };
    $oldText = fn ($name) => is_scalar(old($name)) ? old($name) : '';
    $references = ['inventory_return'=>'退货单', 'purchase'=>'采购单', 'sale_invoice'=>'销售单', 'expense'=>'支出单', 'purchase_item'=>'采购行', 'sale_item'=>'销售行', 'sale_invoice_item'=>'销售行', 'warehouse'=>'调入仓', 'stock_movement'=>'调出流水', 'product'=>'商品'];
@endphp
<main class="container-fluid py-4 px-md-3">
    <header class="d-flex flex-wrap align-items-start justify-content-between mb-3">
        <div>
            <div class="small text-muted mb-1">商品与进销存 / 库存管理</div>
            <h1 class="h3 mb-1">仓库作业台</h1>
            <p class="text-muted mb-2">按仓库查看结存，记录商品的每一次流转。</p>
        </div>
        <nav aria-label="库存相关功能" class="mb-2">
            @if($canViewReturns)<a class="btn btn-outline-primary btn-sm" href="{{ route('inventory.returns.index') }}">按原单退货</a>@endif
            <a class="btn btn-outline-secondary btn-sm" href="{{ $admin ? route('dashboard-inventory') : route('staff.index') }}">{{ $admin ? '返回库存总览' : '返回岗位工作台' }}</a>
        </nav>
    </header>
    @if (session('inventory_status'))
        <div class="alert alert-success" role="status">{{ session('inventory_status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger" role="alert"><strong>本次操作未记账。</strong>
            <ul class="mb-0 mt-1">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <section class="card mb-3" aria-label="仓库与查询条件">
        <div class="card-body">
            <form method="get" action="{{ route('inventory.warehouses') }}">
                <div class="form-row align-items-end">
                    <div class="form-group col-lg-4 col-md-6">
                        <label for="warehouse-id">当前仓库</label>
                        <select name="warehouse_id" id="warehouse-id" class="form-control">
                            @foreach ($warehouses as $w)
                                <option value="{{ $w->id }}" @selected($w->id == $warehouse->id)>{{ $w->name }} · {{ $w->code }}{{ $w->is_default ? '（默认）' : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group col-lg-3 col-md-6">
                        <label for="warehouse-search">商品名称或编号</label>
                        <input type="search" id="warehouse-search" class="form-control" name="q" maxlength="100" value="{{ $keyword }}" placeholder="例如：无线鼠标">
                    </div>
                    <div class="form-group col-lg-3 col-md-6">
                        <label for="movement-type">流水类型</label>
                        <select name="type" id="movement-type" class="form-control">
                            <option value="">全部流水</option>
                            @foreach ($types as $key => $label)<option value="{{ $key }}" @selected($type === $key)>{{ $label }}</option>@endforeach
                        </select>
                    </div>
                    <div class="form-group col-lg-2 col-md-6"><button class="btn btn-primary" type="submit">查询</button>
                        <a class="btn btn-link px-1" href="{{ route('inventory.warehouses', ['warehouse_id'=>$warehouse->id]) }}">重置</a>
                    </div>
                </div>
            </form>
            @if($canManageWarehouse)
            <details @if ($errors->has('code') || $errors->has('name')) open @endif>
                <summary class="text-primary">新建仓库</summary>
                <form class="mt-3" action="{{ route('inventory.warehouses.store') }}" method="post">
                    @csrf
                    <div class="form-row align-items-end">
                        <div class="col-md-4 form-group"><label for="new-warehouse-code">仓库编码</label>
                            <input class="form-control" id="new-warehouse-code" name="code" required maxlength="32" pattern="[A-Za-z0-9][A-Za-z0-9_\-]{0,31}" placeholder="例如：SH-02" value="{{ $oldText('code') }}"></div>
                        <div class="col-md-4 form-group"><label for="new-warehouse-name">仓库名称</label>
                            <input class="form-control" id="new-warehouse-name" name="name" required maxlength="80" placeholder="例如：上海周转仓" value="{{ $oldText('name') }}"></div>
                        <div class="col-md-4 form-group"><button type="submit" class="btn btn-outline-primary">建立仓库</button></div>
                    </div>
                    <p class="text-muted small mb-0">新仓初始库存为零。可从其他仓调入，也可按实际收货数量入库。</p>
                </form>
            </details>
            @endif
        </div>
    </section>

    <section class="card mb-3" aria-labelledby="warehouse-stock-title">
        <div class="card-body pb-2">
            <h2 class="h5" id="warehouse-stock-title">{{ $warehouse->name }} · 商品结存</h2>
            <p class="small text-muted mb-1">本仓数量按商品的库存单位计量。@if($admin)全仓合计用于和库存总览核对。@endif</p>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-hover mb-0"><thead class="thead-light">
                <tr><th scope="col">商品</th><th scope="col">单位</th><th scope="col" class="text-right">本仓结存</th>@if($admin)<th scope="col" class="text-right">全仓合计</th>@endif<th scope="col" class="text-right pr-3">操作</th></tr>
            </thead><tbody>
            @forelse ($products as $p)
                <tr @if($selected && $selected->product_id == $p->product_id) class="table-active" @endif>
                    <th scope="row"><span class="text-muted small">#{{ $p->product_id }}</span> {{ $p->name }}</th>
                    <td>{{ $p->inventory_unit === 'pcs' ? '件' : $p->inventory_unit }}</td>
                    <td class="text-right">{{ $qty($p->warehouse_quantity) }}</td>@if($admin)<td class="text-right">{{ $qty($p->stock_count) }}</td>@endif
                    <td class="text-right pr-3">@if($modes)<a href="{{ $url(['item'=>$p->product_id,'mode'=>array_key_first($modes)]) }}#stock-operation" aria-label="对{{ $p->name }}办理库存作业">办理作业</a>@else 只读 @endif</td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted py-3">没有符合条件的库存商品。请检查筛选条件，或在商品管理中启用库存跟踪。</td></tr>
            @endforelse
            </tbody></table>
        </div>
        <div class="card-footer bg-white d-flex flex-wrap align-items-center justify-content-between">
            <span class="small text-muted">共 {{ $products->total() }} 种商品 · 第 {{ $products->currentPage() }} / {{ $products->lastPage() }} 页</span>
            <nav aria-label="商品翻页">@if($products->previousPageUrl())<a class="mr-2" href="{{ $products->previousPageUrl() }}">上一页</a>@endif @if($products->nextPageUrl())<a href="{{ $products->nextPageUrl() }}">下一页</a>@endif</nav>
        </div>
    </section>

    @if ($selected && $modes)
    <section class="card mb-3 border-primary" id="stock-operation" aria-labelledby="stock-operation-title">
        <div class="card-body">
            <h2 id="stock-operation-title" class="h5">{{ $selected->name }} · {{ $warehouse->name }}</h2>
            <p class="text-muted">账面结存：<strong>{{ $qty($selected->warehouse_quantity) }} {{ $selected->inventory_unit === 'pcs' ? '件' : $selected->inventory_unit }}</strong></p>
            <nav class="mb-3" aria-label="选择作业类型">
                @foreach ($modes as $key => $label)
                    <a href="{{ $url(['item'=>$selected->product_id, 'mode'=>$key]) }}#stock-operation" class="mb-1 btn btn-sm {{ $key === $mode ? 'btn-primary' : 'btn-outline-primary' }}" @if($key === $mode) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>
            @if ($mode === 'transfer' && $transferTargets->isEmpty())
                <p class="alert alert-info mb-0">没有可调入的仓库。调出仓和调入仓须由同一岗位授权。</p>
            @else
                <form method="post" action="{{ route('inventory.movements.store') }}">
                    @csrf
                    <input type="hidden" name="warehouse_id" value="{{ $warehouse->id }}">
                    <input type="hidden" name="product_id" value="{{ $selected->product_id }}">
                    <input type="hidden" name="kind" value="{{ $mode }}">
                    <input type="hidden" name="operation_key" value="{{ \Illuminate\Support\Str::uuid() }}">
                    @if ($mode === 'count')
                        <input type="hidden" name="expected_quantity" value="{{ $selected->warehouse_quantity }}">
                        <p class="alert alert-info">填写实际点到的总数，不是差额。系统会保存账面数、差额及盘后数。若其他人在此期间记账，本次盘点不会覆盖新库存。</p>
                    @elseif ($mode === 'transfer')
                        <p class="text-muted small">一次提交同时记录调出和调入，全仓合计不变。</p>
                    @else
                        <p class="text-muted small">仅用于没有采购单或销售单的库存调整。已由业务单据记账的数量请勿重复录入。</p>
                    @endif
                    <div class="form-row">
                        @if ($mode === 'transfer')
                        <div class="form-group col-md-4"><label for="to-warehouse">调入仓库</label>
                            <select id="to-warehouse" name="to_warehouse_id" class="form-control" required>
                                <option value="">请选择调入仓</option>
                                @foreach ($transferTargets as $w)
                                    <option value="{{ $w->id }}" @selected($oldText('to_warehouse_id') == $w->id)>{{ $w->name }} · {{ $w->code }}</option>
                                @endforeach
                            </select>
                        </div>
                        @endif
                        <div class="form-group col-md-3"><label for="stock-quantity">{{ $mode === 'count' ? '实盘总数' : $modes[$mode].'数量' }}</label>
                            <input type="number" id="stock-quantity" class="form-control" name="quantity" min="{{ $mode === 'count' ? '0' : '0.01' }}" max="999999999999.99" step="0.01" required value="{{ $mode === 'count' && (string)$oldText('expected_quantity') !== (string)$selected->warehouse_quantity ? '' : $oldText('quantity') }}"></div>
                        <div class="form-group col-md"><label for="stock-reason">业务事由</label>
                            <input type="text" id="stock-reason" name="reason" class="form-control" maxlength="200" required placeholder="{{ $mode === 'count' ? '例如：月末实盘复核' : '填写原因，便于之后核对' }}" value="{{ $oldText('reason') }}"></div>
                    </div>
                    <button class="btn btn-primary" type="submit">确认{{ $modes[$mode] }}并记账</button>
                </form>
            @endif
        </div>
    </section>
    @endif

    <section class="card mb-3" aria-labelledby="movement-log">
        <div class="card-body pb-2">
            <h2 id="movement-log" class="h5 mb-1">{{ $warehouse->name }} · 库存流水</h2>
            <p class="small text-muted mb-1">按最新记账顺序排列；盘点差额为「变动」列，调拨分别在两个仓库留痕。</p>
        </div>
        <div class="table-responsive"><table class="table table-sm mb-0"><thead class="thead-light">
            <tr><th>记账时间 / 流水号</th><th>商品 / 操作</th><th class="text-right">记账前</th><th class="text-right">变动</th><th class="text-right">记账后</th><th>事由 / 来源</th><th>操作人</th></tr>
        </thead><tbody>
            @forelse ($movements as $m)
                <tr>
                    <td class="text-nowrap">{{ $m->created_at }}<br><small class="text-muted">#{{ $m->id }}</small></td>
                    <td>{{ $m->product_name ?? '商品 #'.$m->product_id }}<br><small>{{ $types[$m->type] ?? $m->type }}</small></td>
                    <td class="text-right">{{ $qty($m->before_quantity) }}</td><td class="text-right font-weight-bold">{{ $m->delta > 0 ? '+' : '' }}{{ $qty($m->delta) }}</td><td class="text-right">{{ $qty($m->after_quantity) }}</td>
                    <td style="overflow-wrap:anywhere">{{ $m->reason ?? '关联业务流水' }}
                        @if ($admin && $m->reference_type)<br><small class="text-muted">{{ $references[$m->reference_type] ?? '关联业务' }}{{ $m->reference_id ? ' #'.$m->reference_id : '' }}</small>@endif
                    </td><td>{{ $m->actor_name ?? ($m->actor_id ? '用户 #'.$m->actor_id : '系统') }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-muted text-center py-3">当前仓库及筛选条件下没有流水。</td></tr>
            @endforelse
        </tbody></table></div>
        <div class="card-footer bg-white d-flex flex-wrap justify-content-between">
            <span class="small text-muted">共 {{ $movements->total() }} 笔流水 · 第 {{ $movements->currentPage() }} / {{ $movements->lastPage() }} 页</span>
            <nav aria-label="流水翻页">@if($movements->previousPageUrl())<a class="mr-2" href="{{ $movements->previousPageUrl() }}#movement-log">上一页</a>@endif @if($movements->nextPageUrl())<a href="{{ $movements->nextPageUrl() }}#movement-log">下一页</a>@endif</nav>
        </div>
    </section>
</main>
@endsection
