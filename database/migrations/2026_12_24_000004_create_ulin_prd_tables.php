<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('units', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('code', 32)->unique();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('unit_id')->nullable()->after('unit')->constrained('units')->nullOnDelete();
            $table->string('phone', 32)->nullable()->after('unit_id');
        });

        Schema::create('incidents', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->string('type', 64);
            $table->string('severity_level', 32)->default('HIGH');
            $table->string('status', 32)->default('ACTIVE')->index(); // ACTIVE, MONITORING, CLOSED
            $table->text('description')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('service_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->foreignId('default_unit_id')->constrained('units')->cascadeOnDelete();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('approval_matrices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('service_category_id')->constrained('service_categories')->cascadeOnDelete();
            $table->string('urgency_level', 16); // CRITICAL, HIGH, MEDIUM, LOW
            $table->boolean('require_l1')->default(true);
            $table->boolean('require_l2')->default(false);
            $table->unsignedInteger('sla_response_hours')->default(4);
            $table->unsignedInteger('sla_resolution_hours')->default(24);
            $table->timestamps();

            $table->unique(['service_category_id', 'urgency_level'], 'approval_matrix_cat_urgency_unique');
        });

        Schema::create('tickets', function (Blueprint $table): void {
            $table->id();
            $table->string('ticket_code', 32)->unique();
            $table->foreignId('incident_id')->constrained('incidents')->cascadeOnDelete();
            $table->foreignId('requester_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('service_category_id')->constrained('service_categories')->cascadeOnDelete();
            $table->foreignId('assigned_unit_id')->constrained('units')->cascadeOnDelete();
            $table->foreignId('assigned_executor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->text('description');
            $table->string('location');
            $table->string('urgency_level', 16)->default('MEDIUM')->index(); // CRITICAL, HIGH, MEDIUM, LOW
            $table->string('status', 32)->default('SUBMITTED')->index();
            $table->string('supporting_attachment')->nullable();
            $table->timestamp('sla_response_due_at')->nullable();
            $table->timestamp('sla_due_at')->nullable()->index();
            $table->boolean('is_sla_breached')->default(false);
            $table->boolean('sla_warning_sent')->default(false);
            $table->double('lat')->default(-6.8915);
            $table->double('lng')->default(107.6107);
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('ticket_approvals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ticket_id')->constrained('tickets')->cascadeOnDelete();
            $table->unsignedTinyInteger('level'); // 1 or 2
            $table->foreignId('approver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('decision', 24)->default('PENDING'); // PENDING, APPROVED, REJECTED, REVISION
            $table->text('note')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
        });

        Schema::create('ticket_evidences', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ticket_id')->constrained('tickets')->cascadeOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->cascadeOnDelete();
            $table->string('file_path');
            $table->string('file_type', 32)->default('image');
            $table->text('notes');
            $table->timestamps();
        });

        Schema::create('ticket_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ticket_id')->constrained('tickets')->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('from_status', 32)->nullable();
            $table->string('to_status', 32);
            $table->string('action', 64);
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('ticket_id')->nullable()->constrained('tickets')->nullOnDelete();
            $table->foreignId('incident_id')->nullable()->constrained('incidents')->nullOnDelete();
            $table->string('type', 64)->default('SYSTEM');
            $table->string('title');
            $table->text('message');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('ticket_logs');
        Schema::dropIfExists('ticket_evidences');
        Schema::dropIfExists('ticket_approvals');
        Schema::dropIfExists('tickets');
        Schema::dropIfExists('approval_matrices');
        Schema::dropIfExists('service_categories');
        Schema::dropIfExists('incidents');

        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('unit_id');
            $table->dropColumn('phone');
        });

        Schema::dropIfExists('units');
    }
};
