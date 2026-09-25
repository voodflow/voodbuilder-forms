<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

use Carbon\Carbon;
use Carbon\Exceptions\InvalidFormatException;

/**
 * Server-side formula evaluation for calculated fields (never trust client values).
 *
 * Supported:
 *   - Token refs: {{fields.qty}}, {{fields.birth_date}}
 *   - Functions: sum(a, b, …), age(date), min(…), max(…)
 *   - Arithmetic after token substitution: {{fields.a}} + {{fields.b}} * 2
 */
final class CalculatedFieldEngine
{
    /**
     * @param  array<string, mixed>  $context  fields/payload/resolved/meta bag
     */
    public static function evaluate(string $formula, array $context): ?string
    {
        $formula = trim($formula);
        if ($formula === '') {
            return null;
        }

        $resolved = self::resolveFunctions($formula, $context);
        $resolved = self::resolveTokens($resolved, $context);
        $resolved = trim($resolved);

        if ($resolved === '') {
            return null;
        }

        if (self::looksNumeric($resolved)) {
            return self::formatNumber((float) $resolved);
        }

        if (preg_match('/^[\d\s+\-*\/().]+$/', $resolved) === 1) {
            $num = self::evaluateArithmetic($resolved);
            if ($num !== null) {
                return self::formatNumber($num);
            }
        }

        return $resolved;
    }

    /**
     * Apply all calculated fields in schema order onto the payload.
     *
     * @param  list<array<string, mixed>>  $fields
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $resolved
     * @return array<string, mixed>
     */
    public static function applyToPayload(array $fields, array $payload, array $resolved = []): array
    {
        $context = [
            'fields' => $payload,
            'payload' => $payload,
            'resolved' => $resolved,
        ];

        foreach ($fields as $field) {
            if (! is_array($field) || (string) ($field['type'] ?? '') !== 'calculated') {
                continue;
            }
            $name = trim((string) ($field['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $formula = trim((string) ($field['formula'] ?? ''));
            if ($formula === '') {
                continue;
            }

            $value = self::evaluate($formula, $context);
            if ($value !== null) {
                $payload[$name] = $value;
                $context['fields'][$name] = $value;
                $context['payload'][$name] = $value;
            }
        }

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private static function resolveFunctions(string $formula, array $context): string
    {
        return (string) preg_replace_callback(
            '/\b(sum|min|max|age)\s*\(([^)]*)\)/i',
            static function (array $m) use ($context): string {
                $fn = strtolower($m[1]);
                $args = self::splitArgs($m[2]);
                $values = [];
                foreach ($args as $arg) {
                    $arg = trim($arg);
                    if ($arg === '') {
                        continue;
                    }
                    $val = TokenResolver::resolve($arg, $context);
                    if ($fn === 'age') {
                        return (string) self::ageFromDate($val);
                    }
                    if (is_numeric($val)) {
                        $values[] = (float) $val;
                    } elseif (is_string($val) && is_numeric(trim($val))) {
                        $values[] = (float) trim($val);
                    }
                }

                if ($values === []) {
                    return '0';
                }

                return match ($fn) {
                    'sum' => (string) array_sum($values),
                    'min' => (string) min($values),
                    'max' => (string) max($values),
                    default => '0',
                };
            },
            $formula,
        );
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private static function resolveTokens(string $formula, array $context): string
    {
        return (string) preg_replace_callback(
            '/\{\{\s*([^}]+?)\s*\}\}/',
            static function (array $m) use ($context): string {
                $val = TokenResolver::resolve('{{' . trim($m[1]) . '}}', $context);
                if ($val === null || $val === '') {
                    return '0';
                }
                if (is_bool($val)) {
                    return $val ? '1' : '0';
                }
                if (is_numeric($val)) {
                    return (string) $val;
                }

                return (string) $val;
            },
            $formula,
        );
    }

    /**
     * @return list<string>
     */
    private static function splitArgs(string $raw): array
    {
        if (trim($raw) === '') {
            return [];
        }

        $parts = [];
        $current = '';
        $depth = 0;
        $len = strlen($raw);
        for ($i = 0; $i < $len; $i++) {
            $ch = $raw[$i];
            if ($ch === '(') {
                $depth++;
                $current .= $ch;

                continue;
            }
            if ($ch === ')') {
                $depth = max(0, $depth - 1);
                $current .= $ch;

                continue;
            }
            if ($ch === ',' && $depth === 0) {
                $parts[] = $current;
                $current = '';

                continue;
            }
            $current .= $ch;
        }
        if ($current !== '') {
            $parts[] = $current;
        }

        return $parts;
    }

    private static function ageFromDate(mixed $value): int
    {
        if ($value === null || $value === '') {
            return 0;
        }

        try {
            return Carbon::parse((string) $value)->age;
        } catch (InvalidFormatException) {
            return 0;
        }
    }

    private static function looksNumeric(string $value): bool
    {
        return is_numeric($value);
    }

    private static function formatNumber(float $num): string
    {
        if (abs($num - round($num)) < 0.0000001) {
            return (string) (int) round($num);
        }

        return rtrim(rtrim(number_format($num, 4, '.', ''), '0'), '.');
    }

    private static function evaluateArithmetic(string $expr): ?float
    {
        $expr = preg_replace('/\s+/', '', $expr) ?? '';
        if ($expr === '' || preg_match('/^[+\-*\/.()0-9]+$/', $expr) !== 1) {
            return null;
        }

        try {
            $tokens = self::tokenizeArithmetic($expr);
            $pos = 0;
            $result = self::parseAddSub($tokens, $pos);
            if ($pos !== count($tokens)) {
                return null;
            }

            return is_finite($result) ? $result : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @return list<string>
     */
    private static function tokenizeArithmetic(string $expr): array
    {
        $tokens = [];
        $len = strlen($expr);
        for ($i = 0; $i < $len; $i++) {
            $ch = $expr[$i];
            if (ctype_digit($ch) || $ch === '.') {
                $num = $ch;
                while ($i + 1 < $len && (ctype_digit($expr[$i + 1]) || $expr[$i + 1] === '.')) {
                    $num .= $expr[++$i];
                }
                $tokens[] = $num;

                continue;
            }
            if (in_array($ch, ['+', '-', '*', '/', '(', ')'], true)) {
                $tokens[] = $ch;
            }
        }

        return $tokens;
    }

    /**
     * @param  list<string>  $tokens
     */
    private static function parseAddSub(array $tokens, int &$pos): float
    {
        $left = self::parseMulDiv($tokens, $pos);
        while ($pos < count($tokens) && in_array($tokens[$pos], ['+', '-'], true)) {
            $op = $tokens[$pos++];
            $right = self::parseMulDiv($tokens, $pos);
            $left = $op === '+' ? $left + $right : $left - $right;
        }

        return $left;
    }

    /**
     * @param  list<string>  $tokens
     */
    private static function parseMulDiv(array $tokens, int &$pos): float
    {
        $left = self::parseUnary($tokens, $pos);
        while ($pos < count($tokens) && in_array($tokens[$pos], ['*', '/'], true)) {
            $op = $tokens[$pos++];
            $right = self::parseUnary($tokens, $pos);
            if ($op === '/' && abs($right) < 0.0000001) {
                throw new \RuntimeException('division by zero');
            }
            $left = $op === '*' ? $left * $right : $left / $right;
        }

        return $left;
    }

    /**
     * @param  list<string>  $tokens
     */
    private static function parseUnary(array $tokens, int &$pos): float
    {
        if ($pos < count($tokens) && $tokens[$pos] === '-') {
            $pos++;

            return -self::parseUnary($tokens, $pos);
        }
        if ($pos < count($tokens) && $tokens[$pos] === '+') {
            $pos++;
        }
        if ($pos < count($tokens) && $tokens[$pos] === '(') {
            $pos++;
            $val = self::parseAddSub($tokens, $pos);
            if ($pos >= count($tokens) || $tokens[$pos] !== ')') {
                throw new \RuntimeException('missing )');
            }
            $pos++;

            return $val;
        }
        if ($pos >= count($tokens) || ! is_numeric($tokens[$pos])) {
            throw new \RuntimeException('expected number');
        }

        return (float) $tokens[$pos++];
    }
}
