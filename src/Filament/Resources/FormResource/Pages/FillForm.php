<?php

declare(strict_types=1);

namespace Voodflow\VoodbuilderForms\Filament\Resources\FormResource\Pages;

use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;
use Voodflow\VoodbuilderForms\Filament\Resources\FormResource;
use Voodflow\VoodbuilderForms\Models\BuilderForm;
use Voodflow\VoodbuilderForms\Support\FormAccess;
use Voodflow\VoodbuilderForms\Support\FormRenderer;
use Voodflow\VoodbuilderForms\Support\FormsLang;

/**
 * Authenticated fill UI — same HTML/runtime as the front, admin endpoints.
 *
 * @property-read BuilderForm $record
 */
class FillForm extends Page
{
    use InteractsWithRecord;

    protected static string $resource = FormResource::class;

    protected string $view = 'voodbuilder-forms::filament.pages.fill-form';

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        abort_unless($this->record instanceof BuilderForm, 404);
        abort_unless(FormAccess::allowsAdminRuntime($this->record), 404);
    }

    public function getTitle(): string|Htmlable
    {
        $name = (string) ($this->record->name ?? '');

        return $name !== '' ? $name : FormsLang::get('fill.title', 'Fill form');
    }

    public function formHtml(): string
    {
        /** @var BuilderForm $form */
        $form = $this->record;

        return app(FormRenderer::class)->render($form, channel: 'admin');
    }

    public function schemaUrl(): string
    {
        $prefix = trim((string) config('voodbuilder-forms.runtime.admin_route_prefix', 'forms-admin'), '/');

        return url($prefix.'/'.$this->record->getKey());
    }

    public function runtimeScriptUrl(): string
    {
        return asset('vendor/voodbuilder-forms/form-runtime.js');
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            'formId' => (string) $this->record->getKey(),
            'builderForm' => $this->record,
        ];
    }
}
