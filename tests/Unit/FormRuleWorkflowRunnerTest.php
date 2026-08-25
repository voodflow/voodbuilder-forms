<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Voodflow\Vforms\Support\FormRuleWorkflowRunner;

final class FormRuleWorkflowRunnerTest extends TestCase
{
    public function test_runner_class_is_available_for_trigger_workflow_actions(): void
    {
        $this->assertTrue(class_exists(FormRuleWorkflowRunner::class));
    }
}
