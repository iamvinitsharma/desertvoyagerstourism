<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">Saved backups</x-slot>
        <x-slot name="description">Each backup holds the database (tours, tickets, bookings, settings) and, if chosen, uploaded photos. Download a copy now and then and keep it somewhere safe. Hostinger also keeps automatic daily backups in hPanel.</x-slot>

        @php($backups = $this->getBackups())
        @if (empty($backups))
            <p class="text-sm text-gray-500">No backups yet. Use “Create backup now”.</p>
        @else
            <div class="divide-y divide-gray-200 dark:divide-white/10">
                @foreach ($backups as $b)
                    <div class="flex flex-wrap items-center gap-3 py-3">
                        <div class="min-w-0 flex-1">
                            <p class="font-medium">{{ \Illuminate\Support\Carbon::createFromTimestamp($b['created'])->timezone(config('app.timezone'))->format('D d M Y, H:i') }}</p>
                            <p class="text-xs text-gray-500">{{ $b['name'] }} · {{ number_format($b['size'] / 1048576, 1) }} MB</p>
                        </div>
                        <x-filament::button size="sm" color="gray" icon="heroicon-o-arrow-down-tray" wire:click="download('{{ $b['name'] }}')">Download</x-filament::button>
                        {{ ($this->restoreAction)(['name' => $b['name']]) }}
                        {{ ($this->deleteAction)(['name' => $b['name']]) }}
                    </div>
                @endforeach
            </div>
        @endif
    </x-filament::section>
    <x-filament-actions::modals />
</x-filament-panels::page>
