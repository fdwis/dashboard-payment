<?php

namespace App\Auth;

use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Foundation\Auth\User as Authenticatable;

#[Connection('gateway_auth')]
#[Hidden(['password', 'remember_token'])]
class GatewayUser extends Authenticatable
{
    protected $table = 'users';
}
