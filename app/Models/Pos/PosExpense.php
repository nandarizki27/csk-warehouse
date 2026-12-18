<?php

namespace App\Models\Pos;

/** expenses (POS Irsan): pengeluaran kas kecil per user cabang. */
class PosExpense extends ReadOnlyModel
{
    protected $table = 'expenses';
}
