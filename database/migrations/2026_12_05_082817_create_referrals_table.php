<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('referrals', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('referrer_customer_id')->index();
            $table->unsignedBigInteger('referred_customer_id')->nullable()->index();
            $table->string('referral_code', 32)->index();
            $table->string('referred_name', 120)->nullable();
            $table->string('referred_phone', 32)->nullable();
            $table->string('status', 24)->default('pending')->index();
            $table->decimal('reward_amount', 12, 2)->default(0);
            $table->string('month_key', 7)->index();
            $table->timestamp('qualified_at')->nullable();
            $table->timestamps();

            $table->index(['month_key', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referrals');
    }
};
