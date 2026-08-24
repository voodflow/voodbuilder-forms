{{-- Experimental ReactFlow checks canvas — assets: vendor/vforms/checks-flow.js --}}
<div
    wire:ignore
    data-vforms-checks-flow
    data-livewire-id="{{ $livewireId ?? '' }}"
    data-fields='@json($fields ?? [])'
    data-canvas='@json($canvas ?? ["version" => 1, "nodes" => [], "edges" => []])'
    data-i18n='@json($i18n ?? [])'
    class="vforms-checks-flow-mount"
    style="min-height: calc(100vh - 220px); height: calc(100vh - 220px);"
>
    <div class="rounded-lg border border-dashed border-gray-300 dark:border-gray-600 p-6 text-sm text-gray-500 dark:text-gray-400">
        {{ $i18n['loading'] ?? 'Loading checks flow…' }}
    </div>
</div>

<script>
    (function () {
        function tryMount() {
            if (typeof window.mountVformsChecksFlow !== 'function') {
                return;
            }
            document.querySelectorAll('[data-vforms-checks-flow]').forEach(function (el) {
                if (el.dataset.vformsChecksFlowMounted === '1') {
                    return;
                }
                el.dataset.vformsChecksFlowMounted = '1';
                window.mountVformsChecksFlow(el);
            });
        }
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', tryMount);
        } else {
            tryMount();
        }
        document.addEventListener('livewire:navigated', function () {
            document.querySelectorAll('[data-vforms-checks-flow]').forEach(function (el) {
                delete el.dataset.vformsChecksFlowMounted;
            });
            setTimeout(tryMount, 50);
        });
        window.addEventListener('load', tryMount);
        setTimeout(tryMount, 300);
        setTimeout(tryMount, 1000);
    })();
</script>
