<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mikrotik_servers', function (Blueprint $t) {
            $t->unsignedSmallInteger('api_port')->default(8728);
            $t->string('api_username', 64)->nullable();
            $t->text('api_password')->nullable();
            $t->boolean('api_ssl')->default(false);
            $t->unsignedTinyInteger('api_timeout')->default(10);
            $t->string('last_status', 10)->nullable();
            $t->timestamp('last_checked_at')->nullable();
            $t->string('last_message', 255)->nullable();
        });

        Schema::create('payment_gateways', function (Blueprint $t) {
            $t->id();
            $t->string('gateway', 20)->unique();
            $t->string('mode', 10)->default('sandbox');
            $t->boolean('is_enabled')->default(false);
            $t->boolean('for_customer')->default(true);
            $t->boolean('for_reseller')->default(true);
            $t->date('activation_date')->nullable();
            $t->date('expiry_date')->nullable();
            $t->text('credentials')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_gateways');
        Schema::table('mikrotik_servers', function (Blueprint $t) {
            $t->dropColumn(['api_port', 'api_username', 'api_password', 'api_ssl', 'api_timeout', 'last_status', 'last_checked_at', 'last_message']);
        });
    }
};
