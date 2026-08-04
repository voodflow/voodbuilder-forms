<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

/**
 * Builds autocomplete token strings for Checks / gates Left & Right operands.
 *
 * Tokens match {@see TokenResolver} paths against CheckEngine context:
 * fields/payload, resolved.{field}.{value|label|meta.*}, form.*, meta.*.
 *
 * Filament Selects show human labels; stored values stay as {{…}} tokens.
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
        return array_keys(self::labeledForSchemaFields($fields, $metaKeysForSource));
    }

    /**
     * Human-readable options for Filament Selects (token => label).
     *
     * @param  list<array<string, mixed>>|array<int|string, mixed>  $fields
     * @param  (callable(string): list<string>)|null  $metaKeysForSource
     * @return array<string, string>
     */
    public static function labeledForSchemaFields(array $fields, ?callable $metaKeysForSource = null): array
    {
        $options = [
            'today' => FormsLang::get('checks.tokens.today', 'Today'),
            '{{form.slug}}' => FormsLang::get('checks.tokens.form_slug', 'Form · slug'),
            '{{form.name}}' => FormsLang::get('checks.tokens.form_name', 'Form · name'),
            '{{form.id}}' => FormsLang::get('checks.tokens.form_id', 'Form · id'),
        ];

        foreach ($fields as $field) {
            if (! is_array($field)) {
                continue;
            }

            $name = trim((string) ($field['name'] ?? ''));
            if ($name === '' || ! preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $name)) {
                continue;
            }

            $label = trim((string) ($field['label'] ?? ''));
            $fieldTitle = $label !== '' ? $label : $name;

            // Plain field value: show only the field label (e.g. "Continua comunque").
            $options['{{fields.'.$name.'}}'] = $fieldTitle;

            $sourceKey = trim((string) ($field['data_source'] ?? ''));
            if ($sourceKey === '') {
                continue;
            }

            $options['{{resolved.'.$name.'.value}}'] = FormsLang::get(
                'checks.tokens.resolved_value',
                ':title · value',
                ['title' => $fieldTitle],
            );
            $options['{{resolved.'.$name.'.label}}'] = FormsLang::get(
                'checks.tokens.resolved_label',
                ':title · label',
                ['title' => $fieldTitle],
            );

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

                $options['{{resolved.'.$name.'.meta.'.$metaKey.'}}'] = FormsLang::get(
                    'checks.tokens.resolved_meta',
                    ':title · :meta',
                    ['title' => $fieldTitle, 'meta' => self::metaLabel($metaKey)],
                );
            }
        }

        return $options;
    }

    /**
     * Best-effort label when a stored token is missing from the current options list.
     *
     * @param  list<array<string, mixed>>  $fields
     */
    public static function labelForToken(string $token, array $fields = []): string
    {
        $token = trim($token);
        if ($token === '') {
            return $token;
        }

        $labeled = self::labeledForSchemaFields($fields);
        if (isset($labeled[$token])) {
            return $labeled[$token];
        }

        if (preg_match('/^\{\{\s*fields\.([A-Za-z_][A-Za-z0-9_]*)\s*\}\}$/', $token, $m)) {
            foreach ($fields as $field) {
                if (! is_array($field) || (string) ($field['name'] ?? '') !== $m[1]) {
                    continue;
                }
                $label = trim((string) ($field['label'] ?? ''));

                return $label !== '' ? $label : $m[1];
            }

            return $m[1];
        }

        if (preg_match('/^\{\{\s*resolved\.([A-Za-z_][A-Za-z0-9_]*)\.meta\.([A-Za-z_][A-Za-z0-9_]*)\s*\}\}$/', $token, $m)) {
            $fieldTitle = $m[1];
            foreach ($fields as $field) {
                if (is_array($field) && (string) ($field['name'] ?? '') === $m[1]) {
                    $label = trim((string) ($field['label'] ?? ''));
                    if ($label !== '') {
                        $fieldTitle = $label;
                    }
                    break;
                }
            }

            return $fieldTitle.' · '.self::metaLabel($m[2]);
        }

        return $token;
    }

    public static function metaLabel(string $metaKey): string
    {
        return FormsLang::get(
            'checks.meta.'.$metaKey,
            match ($metaKey) {
                'training_level' => 'Training level',
                'training_valid' => 'Training valid',
                'training_expires_at' => 'Training expiry',
                'required_level' => 'Required level',
                default => $metaKey,
            },
        );
    }
}
