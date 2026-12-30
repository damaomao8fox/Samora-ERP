<section id="reports"><h2>基础资产负债表（内部核对）</h2>
<p>{{ $period }} 月末，人民币元。按本账套已记账科目的余额展示，不是对外报送格式。</p>
<div class="cards"><div>资产合计<strong>{{ $money($balance['assets']) }}</strong></div><div>负债合计<strong>{{ $money($balance['liabilities']) }}</strong></div>
<div>所有者权益合计<strong>{{ $money($balance['equity_total']) }}</strong></div><div>资产减负债及权益<strong>{{ $money($balance['difference']) }}</strong></div></div>
<p class="muted">权益合计＝权益类科目余额 {{ $money($balance['equity']) }}＋尚未结转损益 {{ $money($balance['untransferred']) }}。成本类借方净余额计入资产，备抵科目按净额反映。未自动进行往来重分类、到期划分或资产减值判断。</p>
<details><summary>查看非零余额构成</summary><div class="wrap"><table><thead><tr><th>类别</th><th>科目</th><th class="money">净额（元）</th></tr></thead><tbody>
@foreach($trial as $a)
@php($net=$a['closing_debit_cents']-$a['closing_credit_cents'])
@if($net!==0)<tr><td>{{ ['asset'=>'资产','cost'=>'资产（成本类）','liability'=>'负债','equity'=>'权益','income'=>'未结转损益','expense'=>'未结转损益'][$a['category']]??'未映射' }}</td>
<td><a href="{{ $link(['account_code'=>$a['code']]) }}#ledger">{{ $a['code'] }} {{ $a['name'] }}</a></td>
<td class="money">{{ $money(in_array($a['category'],['asset','cost'],true)?$net:-$net) }}</td></tr>@endif
@endforeach</tbody></table></div></details>
<h2>基础利润表（内部核对）</h2>
<div class="wrap"><table><thead><tr><th>项目</th><th class="money">本月金额</th><th class="money">本年累计至本月末</th></tr></thead><tbody>
@foreach(['revenue'=>'营业收入','cost'=>'减：营业成本','surtax'=>'减：税金及附加','selling'=>'减：销售费用','admin'=>'减：管理费用','finance'=>'减：财务费用','investment'=>'加：投资收益','operating'=>'营业利润','otherin'=>'加：营业外收入','otherout'=>'减：营业外支出','unmapped'=>'其他未映射损益净额（须核对）','pretax'=>'利润总额','incometax'=>'减：所得税费用','net'=>'净利润'] as $key=>$label)
@if($key!=='unmapped' || $profit[0][$key] || $profit[1][$key])<tr><td>{{ $label }}</td><td class="money" data-pnl="{{ $key }}">{{ $money($profit[0][$key]) }}</td><td class="money">{{ $money($profit[1][$key]) }}</td></tr>@endif
@endforeach</tbody></table></div>
<p class="muted">不含期初及仅在本年利润（3103）和损益类科目之间的纯结转凭证。结转和其他业务应分开制单；年中启用时，本年累计仅覆盖已录入业务。所得税费用取已记账凭证，不自动计提。当前不提供现金流量表、附注及正式纳税申报。</p></section>
<section id="partners"><h2>应收应付 · 按往来单位</h2><p>截至 {{ $period }} 月末，按已记账凭证汇总。应收借方、应付贷方显示正数，反方向余额用负数标识。</p>
<div class="wrap"><table><thead><tr><th>科目</th><th>往来单位</th><th class="money">余额（元）</th></tr></thead><tbody>
@forelse($partners as $p)<tr><td>{{ (string)$p->code==='1122'?'应收账款':'应付账款' }}</td><td>{{ $p->partner??'未指定单位' }}</td><td class="money">{{ $money((string)$p->code==='1122'?$p->net:-$p->net) }}</td></tr>
@empty<tr><td colspan="3">尚无已记账的应收或应付。</td></tr>@endforelse</tbody></table></div>
@include('dashboard.china-accounting.pager',['pg'=>$partners])
</section>
<section id="trial"><h2>科目余额与试算平衡</h2><p>本期借方合计 <strong>{{ $money($balance['debit']) }}</strong>，贷方合计 <strong>{{ $money($balance['credit']) }}</strong>。点击科目查看本期明细。</p>
<div class="wrap"><table><thead><tr><th>科目</th><th class="money">期初借</th><th class="money">期初贷</th><th class="money">本期借</th><th class="money">本期贷</th><th class="money">期末借</th><th class="money">期末贷</th></tr></thead><tbody>
@foreach($trial as $r)<tr><td><a href="{{ $link(['account_code'=>$r['code']]) }}#ledger">{{ $r['code'] }} {{ $r['name'] }}</a></td>
@foreach(['opening_debit_cents','opening_credit_cents','debit_cents','credit_cents','closing_debit_cents','closing_credit_cents'] as $k)<td class="money">{{ $money($r[$k]) }}</td>@endforeach</tr>@endforeach
</tbody></table></div></section>
@if($detailRows!==null)<section id="ledger"><h2>科目 {{ $code }} · 本期凭证明细</h2><div class="wrap"><table><thead><tr><th>日期 / 凭证</th><th>摘要</th><th>往来单位</th><th class="money">借方</th><th class="money">贷方</th></tr></thead><tbody>
@forelse($detailRows as $row)<tr><td><a href="{{ $link(['voucher'=>$row->id]) }}#detail">{{ $row->voucher_date }} / 凭 {{ $row->id }}</a></td><td>{{ $row->summary }}</td><td>{{ $row->partner }}</td><td class="money">{{ $money($row->debit_cents) }}</td><td class="money">{{ $money($row->credit_cents) }}</td></tr>@empty<tr><td colspan="5">本期无已记账分录。</td></tr>@endforelse
</tbody></table></div>@include('dashboard.china-accounting.pager',['pg'=>$detailRows])</section>@endif
