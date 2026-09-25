<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

use Symfony\Component\HttpFoundation\Response;
use Voodflow\Vforms\Models\Form;

/**
 * Apply CSP frame-ancestors (+ optional X-Frame-Options) on public form HTML pages.
 */
final class EmbedFramingHeaders
{
    public static function apply(Response $response, Form $form): Response
    {
        $allowed = EmbedOriginAllowlist::fromForm($form);
        $frameAncestors = EmbedOriginAllowlist::frameAncestorsValue($allowed);

        $csp = "frame-ancestors {$frameAncestors}";
        $existing = $response->headers->get('Content-Security-Policy');
        if (is_string($existing) && $existing !== '' && ! str_contains(strtolower($existing), 'frame-ancestors')) {
            $response->headers->set('Content-Security-Policy', rtrim($existing, ';') . '; ' . $csp);
        } elseif (! is_string($existing) || $existing === '') {
            $response->headers->set('Content-Security-Policy', $csp);
        }

        $xfo = EmbedOriginAllowlist::xFrameOptions($allowed);
        if ($xfo !== null) {
            $response->headers->set('X-Frame-Options', $xfo);
        } else {
            $response->headers->remove('X-Frame-Options');
        }

        return $response;
    }
}
