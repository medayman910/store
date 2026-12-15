<?php

namespace App\Filament\Resources\AbandonedCheckouts\Pages;

use App\Filament\Resources\AbandonedCheckouts\AbandonedCheckoutResource;
use Filament\Resources\Pages\ManageRecords;

class ManageAbandonedCheckouts extends ManageRecords
{
    protected static string $resource = AbandonedCheckoutResource::class;
}
