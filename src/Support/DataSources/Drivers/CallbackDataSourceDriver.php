<?php

declare(strict_types=1);

namespace Voodflow\VoodbuilderForms\Support\DataSources\Drivers;

use Voodflow\VoodbuilderForms\Support\DataSources\Contracts\DataSourceDriverInterface;

/**
 * Invokes a named host callback registered in config or DataSourceManager.
 *
 * Config: { "callback": "users-by-email" }
 * Callback signature: fn(array $params, array $config): list<array{value,label,meta}>
 */
final class CallbackDataSourceDriver implements DataSourceDriverInterface
{
    /**
     * @param  array<string, callable|class-string>  $callbacks
     */
    public function __construct(
        private array $callbacks = [],
    ) {}

    public function resolve(array $config, array $params = []): array
    {
        $key = (string) ($config['callback'] ?? '');
        if ($key === '' || ! isset($this->callbacks[$key])) {
            return [];
        }

        $callback = $this->callbacks[$key];
        if (is_string($callback) && class_exists($callback)) {
            $callback = app($callback);
        }

        if (! is_callable($callback)) {
            return [];
        }

        $result = $callback($params, $config);

        return is_array($result) ? array_values($result) : [];
    }
}
