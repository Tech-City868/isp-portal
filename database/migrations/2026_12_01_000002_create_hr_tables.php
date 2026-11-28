<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $t) {
            $t->id(); $t->string('name', 120)->unique(); $t->boolean('is_active')->default(true); $t->timestamps();
        });

        Schema::create('positions', function (Blueprint $t) {
            $t->id(); $t->string('name', 120); $t->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $t->boolean('is_active')->default(true); $t->timestamps();
        });

        Schema::create('payheads', function (Blueprint $t) {
            $t->id(); $t->string('name', 120)->unique(); $t->string('type', 10); $t->string('calc', 10)->default('fixed');
            $t->decimal('value', 10, 2)->default(0); $t->boolean('is_active')->default(true); $t->timestamps();
        });

        Schema::create('employees', function (Blueprint $t) {
            $t->id(); $t->string('emp_code', 20)->nullable()->unique(); $t->string('name', 150); $t->string('phone', 20);
            $t->string('email', 150)->nullable(); $t->string('nid', 30)->nullable(); $t->string('address', 500)->nullable();
            $t->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $t->foreignId('position_id')->nullable()->constrained('positions')->nullOnDelete();
            $t->date('joining_date'); $t->decimal('basic_salary', 12, 2)->default(0);
            $t->string('status', 10)->default('active')->index(); $t->date('resigned_on')->nullable();
            $t->string('bank_info', 200)->nullable(); $t->string('note', 500)->nullable(); $t->timestamps();
        });

        Schema::create('employee_payheads', function (Blueprint $t) {
            $t->id(); $t->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $t->foreignId('payhead_id')->constrained('payheads')->cascadeOnDelete();
            $t->decimal('value', 10, 2)->nullable(); $t->unique(['employee_id', 'payhead_id']);
        });

        Schema::create('attendances', function (Blueprint $t) {
            $t->id(); $t->foreignId('employee_id')->constrained('employees')->cascadeOnDelete(); $t->date('att_date');
            $t->string('status', 10)->default('present'); $t->time('in_time')->nullable(); $t->time('out_time')->nullable();
            $t->string('note', 200)->nullable(); $t->timestamps(); $t->unique(['employee_id', 'att_date']);
        });

        Schema::create('payrolls', function (Blueprint $t) {
            $t->id(); $t->foreignId('employee_id')->constrained('employees')->cascadeOnDelete(); $t->string('month', 7)->index();
            $t->decimal('basic', 12, 2); $t->decimal('earnings', 12, 2)->default(0); $t->decimal('deductions', 12, 2)->default(0);
            $t->unsignedTinyInteger('absent_days')->default(0); $t->decimal('absent_deduction', 12, 2)->default(0);
            $t->decimal('net', 12, 2); $t->string('status', 10)->default('unpaid')->index(); $t->timestamp('paid_at')->nullable();
            $t->string('method', 10)->nullable(); $t->string('paid_by', 100)->nullable();
            $t->foreignId('expense_id')->nullable()->constrained('expenses')->nullOnDelete();
            $t->timestamps(); $t->unique(['employee_id', 'month']);
        });

        Schema::create('payroll_items', function (Blueprint $t) {
            $t->id(); $t->foreignId('payroll_id')->constrained('payrolls')->cascadeOnDelete();
            $t->string('name', 150); $t->string('type', 10); $t->decimal('amount', 12, 2);
        });

        Schema::create('resign_rules', function (Blueprint $t) {
            $t->id(); $t->string('name', 120)->unique(); $t->unsignedSmallInteger('notice_days')->default(0);
            $t->string('note', 255)->nullable(); $t->boolean('is_active')->default(true); $t->timestamps();
        });

        Schema::create('resignations', function (Blueprint $t) {
            $t->id(); $t->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $t->foreignId('rule_id')->nullable()->constrained('resign_rules')->nullOnDelete();
            $t->date('resign_date'); $t->date('last_working_date'); $t->string('reason', 500)->nullable();
            $t->string('status', 10)->default('pending')->index(); $t->string('reviewed_by', 100)->nullable(); $t->timestamps();
        });

        Schema::create('employee_rejoins', function (Blueprint $t) {
            $t->id(); $t->foreignId('employee_id')->constrained('employees')->cascadeOnDelete(); $t->date('rejoin_date');
            $t->decimal('basic_salary', 12, 2)->nullable(); $t->string('note', 255)->nullable(); $t->string('created_by', 100)->nullable(); $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['employee_rejoins', 'resignations', 'resign_rules', 'payroll_items', 'payrolls', 'attendances', 'employee_payheads', 'employees', 'payheads', 'positions', 'departments'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
