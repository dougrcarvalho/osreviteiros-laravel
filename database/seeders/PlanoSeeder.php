<?php

namespace Database\Seeders;

use App\Models\Plano;
use Illuminate\Database\Seeder;

class PlanoSeeder extends Seeder
{
    public function run(): void
    {
        $planos = [
            ['nome' => 'Grátis',  'slug' => 'gratis',  'wp_role' => 'usurio_grtis',      'pago' => false, 'ordem' => 1],
            ['nome' => 'Basic',   'slug' => 'basic',   'wp_role' => 'reviteiroa_basic',  'pago' => true,  'ordem' => 2],
            ['nome' => 'Plus',    'slug' => 'plus',    'wp_role' => 'reviteiro_plus',    'pago' => true,  'ordem' => 3],
            ['nome' => 'Premium', 'slug' => 'premium', 'wp_role' => 'reviteiro_premium', 'pago' => true,  'ordem' => 4],
        ];

        foreach ($planos as $plano) {
            // Variável vazia não apaga o link cadastrado no painel (o seeder roda a cada deploy)
            $checkout = config("reviteiros.checkout.{$plano['slug']}");

            Plano::updateOrCreate(
                ['slug' => $plano['slug']],
                $plano + ($checkout ? ['checkout_url' => $checkout] : []),
            );
        }
    }
}
