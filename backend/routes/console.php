<?php

use App\Models\EmailOtp;
use App\Models\RefreshToken;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(fn () => EmailOtp::query()->where('updated_at', '<', now()->subDay())->delete())
    ->daily()
    ->name('prune-email-otps');

Schedule::command('model:prune', ['--model' => [RefreshToken::class]])->daily();
Schedule::command('sanctum:prune-expired --hours=24')->daily();
Schedule::command('carts:prune-stale')->daily();
