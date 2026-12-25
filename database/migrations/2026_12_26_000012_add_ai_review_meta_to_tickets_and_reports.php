<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tickets') && ! Schema::hasColumn('tickets', 'ai_review_meta')) {
            Schema::table('tickets', function (Blueprint $table): void {
                $table->json('ai_review_meta')->nullable()->after('ai_review_note');
            });
        }

        if (Schema::hasTable('incident_reports') && ! Schema::hasColumn('incident_reports', 'ai_review_meta')) {
            Schema::table('incident_reports', function (Blueprint $table): void {
                $table->json('ai_review_meta')->nullable()->after('ai_review_note');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('tickets') && Schema::hasColumn('tickets', 'ai_review_meta')) {
            Schema::table('tickets', function (Blueprint $table): void {
                $table->dropColumn('ai_review_meta');
            });
        }

        if (Schema::hasTable('incident_reports') && Schema::hasColumn('incident_reports', 'ai_review_meta')) {
            Schema::table('incident_reports', function (Blueprint $table): void {
                $table->dropColumn('ai_review_meta');
            });
        }
    }
};
