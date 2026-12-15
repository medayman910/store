<?php

namespace App\Filament\Resources\BlacklistedEntries\Pages;

use App\Filament\Resources\BlacklistedEntries\BlacklistedEntryResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageBlacklistedEntries extends ManageRecords
{
    protected static string $resource = BlacklistedEntryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Bloquer un numéro / IP'),
        ];
    }
}
