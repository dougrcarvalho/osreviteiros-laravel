<?php

namespace App\Services;

use App\Enums\OrigemPlano;
use App\Models\Plano;
use App\Models\User;
use App\Notifications\AcessoLiberado;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Throwable;

class CadastroService
{
    public function __construct(
        private PlanoService $planos,
        private AssinaturaService $assinaturas,
        private PlugleadService $pluglead,
    ) {}

    /**
     * Todo cadastro nasce no plano grátis. O plano pago escolhido só é
     * aplicado pelo webhook (Hotmart/Eduzz) após a confirmação do pagamento.
     *
     * @param  array{name: string, email: string, password: string, telefone?: ?string}  $dados
     * @param  array|null  $eduzz  notificação da Eduzz que originou a conta
     */
    public function cadastrar(array $dados, ?array $eduzz = null): User
    {
        $user = User::create([
            'name'     => $dados['name'],
            'email'    => $dados['email'],
            'password' => $dados['password'],
            'telefone' => $dados['telefone'] ?? null,
        ]);

        $this->assinaturas->alterarPlano($user, $this->planos->gratis(), OrigemPlano::Cadastro);

        event(new Registered($user));

        $this->pluglead->avisarCadastro($user, $eduzz);

        return $user;
    }

    /** Comprou sem ter conta: cria e envia o link para definir a senha */
    public function cadastrarComprador(string $nome, string $email, ?array $eduzz = null, ?string $telefone = null): User
    {
        $user = $this->cadastrar(['name' => $nome, 'email' => $email, 'password' => Str::random(40), 'telefone' => $this->telefone($telefone)], $eduzz);

        try {
            $user->notify(new AcessoLiberado(Password::broker('convites')->createToken($user)));
        } catch (Throwable $e) {
            // Falha no e-mail não pode impedir a liberação do plano
            report($e);
        }

        return $user;
    }

    /** Telefone vindo do gateway: só os dígitos, e nada se não parecer um número */
    private function telefone(?string $telefone): ?string
    {
        $limpo = preg_replace('/[^\d+]/', '', (string) $telefone);

        return preg_match('/^\+?\d{10,15}$/', $limpo) ? $limpo : null;
    }

    /** URL de checkout do plano escolhido, se for pago */
    public function checkoutUrl(?Plano $plano, User $user): ?string
    {
        if (! $plano?->isPago() || ! $plano->checkout_url) {
            return null;
        }

        return $this->comComprador($plano->checkout_url, $user);
    }

    /** Hotmart/Eduzz pré-preenchem o e-mail; o webhook usa o mesmo e-mail para achar o usuário */
    public function comComprador(string $checkout, User $user): string
    {
        $separador = str_contains($checkout, '?') ? '&' : '?';

        return $checkout.$separador.http_build_query(['email' => $user->email, 'name' => $user->name]);
    }
}
