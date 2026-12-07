<?php

namespace Tests\Feature;

use App\Models\PluginDownload;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Tests\TestCase;

class PluginDownloadTest extends TestCase
{
    use DatabaseTruncation;

    protected function setUp(): void
    {
        parent::setUp();

        config(['reviteiros.home.plugin_url' => 'https://arquivos.test/plugin.exe']);
    }

    public function test_conta_o_download_e_redireciona_para_o_instalador(): void
    {
        $this->get('/plugin/download')->assertRedirect('https://arquivos.test/plugin.exe');

        $user = User::factory()->create();
        $this->actingAs($user)->get('/plugin/download')->assertRedirect();

        $this->assertSame(2, PluginDownload::count());
        $this->assertSame(1, PluginDownload::where('user_id', $user->id)->count());
    }

    public function test_robos_nao_sao_contados(): void
    {
        $this->get('/plugin/download', ['User-Agent' => 'Googlebot/2.1'])->assertRedirect();

        $this->assertSame(0, PluginDownload::count());
    }

    public function test_sem_o_arquivo_no_servidor_responde_404_sem_contar(): void
    {
        config(['reviteiros.home.plugin_url' => null, 'reviteiros.home.plugin_arquivo' => 'nao-existe.exe']);

        $this->get('/plugin/download')->assertNotFound();

        $this->assertSame(0, PluginDownload::count());
    }
}
