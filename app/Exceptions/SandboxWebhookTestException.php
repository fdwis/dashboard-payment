<?php

namespace App\Exceptions;

use Exception;

class SandboxWebhookTestException extends Exception
{
    public function __construct(
        public readonly string $errorCode,
        string $userMessage,
    ) {
        parent::__construct($userMessage);
    }

    public function userMessage(): string
    {
        return $this->getMessage();
    }
}
