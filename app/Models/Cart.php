<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Cart extends Model
{
    protected $table = 'wh_carts';

    protected $fillable = ['name', 'daily_quota_kg', 'is_active'];

    protected function casts(): array
    {
        return ['daily_quota_kg' => 'decimal:2', 'is_active' => 'boolean'];
    }

    /** Relasi read-only ke user cabang milik POS Irsan. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
