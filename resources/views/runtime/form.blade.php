{{-- Optional server-rendered shell; runtime JS hydrates mounts. --}}
@php
    /** @var \Voodflow\Vforms\Models\Form $form */
    echo \Voodflow\Vforms\Support\FormEmbedHtml::forFormId(
        (string) $form->getKey(),
        $form->slug,
        $form->name,
    );
@endphp
@once
    @push('scripts')
        <script src="{{ asset('vendor/vforms/form-runtime.js') }}" defer></script>
    @endpush
@endonce
