<?php

namespace App\Services\Utilisateur;

use App\Models\SuiviValidation;

/**
 * Données du bloc « MT validé VF » (suivi mensuel) d'une société :
 *   types  : onglets affichés (RACC, SAV, B2B RACC, B2B SAV selon la société)
 *   years  : années disponibles (la plus récente d'abord)
 *   data   : [année][type] = 12 mois, chacun null ou {att, val, mf, dv, lie, wsf, etat}
 */
final class ValidationBuilder
{
    /** Types du suivi par société (Tisseo n'a pas de B2B SAV, comme dans l'application interne). */
    private const TYPES = [
        'kyntus' => ['RACC', 'SAV', 'B2B RACC', 'B2B SAV'],
        'tesseo' => ['RACC', 'SAV', 'B2B RACC'],
    ];

    private const META = [
        'RACC' => ['label' => 'Raccordement', 'icon' => 'fa-plug-circle-bolt', 'b2b' => false],
        'SAV' => ['label' => 'Service après-vente', 'icon' => 'fa-screwdriver-wrench', 'b2b' => false],
        'B2B RACC' => ['label' => 'B2B Raccordement', 'icon' => 'fa-briefcase', 'b2b' => true],
        'B2B SAV' => ['label' => 'B2B Service après-vente', 'icon' => 'fa-briefcase', 'b2b' => true],
    ];

    public function build(string $societe, int $preferredYear): array
    {
        $rows = SuiviValidation::query()
            ->where('societe', $societe)
            ->orderBy('annee')->orderBy('mois')
            ->get();

        $typeKeys = self::TYPES[$societe] ?? array_keys(self::META);
        foreach ($rows->pluck('type')->unique() as $extra) {
            if (isset(self::META[$extra]) && ! in_array($extra, $typeKeys, true)) {
                $typeKeys[] = $extra;
            }
        }

        $data = [];
        foreach ($rows as $r) {
            if (! in_array($r->type, $typeKeys, true)) {
                continue;
            }
            $data[$r->annee] ??= array_fill_keys($typeKeys, array_fill(0, 12, null));
            $data[$r->annee][$r->type][$r->mois - 1] = [
                'att' => $r->mt_attachement,
                'val' => $r->mt_valide_vf,
                'mf' => $r->montant_facture,
                'dv' => $r->delta_vf,
                'lie' => $r->delta_lie,
                'wsf' => $r->delta_wsf,
                'etat' => $r->etat,
            ];
        }
        krsort($data);
        $years = array_keys($data);

        $types = array_map(fn ($t) => ['key' => $t, ...self::META[$t]], $typeKeys);

        return [
            'types' => $types,
            'years' => $years,
            'data' => $data,
            'defaultYear' => in_array($preferredYear, $years, true) ? $preferredYear : ($years[0] ?? $preferredYear),
            'hasData' => $years !== [],
        ];
    }
}
