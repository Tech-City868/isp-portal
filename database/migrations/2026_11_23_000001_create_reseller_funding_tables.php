<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reseller_topups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reseller_id')->constrained('resellers')->cascadeOnDelete();
            $table->string('gateway', 20)->default('bkash');
            $table->string('payment_id')->nullable()->unique();
            $table->string('merchant_invoice')->nullable();
            $table->decimal('amount', 12, 2);
            $table->string('status', 20)->default('initiated')->index();
            $table->string('trx_id')->nullable();
            $table->text('response')->nullable();
            $table->timestamps();
        });

        Schema::create('fund_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reseller_id')->constrained('resellers')->cascadeOnDelete();
            $table->string('method', 20);
            $table->decimal('amount', 12, 2);
            $table->string('trx_id', 60);
            $table->string('sender_number', 20)->nullable();
            $table->string('note', 255)->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->string('admin_note', 255)->nullable();
            $table->string('reviewed_by', 100)->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['method', 'trx_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fund_requests');
        Schema::dropIfExists('reseller_topups');
    }
};
