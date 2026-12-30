<?php

namespace App\Services\ChinaAccounting;

use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Ancillary VAT register, deliberately separate from the ledger, filing and invoice issuance. */
final class VatRegister
{
    public const INVOICES = ['none'=>'无发票记录','ordinary'=>'普通发票','special'=>'增值税专用发票','customs'=>'海关进口增值税专用缴款书','other_credit'=>'其他已核实的扣税凭证'];
    public const TYPES = ['small'=>'小规模纳税人','general'=>'一般纳税人'];

    private static function fail(string $key, string $message): never
    {
        throw ValidationException::withMessages([$key=>$message]);
    }

    public static function date(string $s): string
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $s);
        if (!$date || $date->format('Y-m-d') !== $s) self::fail('date','日期无效。');
        return $s;
    }

    /** Decimal string to fen or percent to basis points. No floats or scientific notation. */
    public static function parse(string $s): int
    {
        if (!preg_match('/\A([0-9]{1,11})(?:\.([0-9]{1,2}))?\z/', trim($s), $m)) self::fail('amount','金额或税率请用非负数字，最多两位小数。');
        return (int)$m[1]*100+(int)str_pad($m[2]??'',2,'0');
    }

    public static function money(int $fen): string
    {
        return ($fen < 0 ? '-' : '').intdiv(abs($fen),100).'.'.str_pad((string)(abs($fen)%100),2,'0',STR_PAD_LEFT);
    }

    public static function split(int $amount,int $bp,string $mode): array
    {
        if ($amount <= 0 || $amount > 9999999999999 || $bp < 0 || $bp > 10000 || !in_array($mode,['gross','net'],true)) self::fail('amount','金额或税率超出支持范围。');
        if ($mode === 'gross') {
            // Round tax, then derive net so the three values always reconcile.
            $d=10000+$bp;
            $tax=intdiv($amount*$bp+intdiv($d,2),$d);
            return [$amount-$tax,$tax,$amount];
        }
        $tax=intdiv($amount*$bp+5000,10000);
        return [$amount,$tax,$amount+$tax];
    }

    public static function rules(int $bookId)
    {
        return DB::table('cn_vat_rules')->where(function ($q) use ($bookId) {
            $q->whereNull('book_id')->orWhere('book_id',$bookId);
        })->orderBy('id');
    }

    private static function openBook(int $id,string $date): object
    {
        self::date($date);
        $book=DB::table('cn_books')->where('id',$id)->lockForUpdate()->first();
        if (!$book || $book->currency!=='CNY' || !isset(self::TYPES[$book->taxpayer_type])) self::fail('book_id','请选择有效人民币账套。');
        if ($date < $book->start_date) self::fail('date','日期不能早于账套启用日。');
        if (DB::table('cn_periods')->where('book_id',$id)->where('period',substr($date,0,7))->where('status','closed')->exists()) self::fail('date','该会计期间已关账，请选择开放期间。');
        return $book;
    }

    public function addRule(int $bookId,array $data,int $actor): int
    {
        return DB::transaction(function () use ($bookId,$data,$actor) {
            if (!DB::table('cn_books')->where('id',$bookId)->lockForUpdate()->exists()) self::fail('book_id','账套不存在。');
            $start=self::date($data['starts_on']); $end=empty($data['ends_on'])?null:self::date($data['ends_on']);
            if ($end!==null && $end<$start) self::fail('ends_on','结束日期不能早于开始日期。');
            $bp=self::parse($data['percent']);
            if ($bp>10000 || !isset(self::TYPES[$data['seller_type']]) || trim($data['basis'])==='') self::fail('rule','请核对税率、政策依据及适用身份。');
            if (self::rules($bookId)->where('label',$data['label'])->where('starts_on',$start)->exists()) self::fail('label','同名、同生效日的版本已存在。');
            return (int)DB::table('cn_vat_rules')->insertGetId(['book_id'=>$bookId,'label'=>$data['label'],'seller_type'=>$data['seller_type'],
                'rate_bp'=>$bp,'basis'=>$data['basis'],'starts_on'=>$start,'ends_on'=>$end,'requires_ack'=>true,'created_by'=>$actor]);
        },3);
    }

    public function record(int $bookId,array $d,int $actor): int
    {
        return DB::transaction(function () use ($bookId,$d,$actor) {
            $date=$d['tax_date']; $book=self::openBook($bookId,$date);
            $direction=$d['direction']; $invoice=$d['invoice_type']; $ref=trim($d['reference']);
            if (!in_array($direction,['sale','purchase'],true) || !isset(self::INVOICES[$invoice])) self::fail('direction','业务方向或凭证种类无效。');
            if ($ref==='' || str_starts_with(strtoupper($ref),'REV:')) self::fail('reference','请填写单据行编号，不可使用系统冲销前缀 REV:。');
            if (DB::table('cn_vat_records')->where(['book_id'=>$bookId,'direction'=>$direction,'reference'=>$ref])->exists()) self::fail('reference','该账套已登记此业务方向和单据行编号。');
            $rule=self::rules($bookId)->where('id',$d['rule_id'])->first();
            if (!$rule || $date<$rule->starts_on || ($rule->ends_on!==null && $date>$rule->ends_on)) self::fail('rule_id','所选规则不属于此账套或未在业务日期生效。');
            if ($direction==='sale' && $book->taxpayer_type!==$rule->seller_type) self::fail('rule_id','销售规则必须与本账套的纳税人身份一致。');
            $ack=(bool)($d['policy_ack']??false); $eligible=(bool)($d['eligible']??false);
            if ($rule->requires_ack && !$ack) self::fail('policy_ack','请先核实此笔交易适用所选规则，再确认。');
            if ($eligible && ($book->taxpayer_type!=='general' || $direction!=='purchase' || !in_array($invoice,['special','customs','other_credit'],true))) self::fail('eligible','仅一般纳税人符合条件且有扣税凭证的采购可登记抵扣。');
            $no=trim((string)($d['invoice_no']??''));
            if (($invoice==='none')!==($no==='')) self::fail('invoice_no','有发票或扣税凭证必须填写号码；无发票时请将号码留空。');
            $amount=self::parse($d['amount']); $mode=$d['price_mode'];
            [$net,$tax,$gross]=self::split($amount,(int)$rule->rate_bp,$mode);
            $actual=$d['document_tax']??null;
            if ($eligible && ($actual===null || $actual==='')) self::fail('document_tax','请按已核实扣税凭证填写该行实际税额。');
            if ($actual!==null && $actual!=='') {
                $recorded=self::parse($actual);
                if ($invoice==='none' || abs($recorded-$tax)>1 || (!(int)$rule->rate_bp && $recorded>0) || ($mode==='gross' && $recorded>$amount)) self::fail('document_tax','税额与单行规则不符（允许 0.01 元尾差），请按凭证逐行核对。');
                $tax=$recorded; if ($mode==='net') $gross=$net+$tax; else $net=$gross-$tax;
            }
            return (int)DB::table('cn_vat_records')->insertGetId(['book_id'=>$bookId,'rule_id'=>$rule->id,'taxpayer_type'=>$book->taxpayer_type,
                'direction'=>$direction,'tax_date'=>$date,'reference'=>$ref,'invoice_type'=>$invoice,'invoice_no'=>$no?:null,'eligible'=>$eligible,
                'policy_ack'=>$ack,'note'=>$d['note']??null,'rate_bp'=>$rule->rate_bp,'price_mode'=>$mode,'net_fen'=>$net,'tax_fen'=>$tax,
                'gross_fen'=>$gross,'deductible_fen'=>$eligible?$tax:0,'created_by'=>$actor,'created_at'=>now()]);
        },3);
    }

    public function reverse(int $bookId,int $recordId,string $date,string $reason,int $actor): int
    {
        return DB::transaction(function () use ($bookId,$recordId,$date,$reason,$actor) {
            self::openBook($bookId,$date);
            $r=DB::table('cn_vat_records')->where('book_id',$bookId)->where('id',$recordId)->lockForUpdate()->first();
            if (!$r || $r->reversal_of!==null || $date<$r->tax_date || trim($reason)==='') self::fail('record','不可冲销此记录：请核对账套、冲销日期及原因。');
            if (DB::table('cn_vat_records')->where('reversal_of',$recordId)->exists()) self::fail('record','此记录已经冲销。');
            $new=(array)$r; unset($new['id']);
            foreach (['net_fen','tax_fen','gross_fen','deductible_fen'] as $key) $new[$key]=-(int)$new[$key];
            return (int)DB::table('cn_vat_records')->insertGetId(array_merge($new,['tax_date'=>$date,'reference'=>'REV:'.$recordId,
                'reversal_of'=>$recordId,'note'=>$reason,'created_by'=>$actor,'created_at'=>now()]));
        },3);
    }

    public function summary(int $bookId,string $month): array
    {
        $start=self::date($month.'-01');
        $end=(new DateTimeImmutable($start))->modify('first day of next month')->format('Y-m-d');
        $base=DB::table('cn_vat_records')->where('book_id',$bookId)->where('tax_date','>=',$start)->where('tax_date','<',$end);
        $sales=(clone $base)->where('direction','sale')->selectRaw('SUM(net_fen) AS net,SUM(tax_fen) AS tax')->first();
        $purchases=(clone $base)->where('direction','purchase')->selectRaw('SUM(net_fen) AS net,SUM(tax_fen) AS tax,SUM(deductible_fen) AS credit')->first();
        return ['sales'=>(int)$sales->net,'output'=>(int)$sales->tax,'purchases'=>(int)$purchases->net,'input'=>(int)$purchases->tax,
            'credit'=>(int)$purchases->credit,'difference'=>(int)$sales->tax-(int)$purchases->credit];
    }
}
