@extends('layouts.staff')
@section('title',$title)
@section('content')
<h1 class="h4">{{ $title }}</h1>
<p class="text-muted">仅显示岗位授权的数据。本页为只读查询，金额为原始明细小计，不含附加费用、退款或收付款冲销。</p>
@if($type['warehouse'])<p class="small text-muted">现有销售及采购单据均在默认仓记账，仅该仓数据权限可查询其单据。</p>@endif
<div class="card"><div class="table-responsive"><table class="table mb-0">
<thead class="thead-light"><tr><th>单据编号</th><th>日期</th><th>单据状态</th><th>付款状态</th><th class="text-right">明细小计</th></tr></thead>
<tbody>
@forelse($documents as $doc)
<tr><td>#{{ $doc->id }}</td><td>{{ $doc->date ?? '—' }}</td><td>{{ ['progress'=>'草稿','closed'=>'已完成','created'=>'已完成'][$doc->creation_status] ?? ($doc->creation_status ?? '未设置') }}</td><td>{{ ['paid'=>'已付','partially_paid'=>'部分付款','pending'=>'待付款'][$doc->payment_status] ?? ($doc->payment_status ?? '未设置') }}</td><td class="text-right">{{ number_format((float)$doc->subtotal,2) }}</td></tr>
@empty
<tr><td colspan="5" class="text-center py-4 text-muted">暂无授权范围内的单据</td></tr>
@endforelse
</tbody></table></div><div class="card-body pb-0">{{ $documents->links() }}</div></div>
@endsection
