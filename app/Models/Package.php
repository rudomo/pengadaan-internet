<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Package extends Model
{
    protected $guarded = ['id'];

    public const DEFAULT_SPECS = [
        ['label' => 'Jenis Layanan', 'value' => 'Internet Dedicated (1:1)'],
        ['label' => 'Media & Akses', 'value' => 'Fiber Optic - 24 Jam x 7 Hari'],
        ['label' => 'Bandwidth', 'value' => '700Mbps'],
    ];

    protected $casts = ['specs' => 'array'];

    public function offices(): HasMany
    {
        return $this->hasMany(Office::class)->orderBy('id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(PackageDocument::class)->orderByDesc('published_at');
    }
}
