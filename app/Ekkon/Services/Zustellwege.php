<?php

namespace App\Ekkon\Services;

use App\Ekkon\Models\Notification;
use Closure;
use InvalidArgumentException;
use Throwable;

/**
 * Zusätzliche Zustellwege für Ekkon-Benachrichtigungen, die ein Modul mitbringt
 * (z. B. „kira" aus dem KI-Modul: Hinweis im Teams-Chat der Person).
 *
 * Mail und Teams bleiben fest im Core. Ein Modul meldet seinen Weg im boot() an:
 *
 *     app(Zustellwege::class)->registriere('kira', 'Kira (Teams-Chat)', fn (Notification $n): ?string => …);
 *
 * Das Ziel einer solchen Route wird wie bei Mail gewählt (alle Admins, bestimmter
 * Administrator, feste Adresse) und kommt als Mailadresse in `Notification::$ziel`
 * an. Die Funktion liefert null = zugestellt, sonst den Fehlertext – sie darf nicht
 * werfen; tut sie es doch, wird die Ausnahme hier zum Fehlertext.
 *
 * Ist das Modul aus, fehlt der Weg: offene Meldungen dieses Typs scheitern dann
 * mit „Unbekannter Typ" und bleiben sichtbar liegen.
 */
class Zustellwege
{
    private const FEST = ['mail', 'teams', 'ohne', 'keins'];

    /** @var array<string, array{label: string, zustellen: Closure(Notification): ?string}> */
    private array $wege = [];

    public function registriere(string $typ, string $label, Closure $zustellen): void
    {
        if (in_array($typ, self::FEST, true) || ! preg_match('/^[a-z][a-z0-9_-]{1,19}$/', $typ)) {
            throw new InvalidArgumentException('Ungültiger Zustellweg: '.$typ);
        }

        $this->wege[$typ] = ['label' => $label, 'zustellen' => $zustellen];
    }

    public function hat(string $typ): bool
    {
        return isset($this->wege[$typ]);
    }

    /** @return array<string, string> typ => Beschriftung */
    public function alle(): array
    {
        return array_map(fn (array $w): string => $w['label'], $this->wege);
    }

    /** @return string|null null = zugestellt, sonst Fehlertext */
    public function zustellen(Notification $n): ?string
    {
        $weg = $this->wege[$n->typ] ?? null;
        if ($weg === null) {
            return 'Unbekannter Typ: '.$n->typ;
        }

        try {
            return ($weg['zustellen'])($n);
        } catch (Throwable $e) {
            return $n->typ.': '.$e->getMessage();
        }
    }
}
