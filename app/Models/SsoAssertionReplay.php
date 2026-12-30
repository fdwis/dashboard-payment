<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'issuer',
    'jti',
    'audience',
    'expires_at',
    'created_at',
])]
class SsoAssertionReplay extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'sso_assertion_replays';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }
}
