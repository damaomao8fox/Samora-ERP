<?php

namespace Database\Seeders;

use Illuminate\Support\Facades\DB;

/** Explicit first-use Windows interview fixture. Never invoke during upgrades or live migration. */
final class ChinaFinanceDemoSeeder
{
    public static function seedForFreshDesktop(int $actor): void
    {
        if (PHP_SAPI !== 'cli' || getenv('SAMARIUM_INIT') !== '1' ||
            getenv('SAMARIUM_DESKTOP') !== '1' || $actor <= 0 ||
            DB::table('cn_books')->exists()) {
            throw new \RuntimeException('Refusing to seed China finance demonstration outside fresh desktop initialization.');
        }

        // Fresh synthetic finance books only. Drafts require a real independent reviewer.
        // No synthetic login account, no fabricated ledger posting and no conversion of legacy demo rows.
        $cnLedger = app(\App\Services\ChinaAccounting\LedgerService::class);
        $openingDay = now()->startOfMonth()->toDateString();
        $generalBook = $cnLedger->createBook('星禾优选商贸（一般纳税人·虚构财务演示）','general',$openingDay,$actor);
        $smallBook = $cnLedger->createBook('青禾零售（小规模纳税人·虚构财务演示）','small',$openingDay,$actor);
        foreach ([$generalBook=>1000000, $smallBook=>500000] as $cnBook=>$cnOpening) {
            $cnLedger->createDraft((int)$cnBook,$openingDay,'演示期初：虚构投资款，需独立复核后记账',[
                ['account_code'=>'1002','debit_cents'=>$cnOpening,'credit_cents'=>0,'partner'=>null],
                ['account_code'=>'3001','debit_cents'=>0,'credit_cents'=>$cnOpening,'partner'=>null],
            ],$actor,'demo:opening','opening');
        }
        // Separate synthetic transactions for comparison. VAT references are ancillary, not posted journal entries.
        if ($openingDay >= '2026-01-01') {
            $vat = app(\App\Services\ChinaAccounting\VatRegister::class);
            foreach ([[$generalBook,1300,'22210102','113.00'],[$smallBook,300,'22210103','103.00']] as [$cnBook,$tax,$account,$gross]) {
                $cnLedger->createDraft($cnBook,$openingDay,'演示赊销：模拟普通货物、税率按演示选择，不自动记账',[
                    ['account_code'=>'1122','debit_cents'=>10000+$tax,'credit_cents'=>0,'partner'=>'虚构客户甲'],
                    ['account_code'=>'5001','debit_cents'=>0,'credit_cents'=>10000,'partner'=>null],
                    ['account_code'=>$account,'debit_cents'=>0,'credit_cents'=>$tax,'partner'=>null],
                ],$actor,'demo:DEMO-S-001','business');
                $ruleId = (int)DB::table('cn_vat_rules')->whereNull('book_id')->where('rate_bp',$tax)->value('id');
                $vat->record($cnBook,['direction'=>'sale','reference'=>'DEMO-S-001','rule_id'=>$ruleId,'tax_date'=>$openingDay,
                    'amount'=>$gross,'price_mode'=>'gross','invoice_type'=>'none','note'=>'虚构税务台账，仅供面试演示；不自动过账，不代表申报税额'],$actor);
            }
        }

    }
}
