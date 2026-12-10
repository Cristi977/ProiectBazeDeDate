<?php

namespace App\Exceptions;

use RuntimeException;

class OperatiuneInvalidaException extends RuntimeException
{
    public static function pentru(string $mesaj): self
    {
        return new self($mesaj);
    }
}
