<?php

namespace App\Console\Commands;

use App\Services\AssinaturaService;
use Illuminate\Console\Command;

class EfetivarCancelamentos extends Command
{
    protected $signature = 'reviteiros:efetivar-cancelamentos';

    protected $description = 'Aplica o downgrade das assinaturas canceladas cujo período pago terminou';

    public function handle(AssinaturaService $assinaturas): int
    {
        $this->info("Planos alterados: {$assinaturas->efetivarCancelamentos()}");

        return self::SUCCESS;
    }
}
