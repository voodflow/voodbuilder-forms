<?php

declare(strict_types=1);

namespace Voodflow\Vforms;

use Illuminate\Support\ServiceProvider;
use Voodflow\Vforms\Events\FormActionTriggered;
use Voodflow\Vforms\Events\FormRuleTriggered;
use Voodflow\Vforms\Events\FormSubmitted;
use Voodflow\Vforms\Support\VoodflowIntegration;
use Voodflow\Voodflow\Services\EventRegistrar;
use Voodflow\Voodflow\Voodflow;

/**
 * Registers Forms workflow nodes + FormSubmitted as a Voodflow trigger event.
 *
 * Loaded only when class_exists(Voodflow). Voodflow core never imports Forms.
 */
class FormsVoodflowServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if (! VoodflowIntegration::enabled()) {
            return;
        }

        $nodesPath = VoodflowIntegration::nodesPath();

        Voodflow::nodePath($nodesPath);

        config([
            'voodflow.node_paths' => array_values(array_unique([
                ...config('voodflow.node_paths', []),
                $nodesPath,
            ])),
        ]);

        Voodflow::registerEvent(
            FormSubmitted::class,
            'Form Submitted',
            'Fired when a Vforms submission passes validation and on_submit checks.',
            'Forms',
        );

        Voodflow::registerEvent(
            FormActionTriggered::class,
            'Form Action Triggered',
            'Fired when a mid-form action button is pressed (after checks). Put gate/workflow logic in the workflow — Forms only dispatches.',
            'Forms',
        );

        Voodflow::registerEvent(
            FormRuleTriggered::class,
            'Form Rule Triggered',
            'Fired when a Form rules THEN/ELSE branch runs. Use with trigger_workflow actions or listen for side-effects.',
            'Forms',
        );

        // Refresh listeners so workflows bound to FormSubmitted pick it up after boot.
        if ($this->app->bound(EventRegistrar::class)) {
            try {
                $this->app->make(EventRegistrar::class)->register();
            } catch (\Throwable) {
                // EventRegistrar may not be ready in early boot / tests.
            }
        }
    }
}
