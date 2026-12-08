<?php

namespace App\Filament\Pages;

use App\Models\Order;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use UnitEnum;

class PrintCenter extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPrinter;

    protected static ?string $navigationLabel = 'Centre d’Impression & Factures';

    protected static ?string $title = 'Centre d’Impression, Factures & Étiquettes';

    protected static string|UnitEnum|null $navigationGroup = 'Commerce & COD';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.pages.print-center';

    public array $selectedIds = [];

    public function getOrders(): Collection
    {
        return Order::with(['items.product', 'documents'])
            ->whereNull('archived_at')
            ->orderByDesc('created_at')
            ->limit(40)
            ->get();
    }

    public function toggleAll(): void
    {
        $all = $this->getOrders()->pluck('id')->map(fn ($id) => (string) $id)->all();
        $this->selectedIds = count($this->selectedIds) === count($all) ? [] : $all;
    }
}
