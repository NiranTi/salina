<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(SalinaSeeder::class);
        Artisan::call('salina:generate-jadwal', ['--hari' => 14]);
    }
}
