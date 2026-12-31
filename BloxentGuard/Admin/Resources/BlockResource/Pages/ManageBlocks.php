<?php

namespace Paymenter\Extensions\Others\BloxentGuard\Admin\Resources\BlockResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Paymenter\Extensions\Others\BloxentGuard\Admin\Resources\BlockResource;

class ManageBlocks extends ManageRecords
{
    protected static string $resource = BlockResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('New block')->using(fn (array $data) => BlockResource::keep($data))];
    }
}
