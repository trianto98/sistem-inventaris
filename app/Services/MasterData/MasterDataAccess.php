<?php

namespace App\Services\MasterData;

use App\Models\User;

class MasterDataAccess
{
    public function allows(User $user): bool
    {
        return $user->isActive()
            && ($user->isAdmin() || $user->isSuperadmin());
    }

    public function authorize(User $user): void
    {
        abort_unless(
            $this->allows($user),
            403,
            'Kamu tidak memiliki izin untuk mengelola master data.'
        );
    }
}
