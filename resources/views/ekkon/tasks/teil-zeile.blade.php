{{-- Eine Task-Zeile der Ekkon-Übersicht – gemeinsam für die gruppierte Ansicht (je Modul) und die
     ungruppierte Liste ($mitModul = Modulname als eigene Spalte). Erwartet $zeile und die Variablen
     der Übersicht ($stats, $zustaende, $warnungen, $lastRuns, $speicher, $zeit, $punkt, $punktTitel). --}}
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
    {{-- ⌀-Dauer vorn (Emanuel 09.12.) --}}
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
    <td class="py-1 pr-2 whitespace-nowrap">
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
    {{-- Aktionen direkt hinter dem Namen (Emanuel 09.12.: „bei sehr breitem Fenster sieht man sonst nicht, welcher Wert wohin gehört“) --}}
    <td class="py-0.5 pr-4 whitespace-nowrap">
        <div class="flex items-center gap-0.5">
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
            <button type="button" @click="oeffnen('einstellungen', @js($key), @js($urlEinst))"
                    title="{{ $task->einstellungen ? 'Einstellungen' : 'Einstellungen (Zeitplan, Beschreibung – nichts einzustellen)' }}"
                    class="rounded px-1 text-base leading-6 hover:bg-gray-200 group-hover:text-gray-700 {{ $task->einstellungen ? 'text-gray-500' : 'text-gray-300' }}">
                <i class='bx bx-cog'></i>
            </button>
            <button type="button" @click="oeffnen('logs', @js($key), @js($urlLogs))" title="Logs"
                    class="rounded px-1 text-base leading-6 text-gray-500 hover:bg-gray-200 group-hover:text-gray-700">
                <i class='bx bx-list-ul'></i>
            </button>
            @if ($fehler10 > 0)
                <button type="button" @click="oeffnen('logs', @js($key), @js($urlLogs))"
                        title="{{ $fehler10 }} von den letzten 10 Läufen mit Fehler – Logs öffnen"
                        class="inline-flex items-center gap-0.5 rounded px-1 text-base leading-6 hover:bg-gray-200 {{ $fehler10 >= 5 ? 'text-red-600' : 'text-amber-500' }}">
                    <i class='bx bx-error'></i><span class="text-xs font-semibold">{{ $fehler10 }}</span>
                </button>
            @endif
        </div>
    </td>
    @isset($mitModul)
        <td class="py-1 pr-2 whitespace-nowrap text-gray-500">{{ $mitModul }}</td>
    @endisset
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
</tr>
