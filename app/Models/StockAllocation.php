<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockAllocation extends Model
{
    protected $table = 'wh_stock_allocations';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['qty_kg' => 'decimal:2'];
    }

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(PotatoPurchase::class, 'potato_purchase_id');
    }
}
