<?php

namespace App\Services\Sandbox;

use RuntimeException;

class ServiceAssertionException extends RuntimeException
{
    public function __construct(string $message = 'Konfigurasi assertion service sandbox tidak valid.')
    {
        parent::__construct($message);
    }
}
