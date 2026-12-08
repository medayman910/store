<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use Filament\Widgets\Widget;

class AdminCommandBanner extends Widget
{
    protected static ?int $sort = 0;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.admin-command-banner';

    public function getPendingCount(): int
    {
        return Order::whereNull('archived_at')
            ->whereIn('commercial_status', ['new', 'confirmation_pending'])
            ->count();
    }
}
