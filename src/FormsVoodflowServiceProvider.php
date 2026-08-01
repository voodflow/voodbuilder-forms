<?php

declare(strict_types=1);

namespace Voodflow\VoodbuilderForms;

use Illuminate\Support\ServiceProvider;
use Voodflow\VoodbuilderForms\Events\FormSubmitted;
use Voodflow\VoodbuilderForms\Support\VoodflowIntegration;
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
            'Fired when a VoodBuilder Forms submission passes validation and on_submit checks.',
            'Forms',
        );

        Voodflow::registerEvent(
            \Voodflow\VoodbuilderForms\Events\FormActionTriggered::class,
            'Form Action Triggered',
            'Fired when a mid-form action button is pressed (after checks). Put gate/workflow logic in the workflow — Forms only dispatches.',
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
