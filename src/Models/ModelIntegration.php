<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/**
 * Standalone Model Integration owned by Vforms.
 *
 * Declares which Eloquent attributes/relations a Form data source may expose.
 * Independent from voodflow/voodbuilder Model Integrations.
 */
class ModelIntegration extends Model
{
    use SoftDeletes;

    protected $table = 'vforms_model_integrations';

    protected $fillable = [
        'name',
        'model_class',
        'model_alias',
        'fields',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fields' => 'array',
        ];
    }

    public function getAlias(): string
    {
        if (filled($this->model_alias)) {
            return (string) $this->model_alias;
        }

        return Str::camel(class_basename((string) $this->model_class));
    }

    /**
     * Normalized fields in the shared Voodflow-family shape.
     *
     * @return array{essential: array<int|string, string>, relations: array<string, array<string, mixed>>, reverse_relations: list<array<string, mixed>>}
     */
    public function getNormalizedFields(): array
    {
        $definition = [
            'essential' => [],
            'relations' => [],
            'reverse_relations' => [],
        ];

        $essential = Arr::get($this->fields, 'essential', []);

        foreach ($essential as $field) {
            if (is_string($field) && $field !== '') {
                $definition['essential'][] = $field;

                continue;
            }

            if (! is_array($field)) {
                continue;
            }

            $fieldName = $field['field'] ?? null;
            if (! is_string($fieldName) || $fieldName === '') {
                continue;
            }

            $label = $field['label'] ?? null;
            if (is_string($label) && $label !== '') {
                $definition['essential'][$fieldName] = $label;
            } else {
                $definition['essential'][] = $fieldName;
            }
        }

        $relations = Arr::get($this->fields, 'relations', []);

        foreach ($relations as $relation) {
            if (! is_array($relation)) {
                continue;
            }

            $name = $relation['name'] ?? null;
            if (! is_string($name) || $name === '') {
                continue;
            }

            $expand = [];
            $expandFields = [];
            foreach ($relation['nested_relations'] ?? [] as $nested) {
                if (! is_array($nested)) {
                    continue;
                }

                $nestedRel = $nested['relation'] ?? null;
                $nestedFields = array_values(array_filter($nested['fields'] ?? []));
                if (! is_string($nestedRel) || $nestedRel === '') {
                    continue;
                }

                $expand[] = $nestedRel;
                if ($nestedFields !== []) {
                    $expandFields[$nestedRel] = $nestedFields;
                }
            }

            $definition['relations'][$name] = [
                'alias' => $relation['alias'] ?? null,
                'fields' => $this->normalizeRelationFields($relation['fields'] ?? []),
                'expand' => $expand,
                'expand_fields' => $expandFields,
            ];
        }

        return $definition;
    }

    /**
     * @param  array<int, mixed>  $fields
     * @return array<int|string, string>
     */
    protected function normalizeRelationFields(array $fields): array
    {
        $relationFields = [];

        foreach ($fields as $field) {
            if (is_string($field) && $field !== '') {
                $relationFields[] = $field;

                continue;
            }

            if (! is_array($field)) {
                continue;
            }

            $fieldName = $field['field'] ?? null;
            if (! is_string($fieldName) || $fieldName === '') {
                continue;
            }

            $label = $field['label'] ?? null;
            if (is_string($label) && $label !== '') {
                $relationFields[$fieldName] = $label;
            } else {
                $relationFields[] = $fieldName;
            }
        }

        return $relationFields;
    }
}
