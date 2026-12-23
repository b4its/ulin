<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('emergency_requests', function (Blueprint $table): void {
            $table->id();
            $table->string('code')->unique();
            $table->string('title');
            $table->string('unit');
            $table->string('location');
            $table->string('priority');
            $table->string('priority_detail');
            $table->string('deadline');
            $table->string('remaining');
            $table->string('status');
            $table->string('status_tone')->default('gold');
            $table->string('stage')->default('verifikasi');
            $table->string('current_handler');
            $table->string('requester');
            $table->string('proof_file')->nullable();
            $table->text('description');
            $table->json('needs');
            $table->json('needs_short');
            $table->json('field_tasks');
            $table->double('lat')->default(-6.8915);
            $table->double('lng')->default(107.6107);
            $table->text('last_note')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('reference')->index();
            $table->string('activity');
            $table->string('actor');
            $table->text('note');
            $table->string('category')->default('pengajuan');
            $table->string('logged_time', 20);
            $table->timestamps();
        });

        Schema::create('role_notifications', function (Blueprint $table): void {
            $table->id();
            $table->string('role_key')->index();
            $table->string('title');
            $table->text('detail');
            $table->timestamps();
        });

        Schema::create('role_permissions', function (Blueprint $table): void {
            $table->id();
            $table->string('role_key')->unique();
            $table->json('modules');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('role_permissions');
        Schema::dropIfExists('role_notifications');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('emergency_requests');
    }
};
