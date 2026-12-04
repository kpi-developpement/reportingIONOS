<?php

namespace App\Services\Utilisateur;

/**
 * Catalogue des sociétés affichées côté utilisateur (libellé, icône, thème).
 * Ajouter une société = ajouter une entrée ici + son thème dans
 * resources/views/utilisateur/ui/theme/tokens.css.
 */
final class Societes
{
    public const ALL = [
        'kyntus' => ['label' => 'Kyntus', 'icon' => 'fa-building'],
        'tesseo' => ['label' => 'Tisseo', 'icon' => 'fa-city'],
    ];

    public static function label(string $key): string
    {
        return self::ALL[$key]['label'] ?? ucfirst($key);
    }

    public static function icon(string $key): string
    {
        return self::ALL[$key]['icon'] ?? 'fa-building';
    }
}
