{{--
    Eine Zeile im Modul-Menü.

    $item       – der ModuleMenuItem
    $activeItem – der gerade aktive Punkt (oder null)

    Trägt der Punkt Laufzeit-Unterpunkte (MenuItem::$unterpunkte, z. B. alle
    Projekte), stehen sie aufklappbar darunter. Offen, wenn einer davon aktiv
    ist; sonst merkt sich der Browser den Zustand je Punkt.
--}}
@php
    $unterpunkte = $item->unterpunkte ?? [];
    $unterAktiv = collect($unterpunkte)->contains('aktiv', true);
    $hervorgehoben = $item->is($activeItem) && ! $unterAktiv;
@endphp
<div @if ($unterpunkte)
         x-data="{ offen: @js($unterAktiv) || localStorage.getItem('menu-offen-{{ $item->id }}') === '1' }"
         x-init="$watch('offen', v => localStorage.setItem('menu-offen-{{ $item->id }}', v ? '1' : '0'))"
     @endif>
    <div class="flex items-center">
        <a href="{{ $item->url() ?? '#' }}"
           @class([
               'flex flex-1 min-w-0 items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition',
               'bg-indigo-50 text-indigo-700' => $hervorgehoben,
               'text-gray-600 hover:bg-gray-100 hover:text-gray-900' => ! $hervorgehoben,
           ])>
            @if ($item->icon)
                <x-module-icon :name="$item->icon" @class([
                    'text-lg',
                    'text-indigo-600' => $item->is($activeItem),
                    'text-gray-400' => ! $item->is($activeItem),
                ]) />
            @else
                <span @class([
                    'h-1.5 w-1.5 rounded-full',
                    'bg-indigo-600' => $item->is($activeItem),
                    'bg-gray-300' => ! $item->is($activeItem),
                ])></span>
            @endif
            <span class="truncate">{{ $item->label }}</span>
        </a>
        @if ($unterpunkte)
            <button type="button" x-on:click="offen = ! offen"
                    class="ml-1 shrink-0 rounded-md p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-700"
                    x-bind:aria-expanded="offen ? 'true' : 'false'"
                    x-bind:title="offen ? 'Zuklappen' : 'Aufklappen'">
                <i class='bx bx-chevron-down text-lg leading-none transition-transform'
                   x-bind:class="offen && 'rotate-180'"></i>
            </button>
        @endif
    </div>

    @if ($unterpunkte)
        <div x-show="offen" x-cloak class="mt-1 space-y-0.5 border-l border-gray-200 pl-3 ml-5">
            @foreach ($unterpunkte as $punkt)
                <a href="{{ $punkt['url'] }}" title="{{ $punkt['label'] }}"
                   @class([
                       'flex items-center gap-2 rounded-lg px-2 py-1.5 text-sm transition',
                       'bg-indigo-50 font-medium text-indigo-700' => $punkt['aktiv'],
                       'text-gray-600 hover:bg-gray-100 hover:text-gray-900' => ! $punkt['aktiv'],
                   ])>
                    <span class="h-2 w-2 shrink-0 rounded-full {{ $punkt['punkt'] ?? 'bg-gray-300' }}"></span>
                    <span class="truncate">{{ $punkt['label'] }}</span>
                </a>
            @endforeach
        </div>
    @endif
</div>
