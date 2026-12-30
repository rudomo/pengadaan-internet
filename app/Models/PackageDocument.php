<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class PackageDocument extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['published_at' => 'date'];

    protected static function booted(): void
    {
        static::saving(function (self $document) {
            if ($document->isDirty('path') && Storage::disk('public')->exists($document->path)) {
                $document->size = Storage::disk('public')->size($document->path);
            }
        });
    }
}
