<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incident_reports', function (Blueprint $table): void {
            $table->id();
            $table->string('report_code', 32)->unique();
            $table->foreignId('reporter_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('incident_id')->nullable()->constrained('incidents')->nullOnDelete();
            $table->string('title');
            $table->string('incident_type', 64);
            $table->timestamp('occurred_at')->nullable();
            $table->text('description');
            $table->string('affected_location', 255);
            $table->string('impact_scope', 120)->nullable();
            $table->unsignedInteger('estimated_affected_count')->nullable();
            $table->string('supporting_attachment')->nullable();
            $table->string('supporting_original_name')->nullable();
            $table->double('lat')->nullable();
            $table->double('lng')->nullable();
            $table->string('status', 32)->default('PENDING_VERIFICATION')->index();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->string('verification_method', 64)->nullable();
            $table->string('verification_result', 64)->nullable();
            $table->text('verification_notes')->nullable();
            $table->string('verification_evidence_path')->nullable();
            $table->text('info_request_note')->nullable();
            $table->text('invalid_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('ticket_drafts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('step')->default(1);
            $table->json('payload');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_drafts');
        Schema::dropIfExists('incident_reports');
    }
};
