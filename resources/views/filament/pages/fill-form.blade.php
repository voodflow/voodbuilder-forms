<x-filament-panels::page>
    <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
        <div class="p-6">
            @if ($builderForm?->description)
                <p class="mb-4 text-sm text-gray-600 dark:text-gray-300">{{ $builderForm->description }}</p>
            @endif

            <div
                class="vb-admin-form-mount w-full"
                data-vforms-managed-form="{{ $formId }}"
                data-vforms-form-action="{{ $this->schemaUrl() }}/submit"
                data-vforms-form-mount="{{ $formId }}"
                data-vforms-forms-channel="admin"
                data-vforms-source="admin"
            >
                {!! $this->formHtml() !!}
            </div>
        </div>
    </div>

    @push('scripts')
        <script src="{{ $this->runtimeScriptUrl() }}" defer data-vforms-runtime></script>
    @endpush
</x-filament-panels::page>
