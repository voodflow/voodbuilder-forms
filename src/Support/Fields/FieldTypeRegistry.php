<?php

declare(strict_types=1);

namespace Voodflow\VoodbuilderForms\Support\Fields;

use Voodflow\VoodbuilderForms\Enums\FormFieldType;

/**
 * Thin registry over built-in FormFieldType cases + host-registered custom types.
 *
 * Custom types are registered from the host app (or another plugin) via
 * FieldTypeRegistry::register() — Forms stays agnostic of companions.
 */
final class FieldTypeRegistry
{
    /** @var array<string, array{label: string, category: string, supports_data_source: bool}> */
    private array $custom = [];

    public function register(string $type, string $label, string $category = 'custom', bool $supportsDataSource = false): void
    {
        $key = strtolower(trim($type));
        if ($key === '' || ! preg_match('/^[a-z0-9_-]{1,32}$/', $key)) {
            return;
        }

        $this->custom[$key] = [
            'label' => $label,
            'category' => $category,
            'supports_data_source' => $supportsDataSource,
        ];
    }

    public function has(string $type): bool
    {
        $type = strtolower(trim($type));

        if (FormFieldType::tryFrom($type) !== null) {
            return true;
        }

        return isset($this->custom[$type]);
    }

    public function supportsDataSource(string $type): bool
    {
        $enum = FormFieldType::tryFrom(strtolower(trim($type)));
        if ($enum !== null) {
            return $enum->supportsDataSource();
        }

        return (bool) ($this->custom[strtolower(trim($type))]['supports_data_source'] ?? false);
    }

    /**
     * @return array<string, string> value => label
     */
    public function options(): array
    {
        $out = FormFieldType::options();

        foreach ($this->custom as $type => $meta) {
            $out[$type] = $meta['label'];
        }

        return $out;
    }
}
