{{-- Optional server-rendered shell; runtime JS hydrates mounts. --}}
@php
    /** @var \Voodflow\VoodbuilderForms\Models\BuilderForm $form */
    echo \Voodflow\VoodbuilderForms\Support\FormEmbedHtml::forFormId(
        (string) $form->getKey(),
        $form->slug,
        $form->name,
    );
@endphp
@once
    @push('scripts')
        <script src="{{ asset('vendor/voodbuilder-forms/form-runtime.js') }}" defer></script>
    @endpush
@endonce
