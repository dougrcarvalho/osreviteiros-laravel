<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

/**
 * Usuários importados do WordPress (hash phpass) entram por aqui.
 */
class PasswordResetController extends Controller
{
    public function showForgot(): View
    {
        return view('auth.forgot-password');
    }

    public function sendLink(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email']]);

        Password::sendResetLink($request->only('email'));

        // Mesma resposta exista ou não a conta (não revela e-mails cadastrados)
        return back()->with('status', __('Se o e-mail estiver cadastrado, você receberá um link para redefinir a senha.'));
    }

    public function showReset(Request $request, string $token): View
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->query('email'), 'convite' => $request->boolean('convite')]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $request->validate([
            'token'    => ['required'],
            'email'    => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ]);

        // Link de boas-vindas (compra sem conta) tem broker próprio, com validade maior
        $status = Password::broker($request->boolean('convite') ? 'convites' : null)->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password'         => $password,
                    'wp_password_hash' => null,
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET && $request->user()) {
            return redirect()->route('conta.perfil')->with('success', __('Senha alterada com sucesso.'));
        }

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', __('Senha redefinida. Faça login com a nova senha.'))
            : back()->withInput($request->only('email'))->withErrors(['email' => __('Link inválido ou expirado.')]);
    }
}
