<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table): void {
            if (! Schema::hasColumn('tickets', 'needs_consideration')) {
                $table->boolean('needs_consideration')->default(true)->after('needs_revision')->index();
            }
            if (! Schema::hasColumn('tickets', 'ai_review_status')) {
                $table->string('ai_review_status', 32)->default('PERLU_DIPERTIMBANGKAN')->after('needs_consideration')->index();
            }
            if (! Schema::hasColumn('tickets', 'ai_review_note')) {
                $table->text('ai_review_note')->nullable()->after('ai_review_status');
            }
            if (! Schema::hasColumn('tickets', 'ai_reviewed_at')) {
                $table->timestamp('ai_reviewed_at')->nullable()->after('ai_review_note');
            }
        });

        Schema::table('incident_reports', function (Blueprint $table): void {
            if (! Schema::hasColumn('incident_reports', 'needs_consideration')) {
                $table->boolean('needs_consideration')->default(true)->after('status')->index();
            }
            if (! Schema::hasColumn('incident_reports', 'ai_review_status')) {
                $table->string('ai_review_status', 32)->default('PERLU_DIPERTIMBANGKAN')->after('needs_consideration')->index();
            }
            if (! Schema::hasColumn('incident_reports', 'ai_review_note')) {
                $table->text('ai_review_note')->nullable()->after('ai_review_status');
            }
            if (! Schema::hasColumn('incident_reports', 'ai_reviewed_at')) {
                $table->timestamp('ai_reviewed_at')->nullable()->after('ai_review_note');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table): void {
            foreach (['ai_reviewed_at', 'ai_review_note', 'ai_review_status', 'needs_consideration'] as $col) {
                if (Schema::hasColumn('tickets', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('incident_reports', function (Blueprint $table): void {
            foreach (['ai_reviewed_at', 'ai_review_note', 'ai_review_status', 'needs_consideration'] as $col) {
                if (Schema::hasColumn('incident_reports', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
