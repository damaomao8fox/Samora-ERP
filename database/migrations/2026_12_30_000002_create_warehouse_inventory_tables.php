<?php

use App\Services\Inventory\WarehouseInventoryService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // SQLite's integer affinity already stores fractional NUMERIC values losslessly
        // at the application's scale. Avoid rebuilding a referenced legacy table there.
        $driver = DB::getDriverName();
        if ($driver !== 'sqlite') {
            Schema::table('product', fn (Blueprint $t) => $t->decimal('stock_count', 14, 2)->nullable()->change());
        }
        Schema::create('warehouses', function (Blueprint $t) {
            $t->id();
            $t->string('code', 32)->unique();
            $t->string('name', 100);
            $t->boolean('is_default')->default(false);
            $t->timestamps();
        });
        Schema::create('warehouse_stocks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('warehouse_id')->constrained('warehouses')->restrictOnDelete();
            $t->foreignId('product_id')->references('product_id')->on('product')->restrictOnDelete();
            $t->decimal('quantity', 14, 2)->default(0);
            $t->timestamps();
            $t->unique(['warehouse_id', 'product_id']);
        });
        Schema::create('stock_movements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('warehouse_id')->constrained('warehouses')->restrictOnDelete();
            $t->foreignId('product_id')->references('product_id')->on('product')->restrictOnDelete();
            $t->string('type', 24);
            $t->decimal('quantity', 16, 2);
            $t->decimal('delta', 16, 2);
            $t->decimal('before_quantity', 14, 2);
            $t->decimal('after_quantity', 14, 2);
            $t->string('reason');
            $t->string('reference_type', 64)->nullable();
            $t->unsignedBigInteger('reference_id')->nullable();
            $t->unsignedBigInteger('actor_id')->nullable();
            $t->string('operation_key', 128)->nullable()->unique();
            $t->char('request_hash', 64)->nullable();
            $t->timestamp('created_at');
            $t->index(['warehouse_id','product_id','id']);
            $t->index(['reference_type','reference_id']);
        });
        DB::table('warehouses')->insert(['code'=>'MAIN','name'=>'默认仓库','is_default'=>true,'created_at'=>now(),'updated_at'=>now()]);
        app(WarehouseInventoryService::class)->initializeUntrackedProducts();
        // Journal entries are corrected by compensating movements, never editing history.
        foreach (['UPDATE','DELETE'] as $action) {
            $name = 'stock_movements_no_'.strtolower($action);
            if ($driver === 'sqlite') {
                DB::unprepared("CREATE TRIGGER $name BEFORE $action ON stock_movements BEGIN SELECT RAISE(ABORT,'stock ledger is append-only'); END");
            } elseif (in_array($driver, ['mysql','mariadb'], true)) {
                DB::unprepared("CREATE TRIGGER $name BEFORE $action ON stock_movements FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='stock ledger is append-only'");
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('warehouse_stocks');
        Schema::dropIfExists('warehouses');
        // Keep the exact aggregate: reverting its type to integer would lose stock.
    }
};
