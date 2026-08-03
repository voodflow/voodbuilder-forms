<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support\DataSources\Contracts;

/**
 * Optional contract for data-source callbacks / drivers that can advertise
 * suggestible `resolved.*.meta.*` keys for Checks / gates autocomplete.
 *
 * Host lookups should implement this so Filament can list real meta tokens
 * without Vforms hardcoding application-specific keys.
 */
interface SuggestsMetaKeys
{
    /**
     * Meta keys this source may expose on each resolved row.
     *
     * @param  array<string, mixed>  $config  Driver / FormDataSource config
     * @return list<string>
     */
    public function suggestMetaKeys(array $config = []): array;
}
