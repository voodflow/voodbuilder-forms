<?php

declare(strict_types=1);

namespace Voodflow\VoodbuilderForms\Support\DataSources\Contracts;

/**
 * Resolves options / lookup / search results for form fields.
 *
 * Drivers are registered by DataSourceManager. Host apps can add custom
 * drivers without touching VoodBuilder or Voodflow.
 */
interface DataSourceDriverInterface
{
    /**
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $params  query, value, limit, context…
     * @return list<array{value: mixed, label: string, meta: array<string, mixed>}>
     */
    public function resolve(array $config, array $params = []): array;
}
