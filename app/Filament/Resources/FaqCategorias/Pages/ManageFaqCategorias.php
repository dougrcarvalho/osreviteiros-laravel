<?php

namespace App\Filament\Resources\FaqCategorias\Pages;

use App\Filament\Resources\FaqCategorias\FaqCategoriaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageFaqCategorias extends ManageRecords
{
    protected static string $resource = FaqCategoriaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Nova categoria'),
        ];
    }
}
