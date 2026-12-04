<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Ekkon · Aufgaben</h2>
    </x-slot>

    @php
        // Zustand je Task einmal ausrechnen: Zeilen, Zähler und Filter lesen dasselbe.
        // Pausiert schlägt Fehler: Ein ruhender Task läuft nicht, der alte Fehler ist
        // damit Vergangenheit. Rot gehört dem, der WIRKLICH gerade scheitert.
        $zustaende = [];
        foreach ($module as $modul) {
            foreach ($modul['kategorien'] as $tasks) {
                foreach ($tasks as $key => $task) {
                    $state = $states->get($key);
                    $last = $lastRuns[$key] ?? null;
                    $zustaende[$key] = match (true) {
                        $state && ! $state->enabled => 'pausiert',
                        $last && $last->status === 'error' => 'fehler',
                        $last === null => 'nie',
                        default => 'ok',
                    };
                }
            }
        }
        $zaehler = array_count_values($zustaende) + ['ok' => 0, 'fehler' => 0, 'pausiert' => 0, 'nie' => 0];

        // Kurze Zeitangabe: heute nur Uhrzeit, sonst Tag + Uhrzeit.
        $zeit = function ($wert): string {
            if (! $wert) {
                return '–';
            }
            $t = \Illuminate\Support\Carbon::parse($wert);

            return match (true) {
                $t->isToday() => $t->format('H:i'),
                $t->isYesterday() => 'gestern '.$t->format('H:i'),
                $t->isTomorrow() => 'morgen '.$t->format('H:i'),
                default => $t->format('d.m. H:i'),
            };
        };

        $punkt = [
            'ok' => 'bg-green-500',
            'fehler' => 'bg-red-500',
            'pausiert' => 'bg-amber-400',
            'nie' => 'bg-gray-300',
        ];
        $punktTitel = [
            'ok' => 'letzter Lauf erfolgreich',
            'fehler' => 'letzter Lauf mit Fehler',
            'pausiert' => 'pausiert – geplante Läufe ruhen',
            'nie' => 'noch nie gelaufen',
        ];
    @endphp

    <div class="py-6"
         x-data="{
            suche: '',
            filter: (() => { try { return localStorage.getItem('ekkon-tasks-filter') || 'alle'; } catch (e) { return 'alle'; } })(),
            passt(key, zustand) {
                if (this.filter !== 'alle' && zustand !== this.filter) return false;
                const s = this.suche.trim().toLowerCase();
                return s === '' || key.toLowerCase().includes(s);
            },
         }"
         x-init="$watch('filter', f => { try { localStorage.setItem('ekkon-tasks-filter', f); } catch (e) {} })">
        <div class="w-full mx-auto sm:px-6 lg:px-8 space-y-4">
            @unless (config('ekkon.tasks_enabled'))
                <div class="rounded-lg bg-yellow-100 text-yellow-800 px-4 py-3 text-sm font-medium">
                    ⚠ Ekkon-Tasks sind auf dieser Umgebung <b>deaktiviert</b> (EKKON_TASKS_ENABLED).
                    Weder Scheduler noch „jetzt ausführen" starten hier echte Läufe.
                </div>
            @endunless

            @if (! empty($kollisionen))
                <div class="rounded-lg bg-red-100 text-red-900 px-4 py-3 text-sm">
                    <p class="font-semibold">⚠ Doppelt vergebene Task-Keys – diese Tasks laufen NICHT:</p>
                    <ul class="mt-2 space-y-1">
                        @foreach ($kollisionen as $k)
                            <li>
                                <span class="font-mono font-semibold">{{ $k['key'] }}</span> —
                                verworfen: <span class="font-mono">{{ $k['verworfen'] }}</span>
                                (aus <span class="font-mono">{{ $k['paket'] }}</span>),
                                behalten: <span class="font-mono">{{ $k['behalten'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <p class="mt-2">
                        Ein Task-Key darf nur einmal existieren – er ist zugleich Lauf-Historie,
                        Sperre und Pause-Schalter. Konvention: Jede Gruppe gehört genau einem Paket.
                    </p>
                </div>
            @endif

            {{-- Cron-Takt: startet Cron den Scheduler jede Minute genau einmal? Doppelstarts
                 weist der Core ab (SchedulerTakt), ausgefallene Minuten holt nur ekkon:nachholen nach.
                 In Ordnung = eine Zeile in der Leiste unten; nur ein Problem bekommt den großen Kasten. --}}
            @php
                $taktProblem = $takt !== null && $takt['letzter'] !== null && ($takt['steht'] || $takt['unregelmaessig']);
                $taktOk = $takt !== null && $takt['letzter'] !== null && ! $taktProblem;
            @endphp
            @if ($taktProblem)
                <section id="cron-takt" class="shadow-sm sm:rounded-lg px-4 py-3 text-sm {{ $takt['steht'] ? 'bg-red-100 text-red-900' : 'bg-yellow-100 text-yellow-800' }}">
                    <p class="font-semibold">
                        @if ($takt['steht'])
                            ⚠ Cron startet den Scheduler nicht mehr – letzter Start vor {{ $takt['still_minuten'] }} Min.
                        @else
                            ⚠ Cron läuft unregelmäßig
                        @endif
                    </p>
                    <p class="mt-1">
                        Letzte Stunde: {{ $takt['starts'] }} von {{ $takt['erwartet'] }} Minuten gestartet
                        · {{ $takt['fehlend'] }} ausgefallen
                        · {{ $takt['doppelt'] }} Doppelstart(s) abgewiesen
                        @if ($takt['sekunde_max'] !== null)
                            · späteste Startsekunde :{{ str_pad((string) $takt['sekunde_max'], 2, '0', STR_PAD_LEFT) }}
                        @endif
                    </p>
                    <p class="mt-1 text-xs">
                        Wandert die Startsekunde von Minute zu Minute nach hinten, hinkt der Cron-Dienst und holt Minuten nach
                        (RAV 21.10.2026: Abhilfe <span class="font-mono">systemctl restart cron</span>).
                    </p>
                    <p class="mt-2 flex flex-wrap gap-x-3 gap-y-1 font-mono text-xs opacity-80">
                        @foreach ($taktStarts as $start)
                            <span>{{ substr($start->minute, 11) }}:{{ str_pad((string) $start->sekunde, 2, '0', STR_PAD_LEFT) }}@if ($start->doppelt > 0)<b class="text-red-700"> ×{{ $start->doppelt + 1 }}</b>@endif</span>
                        @endforeach
                    </p>
                </section>
            @endif

            {{-- Leiste: Lage auf einen Blick + Filter --}}
            <section class="bg-white shadow-sm sm:rounded-lg px-4 py-3 flex flex-wrap items-center gap-x-4 gap-y-2 text-sm">
                @foreach (['alle' => 'Alle', 'fehler' => 'Fehler', 'pausiert' => 'Pausiert', 'ok' => 'OK', 'nie' => 'Nie gelaufen'] as $f => $label)
                    @php
                        $anzahlF = $f === 'alle' ? count($zustaende) : $zaehler[$f];
                    @endphp
                    @if ($f === 'alle' || $anzahlF > 0)
                        <button type="button" @click="filter = (filter === '{{ $f }}' ? 'alle' : '{{ $f }}')"
                                class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1"
                                :class="filter === '{{ $f }}' ? 'border-indigo-500 bg-indigo-50 text-indigo-700 font-semibold' : 'border-gray-200 text-gray-600'">
                            @if ($f !== 'alle')
                                <span class="inline-block h-2.5 w-2.5 rounded-full {{ $punkt[$f] }}"></span>
                            @endif
                            {{ $label }}
                            <span class="font-semibold {{ $f === 'fehler' ? 'text-red-600' : '' }}">{{ $anzahlF }}</span>
                        </button>
                    @endif
                @endforeach

                <input type="search" x-model="suche" placeholder="Task suchen …"
                       class="rounded-md border-gray-300 text-sm py-1 w-56">

                @if ($taktOk)
                    <details id="cron-takt" class="ml-auto text-gray-500">
                        <summary class="cursor-pointer select-none list-none inline-flex items-center gap-1.5"
                                 title="Startet Cron den Scheduler jede Minute genau einmal?">
                            <span class="inline-block h-2.5 w-2.5 rounded-full bg-green-500"></span>
                            Cron {{ $takt['starts'] }}/{{ $takt['erwartet'] }}
                            @if ($takt['sekunde_max'] !== null)
                                · :{{ str_pad((string) $takt['sekunde_max'], 2, '0', STR_PAD_LEFT) }}
                            @endif
                        </summary>
                        <p class="mt-2 text-xs">
                            Letzte Stunde: {{ $takt['starts'] }} von {{ $takt['erwartet'] }} Minuten gestartet
                            · {{ $takt['fehlend'] }} ausgefallen · {{ $takt['doppelt'] }} Doppelstart(s) abgewiesen
                        </p>
                        <p class="mt-1 flex flex-wrap gap-x-3 font-mono text-xs opacity-80">
                            @foreach ($taktStarts as $start)
                                <span>{{ substr($start->minute, 11) }}:{{ str_pad((string) $start->sekunde, 2, '0', STR_PAD_LEFT) }}</span>
                            @endforeach
                        </p>
                    </details>
                @endif
            </section>

            {{-- Module nebeneinander, jede Task eine Zeile --}}
            <div class="columns-1 2xl:columns-2 gap-4">
            @forelse ($module as $modul)
                @php
                    $modulKeys = [];
                    foreach ($modul['kategorien'] as $tasks) {
                        foreach (array_keys($tasks) as $k) {
                            $modulKeys[] = [$k, $zustaende[$k]];
                        }
                    }
                    $modulZaehler = array_count_values(array_column($modulKeys, 1));
                    $speicherKey = 'ekkon-modul-'.($modul['key'] ?? 'ohne');
                @endphp
                {{-- Ein deaktiviertes Modul steht eingeklappt am Ende: seine Tasks laufen nicht,
                     und das soll man am Kopf sehen, nicht an jeder Zeile einzeln. --}}
                <section class="mb-4 break-inside-avoid bg-white shadow-sm sm:rounded-lg {{ $modul['aktiv'] ? '' : 'border border-amber-300' }}"
                         x-data="{ offen: (() => { try { const v = localStorage.getItem('{{ $speicherKey }}'); return v === null ? {{ $modul['aktiv'] ? 'true' : 'false' }} : v === '1'; } catch (e) { return {{ $modul['aktiv'] ? 'true' : 'false' }}; } })() }"
                         x-init="$watch('offen', o => { try { localStorage.setItem('{{ $speicherKey }}', o ? '1' : '0'); } catch (e) {} })"
                         x-show="{{ \Illuminate\Support\Js::from($modulKeys) }}.some(t => passt(t[0], t[1]))">
                    <button type="button" @click="offen = ! offen" class="flex w-full items-center gap-2 px-4 py-2.5 text-left">
                        @if ($modul['icon'])
                            <x-module-icon :name="$modul['icon']" class="text-lg text-gray-500" />
                        @endif
                        <h3 class="font-semibold text-gray-800">{{ $modul['name'] }}</h3>
                        <span class="text-sm text-gray-400">{{ count($modulKeys) }}</span>
                        @if (($modulZaehler['fehler'] ?? 0) > 0)
                            <span class="text-xs font-semibold text-red-700 bg-red-100 rounded px-1.5 py-0.5">{{ $modulZaehler['fehler'] }} Fehler</span>
                        @endif
                        @if (($modulZaehler['pausiert'] ?? 0) > 0)
                            <span class="text-xs font-semibold text-amber-900 bg-amber-100 rounded px-1.5 py-0.5">{{ $modulZaehler['pausiert'] }} pausiert</span>
                        @endif
                        @if ($modul['key'] === null)
                            <span class="text-xs font-semibold text-gray-600 bg-gray-100 rounded px-2 py-0.5"
                                  title="Das Paket nennt beim Anmelden seiner Tasks kein Modul (addSource ohne Modul-Key) – die Tasks laufen, lassen sich aber keinem Modul zuordnen.">kein Modul angegeben</span>
                        @elseif (! $modul['aktiv'])
                            <span class="text-xs font-semibold text-amber-900 bg-amber-200 border border-amber-400 rounded px-2 py-0.5">Modul deaktiviert – Tasks laufen nicht</span>
                        @endif
                        <i class='bx ml-auto text-xl text-gray-400' :class="offen ? 'bx-chevron-up' : 'bx-chevron-down'"></i>
                    </button>

                    <div x-show="offen || suche !== '' || filter !== 'alle'" @if (! $modul['aktiv']) x-cloak @endif class="overflow-x-auto border-t border-gray-100">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="text-xs text-gray-400 text-left">
                                    <th class="w-6"></th>
                                    <th class="py-1 pr-3 font-normal">Task</th>
                                    <th class="py-1 pr-3 font-normal text-right whitespace-nowrap">letzter</th>
                                    <th class="py-1 pr-3 font-normal text-right whitespace-nowrap">nächster</th>
                                    <th class="py-1 pr-3 font-normal text-right whitespace-nowrap" title="Anzahl Läufe · belegter Platz der Lauf-Einträge">Läufe</th>
                                    <th class="py-1 pr-3 font-normal text-right whitespace-nowrap" title="durchschnittliche Dauer (min/max)">⌀-Dauer</th>
                                    <th class="w-20"></th>
                                </tr>
                            </thead>
                            @foreach ($modul['kategorien'] as $category => $tasks)
                                <tbody x-show="{{ \Illuminate\Support\Js::from(array_map(fn ($k) => [$k, $zustaende[$k]], array_keys($tasks))) }}.some(t => passt(t[0], t[1]))">
                                    @if (count($modul['kategorien']) > 1)
                                        <tr>
                                            <th colspan="7" class="px-4 pt-3 pb-1 text-left text-xs font-semibold uppercase tracking-wide text-gray-400">
                                                {{ $category }} <span class="font-normal">({{ count($tasks) }})</span>
                                            </th>
                                        </tr>
                                    @endif
                                    @foreach ($tasks as $key => $task)
                                        @php
                                            [$group, $name] = explode('/', $key, 2);
                                            $stat = $stats[$key] ?? null;
                                            $state = $states->get($key);
                                            $z = $zustaende[$key];
                                            $paused = $z === 'pausiert';
                                            if ($paused) {
                                                $naechster = '–';
                                            } elseif ($state?->next_run_at?->isFuture()) {
                                                $naechster = $zeit($state->next_run_at);
                                            } else {
                                                $naechster = $zeit($task->nextRunDate());
                                            }
                                        @endphp
                                        <tr x-show="passt(@js($key), @js($z))"
                                            class="group border-t border-gray-100 hover:bg-gray-50
                                                   @if ($z === 'fehler') bg-red-50 @elseif ($paused) text-gray-400 @endif">
                                            <td class="pl-4 pr-1 py-1">
                                                <span class="inline-block h-2.5 w-2.5 rounded-full {{ $punkt[$z] }}" title="{{ $punktTitel[$z] }}"></span>
                                            </td>
                                            <td class="py-1 pr-3">
                                                <a href="{{ route('module.ekkon.task.show', [$group, $name]) }}"
                                                   class="hover:underline {{ $paused ? '' : 'text-indigo-700' }}"
                                                   @if ($task->description) title="{{ $task->description }}" @endif>
                                                    <span class="opacity-60">{{ $group }}/</span><span class="font-medium">{{ $name }}</span>
                                                </a>
                                                {{-- Pausiert schlägt Fehler – der alte Fehler bleibt aber erkennbar. --}}
                                                @if ($paused && ($lastRuns[$key] ?? null)?->status === 'error')
                                                    <span class="ml-1 text-xs font-semibold text-red-600" title="letzter Lauf mit Fehler">Fehler</span>
                                                @endif
                                            </td>
                                            <td class="py-1 pr-3 text-right whitespace-nowrap tabular-nums {{ $z === 'fehler' ? 'text-red-700 font-semibold' : '' }}"
                                                title="{{ $stat?->last_run ? \Illuminate\Support\Carbon::parse($stat->last_run)->format('d.m.Y H:i:s') : '' }}">
                                                {{ $zeit($stat?->last_run) }}
                                            </td>
                                            <td class="py-1 pr-3 text-right whitespace-nowrap tabular-nums">{{ $naechster }}</td>
                                            <td class="py-1 pr-3 text-right whitespace-nowrap tabular-nums">
                                                @if (($stat?->runs ?? 0) > 0)
                                                    {{ number_format($stat->runs, 0, ',', '.') }}
                                                    <span class="text-xs text-gray-400"
                                                          title="Belegter Platz der Lauf-Einträge (Ergebnis + Nachrichten + Debug) über alle Läufe dieses Tasks">· {{ \App\Ekkon\Models\TaskRun::bytes($speicher[$key] ?? 0) }}</span>
                                                @else
                                                    <span class="text-gray-300">–</span>
                                                @endif
                                            </td>
                                            <td class="py-1 pr-3 text-right whitespace-nowrap">
                                                @if ($stat && $stat->avg_ms !== null)
                                                    <span class="rounded px-1.5 py-0.5 text-xs font-semibold {{ $task->durationClasses($stat->avg_ms) }}"
                                                          title="min {{ round($stat->min_ms / 1000) }} s · max {{ round($stat->max_ms / 1000) }} s">
                                                        {{ round($stat->avg_ms / 1000) }} s
                                                    </span>
                                                @else
                                                    <span class="text-gray-300">–</span>
                                                @endif
                                            </td>
                                            <td class="py-0.5 pr-3">
                                                <div class="flex justify-end gap-1">
                                                    <form method="POST" action="{{ route('module.ekkon.task.run', [$group, $name]) }}">
                                                        @csrf
                                                        <button type="submit" title="jetzt ausführen"
                                                                class="rounded px-1.5 text-base leading-6 text-gray-400 group-hover:text-indigo-600 hover:bg-indigo-600 hover:!text-white">
                                                            <i class='bx bx-run'></i>
                                                        </button>
                                                    </form>
                                                    <form method="POST" action="{{ route('module.ekkon.task.toggle', [$group, $name]) }}">
                                                        @csrf
                                                        <button type="submit" title="{{ $paused ? 'geplante Läufe aktivieren' : 'geplante Läufe pausieren' }}"
                                                                class="rounded px-1.5 text-base leading-6 {{ $paused ? 'text-amber-500' : 'text-gray-400' }} group-hover:text-gray-700 hover:bg-gray-200">
                                                            <i class='bx {{ $paused ? 'bx-play' : 'bx-pause' }}'></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            @endforeach
                        </table>
                    </div>
                </section>
            @empty
                <div class="break-inside-avoid bg-white shadow-sm sm:rounded-lg p-6 text-gray-500">
                    Keine Tasks vorhanden. Neue Tasks entstehen als Klasse unter
                    <code class="text-sm">src/Tasks/&lt;Gruppe&gt;/&lt;Name&gt;.php</code>.
                </div>
            @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
