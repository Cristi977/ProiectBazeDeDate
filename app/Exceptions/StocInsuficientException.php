<?php

namespace App\Exceptions;

use App\Models\Produs;

class StocInsuficientException extends OperatiuneInvalidaException
{
    public static function pentruProdus(
        Produs $produs,
        int $cantitateNecesara,
        int $cantitateDisponibila
    ): self {
        return new self(sprintf(
            'Stoc insuficient pentru %s: necesar %d, disponibil %d.',
            $produs->Nume,
            $cantitateNecesara,
            $cantitateDisponibila
        ));
    }
}
