{{--
  Tag picker panel — full-width multi-column groups, chip copy flash (light + dark).
  Parent Alpine: vformsTokOpen, vformsTokQ, vformsTokCopied, vformsTokMatchCount.
--}}
@php
    /** @var list<array{id: string, title: string, open: bool, accordion?: bool, haystack: string, items: list<array{token: string, label: string, haystack: string}>}> $groups */
    $groups = $groups ?? [];
    $allHaystacks = [];
    foreach ($groups as $group) {
        foreach ($group['items'] as $item) {
            $allHaystacks[] = $item['haystack'];
        }
    }
    $copiedToast = \Voodflow\Vforms\Support\FormsLang::get('tokens.picker_copied_toast', 'Copied to clipboard');
@endphp

@php
    $chipButton = function (array $item) use ($copiedToast): string {
        $tokenJs = \Illuminate\Support\Js::from($item['token']);
        $haystackJs = \Illuminate\Support\Js::from($item['haystack']);
        $toastJs = \Illuminate\Support\Js::from($copiedToast);
        $label = e($item['label']);
        $tokenTitle = e($item['token']);

        return <<<HTML
<button
    type="button"
    title="{$tokenTitle}"
    class="inline-flex max-w-full items-center truncate rounded-full px-2.5 py-1 text-[11px] font-medium transition-all duration-200 ease-out focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-primary-600"
    :class="vformsTokCopied === {$tokenJs}
        ? 'bg-emerald-600 text-white shadow-sm ring-2 ring-emerald-500/40 scale-[1.03] dark:bg-emerald-400 dark:text-emerald-950 dark:ring-emerald-300/50'
        : 'bg-gray-100 text-gray-700 hover:bg-primary-50 hover:text-primary-700 dark:bg-white/10 dark:text-gray-200 dark:hover:bg-primary-400/15 dark:hover:text-primary-300'"
    x-show="!vformsTokQ.trim() || {$haystackJs}.includes(vformsTokQ.trim().toLowerCase())"
    x-on:click="
        const token = {$tokenJs};
        const flash = () => {
            vformsTokCopied = token;
            clearTimeout(window.__vformsTokCopyT);
            window.__vformsTokCopyT = setTimeout(() => { if (vformsTokCopied === token) vformsTokCopied = null }, 1200);
            try {
                if (window.FilamentNotification) {
                    new FilamentNotification().title({$toastJs}).body(token).success().seconds(2).send();
                }
            } catch (e) {}
        };
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(token).then(flash).catch(() => {
                const ta = document.createElement('textarea');
                ta.value = token; ta.setAttribute('readonly', '');
                ta.style.position = 'fixed'; ta.style.left = '-9999px';
                document.body.appendChild(ta); ta.select();
                try { document.execCommand('copy'); } catch (e) {}
                ta.remove(); flash();
            });
        } else {
            const ta = document.createElement('textarea');
            ta.value = token; ta.setAttribute('readonly', '');
            ta.style.position = 'fixed'; ta.style.left = '-9999px';
            document.body.appendChild(ta); ta.select();
            try { document.execCommand('copy'); } catch (e) {}
            ta.remove(); flash();
        }
    "
>{$label}</button>
HTML;
    };
@endphp

<div
    data-vforms-token-picker
    x-show="vformsTokOpen"
    x-cloak
    x-transition.opacity.duration.120ms
    class="relative mb-2 box-border block w-full min-w-0 max-w-none rounded-xl border border-gray-400 bg-white p-3 shadow-sm dark:border-white/25 dark:bg-gray-950"
    style="width:100%;max-width:100%;box-sizing:border-box;display:block"
    role="region"
    aria-label="{{ \Voodflow\Vforms\Support\FormsLang::get('tokens.picker_heading', 'Available tags') }}"
>
    <div class="mb-2.5 flex items-center justify-between gap-2">
        <p class="text-xs font-semibold tracking-wide text-gray-500 uppercase dark:text-gray-400">
            {{ \Voodflow\Vforms\Support\FormsLang::get('tokens.picker_heading', 'Available tags') }}
        </p>
        <button
            type="button"
            class="rounded-md p-1 text-gray-400 transition hover:bg-gray-100 hover:text-gray-700 dark:hover:bg-white/10 dark:hover:text-gray-200"
            x-on:click="vformsTokOpen = false"
            aria-label="{{ \Voodflow\Vforms\Support\FormsLang::get('tokens.picker_close', 'Close') }}"
        >
            <x-filament::icon icon="heroicon-m-x-mark" class="h-4 w-4" />
        </button>
    </div>

    <div class="mb-3 w-full">
        <input
            type="search"
            x-model="vformsTokQ"
            placeholder="{{ \Voodflow\Vforms\Support\FormsLang::get('tokens.picker_search', 'Search tags…') }}"
            class="block w-full rounded-lg border-0 bg-gray-50 px-3 py-2 text-sm text-gray-950 ring-1 ring-inset ring-gray-200 placeholder:text-gray-400 focus:bg-white focus:ring-2 focus:ring-primary-600 dark:bg-white/5 dark:text-white dark:ring-white/10 dark:placeholder:text-gray-500 dark:focus:ring-primary-500"
        />
        <p class="mt-1.5 text-[11px] leading-snug text-gray-400 dark:text-gray-500">
            {{ \Voodflow\Vforms\Support\FormsLang::get('tokens.picker_copy_help_short', 'Click to copy · paste with Ctrl/⌘+V') }}
        </p>
    </div>

    @if ($groups === [])
        <p class="py-2 text-sm text-gray-500 dark:text-gray-400">
            {{ \Voodflow\Vforms\Support\FormsLang::get('tokens.picker_empty', 'No tags available yet. Add fields with data sources first.') }}
        </p>
    @else
        <div class="grid w-full grid-cols-6 gap-x-3 gap-y-1">
            @foreach ($groups as $group)
                @php
                    $itemHaystacks = array_column($group['items'], 'haystack');
                    $itemHaystacksJs = \Illuminate\Support\Js::from($itemHaystacks);
                @endphp

                <details
                    class="group/tok col-span-1 min-w-0 open:col-span-6"
                    x-show="vformsTokMatchCount({{ $itemHaystacksJs }}) > 0"
                    @if ($group['open'] ?? false) open @endif
                    x-effect="if (vformsTokQ.trim() !== '' && vformsTokMatchCount({{ $itemHaystacksJs }}) > 0) { \$el.open = true }"
                >
                    <summary class="flex cursor-pointer list-none items-center gap-1 py-1.5 text-[11px] font-semibold text-gray-600 marker:content-none dark:text-gray-300 sm:gap-1.5 sm:text-xs [&::-webkit-details-marker]:hidden">
                        <x-filament::icon
                            icon="heroicon-m-chevron-right"
                            class="h-3.5 w-3.5 shrink-0 text-gray-400 transition group-open/tok:rotate-90"
                        />
                        <span class="min-w-0 truncate">{{ $group['title'] }}</span>
                        <span
                            class="shrink-0 text-[10px] font-normal text-gray-400 tabular-nums"
                            x-text="vformsTokMatchCount({{ $itemHaystacksJs }})"
                        >{{ count($group['items']) }}</span>
                    </summary>
                    <div class="flex flex-wrap gap-1.5 pb-2 pl-1 sm:pl-5">
                        @foreach ($group['items'] as $item)
                            {!! $chipButton($item) !!}
                        @endforeach
                    </div>
                </details>
            @endforeach
        </div>

        <p
            class="mt-2 text-[11px] text-gray-400 dark:text-gray-500"
            x-show="vformsTokQ.trim() && !{{ \Illuminate\Support\Js::from($allHaystacks) }}.some((h) => h.includes(vformsTokQ.trim().toLowerCase()))"
            x-cloak
        >
            {{ \Voodflow\Vforms\Support\FormsLang::get('tokens.picker_no_results', 'No matching tags.') }}
        </p>
    @endif
</div>
