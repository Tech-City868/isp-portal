<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('referral_codes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_id')->unique();
            $table->string('code', 32)->unique();
            $table->unsignedInteger('total_invites')->default(0);
            $table->unsignedInteger('successful_referrals')->default(0);
            $table->decimal('available_points', 12, 2)->default(0);
            $table->decimal('lifetime_earned', 12, 2)->default(0);
            $table->decimal('lifetime_redeemed', 12, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referral_codes');
    }
};
