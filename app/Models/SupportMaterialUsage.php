<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupportMaterialUsage extends Model
{
    public const UNITS = ['kg', 'ball', 'bungkus', 'renteng'];

    protected $table = 'wh_support_material_usages';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['usage_date' => 'date', 'quantity' => 'decimal:2'];
    }

    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }
}
