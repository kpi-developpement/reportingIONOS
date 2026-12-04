<?php

namespace App\Services\Utilisateur;

use App\Models\ExportBatch;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * Données de la page d'accueil utilisateur (statistiques + cartes sociétés).
 */
final class AccueilService
{
    public function __construct(private readonly ChartDataBuilder $charts)
    {
    }

    public function build(UserAccess $access): array
    {
        $last = array_fill_keys(array_keys(Societes::ALL), null);
        $count = array_fill_keys(array_keys(Societes::ALL), 0);
        $monthCount = 0;

        try {
            $rows = ExportBatch::query()
                ->selectRaw('societe, MAX(created_at) as last_at, COUNT(*) as n')
                ->groupBy('societe')
                ->get();

            foreach ($rows as $row) {
                $key = strtolower((string) $row->societe);
                if (array_key_exists($key, $last)) {
                    $last[$key] = $row->last_at;
                    $count[$key] = (int) $row->n;
                }
            }

            $monthCount = ExportBatch::query()
                ->where('created_at', '>=', now()->startOfMonth())
                ->count();
        } catch (Throwable) {
            // Table absente : la page affiche simplement « — ».
        }

        $lastAny = collect($last)->filter()->sort()->last();

        $societes = [];
        foreach (Societes::ALL as $key => $meta) {
            $societes[] = [
                'key' => $key,
                'label' => $meta['label'],
                'icon' => $meta['icon'],
                'allowed' => $access->can($key),
                'imports' => $count[$key],
                'lastImport' => $this->formatDate($last[$key]),
                'summary' => $access->can($key) && $count[$key] > 0 ? $this->summary($key) : null,
            ];
        }

        return [
            'stats' => [
                ['icon' => 'fa-building-circle-check', 'value' => $access->accessibleCount(), 'label' => 'Société(s) accessible(s)'],
                ['icon' => 'fa-file-import', 'value' => array_sum($count), 'label' => 'Imports au total'],
                ['icon' => 'fa-calendar-check', 'value' => $monthCount, 'label' => 'Imports ce mois-ci'],
                ['icon' => 'fa-clock-rotate-left', 'value' => $this->formatDate($lastAny), 'label' => 'Dernier import', 'compact' => true],
            ],
            'societes' => $societes,
        ];
    }

    /**
     * Aperçu chiffré d'une société pour sa carte : total net de la dernière année,
     * 12 totaux mensuels (mini-courbe) et part de chaque type. Mêmes calculs que le dashboard.
     */
    private function summary(string $societe): ?array
    {
        try {
            $batches = ExportBatch::query()
                ->where('societe', $societe)
                ->orderByDesc('created_at')
                ->get(['id', 'societe', 'type', 'original_filename', 'total', 'total_brut', 'period_totals', 'created_at']);
        } catch (Throwable) {
            return null;
        }
        if ($batches->isEmpty()) {
            return null;
        }

        $types = DashboardService::TYPES;
        $chart = $this->charts->build($batches, $types);
        $year = array_key_first($chart);

        $months = [];
        for ($m = 0; $m < 12; $m++) {
            $months[] = array_sum(array_map(fn ($t) => (float) ($chart[$year][$t]['total'][$m] ?? 0), $types));
        }
        $byType = [];
        foreach ($types as $t) {
            $byType[$t] = array_sum($chart[$year][$t]['total'] ?? []);
        }
        $net = array_sum($byType);
        $active = array_filter($months, fn ($v) => $v > 0);
        $best = $active ? array_search(max($active), $months, true) : null;

        return [
            'year' => $year,
            'net' => $net,
            'months' => $months,
            'activeMonths' => count($active),
            'best' => $best !== null && $best !== false ? sprintf('M%02d', $best + 1) : null,
            'shares' => array_map(fn ($v) => $net > 0 ? $v / $net * 100 : 0, $byType),
        ];
    }

    private function formatDate(mixed $date): string
    {
        return $date ? Carbon::parse($date)->format('d/m/Y à H:i') : '—';
    }
}
