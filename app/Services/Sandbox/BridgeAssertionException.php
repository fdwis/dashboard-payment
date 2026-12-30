<?php

namespace App\Services\Sandbox;

use RuntimeException;

class BridgeAssertionException extends RuntimeException
{
    public function __construct(string $message = 'Konfigurasi assertion bridge sandbox tidak valid.')
    {
        parent::__construct($message);
    }
}
