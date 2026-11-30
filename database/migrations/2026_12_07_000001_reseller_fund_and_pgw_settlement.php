<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reseller_fund_invoices', function (Blueprint $t) {
            $t->id();
            $t->string('invoice_no', 30)->unique();
            $t->foreignId('reseller_id')->constrained('resellers');
            $t->date('funding_date')->index();
            $t->decimal('fund_amount', 12, 2);
            $t->decimal('discount', 12, 2)->default(0);
            $t->decimal('paid_amount', 12, 2)->default(0);
            $t->decimal('refunded', 12, 2)->default(0);
            $t->string('status', 10)->default('due')->index();
            $t->boolean('advance')->default(false);
            $t->string('given_by', 100)->nullable();
            $t->string('remarks', 255)->nullable();
            $t->unsignedBigInteger('wallet_txn_id')->nullable();
            $t->timestamps();
        });

        Schema::create('reseller_fund_payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('invoice_id')->constrained('reseller_fund_invoices')->cascadeOnDelete();
            $t->string('type', 10);
            $t->decimal('amount', 12, 2);
            $t->string('method', 10);
            $t->string('reference', 100)->nullable();
            $t->date('paid_date')->index();
            $t->string('received_by', 100)->nullable();
            $t->string('note', 255)->nullable();
            $t->timestamps();
        });

        Schema::table('resellers', function (Blueprint $t) {
            $t->boolean('online_fund_blocked')->default(false);
        });

        foreach (['online_payments', 'reseller_topups'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->timestamp('settled_at')->nullable();
                $t->string('settlement_ref', 100)->nullable();
                $t->decimal('gateway_fee', 10, 2)->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['online_payments', 'reseller_topups'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn(['settled_at', 'settlement_ref', 'gateway_fee']));
        }
        Schema::table('resellers', fn (Blueprint $t) => $t->dropColumn('online_fund_blocked'));
        Schema::dropIfExists('reseller_fund_payments');
        Schema::dropIfExists('reseller_fund_invoices');
    }
};
