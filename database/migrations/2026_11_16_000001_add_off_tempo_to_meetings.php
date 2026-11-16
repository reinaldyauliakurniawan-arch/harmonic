<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('meetings', function (Blueprint $table) {
            // Off tempo: who flagged that the talk drifted from the segment, until cleared or the segment changes.
            $table->foreignId('off_tempo_by')->nullable()->after('segment_started_at')->constrained('memberships');
            $table->dateTime('off_tempo_at')->nullable()->after('off_tempo_by');
        });
    }

    public function down(): void
    {
        Schema::table('meetings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('off_tempo_by');
            $table->dropColumn('off_tempo_at');
        });
    }
};
