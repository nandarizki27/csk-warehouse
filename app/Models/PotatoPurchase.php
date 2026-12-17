<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PotatoPurchase extends Model
{
    protected $table = 'wh_potato_purchases';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'purchase_date' => 'date',
            'qty_kg' => 'decimal:2',
            'remaining_kg' => 'decimal:2',
        ];
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SupplierPayment::class, 'potato_purchase_id');
    }

    /** Batch yang masih punya sisa, urut FIFO (tertua dulu). */
    public function scopeFifo(Builder $q): Builder
    {
        return $q->where('remaining_kg', '>', 0)->orderBy('purchase_date')->orderBy('id');
    }

    public function getPaidAmountAttribute(): int
    {
        return (int) $this->payments->sum('amount');
    }

    public function getOutstandingAttribute(): int
    {
        return max(0, (int) $this->total_cost - $this->paid_amount);
    }
}
