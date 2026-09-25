<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Filament\Resources\FormResource\Pages;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\HtmlString;
use Voodflow\Vforms\Models\Form;
use Voodflow\Vforms\Support\FormBuilderPreview;

/**
 * Avoid rebuilding the heavy Builder preview HTML on every Livewire request
 * (tab switches, field expand, visibility toggles) when the schema fingerprint
 * has not changed — keeps conditional field UI feeling instant.
 *
 * Preview HTML is cached server-side only (never in Livewire public state) so
 * Save and other actions do not serialize megabytes of HTML on each round-trip.
 */
trait CachesBuilderPreview
{
    public ?string $vformsPreviewFingerprint = null;

    public function vformsBuilderPreviewContent(mixed $get, ?Form $record): HtmlString
    {
        $fingerprint = FormBuilderPreview::fingerprint($get, $record);
        $cacheKey = $this->vformsPreviewCacheKey($fingerprint);

        if (
            $this->vformsPreviewFingerprint === $fingerprint
            && is_string($cached = Cache::get($cacheKey))
            && $cached !== ''
        ) {
            return new HtmlString($cached);
        }

        $html = FormBuilderPreview::html($get, $record);
        $this->vformsPreviewFingerprint = $fingerprint;
        Cache::put($cacheKey, $html->toHtml(), now()->addHour());

        return $html;
    }

    public function vformsInvalidateBuilderPreviewCache(): void
    {
        if (is_string($this->vformsPreviewFingerprint) && $this->vformsPreviewFingerprint !== '') {
            Cache::forget($this->vformsPreviewCacheKey($this->vformsPreviewFingerprint));
        }

        $this->vformsPreviewFingerprint = null;
    }

    private function vformsPreviewCacheKey(string $fingerprint): string
    {
        $recordKey = 'new';
        if (property_exists($this, 'record') && $this->record instanceof Form) {
            $recordKey = (string) $this->record->getKey();
        }

        return 'vforms:builder-preview:' . $recordKey . ':' . $this->getId() . ':' . $fingerprint;
    }
}
