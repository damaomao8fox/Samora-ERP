<?php
// Opt-in package variant: only called inside the fresh desktop initialization transaction.
function seedInterviewDemo(int $adminId): void
{
    $db = \Illuminate\Support\Facades\DB::class;
    $fixture = json_decode(file_get_contents(__DIR__.'/desktop-demo-data.json'), true, 512, JSON_THROW_ON_ERROR);
    if ($fixture['format'] !== 1 || $db::connection()->getDriverName() !== 'sqlite') {
        throw new RuntimeException('Invalid desktop demo fixture or database driver.');
    }
    $reference = new DateTimeImmutable($fixture['reference_date']);
    $days = (int)$reference->diff(new DateTimeImmutable('today'))->format('%r%a');
    $lookup = ['ab_account_type','sale_invoice_payment_type','purchase_payment_type','expense_payment_type','webpage_category'];
    $order = ['ab_account_type','sale_invoice_payment_type','purchase_payment_type','expense_payment_type','webpage_category','ab_account','product_category','product_vendor','product','vendor','customer','expense_category','purchase','purchase_item','purchase_payment','sale_invoice','sale_invoice_item','sale_invoice_payment','expense','expense_item','expense_payment','website_order','website_order_item','todo','contact_message','webpage','webpage__webpage_category','journal_entry','journal_entry_item','ledger_entry'];
    $map = ['users' => [$fixture['source_admin_id'] => $adminId]];
    foreach ($order as $table) {
        $map[$table] = [];
        $entry = $fixture['tables'][$table];
        $pk = $entry['primary_key'];
        if (!in_array($table,$lookup,true) && $table !== 'webpage' && $db::table($table)->count() !== 0) {
            throw new RuntimeException("Refusing to seed nonempty business table: ".$table);
        }
        $fks = $db::select('PRAGMA foreign_key_list("'.$table.'")');
        if ($table === 'webpage__webpage_category') {
            $fks[] = (object)['table'=>'webpage','from'=>'webpage_id'];
            $fks[] = (object)['table'=>'webpage_category','from'=>'webpage_category_id'];
        }
        foreach ($entry['rows'] as $row) {
            $old = $row[$pk]; unset($row[$pk]);
            if (in_array($table,$lookup,true)) {
                $existing = $db::table($table)->whereRaw('lower(name) = lower(?)',[$row['name']])->first();
                if ($existing) { $map[$table][$old] = $existing->{$pk}; continue; }
            }
            foreach ($fks as $fk) {
                $col=$fk->from; $parent=$fk->table;
                if (isset($row[$col])) {
                    if (!isset($map[$parent][$row[$col]])) { throw new RuntimeException("Unmapped fixture foreign key: ".$table.".".$col); }
                    $row[$col]=$map[$parent][$row[$col]];
                }
            }
            foreach ($row as $key=>$value) {
                if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}(?: \d{2}:\d{2}:\d{2})?$/D',$value)) {
                    $row[$key]=(new DateTimeImmutable($value))->modify(($days>=0?'+':'').$days.' days')->format(strlen($value)===10?'Y-m-d':'Y-m-d H:i:s');
                }
            }
            $map[$table][$old]=$db::table($table)->insertGetId($row,$pk);
        }
    }
    $db::table('company')->update([
        'name'=>'星禾优选商贸（虚拟演示）',
        'short_name'=>'星禾优选',
        'tagline'=>'品质生活 · 智能经营',
        'address'=>'演示园区 1 号（虚构）',
        'email'=>'business@example.invalid',
        'brief_description'=>'虚拟零售企业面试演示数据，所有交易与联系方式均为测试数据。'
    ]);
    $counts=['product_category'=>4,'product'=>12,'customer'=>8,'vendor'=>4,'purchase'=>8,'sale_invoice'=>24,'expense'=>8,'website_order'=>6,'todo'=>5,'contact_message'=>3,'journal_entry'=>47,'ledger_entry'=>94];
    foreach($counts as $table=>$expected) if($db::table($table)->count()!==$expected) throw new RuntimeException('Unexpected demo row count: '.$table);
    if($db::table('users')->count()!==1 || count($db::select('PRAGMA foreign_key_check'))!==0) throw new RuntimeException('Demo integrity validation failed.');
    if(count($db::select("SELECT journal_entry_id FROM journal_entry_item GROUP BY journal_entry_id HAVING SUM(CASE type WHEN 'debit' THEN amount ELSE -amount END) != 0"))!==0) throw new RuntimeException('Unbalanced demo journal.');
    if(count($db::select("SELECT p.product_id FROM product p WHERE p.stock_count != p.opening_stock_count + COALESCE((SELECT SUM(quantity) FROM purchase_item WHERE product_id=p.product_id),0)-COALESCE((SELECT SUM(quantity) FROM sale_invoice_item WHERE product_id=p.product_id),0)"))!==0) throw new RuntimeException('Demo stock reconciliation failed.');
    echo "Synthetic interview data: 12 products, 24 sales, 8 purchases, 47 balanced journals.\n";
}
