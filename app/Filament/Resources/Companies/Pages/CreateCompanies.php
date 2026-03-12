<?php

namespace App\Filament\Resources\Companies\Pages;

use App\Filament\Resources\Companies\CompaniesResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCompanies extends CreateRecord
{
    protected static string $resource = CompaniesResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
