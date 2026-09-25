<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\URL;
use Voodflow\Vforms\Models\FormSubmission;
use Voodflow\Vforms\Support\FormsLang;

/**
 * Signed URL handler for auto-reply double opt-in confirmation.
 */
final class FormSubmissionConfirmController
{
    public function __invoke(Request $request, FormSubmission $submission): Response
    {
        if (! $request->hasValidSignature()) {
            abort(403, 'Invalid or expired confirmation link.');
        }

        $resolved = is_array($submission->resolved) ? $submission->resolved : [];
        $doi = is_array($resolved['_doi'] ?? null) ? $resolved['_doi'] : [];
        $doi['confirmed_at'] = now()->toIso8601String();
        $doi['pending'] = false;
        $resolved['_doi'] = $doi;

        $submission->forceFill(['resolved' => $resolved])->save();

        $message = FormsLang::get(
            'notifications.doi_confirmed',
            'Your email address has been confirmed. Thank you!',
        );

        return response(
            '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title>Confirmed</title></head>'
            . '<body style="font-family:system-ui,sans-serif;max-width:36rem;margin:3rem auto;padding:0 1rem;">'
            . '<h1>' . e($message) . '</h1>'
            . '</body></html>',
            200,
            ['Content-Type' => 'text/html; charset=UTF-8'],
        );
    }

    public static function signedUrl(FormSubmission $submission, int $days = 7): string
    {
        return URL::temporarySignedRoute(
            'vforms.submissions.confirm',
            now()->addDays($days),
            ['submission' => $submission->getKey()],
        );
    }
}
