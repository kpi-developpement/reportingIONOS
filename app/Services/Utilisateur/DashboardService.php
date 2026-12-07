<?php

namespace App\Services\Utilisateur;

use App\Models\ExportBatch;

/**
 * Prépare toutes les données du dashboard utilisateur d'une société.
 * La vue ne fait plus aucun calcul : elle affiche ce qui sort d'ici.
 */
final class DashboardService
{
    public const TYPES = ['RACC', 'SAV', 'PRESTA'];

    public function __construct(
        private readonly ChartDataBuilder $charts,
        private readonly PeriodBuilder $periods,
        private readonly QualityCalculator $quality,
        private readonly ValidationBuilder $validation,
    ) {
    }

    public function build(string $societe): array
    {
        $batches = ExportBatch::query()
            ->where('societe', $societe)
            ->orderByDesc('created_at')
            ->get([
                'id', 'societe', 'type', 'original_filename', 'row_count', 'total', 'total_brut',
                'materiel', 'cq', 'mt_facture', 'period_totals', 'created_at',
            ]);

        $latest = $batches->unique('type')->keyBy('type');
        $chart = $this->charts->build($batches, self::TYPES);
        $periods = $this->periods->build($chart, self::TYPES);
        $initialKey = $periods['options'][0]['key'];
        $initialLabel = $periods['options'][0]['label'];

        $totals = [];
        $quality = [];
        foreach (self::TYPES as $type) {
            $initial = $periods['data'][$initialKey][$type] ?? ['net' => 0, 'brut' => 0];
            $totals[] = [
                'type' => $type,
                'label' => ExportTypes::label($type),
                'icon' => ExportTypes::icon($type),
                'net' => (float) $initial['net'],
                'brut' => (float) $initial['brut'],
                'periodLabel' => $initialLabel,
            ];
            $quality[] = $this->quality->forBatch($type, $latest->get($type));
        }

        $years = array_keys($chart);
        $validation = $this->validation->build($societe, (int) $years[0]);

        // Total net de chaque mois (tous types) pour l'année affichée par défaut : barres des mois.
        $monthTotals = [];
        for ($m = 0; $m < 12; $m++) {
            $monthTotals[] = array_sum(array_map(fn ($t) => (float) ($chart[$years[0]][$t]['total'][$m] ?? 0), self::TYPES));
        }

        return [
            'societe' => $societe,
            'societeLabel' => Societes::label($societe),
            'societeIcon' => Societes::icon($societe),
            'lastUpdated' => $batches->first()?->created_at,
            'importCount' => $batches->count(),
            'monthTotals' => $monthTotals,
            'types' => self::TYPES,
            'totals' => $totals,
            'quality' => $quality,
            'periodOptions' => $periods['options'],
            'chartYears' => $years,
            'defaultYear' => $years[0],
            'validation' => $validation,
            // Payload JSON lu par les composants JS (cartes, sparklines, courbe).
            'clientData' => [
                'societeLabel' => Societes::label($societe),
                'types' => self::TYPES,
                'periods' => $periods['data'],
                'chart' => $chart,
                'defaultYear' => $years[0],
                'initialPeriod' => ['key' => $initialKey, 'label' => $initialLabel],
                'validation' => $validation,
            ],
        ];
    }
}
