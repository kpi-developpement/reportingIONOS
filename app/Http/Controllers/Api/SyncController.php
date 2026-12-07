<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Reçoit l'état COMPLET des tables export_batches et users de l'application interne
 * et en fait une copie exacte ici :
 *   - insère ou met à jour chaque ligne (clé : id) ;
 *   - supprime les lignes qui n'existent plus côté interne.
 * Tout se fait dans une seule transaction : soit tout passe, soit rien ne change.
 * Renvoyer deux fois les mêmes données ne change rien.
 */
class SyncController extends Controller
{
    private const BATCH_COLUMNS = [
        'id', 'societe', 'type', 'original_filename', 'row_count', 'total', 'total_brut',
        'materiel', 'cq', 'mt_facture', 'period_totals', 'created_at', 'updated_at',
    ];

    private const USER_COLUMNS = [
        'id', 'name', 'email', 'password', 'role', 'is_active', 'can_kyntus', 'can_tesseo',
        'created_at', 'updated_at',
    ];

    private const SUIVI_COLUMNS = [
        'id', 'societe', 'type', 'annee', 'mois', 'mt_attachement', 'montant_facture', 'delta_vf',
        'delta_lie', 'delta_wsf', 'mt_valide_vf', 'etat',
    ];

    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate([
            'export_batches' => ['present', 'array'],
            'export_batches.*.id' => ['required', 'integer', 'min:1'],
            'export_batches.*.societe' => ['required', 'string', 'max:20'],
            'export_batches.*.type' => ['required', 'string', 'max:10'],
            'users' => ['required', 'array', 'min:1'],
            'users.*.id' => ['required', 'integer', 'min:1'],
            'users.*.email' => ['required', 'email'],
            'users.*.password' => ['required', 'string', 'min:20'],
            // Facultatif : absent (ancienne version de l'application interne) = table laissée telle quelle.
            'suivi_validations' => ['sometimes', 'array'],
            'suivi_validations.*.id' => ['required', 'integer', 'min:1'],
            'suivi_validations.*.societe' => ['required', 'in:kyntus,tesseo'],
            'suivi_validations.*.type' => ['required', 'string', 'max:20'],
            'suivi_validations.*.annee' => ['required', 'integer', 'between:2000,2100'],
            'suivi_validations.*.mois' => ['required', 'integer', 'between:1,12'],
        ]);

        $batches = $this->only($request->input('export_batches', []), self::BATCH_COLUMNS);
        $users = $this->only($request->input('users', []), self::USER_COLUMNS);
        $suivi = $request->has('suivi_validations')
            ? $this->only($request->input('suivi_validations', []), self::SUIVI_COLUMNS)
            : null;

        // period_totals : on stocke exactement le JSON reçu.
        foreach ($batches as &$batch) {
            if (isset($batch['period_totals']) && is_array($batch['period_totals'])) {
                $batch['period_totals'] = json_encode($batch['period_totals']);
            }
        }
        unset($batch);

        DB::transaction(function () use ($batches, $users, $suivi) {
            $this->mirror('export_batches', $batches, self::BATCH_COLUMNS);
            $this->mirror('users', $users, self::USER_COLUMNS);
            if ($suivi !== null) {
                $this->mirror('suivi_validations', $suivi, self::SUIVI_COLUMNS);
            }
        });

        $counts = [
            'export_batches' => count($batches),
            'users' => count($users),
            'suivi_validations' => $suivi === null ? null : count($suivi),
        ];
        Log::info('Synchronisation reçue', $counts);

        return response()->json([
            'ok' => true,
            ...$counts,
            'received_at' => now()->toIso8601String(),
        ]);
    }

    /** Copie exacte d'une table : upsert par id puis suppression des id absents. */
    private function mirror(string $table, array $rows, array $columns): void
    {
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table($table)->upsert($chunk, ['id'], array_values(array_diff($columns, ['id'])));
        }

        $ids = array_column($rows, 'id');
        $query = DB::table($table);
        if ($ids) {
            $query->whereNotIn('id', $ids);
        }
        $query->delete();
    }

    /** Garde uniquement les colonnes connues (et toutes, avec null si absentes). */
    private function only(array $rows, array $columns): array
    {
        return array_map(
            fn ($row) => array_combine($columns, array_map(fn ($c) => $row[$c] ?? null, $columns)),
            array_values(array_filter($rows, 'is_array'))
        );
    }
}
