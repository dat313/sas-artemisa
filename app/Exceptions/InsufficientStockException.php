<?php

namespace App\Exceptions;

use RuntimeException;

class InsufficientStockException extends RuntimeException
{
    public function __construct(string $message = 'No hay stock suficiente para realizar la salida.')
    {
        parent::__construct($message);
    }
}
