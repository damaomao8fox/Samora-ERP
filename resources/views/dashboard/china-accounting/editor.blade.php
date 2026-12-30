@php
$retry=old('entry_mode')!==null;
$field=static function($key,$fallback='') use ($retry){$v=$retry?old($key,$fallback):$fallback; return is_scalar($v)?(string)$v:(string)$fallback;};
$oldMode=$field('entry_mode','manual');
$lastLines=$retry && is_array(old('lines')) ? old('lines') : [];
$count=max(4,min(60,count($lastLines)));
@endphp
<section id="editor"><h2>制单 · 保存为草稿</h2>
<form method="post" action="{{ route('cn.accounting.vouchers.store',$b->id) }}">@csrf
<input type="hidden" name="request_key" value="{{ $field('request_key',$requestKey) }}">
<label>日期 <input type="date" name="voucher_date" required min="{{ $b->start_date }}" value="{{ $field('voucher_date',$date) }}"></label>
<label>摘要 <input required name="summary" maxlength="160" value="{{ $field('summary') }}" placeholder="这笔业务发生了什么？"></label>
<label>录入方式 <select name="entry_mode" id="cn-mode">
@foreach(['manual'=>'手工多行凭证','opening'=>'期初余额','receipt'=>'模板：收客户欠款','payment'=>'模板：向供应商付款','sales_cost'=>'模板：结转已售商品成本'] as $val=>$label)<option value="{{ $val }}" @selected($oldMode===$val)>{{ $label }}</option>@endforeach
</select></label>
<div id="cn-manual"><p class="muted">金额单位：元，最多两位小数，每行只填借方或贷方。应收账款、应付账款均需填写往来单位。期初凭证请用启用日，只登记一次。</p>
<div class="wrap"><table><thead><tr><th>会计科目</th><th>借方（元）</th><th>贷方（元）</th><th>往来单位</th></tr></thead><tbody id="cn-lines">
@for($i=0;$i<$count;$i++)<tr><td><select aria-label="科目" name="lines[{{ $i }}][account_code]"><option value="">选择科目</option>
@foreach($accounts as $a)<option value="{{ $a->code }}" @selected($field("lines.$i.account_code")===(string)$a->code)>{{ $a->code }} {{ $a->name }}</option>@endforeach</select></td>
<td><input aria-label="借方" inputmode="decimal" name="lines[{{ $i }}][debit]" value="{{ $field("lines.$i.debit") }}"></td>
<td><input aria-label="贷方" inputmode="decimal" name="lines[{{ $i }}][credit]" value="{{ $field("lines.$i.credit") }}"></td>
<td><input aria-label="往来单位" maxlength="100" name="lines[{{ $i }}][partner]" value="{{ $field("lines.$i.partner") }}"></td></tr>@endfor
</tbody></table></div><button id="cn-add" type="button" hidden>添加一行分录</button></div>
<div id="cn-business"><h3>业务模板字段</h3><p class="muted">模板按以下实收、实付或已核实的成本记账，不读取或更改旧进销存单据，也不计算或申报税款。销售收入、进项和销项请依原始凭证另行核对入账。</p>
<label>唯一业务流水号 <input maxlength="60" name="source_ref" value="{{ $field('source_ref') }}" placeholder="例如：银行流水号"></label>
<label>客户／供应商 <input maxlength="100" name="partner" value="{{ $field('partner') }}"></label><label>金额（元） <input inputmode="decimal" name="amount" value="{{ $field('amount') }}"></label>
<p>收客户欠款：借银行存款，贷应收账款；付供应商：借应付账款，贷银行存款；结转销售成本：借主营业务成本，贷库存商品。</p></div>
<button>保存凭证草稿</button></form></section>
<script>
(function () {
 const mode=document.getElementById('cn-mode'), manual=document.getElementById('cn-manual'), biz=document.getElementById('cn-business');
 function show(){const m=['manual','opening'].includes(mode.value);manual.hidden=!m;biz.hidden=m;}
 mode.addEventListener('change',show);show();
 const add=document.getElementById('cn-add'), body=document.getElementById('cn-lines'); add.hidden=false;
 add.addEventListener('click',function(){const n=body.rows.length;if(n>=60)return; const tr=body.rows[0].cloneNode(true);
 tr.querySelectorAll('[name]').forEach(function(el){el.name=el.name.replace(/^lines\[\d+\]/,'lines['+n+']');el.value='';});body.appendChild(tr);tr.querySelector('select').focus();if(n+1>=60)add.disabled=true;});
})();
</script>
