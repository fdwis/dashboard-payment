<?php

namespace App\Services\Admin;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class InternalRoleService
{
    public function __construct(private readonly AdminGatewayService $gateway) {}

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateInternal(array $filters = []): LengthAwarePaginator
    {
        $search = trim((string) ($filters['search'] ?? ''));

        return User::query()
            ->where('account_type', User::ACCOUNT_TYPE_INTERNAL)
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%');
                });
            })
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();
    }

    /**
     * @return array<mixed>
     */
    public function updateRole(User $actor, int|string $userId, ?string $role): array
    {
        return $this->gateway->patch(
            $actor,
            '/users/'.rawurlencode((string) $userId).'/role',
            ['role' => $role],
        )->data ?? [];
    }
}
