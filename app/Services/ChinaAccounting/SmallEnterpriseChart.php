<?php

namespace App\Services\ChinaAccounting;

/** Opening template, versioned per book, not a conversion of historical source data.
 * Account codes: 财政部《小企业会计准则》附录; 5403 renamed following 财会〔2016〕22号.
 * 222101xx are local auxiliary accounts, not a representation of the full VAT schedule.
 */
final class SmallEnterpriseChart
{
    public const STANDARD = 'CN_SMALL_2013';

    public static function rows(int $bookId): array
    {
        $groups = [
            'asset/debit' => '1001:库存现金 1002:银行存款 1012:其他货币资金 1101:短期投资 1121:应收票据 1122:应收账款 1123:预付账款 1131:应收股利 1132:应收利息 1221:其他应收款 1401:材料采购 1402:在途物资 1403:原材料 1404:材料成本差异 1405:库存商品 1408:委托加工物资 1411:周转材料 1421:消耗性生物资产 1501:长期债券投资 1511:长期股权投资 1601:固定资产 1604:在建工程 1605:工程物资 1606:固定资产清理 1621:生产性生物资产 1701:无形资产 1801:长期待摊费用 1901:待处理财产损溢',
            'asset/credit' => '1407:商品进销差价 1602:累计折旧 1622:生产性生物资产累计折旧 1702:累计摊销',
            'liability/credit' => '2001:短期借款 2201:应付票据 2202:应付账款 2203:预收账款 2211:应付职工薪酬 2221:应交税费 22210102:应交增值税（销项税额） 22210103:应交增值税（小规模） 2231:应付利息 2232:应付利润 2241:其他应付款 2401:递延收益 2501:长期借款 2701:长期应付款',
            'liability/debit' => '22210101:应交增值税（进项税额）',
            'equity/credit' => '3001:实收资本 3002:资本公积 3101:盈余公积 3103:本年利润 3104:利润分配',
            'cost/debit' => '4001:生产成本 4101:制造费用 4301:研发支出 4401:工程施工 4403:机械作业',
            'income/credit' => '5001:主营业务收入 5051:其他业务收入 5111:投资收益 5301:营业外收入',
            'expense/debit' => '5401:主营业务成本 5402:其他业务成本 5403:税金及附加 5601:销售费用 5602:管理费用 5603:财务费用 5711:营业外支出 5801:所得税费用',
        ];
        $rows = [];
        foreach ($groups as $key=>$set) {
            [$category,$side] = explode('/', $key);
            foreach (explode(' ', $set) as $item) {
                [$code,$name] = explode(':', $item, 2);
                $rows[] = ['book_id'=>$bookId,'code'=>$code,'name'=>$name,'category'=>$category,'normal_side'=>$side];
            }
        }
        return $rows;
    }
}
