<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'a11y_preferences')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->json('a11y_preferences')->nullable()->after('initials');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'a11y_preferences')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropColumn('a11y_preferences');
            });
        }
    }
};
