<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tickets')) {
            Schema::table('tickets', function (Blueprint $table): void {
                if (! Schema::hasColumn('tickets', 'ai_suggested_urgency')) {
                    $table->string('ai_suggested_urgency', 24)->nullable()->after('proposed_urgency');
                }
                if (! Schema::hasColumn('tickets', 'ai_suggestion_status')) {
                    $table->string('ai_suggestion_status', 24)->nullable()->after('ai_suggested_urgency');
                }
                if (! Schema::hasColumn('tickets', 'ai_content_valid')) {
                    $table->boolean('ai_content_valid')->nullable()->after('ai_suggestion_status');
                }
            });
        }

        if (Schema::hasTable('incident_reports')) {
            Schema::table('incident_reports', function (Blueprint $table): void {
                if (! Schema::hasColumn('incident_reports', 'ai_suggested_severity')) {
                    $table->string('ai_suggested_severity', 24)->nullable()->after('needs_consideration');
                }
                if (! Schema::hasColumn('incident_reports', 'ai_suggestion_status')) {
                    $table->string('ai_suggestion_status', 24)->nullable()->after('ai_suggested_severity');
                }
                if (! Schema::hasColumn('incident_reports', 'ai_content_valid')) {
                    $table->boolean('ai_content_valid')->nullable()->after('ai_suggestion_status');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('tickets')) {
            Schema::table('tickets', function (Blueprint $table): void {
                $cols = array_values(array_filter(['ai_suggested_urgency', 'ai_suggestion_status', 'ai_content_valid'], static fn (string $c): bool => Schema::hasColumn('tickets', $c)));
                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('incident_reports')) {
            Schema::table('incident_reports', function (Blueprint $table): void {
                $cols = array_values(array_filter(['ai_suggested_severity', 'ai_suggestion_status', 'ai_content_valid'], static fn (string $c): bool => Schema::hasColumn('incident_reports', $c)));
                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
