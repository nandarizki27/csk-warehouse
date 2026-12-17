<?php

namespace App\Exceptions;

use RuntimeException;

class InsufficientStockException extends RuntimeException
{
    public function __construct(public readonly float $requestedKg, public readonly float $availableKg)
    {
        parent::__construct(sprintf(
            'Stok gudang tidak cukup: diminta %s kg, tersedia %s kg.',
            rtrim(rtrim(number_format($requestedKg, 2, ',', '.'), '0'), ','),
            rtrim(rtrim(number_format($availableKg, 2, ',', '.'), '0'), ',')
        ));
    }
}
