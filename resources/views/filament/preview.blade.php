@php
    use Illuminate\Support\Js;
@endphp

<div
    style="display:flex;flex-direction:column;gap:1.25rem;width:100%;max-width:100%;box-sizing:border-box;"
    x-data="{
        modes: {{ Js::from($modes) }},
        mode: 'highlighted',
        get current() {
            return this.modes[this.mode];
        },
        resize() {
            const frame = this.$refs.frame;
            if (! frame) {
                return;
            }

            try {
                const doc = frame.contentDocument || frame.contentWindow?.document;
                if (! doc?.body) {
                    return;
                }

                const height = Math.max(
                    doc.body.scrollHeight ?? 0,
                    doc.documentElement?.scrollHeight ?? 0,
                    480,
                );

                frame.style.height = `${height + 16}px`;
            } catch (e) {
                frame.style.height = '560px';
            }
        },
        show(mode) {
            this.mode = mode;
            this.$refs.frame.srcdoc = this.current.html;
        },
        boot() {
            const frame = this.$refs.frame;
            if (! frame) {
                return;
            }

            frame.addEventListener('load', () => {
                this.resize();
                requestAnimationFrame(() => this.resize());
                setTimeout(() => this.resize(), 50);
                setTimeout(() => this.resize(), 200);
            });
            frame.srcdoc = this.current.html;
        },
    }"
    x-init="$nextTick(() => boot())"
>
    <div role="group" aria-label="Show variables as" style="display:flex;gap:0.5rem;align-items:center;">
        <span style="font-size:0.875rem;color:#52525b;">Variables:</span>
        <button type="button" x-on:click="show('highlighted')" x-bind:aria-pressed="mode === 'highlighted'" x-bind:style="mode === 'highlighted' ? 'background:#18181b;color:#ffffff;' : 'background:#ffffff;color:#18181b;'" style="font-size:0.8125rem;font-weight:600;padding:0.375rem 0.75rem;border:1px solid #d4d4d8;border-radius:0.5rem;">Sample values</button>
        <button type="button" x-on:click="show('raw')" x-bind:aria-pressed="mode === 'raw'" x-bind:style="mode === 'raw' ? 'background:#18181b;color:#ffffff;' : 'background:#ffffff;color:#18181b;'" style="font-size:0.8125rem;font-weight:600;padding:0.375rem 0.75rem;border:1px solid #d4d4d8;border-radius:0.5rem;">Variable tags</button>
        <span style="font-size:0.75rem;color:#71717a;">Highlights appear only in previews, never in sent email.</span>
    </div>

    <section style="width:100%;border:1px solid #e4e4e7;border-radius:0.75rem;background:#ffffff;overflow:hidden;">
        <header style="padding:0.75rem 1rem;border-bottom:1px solid #e4e4e7;background:#fafafa;">
            <p style="margin:0;font-size:0.75rem;font-weight:600;letter-spacing:0.04em;text-transform:uppercase;color:#71717a;">Subject</p>
        </header>
        <div style="padding:1rem;">
            <p style="margin:0;font-size:1.125rem;line-height:1.4;font-weight:600;color:#18181b;" x-text="current.subject">{{ $modes['highlighted']['subject'] }}</p>
        </div>
    </section>

    <section style="width:100%;border:1px solid #e4e4e7;border-radius:0.75rem;background:#ffffff;overflow:hidden;">
        <header style="padding:0.75rem 1rem;border-bottom:1px solid #e4e4e7;background:#fafafa;">
            <p style="margin:0;font-size:0.75rem;font-weight:600;letter-spacing:0.04em;text-transform:uppercase;color:#71717a;">Content hash</p>
        </header>
        <div style="padding:1rem;display:flex;flex-wrap:wrap;gap:1rem;align-items:center;justify-content:space-between;">
            <code style="font-size:0.8125rem;color:#27272a;word-break:break-all;">{{ $contentHash }}</code>
            @if ($modes['highlighted']['url'])
                <a href="{{ $modes['highlighted']['url'] }}" x-bind:href="current.url" target="_blank" rel="noopener" style="font-size:0.875rem;font-weight:600;color:#1d4ed8;">Open in a new tab</a>
            @endif
        </div>
    </section>

    <section style="width:100%;border:1px solid #e4e4e7;border-radius:0.75rem;background:#ffffff;overflow:hidden;">
        <header style="padding:0.75rem 1rem;border-bottom:1px solid #e4e4e7;background:#fafafa;">
            <p style="margin:0;font-size:0.75rem;font-weight:600;letter-spacing:0.04em;text-transform:uppercase;color:#71717a;">HTML</p>
        </header>
        <div style="padding:0.75rem;background:#f4f4f5;">
            <iframe
                x-ref="frame"
                title="Email HTML preview"
                sandbox="allow-same-origin"
                loading="eager"
                style="display:block;width:100%;min-width:100%;max-width:100%;min-height:480px;height:560px;border:1px solid #d4d4d8;border-radius:0.5rem;background:#ffffff;box-sizing:border-box;"
            ></iframe>
        </div>
    </section>

    <section style="width:100%;border:1px solid #e4e4e7;border-radius:0.75rem;background:#ffffff;overflow:hidden;">
        <header style="padding:0.75rem 1rem;border-bottom:1px solid #e4e4e7;background:#fafafa;">
            <p style="margin:0;font-size:0.75rem;font-weight:600;letter-spacing:0.04em;text-transform:uppercase;color:#71717a;">Plain text</p>
        </header>
        <div style="padding:1rem;">
            <pre style="margin:0;max-height:20rem;overflow:auto;border-radius:0.5rem;background:#fafafa;border:1px solid #e4e4e7;padding:0.875rem;font-size:0.8125rem;line-height:1.5;color:#27272a;white-space:pre-wrap;word-break:break-word;" x-text="current.text">{{ $modes['highlighted']['text'] }}</pre>
        </div>
    </section>
</div>
