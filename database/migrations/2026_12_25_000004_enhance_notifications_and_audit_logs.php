<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table): void {
            $table->string('scope', 24)->default('PERSONAL')->after('type')->index();
            $table->string('priority', 16)->default('MEDIUM')->after('scope');
            $table->string('role_key', 32)->nullable()->after('priority')->index();
            $table->foreignId('unit_id')->nullable()->after('role_key')->constrained('units')->nullOnDelete();
            $table->string('action_url', 255)->nullable()->after('message');
            $table->string('dedup_key', 128)->nullable()->after('action_url')->index();
        });

        Schema::table('audit_logs', function (Blueprint $table): void {
            $table->foreignId('actor_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
            $table->string('actor_role', 64)->nullable()->after('actor');
            $table->string('object_type', 64)->nullable()->after('reference')->index();
            $table->unsignedBigInteger('object_id')->nullable()->after('object_type');
            $table->json('before_values')->nullable()->after('note');
            $table->json('after_values')->nullable()->after('before_values');
            $table->text('reason')->nullable()->after('after_values');
            $table->timestamp('occurred_at')->nullable()->after('logged_time')->index();
        });
    }

    public function down(): void
    {
        Schema::table('audit_logs', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('actor_id');
            $table->dropColumn(['actor_role', 'object_type', 'object_id', 'before_values', 'after_values', 'reason', 'occurred_at']);
        });

        Schema::table('notifications', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('unit_id');
            $table->dropColumn(['scope', 'priority', 'role_key', 'action_url', 'dedup_key']);
        });
    }
};
