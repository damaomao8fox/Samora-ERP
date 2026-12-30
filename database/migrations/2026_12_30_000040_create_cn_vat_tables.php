<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('cn_vat_rules', function (Blueprint $t) {
            $t->id();
            $t->foreignId('book_id')->nullable()->constrained('cn_books')->restrictOnDelete();
            $t->string('label', 120);
            $t->string('seller_type', 12);
            $t->unsignedSmallInteger('rate_bp'); // 100 basis points = 1%
            $t->date('starts_on');
            $t->date('ends_on')->nullable();
            $t->string('basis', 400);
            $t->boolean('requires_ack')->default(false);
            $t->unsignedBigInteger('created_by')->nullable();
        });
        Schema::create('cn_vat_records', function (Blueprint $t) {
            $t->id();
            $t->foreignId('book_id')->constrained('cn_books')->restrictOnDelete();
            $t->foreignId('rule_id')->constrained('cn_vat_rules')->restrictOnDelete();
            $t->string('taxpayer_type',12);
            $t->string('direction',12);
            $t->date('tax_date');
            $t->string('reference',96);
            $t->string('invoice_type',16);
            $t->string('invoice_no',80)->nullable();
            $t->boolean('eligible')->default(false);
            $t->boolean('policy_ack')->default(false);
            $t->string('note',240)->nullable();
            $t->unsignedSmallInteger('rate_bp');
            $t->string('price_mode',12);
            $t->bigInteger('net_fen');
            $t->bigInteger('tax_fen');
            $t->bigInteger('gross_fen');
            $t->bigInteger('deductible_fen');
            $t->foreignId('reversal_of')->nullable()->unique()->constrained('cn_vat_records')->restrictOnDelete();
            $t->unsignedBigInteger('created_by');
            $t->timestamp('created_at');
            $t->unique(['book_id','direction','reference'],'cn_vat_record_ref_uniq');
            $t->index(['book_id','tax_date']);
        });
        $law = '《中华人民共和国增值税法》第十条、第十一条；须按实际交易内容选择。';
        $rows = [
            ['一般计税 · 13%', 'general',1300,null,$law,false],
            ['一般计税 · 9%',  'general',900,null,$law,false],
            ['一般计税 · 6%',  'general',600,null,$law,false],
            ['小规模简易计税 · 3%', 'small',300,null,$law,false],
            ['小规模 3% 减按 1% · 经确认适用','small',100,'2027-12-31','财政部 税务总局公告2026年第10号第三条（三）6：不含销售、出租不动产或者转让土地使用权。不自动判断起征点或适用资格。',true],
        ];
        foreach ($rows as [$label,$type,$bp,$end,$basis,$confirm]) {
            DB::table('cn_vat_rules')->insert(['label'=>$label,'seller_type'=>$type,'rate_bp'=>$bp,
                'starts_on'=>'2026-01-01','ends_on'=>$end,'basis'=>$basis,'requires_ack'=>$confirm]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cn_vat_records');
        Schema::dropIfExists('cn_vat_rules');
    }
};
