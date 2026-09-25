<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;
use Voodflow\Vforms\Models\Form;

/**
 * Overview extras that are not covered by Filament widgets (details card).
 */
final class FormStudioOverview
{
    public static function renderDetails(?Form $form): HtmlString
    {
        if (! $form instanceof Form || ! $form->exists) {
            return new HtmlString(
                '<p class="text-sm text-gray-500 dark:text-gray-400">'
                . e(FormsLang::get('overview.save_first', 'Save the form once to unlock the studio overview and live analytics.'))
                . '</p>'
            );
        }

        $summary = FormAnalytics::summary($form);
        $viewUrl = e(FormPublicUrls::view($form));

        $activeBadge = Blade::render(
            '<x-filament::badge :color="$color" size="sm">{{ $label }}</x-filament::badge>',
            [
                'color' => $summary['active'] ? 'success' : 'danger',
                'label' => $summary['active']
                    ? FormsLang::get('overview.active', 'Active')
                    : FormsLang::get('overview.inactive', 'Inactive'),
            ],
        );

        $scheduleCells = '';
        $colCount = 1;

        if ($summary['starts_at']) {
            $colCount++;
            $scheduleCells .= '<div><dt class="text-xs text-gray-500 dark:text-gray-400">'
                . e(FormsLang::get('overview.starts_at', 'Starts at'))
                . '</dt><dd class="mt-1 text-sm font-medium text-gray-950 dark:text-white">'
                . e(Carbon::parse($summary['starts_at'])->toDayDateTimeString())
                . '</dd></div>';
        }

        if ($summary['ends_at']) {
            $colCount++;
            $scheduleCells .= '<div><dt class="text-xs text-gray-500 dark:text-gray-400">'
                . e(FormsLang::get('overview.ends_at', 'Ends at'))
                . '</dt><dd class="mt-1 text-sm font-medium text-gray-950 dark:text-white">'
                . e(Carbon::parse($summary['ends_at'])->toDayDateTimeString())
                . '</dd></div>';
        }

        $gridCols = match ($colCount) {
            3 => 'sm:grid-cols-3',
            2 => 'sm:grid-cols-2',
            default => 'sm:grid-cols-1',
        };

        $section = 'fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10';

        return new HtmlString(
            '<div class="' . $section . '"><div class="fi-section-content p-4 sm:p-6">'
            . '<div class="mb-4 flex items-center justify-between gap-3">'
            . '<h3 class="text-sm font-semibold text-gray-950 dark:text-white">' . e(FormsLang::get('overview.details', 'Details')) . '</h3>'
            . $activeBadge
            . '</div>'
            . '<dl class="grid grid-cols-1 gap-4 ' . $gridCols . '">'
            . $scheduleCells
            . '<div><dt class="text-xs text-gray-500 dark:text-gray-400">' . e(FormsLang::get('fields.form_url', 'Form URL')) . '</dt>'
            . '<dd class="mt-1 break-all font-mono text-xs"><a class="text-primary-600 hover:underline dark:text-primary-400" href="' . $viewUrl . '" target="_blank" rel="noopener noreferrer">' . $viewUrl . '</a></dd></div>'
            . '</dl></div></div>'
        );
    }

    /** @deprecated Prefer renderDetails() */
    public static function render(?Form $form): HtmlString
    {
        return self::renderDetails($form);
    }
}
