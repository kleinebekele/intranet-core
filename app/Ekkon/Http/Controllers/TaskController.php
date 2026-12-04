<?php

namespace App\Ekkon\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use App\Ekkon\Models\TaskRun;
use App\Ekkon\Models\TaskSetting;
use App\Ekkon\Models\TaskState;
use App\Ekkon\Support\TaskRegistry;
use App\Ekkon\Support\TaskRunner;
use App\Ekkon\Tasks\EkkonTask;
use App\Modules\Support\ModuleRegistry;
use App\Support\SchedulerTakt;

class TaskController extends Controller
{
    public function __construct(
        private readonly TaskRegistry $registry,
    ) {
    }

    /** Übersicht: alle Tasks als Zeilen, gruppiert nach Modul und Kategorie. */
    public function index(Request $request): View
    {
        $stats = TaskRun::query()
            ->select('task_key')
            ->selectRaw('count(*) as runs')
            ->selectRaw('avg(duration_ms) as avg_ms')
            ->selectRaw('min(duration_ms) as min_ms')
            ->selectRaw('max(duration_ms) as max_ms')
            ->selectRaw('max(started_at) as last_run')
            ->whereNotIn('status', ['running', 'skipped'])
            ->groupBy('task_key')
            ->get()
            ->keyBy('task_key');

        // Belegter Platz je Task: Länge der drei Datenspalten über ALLE Zeilen
        // (auch übersprungene) – Näherung der Nutzdaten, ohne Zeilen-Overhead
        // und Indizes. So sieht man, welcher Task die Historie vollschreibt.
        $laenge = fn (string $spalte): string => "coalesce(length({$spalte}), 0)";

        $speicher = TaskRun::query()
            ->select('task_key')
            ->selectRaw('sum('.$laenge('output').' + '.$laenge('messages').' + '.$laenge('debug').') as bytes')
            ->groupBy('task_key')
            ->pluck('bytes', 'task_key');

        // Letzter abgeschlossener Lauf je Task (für Fehler-Markierung).
        $lastRuns = TaskRun::query()
            ->whereIn('id', TaskRun::query()
                ->select(DB::raw('max(id)'))
                ->whereNotIn('status', ['running', 'skipped'])
                ->groupBy('task_key'))
            ->get()
            ->keyBy('task_key');

        $states = TaskState::query()->get()->keyBy('task_key');

        return view('ekkon::tasks.index', [
            // Immer nach Modul gruppiert, darunter nach Kategorie.
            'module' => array_map(
                fn (array $gruppe) => ['kategorien' => $this->pausierteAnsEnde($gruppe['kategorien'], $states)] + $gruppe,
                $this->registry->byModule(),
            ),
            'stats' => $stats,
            'speicher' => $speicher,
            'lastRuns' => $lastRuns,
            'states' => $states,
            // Doppelt vergebene Task-Keys: die verworfenen Tasks laufen NICHT.
            // Das muss man sehen – sonst fehlt lautlos ein Task.
            'kollisionen' => $this->registry->kollisionen(),
            ...$this->cronTakt(),
            ...$this->pulsDaten(),
            'warnungen' => $this->fehlerInLetztenLaeufen(),
            // ?task=…&ansicht=einstellungen|logs öffnet gleich das Fenster (Ziel der alten Detailseite).
            'oeffnen' => $request->filled('task') && $this->registry->find((string) $request->query('task'))
                ? ['key' => (string) $request->query('task'), 'ansicht' => $request->query('ansicht') === 'logs' ? 'logs' : 'einstellungen']
                : null,
        ]);
    }

    /**
     * Fehler unter den letzten 10 abgeschlossenen Läufen je Task (Warnspalte der Übersicht).
     * Der letzte Lauf allein (rote Zeile) verschweigt einen Task, der immer wieder mal scheitert.
     *
     * @return array<string, int> Task-Key => Anzahl Fehler (nur Tasks mit mindestens einem)
     */
    private function fehlerInLetztenLaeufen(): array
    {
        $letzte = TaskRun::query()
            ->select('task_key', 'status')
            ->selectRaw('row_number() over (partition by task_key order by id desc) as nr')
            ->whereNotIn('status', ['running', 'skipped']);

        return DB::query()->fromSub($letzte, 'l')
            ->where('nr', '<=', 10)
            ->where('status', 'error')
            ->groupBy('task_key')
            ->selectRaw('task_key, count(*) as fehler')
            ->pluck('fehler', 'task_key')
            ->map(fn ($n) => (int) $n)
            ->all();
    }

    /**
     * Leichte Abfrage für die Live-Aktualisierung der Übersicht (alle paar Sekunden):
     * höchste Lauf-ID + gerade laufende Tasks. Ändert sich eines davon, lädt die Seite
     * ihre Tabelle neu – die teuren Statistiken laufen also nur, wenn wirklich etwas
     * passiert ist.
     */
    public function puls(): JsonResponse
    {
        return response()->json($this->pulsDaten());
    }

    /** @return array{stand: int, laufend: array<string, int>} Task-Key => Startzeit (Unix-Sekunden) */
    private function pulsDaten(): array
    {
        $laufend = [];
        // Ältere 'running'-Zeilen sind verwaiste Prozesse (TaskRunner räumt sie beim nächsten Lauf ab).
        // Dazu alles, was in den letzten 8 s gestartet ist, auch wenn es schon fertig ist: Die
        // meisten Läufe dauern unter einer Sekunde, der 5-s-Puls sähe sie sonst nie (Emanuel: „es
        // sollte einfach angezeigt werden, dass alle laufen").
        foreach (TaskRun::query()
            ->where(fn ($q) => $q
                ->where(fn ($l) => $l->where('status', 'running')->where('started_at', '>=', now()->subHours(6)))
                ->orWhere(fn ($f) => $f->where('status', '<>', 'skipped')->where('started_at', '>=', now()->subSeconds(8))))
            ->get(['task_key', 'started_at']) as $run) {
            $laufend[$run->task_key] = max($laufend[$run->task_key] ?? 0, $run->started_at->getTimestamp());
        }

        return [
            'stand' => (int) TaskRun::query()->max('id'),
            'laufend' => $laufend,
        ];
    }

    /**
     * Wie gleichmäßig Cron den Scheduler startet (Kasten „Cron-Takt", Ziel des
     * Glocken-Hinweises). Ohne Tabelle (Migration noch nicht gelaufen) kein Kasten.
     *
     * @return array{takt: array<string, mixed>|null, taktStarts: Collection<int, object>}
     */
    private function cronTakt(): array
    {
        try {
            return [
                'takt' => SchedulerTakt::auswertung(),
                'taktStarts' => DB::table('scheduler_takt')->orderByDesc('minute')->limit(15)->get(),
            ];
        } catch (\Throwable) {
            return ['takt' => null, 'taktStarts' => collect()];
        }
    }

    /**
     * Pausierte Tasks innerhalb ihrer Kategorie ans Ende stellen.
     *
     * Ein pausierter Task läuft nicht – zwischen den aktiven stehend sieht er
     * aber aus wie einer, der gerade nur nichts zu tun hatte. Unten gesammelt
     * (und farblich abgesetzt, s. View) ist auf einen Blick klar, was arbeitet
     * und was ruht.
     *
     * Innerhalb beider Blöcke bleibt die alphabetische Reihenfolge der Registry
     * erhalten.
     *
     * @param  array<string, array<string, \App\Ekkon\Tasks\EkkonTask>>  $categories
     * @param  Collection<string, TaskState>  $states
     * @return array<string, array<string, \App\Ekkon\Tasks\EkkonTask>>
     */
    private function pausierteAnsEnde(array $categories, Collection $states): array
    {
        foreach ($categories as $category => $tasks) {
            $aktiv = [];
            $pausiert = [];

            foreach ($tasks as $key => $task) {
                $state = $states->get($key);

                if ($state && ! $state->enabled) {
                    $pausiert[$key] = $task;
                } else {
                    $aktiv[$key] = $task;
                }
            }

            $categories[$category] = $aktiv + $pausiert;
        }

        return $categories;
    }

    /**
     * Die frühere Detailseite: Einstellungen und Logs öffnen sich seit Core 1.4 als Fenster
     * auf der Übersicht. Die Adresse bleibt, weil Fachmodule darauf verlinken bzw. nach dem
     * Speichern eigener Einstellungen hierher zurückleiten – sie öffnet die Übersicht mit
     * dem passenden Fenster. reflash(): eine Meldung des Fachmoduls überlebt die Umleitung.
     */
    public function show(string $group, string $name, Request $request): RedirectResponse
    {
        $task = $this->findOrAbort($group, $name);
        $request->session()->reflash();

        $ansicht = $request->has('lauf') || $request->has('alle') || ! $task->einstellungen ? 'logs' : 'einstellungen';

        return redirect()->route('module.ekkon.index', ['task' => $task->key(), 'ansicht' => $ansicht]);
    }

    /** Fenster „Einstellungen": Stammdaten, Pause-Hinweis und die Einstellungsmaske des Tasks. */
    public function teilEinstellungen(string $group, string $name): View
    {
        $task = $this->findOrAbort($group, $name);
        $modul = $this->registry->modulFuer($task->key());

        return view('ekkon::tasks.teil-einstellungen', [
            'task' => $task,
            'modulAktiv' => $this->registry->modulAktiv($task->key()),
            'modulName' => $modul ? (app(ModuleRegistry::class)->manifest($modul)?->name ?? $modul) : null,
            'state' => TaskState::firstWhere('task_key', $task->key()),
            // Nur die abweichenden Werte; für alles andere gilt der Standard
            // aus der Deklaration (die View fällt selbst darauf zurück).
            'einstellungen' => $this->gespeicherteEinstellungen($task),
        ]);
    }

    /** Fenster „Logs": Lauf-Historie, seitenweise; Blättern lädt im Fenster nach. */
    public function teilLogs(string $group, string $name, Request $request): View
    {
        $task = $this->findOrAbort($group, $name);

        // Ein Minuten-Task erzeugt in 14 Tagen 20.000 Läufe, von denen die
        // allermeisten nichts zu sagen haben. Wer die Historie öffnet, will
        // wissen, WAS passiert ist – deshalb standardmäßig nur Läufe mit
        // Nachricht (und alles, was nicht glatt lief). Clientseitig ausblenden
        // hilft nicht: dann wäre Seite 1 von 206 einfach leer.
        $alle = $request->boolean('alle');

        $runs = TaskRun::query()
            ->where('task_key', $task->key())
            ->when(! $alle, fn ($q) => $q->where(fn ($f) => $f
                ->where(fn ($m) => $m->whereNotNull('messages')->where('messages', '<>', '[]'))
                ->orWhere('status', '<>', 'ok')))
            ->latest('id')
            ->paginate(100)
            ->withQueryString();

        $gesamt = TaskRun::query()->where('task_key', $task->key())->count();

        return view('ekkon::tasks.teil-logs', [
            'task' => $task,
            'runs' => $runs,
            'alle' => $alle,
            'stille' => max(0, $gesamt - $runs->total()),
        ]);
    }

    /**
     * "Jetzt ausführen": Der Lauf startet NACH der Antwort im selben PHP-Prozess
     * (afterResponse). Synchron lief ein langer Task (Kira/Tickets mit KI) am Proxy
     * in ein 504 (Emanuel 2026-11-28). Die Detailseite fragt per AJAX nach (stand())
     * und lädt neu, sobald der Lauf fertig ist.
     */
    public function run(Request $request, string $group, string $name): RedirectResponse|JsonResponse
    {
        $task = $this->findOrAbort($group, $name);
        $key = $task->key();
        $seit = now()->startOfSecond();

        dispatch(function () use ($key): void {
            ignore_user_abort(true);
            @set_time_limit(0);
            $task = app(TaskRegistry::class)->find($key);
            if ($task !== null) {
                app(TaskRunner::class)->run($task, 'manual');
            }
        })->afterResponse();

        // Übersicht: Lauf im Modal verfolgen statt zur Detailseite zu springen.
        if ($request->expectsJson()) {
            return response()->json([
                'stand' => route('module.ekkon.task.stand', ['group' => $group, 'name' => $name, 'seit' => $seit->toIso8601String()]),
                'logs' => route('module.ekkon.task.logs', ['group' => $group, 'name' => $name]),
            ]);
        }

        return redirect()->route('module.ekkon.index', ['task' => $key, 'ansicht' => 'logs']);
    }

    /** AJAX für die Detailseite: jüngster Lauf seit ?seit= (fertig = Status nicht mehr 'running'). */
    public function stand(Request $request, string $group, string $name): JsonResponse
    {
        $task = $this->findOrAbort($group, $name);
        $seit = rescue(fn () => Carbon::parse((string) $request->query('seit')), now()->subMinutes(5), false);

        $run = TaskRun::query()
            ->where('task_key', $task->key())
            ->where('started_at', '>=', $seit)
            ->latest('id')
            ->first();

        // Länger 'running' als die Sperre gilt: Prozess gestorben – nicht endlos warten.
        $verwaist = $run?->status === 'running' && $run->started_at->lt(now()->subSeconds($task->lockSeconds()));

        $fertig = $run !== null && ($run->status !== 'running' || $verwaist);

        return response()->json([
            'id' => $run?->id,
            'status' => $verwaist ? 'abgebrochen' : $run?->status,
            'fertig' => $fertig,
            'sekunden' => $run ? (int) $run->started_at->diffInSeconds($fertig && $run->finished_at ? $run->finished_at : now()) : null,
            // Ergebnis gleich mitliefern: das Modal der Übersicht zeigt es ohne weiteren Aufruf.
            'ergebnis' => $fertig ? [
                'dauer' => TaskRun::seconds($run->duration_ms),
                'messages' => $run->messages ?? [],
                'output' => $run->output,
                'debug' => $run->debug,
            ] : null,
        ]);
    }

    /** Pause-Schalter: geplante Läufe an/aus (manuell bleibt immer möglich). */
    public function toggle(string $group, string $name): RedirectResponse
    {
        $task = $this->findOrAbort($group, $name);

        // ⚠️ Keine Zeile = aktiv. firstOrCreate() ohne 'enabled' liefert nach dem
        // Anlegen ein Modell OHNE das Feld (der DB-Standard wird nicht zurückgelesen):
        // `! null` = true → der erste Klick „pausierte" auf enabled=true, erst der
        // zweite wirkte (Emanuel 2026-09-27). Deshalb den Ist-Zustand ausdrücklich bestimmen.
        $state = TaskState::firstOrNew(['task_key' => $task->key()]);
        $aktiv = $state->exists ? (bool) $state->enabled : true;
        $state->enabled = ! $aktiv;
        $state->save();

        return redirect()->back(fallback: route('module.ekkon.index'));
    }

    /**
     * Die im Backend gepflegten Einstellungen eines Tasks speichern.
     *
     * Gespeichert wird nur, was vom Standard abweicht: Stellt jemand den
     * Standardwert wieder her, verschwindet die Zeile. Dadurch wirkt ein
     * später im Code geänderter Standard auch für bestehende Instanzen.
     */
    public function einstellungen(Request $request, string $group, string $name): RedirectResponse
    {
        $task = $this->findOrAbort($group, $name);

        foreach ($task->einstellungen as $schluessel => $deklaration) {
            if (($deklaration['typ'] ?? 'text') === 'view') {
                continue;   // pflegt das Fachmodul über eigene Routen, nicht dieses Formular
            }
            $wert = match ($deklaration['typ'] ?? 'text') {
                // Ein nicht gesetztes Häkchen schickt der Browser gar nicht mit.
                'ja_nein' => $request->boolean("einstellungen.{$schluessel}") ? '1' : '0',
                default => (string) $request->input("einstellungen.{$schluessel}", ''),
            };

            $standard = $deklaration['standard'] ?? null;
            $istStandard = match ($deklaration['typ'] ?? 'text') {
                'ja_nein' => ($wert === '1') === (bool) $standard,
                'zahl' => (int) $wert === (int) $standard,
                default => $wert === (string) $standard,
            };

            if ($istStandard) {
                TaskSetting::where('task_key', $task->key())->where('schluessel', $schluessel)->delete();

                continue;
            }

            // Query-Builder statt Eloquent-updateOrCreate: ekkon_task_settings hat
            // einen zusammengesetzten Schlüssel (task_key, schluessel) und keine
            // id-Spalte. Eloquent würde beim UPDATE auf „where id = …" ausweichen
            // und scheitern; updateOrInsert nimmt die Attribute als WHERE.
            \Illuminate\Support\Facades\DB::table('ekkon_task_settings')->updateOrInsert(
                ['task_key' => $task->key(), 'schluessel' => $schluessel],
                ['wert' => $wert, 'created_at' => now(), 'updated_at' => now()],
            );
        }

        return redirect()
            ->route('module.ekkon.index', ['task' => $task->key(), 'ansicht' => 'einstellungen'])
            ->with('status', 'Einstellungen gespeichert.');
    }

    /**
     * Gespeicherte Werte in den Typ der Deklaration gewandelt, damit die Maske
     * ein Häkchen als Häkchen zeigt und nicht als "1".
     *
     * @return array<string, mixed>
     */
    private function gespeicherteEinstellungen(EkkonTask $task): array
    {
        $roh = TaskSetting::fuer($task->key());
        $werte = [];

        foreach ($task->einstellungen as $schluessel => $deklaration) {
            if (! array_key_exists($schluessel, $roh)) {
                continue;
            }

            $werte[$schluessel] = match ($deklaration['typ'] ?? 'text') {
                'ja_nein' => $roh[$schluessel] === '1',
                'zahl' => (int) $roh[$schluessel],
                default => (string) $roh[$schluessel],
            };
        }

        return $werte;
    }

    private function findOrAbort(string $group, string $name): EkkonTask
    {
        return $this->registry->find("{$group}/{$name}") ?? abort(404);
    }
}
