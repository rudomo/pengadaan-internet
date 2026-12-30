<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $guarded = [];

    public const DEFAULT_NOTICE = "Halaman ini merupakan media informasi resmi kegiatan. Informasi yang disampaikan tidak menggantikan pengumuman dan proses resmi pada Katalog Elektronik (Inaproc).\n\nUntuk informasi lebih lanjut mengenai dokumen pengadaan, jadwal, dan ketentuan teknis, silakan merujuk pada pengumuman resmi di platform Katalog Elektronik.";

    // Mirrors the column defaults, so a freshly created row already reads as "shown".
    protected $attributes = [
        'show_packages' => true,
        'show_timeline' => true,
        'show_market_sounding' => true,
        'show_login' => true,
    ];

    protected $casts = [
        'closes_at' => 'datetime',
        'show_packages' => 'boolean',
        'show_timeline' => 'boolean',
        'show_market_sounding' => 'boolean',
        'show_login' => 'boolean',
    ];

    public static function current(): self
    {
        return static::firstOrCreate(['id' => 1]);
    }

    public function isOpen(): bool
    {
        return $this->closes_at === null || now()->lt($this->closes_at);
    }
}
