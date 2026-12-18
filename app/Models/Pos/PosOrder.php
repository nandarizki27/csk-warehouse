<?php

namespace App\Models\Pos;

/** orders (POS Irsan): omzet = status 'paid' (refunded/cancelled/pending tidak dihitung). */
class PosOrder extends ReadOnlyModel
{
    protected $table = 'orders';
}
