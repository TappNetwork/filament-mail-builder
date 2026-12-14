@if ($errors !== [])
    <div role="alert" style="border:1px solid #fecaca;background:#fef2f2;color:#991b1b;border-radius:0.5rem;padding:0.75rem 1rem;font-size:0.875rem;">
        <p style="margin:0 0 0.25rem;font-weight:600;">Not saved. Fix these first:</p>
        <ul style="margin:0;padding-left:1.25rem;">
            @foreach ($errors as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
