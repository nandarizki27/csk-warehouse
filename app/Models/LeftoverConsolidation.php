<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeftoverConsolidation extends Model
{
    protected $table = 'wh_leftover_consolidations';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['business_date' => 'date', 'target_date' => 'date', 'total_kg' => 'decimal:2'];
    }

    public function targetCart(): BelongsTo
    {
        return $this->belongsTo(Cart::class, 'target_cart_id');
    }
}
