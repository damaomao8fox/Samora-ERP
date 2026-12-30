@extends('dashboard.china-accounting.layout')
@section('title','中国财务账套')
@section('content')
<nav><a href="{{ route('dashboard') }}">← 返回工作台</a></nav>
<h1>中国财务账套</h1><p>管理人民币账套、凭证和账簿。这里与原有财务演示数据相互独立，不会重新解释旧单据的币种或自动补记历史凭证。</p>
<section><h2>选择账套</h2>
<div class="wrap"><table><thead><tr><th>账套</th><th>会计准则</th><th>增值税身份</th><th>启用日期</th></tr></thead><tbody>
@forelse($books as $b)<tr><td><a href="{{ route('cn.accounting.show',$b->id) }}">{{ $b->name }}</a></td><td>小企业会计准则</td><td>{{ $b->taxpayer_type==='small'?'小规模纳税人':'一般纳税人' }}</td><td>{{ $b->start_date }}</td></tr>
@empty<tr><td colspan="4">尚无人民币账套。可用下方表单新建；面试时建议使用单独的演示账套。</td></tr>@endforelse</tbody></table></div>
@include('dashboard.china-accounting.pager',['pg'=>$books])</section>
<section><h2>建立独立账套</h2><form method="post" action="{{ route('cn.accounting.books.store') }}">@csrf
<label>账套名称 <input required maxlength="100" name="name" value="{{ is_string(old('name'))?old('name'):'' }}" placeholder="例如：青禾商贸（演示）"></label>
<label>记账本位币 <strong>人民币 CNY</strong></label><br>
<label>启用日期（月初） <input type="date" required name="start_date" value="{{ is_string(old('start_date'))?old('start_date'):now()->startOfMonth()->toDateString() }}"></label>
<label>增值税身份 <select name="taxpayer_type" required><option value="">请选择</option><option value="small" @selected(old('taxpayer_type')==='small')>小规模纳税人</option><option value="general" @selected(old('taxpayer_type')==='general')>一般纳税人</option></select></label>
<button>创建账套</button></form><p class="muted">会计准则与纳税人身份是两项独立设置。当前仅启用小企业准则，不提供完整企业会计准则迁移。科目模板参考<a href="https://kjs.mof.gov.cn/zhengcefabu/201111/t20111107_605525.htm" rel="noopener noreferrer">财政部《小企业会计准则》及附录</a>。</p></section>
@endsection
