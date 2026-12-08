<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Conta criada por um webhook de pagamento: o comprador define a senha por este link */
class AcessoLiberado extends Notification
{
    public function __construct(public string $token) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = route('password.reset', ['token' => $this->token, 'email' => $notifiable->email, 'convite' => 1]);

        return (new MailMessage)
            ->subject(__('Seu acesso ao Os Reviteiros está pronto'))
            ->greeting(__('Olá, :nome!', ['nome' => $notifiable->name]))
            ->line(__('Criamos a sua conta com o e-mail :email. Falta só definir a senha para entrar no site e no plugin.', ['email' => $notifiable->email]))
            ->action(__('Definir minha senha'), $url)
            ->line(__('O link vale por :dias dias. Depois disso, use "Esqueci minha senha" na tela de login.', [
                'dias' => intdiv((int) config('auth.passwords.convites.expire'), 1440),
            ]));
    }
}
