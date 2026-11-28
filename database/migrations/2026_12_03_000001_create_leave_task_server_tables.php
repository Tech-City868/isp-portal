<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_types', function (Blueprint $t) {
            $t->id(); $t->string('name', 120)->unique(); $t->decimal('days_per_year', 6, 1)->default(0);
            $t->boolean('is_paid')->default(true); $t->boolean('is_active')->default(true); $t->timestamps();
        });
        Schema::create('leave_applications', function (Blueprint $t) {
            $t->id(); $t->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $t->foreignId('leave_type_id')->constrained('leave_types');
            $t->date('from_date')->index(); $t->date('to_date'); $t->unsignedSmallInteger('days');
            $t->string('reason', 500)->nullable(); $t->string('status', 10)->default('pending')->index();
            $t->string('reviewed_by', 100)->nullable(); $t->string('admin_note', 255)->nullable(); $t->timestamps();
        });
        Schema::create('tasks', function (Blueprint $t) {
            $t->id(); $t->string('title', 200); $t->text('description')->nullable();
            $t->string('priority', 10)->default('normal'); $t->string('status', 12)->default('todo')->index();
            $t->date('due_date')->nullable();
            $t->foreignId('employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $t->string('created_by', 100)->nullable(); $t->timestamp('completed_at')->nullable(); $t->timestamps();
        });
        Schema::create('task_comments', function (Blueprint $t) {
            $t->id(); $t->foreignId('task_id')->constrained('tasks')->cascadeOnDelete();
            $t->string('author', 100)->nullable(); $t->text('body'); $t->timestamps();
        });
        Schema::create('mikrotik_servers', function (Blueprint $t) {
            $t->id(); $t->string('name', 50)->unique(); $t->string('ip', 45)->unique(); $t->string('radius_secret', 100);
            $t->string('description', 255)->nullable(); $t->boolean('is_active')->default(true); $t->timestamps();
        });
        Schema::create('import_batches', function (Blueprint $t) {
            $t->id(); $t->string('kind', 10); $t->string('filename', 200)->nullable(); $t->unsignedInteger('total')->default(0);
            $t->unsignedInteger('created')->default(0); $t->unsignedInteger('skipped')->default(0); $t->unsignedInteger('failed')->default(0);
            $t->string('status', 12)->default('new'); $t->json('options')->nullable(); $t->string('created_by', 100)->nullable(); $t->timestamps();
        });
        Schema::create('import_rows', function (Blueprint $t) {
            $t->id(); $t->foreignId('batch_id')->constrained('import_batches')->cascadeOnDelete();
            $t->unsignedInteger('row_no'); $t->json('data'); $t->string('status', 10)->default('pending')->index(); $t->string('message', 255)->nullable();
        });
    }

    public function down(): void
    {
        foreach (['import_rows', 'import_batches', 'mikrotik_servers', 'task_comments', 'tasks', 'leave_applications', 'leave_types'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
