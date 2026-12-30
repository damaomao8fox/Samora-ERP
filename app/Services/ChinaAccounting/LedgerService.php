<?php

namespace App\Services\ChinaAccounting;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** CNY ledger. Amounts are integer fen only. No API route may infer a book from a voucher ID alone. */
final class LedgerService
{
    private const LIMIT = 999999999999999; // cents / voucher, also bounds intermediate additions

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['ledger'=>$message]);
    }

    private function date(string $value): string
    {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $value, $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) {
            $this->fail('日期格式或日期无效。');
        }
        return $value;
    }

    private function actor(int $id): void
    {
        if ($id <= 0) $this->fail('必须记录操作人。');
    }

    private function book(int $id): object
    {
        return DB::table('cn_books')->where('id', $id)->lockForUpdate()->first() ?? $this->fail('未找到账套。');
    }

    private function open(object $book, string $date): string
    {
        $this->date($date);
        if ($date < $book->start_date) $this->fail('单据日期不能早于启用日期。');
        $period = substr($date,0,7);
        $q = DB::table('cn_periods')->where(['book_id'=>$book->id,'period'=>$period]);
        $p = $q->first();
        if (!$p) DB::table('cn_periods')->insert(['book_id'=>$book->id,'period'=>$period,'status'=>'open']);
        elseif ($p->status !== 'open') $this->fail('会计期间已结账，不能改动。');
        return $period;
    }

    private function voucher(int $bookId, int $id): object
    {
        return DB::table('cn_vouchers')->where(['book_id'=>$bookId,'id'=>$id])->lockForUpdate()->first() ?? $this->fail('当前账套中不存在此凭证。');
    }

    public function createBook(string $name, string $taxpayerType, string $startDate, ?int $actorId=null): int
    {
        $name = trim($name);
        $this->date($startDate);
        if ($actorId!==null) $this->actor($actorId);
        if ($name === '' || mb_strlen($name)>120 || !in_array($taxpayerType,['small','general'],true) || substr($startDate,-2)!=='01') {
            $this->fail('请填写账套名称、纳税人类型，并选择某月第一天作为启用日期。');
        }
        return DB::transaction(function () use ($name,$taxpayerType,$startDate,$actorId) {
            if (DB::table('cn_books')->where('name',$name)->exists()) $this->fail('已有同名账套。');
            $now = now();
            $id = (int)DB::table('cn_books')->insertGetId(['name'=>$name,'taxpayer_type'=>$taxpayerType,
                'standard_code'=>SmallEnterpriseChart::STANDARD,'currency'=>'CNY','start_date'=>$startDate,
                'created_by'=>$actorId,'created_at'=>$now,'updated_at'=>$now]);
            foreach (array_chunk(SmallEnterpriseChart::rows($id),60) as $chunk) DB::table('cn_accounts')->insert($chunk);
            DB::table('cn_periods')->insert(['book_id'=>$id,'period'=>substr($startDate,0,7),'status'=>'open']);
            return $id;
        },3);
    }

    private function cents(mixed $value): int
    {
        if (is_int($value)) $n=$value;
        elseif (is_string($value) && preg_match('/^\d{1,15}$/D',$value)) $n=(int)$value;
        else $this->fail('分录金额必须是非负整数分。');
        if ($n<0 || $n>self::LIMIT) $this->fail('分录金额超出范围。');
        return $n;
    }

    private function normalise(int $bookId, array $lines): array
    {
        if (count($lines)<2 || count($lines)>100) $this->fail('凭证须包含 2 到 100 行分录。');
        $accounts=DB::table('cn_accounts')->where('book_id',$bookId)->pluck('id','code');
        $debits=$credits=0; $result=[];
        foreach ($lines as $line) {
            if (!is_array($line)) $this->fail('无效分录。');
            $code=$line['account_code'] ?? null;
            if (!is_string($code) && !is_int($code)) $this->fail('请在当前账套选择科目。');
            $account=$accounts->get((string)$code);
            if (!$account) $this->fail('请在当前账套选择有效科目。');
            $debit=$this->cents($line['debit_cents'] ?? 0);
            $credit=$this->cents($line['credit_cents'] ?? 0);
            if (($debit>0)===($credit>0)) $this->fail('每条分录只可填写借方或贷方，金额须大于零。');
            $partner=$line['partner'] ?? null;
            if ($partner!==null && !is_string($partner)) $this->fail('往来单位格式无效。');
            $partner=trim($partner ?? '');
            if (mb_strlen($partner)>120) $this->fail('往来单位名称过长。');
            if (in_array((string)$code,['1122','2202'],true) && $partner==='') $this->fail('应收账款和应付账款必须注明往来单位。');
            $result[]=['account_id'=>(int)$account,'debit_cents'=>$debit,'credit_cents'=>$credit,'partner'=>$partner===''?null:$partner];
            $debits+=$debit; $credits+=$credit;
            if ($debits>self::LIMIT || $credits>self::LIMIT) $this->fail('凭证总额超出上限。');
        }
        if ($debits!==$credits) $this->fail('借贷合计不相等，未保存凭证。');
        return $result;
    }

    public function createDraft(int $bookId, string $date, string $summary, array $lines, ?int $actorId=null, ?string $sourceKey=null, string $kind='manual'): int
    {
        if (!in_array($kind,['opening','manual','business'],true)) $this->fail('凭证类别无效。');
        return DB::transaction(function () use ($bookId,$date,$summary,$lines,$actorId,$sourceKey,$kind) {
            return $this->draft($this->book($bookId),$date,$summary,$lines,$actorId,$sourceKey,$kind,null);
        },3);
    }

    private function draft(object $book,string $date,string $summary,array $lines,?int $actor,?string $key,string $kind,?int $reversalId): int
    {
        $summary=trim($summary);
        if ($actor!==null) $this->actor($actor);
        if ($summary==='' || mb_strlen($summary)>255) $this->fail('请输入不超过 255 字的摘要。');
        if ($key!==null && ($key!==trim($key) || $key==='' || mb_strlen($key)>160)) $this->fail('来源标识无效。');
        $rows=$this->normalise($book->id,$lines);
        $fingerprint=hash('sha256',json_encode([$date,$summary,$kind,$rows,$reversalId],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE));
        if ($key!==null) {
            $old=DB::table('cn_vouchers')->where(['book_id'=>$book->id,'source_key'=>$key])->first();
            if ($old) {
                if ($old->source_fingerprint!==$fingerprint || $old->status==='void') $this->fail('相同来源已生成不同内容或已作废的凭证，请核对。');
                return (int)$old->id;
            }
        }
        $period=$this->open($book,$date);
        if ($kind==='opening') {
            if ($date!==$book->start_date) $this->fail('期初凭证日期必须是账套启用日。');
            if (DB::table('cn_vouchers')->where(['book_id'=>$book->id,'kind'=>'opening'])->where('status','<>','void')->exists()) $this->fail('本账套已有期初凭证。');
        }
        $now=now();
        $id=(int)DB::table('cn_vouchers')->insertGetId(['book_id'=>$book->id,'voucher_date'=>$date,'period'=>$period,'kind'=>$kind,'summary'=>$summary,'status'=>'draft','source_key'=>$key,'source_fingerprint'=>$key===null?null:$fingerprint,'reversal_of_id'=>$reversalId,'created_by'=>$actor,'created_at'=>$now,'updated_at'=>$now]);
        foreach ($rows as &$row) $row['voucher_id']=$id;
        unset($row);
        DB::table('cn_voucher_lines')->insert($rows);
        return $id;
    }

    public function review(int $bookId,int $voucherId,int $actorId): void
    {
        $this->advance($bookId,$voucherId,$actorId,false);
    }

    public function post(int $bookId,int $voucherId,int $actorId): void
    {
        $this->advance($bookId,$voucherId,$actorId,true);
    }

    private function advance(int $bookId,int $id,int $actor,bool $posting): void
    {
        $this->actor($actor);
        DB::transaction(function () use ($bookId,$id,$actor,$posting) {
            $book=$this->book($bookId); $v=$this->voucher($bookId,$id); $this->open($book,$v->voucher_date);
            $from=$posting?'reviewed':'draft';
            if ($v->status!==$from) $this->fail($posting?'只有已审核凭证可以记账。':'只有草稿可以审核。');
            if (!$posting && (int)$v->created_by===$actor) $this->fail('制单人与审核人不能是同一账号。');
            $lines=DB::table('cn_voucher_lines as l')->join('cn_accounts as a','a.id','=','l.account_id')->where('l.voucher_id',$id)->orderBy('l.id')->get(['a.book_id','a.code as account_code','l.debit_cents','l.credit_cents','l.partner']);
            $this->normalise($bookId,$lines->map(function ($line) use ($bookId) {
                if ((int)$line->book_id!==$bookId) $this->fail('分录科目不属于当前账套。');
                return (array)$line;
            })->all());
            $step=$posting?'posted':'reviewed'; $now=now();
            DB::table('cn_vouchers')->where(['book_id'=>$bookId,'id'=>$id,'status'=>$from])->update(['status'=>$step,$step.'_by'=>$actor,$step.'_at'=>$now,'updated_at'=>$now]);
        },3);
    }

    public function voidDraft(int $bookId,int $voucherId,int $actorId): void
    {
        $this->actor($actorId);
        DB::transaction(function () use ($bookId,$voucherId,$actorId) {
            $book=$this->book($bookId); $v=$this->voucher($bookId,$voucherId); $this->open($book,$v->voucher_date);
            if (!in_array($v->status,['draft','reviewed'],true)) $this->fail('只能作废尚未记账的有效凭证。');
            DB::table('cn_vouchers')->where(['id'=>$voucherId,'book_id'=>$bookId,'status'=>$v->status])->update(['status'=>'void','voided_by'=>$actorId,'voided_at'=>now(),'updated_at'=>now()]);
        },3);
    }

    public function reverse(int $bookId,int $voucherId,string $date,string $reason,int $actorId): int
    {
        $this->actor($actorId); $this->date($date);
        return DB::transaction(function () use ($bookId,$voucherId,$date,$reason,$actorId) {
            $book=$this->book($bookId); $v=$this->voucher($bookId,$voucherId);
            if ($v->status!=='posted' || $v->reversal_of_id!==null || $date<$v->voucher_date || trim($reason)==='') $this->fail('请选择已记账的原凭证、有序日期并填写冲销原因。');
            if (DB::table('cn_vouchers')->where(['book_id'=>$bookId,'reversal_of_id'=>$voucherId])->where('status','<>','void')->exists()) $this->fail('原凭证已有有效冲销凭证。');
            $lines=DB::table('cn_voucher_lines as l')->join('cn_accounts as a','a.id','=','l.account_id')->where(['l.voucher_id'=>$voucherId,'a.book_id'=>$bookId])->orderBy('l.id')->get(['a.code as account_code','l.credit_cents as debit_cents','l.debit_cents as credit_cents','l.partner'])->map(fn($line)=>(array)$line)->all();
            return $this->draft($book,$date,'冲销 #'.$voucherId.'：'.trim($reason),$lines,$actorId,null,'reversal',$voucherId);
        },3);
    }

    public function closePeriod(int $bookId,string $period,int $actorId): void
    {
        $this->actor($actorId); $this->date($period.'-01');
        DB::transaction(function () use ($bookId,$period,$actorId) {
            $book=$this->book($bookId);
            $last=DB::table('cn_periods')->where(['book_id'=>$bookId,'status'=>'closed'])->max('period');
            $next=$last ? (new \DateTimeImmutable($last.'-01'))->modify('+1 month')->format('Y-m') : substr($book->start_date,0,7);
            if ($next!==$period) $this->fail('请从账套启用期间起逐月结账。');
            $this->open($book,$period.'-01');
            if (DB::table('cn_vouchers')->where(['book_id'=>$bookId,'period'=>$period])->whereIn('status',['draft','reviewed'])->exists()) $this->fail('本月有未记账凭证，请先记账或作废。');
            DB::table('cn_periods')->where(['book_id'=>$bookId,'period'=>$period,'status'=>'open'])->update(['status'=>'closed','closed_by'=>$actorId,'closed_at'=>now()]);
            $next=(new \DateTimeImmutable($period.'-01'))->modify('+1 month')->format('Y-m');
            if (!DB::table('cn_periods')->where(['book_id'=>$bookId,'period'=>$next])->exists()) DB::table('cn_periods')->insert(['book_id'=>$bookId,'period'=>$next,'status'=>'open']);
        },3);
    }

    /** Only an unsourced manual/opening draft may be revised; subsequent steps retain the reviewed snapshot. */
    public function editDraft(int $bookId,int $voucherId,string $date,string $summary,array $lines,int $actorId): void
    {
        $this->actor($actorId);
        DB::transaction(function () use ($bookId,$voucherId,$date,$summary,$lines,$actorId) {
            $book=$this->book($bookId); $v=$this->voucher($bookId,$voucherId);
            if ($v->status!=='draft' || $v->source_key!==null || !in_array($v->kind,['manual','opening'],true)) $this->fail('只能编辑未审核的手工或期初草稿。');
            $this->open($book,$v->voucher_date); $period=$this->open($book,$date);
            $summary=trim($summary);
            if ($summary==='' || mb_strlen($summary)>255 || ($v->kind==='opening' && $date!==$book->start_date)) $this->fail('摘要或期初日期无效。');
            // Preserve the maker/reviewer separation: drafts may only be edited by the recorded maker.
            if ((int)$v->created_by!==$actorId) $this->fail('只有原制单人可以编辑草稿。');
            $rows=$this->normalise($bookId,$lines);
            DB::table('cn_vouchers')->where(['book_id'=>$bookId,'id'=>$voucherId,'status'=>'draft'])->update(['voucher_date'=>$date,'period'=>$period,'summary'=>$summary,'updated_at'=>now()]);
            DB::table('cn_voucher_lines')->where('voucher_id',$voucherId)->delete();
            foreach ($rows as &$row) $row['voucher_id']=$voucherId;
            unset($row);
            DB::table('cn_voucher_lines')->insert($rows);
        },3);
    }

    public function accountEntries(int $bookId,string $accountCode,string $from,string $to,int $page=1): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        $this->date($from); $this->date($to);
        if ($from>$to || $page<1) $this->fail('明细账的查询区间或页码无效。');
        $aid=DB::table('cn_accounts')->where(['book_id'=>$bookId,'code'=>$accountCode])->value('id');
        if (!$aid) $this->fail('当前账套不存在此科目。');
        return DB::table('cn_voucher_lines as l')->join('cn_vouchers as v','v.id','=','l.voucher_id')
            ->where(['v.book_id'=>$bookId,'v.status'=>'posted','l.account_id'=>$aid])->whereBetween('v.voucher_date',[$from,$to])
            ->orderBy('v.voucher_date')->orderBy('v.id')->orderBy('l.id')
            ->paginate(50,['v.id as voucher_id','v.voucher_date','v.kind','v.summary','l.partner','l.debit_cents','l.credit_cents'],'page',$page);
    }


    public function trialBalance(int $bookId,string $from,string $to): array
    {
        $this->date($from); $this->date($to);
        if ($from>$to) $this->fail('查询起始日不能晚于结束日。');
        if (!DB::table('cn_books')->where('id',$bookId)->exists()) $this->fail('未找到账套。');
        $totals=DB::table('cn_voucher_lines as l')->join('cn_vouchers as v','v.id','=','l.voucher_id')
            ->where(['v.book_id'=>$bookId,'v.status'=>'posted'])->where('v.voucher_date','<=',$to)->groupBy('l.account_id')
            ->select('l.account_id')
            ->selectRaw("SUM(CASE WHEN v.voucher_date < ? OR (v.kind='opening' AND v.voucher_date=?) THEN CAST(l.debit_cents AS DECIMAL(20,0))-CAST(l.credit_cents AS DECIMAL(20,0)) ELSE 0 END) AS opening",[$from,$from])
            ->selectRaw("SUM(CASE WHEN v.voucher_date >= ? AND NOT(v.kind='opening' AND v.voucher_date=?) THEN l.debit_cents ELSE 0 END) AS debit",[$from,$from])
            ->selectRaw("SUM(CASE WHEN v.voucher_date >= ? AND NOT(v.kind='opening' AND v.voucher_date=?) THEN l.credit_cents ELSE 0 END) AS credit",[$from,$from])
            ->get()->keyBy('account_id');
        $result=[];
        foreach (DB::table('cn_accounts')->where('book_id',$bookId)->orderBy('code')->get() as $a) {
            $s=$totals->get($a->id); $opening=(int)($s->opening ?? 0); $debit=(int)($s->debit ?? 0); $credit=(int)($s->credit ?? 0); $closing=$opening+$debit-$credit;
            $result[]=['code'=>(string)$a->code,'name'=>$a->name,'category'=>$a->category,'normal_side'=>$a->normal_side,
                'opening_debit_cents'=>max(0,$opening),'opening_credit_cents'=>max(0,-$opening),'debit_cents'=>$debit,'credit_cents'=>$credit,
                'closing_debit_cents'=>max(0,$closing),'closing_credit_cents'=>max(0,-$closing)];
        }
        return $result;
    }
}
