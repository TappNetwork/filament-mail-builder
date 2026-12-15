@if (count($versions) > 0)
    <x-filament::section style="margin-top:1.5rem;" collapsible>
        <x-slot name="heading">Version history</x-slot>
        <x-slot name="description">Open any version to preview it. Agents publish, roll back and delete over MCP.</x-slot>

        <div style="display:flex;flex-direction:column;gap:1rem;">
            <ul style="list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:0.5rem;">
                @foreach ($versions as $item)
                    <li style="display:flex;flex-wrap:wrap;gap:0.5rem 0.75rem;align-items:center;font-size:0.875rem;color:#52525b;">
                        <span style="font-weight:600;color:#18181b;">v{{ $item['number'] }}</span>
                        <x-filament::badge :color="match ($item['status']) { 'Live' => 'success', 'Previous' => 'warning', default => 'gray' }">{{ $item['status'] }}</x-filament::badge>
                        <span>Saved {{ $item['saved'] }}</span>
                        @if (filled($item['note']))
                            <span aria-hidden="true">·</span>
                            <span>Note: {{ $item['note'] }}</span>
                        @endif
                        <span style="margin-left:auto;">
                            @if ($selected && $selected['number'] === $item['number'])
                                <x-filament::button size="xs" color="gray" wire:click="$set('version', null)">Close preview</x-filament::button>
                            @else
                                <x-filament::button size="xs" color="gray" wire:click="$set('version', {{ $item['number'] }})">Preview v{{ $item['number'] }}</x-filament::button>
                            @endif
                        </span>
                    </li>
                @endforeach
            </ul>

            @if ($selected)
                <div wire:key="history-{{ $selected['id'] }}">
                    <p style="margin:0 0 0.75rem;font-size:0.875rem;font-weight:600;color:#18181b;">Preview of v{{ $selected['number'] }} · {{ $selected['status'] }}</p>
                    @include('filament-mail-builder::filament.preview', ['modes' => $selected['modes']])
                </div>
            @endif
        </div>
    </x-filament::section>
@endif
