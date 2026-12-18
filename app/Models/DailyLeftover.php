<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyLeftover extends Model
{
    protected $table = 'wh_daily_leftovers';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['business_date' => 'date', 'leftover_kg' => 'decimal:2'];
    }

    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }
}
