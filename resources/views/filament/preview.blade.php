@php
    use Illuminate\Support\Js;
@endphp

<div
    style="display:flex;flex-direction:column;gap:1.25rem;width:100%;max-width:100%;box-sizing:border-box;"
    x-data="{
        html: {{ Js::from($html) }},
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
        boot() {
            const frame = this.$refs.frame;
            if (! frame) {
                return;
            }

            const onLoad = () => {
                this.resize();
                requestAnimationFrame(() => this.resize());
                setTimeout(() => this.resize(), 50);
                setTimeout(() => this.resize(), 200);
            };

            frame.addEventListener('load', onLoad);
            frame.srcdoc = this.html;
        },
    }"
    x-init="$nextTick(() => boot())"
>
    <section style="width:100%;border:1px solid #e4e4e7;border-radius:0.75rem;background:#ffffff;overflow:hidden;">
        <header style="padding:0.75rem 1rem;border-bottom:1px solid #e4e4e7;background:#fafafa;">
            <p style="margin:0;font-size:0.75rem;font-weight:600;letter-spacing:0.04em;text-transform:uppercase;color:#71717a;">Subject</p>
        </header>
        <div style="padding:1rem;">
            <p style="margin:0;font-size:1.125rem;line-height:1.4;font-weight:600;color:#18181b;">{{ $subject }}</p>
        </div>
    </section>

    <section style="width:100%;border:1px solid #e4e4e7;border-radius:0.75rem;background:#ffffff;overflow:hidden;">
        <header style="padding:0.75rem 1rem;border-bottom:1px solid #e4e4e7;background:#fafafa;">
            <p style="margin:0;font-size:0.75rem;font-weight:600;letter-spacing:0.04em;text-transform:uppercase;color:#71717a;">Content hash</p>
        </header>
        <div style="padding:1rem;display:flex;flex-wrap:wrap;gap:1rem;align-items:center;justify-content:space-between;">
            <code style="font-size:0.8125rem;color:#27272a;word-break:break-all;">{{ $contentHash }}</code>
            @if ($url)
                <a href="{{ $url }}" target="_blank" rel="noopener" style="font-size:0.875rem;font-weight:600;color:#1d4ed8;">Open in a new tab</a>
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
            <pre style="margin:0;max-height:20rem;overflow:auto;border-radius:0.5rem;background:#fafafa;border:1px solid #e4e4e7;padding:0.875rem;font-size:0.8125rem;line-height:1.5;color:#27272a;white-space:pre-wrap;word-break:break-word;">{{ $text }}</pre>
        </div>
    </section>
</div>
