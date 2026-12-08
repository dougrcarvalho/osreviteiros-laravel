{{-- Retorno do checkout (página de obrigado configurada na Hotmart). O plano é liberado pelo webhook, não por esta página. --}}
<x-layouts.app :title="__('Obrigado pela assinatura')">
    <x-slot:head><meta name="robots" content="noindex"></x-slot:head>

    <div class="rv-page">
        <div class="rv-container">
            <div class="rv-auth">
                <h1>{{ __('Obrigado pela assinatura!') }}</h1>
                <p>{{ __('Assim que o pagamento for confirmado, o acesso é liberado automaticamente.') }}</p>

                @auth
                    <p class="mt-3">{{ __('Se o plano ainda não aparecer, aguarde alguns minutos e atualize a página.') }}</p>
                    <div class="rv-auth__links">
                        <a href="{{ route('conta.plano') }}" class="rv-btn rv-btn--primary rv-btn--lg">{{ __('Ver meu plano') }}</a>
                        <a href="{{ route('familias.index') }}">{{ __('Ir para a biblioteca') }}</a>
                    </div>
                @else
                    <p class="mt-3">{{ __('Primeira compra? Enviamos um e-mail para você definir a senha. Confira também a caixa de spam.') }}</p>
                    <p class="mt-3">{{ __('Já tinha conta? Entre com o mesmo e-mail usado no pagamento.') }}</p>
                    <div class="rv-auth__links">
                        <a href="{{ route('login') }}" class="rv-btn rv-btn--primary rv-btn--lg">{{ __('Entrar') }}</a>
                        <a href="{{ route('password.request') }}">{{ __('Não recebeu o e-mail? Peça um link para criar a senha') }}</a>
                    </div>
                @endauth
            </div>
        </div>
    </div>
</x-layouts.app>
