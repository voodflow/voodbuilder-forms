<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Filament\Resources\FormResource\Pages;

use Illuminate\Support\HtmlString;
use Voodflow\Vforms\Models\Form;
use Voodflow\Vforms\Support\FormBuilderPreview;

/**
 * Avoid rebuilding the heavy Builder preview HTML on every Livewire request
 * (tab switches, field expand, visibility toggles) when the schema fingerprint
 * has not changed — keeps conditional field UI feeling instant.
 */
trait CachesBuilderPreview
{
    public ?string $vformsPreviewFingerprint = null;

    public ?string $vformsPreviewHtml = null;

    public function vformsBuilderPreviewContent(mixed $get, ?Form $record): HtmlString
    {
        $fingerprint = FormBuilderPreview::fingerprint($get, $record);

        if (
            $this->vformsPreviewFingerprint === $fingerprint
            && is_string($this->vformsPreviewHtml)
            && $this->vformsPreviewHtml !== ''
        ) {
            return new HtmlString($this->vformsPreviewHtml);
        }

        $html = FormBuilderPreview::html($get, $record);
        $this->vformsPreviewFingerprint = $fingerprint;
        $this->vformsPreviewHtml = $html->toHtml();

        return $html;
    }

    public function vformsInvalidateBuilderPreviewCache(): void
    {
        $this->vformsPreviewFingerprint = null;
        $this->vformsPreviewHtml = null;
    }
}
