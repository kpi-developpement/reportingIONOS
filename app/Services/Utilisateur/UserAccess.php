<?php

namespace App\Services\Utilisateur;

use App\Models\User;

/**
 * Droits d'accès de l'utilisateur connecté (lecture seule).
 * Point unique pour savoir quelles sociétés un compte peut ouvrir.
 */
final class UserAccess
{
    private const ROLE_LABELS = [
        'admin' => 'Administrateur',
        'manager' => 'Manager',
    ];

    public function __construct(
        public readonly bool $isAdmin,
        public readonly bool $canKyntus,
        public readonly bool $canTesseo,
        public readonly string $displayName,
        public readonly string $roleLabel,
    ) {
    }

    public static function fromUser(?User $user): self
    {
        $isAdmin = $user?->role === 'admin';

        return new self(
            isAdmin: $isAdmin,
            canKyntus: $isAdmin || (bool) ($user?->can_kyntus ?? false),
            canTesseo: $isAdmin || (bool) ($user?->can_tesseo ?? false),
            displayName: (string) ($user?->name ?? 'Utilisateur'),
            roleLabel: self::ROLE_LABELS[$user?->role ?? ''] ?? 'Utilisateur',
        );
    }

    public function can(string $societe): bool
    {
        return match ($societe) {
            'kyntus' => $this->canKyntus,
            'tesseo' => $this->canTesseo,
            default => false,
        };
    }

    public function accessibleCount(): int
    {
        return (int) $this->canKyntus + (int) $this->canTesseo;
    }
}
