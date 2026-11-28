<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('packages', function (Blueprint $t) {
            $t->string('mikrotik_profile', 100)->nullable();
        });
        Schema::table('mikrotik_servers', function (Blueprint $t) {
            $t->string('template_profile', 100)->default('default');
            $t->string('radius_secret', 100)->nullable()->change();
        });
        Schema::table('customers', function (Blueprint $t) {
            $t->timestamp('router_synced_at')->nullable();
            $t->string('router_sync_error', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('customers', fn (Blueprint $t) => $t->dropColumn(['router_synced_at', 'router_sync_error']));
        Schema::table('mikrotik_servers', fn (Blueprint $t) => $t->dropColumn('template_profile'));
        Schema::table('packages', fn (Blueprint $t) => $t->dropColumn('mikrotik_profile'));
    }
};
