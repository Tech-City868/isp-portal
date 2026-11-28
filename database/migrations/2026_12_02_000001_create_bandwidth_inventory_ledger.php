<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bw_categories', function (Blueprint $t) {
            $t->id(); $t->string('name', 120)->unique(); $t->boolean('is_active')->default(true); $t->timestamps();
        });
        Schema::create('bw_items', function (Blueprint $t) {
            $t->id(); $t->string('name', 120)->unique();
            $t->foreignId('category_id')->nullable()->constrained('bw_categories')->nullOnDelete();
            $t->decimal('rate', 12, 2)->default(0); $t->boolean('is_active')->default(true); $t->timestamps();
        });
        Schema::create('bw_providers', function (Blueprint $t) {
            $t->id(); $t->string('name', 120)->unique(); $t->string('phone', 20)->nullable();
            $t->boolean('is_active')->default(true); $t->timestamps();
        });
        Schema::create('bw_clients', function (Blueprint $t) {
            $t->id(); $t->string('name', 120)->unique(); $t->string('phone', 20)->nullable();
            $t->decimal('mbps', 12, 2)->default(0); $t->decimal('rate', 12, 2)->default(0);
            $t->boolean('is_active')->default(true); $t->timestamps();
        });

        Schema::create('bandwidth_bills', function (Blueprint $t) {
            $t->id(); $t->foreignId('provider_id')->constrained('bw_providers');
            $t->foreignId('item_id')->nullable()->constrained('bw_items')->nullOnDelete();
            $t->date('bill_date')->index(); $t->string('bill_no', 60)->nullable();
            $t->decimal('qty', 12, 2)->default(0); $t->decimal('rate', 12, 2)->default(0);
            $t->decimal('amount', 14, 2); $t->decimal('paid_amount', 14, 2)->default(0);
            $t->string('status', 10)->default('unpaid')->index(); $t->string('note', 255)->nullable();
            $t->string('created_by', 100)->nullable(); $t->timestamps();
        });
        Schema::create('bandwidth_payments', function (Blueprint $t) {
            $t->id(); $t->foreignId('bill_id')->constrained('bandwidth_bills')->cascadeOnDelete();
            $t->date('paid_date')->index(); $t->decimal('amount', 14, 2); $t->string('method', 10);
            $t->string('reference', 100)->nullable(); $t->string('note', 255)->nullable();
            $t->string('created_by', 100)->nullable(); $t->timestamps();
        });

        Schema::create('bandwidth_sales', function (Blueprint $t) {
            $t->id(); $t->foreignId('client_id')->constrained('bw_clients');
            $t->date('sale_date')->index(); $t->string('month', 7)->index();
            $t->decimal('qty', 12, 2)->default(0); $t->decimal('rate', 12, 2)->default(0);
            $t->decimal('amount', 14, 2); $t->decimal('paid_amount', 14, 2)->default(0);
            $t->string('status', 10)->default('unpaid')->index(); $t->date('due_date')->nullable();
            $t->string('note', 255)->nullable(); $t->string('created_by', 100)->nullable(); $t->timestamps();
            $t->unique(['client_id', 'month']);
        });
        Schema::create('bandwidth_receipts', function (Blueprint $t) {
            $t->id(); $t->foreignId('sale_id')->constrained('bandwidth_sales')->cascadeOnDelete();
            $t->date('received_date')->index(); $t->decimal('amount', 14, 2); $t->string('method', 10);
            $t->string('reference', 100)->nullable(); $t->string('note', 255)->nullable();
            $t->string('created_by', 100)->nullable(); $t->timestamps();
        });

        Schema::create('suppliers', function (Blueprint $t) {
            $t->id(); $t->string('name', 120)->unique(); $t->string('phone', 20)->nullable();
            $t->boolean('is_active')->default(true); $t->timestamps();
        });
        Schema::create('inv_categories', function (Blueprint $t) {
            $t->id(); $t->string('name', 120)->unique(); $t->boolean('is_active')->default(true); $t->timestamps();
        });
        Schema::create('inv_items', function (Blueprint $t) {
            $t->id(); $t->string('name', 120)->unique();
            $t->foreignId('category_id')->nullable()->constrained('inv_categories')->nullOnDelete();
            $t->string('unit', 20)->default('pcs'); $t->decimal('sale_price', 12, 2)->default(0);
            $t->boolean('is_active')->default(true); $t->timestamps();
        });
        Schema::create('purchases', function (Blueprint $t) {
            $t->id(); $t->foreignId('supplier_id')->constrained('suppliers');
            $t->string('invoice_no', 60)->nullable(); $t->date('purchase_date')->index();
            $t->decimal('total', 14, 2); $t->decimal('paid', 14, 2)->default(0);
            $t->string('status', 10)->default('unpaid')->index(); $t->string('note', 255)->nullable();
            $t->string('created_by', 100)->nullable(); $t->timestamps();
        });
        Schema::create('purchase_lines', function (Blueprint $t) {
            $t->id(); $t->foreignId('purchase_id')->constrained('purchases')->cascadeOnDelete();
            $t->foreignId('item_id')->constrained('inv_items');
            $t->decimal('qty', 12, 2); $t->decimal('unit_price', 12, 2); $t->decimal('amount', 14, 2);
        });
        Schema::create('purchase_payments', function (Blueprint $t) {
            $t->id(); $t->foreignId('purchase_id')->constrained('purchases')->cascadeOnDelete();
            $t->date('paid_date')->index(); $t->decimal('amount', 14, 2); $t->string('method', 10);
            $t->string('reference', 100)->nullable(); $t->string('note', 255)->nullable();
            $t->string('created_by', 100)->nullable(); $t->timestamps();
        });
        Schema::create('inv_sales', function (Blueprint $t) {
            $t->id(); $t->foreignId('item_id')->constrained('inv_items'); $t->date('sale_date')->index();
            $t->decimal('qty', 12, 2); $t->decimal('unit_price', 12, 2); $t->decimal('amount', 14, 2);
            $t->string('method', 10);
            $t->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $t->foreignId('income_id')->nullable()->constrained('incomes')->nullOnDelete();
            $t->string('note', 255)->nullable(); $t->string('created_by', 100)->nullable(); $t->timestamps();
        });
        Schema::create('inv_issues', function (Blueprint $t) {
            $t->id(); $t->foreignId('item_id')->constrained('inv_items'); $t->date('issue_date')->index();
            $t->decimal('qty', 12, 2);
            $t->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $t->string('note', 255)->nullable(); $t->string('created_by', 100)->nullable(); $t->timestamps();
        });

        Schema::create('accounts', function (Blueprint $t) {
            $t->id(); $t->string('code', 10)->unique(); $t->string('name', 120); $t->string('type', 10);
            $t->boolean('is_active')->default(true); $t->timestamps();
        });
        Schema::create('journal_entries', function (Blueprint $t) {
            $t->id(); $t->date('entry_date')->index(); $t->string('narration', 255);
            $t->string('reference', 100)->nullable(); $t->string('created_by', 100)->nullable(); $t->timestamps();
        });
        Schema::create('journal_lines', function (Blueprint $t) {
            $t->id(); $t->foreignId('entry_id')->constrained('journal_entries')->cascadeOnDelete();
            $t->string('account_code', 10)->index();
            $t->decimal('debit', 14, 2)->default(0); $t->decimal('credit', 14, 2)->default(0);
        });
    }

    public function down(): void
    {
        foreach (['journal_lines', 'journal_entries', 'accounts', 'inv_issues', 'inv_sales', 'purchase_payments', 'purchase_lines', 'purchases',
                  'inv_items', 'inv_categories', 'suppliers', 'bandwidth_receipts', 'bandwidth_sales', 'bandwidth_payments', 'bandwidth_bills',
                  'bw_clients', 'bw_providers', 'bw_items', 'bw_categories'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
