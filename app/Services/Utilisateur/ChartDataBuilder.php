<?php

namespace App\Services\Utilisateur;

use Illuminate\Support\Collection;

/**
 * Construit les séries mensuelles (M01 → M12) par année et par type
 * à partir des imports d'une société.
 *
 * Sortie : [année => [type => ['total' => float[12], 'brut' => float[12]]]]
 */
final class ChartDataBuilder
{
    /**
     * @param  Collection<int, \App\Models\ExportBatch>  $batches  triés du plus récent au plus ancien
     * @param  string[]  $types
     */
    public function build(Collection $batches, array $types): array
    {
        $byYear = [];

        foreach ($batches as $batch) {
            if (! in_array($batch->type, $types, true)) {
                continue;
            }

            foreach ($this->monthlyPoints($batch) as [$year, $month, $total, $brut]) {
                // Le premier import rencontré (le plus récent) gagne.
                $byYear[$year][$batch->type][$month] ??= ['total' => $total, 'brut' => $brut];
            }
        }

        if (empty($byYear)) {
            $byYear[(int) date('Y')] = [];
        }

        krsort($byYear);

        $payload = [];
        foreach ($byYear as $year => $byType) {
            foreach ($types as $type) {
                $net = [];
                $brut = [];
                for ($m = 1; $m <= 12; $m++) {
                    $net[] = $byType[$type][$m]['total'] ?? 0;
                    $brut[] = $byType[$type][$m]['brut'] ?? 0;
                }
                $payload[$year][$type] = ['total' => $net, 'brut' => $brut];
            }
        }

        return $payload;
    }

    /**
     * @return array<int, array{0:int,1:int,2:float,3:float}>
     */
    private function monthlyPoints($batch): array
    {
        $batchYear = $batch->created_at ? (int) $batch->created_at->format('Y') : (int) date('Y');
        $periods = $this->decodePeriods($batch->period_totals);

        if (empty($periods)) {
            return [$this->pointFromFilename($batch, $batchYear)];
        }

        $points = [];
        foreach ($periods as $key => $values) {
            [$year, $month] = $this->parsePeriodKey(trim((string) $key), $batchYear);
            if ($month !== null && $month >= 1 && $month <= 12) {
                $points[] = [
                    $year,
                    $month,
                    round((float) ($values['total'] ?? 0), 2),
                    round((float) ($values['total_brut'] ?? 0), 2),
                ];
            }
        }

        return $points;
    }

    private function decodePeriods(mixed $raw): array
    {
        if (empty($raw)) {
            return [];
        }

        $decoded = is_array($raw) ? $raw : json_decode((string) $raw, true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @return array{0:int,1:int|null}
     */
    private function parsePeriodKey(string $key, int $fallbackYear): array
    {
        if (preg_match('/(20\d{2})[-_\/\s]+M?[-_]?(\d{1,2})\b/i', $key, $m)) {
            return [(int) $m[1], (int) $m[2]];
        }
        if (preg_match('/\b(\d{1,2})[-_\/\s]+(20\d{2})\b/', $key, $m)) {
            return [(int) $m[2], (int) $m[1]];
        }
        if (preg_match('/M[-_\s]?(\d{1,2})\b/i', $key, $m)) {
            return [$fallbackYear, (int) $m[1]];
        }

        return [$fallbackYear, null];
    }

    /**
     * Ancien format sans period_totals : mois / année déduits du nom de fichier.
     */
    private function pointFromFilename($batch, int $year): array
    {
        $filename = (string) ($batch->original_filename ?? '');
        $month = $batch->created_at ? (int) $batch->created_at->format('n') : (int) date('n');

        if (preg_match('/(?:^|[^A-Za-z])M[-_\s]?(\d{1,2})(?:[^\d]|$)/i', $filename, $m)) {
            $candidate = (int) $m[1];
            if ($candidate >= 1 && $candidate <= 12) {
                $month = $candidate;
            }
        }
        if (preg_match('/(20\d{2})/', $filename, $m)) {
            $year = (int) $m[1];
        }

        return [$year, $month, round((float) $batch->total, 2), round((float) $batch->total_brut, 2)];
    }
}
