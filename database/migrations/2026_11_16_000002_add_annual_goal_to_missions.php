<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('missions', function (Blueprint $table) {
            // The Annual Priority goal this Mission serves, copied as text so republishing the Fundamentals never breaks the link.
            $table->string('annual_goal', 200)->nullable()->after('done_definition');
        });
    }

    public function down(): void
    {
        Schema::table('missions', function (Blueprint $table) {
            $table->dropColumn('annual_goal');
        });
    }
};
