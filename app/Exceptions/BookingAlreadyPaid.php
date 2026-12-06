<?php

namespace App\Exceptions;

use RuntimeException;

/** Dilempar saat pesanan yang sama dilunasi untuk kedua kalinya. */
class BookingAlreadyPaid extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Pesanan ini sudah lunas sebelumnya.');
    }
}