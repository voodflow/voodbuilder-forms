<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

use Illuminate\Http\Request;
use Voodflow\Vforms\Enums\SubmissionSource;
use Voodflow\Vforms\Models\Form;
use Voodflow\Vforms\Models\FormEmbedToken;

/**
 * Resolves compilation source for analytics and submission persistence.
 *
 * @phpstan-type ResolvedSource array{
 *     source: SubmissionSource,
 *     embed_token: ?FormEmbedToken,
 *     embed_origin: ?string
 * }
 */
final class SubmissionSourceResolver
{
    /**
     * @return ResolvedSource
     */
    public static function resolve(Request $request, Form $form): array
    {
        $mode = (string) $request->attributes->get('vforms_mode', 'public');
        $clientSource = self::readClientSource($request);
        $plainToken = self::readEmbedToken($request);
        $pagePath = (string) ($request->input('_page_path') ?? $request->input('page_path') ?? '');
        $pathLooksEmbed = preg_match('#/forms/[^/]+/embed(?:/|\?|$)#', $pagePath) === 1;
        $pathLooksView = preg_match('#/forms/[^/]+/view(?:/|\?|$)#', $pagePath) === 1;

        if ($mode === 'admin') {
            return self::pack(SubmissionSource::Admin);
        }

        $wantsEmbed = $clientSource === SubmissionSource::Embed
            || $pathLooksEmbed
            || ($clientSource === null && filled($plainToken));

        if ($wantsEmbed) {
            $token = EmbedTokenGuard::assertTokenForSubmit($form, $plainToken);

            return self::pack(
                SubmissionSource::Embed,
                $token,
                EmbedOriginAllowlist::normalize($token->allowed_origin),
            );
        }

        if ($clientSource instanceof SubmissionSource) {
            return self::pack($clientSource);
        }

        if ($pathLooksView) {
            return self::pack(SubmissionSource::Site);
        }

        return self::pack(SubmissionSource::Voodbuilder);
    }

    /**
     * @return ResolvedSource
     */
    private static function pack(
        SubmissionSource $source,
        ?FormEmbedToken $token = null,
        ?string $embedOrigin = null,
    ): array {
        return [
            'source' => $source,
            'embed_token' => $token,
            'embed_origin' => $embedOrigin,
        ];
    }

    private static function readClientSource(Request $request): ?SubmissionSource
    {
        $raw = $request->input('_source') ?? $request->input('source');
        if (! is_string($raw) || $raw === '') {
            return null;
        }

        return SubmissionSource::tryFrom(mb_strtolower(trim($raw)));
    }

    private static function readEmbedToken(Request $request): ?string
    {
        $raw = $request->input('_embed_token') ?? $request->input('embed_token');

        return is_string($raw) ? $raw : null;
    }
}
