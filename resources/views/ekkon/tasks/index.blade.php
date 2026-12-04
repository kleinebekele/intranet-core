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
        // Warnung = mindestens ein Fehler in den letzten 10 Läufen (quer zu den Zuständen oben).
        $zaehler['warnung'] = count(array_intersect_key($warnungen, $zustaende));

        $oeffnenBeimStart = null;
        if ($oeffnen) {
            $teile = explode('/', $oeffnen['key'], 2);
            $oeffnenBeimStart = $oeffnen + ['url' => $oeffnen['ansicht'] === 'logs'
                ? route('module.ekkon.task.logs', $teile)
                : route('module.ekkon.task.einstellungen.teil', $teile)];
        }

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
            'warnung' => 'bg-orange-500',
        ];
        $punktTitel = [
            'ok' => 'letzter Lauf erfolgreich',
            'fehler' => 'letzter Lauf mit Fehler',
            'pausiert' => 'pausiert – geplante Läufe ruhen',
            'nie' => 'noch nie gelaufen',
        ];
    @endphp

    <style>
        /* Laufender Task: das Männchen rennt. */
        @keyframes ekkon-renn {
            0%, 100% { transform: translateX(-2px) rotate(-8deg); }
            50% { transform: translateX(2px) rotate(8deg); }
        }
        .ekkon-renn { color: var(--color-emerald-500, #10b981) !important; display: inline-block; animation: ekkon-renn .45s ease-in-out infinite; }
        .ekkon-laeuft-zeile { background-color: rgb(16 185 129 / .10); }
    </style>
    <script>
        // Übersicht live: alle 5 s ein leichter Puls (höchste Lauf-ID + laufende Tasks).
        // Ändert sich etwas, holt die Seite sich selbst neu und tauscht Zähler + Tabelle aus.
        // Filter, Suche und auf-/zugeklappte Module bleiben dabei erhalten.
        window.ekkonAufgaben = (stand, laufend, pulsUrl, oeffnenBeimStart) => ({
            suche: '',
            filter: (() => { try { return localStorage.getItem('ekkon-tasks-filter') || 'alle'; } catch (e) { return 'alle'; } })(),
            stand,
            laufend,
            jetzt: Math.floor(Date.now() / 1000),
            lauf: null,
            init() {
                this.$watch('filter', f => { try { localStorage.setItem('ekkon-tasks-filter', f); } catch (e) {} });
                // ?task=…&ansicht=… (alte Detailseite, Rückkehr nach dem Speichern): Fenster gleich öffnen.
                if (oeffnenBeimStart) {
                    this.$nextTick(() => this.oeffnen(oeffnenBeimStart.ansicht, oeffnenBeimStart.key, oeffnenBeimStart.url));
                    history.replaceState(null, '', location.pathname);
                }
                setInterval(() => { this.jetzt = Math.floor(Date.now() / 1000); }, 1000);
                const puls = async () => {
                    if (! document.hidden) {
                        try {
                            const r = await fetch(pulsUrl, { headers: { 'Accept': 'application/json' } });
                            if (r.ok) {
                                const p = await r.json();
                                const vorher = Object.keys(this.laufend).sort().join('|');
                                this.laufend = p.laufend;
                                if (p.stand !== this.stand || vorher !== Object.keys(p.laufend).sort().join('|')) {
                                    this.stand = p.stand;
                                    await this.neuLaden();
                                }
                            }
                        } catch (e) { /* nächster Versuch */ }
                    }
                    setTimeout(puls, 5000);
                };
                setTimeout(puls, 5000);
            },
            async neuLaden() {
                const r = await fetch(window.location.pathname, { headers: { 'Accept': 'text/html' } });
                if (! r.ok) return;
                const neu = new DOMParser().parseFromString(await r.text(), 'text/html');
                // FLIP: Lage jeder Zeile vor dem Tausch merken, nach dem Tausch vom alten
                // Platz aus an den neuen gleiten lassen – so sieht man, wer nach oben rückt.
                const vorher = new Map(), letzterVorher = new Map();
                document.querySelectorAll('#ekkon-module [data-zeile]').forEach(tr => {
                    letzterVorher.set(tr.dataset.zeile, tr.dataset.letzter);
                    if (tr.offsetParent !== null) vorher.set(tr.dataset.zeile, tr.getBoundingClientRect().top);
                });
                for (const id of ['ekkon-zaehler', 'ekkon-module']) {
                    const alt = document.getElementById(id), frisch = neu.getElementById(id);
                    if (alt && frisch) alt.replaceWith(frisch);
                }
                await this.$nextTick();
                requestAnimationFrame(() => {
                    document.querySelectorAll('#ekkon-module [data-zeile]').forEach(tr => {
                        // Seit der letzten Aktualisierung gelaufen? Kurz grün aufblinken – auch Läufe,
                        // die schneller fertig waren, als der 5-s-Puls sie als „läuft" sehen konnte.
                        if (tr.offsetParent !== null && letzterVorher.has(tr.dataset.zeile)
                            && letzterVorher.get(tr.dataset.zeile) !== tr.dataset.letzter) {
                            tr.animate([
                                { backgroundColor: 'rgb(16 185 129 / .35)' },
                                { backgroundColor: 'transparent' },
                            ], { duration: 1600, easing: 'ease-out' });
                        }
                        const alt = vorher.get(tr.dataset.zeile);
                        if (alt === undefined || tr.offsetParent === null) return;
                        const versatz = alt - tr.getBoundingClientRect().top;
                        if (Math.abs(versatz) < 1) return;
                        tr.animate([
                            { transform: `translateY(${versatz}px)`, backgroundColor: 'rgb(99 102 241 / .18)' },
                            { transform: 'translateY(0)', backgroundColor: 'transparent' },
                        ], { duration: 700, easing: 'cubic-bezier(.2, .8, .2, 1)' });
                    });
                });
            },
            // Fenster „Einstellungen" / „Logs": Inhalt kommt per AJAX vom Server.
            fenster: null,
            async oeffnen(typ, key, url) {
                this.lauf = null;
                this.fenster = { typ, key, url, laden: true };
                await this.fensterLaden(url);
            },
            async fensterLaden(url) {
                const box = this.$refs.fensterInhalt;
                this.fenster.laden = true;
                try {
                    const r = await fetch(url, { headers: { 'Accept': 'text/html', 'X-Requested-With': 'XMLHttpRequest' } });
                    box.innerHTML = r.ok ? await r.text() : '<p class="text-red-700">Laden fehlgeschlagen (HTTP ' + r.status + ').</p>';
                    // Skripte eingebetteter Fachmodul-Ansichten (Einstellungen vom typ "view") ausführen.
                    box.querySelectorAll('script').forEach(alt => {
                        const neu = document.createElement('script');
                        [...alt.attributes].forEach(a => neu.setAttribute(a.name, a.value));
                        neu.textContent = alt.textContent;
                        alt.replaceWith(neu);
                    });
                    box.scrollTop = 0;
                } catch (e) {
                    box.innerHTML = '<p class="text-red-700">Laden fehlgeschlagen.</p>';
                }
                this.fenster.laden = false;
            },
            // Blättern und „alle Läufe zeigen" in den Logs laden im Fenster nach.
            fensterKlick(e) {
                const a = e.target.closest('a[href]');
                if (! a || this.fenster?.typ !== 'logs' || ! a.closest('[data-im-fenster]')) return;
                if (! new URL(a.href, location.href).pathname.endsWith('/logs')) return;
                e.preventDefault();
                this.fensterLaden(a.href);
            },
            passt(key, zustand, warnung) {
                if (this.filter === 'warnung') { if (! warnung) return false; }
                else if (this.filter !== 'alle' && zustand !== this.filter) return false;
                const s = this.suche.trim().toLowerCase();
                return s === '' || key.toLowerCase().includes(s);
            },
            laeuftSeit(key) {
                return this.laufend[key] ? Math.max(0, this.jetzt - this.laufend[key]) : null;
            },
            // „Jetzt ausführen": Lauf starten und im Modal verfolgen.
            async starten(form, key) {
                this.lauf = { key, status: 'startet', sekunden: 0, ergebnis: null, logs: null, fehler: null };
                try {
                    const r = await fetch(form.action, {
                        method: 'POST',
                        body: new FormData(form),
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    });
                    if (! r.ok) throw new Error('HTTP ' + r.status);
                    const j = await r.json();
                    this.lauf.logs = j.logs;
                    this.verfolgen(j.stand, key, 0);
                } catch (e) {
                    this.lauf.status = 'fehler';
                    this.lauf.fehler = 'Start fehlgeschlagen: ' + e.message;
                }
            },
            async verfolgen(url, key, versuch) {
                if (! this.lauf || this.lauf.key !== key) return; // Modal geschlossen oder anderer Lauf
                try {
                    const s = await (await fetch(url, { headers: { 'Accept': 'application/json' } })).json();
                    if (s.id !== null) {
                        this.lauf.status = s.status;
                        this.lauf.sekunden = s.sekunden;
                    } else if (versuch > 20) {
                        this.lauf.status = 'fehler';
                        this.lauf.fehler = 'Nach 30 s ist kein Lauf aufgetaucht.';
                        return;
                    }
                    if (s.fertig) {
                        this.lauf.ergebnis = s.ergebnis;
                        return;
                    }
                } catch (e) { /* nächster Versuch */ }
                setTimeout(() => this.verfolgen(url, key, versuch + 1), 1500);
            },
            json(wert) {
                return JSON.stringify(wert, null, 2);
            },
        });
    </script>

    <div class="py-6"
         x-data="ekkonAufgaben(@js($stand), @js((object) $laufend), @js(route('module.ekkon.puls')), @js($oeffnenBeimStart))"
         @keydown.escape.window="lauf = null; fenster = null">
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
                <div id="ekkon-zaehler" class="flex flex-wrap items-center gap-x-4 gap-y-2">
                @foreach (['alle' => 'Alle', 'fehler' => 'Fehler', 'warnung' => 'Warnungen', 'pausiert' => 'Pausiert', 'ok' => 'OK', 'nie' => 'Nie gelaufen'] as $f => $label)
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
                </div>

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
            <div id="ekkon-module" class="columns-1 2xl:columns-2 gap-4">
            @forelse ($module as $modul)
                @php
                    // Zeilen der Karte, sortiert nach dem nächsten Lauf (der nächste ganz oben).
                    // Pausierte haben keinen nächsten Lauf und stehen am Ende. Die Kategorie
                    // braucht keine Zwischenüberschrift mehr: die Gruppe steht vor jedem Namen.
                    $zeilen = [];
                    foreach ($modul['kategorien'] as $tasks) {
                        foreach ($tasks as $k => $t) {
                            $st = $states->get($k);
                            if ($zustaende[$k] === 'pausiert') {
                                $naechsterAm = null;
                            } elseif ($st?->next_run_at?->isFuture()) {
                                $naechsterAm = $st->next_run_at;
                            } else {
                                $naechsterAm = \Illuminate\Support\Carbon::instance($t->nextRunDate());
                            }
                            $zeilen[] = ['key' => $k, 'task' => $t, 'naechsterAm' => $naechsterAm];
                        }
                    }
                    // Ein laufender Task ist „jetzt" dran und steht deshalb ganz oben (der am längsten laufende zuerst).
                    $rang = fn ($z) => [
                        ! isset($laufend[$z['key']]),
                        $laufend[$z['key']] ?? 0,
                        $z['naechsterAm'] === null,
                        $z['naechsterAm']?->getTimestamp() ?? 0,
                        $z['key'],
                    ];
                    usort($zeilen, fn ($a, $b) => $rang($a) <=> $rang($b));
                    $modulKeys = array_map(fn ($zeile) => [$zeile['key'], $zustaende[$zeile['key']], ($warnungen[$zeile['key']] ?? 0) > 0], $zeilen);
                    $modulZaehler = array_count_values(array_column($modulKeys, 1));
                    $speicherKey = 'ekkon-modul-'.($modul['key'] ?? 'ohne');
                @endphp
                {{-- Ein deaktiviertes Modul steht eingeklappt am Ende: seine Tasks laufen nicht,
                     und das soll man am Kopf sehen, nicht an jeder Zeile einzeln. --}}
                <section class="mb-4 break-inside-avoid bg-white shadow-sm sm:rounded-lg {{ $modul['aktiv'] ? '' : 'border border-amber-300' }}"
                         x-data="{ offen: (() => { try { const v = localStorage.getItem('{{ $speicherKey }}'); return v === null ? {{ $modul['aktiv'] ? 'true' : 'false' }} : v === '1'; } catch (e) { return {{ $modul['aktiv'] ? 'true' : 'false' }}; } })() }"
                         x-init="$watch('offen', o => { try { localStorage.setItem('{{ $speicherKey }}', o ? '1' : '0'); } catch (e) {} })"
                         x-show="{{ \Illuminate\Support\Js::from($modulKeys) }}.some(t => passt(t[0], t[1], t[2]))">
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
                                    <th class="py-1 pr-2 font-normal">Task</th>
                                    <th class="py-1 pr-2 font-normal text-right whitespace-nowrap">letzter</th>
                                    <th class="py-1 pr-2 font-normal text-right whitespace-nowrap" title="sortiert: der nächste Lauf steht oben">nächster ↓</th>
                                    <th class="py-1 pr-2 font-normal text-right whitespace-nowrap" title="Anzahl Läufe (mit der Maus: belegter Platz)">Läufe</th>
                                    <th class="py-1 pr-2 font-normal text-right whitespace-nowrap" title="durchschnittliche Dauer (min/max)">⌀-Dauer</th>
                                    <th class="py-1 px-1 font-normal text-center" title="Warnungen: Fehler in den letzten 10 Läufen"><i class='bx bx-error'></i></th>
                                    <th class="py-1 px-1 font-normal text-center" title="Einstellungen"><i class='bx bx-cog'></i></th>
                                    <th class="py-1 px-1 font-normal text-center" title="Logs"><i class='bx bx-list-ul'></i></th>
                                    <th class="w-16"></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($zeilen as $zeile)
                                    @php
                                        $key = $zeile['key'];
                                        $task = $zeile['task'];
                                        [$group, $name] = explode('/', $key, 2);
                                        $stat = $stats[$key] ?? null;
                                        $z = $zustaende[$key];
                                        $paused = $z === 'pausiert';
                                        $naechster = $zeile['naechsterAm'] ? $zeit($zeile['naechsterAm']) : '–';
                                        $fehler10 = $warnungen[$key] ?? 0;
                                        $urlEinst = route('module.ekkon.task.einstellungen.teil', [$group, $name]);
                                        $urlLogs = route('module.ekkon.task.logs', [$group, $name]);
                                    @endphp
                                    <tr data-zeile="{{ $key }}" data-letzter="{{ ($lastRuns[$key] ?? null)?->id }}" x-show="passt(@js($key), @js($z), @js($fehler10 > 0))" :class="laufend[@js($key)] && 'ekkon-laeuft-zeile'"
                                        class="group border-t border-gray-100 hover:bg-gray-50
                                               @if ($z === 'fehler') bg-red-50 @elseif ($paused) text-gray-400 @endif">
                                        <td class="pl-4 pr-1 py-1">
                                            <span class="inline-block h-2.5 w-2.5 rounded-full {{ $punkt[$z] }}" title="{{ $punktTitel[$z] }}"></span>
                                        </td>
                                        <td class="py-1 pr-2 [overflow-wrap:anywhere]">
                                            <a href="{{ route('module.ekkon.task.show', [$group, $name]) }}"
                                               @click.prevent="oeffnen('logs', @js($key), @js($urlLogs))"
                                               class="hover:underline {{ $paused ? '' : 'text-indigo-700' }}"
                                               @if ($task->description) title="{{ $task->description }}" @endif>
                                                <span class="opacity-60">{{ $group }}/</span><span class="font-medium">{{ $name }}</span>
                                            </a>
                                            {{-- Pausiert schlägt Fehler – der alte Fehler bleibt aber erkennbar. --}}
                                            @if ($paused && ($lastRuns[$key] ?? null)?->status === 'error')
                                                <span class="ml-1 text-xs font-semibold text-red-600" title="letzter Lauf mit Fehler">Fehler</span>
                                            @endif
                                        </td>
                                        <td class="py-1 pr-2 text-right whitespace-nowrap tabular-nums {{ $z === 'fehler' ? 'text-red-700 font-semibold' : '' }}"
                                            title="{{ $stat?->last_run ? \Illuminate\Support\Carbon::parse($stat->last_run)->format('d.m.Y H:i:s') : '' }}">
                                            <span x-show="laufend[@js($key)]" class="font-semibold" style="color: var(--color-emerald-600, #059669)"
                                                  x-text="'läuft ' + laeuftSeit(@js($key)) + ' s'"></span>
                                            <span x-show="! laufend[@js($key)]">{{ $zeit($stat?->last_run) }}</span>
                                        </td>
                                        <td class="py-1 pr-2 text-right whitespace-nowrap tabular-nums"
                                            title="{{ $zeile['naechsterAm']?->format('d.m.Y H:i') }}">{{ $naechster }}</td>
                                        <td class="py-1 pr-2 text-right whitespace-nowrap tabular-nums">
                                            @if (($stat?->runs ?? 0) > 0)
                                                <span title="belegen {{ \App\Ekkon\Models\TaskRun::bytes($speicher[$key] ?? 0) }} (Ergebnis + Nachrichten + Debug aller Läufe)">{{ number_format($stat->runs, 0, ',', '.') }}</span>
                                            @else
                                                <span class="text-gray-300">–</span>
                                            @endif
                                        </td>
                                        <td class="py-1 pr-2 text-right whitespace-nowrap">
                                            @if ($stat && $stat->avg_ms !== null)
                                                <span class="rounded px-1.5 py-0.5 text-xs font-semibold {{ $task->durationClasses($stat->avg_ms) }}"
                                                      title="min {{ round($stat->min_ms / 1000) }} s · max {{ round($stat->max_ms / 1000) }} s">
                                                    {{ round($stat->avg_ms / 1000) }} s
                                                </span>
                                            @else
                                                <span class="text-gray-300">–</span>
                                            @endif
                                        </td>
                                        <td class="py-0.5 px-1 text-center">
                                            @if ($fehler10 > 0)
                                                <button type="button" @click="oeffnen('logs', @js($key), @js($urlLogs))"
                                                        title="{{ $fehler10 }} von den letzten 10 Läufen mit Fehler – Logs öffnen"
                                                        class="inline-flex items-center gap-0.5 rounded px-1 text-base leading-6 hover:bg-gray-200 {{ $fehler10 >= 5 ? 'text-red-600' : 'text-amber-500' }}">
                                                    <i class='bx bx-error'></i><span class="text-xs font-semibold">{{ $fehler10 }}</span>
                                                </button>
                                            @endif
                                        </td>
                                        <td class="py-0.5 px-1 text-center">
                                            <button type="button" @click="oeffnen('einstellungen', @js($key), @js($urlEinst))"
                                                    title="{{ $task->einstellungen ? 'Einstellungen' : 'Einstellungen (Zeitplan, Beschreibung – nichts einzustellen)' }}"
                                                    class="rounded px-1 text-base leading-6 hover:bg-gray-200 group-hover:text-gray-700 {{ $task->einstellungen ? 'text-gray-500' : 'text-gray-300' }}">
                                                <i class='bx bx-cog'></i>
                                            </button>
                                        </td>
                                        <td class="py-0.5 px-1 text-center">
                                            <button type="button" @click="oeffnen('logs', @js($key), @js($urlLogs))" title="Logs"
                                                    class="rounded px-1 text-base leading-6 text-gray-500 hover:bg-gray-200 group-hover:text-gray-700">
                                                <i class='bx bx-list-ul'></i>
                                            </button>
                                        </td>
                                        <td class="py-0.5 pr-3">
                                            <div class="flex justify-end gap-1">
                                                <form method="POST" action="{{ route('module.ekkon.task.run', [$group, $name]) }}"
                                                      @submit.prevent="starten($el, @js($key))">
                                                    @csrf
                                                    <button type="submit" :title="laufend[@js($key)] ? 'läuft gerade – ein zweiter Start wird übersprungen' : 'jetzt ausführen'"
                                                            class="rounded px-1.5 text-base leading-6 text-gray-400 group-hover:text-indigo-600 hover:bg-indigo-600 hover:!text-white">
                                                        <i class='bx bx-run' :class="laufend[@js($key)] && 'ekkon-renn'"></i>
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

        {{-- Fenster „Einstellungen" / „Logs" (ersetzt die frühere Detailseite). Bewusst x-show statt
             x-if: der Inhalt kommt per innerHTML in x-ref, das muss es dauerhaft geben. --}}
        <div x-show="fenster" x-cloak class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-gray-900/60 p-4 sm:p-10"
             @click.self="fenster = null">
            <div class="w-full rounded-lg bg-white shadow-xl" :class="fenster?.typ === 'logs' ? 'max-w-6xl' : 'max-w-3xl'">
                <div class="flex items-center gap-3 border-b border-gray-100 px-5 py-3">
                    <i class='bx text-2xl text-gray-500' :class="fenster?.typ === 'logs' ? 'bx-list-ul' : 'bx-cog'"></i>
                    <h3 class="font-semibold text-gray-800">
                        <span x-text="fenster?.key"></span>
                        <span class="font-normal text-gray-400" x-text="fenster?.typ === 'logs' ? '· Logs' : '· Einstellungen'"></span>
                    </h3>
                    <i x-show="fenster?.laden" class='bx bx-loader-alt bx-spin text-xl text-gray-400'></i>
                    <div class="ml-auto flex items-center gap-1">
                        <button type="button" x-show="fenster?.typ === 'logs'" title="Einstellungen"
                                @click="oeffnen('einstellungen', fenster.key, fenster.url.replace(/\/logs(\?.*)?$/, '/einstellungen'))"
                                class="rounded p-1 text-xl text-gray-400 hover:bg-gray-100 hover:text-gray-700"><i class='bx bx-cog'></i></button>
                        <button type="button" x-show="fenster?.typ === 'einstellungen'" title="Logs"
                                @click="oeffnen('logs', fenster.key, fenster.url.replace(/\/einstellungen$/, '/logs'))"
                                class="rounded p-1 text-xl text-gray-400 hover:bg-gray-100 hover:text-gray-700"><i class='bx bx-list-ul'></i></button>
                        <button type="button" class="rounded p-1 text-xl text-gray-400 hover:bg-gray-100 hover:text-gray-700" @click="fenster = null" title="schließen">
                            <i class='bx bx-x'></i>
                        </button>
                    </div>
                </div>
                <div x-ref="fensterInhalt" @click="fensterKlick($event)" class="max-h-[75vh] overflow-y-auto px-5 py-4"
                     :class="fenster?.laden && 'opacity-50'"></div>
            </div>
        </div>

        {{-- Manueller Lauf: Verlauf und Ergebnis, ohne die Übersicht zu verlassen --}}
        <div x-show="lauf" x-cloak class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-gray-900/60 p-4 sm:p-10"
             @click.self="lauf = null">
            <template x-if="lauf">
                <div class="w-full max-w-3xl rounded-lg bg-white shadow-xl">
                    <div class="flex items-center gap-3 border-b border-gray-100 px-5 py-3">
                        <i class='bx bx-run text-2xl' :class="lauf.ergebnis || lauf.fehler ? 'text-gray-400' : 'ekkon-renn'"></i>
                        <h3 class="font-semibold text-gray-800" x-text="lauf.key"></h3>
                        <span class="rounded px-2 py-0.5 text-xs font-semibold"
                              :class="{
                                  'bg-green-100 text-green-800': lauf.status === 'ok',
                                  'bg-red-100 text-red-800': ['error', 'fehler', 'abgebrochen'].includes(lauf.status),
                                  'bg-amber-100 text-amber-900': lauf.status === 'skipped',
                                  'bg-indigo-100 text-indigo-800': ['startet', 'running'].includes(lauf.status),
                              }"
                              x-text="({ startet: 'startet …', running: 'läuft', ok: 'ok', error: 'Fehler', skipped: 'übersprungen', abgebrochen: 'abgebrochen', fehler: 'Fehler' })[lauf.status] ?? lauf.status"></span>
                        <span class="text-sm text-gray-500 tabular-nums"
                              x-text="lauf.ergebnis ? lauf.ergebnis.dauer + ' s' : (lauf.sekunden ? lauf.sekunden + ' s' : '')"></span>
                        <button type="button" class="ml-auto rounded p-1 text-xl text-gray-400 hover:bg-gray-100 hover:text-gray-700" @click="lauf = null" title="schließen">
                            <i class='bx bx-x'></i>
                        </button>
                    </div>

                    <div class="space-y-3 px-5 py-4 text-sm">
                        <p x-show="lauf.fehler" class="text-red-700" x-text="lauf.fehler"></p>
                        <p x-show="! lauf.ergebnis && ! lauf.fehler" class="text-gray-500">
                            Der Lauf arbeitet im Hintergrund. Das Fenster darf auch geschlossen werden – der Lauf geht weiter.
                        </p>

                        <template x-if="lauf.ergebnis">
                            <div class="space-y-3">
                                <ul x-show="lauf.ergebnis.messages.length" class="space-y-1 text-gray-800">
                                    <template x-for="m in lauf.ergebnis.messages">
                                        <li x-text="m"></li>
                                    </template>
                                </ul>
                                <details open>
                                    <summary class="cursor-pointer font-medium text-indigo-700">Ergebnis (JSON)</summary>
                                    <pre class="mt-1 max-h-96 overflow-auto rounded bg-gray-50 p-3 text-xs" x-text="json(lauf.ergebnis.output)"></pre>
                                </details>
                                <details x-show="lauf.ergebnis.debug">
                                    <summary class="cursor-pointer font-medium text-indigo-700">Debug</summary>
                                    <pre class="mt-1 max-h-96 overflow-auto rounded bg-gray-900 p-3 text-xs text-green-200" x-text="json(lauf.ergebnis.debug)"></pre>
                                </details>
                            </div>
                        </template>
                    </div>

                    <div class="flex justify-end gap-2 border-t border-gray-100 px-5 py-3">
                        <button type="button" x-show="lauf.logs" @click="oeffnen('logs', lauf.key, lauf.logs)"
                                class="rounded-md border border-gray-300 px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-50">
                            <i class='bx bx-list-ul align-middle'></i> Logs
                        </button>
                        <button type="button" class="rounded-md bg-indigo-600 px-3 py-1.5 text-sm font-semibold text-white hover:bg-indigo-500" @click="lauf = null">Schließen</button>
                    </div>
                </div>
            </template>
        </div>
    </div>
</x-app-layout>
