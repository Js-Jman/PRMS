<?php

namespace App\Filament\Resources\Companies\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CompaniesInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                ->schema([
                    TextEntry::make('client_name'),
                    TextEntry::make('company_name'),
                    TextEntry::make('address')->columnSpanFull()
                ])->columnSpanFull()->columns(2),
            ]);
    }
}
