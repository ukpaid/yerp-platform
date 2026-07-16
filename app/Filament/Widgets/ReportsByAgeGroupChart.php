<?php

namespace App\Filament\Widgets;

use App\Models\CitizenReport;
use Filament\Widgets\ChartWidget;

class ReportsByAgeGroupChart extends ChartWidget
{
    protected static ?string $heading = 'Citizen Reports by Age Group';

    protected static ?string $description =
        'Age distribution of people submitting electoral reports.';

    protected static ?int $sort = 3;

    protected static ?string $maxHeight = '280px';

    protected int|string|array $columnSpan = 1;

    protected static ?string $pollingInterval = null;

    protected function getData(): array
    {
        $groups = [
            '18-24' => '18–24',
            '25-34' => '25–34',
            '35-44' => '35–44',
            '45-54' => '45–54',
            '55-64' => '55–64',
            '65+' => '65+',
            'prefer_not_to_say' => 'Not disclosed',
            '__missing__' => 'Not provided',
        ];

        $counts = CitizenReport::query()
            ->selectRaw("
                CASE
                    WHEN age_group IS NULL OR age_group = ''
                    THEN '__missing__'
                    ELSE age_group
                END AS age_band,
                COUNT(*) AS total
            ")
            ->groupBy('age_band')
            ->pluck('total', 'age_band');

        return [
            'datasets' => [
                [
                    'label' => 'Citizen reports',
                    'data' => collect($groups)
                        ->keys()
                        ->map(
                            fn (string $key): int =>
                                (int) ($counts[$key] ?? 0)
                        )
                        ->values()
                        ->all(),

                    'backgroundColor' => [
                        '#22c55e',
                        '#06b6d4',
                        '#8b5cf6',
                        '#f59e0b',
                        '#f97316',
                        '#e11d48',
                        '#64748b',
                        '#cbd5e1',
                    ],

                    'borderColor' => '#0f172a',
                    'borderWidth' => 2,
                    'hoverOffset' => 6,
                ],
            ],

            'labels' => array_values($groups),
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getOptions(): array
    {
        return [
            'responsive' => true,
            'maintainAspectRatio' => false,

            'cutout' => '62%',

            'plugins' => [
                'legend' => [
                    'position' => 'bottom',
                    'labels' => [
                        'usePointStyle' => true,
                        'boxWidth' => 10,
                        'padding' => 16,
                    ],
                ],

                'tooltip' => [
                    'enabled' => true,
                ],
            ],
        ];
    }
}
