<?php

namespace App\Models\Pos;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Dasar model tabel milik POS Irsan. Hanya boleh dibaca: setiap upaya
 * menulis/menghapus akan melempar exception sebelum query dijalankan.
 */
abstract class ReadOnlyModel extends Model
{
    public $timestamps = false;

    protected static function booted(): void
    {
        foreach (['saving', 'deleting'] as $event) {
            static::$event(function () {
                throw new LogicException('Tabel POS bersifat read-only dan tidak boleh diubah dari aplikasi gudang.');
            });
        }
    }
}
