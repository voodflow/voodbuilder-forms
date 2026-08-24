<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

/**
 * fill_map is stored as target_field => meta_key. The field editor may hydrate
 * a Repeater (UUID map or list of {key,value} / {target,meta} rows).
 */
final class FillMap
{
    /**
     * @return array<string, string>
     */
    public static function toAssoc(mixed $state): array
    {
        if (! is_array($state) || $state === []) {
            return [];
        }

        $out = [];
        foreach ($state as $key => $item) {
            if (is_array($item)) {
                $target = trim((string) ($item['key'] ?? $item['target'] ?? ''));
                $meta = trim((string) ($item['value'] ?? $item['meta'] ?? ''));
                if ($target !== '' && $meta !== '') {
                    $out[$target] = $meta;
                }

                continue;
            }

            if (is_scalar($key) && is_scalar($item)) {
                $target = trim((string) $key);
                $meta = trim((string) $item);
                if ($target !== '' && $meta !== '') {
                    $out[$target] = $meta;
                }
            }
        }

        return $out;
    }

    /**
     * @return list<array{key: string, value: string}>
     */
    public static function toRepeaterItems(mixed $state): array
    {
        $items = [];
        foreach (self::toAssoc($state) as $target => $meta) {
            $items[] = [
                'key' => $target,
                'value' => $meta,
            ];
        }

        return $items;
    }

    /**
     * Assoc map vs Repeater rows (UUID-keyed or list).
     */
    public static function looksLikeAssoc(mixed $state): bool
    {
        if (! is_array($state) || $state === []) {
            return false;
        }

        $first = $state[array_key_first($state)];

        return ! is_array($first);
    }
}
