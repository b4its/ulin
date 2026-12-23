<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('role_key')->default('pemohon')->after('password');
            $table->string('unit')->default('Unit Umum')->after('role_key');
            $table->string('initials', 4)->default('Pm')->after('unit');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['role_key', 'unit', 'initials']);
        });
    }
};
