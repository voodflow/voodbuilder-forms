<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Livewire;

use Livewire\Component;
use Voodflow\Vforms\Models\Form;
use Voodflow\Vforms\Support\FormAccess;
use Voodflow\Vforms\Support\FormPublicLocale;
use Voodflow\Vforms\Support\FormRenderer;
use Voodflow\Vforms\Support\FormResolver;

/**
 * Standalone public form embed — works without VoodBuilder.
 *
 * Usage: <livewire:vforms.public-form slug="contact" />
 *     or: <livewire:vforms.public-form :form-id="$uuid" />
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
            return view('vforms::livewire.public-form', [
                'html' => '<p class="vforms-form-unavailable">Form unavailable.</p>',
                'formKey' => null,
                'runtimeSrc' => asset('vendor/vforms/form-runtime.js'),
            ]);
        }

        return view('vforms::livewire.public-form', [
            'html' => $renderer->render($form, null, false, $this->channel === 'admin' ? 'admin' : 'public'),
            'formKey' => (string) $form->getKey(),
            'runtimeSrc' => asset('vendor/vforms/form-runtime.js'),
        ]);
    }

    private function resolveForm(): ?Form
    {
        if (filled($this->formId)) {
            $form = Form::query()->where('enabled', true)->whereKey($this->formId)->first();
        } elseif (filled($this->slug)) {
            $form = FormResolver::resolveEnabledBySlug((string) $this->slug, FormPublicLocale::default());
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
