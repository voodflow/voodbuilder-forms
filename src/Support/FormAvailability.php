<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

use Carbon\Carbon;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use Voodflow\Vforms\Enums\SubmissionStatus;
use Voodflow\Vforms\Models\Form;
use Voodflow\Vforms\Models\FormSubmission;

/**
 * Share & Access availability: schedule window, capacity, one-per-person.
 *
 * Stored under schema.settings.availability.
 */
final class FormAvailability
{
    /**
     * @return array{
     *     one_per_person: bool,
     *     starts_at: ?string,
     *     ends_at: ?string,
     *     max_submissions: ?int
     * }
     */
    public static function defaults(): array
    {
        return [
            'one_per_person' => false,
            'starts_at' => null,
            'ends_at' => null,
            'max_submissions' => null,
        ];
    }

    /**
     * @return array{
     *     one_per_person: bool,
     *     starts_at: ?string,
     *     ends_at: ?string,
     *     max_submissions: ?int
     * }
     */
    public static function for(Form $form): array
    {
        $raw = $form->settings()['availability'] ?? [];
        if (! is_array($raw)) {
            $raw = [];
        }

        $max = $raw['max_submissions'] ?? null;
        $maxSubmissions = is_numeric($max) && (int) $max > 0 ? (int) $max : null;

        return [
            'one_per_person' => (bool) ($raw['one_per_person'] ?? false),
            'starts_at' => self::normalizeDateTime($raw['starts_at'] ?? null),
            'ends_at' => self::normalizeDateTime($raw['ends_at'] ?? null),
            'max_submissions' => $maxSubmissions,
        ];
    }

    /**
     * Soft check for page/schema load (message for UI, no abort).
     *
     * @return array{ok: bool, reason: ?string, message: string}
     */
    public static function inspect(Form $form, ?Authenticatable $user = null): array
    {
        $availability = self::for($form);
        $now = now();

        if ($availability['starts_at'] !== null) {
            $starts = Carbon::parse($availability['starts_at']);
            if ($now->lt($starts)) {
                return [
                    'ok' => false,
                    'reason' => 'not_started',
                    'message' => FormsLang::get(
                        'availability.not_started',
                        'This form is not open yet.',
                    ),
                ];
            }
        }

        if ($availability['ends_at'] !== null) {
            $ends = Carbon::parse($availability['ends_at']);
            if ($now->gt($ends)) {
                return [
                    'ok' => false,
                    'reason' => 'ended',
                    'message' => FormsLang::get(
                        'availability.ended',
                        'This form is no longer accepting submissions.',
                    ),
                ];
            }
        }

        if ($availability['max_submissions'] !== null) {
            $count = self::passedSubmissionCount($form);
            if ($count >= $availability['max_submissions']) {
                return [
                    'ok' => false,
                    'reason' => 'capacity',
                    'message' => FormsLang::get(
                        'availability.capacity',
                        'This form has reached its submission limit.',
                    ),
                ];
            }
        }

        if ($availability['one_per_person'] && $user !== null && self::userAlreadySubmitted($form, $user)) {
            return [
                'ok' => false,
                'reason' => 'one_per_person',
                'message' => FormsLang::get(
                    'availability.one_per_person',
                    'You have already submitted this form.',
                ),
            ];
        }

        return ['ok' => true, 'reason' => null, 'message' => ''];
    }

    /**
     * Hard assert before persisting a submission.
     *
     * @return array{ok: bool, message: string}
     */
    public static function assertCanSubmit(Form $form, ?Authenticatable $user = null): array
    {
        $inspect = self::inspect($form, $user);

        if (! $inspect['ok']) {
            return ['ok' => false, 'message' => $inspect['message']];
        }

        $availability = self::for($form);

        if ($availability['one_per_person'] && $user === null) {
            // Guests cannot be reliably de-duplicated without a unique field;
            // require auth when the option is on.
            return [
                'ok' => false,
                'message' => FormsLang::get(
                    'availability.one_per_person_login',
                    'Sign in to submit this form (one submission per person).',
                ),
            ];
        }

        if ($availability['max_submissions'] !== null) {
            // Re-check under lock to reduce races with concurrent submits.
            $ok = DB::transaction(function () use ($form, $availability): bool {
                $count = FormSubmission::query()
                    ->whereIn('form_id', $form->translationGroupFormIds())
                    ->where('status', SubmissionStatus::Passed->value)
                    ->lockForUpdate()
                    ->count();

                return $count < (int) $availability['max_submissions'];
            });

            if (! $ok) {
                return [
                    'ok' => false,
                    'message' => FormsLang::get(
                        'availability.capacity',
                        'This form has reached its submission limit.',
                    ),
                ];
            }
        }

        return ['ok' => true, 'message' => ''];
    }

    public static function passedSubmissionCount(Form $form): int
    {
        return FormSubmission::query()
            ->whereIn('form_id', $form->translationGroupFormIds())
            ->where('status', SubmissionStatus::Passed->value)
            ->count();
    }

    public static function userAlreadySubmitted(Form $form, Authenticatable $user): bool
    {
        $id = $user->getAuthIdentifier();
        if ($id === null) {
            return false;
        }

        return FormSubmission::query()
            ->whereIn('form_id', $form->translationGroupFormIds())
            ->where('user_id', $id)
            ->where('status', SubmissionStatus::Passed->value)
            ->exists();
    }

    private static function normalizeDateTime(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            return Carbon::parse($value)->toIso8601String();
        } catch (\Throwable) {
            return null;
        }
    }
}
