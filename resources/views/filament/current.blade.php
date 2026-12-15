@if (! $hasVersions)
    <p style="margin:0;font-size:0.875rem;color:#71717a;">No versions yet. Agents save drafts over MCP.</p>
@else
    <div style="display:flex;flex-direction:column;gap:1.5rem;">
        @if ($live)
            <x-filament::section>
                <x-slot name="heading">Live · v{{ $live['number'] }}</x-slot>
                <x-slot name="description">Recipients get this email. Saved {{ $live['saved'] }}@if (filled($live['note'])) · Note: {{ $live['note'] }}@endif</x-slot>
                <div wire:key="live-{{ $live['id'] }}" wire:ignore>
                    @include('filament-mail-builder::filament.preview', ['modes' => $live['modes']])
                </div>
            </x-filament::section>
        @else
            <x-filament::section>
                <x-slot name="heading">Not live</x-slot>
                <x-slot name="description">No version is published, so the app does not send this email.</x-slot>
            </x-filament::section>
        @endif

        @if ($draft)
            <x-filament::section>
                <x-slot name="heading">Latest draft · v{{ $draft['number'] }}</x-slot>
                <x-slot name="description">Not sent to recipients. Saved {{ $draft['saved'] }}@if (filled($draft['note'])) · Note: {{ $draft['note'] }}@endif</x-slot>
                <div wire:key="draft-{{ $draft['id'] }}" wire:ignore>
                    @include('filament-mail-builder::filament.preview', ['modes' => $draft['modes']])
                </div>
            </x-filament::section>
        @endif
    </div>
@endif
