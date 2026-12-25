<?php

use App\Support\UlinPrdService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('audit_logs') || ! Schema::hasColumn('audit_logs', 'actor')) {
            return;
        }

        DB::table('audit_logs')
            ->select(['id', 'actor'])
            ->orderBy('id')
            ->chunkById(200, function ($rows): void {
                foreach ($rows as $row) {
                    if (! is_string($row->actor) || trim($row->actor) === '') {
                        continue;
                    }

                    $cleaned = UlinPrdService::sanitizeInformativeText($row->actor);
                    if ($cleaned !== $row->actor) {
                        DB::table('audit_logs')->where('id', $row->id)->update(['actor' => $cleaned]);
                    }
                }
            });
    }

    public function down(): void
    {
        // Idempotent data normalization.
    }
};
