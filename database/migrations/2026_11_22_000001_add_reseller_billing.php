<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->foreignId('reseller_id')->nullable()->after('package_id')->constrained('resellers')->nullOnDelete();
            $table->boolean('reseller_blocked')->default(false)->after('status');
        });

        Schema::create('reseller_tariffs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reseller_id')->constrained('resellers')->cascadeOnDelete();
            $table->foreignId('package_id')->constrained('packages')->cascadeOnDelete();
            $table->decimal('monthly_rate', 10, 2);
            $table->timestamps();
            $table->unique(['reseller_id', 'package_id']);
        });

        Schema::create('reseller_charges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reseller_id')->constrained('resellers')->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->unsignedBigInteger('package_id')->nullable();
            $table->date('charge_date');
            $table->decimal('monthly_rate', 10, 2);
            $table->unsignedTinyInteger('days_in_month');
            $table->decimal('amount', 10, 2);
            $table->timestamps();
            $table->unique(['customer_id', 'charge_date']);
            $table->index(['reseller_id', 'charge_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reseller_charges');
        Schema::dropIfExists('reseller_tariffs');
        Schema::table('customers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reseller_id');
            $table->dropColumn('reseller_blocked');
        });
    }
};
