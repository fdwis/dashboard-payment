<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'production_user_id',
    'production_organization_id',
    'sandbox_user_id',
    'last_synced_at',
])]
class SandboxUserLink extends Model
{
    protected $table = 'sandbox_user_links';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'production_user_id' => 'integer',
            'production_organization_id' => 'integer',
            'sandbox_user_id' => 'integer',
            'last_synced_at' => 'datetime',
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
