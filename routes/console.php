<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Downgrade de quem cancelou, no fim do período pago
Schedule::command('reviteiros:efetivar-cancelamentos')->hourly();
