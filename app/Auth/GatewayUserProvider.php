<?php

namespace App\Auth;

use Illuminate\Auth\EloquentUserProvider;

/**
 * User provider for the Gateway-owned payment_gateway.users table.
 *
 * Keeps Laravel's Eloquent provider behavior (credential validation, rehash)
 * while making the Gateway user contract explicit for the Dashboard guard.
 */
class GatewayUserProvider extends EloquentUserProvider
{
    //
}
