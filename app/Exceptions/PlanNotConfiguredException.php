<?php

namespace App\Exceptions;

use RuntimeException;

/** Raised when an organization has no plan and no active plan exists to fall back to. */
class PlanNotConfiguredException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Nenhum plano ativo está configurado. Contate o suporte do Docflow.');
    }
}
