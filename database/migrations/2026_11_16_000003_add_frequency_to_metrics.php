<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('metrics', function (Blueprint $table) {
            // Values still live on weeks; frequency only decides which weeks are due (Metrics::isDue).
            $table->enum('frequency', ['weekly', 'monthly', 'quarterly'])->default('weekly')->after('unit');
        });
    }

    public function down(): void
    {
        Schema::table('metrics', function (Blueprint $table) {
            $table->dropColumn('frequency');
        });
    }
};
