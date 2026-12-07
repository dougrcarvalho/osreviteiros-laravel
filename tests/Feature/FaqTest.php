<?php

namespace Tests\Feature;

use App\Filament\Resources\FaqArtigos\Pages\CreateFaqArtigo;
use App\Filament\Resources\FaqArtigos\Pages\EditFaqArtigo;
use App\Filament\Resources\FaqCategorias\Pages\ManageFaqCategorias;
use App\Models\FaqArtigo;
use App\Models\FaqCategoria;
use App\Models\User;
use Database\Seeders\FaqSeeder;
use Filament\Actions\CreateAction;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class FaqTest extends TestCase
{
    use DatabaseTruncation;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->seed(FaqSeeder::class);
    }

    private function faq(string $caminho = '/'): string
    {
        return 'http://'.config('reviteiros.faq_central.dominio').$caminho;
    }

    public function test_importa_o_conteudo_inicial_uma_unica_vez(): void
    {
        $this->seed(FaqSeeder::class);

        $this->assertSame(4, FaqCategoria::count());
        $this->assertSame(23, FaqArtigo::count());

        // Toda imagem citada nas respostas foi copiada para o disco público
        preg_match_all('#/storage/(faq/[^"]+)#', FaqArtigo::pluck('conteudo')->implode(''), $imagens);
        $this->assertNotEmpty($imagens[1]);
        Storage::disk('public')->assertExists($imagens[1]);
    }

    public function test_central_responde_no_subdominio_e_o_site_continua_no_principal(): void
    {
        $this->get($this->faq())->assertOk()->assertSee('Encontre rapidamente')->assertSee('Pagamentos');
        $this->get($this->faq('/colecoes/conta'))->assertOk()->assertSee('Não lembro minha senha');
        $this->get($this->faq('/artigos/nao-lembro-minha-senha'))->assertOk()->assertSee('link de redefinição');
        $this->get($this->faq('/artigos/o-que-e-o-plugin-reviteiros-para-revit'))->assertOk()->assertSee('<img', false)->assertSee('/storage/faq/', false);

        $this->get(config('app.url').'/')->assertOk()->assertDontSee('Encontre rapidamente respostas');
        $this->get(config('app.url').'/artigos/nao-lembro-minha-senha')->assertNotFound();
    }

    public function test_paginas_do_site_no_subdominio_voltam_para_o_dominio_principal(): void
    {
        $principal = rtrim(config('app.url'), '/');

        $this->get($this->faq('/familias-revit?cat=portas'))->assertStatus(301)->assertRedirect($principal.'/familias-revit?cat=portas');
        $this->get($this->faq('/admin'))->assertRedirect($principal.'/admin');
        $this->get($this->faq('/en/cadastro'))->assertRedirect($principal.'/en/cadastro');
        $this->post($this->faq('/login'))->assertNotFound();
    }

    public function test_busca_ignora_acentos_e_marcacao_html(): void
    {
        $this->get($this->faq('/?q=fidelidade'))->assertOk()->assertSee('tem fidelidade ou tempo mínimo?');
        $this->get($this->faq('/?q=nao+lembro+senha'))->assertSee('Não lembro minha senha');
        $this->get($this->faq('/?q=href'))->assertSee('0 resultados');
        $this->get($this->faq('/?q=%25'))->assertOk();
    }

    public function test_rascunho_e_categoria_desativada_nao_aparecem(): void
    {
        FaqArtigo::where('slug', 'nao-lembro-minha-senha')->update(['publicado' => false]);
        $this->get($this->faq('/artigos/nao-lembro-minha-senha'))->assertNotFound();
        $this->get($this->faq('/colecoes/conta'))->assertDontSee('Não lembro minha senha');

        FaqCategoria::where('slug', 'pagamentos')->update(['ativa' => false]);
        $this->get($this->faq('/colecoes/pagamentos'))->assertNotFound();
        $this->get($this->faq('/artigos/assinatura-reviteiros-tem-fidelidade-ou-tempo-minimo'))->assertNotFound();
        $this->get($this->faq('/?q=fidelidade'))->assertDontSee('tem fidelidade ou tempo mínimo?');
    }

    public function test_resposta_e_sanitizada(): void
    {
        FaqArtigo::where('slug', 'nao-lembro-minha-senha')->first()->update(['conteudo' => '<p onclick="roubar()">Oi</p><script>roubar()</script>']);

        $this->get($this->faq('/artigos/nao-lembro-minha-senha'))->assertSee('Oi')->assertDontSee('roubar()', false);
    }

    public function test_avaliacao_conta_um_voto_por_sessao(): void
    {
        $url = $this->faq('/artigos/nao-lembro-minha-senha/avaliacao');

        $this->post($url, ['util' => 1])->assertRedirect();
        $this->post($url, ['util' => 0])->assertRedirect();

        $artigo = FaqArtigo::where('slug', 'nao-lembro-minha-senha')->first();
        $this->assertSame([1, 0], [$artigo->votos_sim, $artigo->votos_nao]);
    }

    public function test_editor_cria_categoria_e_pergunta_pelo_painel(): void
    {
        $this->actingAs(User::factory()->create(['funcao' => 'editor']));

        Livewire::test(ManageFaqCategorias::class)
            ->callAction(CreateAction::class, ['nome' => 'Cursos', 'slug' => 'cursos', 'icone' => 'ti-school', 'ordem' => 5, 'ativa' => true])
            ->assertHasNoActionErrors();

        $categoria = FaqCategoria::where('slug', 'cursos')->firstOrFail();

        Livewire::test(CreateFaqArtigo::class)
            ->fillForm(['titulo' => 'Tem certificado?', 'slug' => 'tem-certificado', 'faq_categoria_id' => $categoria->id, 'conteudo' => '<p>Sim, ao concluir.</p>'])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->get($this->faq('/artigos/tem-certificado'))->assertOk()->assertSee('Sim, ao concluir.');
    }

    public function test_salvar_no_painel_preserva_imagens_e_links_importados(): void
    {
        $this->actingAs(User::factory()->create(['funcao' => 'editor']));
        $artigo = FaqArtigo::where('slug', 'o-que-e-o-plugin-reviteiros-para-revit')->first();

        Livewire::test(EditFaqArtigo::class, ['record' => $artigo->id])->call('save')->assertHasNoFormErrors();

        $conteudo = $artigo->fresh()->conteudo;
        $this->assertSame(3, substr_count($conteudo, 'src="/storage/faq/'));
        $this->assertStringContainsString('href="https://osreviteiros.com.br"', $conteudo);
        $this->assertStringContainsString('<h3>', $conteudo);
    }
}
