<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Opt-in books only. Never reinterpret legacy currencies, journal entries or synthetic interview data.
        Schema::create('cn_books', function (Blueprint $t) {
            $t->id();
            $t->string('name', 120)->unique();
            $t->string('standard_code', 32);
            $t->string('currency', 3);
            $t->enum('taxpayer_type', ['small','general']);
            $t->date('start_date');
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
        });
        Schema::create('cn_accounts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('book_id')->constrained('cn_books')->restrictOnDelete();
            $t->string('code', 24);
            $t->string('name', 120);
            $t->string('category', 20);
            $t->enum('normal_side', ['debit','credit']);
            $t->unique(['book_id','code']);
        });
        Schema::create('cn_periods', function (Blueprint $t) {
            $t->id();
            $t->foreignId('book_id')->constrained('cn_books')->restrictOnDelete();
            $t->string('period',7);
            $t->enum('status',['open','closed'])->default('open');
            $t->unsignedBigInteger('closed_by')->nullable();
            $t->timestamp('closed_at')->nullable();
            $t->unique(['book_id','period']);
        });
        Schema::create('cn_vouchers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('book_id')->constrained('cn_books')->restrictOnDelete();
            $t->date('voucher_date');
            $t->string('period',7);
            $t->string('kind',20);
            $t->enum('status',['draft','reviewed','posted','void'])->default('draft');
            $t->string('summary',255);
            $t->string('source_key',160)->nullable();
            $t->string('source_fingerprint',64)->nullable();
            $t->foreignId('reversal_of_id')->nullable()->constrained('cn_vouchers')->nullOnDelete();
            $t->unsignedBigInteger('created_by')->nullable();
            foreach (['reviewed','posted','voided'] as $step) {
                $t->unsignedBigInteger($step.'_by')->nullable();
                $t->timestamp($step.'_at')->nullable();
            }
            $t->timestamps();
            $t->unique(['book_id','source_key']);
            $t->index(['book_id','voucher_date','status']);
        });
        Schema::create('cn_voucher_lines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('voucher_id')->constrained('cn_vouchers')->restrictOnDelete();
            $t->foreignId('account_id')->constrained('cn_accounts')->restrictOnDelete();
            $t->unsignedBigInteger('debit_cents')->default(0);
            $t->unsignedBigInteger('credit_cents')->default(0);
            $t->string('partner',120)->nullable();
            $t->index(['account_id','voucher_id']);
        });

        // SQLite is the Windows desktop ledger. Also keep the service guards for all database drivers.
        if (DB::getDriverName() === 'sqlite') {
            foreach (['UPDATE','DELETE'] as $op) {
                DB::unprepared("CREATE TRIGGER cn_vhdr_".strtolower($op)." BEFORE $op ON cn_vouchers WHEN OLD.status='posted' BEGIN SELECT RAISE(ABORT,'Posted voucher is immutable'); END");
            }
            foreach (['INSERT','UPDATE','DELETE'] as $op) {
                $predicates = [];
                if ($op !== 'INSERT') $predicates[] = "(SELECT status FROM cn_vouchers WHERE id=OLD.voucher_id)<>'draft'";
                if ($op !== 'DELETE') {
                    $predicates[] = "(SELECT status FROM cn_vouchers WHERE id=NEW.voucher_id)<>'draft'";
                    $predicates[] = "(SELECT book_id FROM cn_vouchers WHERE id=NEW.voucher_id)<>(SELECT book_id FROM cn_accounts WHERE id=NEW.account_id)";
                    $predicates[] = "typeof(NEW.debit_cents)<>'integer' OR typeof(NEW.credit_cents)<>'integer' OR NEW.debit_cents<0 OR NEW.credit_cents<0 OR (NEW.debit_cents=0)=(NEW.credit_cents=0)";
                }
                DB::unprepared('CREATE TRIGGER cn_vline_'.strtolower($op)." BEFORE $op ON cn_voucher_lines WHEN (".implode(') OR (', $predicates).") BEGIN SELECT RAISE(ABORT,'Invalid or immutable voucher line'); END");
            }
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            foreach (['cn_vhdr_update','cn_vhdr_delete','cn_vline_insert','cn_vline_update','cn_vline_delete'] as $trigger) DB::unprepared('DROP TRIGGER IF EXISTS '.$trigger);
        }
        foreach (['cn_voucher_lines','cn_vouchers','cn_periods','cn_accounts','cn_books'] as $name) Schema::dropIfExists($name);
    }
};
