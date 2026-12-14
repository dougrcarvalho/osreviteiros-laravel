<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;

/** Se as tentativas acabarem, o envio fica em failed_jobs (php artisan queue:retry) */
class EnviarCadastroPluglead implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public function __construct(public array $corpo) {}

    /** Segundos entre as tentativas */
    public function backoff(): array
    {
        return [60, 300, 900, 3600];
    }

    public function handle(): void
    {
        Http::timeout(10)
            ->post(config('services.pluglead.webhook_url'), $this->corpo)
            ->throw();
    }
}
