<?php

// Run with the bundled PHP CLI. Only ever connects to disposable, in-memory SQLite.
use App\Livewire\SaleInvoice\Dashboard\SaleInvoiceEditorAddItem;
use App\Models\Product\Product;
use App\Models\SaleInvoice\SaleInvoice;
use App\Models\User\User;
use App\Services\Inventory\TradeStockService;
use App\Services\Inventory\WarehouseInventoryService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

chdir(dirname(__DIR__, 2));
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
config(['database.default'=>'sqlite','database.connections.sqlite.database'=>':memory:',
    'database.connections.sqlite.url'=>null,'session.driver'=>'array','cache.default'=>'array']);
DB::purge('sqlite');
if (DB::connection()->getDatabaseName() !== ':memory:') throw new RuntimeException('Expected in-memory fixture');
if ($kernel->call('migrate', ['--force'=>true]) !== 0) throw new RuntimeException($kernel->output());

$check = function (bool $ok, string $what) {
    if (!$ok) throw new RuntimeException("FAIL: $what");
    echo "PASS: $what\n";
};
$reject = function (callable $fn, string $class, string $what) use ($check) {
    try { $fn(); } catch (Throwable $e) {
        if (!$e instanceof $class) throw $e;
        $check(true, $what); return;
    }
    $check(false, $what);
};
$u = new User(); $u->name='QA'; $u->email='warehouse@example.test'; $u->password='not-a-login';
$u->role='admin'; $u->email_verified_at=now(); $u->save(); auth()->login($u);

$makeProduct = fn($name,$qty,$extra=[]) => DB::table('product')->insertGetId($extra + ['name'=>$name,
   'selling_price'=>10,'description'=>'synthetic','featured_product'=>'no','stock_count'=>$qty,'stock_applicable'=>'yes']);
$sku = $makeProduct('fixture base', 15, ['is_base_product'=>true]);
$sub = $makeProduct('fixture carton',null,['base_product_id'=>$sku,'inventory_unit_consumption'=>3]);
$negative = $makeProduct('fixture historical shortfall',-2);
$stock = app(WarehouseInventoryService::class);
$stock->initializeUntrackedProducts(); $stock->initializeUntrackedProducts();
$main = $stock->defaultWarehouseId();
$qty = fn($warehouse,$product) => (float)DB::table('warehouse_stocks')->where(['warehouse_id'=>$warehouse,'product_id'=>$product])->value('quantity');
$total = fn($product) => (float)DB::table('product')->where('product_id',$product)->value('stock_count');
$check($qty($main,$sku) === 15.0 && $qty($main,$negative) === -2.0 &&
    DB::table('stock_movements')->where('type','opening')->count() === 2,'opening snapshot preserves even negative legacy stock; repeat imports are harmless');

$other = DB::table('warehouses')->insertGetId(['code'=>'QA2','name'=>'第二仓','is_default'=>false]);
$t = $stock->transfer($main,$other,$sku,4,'分仓',$u->id,'transfer-1');
$check($stock->transfer($main,$other,$sku,'4.00','分仓',$u->id,'transfer-1') === $t &&
    $qty($main,$sku) === 11.0 && $qty($other,$sku) === 4.0 && $total($sku) === 15.0, 'two-leg transfer is conserved and retry-safe');
$reject(fn()=>$stock->transfer($main,$other,$sku,5,'分仓',$u->id,'transfer-1'),ValidationException::class,'same key cannot carry a different operation');
$reject(fn()=>$stock->count($main,$sku,100,'过期盘点',$u->id,null,15),ValidationException::class,'stale count rejected');
$reject(fn()=>DB::table('stock_movements')->where('id',$t)->update(['reason'=>'changed']),QueryException::class,'journal is immutable');
$stock->count($main,$sku,'11.25','实盘',$u->id,null,11);
$check($qty($main,$sku)===11.25 && $total($sku)===15.25,'fractional count reconciles warehouse and total');

$invoice = DB::table('sale_invoice')->insertGetId(['sale_invoice_date'=>'2026-12-30','payment_status'=>'pending','creation_status'=>'progress','creator_id'=>$u->id]);
$purchase = DB::table('purchase')->insertGetId(['purchase_date'=>'2026-12-30','creation_status'=>'progress','creator_id'=>$u->id]);
$trade = app(TradeStockService::class);
$trade->addPurchase($purchase,$sub,'1.25','箱',10);
$check($qty($main,$sku) === 15.0 && $total($sku)===19.0,'purchase of 1.25 cartons x 3 adds 3.75 stock units');
$sale = new SaleInvoiceEditorAddItem();
$sale->saleInvoice = SaleInvoice::findOrFail($invoice);
$sale->selectedProduct = Product::findOrFail($sub); $sale->product_id=$sub; $sale->quantity=2;
$sale->addItemToSaleInvoice();
$check($qty($main,$sku) === 9.0 && $total($sku) === 13.0 && DB::table('sale_invoice_item')->where('sale_invoice_id',$invoice)->count()===1,
   'sale editor posts a 2-carton sale through the default warehouse');
$reject(fn()=>$trade->addSale($invoice,$sub,4),ValidationException::class,'cannot sell from another warehouse implicitly');
$check((int)DB::table('sale_invoice_item')->where('sale_invoice_id',$invoice)->value('quantity')===2 &&
    $total($sku)===13.0,'failed sale rolls back both invoice and ledger');
$purchaseLine=DB::table('purchase_item')->where('purchase_id',$purchase)->value('purchase_item_id');
$trade->removeLine('purchase',$purchase,$purchaseLine);
$check($qty($main,$sku)===5.25,'cancelling draft purchase reverses exact stock units');
$trade->removeDocument('sale',$invoice);
$check($qty($main,$sku)===11.25 && $total($sku)===15.25,'deleting draft sale reverses all line movements');
DB::table('purchase')->where('purchase_id',$purchase)->update(['creation_status'=>'created']);
$reject(fn()=>$trade->addPurchase($purchase,$sku,2,'件',1),ValidationException::class,'completed original may not be changed');
$u->role='user'; $u->save();
$reject(fn()=>$trade->removeDocument('purchase',$purchase),AuthorizationException::class,'standard account cannot mutate inventory through legacy document service');
