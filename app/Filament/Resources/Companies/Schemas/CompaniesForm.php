<?php

namespace App\Filament\Resources\Companies\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CompaniesForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                ->schema([
                    TextInput::make('client_name')
                        ->required(),
                    TextInput::make('company_name')
                        ->required(),
                    Textarea::make('address')
                        ->required()
                        ->columnSpanFull(),
                ])->columnSpanFull()->columns(2)
            ]);
    }
}
