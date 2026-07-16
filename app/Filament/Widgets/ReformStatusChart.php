<?php

namespace App\Filament\Widgets;

use App\Models\Reform;
use Filament\Widgets\ChartWidget;

class ReformStatusChart extends ChartWidget
{
    protected static ?string $heading = 'Reform Status Breakdown';

    protected int|string|array $columnSpan = 1;

    protected static ?string $maxHeight = '300px';

    protected function getData(): array
    {
        $statuses = ['Implemented', 'In Progress', 'Partial', 'Delayed', 'Not Started'];

        return [
            'datasets' => [
                [
                    'label' => 'Reforms',
                    'data' => collect($statuses)
                        ->map(fn ($status) => Reform::where('status', $status)->count())
                        ->toArray(),
                ],
            ],
            'labels' => $statuses,
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
