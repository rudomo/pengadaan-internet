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
        foreach (['paket-1' => 'Paket 1', 'paket-2' => 'Paket 2'] as $slug => $name) {
            $package = Package::firstOrCreate(['slug' => $slug], ['name' => $name]);
            // An emptied list stays empty: only a never-filled one gets the starting text.
            $package->specs ??= Package::DEFAULT_SPECS;
            $package->save();
        }

        // Starting text only: a setting that already has content is left alone.
        $setting = Setting::current();
        $setting->overview ??= <<<'TEXT'
            Dinas Komunikasi Informatika dan Statistik Kabupaten Ponorogo berencana melaksanakan pengadaan layanan internet melalui mekanisme e-Purchasing dengan mini kompetisi pada Katalog Elektronik.

            Kegiatan ini bertujuan untuk mendukung konektivitas data pada Pusat Data, Perangkat Daerah, serta Area Publik guna menunjang penyelenggaraan Sistem Pemerintahan Berbasis Elektronik (SPBE).
            TEXT;
        $setting->scope ??= <<<'TEXT'
            Penyediaan layanan internet dedicated berbasis fiber optic
            Akses layanan 24 jam x 7 hari dengan SLA (Service Level Agreement)
            Dukungan teknis dan pemeliharaan selama masa kontrak
            Pelayanan untuk Pusat Data, OPD, dan Area Publik
            Monitoring dan reporting kinerja layanan berkala
            TEXT;
        $setting->notice ??= Setting::DEFAULT_NOTICE;
        $setting->save();
    }
}
