<x-filament-panels::page>
    <form wire:submit="save" class="grid gap-6">
        {{ $this->form }}
        {{-- Stays visible at the bottom of the screen while scrolling --}}
        <div style="position:sticky;bottom:0;z-index:20;margin-inline:-1rem;padding:.75rem 1rem;border-top:1px solid rgba(0,0,0,.08);background:var(--gray-50,#f9fafb);box-shadow:0 -6px 16px -10px rgba(0,0,0,.25)" class="dark:!bg-gray-950">
            <x-filament::button type="submit" icon="heroicon-o-check" wire:loading.attr="disabled">Save settings</x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
