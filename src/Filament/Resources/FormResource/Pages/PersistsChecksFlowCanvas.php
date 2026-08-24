<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Filament\Resources\FormResource\Pages;

use Voodflow\Vforms\Support\ChecksFlowCanvas;
use Voodflow\Vforms\Support\ChecksFlowFromChecks;
use Voodflow\Vforms\Support\ChecksFlowSync;

/**
 * Livewire bridge for the experimental Checks ReactFlow canvas.
 */
trait PersistsChecksFlowCanvas
{
    /**
     * Debounced save from the React canvas (does not run full form validation).
     *
     * @param  array<string, mixed>  $canvas
     */
    public function persistChecksFlowCanvas(array $canvas): string
    {
        $normalized = ChecksFlowFromChecks::withoutFieldNodes(
            ChecksFlowCanvas::normalize($canvas),
        );

        if (! isset($this->data) || ! is_array($this->data)) {
            return '';
        }

        $schema = is_array($this->data['schema'] ?? null) ? $this->data['schema'] : [];
        $preview = ChecksFlowSync::exportSimpleChecks($normalized);
        $normalized['sync_note'] = $preview['note'];
        $schema = ChecksFlowCanvas::putIntoSchema($schema, $normalized);
        $this->data['schema'] = $schema;

        return $preview['note'];
    }
}
