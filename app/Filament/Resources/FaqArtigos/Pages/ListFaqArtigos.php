<?php

namespace App\Filament\Resources\FaqArtigos\Pages;

use App\Filament\Resources\FaqArtigos\FaqArtigoResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListFaqArtigos extends ListRecords
{
    protected static string $resource = FaqArtigoResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Nova pergunta')];
    }
}
