<?php

namespace Database\Seeders;

use App\Support\UlinPrdService;
use Illuminate\Database\Seeder;

class UlinDemoSeeder extends Seeder
{
    public function run(): void
    {
        UlinPrdService::ensureSeeded(force: true);
    }
}
