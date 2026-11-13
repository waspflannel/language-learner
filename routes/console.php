<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;

Artisan::command('app:create-user {email} {--name=Jaden}', function (string $email) {
    $password = $this->secret('Password');

    User::query()->updateOrCreate(
        ['email' => $email],
        ['name' => $this->option('name'), 'password' => $password],
    );

    $this->info("User {$email} is ready. Log in at ".url('/login'));
})->purpose('Create (or reset the password of) the single app user');
