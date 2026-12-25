<?php

use App\Models\RolePermission;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $row = RolePermission::query()->where('role_key', 'pemohon')->first();
        if (! $row) {
            return;
        }

        $modules = is_array($row->modules) ? $row->modules : [];
        $filtered = array_values(array_diff($modules, ['audit']));

        if ($filtered !== $modules) {
            $row->update(['modules' => $filtered]);
        }
    }

    public function down(): void
    {
        // Sengaja dikosongkan agar hak akses audit tidak dikembalikan ke pemohon secara otomatis.
    }
};
