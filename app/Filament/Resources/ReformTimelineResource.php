<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ReformTimelineResource\Pages;
use App\Filament\Resources\ReformTimelineResource\RelationManagers;
use App\Models\ReformTimeline;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ReformTimelineResource extends Resource
{
    protected static ?string $model = ReformTimeline::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                //
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                //
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListReformTimelines::route('/'),
            'create' => Pages\CreateReformTimeline::route('/create'),
            'edit' => Pages\EditReformTimeline::route('/{record}/edit'),
        ];
    }
}
