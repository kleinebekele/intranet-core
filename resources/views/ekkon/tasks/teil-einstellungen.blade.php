{{-- Fenster „Einstellungen" der Ekkon-Übersicht (per AJAX geladen). Ersetzt den oberen Teil der früheren Detailseite. --}}
@php
    $paused = $state && ! $state->enabled;
@endphp
<div class="space-y-4 text-sm">
    @unless ($modulAktiv)
        <div class="rounded-lg border border-amber-400 bg-amber-100 text-amber-900 px-4 py-3">
            <p class="font-semibold">Das Modul „{{ $modulName }}" ist deaktiviert.</p>
            <p class="mt-1">Diese Aufgabe läuft deshalb gar nicht – weder nach Zeitplan noch über „Jetzt ausführen".
                Eingeschaltet wird das Modul unter Verwaltung → Module.</p>
        </div>
    @endunless

    @if ($paused)
        <div class="rounded-lg border border-amber-400 bg-amber-100 text-amber-900 px-4 py-3">
            <p class="font-semibold">⏸ Diese Aufgabe ist pausiert.</p>
            <p class="mt-1">Der Zeitplan wird nicht ausgeführt. „Jetzt ausführen" startet sie trotzdem jederzeit von Hand.</p>
        </div>
    @endif

    <dl class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="sm:col-span-3">
            <dt class="text-gray-500">Beschreibung</dt>
            <dd class="font-medium text-gray-800">{{ $task->description ?: '–' }}</dd>
        </div>
        <div>
            <dt class="text-gray-500">Zeitplan</dt>
            <dd class="font-medium text-gray-800">
                <span class="font-mono">{{ $task->schedule() }}</span>
                @if ($state?->next_run_at)
                    <span class="block text-xs text-gray-500 mt-0.5">steuert sich selbst (setInterval)</span>
                @endif
            </dd>
        </div>
        <div>
            <dt class="text-gray-500">Nächster Lauf</dt>
            <dd class="font-medium text-gray-800">
                @if ($paused)
                    <span class="text-xs font-semibold text-amber-900 bg-amber-200 border border-amber-400 rounded px-2 py-0.5">pausiert</span>
                @elseif ($state?->next_run_at?->isFuture())
                    {{ $state->next_run_at->format('d.m.Y H:i') }}
                @else
                    {{ \Illuminate\Support\Carbon::instance($task->nextRunDate())->format('d.m.Y H:i') }}
                @endif
            </dd>
        </div>
        <div>
            <dt class="text-gray-500">Geplante Läufe</dt>
            <dd>
                <form method="POST" action="{{ route('module.ekkon.task.toggle', explode('/', $task->key(), 2)) }}">
                    @csrf
                    <button type="submit"
                            class="rounded-md border px-3 py-1 text-sm font-semibold
                                   {{ $paused ? 'border-amber-500 bg-amber-200 text-amber-900 hover:bg-amber-300' : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50' }}">
                        {{ $paused ? '▶ aktivieren' : '⏸ pausieren' }}
                    </button>
                </form>
            </dd>
        </div>
    </dl>

    @if ($task->einstellungen)
        <div class="border-t border-gray-200 pt-4">
            <h4 class="font-semibold text-gray-700 mb-1">Einstellungen</h4>
            <p class="text-sm text-gray-500 mb-4">
                Gilt nur für diesen Task und wirkt sofort — auch für die geplanten Läufe.
            </p>

            {{-- Zweispaltig erst ab 2xl: Bei 1280 px ist diese Karte
                 nur ~580 px breit, zwei Spalten wären dort 258 px
                 schmal und die Hilfetexte zerfaserten. --}}
            <form method="POST" action="{{ route('module.ekkon.task.einstellungen', explode('/', $task->key(), 2)) }}"
                  class="space-y-4">
                @csrf

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    @foreach ($task->einstellungen as $schluessel => $feld)
                        {{-- Bewusst die Langform: Die Kurzform mit runden Klammern
                             findet bei verschachtelten Klammern das Ende des
                             Ausdrucks nicht und lässt den Rest der Datei als rohen
                             Text stehen. (Auch hier nicht ausschreiben – Blade wertet
                             Direktiven sogar innerhalb von Kommentaren aus.) --}}
                        @php
                            $wert = $einstellungen[$schluessel] ?? ($feld['standard'] ?? null);
                        @endphp
                        {{-- typ "view": eigene Bedienung des Tasks, kommt unter das Formular --}}
                        @continue(($feld['typ'] ?? 'text') === 'view')

                        <div>
                            @if (($feld['typ'] ?? 'text') === 'ja_nein')
                                <label class="inline-flex items-start gap-2 text-sm text-gray-700">
                                    <input type="checkbox" name="einstellungen[{{ $schluessel }}]" value="1"
                                           @checked($wert)
                                           class="mt-0.5 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                                    <span>
                                        <span class="font-medium">{{ $feld['label'] ?? $schluessel }}</span>
                                        @if (! empty($feld['hilfe']))
                                            <span class="block text-gray-500">{{ $feld['hilfe'] }}</span>
                                        @endif
                                    </span>
                                </label>
                            @elseif (($feld['typ'] ?? 'text') === 'auswahl')
                                <label class="block text-sm font-medium text-gray-700">{{ $feld['label'] ?? $schluessel }}</label>
                                <select name="einstellungen[{{ $schluessel }}]"
                                        class="mt-1 block w-64 max-w-full rounded-lg border-gray-300 text-sm">
                                    @foreach (($feld['optionen'] ?? []) as $optWert => $optLabel)
                                        <option value="{{ $optWert }}" @selected((string) $wert === (string) $optWert)>{{ $optLabel }}</option>
                                    @endforeach
                                </select>
                                @if (! empty($feld['hilfe']))
                                    <p class="mt-1 text-sm text-gray-500">{{ $feld['hilfe'] }}</p>
                                @endif
                            @else
                                <label class="block text-sm font-medium text-gray-700">{{ $feld['label'] ?? $schluessel }}</label>
                                <input type="{{ ($feld['typ'] ?? 'text') === 'zahl' ? 'number' : 'text' }}"
                                       name="einstellungen[{{ $schluessel }}]" value="{{ $wert }}"
                                       class="mt-1 block w-64 max-w-full rounded-lg border-gray-300 text-sm">
                                @if (! empty($feld['hilfe']))
                                    <p class="mt-1 text-sm text-gray-500">{{ $feld['hilfe'] }}</p>
                                @endif
                            @endif
                        </div>
                    @endforeach
                </div>

                <button type="submit"
                        class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">
                    Einstellungen speichern
                </button>
            </form>

            {{-- Einstellungen vom typ "view": der Task bringt seine eigene
                 Bedienung mit (eigene Formulare/Routen im Fachmodul) und
                 bekommt den gespeicherten Rohwert. --}}
            @foreach ($task->einstellungen as $schluessel => $feld)
                @if (($feld['typ'] ?? 'text') === 'view' && ! empty($feld['view']))
                    <div class="mt-6 border-t border-gray-200 pt-4">
                        @include($feld['view'], [
                            'task' => $task,
                            'schluessel' => $schluessel,
                            'feld' => $feld,
                            'wert' => $einstellungen[$schluessel] ?? ($feld['standard'] ?? ''),
                            'einstellungen' => $einstellungen,
                        ])
                    </div>
                @endif
            @endforeach
        </div>
    @else
        <p class="border-t border-gray-200 pt-4 text-gray-500">Diese Aufgabe hat keine Einstellungen.</p>
    @endif
</div>
