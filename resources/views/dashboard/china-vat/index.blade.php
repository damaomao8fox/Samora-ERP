<!doctype html>
<html lang="zh-CN"><head><meta charset="utf-8"><title>增值税辅助台账 · {{ __('Samora ERP') }}</title><meta name="viewport" content="width=device-width,initial-scale=1">
<style>
*{box-sizing:border-box}body{margin:0;background:#f4f6f9;color:#233448;font:16px/1.55 system-ui,"Microsoft YaHei",sans-serif}main{max-width:1120px;margin:auto;padding:24px 16px 64px}section,details.panel{background:#fff;border:1px solid #d6dfe9;border-radius:8px;padding:1rem 1.2rem;margin:1rem 0}h1,h2,p{margin:.25rem 0 .7rem}h1{font-size:1.9rem}h2{font-size:1.24rem}a{color:#17569a}label{display:block}input:not([type=checkbox]),select,textarea{display:block;width:100%;min-width:0;margin:.25rem 0;padding:.5rem;border:1px solid #9caab8;border-radius:4px;font:inherit}button{background:#155885;color:white;padding:.48rem .9rem;border:none;border-radius:4px;font:inherit;cursor:pointer}.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,210px),1fr));gap:.65rem 1rem}.row{display:flex;gap:.8rem;align-items:flex-end;flex-wrap:wrap}.hint,small{color:#47586b}.warn,.notice,.error{border-left:4px solid #d0a34a;padding:.6rem .8rem;background:#fff7df}.notice{background:#e9f6ef;border-color:#258453}.error{background:#fff0ed;border-color:#bf491d}.scroll{overflow:auto}table{border-collapse:collapse;width:100%;font-size:.94rem}th,td{border-bottom:1px solid #dae1e8;padding:.45rem;text-align:left;vertical-align:top}th{white-space:nowrap}.num{font-variant-numeric:tabular-nums;white-space:nowrap}.metrics strong{display:block;font-size:1.2rem}.metrics div{padding:.4rem;background:#f4f8fc}details summary{cursor:pointer;font-weight:600}.check{margin:.6rem 0}.page{margin-top:.8rem}
</style></head><body><main>
<nav><a href="{{ url('/dashboard/china-accounting') }}">← 中国财务账套</a> · <a href="{{ route('dashboard') }}">工作台</a></nav>
<h1>增值税辅助台账</h1><p>按人民币账套登记销售、采购与符合条件的进项税额。按月核对记录，不开具发票，不报税，也不自动制证。</p>
@if(session('cn_vat_status'))<p class="notice" role="status">{{ session('cn_vat_status') }}</p>@endif
@if($errors->any())<div role="alert" class="error"><strong>未保存：</strong><ul>@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>@endif
@if(!$book)
<section><h2>还没有人民币账套</h2><p>先在<a href="{{ url('/dashboard/china-accounting') }}">中国财务账套</a>创建账套并选择纳税人身份。原有业务和境外演示数据不会自动导入。</p></section>
@else
@php
$money=fn($fen)=>\App\Services\ChinaAccounting\VatRegister::money((int)$fen);
$types=\App\Services\ChinaAccounting\VatRegister::TYPES;
$invoices=\App\Services\ChinaAccounting\VatRegister::INVOICES;
$businessDate=($month===now()->format('Y-m'))?now()->toDateString():$month.'-01';
@endphp
<section><form method="get" action="{{ route('china-vat.index') }}" class="row">
<label>人民币账套<select name="book_id">@foreach($books as $b)<option value="{{ $b->id }}" @selected($book->id==$b->id)>{{ $b->name }} · {{ $types[$b->taxpayer_type] }}</option>@endforeach</select></label>
<label>查看月份<input name="month" type="month" value="{{ $month }}" required></label><button>查看</button></form></section>
<section><h2>{{ $month }} 登记汇总（元）</h2>
<div class="grid metrics"><div>销售额（不含税）<strong>{{ $money($totals['sales']) }}</strong></div><div>{{ $book->taxpayer_type==='general'?'销售销项税额':'销售简易计税额' }}<strong>{{ $money($totals['output']) }}</strong></div><div>采购税额（含不可抵扣）<strong>{{ $money($totals['input']) }}</strong></div><div>已确认可抵扣进项<strong>{{ $money($totals['credit']) }}</strong></div><div>销售税额减已登记抵扣<strong>{{ $money($totals['difference']) }}</strong></div></div>
<p class="hint">仅汇总所选账套本月记录（含台账冲销），并非实际应纳税额或留抵额。未自动计算起征点免税、上期留抵、预缴、退税、附加税费或差额征税。</p></section>
<section><h2>登记一笔业务</h2><p class="hint">一行一个税率；发票有多行时，单据行编号可写为“发票号-行号”。销售按本账套身份选规则，采购按销货方实际税率选规则。请勿只凭发票类别认定可抵扣。</p>
<form method="post" action="{{ route('china-vat.records.store') }}">@csrf<input type="hidden" name="book_id" value="{{ $book->id }}">
<div class="grid"><label>业务方向<select name="direction"><option value="sale">销售</option><option value="purchase" @selected(old('direction')==='purchase')>采购</option></select></label>
<label>税务归属日期<input type="date" name="tax_date" value="{{ old('tax_date',$businessDate) }}" required></label>
<label>单据行编号<input name="reference" maxlength="96" value="{{ old('reference') }}" placeholder="例如 XS-001-1" required></label>
<label>计税规则<select name="rule_id" required><option value="">按业务日期和性质选择</option>@foreach($rules as $rule)<option value="{{ $rule->id }}" @selected(old('rule_id')==$rule->id)>{{ $rule->label }}（{{ $rule->starts_on }} 起{{ $rule->ends_on?'，至 '.$rule->ends_on:'' }}）</option>@endforeach</select></label>
<label>录入金额口径<select name="price_mode"><option value="gross">价税合计（含税）</option><option value="net" @selected(old('price_mode')==='net')>不含税金额</option></select></label>
<label>金额（元）<input name="amount" inputmode="decimal" value="{{ old('amount') }}" placeholder="0.00" required></label>
<label>发票／凭证类型<select name="invoice_type">@foreach($invoices as $key=>$value)<option value="{{ $key }}" @selected(old('invoice_type')===$key)>{{ $value }}</option>@endforeach</select></label>
<label>发票／扣税凭证号码<input name="invoice_no" maxlength="80" value="{{ old('invoice_no') }}"></label>
<label>单行票面实际税额（元）<input name="document_tax" inputmode="decimal" value="{{ old('document_tax') }}" placeholder="登记抵扣时必填"></label>
<label>摘要（选填）<input name="note" maxlength="240" value="{{ old('note') }}"></label></div>
<label class="check"><input type="checkbox" name="policy_ack" value="1" @checked(old('policy_ack'))> 已核实本笔交易符合该优惠或自定义规则的适用条件；未按金额自动套用。</label>
@if($book->taxpayer_type==='general')<label class="check"><input type="checkbox" name="eligible" value="1" @checked(old('eligible'))> 仅采购：已核实有效扣税凭证、用途和本期抵扣资格，按上述票面税额登记抵扣。</label>@else<p class="hint">小规模纳税人采购可记录票面税额，不计进项抵扣。</p>@endif
<button>保存台账记录</button></form></section>
<section><h2>当月明细</h2><div class="scroll"><table><thead><tr><th>日期／参考</th><th>业务与规则</th><th>凭证</th><th>不含税额</th><th>税额</th><th>价税合计</th><th>可抵扣</th><th>状态</th></tr></thead><tbody>
@forelse($records as $r)<tr><td>{{ $r->tax_date }}<br>{{ $r->reference }}<br><small>{{ $r->note }}</small></td><td>{{ $r->direction==='sale'?'销售':'采购' }}<br>{{ $rules[$r->rule_id]->label }}</td><td>{{ $invoices[$r->invoice_type] }}<br>{{ $r->invoice_no }}</td><td class="num">{{ $money($r->net_fen) }}</td><td class="num">{{ $money($r->tax_fen) }}</td><td class="num">{{ $money($r->gross_fen) }}</td><td class="num">{{ $money($r->deductible_fen) }}</td><td>
@if($r->reversal_of)冲销 #{{ $r->reversal_of }}@elseif(in_array($r->id,$reversed))已冲销@else<details><summary>冲销</summary><form method="post" action="{{ route('china-vat.records.reverse',$r->id) }}">@csrf<input type="hidden" name="book_id" value="{{ $book->id }}"><label>冲销日期<input type="date" name="reverse_date" min="{{ $r->tax_date }}" value="{{ max($r->tax_date, $businessDate) }}" required></label><label>原因<input name="reason" maxlength="240" required></label><button>登记负数冲销</button></form></details>@endif
</td></tr>@empty<tr><td colspan="8">本月暂无台账记录。</td></tr>@endforelse</tbody></table></div>
<div class="page">@if($records->previousPageUrl())<a href="{{ $records->previousPageUrl() }}">上一页</a>@endif @if($records->nextPageUrl())<a href="{{ $records->nextPageUrl() }}">下一页</a>@endif</div></section>
<details class="panel"><summary>税率、有效期与政策依据</summary><p>内置规则仅覆盖常见境内商贸业务。1% 优惠须由经办人逐笔确认，不适用于销售、出租不动产或转让土地使用权。税率与免税、零税率不是同一概念。</p>
<ul>@foreach($rules as $rule)<li><strong>{{ $rule->label }}</strong>，{{ $types[$rule->seller_type] }}，{{ $money($rule->rate_bp) }}%，{{ $rule->starts_on }} 至 {{ $rule->ends_on?:'未设终止日' }}。{{ $rule->basis }}</li>@endforeach</ul>
<p><a href="https://shanghai.chinatax.gov.cn/sjtax/ztzl/yshj/ldjj/202412/t474700.html">增值税法</a> · <a href="https://www.mee.gov.cn/zcwj/gwywj/202512/t20251231_1139498.shtml">实施条例</a> · <a href="https://szs.mof.gov.cn/zhengcefabu/202601/t20260131_3983036.htm">2026 年第 10 号公告</a></p>
<h2>追加本账套规则版本</h2><p>只新增，不覆盖旧版本。请给不同适用情形取清晰名称，录入政策文号、具体条款与有效期限。仅用于按单一比例计税的业务。</p>
<form method="post" action="{{ route('china-vat.rules.store') }}">@csrf<input type="hidden" name="book_id" value="{{ $book->id }}"><div class="grid">
<label>规则名称<input name="label" maxlength="120" required></label><label>销售方身份<select name="seller_type">@foreach($types as $k=>$v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></label>
<label>税率／征收率（%）<input name="percent" placeholder="例如 13.00" inputmode="decimal" required></label>
<label>生效日期<input type="date" name="starts_on" required></label><label>终止日期（含当日）<input type="date" name="ends_on"></label>
<label>政策依据及适用条件<textarea name="basis" rows="2" maxlength="400" required></textarea></label></div><button>新增规则版本</button></form></details>
@endif
</main></body></html>
