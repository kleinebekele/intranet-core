{{-- Fenster „Logs" der Ekkon-Übersicht (per AJAX geladen). Links mit data-im-fenster laden im Fenster nach. --}}
<div data-im-fenster>
    <div class="flex flex-wrap items-center justify-between gap-2 p-4 sm:px-6">
        <h3 class="font-semibold text-gray-700">
            Lauf-Historie
            @unless ($alle)
                <span class="font-normal text-gray-400 text-sm">· nur Läufe mit Nachricht</span>
            @endunless
        </h3>

        {{-- Stille Läufe sind der Normalfall, nicht die Nachricht. Wer
             sie doch sehen will, klickt hier. --}}
        @if ($alle)
            <a href="{{ route('module.ekkon.task.logs', explode('/', $task->key(), 2)) }}"
               class="text-sm rounded-md border border-gray-300 bg-white px-3 py-1.5 font-medium text-gray-700 hover:bg-gray-50">
                nur Läufe mit Nachricht
            </a>
        @elseif ($stille > 0)
            <a href="{{ route('module.ekkon.task.logs', [...explode('/', $task->key(), 2), 'alle' => 1]) }}"
               class="text-sm rounded-md border border-gray-300 bg-white px-3 py-1.5 font-medium text-gray-700 hover:bg-gray-50">
                alle Läufe zeigen ({{ number_format($stille, 0, ',', '.') }} stille)
            </a>
        @endif
    </div>
    @if ($runs->hasPages())
        <div class="px-4 sm:px-6 pb-3 border-b border-gray-100">{{ $runs->links() }}</div>
    @endif
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-left text-gray-500 uppercase text-xs tracking-wide">
                <tr>
                    <th class="px-4 sm:px-6 py-2">#</th>
                    <th class="px-4 py-2">Zeit</th>
                    <th class="px-4 py-2 text-right">Dauer (s)</th>
                    <th class="px-4 py-2 w-full">Nachricht</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-white">
                @forelse ($runs as $run)
                    <tr class="{{ $run->status === 'error' ? 'bg-red-100 text-red-900' : $task->durationClasses($run->status === 'skipped' ? null : $run->duration_ms) }} align-top">
                        <td class="px-4 sm:px-6 py-2 whitespace-nowrap font-mono text-xs">{{ $run->id }}</td>
                        <td class="px-4 py-2 whitespace-nowrap">
                            {{ $run->started_at->format('d.m.Y H:i:s') }}
                            @if ($run->trigger === 'manual')
                                <span class="text-xs opacity-70">(manuell)</span>
                            @endif
                        </td>
                        @php
                            // 'running' länger als die Sperre: Prozess vermutlich gestorben (wird beim nächsten Start abgeschlossen).
                            $laeuft = $run->status === 'running' && $run->started_at->gte(now()->subSeconds($task->lockSeconds()));
                        @endphp
                        <td class="px-4 py-2 whitespace-nowrap text-right font-mono"
                            @if ($laeuft) data-laeuft-seit="{{ $run->started_at->getTimestamp() }}" @endif>
                            @if ($laeuft)
                                {{ (int) $run->started_at->diffInSeconds(now()) }}
                            @else
                                {{ \App\Ekkon\Models\TaskRun::seconds($run->status === 'skipped' ? null : $run->duration_ms) }}
                            @endif
                        </td>
                        @php
                            // Lange Nachrichten kleiner setzen – aber nur diese Spalte
                            // und erst ab ~150 Zeichen.
                            $msgText = $run->status === 'error'
                                ? (string) ($run->output['error'] ?? '')
                                : ($run->messages ? implode(' ', $run->messages) : (string) ($run->output['skipped'] ?? ''));
                        @endphp
                        <td class="px-4 py-2"@if (mb_strlen($msgText) > 150) style="font-size:.7rem;line-height:1.05rem"@endif>
                            @if ($run->status === 'running')
                                @if ($laeuft)
                                    <span class="inline-flex items-center gap-2">
                                        <svg class="animate-spin h-4 w-4 text-indigo-600" viewBox="0 0 24 24" fill="none">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                                        </svg>
                                        läuft … (Nachricht und Ergebnis kommen am Ende des Laufs)
                                    </span>
                                @else
                                    <span class="opacity-70">läuft seit {{ $run->started_at->format('H:i') }} ohne Abschluss – vermutlich abgebrochen; wird beim nächsten Start als Fehler eingetragen.</span>
                                @endif
                            @elseif ($run->status === 'error')
                                <span class="font-semibold">Fehler:</span> {{ $run->output['error'] ?? 'unbekannt' }}
                            @elseif ($run->messages)
                                {!! implode('<br>', array_map('e', $run->messages)) !!}
                            @elseif ($run->status === 'skipped')
                                <span class="opacity-70">{{ $run->output['skipped'] ?? 'übersprungen' }}</span>
                            @else
                                <span class="opacity-60">–</span>
                            @endif

                            @if ($run->output && $run->status !== 'error')
                                <details class="mt-1">
                                    <summary class="cursor-pointer text-xs opacity-70 hover:opacity-100">Details{{ $run->debug ? ' + Debug' : '' }}</summary>
                                    <pre class="text-xs bg-white/70 rounded p-2 mt-1 overflow-x-auto">{{ json_encode($run->output, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                                    @if ($run->debug)
                                        <pre class="text-xs bg-gray-900 text-green-200 rounded p-2 mt-1 overflow-x-auto max-h-96 overflow-y-auto">{{ json_encode($run->debug, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                                    @endif
                                </details>
                            @elseif ($run->debug)
                                <details class="mt-1">
                                    <summary class="cursor-pointer text-xs opacity-70 hover:opacity-100">Debug</summary>
                                    <pre class="text-xs bg-gray-900 text-green-200 rounded p-2 mt-1 overflow-x-auto max-h-96 overflow-y-auto">{{ json_encode($run->debug, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                                </details>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 sm:px-6 py-4 text-gray-500">Noch keine Läufe.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-4 sm:px-6">{{ $runs->links() }}</div>
</div>
