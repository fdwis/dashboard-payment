<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'event_id',
    'type',
    'production_user_id',
    'source',
    'payload',
    'status',
    'attempts',
    'available_at',
    'processed_at',
    'last_error',
])]
class SsoOutboxEvent extends Model
{
    protected $table = 'sso_outbox_events';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'production_user_id' => 'integer',
            'payload' => 'encrypted:array',
            'attempts' => 'integer',
            'available_at' => 'datetime',
            'processed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function productionUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'production_user_id');
    }
}
