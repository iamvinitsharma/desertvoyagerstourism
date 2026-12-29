<x-filament-panels::page>
    @php($s = $this->status())
    <div wire:poll.20s>
        <x-filament::section>
            <x-slot name="heading">
                @if ($s['pending']) Publishing in progress… @else Website is up to date @endif
            </x-slot>
            <x-slot name="description">
                Saving a tour, ticket, price, photo, page, banner, review or setting publishes the website automatically within about 5–15 minutes. Use <strong>Publish website now</strong> only if something did not update.
                Booking requests, coupons and everything else inside the admin work instantly and don't need publishing.
            </x-slot>

            <dl class="grid gap-4 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-gray-500">Last published</dt>
                    <dd class="text-base font-semibold">{{ $s['published'] ? $s['published']->timezone('Asia/Dubai')->format('D d M Y, H:i') . ' (' . $s['published']->diffForHumans() . ')' : 'Not yet from this button' }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500">Last publish request</dt>
                    <dd class="text-base font-semibold">{{ $s['requested'] ? $s['requested']->timezone('Asia/Dubai')->format('D d M Y, H:i') . ($s['by'] ? ' by ' . $s['by'] : '') : '—' }}</dd>
                </div>
            </dl>

            @if ($s['pending'])
                <p class="mt-4 rounded-lg bg-info-50 p-3 text-sm text-info-700 dark:bg-info-500/10 dark:text-info-300">
                    The website is being rebuilt. This normally takes 5–15 minutes; this page refreshes by itself.
                    If it still says “in progress” after 30 minutes, contact your web developer.
                </p>
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>
