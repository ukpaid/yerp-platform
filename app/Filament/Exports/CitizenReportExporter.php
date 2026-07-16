<?php

namespace App\Filament\Exports;

use App\Models\CitizenReport;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;

class CitizenReportExporter extends Exporter
{
    protected static ?string $model = CitizenReport::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('reference')
                ->label('Reference'),

            ExportColumn::make('created_at')
                ->label('Submitted At'),

            ExportColumn::make('state.name')
                ->label('State'),

            ExportColumn::make('lga.name')
                ->label('LGA'),

            ExportColumn::make('ward')
                ->label('Ward'),

            ExportColumn::make('polling_unit')
                ->label('Polling Unit / Centre'),

            ExportColumn::make('category')
                ->label('Issue Category'),

            ExportColumn::make('severity')
                ->label('Priority Level'),

            ExportColumn::make('status')
                ->label('Report Status'),

            ExportColumn::make('verification_status')
                ->label('Verification Status'),

            ExportColumn::make('age_group')
                ->label('Age Group'),

            ExportColumn::make('anonymous')
                ->label('Anonymous'),

            ExportColumn::make('description')
                ->label('Description'),

            ExportColumn::make('incident_date')
                ->label('Incident Date'),

            ExportColumn::make('incident_time')
                ->label('Incident Time'),

            ExportColumn::make('people_affected')
                ->label('People Affected'),

            ExportColumn::make('has_witnesses')
                ->label('Other Witnesses'),

            ExportColumn::make('latitude')
                ->label('Latitude')
                ->enabledByDefault(false),

            ExportColumn::make('longitude')
                ->label('Longitude')
                ->enabledByDefault(false),

            /*
             * Personally identifiable information is available,
             * but disabled by default.
             */
            ExportColumn::make('reporter_name')
                ->label('Reporter Name')
                ->enabledByDefault(false),

            ExportColumn::make('reporter_phone')
                ->label('Reporter Phone')
                ->enabledByDefault(false),

            ExportColumn::make('reporter_email')
                ->label('Reporter Email')
                ->enabledByDefault(false),
        ];
    }

    public static function getCompletedNotificationBody(
        Export $export
    ): string {
        $body = 'Your citizen reports export has completed. ' .
            number_format($export->successful_rows) .
            ' row(s) were exported.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' ' .
                number_format($failedRowsCount) .
                ' row(s) failed.';
        }

        return $body;
    }
}
