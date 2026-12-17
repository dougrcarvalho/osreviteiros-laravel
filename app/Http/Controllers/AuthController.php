<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Services\CadastroService;
use App\Services\PlanoService;
use App\Support\OrigemAnuncio;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showRegister(Request $request, PlanoService $planos): View
    {
        $oferecidos = $planos->oferecidos();

        return view('auth.register', [
            'planos'         => $oferecidos,
            'planoEscolhido' => $oferecidos->firstWhere('slug', $request->query('plano'))?->slug ?? 'gratis',
        ]);
    }

    public function register(RegisterRequest $request, CadastroService $cadastro, PlanoService $planos): RedirectResponse
    {
        $user = $cadastro->cadastrar($request->validated());

        Auth::login($user);
        $request->session()->regenerate();

        if ($checkout = $cadastro->checkoutUrl($planos->porSlug($request->validated('plano')), $user)) {
            return redirect()->away(OrigemAnuncio::noCheckout($checkout, OrigemAnuncio::daRequisicao($request)));
        }

        return redirect()->intended(route('familias.index'))
            ->with('success', __('Bem-vindo(a) aos Reviteiros!'));
    }

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();
        $request->session()->regenerate();

        // Depois do login sempre vai para a biblioteca de famílias
        $request->session()->forget('url.intended');

        return redirect()->route('familias.index');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('familias.index');
    }
}
