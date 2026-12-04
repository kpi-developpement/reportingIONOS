<?php

namespace App\Services\Utilisateur;

/**
 * Options du sélecteur de période (Année + M01…M12) et totaux par période.
 */
final class PeriodBuilder
{
    /**
     * @return array{options: array<int, array{key:string,label:string}>, data: array<string, array<string, array{net:float,brut:float}>>}
     */
    public function build(array $chartPayload, array $types): array
    {
        $year = array_key_first($chartPayload) ?? (int) date('Y');

        $options = [['key' => 'Y-'.$year, 'label' => 'Année '.$year]];
        for ($m = 1; $m <= 12; $m++) {
            $options[] = ['key' => "M-{$year}-{$m}", 'label' => sprintf('M%02d', $m)];
        }

        $data = [];
        foreach ($chartPayload as $yr => $byType) {
            foreach ($types as $type) {
                $data['Y-'.$yr][$type] = [
                    'net' => array_sum($byType[$type]['total']),
                    'brut' => array_sum($byType[$type]['brut']),
                ];
            }
            for ($m = 1; $m <= 12; $m++) {
                foreach ($types as $type) {
                    $data["M-{$yr}-{$m}"][$type] = [
                        'net' => $byType[$type]['total'][$m - 1] ?? 0,
                        'brut' => $byType[$type]['brut'][$m - 1] ?? 0,
                    ];
                }
            }
        }

        return ['options' => $options, 'data' => $data];
    }
}
