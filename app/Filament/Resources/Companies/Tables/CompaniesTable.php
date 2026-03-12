<?php

namespace App\Filament\Resources\Companies\Tables;

use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class CompaniesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('')
                    ->searchable()
                    ->rowIndex(),
                TextColumn::make('client_name')
                    ->searchable()
                    ->formatStateUsing(fn (string $state): string => $state.'['.Str::of($state)->limit(3, '')->upper().']'),
                TextColumn::make('company_name')
                    ->searchable()
                    ->formatStateUsing(fn (string $state): string => $state.'['.Str::of($state)->limit(3, '')->upper().']'),
                TextColumn::make('created_at')
                    ->dateTime('F jS Y h:i A')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime('F jS Y h:i A')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make()->color('third'),
                    EditAction::make()->color('second'),
                ])
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
