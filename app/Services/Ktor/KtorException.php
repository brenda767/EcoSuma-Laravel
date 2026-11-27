<?php

namespace App\Services\Ktor;

use RuntimeException;

final class KtorException extends RuntimeException
{
    public function __construct(public readonly int $status, string $message)
    {
        parent::__construct($message);
    }
}
