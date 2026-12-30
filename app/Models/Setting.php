<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $guarded = [];

    protected $casts = ['closes_at' => 'datetime'];

    public static function current(): self
    {
        return static::firstOrCreate(['id' => 1]);
    }

    public function isOpen(): bool
    {
        return $this->closes_at === null || now()->lt($this->closes_at);
    }
}
