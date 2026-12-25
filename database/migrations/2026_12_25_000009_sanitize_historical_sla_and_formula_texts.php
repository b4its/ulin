<?php

use App\Support\UlinPrdService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sanitize existing stored notifications, audit logs, ticket logs, and approvals
     * so abbreviations (SLA, L1, L2), percentages/formulas (>= 75%, 50%), and raw
     * technical priority codes are replaced with full informative Indonesian labels.
     */
    public function up(): void
    {
        $targets = [
            'notifications' => ['title', 'message'],
            'role_notifications' => ['title', 'detail'],
            'audit_logs' => ['activity', 'actor_role', 'note', 'reason'],
            'ticket_logs' => ['actor_role', 'note', 'reason'],
            'ticket_approvals' => ['note', 'escalation_reason'],
        ];

        foreach ($targets as $table => $candidateColumns) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            $columns = array_values(array_filter(
                $candidateColumns,
                static fn (string $col): bool => Schema::hasColumn($table, $col)
            ));

            if ($columns === []) {
                continue;
            }

            DB::table($table)
                ->select(array_merge(['id'], $columns))
                ->orderBy('id')
                ->chunkById(200, function ($rows) use ($table, $columns): void {
                    foreach ($rows as $row) {
                        $updates = [];

                        foreach ($columns as $column) {
                            $original = $row->{$column};
                            if (! is_string($original) || trim($original) === '') {
                                continue;
                            }

                            $cleaned = UlinPrdService::sanitizeInformativeText($original);
                            if ($cleaned !== $original) {
                                $updates[$column] = $cleaned;
                            }
                        }

                        if ($updates !== []) {
                            DB::table($table)->where('id', $row->id)->update($updates);
                        }
                    }
                });
        }
    }

    public function down(): void
    {
        // Idempotent data normalization; original abbreviated strings are intentionally not restored.
    }
};
