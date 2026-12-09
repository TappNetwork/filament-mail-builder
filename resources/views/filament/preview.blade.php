@php
    use Illuminate\Support\Js;
@endphp

<div
    style="display:flex;flex-direction:column;gap:1rem;width:100%;max-width:100%;box-sizing:border-box;"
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
    <div style="display:flex;flex-wrap:wrap;gap:0.75rem 1.5rem;align-items:center;justify-content:space-between;">
        <p style="margin:0;font-size:1.125rem;line-height:1.4;font-weight:600;color:#18181b;"><span style="font-weight:400;color:#71717a;">Subject:</span> <span x-text="current.subject">{{ $modes['highlighted']['subject'] }}</span></p>
        <div role="group" aria-label="Show variables as" title="Highlights appear only in previews, never in sent email." style="display:flex;gap:0.5rem;align-items:center;">
            <button type="button" x-on:click="show('highlighted')" x-bind:aria-pressed="mode === 'highlighted'" x-bind:style="mode === 'highlighted' ? { background: '#18181b', color: '#ffffff' } : { background: '#ffffff', color: '#18181b' }" style="font-size:0.8125rem;font-weight:600;padding:0.375rem 0.75rem;border:1px solid #d4d4d8;border-radius:0.5rem;">Sample values</button>
            <button type="button" x-on:click="show('raw')" x-bind:aria-pressed="mode === 'raw'" x-bind:style="mode === 'raw' ? { background: '#18181b', color: '#ffffff' } : { background: '#ffffff', color: '#18181b' }" style="font-size:0.8125rem;font-weight:600;padding:0.375rem 0.75rem;border:1px solid #d4d4d8;border-radius:0.5rem;">Variable tags</button>
        </div>
    </div>

    <iframe
        x-ref="frame"
        title="Email preview"
        sandbox="allow-same-origin"
        loading="eager"
        style="display:block;width:100%;min-height:480px;height:560px;border:1px solid #e4e4e7;border-radius:0.5rem;background:#ffffff;box-sizing:border-box;"
    ></iframe>
</div>
