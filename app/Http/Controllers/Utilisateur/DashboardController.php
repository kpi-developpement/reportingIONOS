<?php

namespace App\Http\Controllers\Utilisateur;

use App\Http\Controllers\Controller;
use App\Services\Utilisateur\DashboardService;
use App\Services\Utilisateur\Societes;
use App\Services\Utilisateur\UserAccess;
use Illuminate\Http\Request;

/**
 * Dashboard d'une société (lecture seule).
 * La société vient de ?societe=… ; l'accès dépend des droits du compte (can_kyntus / can_tesseo).
 */
class DashboardController extends Controller
{
    public function __construct(private readonly DashboardService $service)
    {
    }

    public function __invoke(Request $request)
    {
        $societe = strtolower(trim((string) $request->query('societe', 'kyntus')));
        abort_unless(in_array($societe, array_keys(Societes::ALL), true), 404, 'Société invalide.');

        $access = UserAccess::fromUser($request->user());
        abort_unless($access->can($societe), 403, 'Vous n’avez pas accès à cette société.');

        return view('utilisateur.pages.dashboard', [
            'access' => $access,
            ...$this->service->build($societe),
        ]);
    }
}
