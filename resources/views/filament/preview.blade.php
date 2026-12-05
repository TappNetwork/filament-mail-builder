<div class="space-y-4">
    <div>
        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Subject</p>
        <p class="text-base text-gray-950 dark:text-white">{{ $subject }}</p>
    </div>

    @if ($previewText)
        <div>
            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Preview text</p>
            <p class="text-sm text-gray-700 dark:text-gray-200">{{ $previewText }}</p>
        </div>
    @endif

    <div>
        <p class="mb-2 text-sm font-medium text-gray-500 dark:text-gray-400">HTML</p>
        <iframe
            title="Email HTML preview"
            class="h-[480px] w-full rounded-lg border border-gray-200 bg-white dark:border-gray-700"
            srcdoc="{{ $html }}"
        ></iframe>
    </div>

    <div>
        <p class="mb-2 text-sm font-medium text-gray-500 dark:text-gray-400">Plain text</p>
        <pre class="overflow-auto rounded-lg bg-gray-50 p-3 text-xs text-gray-800 dark:bg-gray-900 dark:text-gray-100">{{ $text }}</pre>
    </div>
</div>
