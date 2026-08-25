<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support\Analytics;

use Voodflow\Vforms\Models\Form;
use Voodflow\Vforms\Models\FormSubmission;
use Voodflow\Vforms\Support\Fields\FieldTypeRegistry;

/**
 * Callbacks around AnalyticsTracker::track().
 *
 * before: return false to skip persistence (still runs other before hooks).
 * after: fired only when an event row would be / was written.
 *
 * Same registry pattern as {@see FieldTypeRegistry}.
 */
final class AnalyticsHooks
{
    /** @var list<callable> */
    private array $before = [];

    /** @var list<callable> */
    private array $after = [];

    /**
     * @param  callable(Form, string, ?FormSubmission, array<string, mixed>, array<string, mixed>): (bool|null|void)  $callback
     */
    public function before(callable $callback): void
    {
        $this->before[] = $callback;
    }

    /**
     * @param  callable(Form, string, ?FormSubmission, array<string, mixed>, array<string, mixed>): void  $callback
     */
    public function after(callable $callback): void
    {
        $this->after[] = $callback;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $meta
     */
    public function runBefore(
        Form $form,
        string $event,
        ?FormSubmission $submission,
        array $payload,
        array $meta,
    ): bool {
        foreach ($this->before as $callback) {
            $result = $callback($form, $event, $submission, $payload, $meta);
            if ($result === false) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $meta
     */
    public function runAfter(
        Form $form,
        string $event,
        ?FormSubmission $submission,
        array $payload,
        array $meta,
    ): void {
        foreach ($this->after as $callback) {
            $callback($form, $event, $submission, $payload, $meta);
        }
    }

    public function flush(): void
    {
        $this->before = [];
        $this->after = [];
    }
}
