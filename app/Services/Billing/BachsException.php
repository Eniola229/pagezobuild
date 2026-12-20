<?php

namespace App\Services\Billing;

class BachsException extends \RuntimeException
{
    public function __construct(string $message, public readonly ?string $errorCode = null, public readonly int $status = 0)
    {
        parent::__construct($message);
    }
}
