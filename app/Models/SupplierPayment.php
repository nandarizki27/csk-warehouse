<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplierPayment extends Model
{
    protected $table = 'wh_supplier_payments';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['paid_date' => 'date'];
    }

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(PotatoPurchase::class, 'potato_purchase_id');
    }
}
