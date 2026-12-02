<?php

namespace App\Filament\Resources\Funcionarios\Pages;

use App\Filament\Resources\Funcionarios\FuncionarioResource;
use App\Models\Plano;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageFuncionarios extends ManageRecords
{
    protected static string $resource = FuncionarioResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Novo funcionário')
                ->using(function (array $data) {
                    // E-mail de um usuário existente: promove em vez de criar
                    if ($cliente = FuncionarioResource::clienteComEmail($data['email'])) {
                        $cliente->update($data);

                        return $cliente;
                    }

                    return FuncionarioResource::getModel()::create($data);
                })
                ->mutateDataUsing(fn (array $data) => $data + ['plano_id' => Plano::where('slug', Plano::GRATIS)->value('id')]),
        ];
    }
}
