<div
    class="vforms-managed-form"
    @if ($formKey)
        data-vforms-managed-form="{{ $formKey }}"
        data-vforms-form-mount="{{ $formKey }}"
        data-vforms-source="site"
    @endif
>
    {!! $html !!}
</div>

@once
    @push('scripts')
        <script src="{{ $runtimeSrc }}" defer data-vforms-runtime></script>
    @endpush
@endonce
