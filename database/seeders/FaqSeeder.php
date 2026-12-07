<?php

namespace Database\Seeders;

use App\Models\FaqCategoria;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Conteúdo inicial da central de ajuda (convertido dos documentos Word).
 * Só roda com a central vazia: depois disso, quem manda é o painel, e um novo
 * deploy não desfaz edições nem recria o que foi excluído.
 */
class FaqSeeder extends Seeder
{
    public function run(): void
    {
        if (FaqCategoria::exists()) {
            return;
        }

        $base = database_path('seeders/faq');

        foreach (File::files("{$base}/imagens") as $imagem) {
            Storage::disk('public')->put('faq/'.$imagem->getFilename(), $imagem->getContents());
        }

        foreach (File::json("{$base}/indice.json") as $ordem => $dados) {
            $categoria = FaqCategoria::create([
                ...collect($dados)->except('artigos')->all(),
                'ordem' => $ordem + 1,
            ]);

            foreach ($dados['artigos'] as $posicao => $artigo) {
                $categoria->artigos()->create([
                    ...$artigo,
                    'conteudo' => File::get("{$base}/artigos/{$artigo['slug']}.html"),
                    'ordem'    => $posicao + 1,
                ]);
            }
        }
    }
}
