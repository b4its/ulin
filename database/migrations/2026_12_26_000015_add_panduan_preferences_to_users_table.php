<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'panduan_preferences')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->json('panduan_preferences')->nullable()->after('a11y_preferences');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'panduan_preferences')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropColumn('panduan_preferences');
            });
        }
    }
};
