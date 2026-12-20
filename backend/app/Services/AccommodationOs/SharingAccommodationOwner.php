<?php

namespace App\Services\AccommodationOs;

use App\Models\User;

class SharingAccommodationOwner
{
    /**
     * A sharing-accommodation owner is a lister, a broker, or any account
     * that already hosts at least one accommodation listing.
     */
    public function allows(User $user): bool
    {
        if (in_array($user->role, ['lister', 'broker'], true)) {
            return true;
        }

        return $user->listings()->exists();
    }

    /**
     * @return array{id: int, name: string, email: string, role: string, owns_sharing_accommodation: bool}
     */
    public function identity(User $user): array
    {
        return [
            'id' => (int) $user->id,
            'name' => (string) $user->name,
            'email' => mb_strtolower((string) $user->email),
            'role' => (string) $user->role,
            'owns_sharing_accommodation' => $this->allows($user),
        ];
    }
}
