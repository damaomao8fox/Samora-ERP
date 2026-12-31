<?php
// Only executed via the isolated Docker smoke test. No dependency on tinker/dev packages.
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use App\Models\User\User;

if (DB::getDriverName() !== 'mysql' || config('database.connections.mysql.host') !== 'db') {
    fwrite(STDERR, "Expected the disposable Compose MySQL service.\n");
    exit(1);
}
$action = $argv[1] ?? '';
$marker = $argv[2] ?? '';
if (! preg_match('/\A[a-f0-9]{16}\z/', $marker)) {
    exit(2);
}
$productName = 'qa-item-'.$marker;
$warehouseCode = 'QA-'.strtoupper($marker);
if ($action === 'product') {
    if (User::count() !== 1 || User::where('email', 'owner-'.$marker.'@example.test')->where('role','admin')->count() !== 1) {
        exit(3);
    }
    $value = DB::table('product')->insertGetId([
        'name'=>$productName, 'description'=>'Disposable smoke-test item', 'selling_price'=>1,
        'stock_count'=>0, 'stock_applicable'=>'yes', 'inventory_unit'=>'pcs', 'featured_product'=>'no',
    ], 'product_id');
} elseif ($action === 'verification') {
    // Test the normal signed verification route, not a real external email provider.
    $u = User::where('email', 'member-'.$marker.'@example.test')->where('role', 'standard')->firstOrFail();
    if ($u->hasVerifiedEmail()) { exit(4); }
    $value = URL::temporarySignedRoute('verification.verify', now()->addMinutes(5),
        ['id'=>$u->getKey(), 'hash'=>sha1($u->getEmailForVerification())]);
} elseif ($action === 'state') {
    $m = app('migrator');
    $expected = array_keys($m->getMigrationFiles(database_path('migrations')));
    $ran = $m->getRepository()->getRan();
    $product = DB::table('product')->where('name', $productName)->value('product_id');
    $main = DB::table('warehouses')->where('code','MAIN')->where('is_default',true)->first();
    $value = [
        'migrations'=>count($ran), 'pending'=>count(array_diff($expected, $ran)),
        'users'=>User::count(), 'company'=>DB::table('company')->count(),
        'main'=>$main?->id, 'warehouse'=>DB::table('warehouses')->where('code',$warehouseCode)->value('id'),
        'quantity'=>$product && $main ? DB::table('warehouse_stocks')->where('warehouse_id', $main->id)->where('product_id', $product)->value('quantity') : null,
        'receipts'=>$product ? DB::table('stock_movements')->where('type','receive')->where('product_id',$product)->count() : 0,
        'collaboration'=>(bool) DB::table('erp_module_flags')->where('module_key','collaboration')->value('enabled'),
        'mail'=>config('mail.default'), 'desktop'=>(bool) config('app.desktop_mode'),
    ];
} else { exit(5); }
echo json_encode($value, JSON_THROW_ON_ERROR);
