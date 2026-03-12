<?php

namespace App\Filament\Resources\Projects\Tables;

use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ProjectsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->rowIndex()
                    ->label('')
                    ->searchable(),
                TextColumn::make('project_code')
                    ->badge()
                    ->color('fourth')
                    ->searchable(),
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('start_date')
                    ->dateTime('F jS Y')
                    ->sortable(),
                TextColumn::make('end_date')
                    ->dateTime('F jS Y')
                    ->sortable(),
                TextColumn::make('company.client_name')
                    ->label('Client')
                    ->searchable(),
                TextColumn::make('company.company_name')
                    ->label('Company')
                    ->searchable(),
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
