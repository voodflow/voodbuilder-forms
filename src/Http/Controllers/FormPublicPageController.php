<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Voodflow\Vforms\Models\Form;
use Voodflow\Vforms\Support\EmbedFramingHeaders;
use Voodflow\Vforms\Support\EmbedOriginAllowlist;
use Voodflow\Vforms\Support\EmbedTokenGuard;
use Voodflow\Vforms\Support\FormAccess;
use Voodflow\Vforms\Support\FormAccessControl;
use Voodflow\Vforms\Support\FormPublicLocale;
use Voodflow\Vforms\Support\FormPublicTheme;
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
        abort_unless(FormAccessControl::allowsFill($form, $request->user()), 403);

        FormPublicLocale::apply($request);

        $embedToken = null;
        if ($mode === 'embed') {
            $embedToken = EmbedTokenGuard::assertEmbedPageAllowed(
                $request,
                $form,
                $request->query('embed_token'),
            );
            $allowed = [EmbedOriginAllowlist::normalize($embedToken->allowed_origin)];
            $allowed = array_values(array_filter($allowed));
            EmbedOriginAllowlist::assertParentAllowed($request, $allowed);
        } else {
            $allowed = EmbedOriginAllowlist::fromForm($form);
            EmbedOriginAllowlist::assertParentAllowed($request, $allowed);
        }

        $html = $renderer->render($form, null, false, 'public');
        $theme = FormPublicTheme::fromRequest($request);

        $response = response()->view('vforms::public.form-page', [
            'mode' => $mode,
            'title' => (string) $form->name,
            'html' => $html,
            'runtimeSrc' => asset('vendor/vforms/form-runtime.js'),
            'formId' => (string) $form->getKey(),
            'csrf' => (string) csrf_token(),
            'formName' => (string) $form->name,
            'source' => $mode === 'embed' ? 'embed' : 'site',
            'embedToken' => $embedToken?->token,
            'theme' => $theme,
            'themeCss' => FormPublicTheme::styleBlock($theme),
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
