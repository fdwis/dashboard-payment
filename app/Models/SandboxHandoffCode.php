<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'code_hash',
    'production_user_id',
    'sandbox_user_id',
    'production_request_id',
    'expires_at',
    'consumed_at',
])]
#[Hidden(['code_hash'])]
class SandboxHandoffCode extends Model
{
    protected $table = 'sandbox_handoff_codes';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'production_user_id' => 'integer',
            'sandbox_user_id' => 'integer',
            'expires_at' => 'datetime',
            'consumed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function sandboxUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sandbox_user_id');
    }
}
