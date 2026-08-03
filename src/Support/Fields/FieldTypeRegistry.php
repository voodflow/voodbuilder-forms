<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support\Fields;

use Voodflow\Vforms\Enums\FormFieldType;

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
        return $this->dataSourceModes($type) !== [];
    }

    /**
     * @return array<string, string> mode => label
     */
    public function dataSourceModes(string $type): array
    {
        $type = strtolower(trim($type));
        $enum = FormFieldType::tryFrom($type);
        if ($enum !== null) {
            return $enum->dataSourceModes();
        }

        if (! ($this->custom[$type]['supports_data_source'] ?? false)) {
            return [];
        }

        // Custom input-like types: lookup + search (not select options).
        return array_intersect_key(
            FormFieldType::dataSourceModeLabels(),
            array_flip(['lookup', 'search']),
        );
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
