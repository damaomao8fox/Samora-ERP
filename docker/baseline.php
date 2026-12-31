<?php
declare(strict_types=1);
// Only run from the container entrypoint. No credentials/accounts or example orders.
if (PHP_SAPI !== 'cli') { exit(2); }
require dirname(__DIR__).'/vendor/autoload.php';
$_SERVER['argv'][1] = 'db:seed';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
if (DB::getDriverName() !== 'mysql') { throw new RuntimeException('MySQL is required.'); }
if ((int) DB::selectOne("SELECT GET_LOCK('samora_docker_baseline', 60) AS acquired")->acquired !== 1) {
    throw new RuntimeException('Initialization lock timed out.');
}
try {
    DB::transaction(static function () use ($app): void {
        // All writes below are one transaction. Existing databases are never
        // reset or given fixture data. Company is the baseline's sentinel.
        if (DB::table('company')->exists()) { return; }
        foreach (['users', 'webpage', 'ab_account_type', 'team'] as $table) {
            if (DB::table($table)->exists()) {
                throw new RuntimeException('Existing nonempty database lacks company configuration; automatic seeding refused.');
            }
        }
        foreach ([
            Database\Seeders\CompanySeeder::class, Database\Seeders\WebpageSeeder::class,
            Database\Seeders\CmsNavMenuSeeder::class, Database\Seeders\CmsThemeSeeder::class,
            Database\Seeders\AccountingSeeder::class, Database\Seeders\PaymentTypesSeeder::class,
            Database\Seeders\TeamSeeder::class,
        ] as $class) { $app->make($class)->run(); }
        echo "Initialized basic company and reference data. No accounts created.\n";
    });
} finally {
    DB::selectOne("SELECT RELEASE_LOCK('samora_docker_baseline')");
}
