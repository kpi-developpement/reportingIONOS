<?php

namespace App\Services\Utilisateur;

/**
 * Catalogue des types d'export côté utilisateur (libellé long, icône).
 * Les couleurs sont dans resources/views/utilisateur/ui/theme/tokens.css (--u-racc, --u-grad-racc…).
 */
final class ExportTypes
{
    public const ALL = [
        'RACC' => ['label' => 'Raccordement', 'icon' => 'fa-plug-circle-bolt'],
        'SAV' => ['label' => 'Service après-vente', 'icon' => 'fa-screwdriver-wrench'],
        'PRESTA' => ['label' => 'Prestations', 'icon' => 'fa-briefcase'],
    ];

    public static function label(string $type): string
    {
        return self::ALL[$type]['label'] ?? $type;
    }

    public static function icon(string $type): string
    {
        return self::ALL[$type]['icon'] ?? 'fa-file-invoice';
    }
}
