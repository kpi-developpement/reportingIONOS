<?php

namespace App\Http\Controllers\Utilisateur;

use App\Http\Controllers\Controller;
use App\Services\Utilisateur\AccueilService;
use App\Services\Utilisateur\UserAccess;
use Illuminate\Http\Request;

/**
 * Page d'accueil : choix de la société (même interface pour tous les comptes).
 */
class AccueilController extends Controller
{
    public function __invoke(Request $request, AccueilService $service)
    {
        $access = UserAccess::fromUser($request->user());

        return view('utilisateur.pages.accueil', [
            'access' => $access,
            ...$service->build($access),
        ]);
    }
}
