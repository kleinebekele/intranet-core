<?php

namespace App\Http\Middleware;

use App\Support\Anmeldeweg;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Laufzeit einer Passkey-Anmeldung: bis zu 90 Tage angemeldet bleiben, aber
 * nur, solange zwischen zwei Aktionen höchstens 24 Stunden liegen.
 *
 * Die Laravel-Sitzung selbst ist kurz (SESSION_LIFETIME); danach kommt der
 * Benutzer still über das Dauer-Cookie zurück. Hier wird geprüft, ob das
 * noch innerhalb beider Fristen liegt – sonst geht es zurück zur Anmeldung.
 *
 * Solange die Passkey-Anmeldung gilt, gilt auch das Passwort als bestätigt:
 * Bereiche mit erneuter Bestätigung (z. B. RMM-Fernbefehle) fragen nicht nach.
 */
class PasskeySitzungPruefen
{
    public const MAX_TAGE = 90;

    public const LEERLAUF_STUNDEN = 24;

    public function __construct(private readonly Anmeldeweg $anmeldeweg) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || $this->anmeldeweg->fuer($user, $request) !== Anmeldeweg::PASSKEY) {
            return $next($request);
        }

        $jetzt = now()->getTimestamp();
        $seit = $this->anmeldeweg->seit($request);
        $letzte = $this->anmeldeweg->letzteAktion($user, $request);

        // Cookie aus der Zeit vor dieser Regel: Fristen ab jetzt laufen lassen.
        if ($seit === null) {
            $this->anmeldeweg->merken($user, Anmeldeweg::PASSKEY);
            $seit = $letzte = $jetzt;
        }

        if ($jetzt - $seit > self::MAX_TAGE * 86400
            || $letzte === null
            || $jetzt - $letzte > self::LEERLAUF_STUNDEN * 3600) {
            return $this->abmelden($request);
        }

        if ($jetzt - $letzte > 60) {
            $this->anmeldeweg->aktionMerken($user);
        }

        $request->session()->put('auth.password_confirmed_at', $jetzt);

        return $next($request);
    }

    private function abmelden(Request $request): Response
    {
        // Nur dieses Gerät: logout() würde den remember_token tauschen und
        // damit auch alle anderen Browser des Benutzers abmelden.
        Auth::guard('web')->logoutCurrentDevice();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $this->anmeldeweg->vergessen();

        $meldung = 'Du warst länger als '.self::LEERLAUF_STUNDEN.' Stunden nicht aktiv. Bitte melde dich erneut an.';

        if ($request->expectsJson()) {
            return response()->json(['message' => $meldung], 401);
        }

        return redirect()->route('login')->with('status', $meldung);
    }
}
