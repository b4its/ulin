<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table): void {
            $table->double('lat')->nullable()->default(null)->change();
            $table->double('lng')->nullable()->default(null)->change();
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table): void {
            $table->double('lat')->nullable()->change();
            $table->double('lng')->nullable()->change();
        });
    }
};
