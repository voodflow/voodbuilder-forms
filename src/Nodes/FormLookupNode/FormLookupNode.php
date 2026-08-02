<?php

declare(strict_types=1);

namespace Voodflow\VoodbuilderForms\Nodes\FormLookupNode;

use Illuminate\Support\Arr;
use Voodflow\VoodbuilderForms\Support\DataSources\DataSourceManager;
use Voodflow\VoodbuilderForms\Support\TokenResolver;
use Voodflow\Voodflow\Execution\ExecutionContext;
use Voodflow\Voodflow\Execution\ExecutionResult;
use Voodflow\Voodflow\Nodes\AbstractNode;
use Voodflow\Voodflow\Support\NodeDefinitionBuilder;

/**
 * Resolve a Forms DataSource inside a workflow (API / Eloquent / callback).
 *
 * Useful when post-submit logic needs a fresh lookup (e.g. re-check lab ACL
 * before generating a document) without duplicating HTTP config in the node.
 */
class FormLookupNode extends AbstractNode
{
    public static function type(): string
    {
        return 'form_lookup_node';
    }

    public static function name(): string
    {
        return 'Form Lookup';
    }

    public static function metadata(): array
    {
        return [
            'author' => 'Voodbuilder Forms',
            'version' => '1.0.0',
            'tier' => 'PLUGIN',
            'color' => 'sky',
            'icon' => 'heroicon-o-magnifying-glass',
            'group' => 'Integrations',
            'category' => 'integration',
            'description' => 'Lookup options/records via a Forms data source',
            'positioning' => [
                'input' => true,
                'output' => true,
            ],
            'data_flow' => [
                'accepts_input' => true,
                'produces_output' => true,
                'output_schema' => 'passthrough',
            ],
        ];
    }

    public static function defaultConfig(): array
    {
        return [
            'label' => 'Form Lookup',
            'description' => '',
            'data_source' => '',
            'query' => '{{email}}',
            'value' => '',
            'limit' => 10,
            'output_key' => 'lookup',
        ];
    }

    public function execute(ExecutionContext $context): ExecutionResult
    {
        $source = trim((string) $context->getConfig('data_source', ''));
        if ($source === '') {
            return ExecutionResult::failure('Data source slug/id is required');
        }

        $tokenContext = array_merge($context->getFullContext(), $context->input);
        $query = TokenResolver::resolve($context->getConfig('query', ''), $tokenContext);
        $value = TokenResolver::resolve($context->getConfig('value', ''), $tokenContext);
        $limit = (int) $context->getConfig('limit', 10);
        $outputKey = (string) $context->getConfig('output_key', 'lookup');

        /** @var DataSourceManager $manager */
        $manager = app(DataSourceManager::class);
        $options = $manager->resolve($source, [
            'query' => $query,
            'value' => $value,
            'limit' => $limit,
        ]);

        $first = $options[0] ?? null;
        $output = array_merge($context->input, [
            $outputKey => $options,
            $outputKey.'_first' => $first,
            'data' => Arr::get($context->input, 'data', [$context->input]),
        ]);

        return ExecutionResult::success($output);
    }

    public function validate(array $config): array
    {
        return empty($config['data_source']) ? ['Data source is required'] : [];
    }

    public static function definition(): array
    {
        return NodeDefinitionBuilder::create()
            ->addTextField('data_source', 'Data source slug or id', required: true)
            ->addTextField('query', 'Query', placeholder: '{{email}}')
            ->addTextField('value', 'Exact value', placeholder: '{{lab_id}}')
            ->addNumberField('limit', 'Limit', min: 1, max: 100, default: 10)
            ->addTextField('output_key', 'Output key', placeholder: 'lookup')
            ->setOutputSchema([
                'type' => 'object',
                'properties' => [
                    'lookup' => ['type' => 'array'],
                ],
            ])
            ->build();
    }

    public static function supportsRetry(): bool
    {
        return true;
    }
}
