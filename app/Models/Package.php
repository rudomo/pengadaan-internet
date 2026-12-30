<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Package extends Model
{
    protected $guarded = ['id'];

    public function offices(): HasMany
    {
        return $this->hasMany(Office::class)->orderBy('id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(PackageDocument::class)->orderByDesc('published_at');
    }
}
