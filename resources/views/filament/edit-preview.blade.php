{{-- srcdoc is rendered on the server so a Livewire update reloads the frame without depending on Alpine re-initialising. --}}
<div style="display:flex;flex-direction:column;gap:0.75rem;">
    <p style="margin:0;font-size:1rem;font-weight:600;color:#18181b;"><span style="font-weight:400;color:#71717a;">Subject:</span> {{ $modes['highlighted']['subject'] }}</p>
    <iframe
        wire:key="edit-preview-{{ $key }}"
        title="Email preview"
        sandbox="allow-same-origin allow-popups allow-popups-to-escape-sandbox"
        srcdoc="{{ $modes['highlighted']['html'] }}"
        onload="this.style.height = '0px'; this.style.height = (this.contentDocument.documentElement.scrollHeight + 16) + 'px';"
        style="display:block;width:100%;height:900px;border:1px solid #e4e4e7;border-radius:0.5rem;background:#ffffff;box-sizing:border-box;"
    ></iframe>
</div>
