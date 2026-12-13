<?php

use App\Services\StoreAutomationService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('adrin:run-automations', function () {
    $summary = app(StoreAutomationService::class)->runScheduledRules();
    $this->info('Automations exécutées : ' . json_encode($summary));

    return 0;
})->purpose('Exécuter les règles d’automatisation ADRIN (retards, stock bas, annulations, avis)');

Artisan::command('adrin:daily-digest {--force : Ignorer le toggle et envoyer immédiatement}', function () {
    $res = app(StoreAutomationService::class)->sendDailyDigest((bool) $this->option('force'));
    $this->info($res['message']);

    return ($res['ok'] ?? false) ? 0 : 1;
})->purpose('Envoyer le bilan quotidien ADRIN sur Telegram');

Schedule::command('adrin:run-automations')
    ->everyFifteenMinutes()
    ->withoutOverlapping();

Schedule::command('adrin:daily-digest')
    ->dailyAt('21:00')
    ->timezone('Africa/Casablanca')
    ->withoutOverlapping();
