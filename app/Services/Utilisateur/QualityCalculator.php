<?php

namespace App\Services\Utilisateur;

use App\Models\ExportBatch;

/**
 * Calculs « Contrôle qualité & Delta » d'un import (lecture seule côté utilisateur).
 */
final class QualityCalculator
{
    public function forBatch(string $type, ?ExportBatch $batch): array
    {
        if (! $batch) {
            return ['type' => $type, 'label' => ExportTypes::label($type), 'icon' => ExportTypes::icon($type), 'available' => false];
        }

        $total = (float) $batch->total;
        $materiel = (float) ($batch->materiel ?? 0);
        $cq = (float) ($batch->cq ?? 100);
        $mtFacture = $batch->mt_facture !== null ? (float) $batch->mt_facture : null;

        $mtApresCq = match ($type) {
            'RACC' => (($total - $materiel) * ($cq / 100)) + $materiel,
            'SAV' => $total * ($cq / 100),
            default => $total,
        };

        return [
            'type' => $type,
            'label' => ExportTypes::label($type),
            'icon' => ExportTypes::icon($type),
            'available' => true,
            'total' => $total,
            'materiel' => $materiel,
            'totalMinusMateriel' => $total - $materiel,
            'cq' => $cq,
            'mtApresCq' => $mtApresCq,
            'mtFacture' => $mtFacture,
            'delta' => $mtFacture !== null ? $mtApresCq - $mtFacture : null,
            'showMateriel' => $type === 'RACC',
            'showCq' => $type !== 'PRESTA',
        ];
    }
}
