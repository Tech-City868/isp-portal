<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $cols = [
        'zone_id', 'sub_zone_id', 'box_id', 'connection_type_id', 'client_type_id',
        'protocol_type_id', 'billing_status_id', 'district_id', 'upazila_id',
    ];

    public function up(): void
    {
        Schema::create('lookups', function (Blueprint $table) {
            $table->id();
            $table->string('type', 30)->index();
            $table->string('name', 120);
            $table->foreignId('parent_id')->nullable()->constrained('lookups')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('customers', function (Blueprint $table) {
            foreach ($this->cols as $col) {
                $table->foreignId($col)->nullable()->constrained('lookups')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            foreach ($this->cols as $col) {
                $table->dropConstrainedForeignId($col);
            }
        });
        Schema::dropIfExists('lookups');
    }
};
