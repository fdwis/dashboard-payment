<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'event_id',
    'type',
    'production_user_id',
    'sandbox_user_id',
    'outcome',
    'processed_at',
])]
class SandboxSsoEvent extends Model
{
    protected $table = 'sandbox_sso_events';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'production_user_id' => 'integer',
            'sandbox_user_id' => 'integer',
            'processed_at' => 'datetime',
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
