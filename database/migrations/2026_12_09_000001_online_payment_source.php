<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('online_payments', function (Blueprint $t) {
            $t->string('source', 10)->default('web');
        });
    }

    public function down(): void
    {
        Schema::table('online_payments', fn (Blueprint $t) => $t->dropColumn('source'));
    }
};
