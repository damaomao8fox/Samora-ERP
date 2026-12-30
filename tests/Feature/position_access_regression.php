<?php

// Standalone integration regression, no PHPUnit/vendor-dev or installed ERP database required.
// php tests/Feature/position_access_regression.php
use App\Models\User\User;
use App\Services\Authorization\PositionAccess;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

chdir(dirname(__DIR__, 2));
foreach (['APP_ENV'=>'testing','DB_CONNECTION'=>'sqlite','DB_DATABASE'=>':memory:','DB_URL'=>'',
    'SESSION_DRIVER'=>'array','CACHE_STORE'=>'array','CACHE_DRIVER'=>'array'] as $key=>$value) {
    putenv("$key=$value"); $_ENV[$key] = $_SERVER[$key] = $value;
}
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();
config(['database.default'=>'sqlite','database.connections.sqlite.database'=>':memory:',
    'database.connections.sqlite.url'=>null,'session.driver'=>'array','cache.default'=>'array']);
DB::purge('sqlite');
if (DB::connection()->getDatabaseName() !== ':memory:') throw new RuntimeException('Refuse non-memory database');
if ($kernel->call('migrate', ['--force'=>true]) !== 0) throw new RuntimeException($kernel->output());

$n = 0;
$eq = function ($got, $want, string $case) use (&$n) {
    if ($got !== $want) throw new RuntimeException($case.': expected '.json_encode($want).', got '.json_encode($got));
    echo 'PASS '.(++$n)." $case\n";
};
$makeUser = function ($name, $role, $verified) {
    $u = new User();
    $u->name = $name; $u->email = $name.'@example.invalid'; $u->password = 'synthetic';
    $u->role = $role; $u->email_verified_at = $verified ? now() : null; $u->save();
    return $u;
};
$makePosition = function ($name, $owner, $warehouse, $keys, $whIds, $users) {
    $p = DB::table('rbac_positions')->insertGetId(['name'=>$name,'owner_scope'=>$owner,'warehouse_scope'=>$warehouse]);
    foreach ($keys as $key) DB::table('rbac_position_permissions')->insert(['position_id'=>$p,'permission_key'=>$key]);
    foreach ($whIds as $id) DB::table('rbac_position_warehouses')->insert(['position_id'=>$p,'warehouse_id'=>$id]);
    foreach ($users as $u) DB::table('rbac_user_positions')->insert(['position_id'=>$p,'user_id'=>$u->id]);
    return $p;
};
$admin = $makeUser('admin', 'admin', true);
$u = $makeUser('staff', 'standard', true);
$other = $makeUser('other', 'standard', true);
$pending = $makeUser('pending', 'standard', false);
$w1 = (int) DB::table('warehouses')->where('is_default', true)->value('id');
$w2 = (int) DB::table('warehouses')->insertGetId(['code'=>'S2','name'=>'QA 2']);
$w3 = (int) DB::table('warehouses')->insertGetId(['code'=>'S3','name'=>'QA 3']);
$view = 'inventory.warehouses.view'; $move = 'inventory.transfer'; $issue = 'inventory.issue';
$rt = 'inventory.returns.create'; $sales = 'sales.view'; $ex = 'expense.view';
$a = app(PositionAccess::class);

$eq($a->allows($admin, $move, [$w1, $w2], $other->id), true, 'verified admin retains access');
$eq($a->allows($admin, []), false, 'empty permission is not a grant');
$eq($a->allows($admin, [$sales,'made.up']), false, 'unknown key does not grant admin or mix with valid keys');
$eq($a->allows($u, $view), false, 'existing standard account without a position has no grant');
$eq($a->allowedWarehouseIds(null, $view), [], 'guest gets an empty filter');
$eq($a->allows($u, $sales, [], 0), false, 'cannot silently treat invalid owner as no filter');

$p1 = $makePosition('warehouse one', 'own', 'selected', [$view,$move,$sales], [$w1], [$u,$pending]);
$p2 = $makePosition('warehouse two', 'all', 'selected', [$view,$move,$issue,$sales], [$w2], [$u]);
$p3 = $makePosition('incomplete keys', 'all', 'selected', [$rt,'purchase.view'], [$w1], [$u]);
$eq($a->allows($u, 'purchase.view', [$w1], $u->id), true, 'purchase menu is independently granted');
$eq($a->allows($u, [$sales,'purchase.view'], [$w1], $u->id), false, 'individually valid menus cannot compose into one grant');
$eq($a->allows($u, [$sales,$move], [$w1], $u->id), true, 'multiple keys on a single position satisfy a composite grant');
$eq($a->allows($u, $move, [$w1], $u->id), true, 'own + selected warehouse permitted');
$eq($a->allows($u, $move, [$w1], $other->id), false, 'cannot borrow all-owner scope from another warehouse');
$eq($a->allows($u, $move, [$w2], $other->id), true, 'all-owner grant applies to its own warehouse');
$eq($a->allows($u, $move, [$w1,$w2], $u->id), false, 'two separate positions cannot authorize both transfer endpoints');
$eq($a->allows($u, $issue, [$w1], $u->id), false, 'action cannot be borrowed from a different warehouse');
$eq($a->allows($u, [$issue,$rt]), false, 'partial key sets cannot be combined');
$eq($a->allows($u, $rt, [$w1]), false, 'action without its menu in the same position is denied');
$eq($a->allows($pending, $move, [$w1], $pending->id), false, 'unverified assigned user denied');
$eq($a->allows($u, $view, ['1x']), false, 'invalid warehouse IDs deny the entire check');
$eq($a->allows($u, $view, []), true, 'navigation uses a qualifying position without a requested record');
$eq($a->allowedWarehouseIds($u,$view,$u->id), [$w1,$w2], 'own records allow either individually granted warehouse');
$eq($a->allowedWarehouseIds($u,$view,$other->id), [$w2], 'other-owned records only visible in second warehouse');
$eq($a->allowedOwnerIds($u,$sales,[$w1]), [(int) $u->id], 'legacy sale document posted at default warehouse is owner-scoped');
$eq($a->allowedOwnerIds($u,$sales,[$w2]), null, 'all owners in warehouse two');
$eq($a->allowedWarehouseIds($u,$move,$u->id,[$w1]), [$w1], 'eligible transfer destinations share a single grant with source');
$eq($a->allowedWarehouseIds($u,$move,$other->id,[$w1]), [], 'eligible destinations cannot borrow another owner scope');
$eq($a->allowedOwnerIds($u,$sales,[$w3]), [], 'no owners in unassigned warehouse');
$eq($a->allowedOwnerIds($u,$sales,[$w1,$w2]), [], 'list scope cannot join positions to cover all warehouse IDs');

Schema::create('qa_rbac_rows', function (Blueprint $t) {
    $t->id(); $t->unsignedBigInteger('warehouse_id')->nullable(); $t->unsignedBigInteger('creator_id')->nullable();
});
foreach ([[$w1,$u->id],[$w1,$other->id],[$w2,$u->id],[$w2,$other->id],[$w1,null],[$w2,null],[$w3,$u->id],[null,$u->id]] as [$w,$o]) {
    DB::table('qa_rbac_rows')->insert(['warehouse_id'=>$w,'creator_id'=>$o]);
}
$rows = fn($who,$keys) => $a->scopeRows(DB::table('qa_rbac_rows as x'),$who,$keys,
    'x.warehouse_id','x.creator_id')->orderBy('x.id')->pluck('x.id')->map(fn($v)=>(int)$v)->all();
$eq($rows($u,$view), [1,3,4,6], 'query enforces OR of same-position conjunctions, including NULL owners/warehouses');
$eq($rows($pending,$view), [], 'list rows fail closed without qualifying grant');
$eq($rows($admin,$view), range(1,8), 'admin can still inspect ownerless historical records');
DB::table('rbac_positions')->where('id',$p2)->update(['is_active'=>false]);
$eq($rows($u,$view), [1], 'disable immediately affects the same user and service instance');
DB::table('rbac_user_positions')->where(['position_id'=>$p1,'user_id'=>$u->id])->delete();
$eq($a->allows($u,$view), false, 'unassignment immediately revokes access');

$empty = $makePosition('expense clerk', 'own', 'selected', [$view,$ex,'inventory.warehouses.create'], [], [$u]);
$eq($a->allows($u,$view), false, 'empty warehouse selection does not grant inventory menus');
$eq($a->allowedWarehouseIds($u,$view), [], 'empty warehouse selection never means all');
$eq($a->allowedOwnerIds($u,$ex), [(int)$u->id], 'owner-only expenses need no fictional warehouse');
$eq($a->allows($u,$ex,[],$other->id), false, 'owner-only expense grant denies another owner');
DB::table('rbac_position_warehouses')->insert(['position_id'=>$empty,'warehouse_id'=>$w3]);
$eq($a->allows($u,'inventory.warehouses.create'), false, 'selected warehouse cannot mint a new warehouse');
DB::table('rbac_positions')->where('id',$empty)->update(['warehouse_scope'=>'all']);
$eq($a->allows($u,'inventory.warehouses.create'), true, 'all warehouses plus explicit create operation may create');
$eq($a->allowedWarehouseIds($u,$view,$u->id), null, 'all warehouse scope represented separately from no access');
DB::table('rbac_positions')->where('id',$empty)->delete();
$eq(DB::table('rbac_user_positions')->where('position_id',$empty)->exists(), false, 'deleted position cascades assignments');
$eq($a->allows($u,$ex), false, 'deleted position grants nothing');
DB::table('users')->where('id',$admin->id)->update(['role'=>'standard']);
$eq($a->allows($admin,$view), false, 'even a stale previously-admin instance cannot retain privileges');
echo "$n isolated position policy checks passed.\n";
