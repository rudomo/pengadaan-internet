<?php

namespace Database\Seeders;

use App\Models\Package;
use App\Models\Setting;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    // Safe to run again on the server: never overwrites edited content.
    public function run(): void
    {
        Package::firstOrCreate(['slug' => 'paket-1'], ['name' => 'Paket 1']);
        Package::firstOrCreate(['slug' => 'paket-2'], ['name' => 'Paket 2']);
        Setting::current();
    }
}
