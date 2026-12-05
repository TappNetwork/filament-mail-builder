<div style="display:flex;flex-direction:column;gap:1rem;">
    <div>
        <p style="margin:0 0 0.25rem;font-size:0.875rem;font-weight:500;color:#71717a;">Subject</p>
        <p style="margin:0;font-size:1rem;color:#18181b;">{{ $subject }}</p>
    </div>

    @if ($previewText)
        <div>
            <p style="margin:0 0 0.25rem;font-size:0.875rem;font-weight:500;color:#71717a;">Preview text</p>
            <p style="margin:0;font-size:0.875rem;color:#3f3f46;">{{ $previewText }}</p>
        </div>
    @endif

    <div>
        <p style="margin:0 0 0.5rem;font-size:0.875rem;font-weight:500;color:#71717a;">HTML</p>
        <iframe
            title="Email HTML preview"
            style="display:block;width:100%;height:480px;border:1px solid #e4e4e7;border-radius:0.5rem;background:#ffffff;"
            srcdoc="{{ $html }}"
        ></iframe>
    </div>

    <div>
        <p style="margin:0 0 0.5rem;font-size:0.875rem;font-weight:500;color:#71717a;">Plain text</p>
        <pre style="margin:0;overflow:auto;border-radius:0.5rem;background:#fafafa;padding:0.75rem;font-size:0.75rem;color:#27272a;white-space:pre-wrap;">{{ $text }}</pre>
    </div>
</div>
