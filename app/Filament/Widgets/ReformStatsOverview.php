<?php

namespace App\Filament\Widgets;

use App\Models\CitizenReport;
use App\Models\Reform;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ReformStatsOverview extends BaseWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make('Overall Reform Score', round(Reform::avg('overall_score') ?? 0) . '%')
                ->description('Average implementation score')
                ->color('success')
                ->icon('heroicon-o-chart-bar-square'),

            Stat::make('Citizen Reports', CitizenReport::count())
                ->description('Total reports received')
                ->color('info')
                ->icon('heroicon-o-inbox-stack'),

            Stat::make('Pending Review', CitizenReport::where('verification_status', 'pending_review')->count())
                ->description('Awaiting verification')
                ->color('warning')
                ->icon('heroicon-o-clock'),

            Stat::make('Verified Reports', CitizenReport::where('verification_status', 'verified')->count())
                ->description('Confirmed citizen evidence')
                ->color('success')
                ->icon('heroicon-o-check-circle'),
        ];
    }
}

