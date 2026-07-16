<?php

namespace App\Filament\Widgets;

use App\Models\CitizenReport;
use Filament\Widgets\ChartWidget;

class ReportsByStatusWidget extends ChartWidget
{
    protected static ?string $heading = 'Reports by Verification Status';
    protected int|string|array $columnSpan = 1;
    protected static ?string $maxHeight = '300px';

    protected function getData(): array
    {
        $statuses = ['pending_review', 'verified', 'unverified', 'rejected'];

        return [
            'datasets' => [
                [
                    'label' => 'Reports',
                    'data' => collect($statuses)
                        ->map(fn ($status) => CitizenReport::where('verification_status', $status)->count())
                        ->toArray(),
                ],
            ],
            'labels' => ['Pending Review', 'Verified', 'Unverified', 'Rejected'],
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
