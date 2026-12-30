<?php

namespace App\Services\ChinaAccounting;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Read models for one book. Monetary values are integer fen at every boundary. */
final class FinancialReports
{
    public static function cents(?string $raw): int
    {
        if ($raw === null || $raw === '') return 0;
        if (!preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', $raw)) {
            throw ValidationException::withMessages(['amount' => '请输入非负人民币金额，最多十位整数、两位小数，不使用逗号。']);
        }
        [$yuan, $fen] = array_pad(explode('.', $raw), 2, '');
        return (int)$yuan * 100 + (int)str_pad($fen, 2, '0');
    }

    public static function money(int $fen): string
    {
        $n = abs($fen);
        return ($fen < 0 ? '-' : '').intdiv($n, 100).'.'.str_pad((string)($n % 100), 2, '0', STR_PAD_LEFT);
    }

    public function balances(array $trial): array
    {
        $t = ['assets'=>0, 'liabilities'=>0, 'equity'=>0, 'untransferred'=>0, 'debit'=>0, 'credit'=>0];
        foreach ($trial as $r) {
            $bal = $r['closing_debit_cents'] - $r['closing_credit_cents'];
            $t['debit'] += $r['debit_cents']; $t['credit'] += $r['credit_cents'];
            switch ($r['category']) {
                case 'asset': case 'cost': $t['assets'] += $bal; break;
                case 'liability': $t['liabilities'] -= $bal; break;
                case 'equity': $t['equity'] -= $bal; break;
                case 'expense': case 'income': $t['untransferred'] -= $bal; break;
            }
        }
        $t['equity_total'] = $t['equity'] + $t['untransferred'];
        $t['difference'] = $t['assets'] - $t['liabilities'] - $t['equity_total'];
        return $t;
    }

    private function posted(int $book)
    {
        return DB::table('cn_voucher_lines as l')->join('cn_vouchers as v','v.id','=','l.voucher_id')
            ->join('cn_accounts as a','a.id','=','l.account_id')->where('v.book_id',$book)
            ->where('a.book_id',$book)->where('v.status','posted');
    }

    /** For management reporting, separately identify pure profit-transfer vouchers; reversal has the same account mix. */
    private function pnl(int $book, string $from, string $to): array
    {
        $rows = $this->posted($book)->whereBetween('v.voucher_date',[$from,$to])->where('v.kind','<>','opening')
            ->whereNotIn('v.id', function ($q) use ($book) {
                $q->from('cn_voucher_lines as cl')->join('cn_accounts as ca','ca.id','=','cl.account_id')
                    ->where('ca.book_id',$book)->select('cl.voucher_id')->groupBy('cl.voucher_id')
                    ->havingRaw("SUM(CASE WHEN ca.code = ? THEN 1 ELSE 0 END) > 0", ['3103'])
                    ->havingRaw("SUM(CASE WHEN ca.category IN ('income','expense') THEN 1 ELSE 0 END) > 0")
                    ->havingRaw("SUM(CASE WHEN ca.code <> ? AND ca.category NOT IN ('income','expense') THEN 1 ELSE 0 END) = 0", ['3103']);
            })->whereIn('a.category',['income','expense'])
            ->selectRaw('a.code, a.category, SUM(l.credit_cents) - SUM(l.debit_cents) as net')->groupBy('a.code','a.category')->get();
        $m = array_fill_keys(['revenue','cost','surtax','selling','admin','finance','investment','otherin','otherout','incometax','unmapped'], 0);
        $map = ['5001'=>'revenue','5051'=>'revenue','5401'=>'cost','5402'=>'cost','5403'=>'surtax',
            '5601'=>'selling','5602'=>'admin','5603'=>'finance','5111'=>'investment','5301'=>'otherin','5711'=>'otherout','5801'=>'incometax'];
        foreach ($rows as $r) {
            $line=$map[substr($r->code,0,4)] ?? 'unmapped';
            $m[$line] += (int)$r->net * ($line !== 'unmapped' && $r->category === 'expense' ? -1 : 1);
        }
        $m['operating'] = $m['revenue']-$m['cost']-$m['surtax']-$m['selling']-$m['admin']-$m['finance']+$m['investment'];
        $m['pretax'] = $m['operating']+$m['otherin']-$m['otherout']+$m['unmapped'];
        $m['net'] = $m['pretax']-$m['incometax'];
        return $m;
    }

    public function profit(int $book, string $from, string $to): array
    {
        return [$this->pnl($book,$from,$to), $this->pnl($book,substr($to,0,4).'-01-01',$to)];
    }

    public function partners(int $book, string $to)
    {
        return $this->posted($book)->where('v.voucher_date','<=',$to)
            ->whereIn('a.code',['1122','2202'])->groupBy('a.code','l.partner')->orderBy('a.code')->orderBy('l.partner')
            ->selectRaw('a.code,l.partner,SUM(l.debit_cents)-SUM(l.credit_cents) as net')
            ->simplePaginate(25,['*'],'partner_page')->withQueryString();
    }

    public function ledger(int $book,string $from,string $to,string $code)
    {
        return $this->posted($book)->whereBetween('v.voucher_date',[$from,$to])->where('a.code',$code)
            ->orderBy('v.voucher_date')->orderBy('v.id')->orderBy('l.id')
            ->simplePaginate(40,['v.id','v.voucher_date','v.summary','l.debit_cents','l.credit_cents','l.partner'],'line_page')->withQueryString();
    }
}
