@extends('dashboard.china-accounting.layout')
@section('title',$b->name.' · 人民币账簿')
@section('content')
@php
$money=fn($v)=>\App\Services\ChinaAccounting\FinancialReports::money((int)$v);
$link=fn($extra=[])=>route('cn.accounting.show',['book'=>$b->id,'period'=>$period]+$extra);
$status=['draft'=>'草稿','reviewed'=>'已审核','posted'=>'已记账','void'=>'已作废'];
$kind=['manual'=>'手工凭证','opening'=>'期初凭证','business'=>'业务模板','reversal'=>'冲销凭证'];
$tax=$b->taxpayer_type==='small'?'小规模纳税人':'一般纳税人';
$date=$period===now()->format('Y-m')?now()->toDateString():$period.'-01';
@endphp
<nav><a href="{{ route('cn.accounting.index') }}">← 中国财务账套</a><a href="{{ route('dashboard') }}">工作台</a></nav>
<h1>{{ $b->name }}</h1><p><span class="tag">小企业会计准则</span> {{ $tax }} · 人民币 CNY · {{ $b->start_date }} 启用</p>
<form method="get" action="{{ route('cn.accounting.show',$b->id) }}"><label>会计期间 <input type="month" min="{{ substr($b->start_date,0,7) }}" required name="period" value="{{ $period }}"></label><button>查看期间</button> <strong>{{ $closed?'已封账':'未封账' }}</strong></form>
<nav class="panel"><a href="#journal">凭证簿</a><a href="#editor">制单</a><a href="#reports">管理报表</a><a href="#partners">应收应付</a><a href="{{ route('china-vat.index',['book_id'=>$b->id,'month'=>$period]) }}">本账套增值税台账</a><a href="#trial">科目与试算平衡</a><a href="#close">结账</a></nav>
<section id="journal"><h2>{{ $period }} 凭证簿</h2><p class="muted">记账后才能计入账簿和报表。凭证保留制单、复核和记账账号标识。</p>
<div class="wrap"><table><thead><tr><th>凭证号</th><th>日期</th><th>摘要</th><th>类型</th><th>状态</th></tr></thead><tbody>
@forelse($vouchers as $v)<tr><td><a href="{{ $link(['voucher'=>$v->id]) }}#detail">凭 {{ $v->id }}</a></td><td>{{ $v->voucher_date }}</td><td>{{ $v->summary }}</td><td>{{ $kind[$v->kind]??$v->kind }}</td><td>{{ $status[$v->status]??$v->status }}</td></tr>
@empty<tr><td colspan="5">本期尚无凭证。</td></tr>@endforelse</tbody></table></div>
@include('dashboard.china-accounting.pager',['pg'=>$vouchers])
</section>
@if($detail)
<section id="detail"><h2>凭 {{ $detail->id }} · {{ $status[$detail->status]??$detail->status }}</h2>
<p>{{ $detail->voucher_date }}　{{ $detail->summary }}</p><p class="muted">来源：{{ $detail->source_key??'未指定' }}。制单 #{{ $detail->created_by??'—' }} / 审核 #{{ $detail->reviewed_by??'—' }} / 记账 #{{ $detail->posted_by??'—' }}。
@if($detail->reversal_of_id)<a href="{{ $link(['voucher'=>$detail->reversal_of_id]) }}#detail">查看原凭证 {{ $detail->reversal_of_id }}</a>@endif</p>
<div class="wrap"><table><thead><tr><th>科目</th><th>往来单位</th><th class="money">借方（元）</th><th class="money">贷方（元）</th></tr></thead><tbody>
@foreach($lines as $line)<tr><td>{{ $line->code }} {{ $line->name }}</td><td>{{ $line->partner }}</td><td class="money">{{ $money($line->debit_cents) }}</td><td class="money">{{ $money($line->credit_cents) }}</td></tr>@endforeach
</tbody></table></div>
<div class="bar">
@if($detail->status==='draft' && (int)$detail->created_by!==(int)auth()->id())
<form method="post" action="{{ route('cn.accounting.vouchers.transition',[$b->id,$detail->id,'review']) }}">@csrf<button>审核凭证</button></form>
@elseif($detail->status==='draft')<span>请另一位已验证管理员登录复核本凭证。</span>@endif
@if($detail->status==='reviewed')<form method="post" action="{{ route('cn.accounting.vouchers.transition',[$b->id,$detail->id,'post']) }}">@csrf<button>确认记账</button></form>@endif
@if(in_array($detail->status,['draft','reviewed'],true))
<form method="post" action="{{ route('cn.accounting.vouchers.transition',[$b->id,$detail->id,'void']) }}">@csrf<button class="danger">作废未记账凭证</button></form>
@endif</div>
@if($detail->status==='posted' && !$detail->reversal_of_id && $detail->kind!=='opening')
<details><summary>冲销已记账凭证</summary><form method="post" action="{{ route('cn.accounting.vouchers.transition',[$b->id,$detail->id,'reverse']) }}">@csrf
<label>更正日期 <input required type="date" name="reversal_date" value="{{ max($date,$detail->voucher_date) }}"></label>
<label>冲销原因 <input required name="reason" maxlength="120"></label><button>生成反向凭证草稿</button></form></details>@endif
</section>@endif
@if(!$closed)@include('dashboard.china-accounting.editor')@endif
@include('dashboard.china-accounting.reports')
<section id="close"><h2>期末结账</h2>@if($closed)<p>本期已封账，已记账的凭证保留不变。</p>@else
<p>按月顺序封账。请先核对往来、库存、税额和报表，处理待记账凭证。封账不会自动生成税款、损益结转或法定申报。</p>
<form method="post" action="{{ route('cn.accounting.close',$b->id) }}">@csrf<input type="hidden" name="period" value="{{ $period }}"><label><input type="checkbox" required name="confirm" value="1"> 已核对并确认封账 {{ $period }}</label><button class="danger">封账</button></form>@endif</section>
@endsection
