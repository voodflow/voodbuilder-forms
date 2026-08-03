<div class="space-y-4">
    @foreach ($sections as $section)
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-white/5">
            <h3 class="mb-3 border-b border-gray-100 pb-2 text-sm font-semibold text-gray-900 dark:border-white/10 dark:text-white">
                {{ $section['title'] }}
            </h3>
            <dl class="grid gap-3 sm:grid-cols-2">
                @foreach ($section['rows'] as $row)
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">
                            {{ $row['label'] }}
                        </dt>
                        <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100">
                            {{ $row['value'] }}
                        </dd>
                    </div>
                @endforeach
            </dl>
        </div>
    @endforeach
</div>
