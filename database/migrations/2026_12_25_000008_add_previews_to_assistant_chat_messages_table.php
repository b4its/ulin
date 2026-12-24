<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assistant_chat_messages', function (Blueprint $table): void {
            $table->json('previews')->nullable()->after('actions');
        });
    }

    public function down(): void
    {
        Schema::table('assistant_chat_messages', function (Blueprint $table): void {
            $table->dropColumn('previews');
        });
    }
};
