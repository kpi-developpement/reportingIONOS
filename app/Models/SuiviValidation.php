<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Une ligne du suivi mensuel (MT validé VF) : société / type / mois.
 * Remplie uniquement par la synchronisation : l'application ne l'écrit jamais.
 */
class SuiviValidation extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'annee' => 'integer',
        'mois' => 'integer',
        'mt_attachement' => 'float',
        'montant_facture' => 'float',
        'delta_vf' => 'float',
        'delta_lie' => 'float',
        'delta_wsf' => 'float',
        'mt_valide_vf' => 'float',
    ];
}
