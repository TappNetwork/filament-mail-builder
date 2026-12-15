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

                // The document's scrollHeight is never below the iframe's own height, so measuring while the iframe is tall re-adds the padding on every load. Collapse first, then measure the content.
                frame.style.height = '0px';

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
        <button type="button" role="switch" x-bind:aria-checked="mode === 'raw'" aria-label="Show variable tags instead of sample values" title="Highlights appear only in previews, never in sent email." x-on:click="show(mode === 'raw' ? 'highlighted' : 'raw')" style="display:inline-flex;align-items:center;gap:0.625rem;font-size:0.8125rem;font-weight:600;color:#18181b;background:none;border:0;padding:0;cursor:pointer;">
            <span x-bind:style="mode === 'highlighted' ? 'color:#18181b' : 'color:#a1a1aa'">Sample values</span>
            <span aria-hidden="true" x-bind:style="'position:relative;display:inline-block;width:2.25rem;height:1.25rem;border-radius:9999px;transition:background 0.15s;background:' + (mode === 'raw' ? '#18181b' : '#d4d4d8')">
                <span x-bind:style="'position:absolute;top:0.125rem;left:' + (mode === 'raw' ? '1.125rem' : '0.125rem') + ';width:1rem;height:1rem;border-radius:9999px;background:#ffffff;transition:left 0.15s;'"></span>
            </span>
            <span x-bind:style="mode === 'raw' ? 'color:#18181b' : 'color:#a1a1aa'">Variable tags</span>
        </button>
    </div>

    <iframe
        x-ref="frame"
        title="Email preview"
        sandbox="allow-same-origin allow-popups allow-popups-to-escape-sandbox"
        loading="eager"
        style="display:block;width:100%;min-height:480px;height:560px;border:1px solid #e4e4e7;border-radius:0.5rem;background:#ffffff;box-sizing:border-box;"
    ></iframe>
</div>
