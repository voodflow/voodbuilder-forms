<div
    class="vb-managed-form"
    @if ($formKey)
        data-voodbuilder-managed-form="{{ $formKey }}"
        data-voodbuilder-form-mount="{{ $formKey }}"
    @endif
>
    {!! $html !!}
</div>

@once
    @push('scripts')
        <script src="{{ $runtimeSrc }}" defer data-vb-forms-runtime></script>
    @endpush
@endonce
