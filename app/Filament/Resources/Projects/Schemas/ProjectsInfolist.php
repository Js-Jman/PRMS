<?php

namespace App\Filament\Resources\Projects\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ProjectsInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Project Details')
                ->schema([
                    TextEntry::make('project_code')->badge()->color('fourth'),
                    TextEntry::make('name'),
                    TextEntry::make('start_date')
                        ->dateTime('F jS Y'),
                    TextEntry::make('end_date')
                        ->dateTime('F jS Y'),
                ])->columnSpanFull()->columns(2),
                Section::make('Client Details')
                ->schema([
                    TextEntry::make('company.client_name')
                        ->label('Client Name'),
                    TextEntry::make('company.company_name')
                        ->label('Company'),
                ])->columnSpanFull()->columns(2)
            ]);
    }
}
