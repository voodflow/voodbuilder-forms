<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

/**
 * Builds autocomplete token strings for Checks / gates Left & Right operands.
 *
 * Tokens match {@see TokenResolver} paths against CheckEngine context:
 * fields/payload, resolved.{field}.{value|label|meta.*}, form.*, meta.*.
 */
final class CheckTokenSuggestions
{
    /**
     * @param  list<array<string, mixed>>|array<int|string, mixed>  $fields  Form schema fields
     * @param  (callable(string): list<string>)|null  $metaKeysForSource  slug/id → meta keys
     * @return list<string>
     */
    public static function forSchemaFields(array $fields, ?callable $metaKeysForSource = null): array
    {
        $tokens = [
            '{{form.slug}}',
            '{{form.name}}',
            '{{form.id}}',
        ];

        foreach ($fields as $field) {
            if (! is_array($field)) {
                continue;
            }

            $name = trim((string) ($field['name'] ?? ''));
            if ($name === '' || ! preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $name)) {
                continue;
            }

            $tokens[] = '{{fields.'.$name.'}}';
            $tokens[] = '{{payload.'.$name.'}}';

            $sourceKey = trim((string) ($field['data_source'] ?? ''));
            if ($sourceKey === '') {
                continue;
            }

            $tokens[] = '{{resolved.'.$name.'.value}}';
            $tokens[] = '{{resolved.'.$name.'.label}}';

            $metaKeys = [];
            $metaPaths = $field['meta_paths'] ?? null;
            if (is_array($metaPaths)) {
                foreach (array_keys($metaPaths) as $key) {
                    $metaKeys[] = (string) $key;
                }
            }

            if ($metaKeysForSource !== null) {
                $fromSource = $metaKeysForSource($sourceKey);
                if (is_array($fromSource)) {
                    foreach ($fromSource as $key) {
                        $metaKeys[] = (string) $key;
                    }
                }
            }

            foreach (array_unique($metaKeys) as $metaKey) {
                $metaKey = trim($metaKey);
                if ($metaKey === '' || ! preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $metaKey)) {
                    continue;
                }

                $tokens[] = '{{resolved.'.$name.'.meta.'.$metaKey.'}}';
            }
        }

        return array_values(array_unique($tokens));
    }
}
