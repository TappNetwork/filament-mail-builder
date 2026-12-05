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
                if (! doc) {
                    return;
                }

                const height = Math.max(
                    doc.body?.scrollHeight ?? 0,
                    doc.documentElement?.scrollHeight ?? 0,
                    320,
                );

                frame.style.height = `${height}px`;
            } catch (e) {
                frame.style.height = '480px';
            }
        },
    }"
    x-init="$nextTick(() => { $refs.frame.srcdoc = html; })"
>
    <section style="width:100%;border:1px solid #e4e4e7;border-radius:0.75rem;background:#ffffff;overflow:hidden;">
        <header style="padding:0.75rem 1rem;border-bottom:1px solid #e4e4e7;background:#fafafa;">
            <p style="margin:0;font-size:0.75rem;font-weight:600;letter-spacing:0.04em;text-transform:uppercase;color:#71717a;">Subject</p>
        </header>
        <div style="padding:1rem;">
            <p style="margin:0;font-size:1.125rem;line-height:1.4;font-weight:600;color:#18181b;">{{ $subject }}</p>
        </div>
    </section>

    @if (filled($previewText))
        <section style="width:100%;border:1px solid #e4e4e7;border-radius:0.75rem;background:#ffffff;overflow:hidden;">
            <header style="padding:0.75rem 1rem;border-bottom:1px solid #e4e4e7;background:#fafafa;">
                <p style="margin:0;font-size:0.75rem;font-weight:600;letter-spacing:0.04em;text-transform:uppercase;color:#71717a;">Preview text</p>
            </header>
            <div style="padding:1rem;">
                <p style="margin:0;font-size:0.9375rem;line-height:1.5;color:#3f3f46;">{{ $previewText }}</p>
            </div>
        </section>
    @endif

    <section style="width:100%;border:1px solid #e4e4e7;border-radius:0.75rem;background:#ffffff;overflow:hidden;">
        <header style="padding:0.75rem 1rem;border-bottom:1px solid #e4e4e7;background:#fafafa;">
            <p style="margin:0;font-size:0.75rem;font-weight:600;letter-spacing:0.04em;text-transform:uppercase;color:#71717a;">HTML</p>
        </header>
        <div style="padding:0.75rem;background:#f4f4f5;">
            <iframe
                x-ref="frame"
                title="Email HTML preview"
                loading="eager"
                @load="resize()"
                style="display:block;width:100%;min-width:100%;max-width:100%;min-height:320px;height:480px;border:1px solid #d4d4d8;border-radius:0.5rem;background:#ffffff;box-sizing:border-box;"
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
