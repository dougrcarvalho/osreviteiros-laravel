<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\CadastroService;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\CriaCatalogo;
use Tests\TestCase;

class PlugleadTest extends TestCase
{
    use CriaCatalogo, DatabaseTruncation;

    private const URL = 'https://pluglead.test/webhook/abc';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedCatalogo();
        Notification::fake();
        Http::fake();

        config([
            'services.pluglead.webhook_url' => self::URL,
            'reviteiros.webhooks.eduzz'     => ['gratis' => 'cg', 'basic' => null, 'plus' => null, 'premium' => null],
        ]);
    }

    public function test_cadastro_envia_nome_e_email_no_formato_da_eduzz(): void
    {
        app(CadastroService::class)->cadastrar(['name' => 'Maria', 'email' => 'maria@exemplo.com', 'password' => 'segredo123', 'telefone' => '11912345678']);

        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request->url() === self::URL
            && $request['event'] === 'myeduzz.invoice_paid'
            && $request['data']['buyer'] === ['name' => 'Maria', 'email' => 'maria@exemplo.com', 'phone' => '11912345678', 'cellphone' => '11912345678']
            && ! str_contains($request->body(), 'segredo123'));
    }

    public function test_conta_criada_pela_eduzz_repassa_a_notificacao_sem_os_segredos(): void
    {
        $this->postJson('/wp-json/automatorwp/webhooks/cg', [
            'event' => 'myeduzz.invoice_paid',
            'data'  => [
                'buyer'    => ['name' => 'Maria', 'email' => 'maria@exemplo.com', 'cellphone' => '11999999999'],
                'producer' => ['originSecret' => 'nao-enviar'],
            ],
        ])->assertOk();

        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request['data']['buyer']['cellphone'] === '11999999999'
            && ! str_contains($request->body(), 'nao-enviar'));
    }

    public function test_conta_que_ja_existe_nao_envia(): void
    {
        User::factory()->create(['email' => 'maria@exemplo.com']);

        $this->post('/wp-json/automatorwp/webhooks/cg', ['cus_email' => 'maria@exemplo.com'])->assertOk();

        Http::assertNothingSent();
    }

    public function test_sem_url_configurada_nao_envia(): void
    {
        config(['services.pluglead.webhook_url' => null]);

        app(CadastroService::class)->cadastrar(['name' => 'Maria', 'email' => 'maria@exemplo.com', 'password' => 'segredo123']);

        Http::assertNothingSent();
    }
}
