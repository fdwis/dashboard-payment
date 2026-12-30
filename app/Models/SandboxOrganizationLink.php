<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'production_organization_id',
    'sandbox_organization_id',
])]
class SandboxOrganizationLink extends Model
{
    protected $table = 'sandbox_organization_links';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'production_organization_id' => 'integer',
            'sandbox_organization_id' => 'integer',
        ];
    }
}
