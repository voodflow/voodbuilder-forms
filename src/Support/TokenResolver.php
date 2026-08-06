<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

use Illuminate\Support\Arr;

/**
 * Resolves {{dot.path}} tokens against a context bag.
 *
 * Context usually contains:
 *   fields / payload  — raw posted values
 *   resolved          — lookup enrichment (value, label, meta)
 *   meta              — request meta (page_path, locale…)
 *
 * Conditionals (processed before path tokens):
 *
 *   {{#if resolved.x.meta.status eq expired}}
 *   expired on {{resolved.x.meta.expires_at}}
 *   {{else}}
 *   expires on {{resolved.x.meta.expires_at}}
 *   {{/if}}
 *
 * Condition forms:
 *   {{#if path}}                  — truthy (is_true)
 *   {{#if path is_false}}
 *   {{#if path eq value}}
 *   {{#if path neq value}}
 *   Right may be a literal or another path (resolved.y.meta.z).
 */
final class TokenResolver
{
    /**
     * @param  array<string, mixed>  $context
     */
    public static function resolve(mixed $value, array $context): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        $value = self::resolveConditionals($value, $context);

        if (preg_match('/^\{\{\s*([^}]+?)\s*\}\}$/', $value, $m) === 1) {
            $inner = trim($m[1]);
            if (str_starts_with($inner, '#') || $inner === 'else' || str_starts_with($inner, '/')) {
                return '';
            }

            return Arr::get($context, $inner);
        }

        return preg_replace_callback(
            '/\{\{\s*([^}]+?)\s*\}\}/',
            static function (array $matches) use ($context): string {
                $inner = trim($matches[1]);
                if (str_starts_with($inner, '#') || $inner === 'else' || str_starts_with($inner, '/')) {
                    return '';
                }

                $resolved = Arr::get($context, $inner);

                if (is_scalar($resolved) || $resolved === null) {
                    return (string) ($resolved ?? '');
                }

                return json_encode($resolved, JSON_UNESCAPED_UNICODE) ?: '';
            },
            $value,
        ) ?? $value;
    }

    /**
     * Resolve a display template and collapse whitespace so authored line breaks
     * around {{#if}} do not split the public sentence.
     *
     * @param  array<string, mixed>  $context
     */
    public static function resolveDisplay(string $template, array $context): string
    {
        $resolved = self::resolve($template, $context);
        if (! is_string($resolved)) {
            if (is_scalar($resolved) || $resolved === null) {
                $resolved = (string) ($resolved ?? '');
            } else {
                $resolved = json_encode($resolved, JSON_UNESCAPED_UNICODE) ?: '';
            }
        }

        return trim(preg_replace('/\s+/u', ' ', $resolved) ?? $resolved);
    }

    /**
     * Expand {{#if …}}…{{else}}…{{/if}} blocks (non-nested; repeat until stable).
     *
     * @param  array<string, mixed>  $context
     */
    public static function resolveConditionals(string $value, array $context): string
    {
        $previous = null;
        $guard = 0;

        while ($previous !== $value && $guard < 20) {
            $previous = $value;
            $guard++;

            $value = preg_replace_callback(
                '/\{\{\s*#if\s+([^}]+?)\s*\}\}(.*?)\{\{\s*\/if\s*\}\}/s',
                static function (array $matches) use ($context): string {
                    $condition = trim($matches[1]);
                    $body = $matches[2];
                    $parts = preg_split('/\{\{\s*else\s*\}\}/', $body, 2);
                    $then = $parts[0] ?? '';
                    $else = $parts[1] ?? '';

                    return self::evaluateCondition($condition, $context) ? $then : $else;
                },
                $value,
            ) ?? $value;
        }

        return $value;
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public static function evaluateCondition(string $condition, array $context): bool
    {
        $condition = trim($condition);
        if ($condition === '') {
            return false;
        }

        // left [operator [right…]]
        if (preg_match('/^(\S+)(?:\s+(\S+)(?:\s+(.+))?)?$/u', $condition, $m) !== 1) {
            return false;
        }

        $leftPath = trim($m[1], " \t{}");
        $operator = isset($m[2]) ? Comparison::normalizeOperator($m[2]) : 'is_true';
        $rightRaw = isset($m[3]) ? trim($m[3]) : null;

        if ($operator === '') {
            $operator = 'is_true';
        }

        // Bare path with no operator → truthy check.
        if (! isset($m[2])) {
            $operator = 'is_true';
        }

        // Unary operators mistyped as "path is_true" still work via $m[2].
        $left = Arr::get($context, $leftPath);

        $right = null;
        if (Comparison::requiresRightOperand($operator)) {
            $right = self::resolveConditionOperand($rightRaw, $context);
        }

        return Comparison::evaluate($left, $operator, $right);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private static function resolveConditionOperand(?string $raw, array $context): mixed
    {
        if ($raw === null || $raw === '') {
            return null;
        }

        $raw = trim($raw, " \t\"'");

        // Path-like operand (resolved.x.meta.y / fields.name / today).
        if ($raw === 'today' || preg_match('/^(fields|resolved|form|payload|meta|item)\./', $raw) === 1) {
            return Arr::get($context, $raw);
        }

        if (preg_match('/^\{\{\s*([^}]+?)\s*\}\}$/', $raw, $m) === 1) {
            return Arr::get($context, trim($m[1]));
        }

        if (is_numeric($raw)) {
            return str_contains($raw, '.') ? (float) $raw : (int) $raw;
        }

        $lower = strtolower($raw);
        if (in_array($lower, ['true', 'false', 'null'], true)) {
            return match ($lower) {
                'true' => true,
                'false' => false,
                default => null,
            };
        }

        return $raw;
    }
}
