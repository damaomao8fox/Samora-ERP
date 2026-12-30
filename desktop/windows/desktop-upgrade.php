<?php
if (PHP_SAPI !== 'cli' || getenv('SAMORA_DESKTOP') !== '1' || getenv('SAMORA_UPGRADE') !== '1') { exit(2); }
require __DIR__.'/vendor/autoload.php';
$_SERVER['argv'][1]='migrate';
$app=require __DIR__.'/bootstrap/app.php';
$kernel=$app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
try {
    if (DB::connection()->getDriverName() !== 'sqlite') throw new RuntimeException('Desktop upgrade requires SQLite.');
    $database=DB::connection()->getDatabaseName();
    if (!is_file($database) || !Schema::hasTable('migrations') || !Schema::hasTable('users')) throw new RuntimeException('Existing desktop database missing.');
    $files=json_decode(file_get_contents(__DIR__.'/desktop-upgrade-migrations.json'),true,512,JSON_THROW_ON_ERROR);
    if (!is_array($files)||count($files)<3) throw new RuntimeException('Desktop upgrade migration manifest invalid.');
    sort($files,SORT_STRING);
    $pending=[];
    foreach($files as $file){
        if(!is_string($file)||!preg_match('/^2026_12_30_\\d{6}_[a-z0-9_]+\\.php$/D',$file)||!is_file(__DIR__.'/database/migrations/'.$file))throw new RuntimeException('Invalid upgrade migration file.');
        if(!DB::table('migrations')->where('migration',basename($file,'.php'))->exists())$pending[]=$file;
    }
    if (!$pending) {
        foreach(['admin_invitations','warehouses','warehouse_stocks','stock_movements','inventory_returns','rbac_positions','rbac_position_permissions','rbac_position_warehouses','rbac_user_positions','cn_books','cn_accounts','cn_periods','cn_vouchers','cn_voucher_lines','cn_vat_rules','cn_vat_records','erp_module_flags'] as $table) if(!Schema::hasTable($table))throw new RuntimeException('Desktop schema incomplete.');
        echo "Desktop schema current.\n"; exit(0);
    }
    $parent=dirname($database).DIRECTORY_SEPARATOR.'Backups';
    if (!is_dir($parent) && !mkdir($parent,0700,true)) throw new RuntimeException('Cannot create backup folder.');
    $backup=$parent.DIRECTORY_SEPARATOR.'samora-before-schema-upgrade-'.date('Ymd-His').'-'.bin2hex(random_bytes(4)).'.sqlite';
    if (file_exists($backup)) throw new RuntimeException('Backup name conflict.');
    DB::connection()->getPdo()->prepare('VACUUM INTO ?')->execute([$backup]);
    $verify=new PDO('sqlite:'.$backup);
    if ($verify->query('PRAGMA quick_check')->fetchColumn() !== 'ok') throw new RuntimeException('Database backup failed verification.');
    $verify=null;
    $before=DB::table('users')->count();
    foreach($pending as $file){
        $exit=$kernel->call('migrate',['--path'=>'database/migrations/'.$file,'--force'=>true]);
        echo $kernel->output();
        if($exit!==0)throw new RuntimeException('Database upgrade failed; original backup retained.');
    }
    foreach(['admin_invitations','warehouses','warehouse_stocks','stock_movements','inventory_returns','rbac_positions','rbac_position_permissions','rbac_position_warehouses','rbac_user_positions','cn_books','cn_accounts','cn_periods','cn_vouchers','cn_voucher_lines','cn_vat_rules','cn_vat_records','erp_module_flags'] as $table) if(!Schema::hasTable($table))throw new RuntimeException('Expected desktop table missing: '.$table);
    if(DB::table('users')->count()!==$before || count(DB::select('PRAGMA foreign_key_check'))!==0)throw new RuntimeException('Upgrade validation failed; original backup retained.');
    echo "Desktop schema upgraded; existing accounts and business records retained.\n";
} catch(Throwable $e) { fwrite(STDERR,get_class($e).': '.$e->getMessage()."\n"); exit(1); }
