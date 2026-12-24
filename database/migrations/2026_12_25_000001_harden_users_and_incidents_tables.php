<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('is_active')->default(true)->after('initials');
            $table->timestamp('deactivated_at')->nullable()->after('is_active');
            $table->softDeletes();
        });

        Schema::table('units', function (Blueprint $table): void {
            $table->boolean('is_active')->default(true)->after('description');
        });

        Schema::table('incidents', function (Blueprint $table): void {
            $table->string('code', 32)->nullable()->unique()->after('id');
            $table->string('affected_area', 255)->nullable()->after('description');
            $table->foreignId('pic_user_id')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
            $table->text('closing_reason')->nullable()->after('ended_at');
            $table->text('evaluation_summary')->nullable()->after('closing_reason');
        });

        Schema::table('service_categories', function (Blueprint $table): void {
            $table->json('form_schema')->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('service_categories', function (Blueprint $table): void {
            $table->dropColumn('form_schema');
        });

        Schema::table('incidents', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('pic_user_id');
            $table->dropColumn(['code', 'affected_area', 'closing_reason', 'evaluation_summary']);
        });

        Schema::table('units', function (Blueprint $table): void {
            $table->dropColumn('is_active');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropSoftDeletes();
            $table->dropColumn(['is_active', 'deactivated_at']);
        });
    }
};
