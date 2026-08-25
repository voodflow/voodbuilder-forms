<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support\Rules;

use Voodflow\Vforms\Support\Fields\FieldTypeRegistry;

/**
 * Registry for form-rule THEN/ELSE action types.
 *
 * Built-ins (block, warn, show_message, trigger_workflow) stay owned by
 * FormRuleAst / CheckEngine. Hosts register custom types via register() —
 * same pattern as {@see FieldTypeRegistry}.
 *
 * Handlers receive a context bag and must not throw into the submit path
 * (catch + log inside the handler when calling external services).
 */
final class RuleActionRegistry
{
    public const BUILTIN_BLOCK = 'block';

    public const BUILTIN_WARN = 'warn';

    public const BUILTIN_SHOW_MESSAGE = 'show_message';

    public const BUILTIN_TRIGGER_WORKFLOW = 'trigger_workflow';

    /** @var list<string> */
    public const BUILTINS = [
        self::BUILTIN_BLOCK,
        self::BUILTIN_WARN,
        self::BUILTIN_SHOW_MESSAGE,
        self::BUILTIN_TRIGGER_WORKFLOW,
    ];

    /**
     * @var array<string, array{
     *     label: string,
     *     severity: 'block'|'warn'|'pass',
     *     handler: (callable(array<string, mixed>): void)|null
     * }>
     */
    private array $custom = [];

    /**
     * @param  (callable(array<string, mixed>): void)|null  $handler
     */
    public function register(
        string $type,
        string $label,
        string $severity = 'pass',
        ?callable $handler = null,
    ): void {
        $key = strtolower(trim($type));
        if ($key === '' || ! preg_match('/^[a-z0-9_-]{1,32}$/', $key)) {
            return;
        }

        if (in_array($key, self::BUILTINS, true)) {
            return;
        }

        $severity = match (strtolower(trim($severity))) {
            'block' => 'block',
            'warn' => 'warn',
            default => 'pass',
        };

        $this->custom[$key] = [
            'label' => $label !== '' ? $label : $key,
            'severity' => $severity,
            'handler' => $handler,
        ];
    }

    public function has(string $type): bool
    {
        $type = strtolower(trim($type));

        return in_array($type, self::BUILTINS, true) || isset($this->custom[$type]);
    }

    public function isCustom(string $type): bool
    {
        return isset($this->custom[strtolower(trim($type))]);
    }

    public function isBuiltin(string $type): bool
    {
        return in_array(strtolower(trim($type)), self::BUILTINS, true);
    }

    /**
     * Severity contribution when this action fires (custom types only).
     *
     * @return 'block'|'warn'|'pass'|null
     */
    public function severity(string $type): ?string
    {
        $type = strtolower(trim($type));
        if (! isset($this->custom[$type])) {
            return null;
        }

        return $this->custom[$type]['severity'];
    }

    /**
     * @return array<string, string> value => label (built-ins + custom)
     */
    public function options(): array
    {
        $out = [
            self::BUILTIN_BLOCK => 'Block',
            self::BUILTIN_WARN => 'Warn',
            self::BUILTIN_SHOW_MESSAGE => 'Show message',
            self::BUILTIN_TRIGGER_WORKFLOW => 'Trigger workflow',
        ];

        foreach ($this->custom as $type => $meta) {
            $out[$type] = $meta['label'];
        }

        return $out;
    }

    /**
     * @return array<string, string> custom types only
     */
    public function customOptions(): array
    {
        $out = [];
        foreach ($this->custom as $type => $meta) {
            $out[$type] = $meta['label'];
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public function run(string $type, array $context): void
    {
        $type = strtolower(trim($type));
        $handler = $this->custom[$type]['handler'] ?? null;
        if (! is_callable($handler)) {
            return;
        }

        $handler($context);
    }
}
