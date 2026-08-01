<x-filament-panels::page>
    <div class="space-y-4">
        <p class="text-sm text-gray-500 dark:text-gray-400">
            {{ \Voodflow\VoodbuilderForms\Support\FormsLang::get('fill.hint', 'Forms marked “Fillable in admin”. Same lookups, checks and events as the front.') }}
        </p>

        {{ $this->table }}
    </div>
</x-filament-panels::page>
