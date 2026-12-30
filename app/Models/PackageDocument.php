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

        // These files are public by URL, so a withdrawn or replaced one must not stay behind.
        static::updated(function (self $document) {
            if ($document->wasChanged('path')) {
                Storage::disk('public')->delete($document->getOriginal('path'));
            }
        });
        static::deleted(fn (self $document) => Storage::disk('public')->delete($document->path));
    }
}
