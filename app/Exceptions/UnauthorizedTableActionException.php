<?php

namespace App\Exceptions;

use Illuminate\Auth\Access\AuthorizationException;

class UnauthorizedTableActionException extends AuthorizationException
{
    public static function forAction(string $action, string $table): self
    {
        return (new self(
            "Actiunea '{$action}' nu este permisa pentru tabelul '{$table}'."
        ))->withStatus(403);
    }
}
