<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

use Filament\Support\Enums\IconSize;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use Voodflow\Vforms\Enums\FormFieldType;

use function Filament\Support\generate_icon_html;

/**
 * Curated Heroicon set for vforms admin UI (field types + form icons).
 *
 * Uses Filament's built-in Heroicon enum — no Tabler / voodbuilder dependency.
 * Stored values are Heroicon enum string values (e.g. "o-clipboard-document-list").
 */
final class FormIcons
{
    public const DEFAULT_FORM = 'o-clipboard-document-list';

    /**
     * Limited form icon picker (outlined Heroicons).
     *
     * @return array<string, Heroicon>
     */
    public static function formIconMap(): array
    {
        return [
            'o-clipboard-document-list' => Heroicon::OutlinedClipboardDocumentList,
            'o-document-text' => Heroicon::OutlinedDocumentText,
            'o-envelope' => Heroicon::OutlinedEnvelope,
            'o-chat-bubble-left-right' => Heroicon::OutlinedChatBubbleLeftRight,
            'o-shopping-cart' => Heroicon::OutlinedShoppingCart,
            'o-ticket' => Heroicon::OutlinedTicket,
            'o-user-group' => Heroicon::OutlinedUserGroup,
            'o-building-office-2' => Heroicon::OutlinedBuildingOffice2,
            'o-calendar-days' => Heroicon::OutlinedCalendarDays,
            'o-clipboard-document-check' => Heroicon::OutlinedClipboardDocumentCheck,
            'o-beaker' => Heroicon::OutlinedBeaker,
            'o-academic-cap' => Heroicon::OutlinedAcademicCap,
            'o-heart' => Heroicon::OutlinedHeart,
            'o-star' => Heroicon::OutlinedStar,
            'o-megaphone' => Heroicon::OutlinedMegaphone,
            'o-lifebuoy' => Heroicon::OutlinedLifebuoy,
            'o-wrench-screwdriver' => Heroicon::OutlinedWrenchScrewdriver,
            'o-sparkles' => Heroicon::OutlinedSparkles,
            'o-queue-list' => Heroicon::OutlinedQueueList,
            'o-inbox' => Heroicon::OutlinedInbox,
        ];
    }

    /**
     * @return array<string, string> value => plain label
     */
    public static function formIconOptions(): array
    {
        $labels = [
            'o-clipboard-document-list' => 'Clipboard list',
            'o-document-text' => 'Document',
            'o-envelope' => 'Envelope',
            'o-chat-bubble-left-right' => 'Chat',
            'o-shopping-cart' => 'Shopping cart',
            'o-ticket' => 'Ticket',
            'o-user-group' => 'Users',
            'o-building-office-2' => 'Office',
            'o-calendar-days' => 'Calendar',
            'o-clipboard-document-check' => 'Checklist',
            'o-beaker' => 'Lab / beaker',
            'o-academic-cap' => 'Academic',
            'o-heart' => 'Heart',
            'o-star' => 'Star',
            'o-megaphone' => 'Megaphone',
            'o-lifebuoy' => 'Support',
            'o-wrench-screwdriver' => 'Tools',
            'o-sparkles' => 'Sparkles',
            'o-queue-list' => 'Queue list',
            'o-inbox' => 'Inbox',
        ];

        $out = [];
        foreach (self::formIconMap() as $key => $icon) {
            $out[$key] = $labels[$key] ?? str_replace(['o-', '-'], ['', ' '], $key);
        }

        return $out;
    }

    /**
     * HTML labels for Filament Select (icon + text).
     *
     * @return array<string, string>
     */
    public static function formIconSelectOptions(): array
    {
        $out = [];
        foreach (self::formIconOptions() as $key => $label) {
            $out[$key] = self::optionHtml(self::resolve($key) ?? Heroicon::OutlinedClipboardDocumentList, $label);
        }

        return $out;
    }

    public static function forFieldType(string $type): Heroicon
    {
        $type = strtolower(trim($type));
        $enum = FormFieldType::tryFrom($type);

        return match ($enum) {
            FormFieldType::Text => Heroicon::OutlinedBars3BottomLeft,
            FormFieldType::Email => Heroicon::OutlinedAtSymbol,
            FormFieldType::Number => Heroicon::OutlinedHashtag,
            FormFieldType::Textarea => Heroicon::OutlinedBars3CenterLeft,
            FormFieldType::Select => Heroicon::OutlinedChevronUpDown,
            FormFieldType::Tags => Heroicon::OutlinedTag,
            FormFieldType::Search => Heroicon::OutlinedMagnifyingGlass,
            FormFieldType::Checkbox => Heroicon::OutlinedCheckCircle,
            FormFieldType::Radio => Heroicon::OutlinedStop,
            FormFieldType::Hidden => Heroicon::OutlinedEyeSlash,
            FormFieldType::Tel => Heroicon::OutlinedPhone,
            FormFieldType::Url => Heroicon::OutlinedLink,
            FormFieldType::Date => Heroicon::OutlinedCalendarDays,
            FormFieldType::Datetime => Heroicon::OutlinedClock,
            FormFieldType::Verify => Heroicon::OutlinedShieldCheck,
            FormFieldType::File => Heroicon::OutlinedPaperClip,
            FormFieldType::Signature => Heroicon::OutlinedPencilSquare,
            FormFieldType::Heading => Heroicon::OutlinedH1,
            FormFieldType::Html => Heroicon::OutlinedCodeBracket,
            FormFieldType::ComparisonList => Heroicon::OutlinedTableCells,
            FormFieldType::Repeater => Heroicon::OutlinedQueueList,
            FormFieldType::Calculated => Heroicon::OutlinedHashtag,
            default => Heroicon::OutlinedSquares2x2,
        };
    }

    /**
     * @return array<string, string>
     */
    public static function fieldTypeSelectOptions(): array
    {
        $out = [];
        foreach (FormFieldType::options() as $value => $label) {
            $out[$value] = self::optionHtml(self::forFieldType($value), $label);
        }

        return $out;
    }

    public static function resolve(?string $key): ?Heroicon
    {
        if ($key === null || $key === '') {
            return null;
        }

        $key = trim($key);
        $map = self::formIconMap();
        if (isset($map[$key])) {
            return $map[$key];
        }

        return Heroicon::tryFrom($key);
    }

    public static function normalize(?string $key): string
    {
        $resolved = self::resolve($key);

        return $resolved?->value ?? self::DEFAULT_FORM;
    }

    public static function optionHtml(Heroicon $icon, string $label): string
    {
        $svg = generate_icon_html($icon, size: IconSize::Small)?->toHtml() ?? '';

        return '<span class="inline-flex items-center gap-2">'
            . '<span class="fi-icon-btn-icon text-gray-500 dark:text-gray-400">' . $svg . '</span>'
            . '<span>' . e($label) . '</span>'
            . '</span>';
    }

    /**
     * Plain text for collapsed Repeater field rows: "Label · type" or name fallback.
     *
     * @param  array<string, mixed>  $state
     */
    public static function fieldCollapsedLabelText(array $state): ?string
    {
        $label = isset($state['label']) ? trim((string) $state['label']) : '';
        if ($label !== '') {
            $type = isset($state['type']) ? trim((string) $state['type']) : '';

            return $type !== '' ? $label . ' · ' . $type : $label;
        }

        $name = isset($state['name']) ? trim((string) $state['name']) : '';

        return $name !== '' ? $name : null;
    }

    /**
     * Collapsed Repeater item label with field-type icon (HtmlString for Filament e()).
     *
     * @param  array<string, mixed>  $state
     */
    public static function fieldCollapsedItemLabel(array $state): ?HtmlString
    {
        $text = self::fieldCollapsedLabelText($state);
        if ($text === null) {
            return null;
        }

        $type = isset($state['type']) ? trim((string) $state['type']) : '';
        $svg = generate_icon_html(self::forFieldType($type), size: IconSize::Small)?->toHtml() ?? '';

        return new HtmlString(
            '<span class="inline-flex items-center gap-2">'
            . '<span class="shrink-0 text-gray-500 dark:text-gray-400">' . $svg . '</span>'
            . '<span>' . e($text) . '</span>'
            . '</span>'
        );
    }

    public static function templateOptionHtml(
        Heroicon $icon,
        string $title,
        string $description,
        string $category,
        int $fieldCount,
    ): string {
        $svg = generate_icon_html($icon, size: IconSize::Medium)?->toHtml() ?? '';
        $fieldsLabel = $fieldCount === 1 ? '1 field' : $fieldCount . ' fields';

        return '<span class="flex items-start gap-3 py-0.5">'
            . '<span class="mt-0.5 shrink-0 text-primary-600 dark:text-primary-400">' . $svg . '</span>'
            . '<span class="min-w-0 flex-1">'
            . '<span class="flex flex-wrap items-center gap-2">'
            . '<span class="font-medium text-gray-950 dark:text-white">' . e($title) . '</span>'
            . '<span class="rounded-md bg-gray-100 px-1.5 py-0.5 text-xs font-medium text-gray-600 dark:bg-white/10 dark:text-gray-300">'
            . e($category)
            . '</span>'
            . '<span class="text-xs text-gray-500 dark:text-gray-400">' . e($fieldsLabel) . '</span>'
            . '</span>'
            . ($description !== ''
                ? '<span class="mt-0.5 block text-sm text-gray-500 dark:text-gray-400">' . e($description) . '</span>'
                : '')
            . '</span>'
            . '</span>';
    }

    public static function tableIconHtml(?string $key): HtmlString
    {
        $icon = self::resolve($key) ?? Heroicon::OutlinedClipboardDocumentList;
        $svg = generate_icon_html($icon, size: IconSize::Small)?->toHtml() ?? '';

        return new HtmlString(
            '<span class="inline-flex text-gray-500 dark:text-gray-400">' . $svg . '</span>'
        );
    }
}
