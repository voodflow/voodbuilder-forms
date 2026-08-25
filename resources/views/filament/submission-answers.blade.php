<div class="space-y-4">
    @foreach ($sections as $section)
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-white/5">
            <h3 class="mb-3 border-b border-gray-100 pb-2 text-sm font-semibold text-gray-900 dark:border-white/10 dark:text-white">
                {{ $section['title'] }}
            </h3>
            <dl class="grid gap-3 sm:grid-cols-2">
                @foreach ($section['rows'] as $row)
                    @php
                        $kind = $row['kind'] ?? 'scalar';
                    @endphp
                    @if ($kind === 'repeater')
                        <div class="sm:col-span-2">
                            <dt class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">
                                {{ $row['label'] }}
                            </dt>
                            <dd class="mt-2">
                                @if (($row['items'] ?? []) === [])
                                    <p class="text-sm text-gray-500 dark:text-gray-400">
                                        {{ $row['value'] ?: __('vforms::forms.submissions.repeater_empty') }}
                                    </p>
                                @else
                                    <ul class="space-y-2">
                                        @foreach ($row['items'] as $item)
                                            <li class="rounded-lg border border-gray-100 bg-gray-50/80 p-3 dark:border-white/10 dark:bg-white/5">
                                                <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-300">
                                                    {{ $item['title'] }}
                                                </p>
                                                <dl class="grid gap-2 sm:grid-cols-2">
                                                    @foreach ($item['cells'] as $cell)
                                                        <div>
                                                            <dt class="text-[11px] font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">
                                                                {{ $cell['label'] }}
                                                            </dt>
                                                            <dd class="mt-0.5 text-sm text-gray-900 dark:text-gray-100">
                                                                {{ $cell['value'] }}
                                                            </dd>
                                                        </div>
                                                    @endforeach
                                                </dl>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </dd>
                        </div>
                    @else
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">
                                {{ $row['label'] }}
                            </dt>
                            <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100">
                                {{ $row['value'] }}
                            </dd>
                        </div>
                    @endif
                @endforeach
            </dl>
        </div>
    @endforeach
</div>
