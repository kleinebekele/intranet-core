<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

// Alte Ekkon-Klassennamen (`Intranet\Modules\Ekkon\…`) auf `App\Ekkon\…` abbilden.
// Muss vor allen Providern stehen: Fachmodule greifen schon im register() darauf zu.
\App\Ekkon\Altnamen::anmelden();

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => \App\Http\Middleware\EnsureUserIsAdmin::class,
        ]);

        // GANZ vorne und global: Die sprechenden Adressen müssen stehen, bevor
        // der Router die Anfrage einer Route zuordnet – und nicht nur für die
        // web-Gruppe, denn die greift erst nach dem Zuordnen.
        $middleware->prepend(\App\Http\Middleware\RoutenAliaseAnwenden::class);

        // Grundschutz-Header (Clickjacking, nosniff, HSTS) an jeder Antwort.
        $middleware->append(\App\Http\Middleware\Sicherheitsheader::class);

        // Eine Sperre wirkt sofort, auch bei laufender Sitzung. Steht vor der
        // 2FA-Prüfung: Wer gesperrt ist, braucht keinen zweiten Faktor mehr.
        $middleware->web(append: \App\Http\Middleware\GesperrteAbmelden::class);

        // Passkey-Anmeldung: 90 Tage, aber Abmeldung nach 24 h ohne Aktion.
        // Vor der 2FA-Prüfung, die eine Rückkehr per Passkey-Cookie durchlässt.
        $middleware->web(append: \App\Http\Middleware\PasskeySitzungPruefen::class);

        // 2FA-Sperre global an der web-Gruppe: schützt automatisch auch alle
        // Modul-Routen, ohne dass Module etwas davon wissen müssen.
        $middleware->web(append: \App\Http\Middleware\EnsureTwoFactorChallenge::class);

        // Sichtbarkeits-Einstellungen der Modul-Verwaltung als Zugriffs-Regel
        // für alle module.{key}.*-Routen (nicht nur fürs Menü).
        $middleware->web(append: \App\Http\Middleware\EnsureModuleAccess::class);

        // Admins sehen bei einem Fehler die detaillierte Fehlerseite direkt im
        // Browser (nur für ihren Request) – APP_DEBUG bleibt für alle anderen aus.
        $middleware->web(append: \App\Http\Middleware\AdminSiehtFehlerdetails::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
    })->create();

// Die Task-Registry binden, BEVOR irgendein Provider registriert: Module melden
// ihre Tasks im register() an – manche unter dem neuen, manche noch unter dem
// alten Klassennamen. Beide müssen dieselbe Instanz treffen.
\App\Ekkon\Altnamen::registryBinden($app);

return $app;
