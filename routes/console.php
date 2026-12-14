<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Downgrade de quem cancelou, no fim do período pago
Schedule::command('reviteiros:efetivar-cancelamentos')->hourly();

// Envios em fila (Pluglead). Sem worker próprio: o scheduler esvazia a fila a cada minuto
Schedule::command('queue:work --stop-when-empty')->everyMinute()->withoutOverlapping(10);
