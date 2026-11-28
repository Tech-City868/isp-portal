<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->date('left_at')->nullable();
            $table->string('left_reason', 200)->nullable();
            $table->date('extended_until')->nullable();
        });

        DB::table('customers')->where('status', 'disconnected')->whereNull('left_at')
            ->update(['left_at' => DB::raw('DATE(updated_at)')]);

        Schema::create('client_requests', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('phone', 20);
            $table->string('address', 500)->nullable();
            $table->foreignId('package_id')->nullable()->constrained('packages')->nullOnDelete();
            $table->string('note', 500)->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->string('reviewed_by', 100)->nullable();
            $table->timestamps();
        });

        Schema::create('change_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('new_package_id')->constrained('packages')->cascadeOnDelete();
            $table->string('note', 255)->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->string('admin_note', 255)->nullable();
            $table->string('reviewed_by', 100)->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('client_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->string('action', 20);
            $table->foreignId('package_id')->nullable()->constrained('packages')->nullOnDelete();
            $table->date('run_on')->index();
            $table->string('status', 20)->default('scheduled')->index();
            $table->string('source', 20)->default('admin');
            $table->string('note', 255)->nullable();
            $table->string('created_by', 100)->nullable();
            $table->timestamp('applied_at')->nullable();
            $table->string('result', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_schedules');
        Schema::dropIfExists('change_requests');
        Schema::dropIfExists('client_requests');
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn(['left_at', 'left_reason', 'extended_until']);
        });
    }
};
