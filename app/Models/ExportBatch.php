<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Totaux d'un export (une ligne = un fichier importé sur le serveur interne).
 * Table remplie uniquement par le script de synchronisation : l'application ne l'écrit jamais.
 */
class ExportBatch extends Model
{
    protected $fillable = [
        'id',
        'societe',
        'type',
        'original_filename',
        'row_count',
        'total',
        'total_brut',
        'materiel',
        'cq',
        'mt_facture',
        'period_totals',
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'row_count' => 'integer',
        'total' => 'decimal:2',
        'total_brut' => 'decimal:2',
        'materiel' => 'decimal:2',
        'cq' => 'decimal:2',
        'mt_facture' => 'decimal:2',
        'period_totals' => 'array',
    ];
}
