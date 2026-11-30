<?php

use App\Models\User;
use App\Services\Review\ReviewScheduler;
use Illuminate\Support\Facades\Artisan;

Artisan::command('app:create-user {email} {--name=Jaden}', function (string $email) {
    $password = $this->secret('Password');

    User::query()->updateOrCreate(
        ['email' => $email],
        ['name' => $this->option('name'), 'password' => $password],
    );

    $this->info("User {$email} is ready. The app signs in as the first user automatically.");
})->purpose('Create (or reset the password of) the single app user');

Artisan::command('app:reset-scheduling {--wipe-history : Also delete every review log} {--force : Skip the confirmation}', function (ReviewScheduler $scheduler) {
    $wipeHistory = (bool) $this->option('wipe-history');
    $question = $wipeHistory
        ? 'Reset every card and letter to new AND delete all review history?'
        : 'Reset every card and letter to new? Review history is kept for the RWKV model.';

    if (! $this->option('force') && ! $this->confirm($question)) {
        $this->line('Nothing changed.');

        return;
    }

    $result = $scheduler->resetAll($wipeHistory);

    $this->info("Reset {$result['cards']} cards and {$result['letters']} letter items to new.");
    $this->line($wipeHistory
        ? "Deleted {$result['logs_deleted']} review logs. The RWKV sidecar replays the empty history on its next request."
        : 'Review logs kept.');
})->purpose('Reset all word cards and letter items to new so the RWKV scheduler starts them fresh');
