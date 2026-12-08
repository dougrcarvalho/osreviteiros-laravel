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
    ) {}

    /**
     * Todo cadastro nasce no plano grátis. O plano pago escolhido só é
     * aplicado pelo webhook (Hotmart/Eduzz) após a confirmação do pagamento.
     *
     * @param  array{name: string, email: string, password: string}  $dados
     */
    public function cadastrar(array $dados): User
    {
        $user = User::create([
            'name'     => $dados['name'],
            'email'    => $dados['email'],
            'password' => $dados['password'],
        ]);

        $this->assinaturas->alterarPlano($user, $this->planos->gratis(), OrigemPlano::Cadastro);

        event(new Registered($user));

        return $user;
    }

    /** Comprou sem ter conta: cria e envia o link para definir a senha */
    public function cadastrarComprador(string $nome, string $email): User
    {
        $user = $this->cadastrar(['name' => $nome, 'email' => $email, 'password' => Str::random(40)]);

        try {
            $user->notify(new AcessoLiberado(Password::broker('convites')->createToken($user)));
        } catch (Throwable $e) {
            // Falha no e-mail não pode impedir a liberação do plano
            report($e);
        }

        return $user;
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
