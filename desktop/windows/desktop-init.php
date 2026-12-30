<?php
// Local desktop package first-run setup. Only called by the Windows launcher.
if (PHP_SAPI !== 'cli' || getenv('SAMORA_DESKTOP') !== '1' || getenv('SAMORA_INIT') !== '1') { exit(2); }
$name = getenv('SAMORA_ADMIN_NAME');
$email = getenv('SAMORA_ADMIN_EMAIL');
$password = getenv('SAMORA_ADMIN_PASSWORD');
if (!$name || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password ?: '') < 10) {
    fwrite(STDERR, "Invalid first administrator details.\n"); exit(2);
}
require __DIR__.'/vendor/autoload.php';
$_SERVER['argv'][1] = 'migrate';
$app = require __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
try {
    $exit = $kernel->call('migrate', ['--force'=>true]);
    echo $kernel->output();
    if ($exit !== 0) { exit($exit); }
    Illuminate\Support\Facades\DB::transaction(function () use ($name, $email, $password, $app) {
        if (App\Models\User\User::count() !== 0) {
            throw new RuntimeException('Refusing to initialize a database that already contains users.');
        }
        $admin = new App\Models\User\User();
        $admin->name = $name;
        $admin->email = $email;
        $admin->password = Illuminate\Support\Facades\Hash::make($password);
        $admin->email_verified_at = now();
        $admin->role = 'admin';
        $admin->save();
        foreach ([
            Database\Seeders\CompanySeeder::class,
            Database\Seeders\WebpageSeeder::class,
            Database\Seeders\CmsNavMenuSeeder::class,
            Database\Seeders\CmsThemeSeeder::class,
            Database\Seeders\AccountingSeeder::class,
            Database\Seeders\PaymentTypesSeeder::class,
            Database\Seeders\TeamSeeder::class,
        ] as $seeder) {
            $app->make($seeder)->run();
        }
        require_once __DIR__.'/desktop-demo-seed.php';
        seedInterviewDemo((int)$admin->id);
        $inventory = app(\App\Services\Inventory\WarehouseInventoryService::class);
        $inventory->initializeUntrackedProducts();
        // Fresh synthetic demo only: distribute several sample products into two additional warehouses.
        $shop = Illuminate\Support\Facades\DB::table('warehouses')->insertGetId(['code'=>'DEMO-SHOP','name'=>'门店演示仓','is_default'=>false,'created_at'=>now(),'updated_at'=>now()]);
        $reserve = Illuminate\Support\Facades\DB::table('warehouses')->insertGetId(['code'=>'DEMO-RESERVE','name'=>'备货演示仓','is_default'=>false,'created_at'=>now(),'updated_at'=>now()]);
        $demoProducts = Illuminate\Support\Facades\DB::table('product')->where('stock_count','>=',12)->whereNull('base_product_id')->orderBy('product_id')->limit(4)->get();
        foreach ($demoProducts as $index => $product) {
            $inventory->transfer($inventory->defaultWarehouseId(), $index < 2 ? $shop : $reserve, (int)$product->product_id, 3, '初始化虚拟企业演示调拨');
        }


        // Fresh synthetic demo only: preconfigure example positions, never assign to registered accounts.
        $positions = [
            ['name'=>'仓管员（演示）','description'=>'限默认仓、门店演示仓，可出入库、调拨和盘点','owner'=>'all','scope'=>'selected','warehouses'=>[$inventory->defaultWarehouseId(),$shop],'permissions'=>['inventory.warehouses.view','inventory.receive','inventory.issue','inventory.transfer','inventory.count']],
            ['name'=>'销售查询岗（演示）','description'=>'可查询默认仓全体销售单，不可修改原单','owner'=>'all','scope'=>'selected','warehouses'=>[$inventory->defaultWarehouseId()],'permissions'=>['sales.view']],
            ['name'=>'采购查询岗（演示）','description'=>'可查询本人经办的默认仓采购单','owner'=>'own','scope'=>'selected','warehouses'=>[$inventory->defaultWarehouseId()],'permissions'=>['purchase.view']],
            ['name'=>'财务查询岗（演示）','description'=>'可只读查询销售、采购、费用单据','owner'=>'all','scope'=>'all','warehouses'=>[],'permissions'=>['sales.view','purchase.view','expense.view']],
            ['name'=>'退货经办岗（演示）','description'=>'仅本人经办原单且限默认仓和门店演示仓','owner'=>'own','scope'=>'selected','warehouses'=>[$inventory->defaultWarehouseId(),$shop],'permissions'=>['inventory.returns.view','inventory.returns.create']],
        ];
        foreach ($positions as $pos) {
            $id = Illuminate\Support\Facades\DB::table('rbac_positions')->insertGetId(['name'=>$pos['name'],'description'=>$pos['description'],'is_active'=>true,'owner_scope'=>$pos['owner'],'warehouse_scope'=>$pos['scope'],'created_at'=>now(),'updated_at'=>now()]);
            foreach ($pos['permissions'] as $key) Illuminate\Support\Facades\DB::table('rbac_position_permissions')->insert(['position_id'=>$id,'permission_key'=>$key]);
            foreach ($pos['warehouses'] as $warehouseId) Illuminate\Support\Facades\DB::table('rbac_position_warehouses')->insert(['position_id'=>$id,'warehouse_id'=>$warehouseId]);
        }

        // Fresh isolated sample books; never executed by desktop-upgrade.php.
        \Database\Seeders\ChinaFinanceDemoSeeder::seedForFreshDesktop((int)$admin->id);
    });
    echo "Samora local database initialized.\n";
} catch (Throwable $e) {
    fwrite(STDERR, get_class($e).": ".$e->getMessage()."\n");
    exit(1);
}
