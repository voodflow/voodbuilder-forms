<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

/**
 * Experimental ReactFlow canvas for Checks — stored under schema.meta.checks_flow.
 *
 * Does not affect CheckEngine at runtime unless {@see ChecksFlowSync} merges
 * simple graphs into schema.checks on save.
 */
final class ChecksFlowCanvas
{
    public const SCHEMA_PATH = 'meta.checks_flow';

    public const VERSION = 1;

    /**
     * @return array{version: int, nodes: list<array<string, mixed>>, edges: list<array<string, mixed>>, viewport?: array<string, mixed>}
     */
    public static function empty(): array
    {
        return [
            'version' => self::VERSION,
            'nodes' => [],
            'edges' => [],
            'viewport' => ['x' => 0, 'y' => 0, 'zoom' => 1],
        ];
    }

    /**
     * @param  array<string, mixed>|null  $schema
     * @return array{version: int, nodes: list<array<string, mixed>>, edges: list<array<string, mixed>>, viewport?: array<string, mixed>}
     */
    public static function fromSchema(?array $schema): array
    {
        $meta = is_array($schema['meta'] ?? null) ? $schema['meta'] : [];
        $raw = $meta['checks_flow'] ?? null;

        if (! is_array($raw)) {
            return self::empty();
        }

        return self::normalize($raw);
    }

    /**
     * @param  mixed  $raw
     * @return array{version: int, nodes: list<array<string, mixed>>, edges: list<array<string, mixed>>, viewport?: array<string, mixed>}
     */
    public static function normalize(mixed $raw): array
    {
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [];
        }

        if (! is_array($raw)) {
            return self::empty();
        }

        $nodes = is_array($raw['nodes'] ?? null) ? array_values($raw['nodes']) : [];
        $edges = is_array($raw['edges'] ?? null) ? array_values($raw['edges']) : [];
        $viewport = is_array($raw['viewport'] ?? null) ? $raw['viewport'] : ['x' => 0, 'y' => 0, 'zoom' => 1];

        return [
            'version' => (int) ($raw['version'] ?? self::VERSION),
            'nodes' => array_values(array_filter($nodes, static fn (mixed $n): bool => is_array($n) && filled($n['id'] ?? null))),
            'edges' => array_values(array_filter($edges, static fn (mixed $e): bool => is_array($e) && filled($e['id'] ?? null))),
            'viewport' => $viewport,
            'synced_at' => $raw['synced_at'] ?? null,
            'sync_note' => is_string($raw['sync_note'] ?? null) ? $raw['sync_note'] : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $schema
     * @param  array<string, mixed>  $canvas
     * @return array<string, mixed>
     */
    public static function putIntoSchema(array $schema, array $canvas): array
    {
        $meta = is_array($schema['meta'] ?? null) ? $schema['meta'] : [];
        $meta['checks_flow'] = self::normalize($canvas);
        $schema['meta'] = $meta;

        return $schema;
    }

    /**
     * Field chips for the React mount (name + label + type).
     *
     * @param  array<string, mixed>  $schema
     * @return list<array{name: string, label: string, type: string}>
     */
    public static function fieldSummaries(array $schema): array
    {
        $fields = FormBuilderComposition::collectFields($schema);
        $out = [];

        foreach ($fields as $field) {
            if (! is_array($field)) {
                continue;
            }

            $name = trim((string) ($field['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $out[] = [
                'name' => $name,
                'label' => (string) ($field['label'] ?? $name),
                'type' => (string) ($field['type'] ?? 'text'),
            ];
        }

        return $out;
    }
}
