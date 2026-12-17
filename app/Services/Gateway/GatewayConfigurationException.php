<?php

namespace App\Services\Gateway;

use RuntimeException;

class GatewayConfigurationException extends RuntimeException
{
    public function __construct(string $message = 'Konfigurasi assertion Payment Gateway tidak valid.')
    {
        parent::__construct($message);
    }
}
