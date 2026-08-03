<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

use Illuminate\Http\Request;
use Voodflow\Vforms\Models\Form;
use Voodflow\Vforms\Models\FormEmbedToken;

/**
 * Validates per-embed tokens (one token ↔ one allowed parent origin).
 */
final class EmbedTokenGuard
{
    public static function findEnabled(Form $form, ?string $plainToken): ?FormEmbedToken
    {
        $token = is_string($plainToken) ? trim($plainToken) : '';
        if ($token === '' || mb_strlen($token) > 64) {
            return null;
        }

        if (! preg_match('/^[a-zA-Z0-9_-]{16,64}$/', $token)) {
            return null;
        }

        /** @var FormEmbedToken|null $row */
        $row = FormEmbedToken::query()
            ->where('form_id', $form->getKey())
            ->where('token', $token)
            ->where('enabled', true)
            ->first();

        return $row instanceof FormEmbedToken ? $row : null;
    }

    /**
     * @return list<string>
     */
    public static function enabledOriginsForForm(Form $form): array
    {
        $origins = FormEmbedToken::query()
            ->where('form_id', $form->getKey())
            ->where('enabled', true)
            ->pluck('allowed_origin')
            ->all();

        return EmbedOriginAllowlist::normalizeList($origins);
    }

    /**
     * Abort unless the token exists and the detectable parent matches its origin.
     */
    public static function assertEmbedPageAllowed(Request $request, Form $form, ?string $plainToken): FormEmbedToken
    {
        $row = self::findEnabled($form, $plainToken);
        if ($row === null) {
            abort(403, 'A valid embed token is required.');
        }

        $allowedOrigin = EmbedOriginAllowlist::normalize($row->allowed_origin);
        if ($allowedOrigin === null) {
            abort(403, 'Embed token origin is invalid.');
        }

        $parent = EmbedOriginAllowlist::detectParentOrigin($request);
        $app = EmbedOriginAllowlist::appOrigin();

        // Same-origin preview (admin testing the embed URL) is allowed.
        if ($parent !== null && $app !== null && hash_equals($app, $parent)) {
            return $row;
        }

        if ($parent === null) {
            // No detectable parent — CSP still restricts framing; allow first paint.
            return $row;
        }

        if (! hash_equals($allowedOrigin, $parent)) {
            abort(403, 'Embedding origin does not match this token.');
        }

        return $row;
    }

    public static function assertTokenForSubmit(Form $form, ?string $plainToken): FormEmbedToken
    {
        $row = self::findEnabled($form, $plainToken);
        if ($row === null) {
            abort(403, 'A valid embed token is required for this submission.');
        }

        return $row;
    }
}
