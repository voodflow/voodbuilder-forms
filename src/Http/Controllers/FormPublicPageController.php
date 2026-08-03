<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Voodflow\Vforms\Models\Form;
use Voodflow\Vforms\Support\EmbedFramingHeaders;
use Voodflow\Vforms\Support\EmbedOriginAllowlist;
use Voodflow\Vforms\Support\FormAccess;
use Voodflow\Vforms\Support\FormRenderer;

/**
 * Same-origin HTML pages for standalone fill and iframe embed.
 *
 * API endpoints remain on FormRuntimeController (CSRF, same-origin, throttle).
 */
final class FormPublicPageController
{
    public function view(Request $request, string $form, FormRenderer $renderer): Response
    {
        return $this->page($request, $form, $renderer, mode: 'view');
    }

    public function embed(Request $request, string $form, FormRenderer $renderer): Response
    {
        return $this->page($request, $form, $renderer, mode: 'embed');
    }

    private function page(Request $request, string $formKey, FormRenderer $renderer, string $mode): Response
    {
        $form = $this->resolveForm($formKey);
        abort_unless($form !== null && FormAccess::allowsPublicRuntime($form), 404);

        $allowed = EmbedOriginAllowlist::fromForm($form);
        EmbedOriginAllowlist::assertParentAllowed($request, $allowed);

        $html = $renderer->render($form, null, false, 'public');

        $response = response()->view('vforms::public.form-page', [
            'mode' => $mode,
            'title' => (string) $form->name,
            'html' => $html,
            'runtimeSrc' => asset('vendor/vforms/form-runtime.js'),
            'formId' => (string) $form->getKey(),
            'csrf' => (string) csrf_token(),
            'formName' => (string) $form->name,
        ]);

        return EmbedFramingHeaders::apply($response, $form);
    }

    private function resolveForm(string $key): ?Form
    {
        $key = trim($key);
        if ($key === '' || mb_strlen($key) > 191) {
            return null;
        }

        // Prefer slug for integrator DX; UUID still works (HasUuids).
        if (Str::isUuid($key)) {
            $byId = Form::query()->where('enabled', true)->whereKey($key)->first();
            if ($byId instanceof Form) {
                return $byId;
            }
        }

        return Form::query()->where('enabled', true)->where('slug', $key)->first();
    }
}
