<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('resellers', function (Blueprint $table) {
            if (! Schema::hasColumn('resellers', 'router_id')) {
                $table->unsignedBigInteger('router_id')->nullable()->after('address');
                $table->foreign('router_id')->references('id')->on('mikrotik_servers')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('resellers', function (Blueprint $table) {
            if (Schema::hasColumn('resellers', 'router_id')) {
                $table->dropForeign(['router_id']);
                $table->dropColumn('router_id');
            }
        });
    }
};
