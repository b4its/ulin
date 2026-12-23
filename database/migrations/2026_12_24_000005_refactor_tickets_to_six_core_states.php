<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table): void {
            $table->unsignedTinyInteger('approval_step')->default(1)->after('status');
            $table->boolean('needs_revision')->default(false)->after('approval_step');
            $table->text('revision_note')->nullable()->after('needs_revision');
            $table->boolean('is_escalated')->default(false)->after('sla_warning_sent');
            $table->timestamp('escalated_at')->nullable()->after('is_escalated');
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table): void {
            $table->dropColumn([
                'approval_step',
                'needs_revision',
                'revision_note',
                'is_escalated',
                'escalated_at',
            ]);
        });
    }
};
