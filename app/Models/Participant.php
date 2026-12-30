<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Participant extends Authenticatable
{
    protected $guarded = ['id'];

    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class);
    }
}
