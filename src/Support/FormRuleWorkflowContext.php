<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

use Voodflow\Vforms\Filament\Resources\FormResource;
use Voodflow\Vforms\Models\Form;

/**
 * Normalized workflow input for form-rule trigger_workflow actions.
 *
 * Exposes flat tags (student.matricola, form_name, flags.continue_anyway, …)
 * for System Notification and other Voodflow nodes.
 */
final class FormRuleWorkflowContext
{
    /**
     * @param  array<string, mixed>  $rule
     * @param  array<string, mixed>  $result
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $resolved
     * @param  array<string, mixed>  $meta
     * @return array<string, mixed>
     */
    public static function build(
        Form $form,
        array $rule,
        array $result,
        array $payload,
        array $resolved,
        array $meta = [],
    ): array {
        $student = self::subjectFromVerifyField($resolved, $payload, 'student_matricola', 'student');
        $teacher = self::subjectFromVerifyField($resolved, $payload, 'teacher_matricola', 'teacher');

        $flags = [
            'continue_anyway' => self::toBool($payload['continue_anyway'] ?? false),
            'continue_anyway_teacher' => self::toBool($payload['continue_anyway_teacher'] ?? false),
            'continue_anyway_labs' => self::toBool($payload['continue_anyway_labs'] ?? false),
        ];

        $context = [
            'form_id' => $form->getKey(),
            'form_slug' => $form->slug,
            'form_name' => $form->name,
            'form_admin_url' => self::formAdminUrl($form),
            'rule_id' => $rule['id'] ?? null,
            'rule_name' => $rule['name'] ?? null,
            'branch' => $result['branch'] ?? null,
            'severity' => $result['severity'] ?? null,
            'message' => $result['message'] ?? null,
            'payload' => $payload,
            'resolved' => $resolved,
            'meta' => $meta,
            'flags' => $flags,
            'count' => 1,
            ...$payload,
        ];

        if ($student !== []) {
            $context['student'] = $student;
        }

        if ($teacher !== []) {
            $context['teacher'] = $teacher;
        }

        $context['data'] = [[
            'form_id' => $form->getKey(),
            'form_name' => $form->name,
            'rule_name' => $rule['name'] ?? null,
            'payload' => $payload,
            'resolved' => $resolved,
            'student' => $student,
            'teacher' => $teacher,
            'flags' => $flags,
            'message' => $result['message'] ?? null,
            ...$payload,
        ]];

        return $context;
    }

    /**
     * @param  array<string, mixed>  $resolved
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public static function subjectFromVerifyField(
        array $resolved,
        array $payload,
        string $verifyField,
        string $role,
    ): array {
        $row = is_array($resolved[$verifyField] ?? null) ? $resolved[$verifyField] : [];
        $meta = is_array($row['meta'] ?? null) ? $row['meta'] : [];

        $matricola = trim((string) ($row['value'] ?? $payload[$verifyField] ?? ''));
        if ($matricola === '' && $meta === []) {
            return [];
        }

        $first = trim((string) ($meta['first_name'] ?? ''));
        $last = trim((string) ($meta['last_name'] ?? ''));
        $fullName = trim($first . ' ' . $last);

        return array_filter([
            'role' => $role,
            'matricola' => $matricola,
            'first_name' => $first,
            'last_name' => $last,
            'full_name' => $fullName !== '' ? $fullName : $matricola,
            'email' => trim((string) ($meta['email'] ?? '')),
            'training_level' => $meta['training_level'] ?? null,
            'training_expires_at' => $meta['training_expires_at'] ?? null,
            'professione' => trim((string) ($meta['professione'] ?? '')),
        ], static fn (mixed $value): bool => $value !== null && $value !== '');
    }

    private static function formAdminUrl(Form $form): ?string
    {
        if (! $form->exists || ! class_exists(FormResource::class)) {
            return null;
        }

        try {
            return FormResource::getUrl('edit', ['record' => $form]);
        } catch (\Throwable) {
            return null;
        }
    }

    private static function toBool(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_numeric($value)) {
            return (int) $value !== 0;
        }

        if (is_string($value)) {
            return in_array(strtolower(trim($value)), ['1', 'true', 'yes', 'on'], true);
        }

        return (bool) $value;
    }
}
