<?php

namespace App\Filament\Widgets;

use App\Models\Reform;
use Filament\Widgets\ChartWidget;

class ReformScoreTrendWidget extends ChartWidget
{
    protected static ?string $heading = 'Reform Scores by Area';
    protected int|string|array $columnSpan = 1;
    protected static ?string $maxHeight = '300px';

    protected function getData(): array
    {
        $reforms = Reform::query()->orderBy('overall_score', 'desc')->get();

        return [
            'datasets' => [
                [
                    'label' => 'Score',
                    'data' => $reforms->pluck('overall_score')->toArray(),
                ],
            ],
            'labels' => $reforms->pluck('title')->toArray(),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
