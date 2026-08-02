<?php

declare(strict_types=1);

namespace Voodflow\VoodbuilderForms\Nodes\FormSaveSubmissionNode;

use Illuminate\Support\Arr;
use Voodflow\VoodbuilderForms\Enums\SubmissionStatus;
use Voodflow\VoodbuilderForms\Models\BuilderForm;
use Voodflow\VoodbuilderForms\Models\BuilderFormSubmission;
use Voodflow\Voodflow\Execution\ExecutionContext;
use Voodflow\Voodflow\Execution\ExecutionResult;
use Voodflow\Voodflow\Nodes\AbstractNode;
use Voodflow\Voodflow\Support\NodeDefinitionBuilder;
use Voodflow\Voodflow\Support\TagReplacer;

/**
 * Persist (or update) a form submission from workflow context.
 *
 * Typical use: trigger on FormSubmitted already stored the row; this node is
 * for workflows that build payload themselves, or to mark status=processed
 * after mail/document steps.
 */
class FormSaveSubmissionNode extends AbstractNode
{
    public static function type(): string
    {
        return 'form_save_submission_node';
    }

    public static function name(): string
    {
        return 'Save Form Submission';
    }

    public static function metadata(): array
    {
        return [
            'author' => 'Voodbuilder Forms',
            'version' => '1.0.0',
            'tier' => 'PLUGIN',
            'color' => 'emerald',
            'icon' => 'heroicon-o-archive-box',
            'group' => 'Integrations',
            'category' => 'integration',
            'description' => 'Create or update a Forms submission record',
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
            'label' => 'Save Form Submission',
            'description' => '',
            'form_id' => '{{form_id}}',
            'submission_id' => '{{submission_id}}',
            'status' => 'processed',
        ];
    }

    public function execute(ExecutionContext $context): ExecutionResult
    {
        $tagContext = array_merge($context->getFullContext(), $context->input);
        $formId = trim(TagReplacer::replace((string) $context->getConfig('form_id', ''), $tagContext));
        $submissionId = trim(TagReplacer::replace((string) $context->getConfig('submission_id', ''), $tagContext));
        $statusValue = (string) $context->getConfig('status', 'processed');

        $status = SubmissionStatus::tryFrom($statusValue) ?? SubmissionStatus::Processed;

        if ($submissionId !== '') {
            $submission = BuilderFormSubmission::query()->find($submissionId);
            if ($submission === null) {
                return ExecutionResult::failure("Submission [{$submissionId}] not found");
            }

            $submission->status = $status;
            $submission->processed_at = now();
            $submission->save();
        } else {
            if ($formId === '') {
                return ExecutionResult::failure('form_id is required when creating a submission');
            }

            $form = BuilderForm::query()->find($formId);
            if ($form === null) {
                return ExecutionResult::failure("Form [{$formId}] not found");
            }

            $payload = Arr::get($context->input, 'payload', Arr::except($context->input, ['data', 'resolved', 'check_log', 'meta']));
            $resolved = Arr::get($context->input, 'resolved', []);
            $checkLog = Arr::get($context->input, 'check_log', []);

            $submission = BuilderFormSubmission::query()->create([
                'form_id' => $form->getKey(),
                'status' => $status,
                'payload' => is_array($payload) ? $payload : [],
                'resolved' => is_array($resolved) ? $resolved : [],
                'check_log' => is_array($checkLog) ? $checkLog : [],
                'processed_at' => now(),
            ]);
        }

        $record = $submission->toArray();
        $output = array_merge($context->input, [
            'submission_id' => $submission->getKey(),
            'submission' => $record,
            'data' => [$record],
            'count' => 1,
        ]);

        return ExecutionResult::success($output);
    }

    public function validate(array $config): array
    {
        return [];
    }

    public static function definition(): array
    {
        return NodeDefinitionBuilder::create()
            ->addTextField('form_id', 'Form ID', placeholder: '{{form_id}}')
            ->addTextField('submission_id', 'Submission ID (update)', placeholder: '{{submission_id}}')
            ->addSelectField('status', 'Status', [
                'received' => 'Received',
                'passed' => 'Passed',
                'blocked' => 'Blocked',
                'processed' => 'Processed',
                'failed' => 'Failed',
            ], default: 'processed', required: true)
            ->setOutputSchema([
                'type' => 'object',
                'properties' => [
                    'submission_id' => ['type' => 'string'],
                ],
            ])
            ->build();
    }

    public static function supportsRetry(): bool
    {
        return true;
    }
}
