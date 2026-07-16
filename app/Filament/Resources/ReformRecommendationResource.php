<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ReformRecommendationResource\Pages;
use App\Filament\Resources\ReformRecommendationResource\RelationManagers;
use App\Models\ReformRecommendation;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ReformRecommendationResource extends Resource
{
    protected static ?string $model = ReformRecommendation::class;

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
            'index' => Pages\ListReformRecommendations::route('/'),
            'create' => Pages\CreateReformRecommendation::route('/create'),
            'edit' => Pages\EditReformRecommendation::route('/{record}/edit'),
        ];
    }
}
