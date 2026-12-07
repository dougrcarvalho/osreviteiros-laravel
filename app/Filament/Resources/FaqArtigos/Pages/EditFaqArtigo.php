<?php

namespace App\Filament\Resources\FaqArtigos\Pages;

use App\Filament\Resources\FaqArtigos\FaqArtigoResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditFaqArtigo extends EditRecord
{
    protected static string $resource = FaqArtigoResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
