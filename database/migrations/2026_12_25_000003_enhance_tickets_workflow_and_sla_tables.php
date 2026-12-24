<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table): void {
            $table->unsignedBigInteger('incident_id')->nullable()->change();
            $table->double('lat')->nullable()->change();
            $table->double('lng')->nullable()->change();
            $table->foreignId('incident_report_id')->nullable()->after('incident_id')->constrained('incident_reports')->nullOnDelete();
            $table->string('sub_status', 48)->nullable()->after('status')->index();
            $table->string('proposed_urgency', 16)->nullable()->after('urgency_level');
            $table->text('reason')->nullable()->after('description');
            $table->string('quantity', 64)->nullable()->after('reason');
            $table->string('unit_measure', 64)->nullable()->after('quantity');
            $table->timestamp('needed_at')->nullable()->after('unit_measure');
            $table->json('dynamic_fields')->nullable()->after('needed_at');
            $table->string('supporting_original_name')->nullable()->after('supporting_attachment');
            $table->boolean('location_confirmed')->default(false)->after('lng');
            $table->boolean('is_blocked')->default(false)->after('needs_revision');
            $table->text('blocked_reason')->nullable()->after('is_blocked');
            $table->text('execution_progress')->nullable()->after('blocked_reason');
            $table->foreignId('reassignment_requested_to_unit_id')->nullable()->after('assigned_executor_id')->constrained('units')->nullOnDelete();
            $table->text('reassignment_reason')->nullable()->after('reassignment_requested_to_unit_id');
            $table->string('reassignment_status', 24)->nullable()->after('reassignment_reason');
            $table->unsignedSmallInteger('reopened_count')->default(0)->after('escalated_at');
            $table->string('confirmation_type', 32)->nullable()->after('closed_at');
            $table->timestamp('reminder_before_autoclose_sent_at')->nullable()->after('confirmation_type');
            $table->timestamp('started_at')->nullable()->after('sla_due_at');
        });

        Schema::table('approval_matrices', function (Blueprint $table): void {
            $table->foreignId('unit_id')->nullable()->after('service_category_id')->constrained('units')->nullOnDelete();
            $table->string('resource_threshold', 120)->nullable()->after('require_l2');
            $table->string('authority_limit', 120)->nullable()->after('resource_threshold');
            $table->unsignedInteger('escalation_hours')->nullable()->after('sla_resolution_hours');
            $table->boolean('fast_track_critical')->default(false)->after('escalation_hours');
        });

        Schema::table('ticket_approvals', function (Blueprint $table): void {
            $table->unsignedSmallInteger('round')->default(1)->after('level');
            $table->foreignId('unit_id')->nullable()->after('approver_id')->constrained('units')->nullOnDelete();
            $table->text('escalation_reason')->nullable()->after('note');
        });

        Schema::table('ticket_evidences', function (Blueprint $table): void {
            $table->string('original_name')->nullable()->after('file_path');
            $table->unsignedSmallInteger('version')->default(1)->after('file_type');
            $table->timestamp('realization_at')->nullable()->after('notes');
        });

        Schema::table('ticket_logs', function (Blueprint $table): void {
            $table->string('actor_role', 64)->nullable()->after('actor_id');
            $table->json('before_values')->nullable()->after('note');
            $table->json('after_values')->nullable()->after('before_values');
            $table->text('reason')->nullable()->after('after_values');
        });
    }

    public function down(): void
    {
        Schema::table('ticket_logs', function (Blueprint $table): void {
            $table->dropColumn(['actor_role', 'before_values', 'after_values', 'reason']);
        });

        Schema::table('ticket_evidences', function (Blueprint $table): void {
            $table->dropColumn(['original_name', 'version', 'realization_at']);
        });

        Schema::table('ticket_approvals', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('unit_id');
            $table->dropColumn(['round', 'escalation_reason']);
        });

        Schema::table('approval_matrices', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('unit_id');
            $table->dropColumn(['resource_threshold', 'authority_limit', 'escalation_hours', 'fast_track_critical']);
        });

        Schema::table('tickets', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('incident_report_id');
            $table->dropConstrainedForeignId('reassignment_requested_to_unit_id');
            $table->dropColumn([
                'sub_status',
                'proposed_urgency',
                'reason',
                'quantity',
                'unit_measure',
                'needed_at',
                'dynamic_fields',
                'supporting_original_name',
                'location_confirmed',
                'is_blocked',
                'blocked_reason',
                'execution_progress',
                'reassignment_reason',
                'reassignment_status',
                'reopened_count',
                'confirmation_type',
                'reminder_before_autoclose_sent_at',
                'started_at',
            ]);
        });
    }
};
