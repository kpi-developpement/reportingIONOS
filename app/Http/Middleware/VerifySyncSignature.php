<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Vérifie que la requête vient bien de l'application interne.
 *
 * En-têtes attendus :
 *   X-Sync-Timestamp : heure d'envoi (timestamp Unix)
 *   X-Sync-Signature : hash_hmac('sha256', "{timestamp}.{corps brut}", SYNC_SECRET)
 *
 * Le timestamp empêche de rejouer une ancienne requête interceptée.
 */
class VerifySyncSignature
{
    public function handle(Request $request, Closure $next): Response
    {
        $secret = (string) config('services.sync.secret');
        if (strlen($secret) < 32) {
            return response()->json(['message' => 'Synchronisation non configurée (SYNC_SECRET).'], 503);
        }

        $timestamp = (string) $request->header('X-Sync-Timestamp', '');
        $signature = (string) $request->header('X-Sync-Signature', '');

        if (! ctype_digit($timestamp) || abs(time() - (int) $timestamp) > config('services.sync.max_skew')) {
            return response()->json(['message' => 'Horodatage invalide ou expiré.'], 401);
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$request->getContent(), $secret);
        if ($signature === '' || ! hash_equals($expected, $signature)) {
            return response()->json(['message' => 'Signature invalide.'], 401);
        }

        return $next($request);
    }
}
