@if ($selected === null)
    <p style="margin:0;font-size:0.875rem;color:#71717a;">No versions yet. Agents save drafts over MCP.</p>
@else
    <div style="display:flex;flex-direction:column;gap:1rem;">
        <div style="display:flex;flex-wrap:wrap;gap:0.75rem;align-items:center;">
            <label style="display:flex;align-items:center;gap:0.5rem;font-size:0.875rem;color:#52525b;">
                <span>Version</span>
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model.live="version" aria-label="Version">
                        @foreach ($versions as $option)
                            <option value="{{ $option['number'] }}" @selected($option['number'] === $selected->number)>{{ $option['label'] }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </label>

            <span style="display:flex;flex-wrap:wrap;gap:0.5rem;align-items:center;font-size:0.875rem;color:#52525b;">
                <span style="font-weight:600;color:#18181b;">v{{ $selected->number }}</span>
                <x-filament::badge :color="match ($status) { 'Live' => 'success', 'Previous' => 'warning', default => 'gray' }">{{ $status }}</x-filament::badge>
                <span>Saved {{ $saved }}</span>
                @if (filled($selected->note))
                    <span aria-hidden="true">·</span>
                    <span>{{ $selected->note }}</span>
                @endif
            </span>

            @if ($status !== 'Live')
                <span style="margin-left:auto;">
                    {{ ($getLivewire()->publishAction)(['version' => $selected->number, 'hash' => $selected->content_hash]) }}
                </span>
            @endif
        </div>

        <div wire:key="preview-{{ $selected->id }}">
            @include('filament-mail-builder::filament.preview', ['modes' => $modes])
        </div>
    </div>
@endif
