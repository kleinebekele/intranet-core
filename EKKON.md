# Ekkon – Task-System für die Intranet-Plattform

Ekkon führt wiederkehrende Aufgaben aus und macht sie sichtbar: Lauf-Historie mit
Dauer und Ergebnis, „jetzt ausführen" auf Knopfdruck, Pause-Schalter je Aufgabe,
Benachrichtigungen bei Auffälligkeiten – und eine fertige MSSQL-Anbindung für
Aufgaben, die aus einem SQL Server lesen.

Pausierte Aufgaben stehen in der Übersicht **am Ende ihrer Kategorie** und sind
**bernsteinfarben** abgesetzt – sie laufen nicht, und das soll man sehen, statt es
aus einem fehlenden „nächster Lauf" zu erschließen. Auf der Detailseite sagt es
ein Hinweisbalken samt der wichtigen Einschränkung: Pausiert ist nur der
Zeitplan, „jetzt ausführen" startet die Aufgabe weiterhin.

> Ekkon ist **fester Bestandteil des Cores** (`app/Ekkon/`), kein Paket mehr. Bis 2026-09 war
> es `do1emu/module-ekkon` mit dem Namensraum `Intranet\Modules\Ekkon`; ältere Fachmodule
> benutzen diese Namen weiter – `App\Ekkon\Altnamen` bildet sie auf `App\Ekkon` ab. Neue
> Module schreiben gleich `App\Ekkon\…`. Pfadangaben `src/…` in diesem Text meinen bei Ekkon
> selbst `app/Ekkon/…`, bei einem Fachmodul dessen eigenes `src/`.

## Einrichtung

Der Server braucht genau **einen** Cron-Eintrag – alles Weitere plant Ekkon selbst:

```
* * * * * php /pfad/zum/intranet/artisan schedule:run
```

In der `.env`:

```
EKKON_TASKS_ENABLED=true
```

Ohne diesen Schalter läuft **kein** Task – weder per Scheduler noch per Button noch
per `artisan ekkon:task`. Absicht: Auf Entwicklungsrechnern soll nie versehentlich
ein echtes Fremdsystem angefasst werden.

## Eine Aufgabe schreiben

Eine Klasse unter `src/Tasks/<Gruppe>/<Name>.php`, die von `EkkonTask` erbt – mehr
nicht. Registrieren muss man sie nicht, der Key ergibt sich aus dem Pfad:

```php
namespace Intranet\Modules\MeinModul\Tasks\Import;

use App\Ekkon\Tasks\EkkonTask;

class Nachtlauf extends EkkonTask
{
    public string $category = 'Täglich';
    public string $description = 'Liest die Stammdaten der Nacht ein.';

    public function schedule(): string
    {
        return '15 3 * * *';   // Cron-Ausdruck
    }

    public function run(): array
    {
        $this->msg('42 Datensätze übernommen.');   // Klartext für die Historie
        $this->debug['ids'] = [1, 2, 3];           // Details, nur die letzten 10 Läufe

        return ['uebernommen' => 42];              // Kennzahlen als Ergebnis-JSON
    }
}
```

Statt eines starren Cron kann eine Aufgabe ihren nächsten Lauf auch selbst
bestimmen (`$this->setInterval($zeitpunkt)`); der Cron wird dann zum Herzschlag.

**Vorbedingungen und Nachholen.** `public bool $brauchtWawi = true;` lässt den Runner vor jedem
geplanten Lauf die MSSQL-Verbindung prüfen; `public array $folgtAuf = ['Kategorie/Task'];` verlangt, dass
jeder genannte Vorgänger seit dem letzten erfolgreichen Lauf dieser Aufgabe selbst erfolgreich war.
Fehlt eine Vorbedingung, startet die Aufgabe nicht, sondern wird alle `$nachholenMinuten` (Standard 10)
über `ekkon:nachholen` erneut versucht – auch außerhalb ihrer Cron-Zeit –, bis es klappt oder ihr
nächster regulärer Lauf ansteht. Verschieben und Nachholen melden sich unter der Meldungsart
`task-verschoben`. Manuelle Läufe prüfen keine Vorbedingung.

## Aufgaben aus eigenen Modulen beisteuern

Jedes Modul meldet sein Tasks-Verzeichnis im **`register()`** seines Providers an:

```php
public function register(): void
{
    parent::register();

    $this->app->singletonIf(TaskRegistry::class);

    $this->app->make(TaskRegistry::class)->addSource(
        $this->moduleBasePath().'/src/Tasks',
        __NAMESPACE__.'\\Tasks',
        'meinvendor/mein-modul',
        'mein-modul',              // Modul-Key aus dem Manifest
    );
}
```

Der **Modul-Key** (viertes Argument) bindet die Aufgaben an ihr Modul:

- Ist das Modul unter Verwaltung → Module **deaktiviert, läuft keine seiner Aufgaben** – weder
  nach Zeitplan noch über „jetzt ausführen" (der Versuch steht als „übersprungen" mit
  Begründung in der Historie). Pausen, Einstellungen und Historie bleiben erhalten.
- Aufgaben stehen **überall nach Modul gruppiert**: Übersicht, `artisan ekkon:task`, Auswahl
  der Meldungsart. Deaktivierte Module stehen eingeklappt am Ende.
- Fehlt der Key (ältere Module), wird er aus dem Paketnamen erraten (`vendor/module-<key>`).
  Gelingt das nicht, landen die Aufgaben unter „Ohne Modul" und laufen immer.

`singletonIf` statt `singleton` ist hier nicht Geschmack: Bände ein Modul die
Registry hart, würde es die bereits befüllte Instanz eines anderen ersetzen – und
dessen Aufgaben wären lautlos verschwunden. `addSource()` gehört ins `register()`,
nicht ins `boot()`; aufgelöst wird erst beim ersten Zugriff, dadurch ist die
Ladereihenfolge der Provider egal.

> **Konvention: Eine Gruppe gehört genau einem Paket.** Der Task-Key
> („Gruppe/Name") ist zugleich Schlüssel der Lauf-Historie, Name der Sperre,
> Route-Parameter und Pause-Schalter. Zwei Aufgaben unter einem Key würden sich
> Historie und Pause teilen. Passiert es doch, gewinnt die zuerst gefundene; die
> andere wird verworfen und im Dashboard sowie von `artisan ekkon:task` (Exit-Code
> 1) gemeldet.

## MSSQL-Anbindung

Ekkon registriert eine Laravel-Connection zu einem SQL Server. Aufgaben holen den
Namen über die schmale API des Pakets, nicht aus der Config:

```php
DB::connection(Ekkon::mssqlConnection())->select('SELECT …');

if (! Ekkon::mssqlKonfiguriert()) { /* … */ }
```

Zwei Wege, je nach installierter PHP-Erweiterung – **nativ** (`pdo_sqlsrv`) oder
über **ODBC** (`pdo_odbc` + Microsoft ODBC Driver):

```
MSSQL_CONNECTION=mssql          # Name der Connection; darf zur Quelle passen (z. B. "wawi")

# nativ
MSSQL_HOST=sql.example.local
MSSQL_PORT=1433
MSSQL_DB_DATABASE=meinedb
MSSQL_DB_USERNAME=leser
MSSQL_DB_PASSWORD=…

# oder über ODBC (hat Vorrang, sobald gesetzt)
MSSQL_ODBC_DSN="Driver={ODBC Driver 18 for SQL Server};Server=host,1433;Database=meinedb;TrustServerCertificate=yes"
```

Welche PDO-Treiber vorhanden sind, zeigt `php -r 'print_r(PDO::getAvailableDrivers());'`
(mit dem PHP des Webservers). Die früheren Selbsttests `Demo/Ping` und `Mssql/Ping` gibt es seit
Core 1.4 nicht mehr.

## Benachrichtigungen

Eine Aufgabe kann melden, ohne zu wissen, wer es bekommt:

```php
public array $meldungsarten = ['import-leer' => 'Nächtlicher Import ohne Ergebnis'];

$this->benachrichtige('import-leer', 'Import leer', 'Heute Nacht kam nichts an.');
```

Die Ziele (Teams-Webhook, Mail) pflegt man unter „Benachrichtigungen" in der
Oberfläche. Aufgelöst werden sie beim **Anlegen** der Meldung, zugestellt wird
**dumm** – dadurch kennt der Versand weder Meldungsarten noch Empfänger und kann
nicht zur `if`-Wüste wachsen. Gibt es für eine Meldungsart keine Route, verschwindet
die Meldung nicht, sondern bleibt als `ohne_ziel` sichtbar: Sonst vergisst man die
Route und merkt monatelang nicht, dass niemand informiert wird.

### Eigene Zustellwege

Neben Mail und Teams kann ein Modul einen eigenen Weg mitbringen (z. B. einen Chat-Bot).
Er erscheint im Routen-Formular als weiterer Typ; das Ziel wählt man wie bei Mail
(alle Admins, ein Administrator, feste Adresse) und bekommt es als Mailadresse:

```php
public function boot(): void
{
    parent::boot();
    if (class_exists(\App\Ekkon\Services\Zustellwege::class)) {
        app(\App\Ekkon\Services\Zustellwege::class)->registriere('bot', 'Bot (Chat)',
            fn (\App\Ekkon\Models\Notification $n): ?string => MeinBot::sende($n->ziel, $n->titel, $n->html ?? $n->text));
    }
}
```

Die Funktion liefert `null` = zugestellt, sonst den Fehlertext (Ausnahmen werden zum
Fehlertext). Ist das Modul aus, scheitern offene Meldungen dieses Typs mit „Unbekannter Typ"
und bleiben sichtbar liegen.

## Lizenz

MIT.
