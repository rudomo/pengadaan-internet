<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class TimelineItem extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['start_date' => 'date:Y-m-d', 'end_date' => 'date:Y-m-d'];

    /** All items by start date, each with status done|next|later. */
    public static function withStatuses(): Collection
    {
        $nextFound = false;

        return static::orderBy('start_date')->orderBy('id')->get()->each(function (self $item) use (&$nextFound) {
            if (($item->end_date ?? $item->start_date)->lt(today())) {
                $item->status = 'done';
            } else {
                $item->status = $nextFound ? 'later' : 'next';
                $nextFound = true;
            }
        });
    }
}
