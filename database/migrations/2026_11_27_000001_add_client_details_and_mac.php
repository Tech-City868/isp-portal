<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->string('road_no', 30)->nullable();
            $table->string('house_no', 30)->nullable();
            $table->string('r_address', 500)->nullable();
            $table->string('nid', 30)->nullable();
            $table->string('remarks', 500)->nullable();
            $table->string('device', 100)->nullable();
            $table->date('purchase_date')->nullable();
            $table->string('assigned_employee', 100)->nullable();
            $table->string('mac_address', 40)->nullable();
            $table->boolean('mac_bound')->default(false);
            $table->foreignId('profile_id')->nullable()->constrained('lookups')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('profile_id');
            $table->dropColumn(['road_no', 'house_no', 'r_address', 'nid', 'remarks', 'device', 'purchase_date', 'assigned_employee', 'mac_address', 'mac_bound']);
        });
    }
};
