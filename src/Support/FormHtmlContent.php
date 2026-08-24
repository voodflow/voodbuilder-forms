<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

/**
 * Safe HTML for display-only {@see FormFieldType::Html} blocks (admin-authored).
 */
final class FormHtmlContent
{
    private const ALLOWED_TAGS = '<p><br><strong><b><em><i><u><a><ul><ol><li><h2><h3><h4><span><div><small>';

    /**
     * @param  array<string, mixed>  $field
     */
    public static function fromField(array $field): string
    {
        $raw = (string) ($field['content'] ?? '');
        if ($raw === '') {
            $raw = (string) ($field['default'] ?? '');
        }
        if ($raw === '') {
            $raw = (string) ($field['help'] ?? '');
        }

        return self::sanitize($raw);
    }

    public static function sanitize(string $html): string
    {
        $html = trim($html);
        if ($html === '') {
            return '';
        }

        $html = preg_replace('#<(script|style|iframe|object|embed|link|meta)[^>]*>.*?</\1>#is', '', $html) ?? '';
        $html = preg_replace('#<(script|style|iframe|object|embed|link|meta)[^>]*/?>#is', '', $html) ?? '';
        $html = strip_tags($html, self::ALLOWED_TAGS);
        $html = preg_replace('/\s+on\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html) ?? '';
        $html = preg_replace('/\s(href|src)\s*=\s*([\'"])\s*javascript:[^\'"]*\2/i', ' $1="#"', $html) ?? '';

        return trim($html);
    }
}
