<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support\Rendering;

use Voodflow\Vforms\Models\Form;
use Voodflow\Vforms\Support\Fields\FieldTypeRegistry;

/**
 * HTML injection hooks around FormRenderer output.
 *
 * Callbacks may return HTML strings (concatenated in registration order)
 * or null/void. Exceptions are not caught — keep handlers pure/safe.
 *
 * Same registry pattern as {@see FieldTypeRegistry}.
 */
final class RendererHooks
{
    public const BEFORE_FORM = 'before_form';

    public const AFTER_FORM = 'after_form';

    public const BEFORE_FIELD = 'before_field';

    public const AFTER_FIELD = 'after_field';

    public const BEFORE_ACTIONS = 'before_actions';

    public const AFTER_ACTIONS = 'after_actions';

    /** @var array<string, list<callable>> */
    private array $hooks = [];

    public function register(string $hook, callable $callback): void
    {
        $hook = strtolower(trim($hook));
        if ($hook === '' || ! preg_match('/^[a-z0-9_]{1,40}$/', $hook)) {
            return;
        }

        $this->hooks[$hook][] = $callback;
    }

    public function beforeForm(callable $callback): void
    {
        $this->register(self::BEFORE_FORM, $callback);
    }

    public function afterForm(callable $callback): void
    {
        $this->register(self::AFTER_FORM, $callback);
    }

    public function beforeField(callable $callback): void
    {
        $this->register(self::BEFORE_FIELD, $callback);
    }

    public function afterField(callable $callback): void
    {
        $this->register(self::AFTER_FIELD, $callback);
    }

    public function beforeActions(callable $callback): void
    {
        $this->register(self::BEFORE_ACTIONS, $callback);
    }

    public function afterActions(callable $callback): void
    {
        $this->register(self::AFTER_ACTIONS, $callback);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public function run(string $hook, array $context = []): string
    {
        $hook = strtolower(trim($hook));
        $callbacks = $this->hooks[$hook] ?? [];
        if ($callbacks === []) {
            return '';
        }

        $parts = [];
        foreach ($callbacks as $callback) {
            $result = $callback($context);
            if (is_string($result) && $result !== '') {
                $parts[] = $result;
            }
        }

        return implode('', $parts);
    }

    /**
     * @param  array<string, mixed>  $schema
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    public function formContext(Form $form, array $schema, array $extra = []): array
    {
        return array_merge([
            'form' => $form,
            'schema' => $schema,
            'settings' => is_array($schema['settings'] ?? null) ? $schema['settings'] : [],
        ], $extra);
    }

    /**
     * @param  array<string, mixed>  $field
     * @param  array<string, mixed>  $schema
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    public function fieldContext(Form $form, array $field, array $schema, array $extra = []): array
    {
        return array_merge($this->formContext($form, $schema, $extra), [
            'field' => $field,
            'field_name' => (string) ($field['name'] ?? ''),
            'field_type' => (string) ($field['type'] ?? 'text'),
        ]);
    }

    public function flush(): void
    {
        $this->hooks = [];
    }
}
