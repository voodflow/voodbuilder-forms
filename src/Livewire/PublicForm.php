<?php

declare(strict_types=1);

namespace Voodflow\VoodbuilderForms\Livewire;

use Livewire\Component;
use Voodflow\VoodbuilderForms\Models\BuilderForm;
use Voodflow\VoodbuilderForms\Support\FormAccess;
use Voodflow\VoodbuilderForms\Support\FormRenderer;

/**
 * Standalone public form embed — works without VoodBuilder.
 *
 * Usage: <livewire:voodbuilder-forms.public-form slug="contact" />
 *     or: <livewire:voodbuilder-forms.public-form :form-id="$uuid" />
 */
final class PublicForm extends Component
{
    public ?string $formId = null;

    public ?string $slug = null;

    public string $channel = 'public';

    public function render(FormRenderer $renderer)
    {
        $form = $this->resolveForm();

        if ($form === null) {
            return view('voodbuilder-forms::livewire.public-form', [
                'html' => '<p class="vb-form-unavailable">Form unavailable.</p>',
                'formKey' => null,
                'runtimeSrc' => asset('vendor/voodbuilder-forms/form-runtime.js'),
            ]);
        }

        return view('voodbuilder-forms::livewire.public-form', [
            'html' => $renderer->render($form, null, false, $this->channel === 'admin' ? 'admin' : 'public'),
            'formKey' => (string) $form->getKey(),
            'runtimeSrc' => asset('vendor/voodbuilder-forms/form-runtime.js'),
        ]);
    }

    private function resolveForm(): ?BuilderForm
    {
        $query = BuilderForm::query()->where('enabled', true);

        if (filled($this->formId)) {
            $form = $query->whereKey($this->formId)->first();
        } elseif (filled($this->slug)) {
            $form = $query->where('slug', $this->slug)->first();
        } else {
            return null;
        }

        if ($form === null) {
            return null;
        }

        if ($this->channel === 'admin') {
            return FormAccess::allowsAdminRuntime($form) ? $form : null;
        }

        return FormAccess::allowsPublicRuntime($form) ? $form : null;
    }
}
