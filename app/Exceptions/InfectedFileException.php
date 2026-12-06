<?php

namespace App\Exceptions;

use RuntimeException;

class InfectedFileException extends RuntimeException
{
    public function __construct(public readonly string $fileName, string $reason = 'O arquivo foi bloqueado pela verificação de segurança.')
    {
        parent::__construct($reason);
    }
}
