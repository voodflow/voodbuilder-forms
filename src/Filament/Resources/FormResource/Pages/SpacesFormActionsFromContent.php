<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Filament\Resources\FormResource\Pages;

use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Component;

/**
 * Breathing room between the form tabs and Save / Cancel.
 */
trait SpacesFormActionsFromContent
{
    public function getFormActionsContentComponent(): Component
    {
        return Actions::make($this->getFormActions())
            ->alignment($this->getFormActionsAlignment())
            ->fullWidth($this->hasFullWidthFormActions())
            ->sticky($this->areFormActionsSticky())
            ->extraAttributes(['class' => 'mt-8 pt-2'])
            ->key('form-actions');
    }
}
