<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('inventory_returns', function (Blueprint $t) {
            $t->id();
            $t->string('kind', 8);
            $t->unsignedBigInteger('document_id');
            $t->unsignedBigInteger('sale_invoice_item_id')->nullable();
            $t->unsignedBigInteger('purchase_item_id')->nullable();
            $t->foreign('sale_invoice_item_id')->references('sale_invoice_item_id')->on('sale_invoice_item')->restrictOnDelete();
            $t->foreign('purchase_item_id')->references('purchase_item_id')->on('purchase_item')->restrictOnDelete();
            $t->unsignedBigInteger('product_id');
            $t->foreign('product_id')->references('product_id')->on('product')->restrictOnDelete();
            $t->foreignId('warehouse_id')->constrained('warehouses')->restrictOnDelete();
            $t->string('product_name');
            $t->string('unit')->nullable();
            $t->decimal('original_quantity', 14, 2);
            $t->decimal('quantity', 14, 2);
            $t->decimal('unit_price', 14, 2)->nullable();
            $t->string('reason', 200);
            $t->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $t->uuid('operation_key')->unique();
            $t->timestamp('created_at');
            $t->index(['kind', 'document_id']);
            $t->index('sale_invoice_item_id');
            $t->index('purchase_item_id');
        });
        $this->protectRecords();
    }

    // SQLite desktop & MySQL server: protect history even from query-builder bulk edits.
    // Payments can still be reconciled. No trigger touches cash, balances or other documents.
    private function protectRecords(): void
    {
        $sqlite = DB::getDriverName() === 'sqlite';
        if (! $sqlite && ! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }
        $guard = function ($name, $table, $event, $condition) use ($sqlite) {
            $msg = 'Posted inventory return: original line and return records are read-only.';
            $body = $sqlite
                ? "WHEN ($condition) BEGIN SELECT RAISE(ABORT, '$msg'); END"
                : "FOR EACH ROW BEGIN IF ($condition) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='$msg'; END IF; END";
            DB::unprepared("CREATE TRIGGER $name BEFORE $event ON $table $body");
        };
        $changed = fn ($col) => $sqlite ? "OLD.$col IS NOT NEW.$col" : "NOT (OLD.$col <=> NEW.$col)";
        $guard('sr_return_no_update', 'inventory_returns', 'UPDATE', '1=1');
        $guard('sr_return_no_delete', 'inventory_returns', 'DELETE', '1=1');
        foreach (['sale' => ['sale_invoice', 'sale_invoice_item', 'price_per_unit'],
                  'purchase' => ['purchase', 'purchase_item', 'purchase_price_per_unit']] as $kind => [$doc, $item, $price]) {
            $docId = $doc.'_id';
            $has = fn ($rec) => "EXISTS (SELECT 1 FROM inventory_returns WHERE kind='$kind' AND document_id=$rec.$docId)";
            $lineCols = [$docId, $item.'_id', 'quantity', 'product_id', 'unit', $price, 'deleted_at'];
            $docCols = [$docId, 'creation_status', 'deleted_at'];
            if ($kind === 'purchase') {
                $lineCols[] = 'purchase_price_total';
                array_push($docCols, 'vendor_id', 'purchase_date');
            } else {
                array_push($docCols, 'customer_id', 'total_amount', 'sale_invoice_date');
            }
            $guard("sr_{$kind}_line_update", $item, 'UPDATE',
                '('.$has('OLD').' OR '.$has('NEW').') AND ('.implode(' OR ', array_map($changed, $lineCols)).')');
            $guard("sr_{$kind}_line_delete", $item, 'DELETE', $has('OLD'));
            $guard("sr_{$kind}_line_insert", $item, 'INSERT', $has('NEW'));
            $guard("sr_{$kind}_doc_update", $doc, 'UPDATE',
                $has('OLD').' AND ('.implode(' OR ', array_map($changed, $docCols)).')');
            $guard("sr_{$kind}_doc_delete", $doc, 'DELETE', $has('OLD'));
        }
    }

    public function down(): void
    {
        if (in_array(DB::getDriverName(), ['sqlite', 'mysql', 'mariadb'], true)) {
            $names = ['sr_return_no_update', 'sr_return_no_delete'];
            foreach (['sale', 'purchase'] as $kind) {
                foreach (['line_update', 'line_delete', 'line_insert', 'doc_update', 'doc_delete'] as $suffix) {
                    $names[] = "sr_{$kind}_{$suffix}";
                }
            }
            foreach ($names as $name) {
                DB::unprepared("DROP TRIGGER IF EXISTS $name");
            }
        }
        Schema::dropIfExists('inventory_returns');
    }
};
