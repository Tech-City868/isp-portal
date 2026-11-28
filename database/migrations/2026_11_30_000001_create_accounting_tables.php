<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('account_categories', function (Blueprint $table) {
            $table->id();
            $table->string('type', 10);
            $table->string('name', 120);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['type', 'name']);
        });

        Schema::create('incomes', function (Blueprint $table) {
            $table->id();
            $table->date('income_date')->index();
            $table->foreignId('category_id')->nullable()->constrained('account_categories')->nullOnDelete();
            $table->string('type', 10)->default('other')->index();
            $table->decimal('amount', 12, 2);
            $table->string('method', 10)->default('cash');
            $table->string('reference', 100)->nullable();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->string('note', 255)->nullable();
            $table->string('created_by', 100)->nullable();
            $table->timestamps();
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->date('expense_date')->index();
            $table->foreignId('category_id')->nullable()->constrained('account_categories')->nullOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('method', 10)->default('cash');
            $table->string('paid_to', 150)->nullable();
            $table->string('reference', 100)->nullable();
            $table->string('note', 255)->nullable();
            $table->string('created_by', 100)->nullable();
            $table->timestamps();
        });

        Schema::create('account_openings', function (Blueprint $table) {
            $table->id();
            $table->string('method', 10)->unique();
            $table->decimal('amount', 14, 2)->default(0);
            $table->timestamps();
        });

        $now = now();
        $rows = [];
        foreach (['Installation fee', 'Router / device sale', 'Reconnection fee', 'Other income'] as $n) {
            $rows[] = ['type' => 'income', 'name' => $n, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now];
        }
        foreach (['Salary', 'Electricity', 'Office rent', 'Bandwidth', 'Transport', 'Equipment', 'Marketing', 'Other expense'] as $n) {
            $rows[] = ['type' => 'expense', 'name' => $n, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now];
        }
        DB::table('account_categories')->insert($rows);
    }

    public function down(): void
    {
        Schema::dropIfExists('account_openings');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('incomes');
        Schema::dropIfExists('account_categories');
    }
};
