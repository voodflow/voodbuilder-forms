<?php

declare(strict_types=1);

namespace Voodflow\VoodbuilderForms\Nodes\FormGateNode;

use Illuminate\Support\Arr;
use Voodflow\VoodbuilderForms\Support\Comparison;
use Voodflow\VoodbuilderForms\Support\TokenResolver;
use Voodflow\Voodflow\Execution\ExecutionContext;
use Voodflow\Voodflow\Execution\ExecutionResult;
use Voodflow\Voodflow\Nodes\AbstractNode;
use Voodflow\Voodflow\Support\NodeDefinitionBuilder;

/**
 * Branch a workflow on form field / resolved meta comparisons.
 *
 * Example (access level):
 *   left:  {{resolved.email.meta.access_level}}
 *   op:    gte
 *   right: {{resolved.lab_id.meta.access_level}}
 * Outputs: true / false handles (same as IfNode).
 */
class FormGateNode extends AbstractNode
{
    public static function type(): string
    {
        return 'form_gate_node';
    }

    public static function name(): string
    {
        return 'Form Gate';
    }

    public static function metadata(): array
    {
        return [
            'author' => 'Voodbuilder Forms',
            'version' => '1.0.0',
            'tier' => 'PLUGIN',
            'color' => 'amber',
            'icon' => 'heroicon-o-shield-check',
            'group' => 'Integrations',
            'category' => 'integration',
            'description' => 'Gate workflow on form payload / resolved lookup meta',
            'positioning' => [
                'input' => true,
                'output' => [
                    ['id' => 'true', 'label' => 'Pass', 'color' => 'emerald', 'position' => 'right'],
                    ['id' => 'false', 'label' => 'Fail', 'color' => 'rose', 'position' => 'right'],
                ],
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
            'label' => 'Form Gate',
            'description' => '',
            'left' => '{{resolved.email.meta.access_level}}',
            'operator' => 'gte',
            'right' => '{{resolved.lab_id.meta.access_level}}',
        ];
    }

    public function execute(ExecutionContext $context): ExecutionResult
    {
        $input = $context->input;
        $tokenContext = array_merge(
            $context->getFullContext(),
            [
                'payload' => Arr::get($input, 'payload', $input),
                'fields' => Arr::get($input, 'payload', $input),
                'resolved' => Arr::get($input, 'resolved', []),
                'meta' => Arr::get($input, 'meta', []),
            ],
        );

        $left = TokenResolver::resolve($context->getConfig('left'), $tokenContext);
        $right = TokenResolver::resolve($context->getConfig('right'), $tokenContext);
        $operator = (string) $context->getConfig('operator', 'eq');
        $passed = Comparison::evaluate($left, $operator, $right);

        $output = array_merge($input, [
            '_forms_gate_passed' => $passed,
            '_forms_gate_left' => $left,
            '_forms_gate_right' => $right,
            '_forms_gate_operator' => $operator,
            'data' => Arr::get($input, 'data', [$input]),
        ]);

        return ExecutionResult::success($output)->toOutput($passed ? 'true' : 'false');
    }

    public function validate(array $config): array
    {
        $errors = [];
        if (empty($config['left'])) {
            $errors[] = 'Left expression is required';
        }
        if (empty($config['operator'])) {
            $errors[] = 'Operator is required';
        }

        return $errors;
    }

    public static function definition(): array
    {
        return NodeDefinitionBuilder::create()
            ->addTextField('left', 'Left', placeholder: '{{resolved.email.meta.access_level}}', required: true)
            ->addSelectField('operator', 'Operator', [
                'eq' => 'Equals',
                'neq' => 'Not equals',
                'gt' => 'Greater than',
                'gte' => 'Greater or equal',
                'lt' => 'Less than',
                'lte' => 'Less or equal',
                'contains' => 'Contains',
                'in' => 'In list',
                'is_empty' => 'Is empty',
                'is_not_empty' => 'Is not empty',
            ], default: 'gte', required: true)
            ->addTextField('right', 'Right', placeholder: '{{resolved.lab_id.meta.access_level}}')
            ->setOutputSchema([
                'type' => 'object',
                'properties' => [
                    '_forms_gate_passed' => ['type' => 'boolean'],
                ],
            ])
            ->build();
    }

    public static function supportsRetry(): bool
    {
        return false;
    }
}
