<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $t) {
            $t->boolean('must_change_password')->default(true);
            $t->timestamp('app_last_login_at')->nullable();
        });

        Schema::create('app_devices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $t->unsignedBigInteger('token_id')->nullable()->index();
            $t->string('device_id', 64);
            $t->string('device_name', 100)->nullable();
            $t->string('platform', 20)->default('android');
            $t->string('app_version', 20)->nullable();
            $t->string('fcm_token', 300)->nullable();
            $t->string('last_ip', 45)->nullable();
            $t->timestamp('last_used_at')->nullable();
            $t->timestamps();
            $t->unique(['customer_id', 'device_id']);
        });

        Schema::create('app_login_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $t->string('code', 32)->nullable()->index();
            $t->string('ip', 45)->nullable();
            $t->string('device_id', 64)->nullable();
            $t->boolean('success')->default(false);
            $t->string('reason', 40)->nullable();
            $t->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_login_logs');
        Schema::dropIfExists('app_devices');
        Schema::table('customers', fn (Blueprint $t) => $t->dropColumn(['must_change_password', 'app_last_login_at']));
    }
};
