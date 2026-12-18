<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DailyDistribution extends Model
{
    protected $table = 'wh_daily_distributions';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['distribution_date' => 'date', 'qty_kg' => 'decimal:2'];
    }

    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(StockAllocation::class, 'daily_distribution_id');
    }
}
