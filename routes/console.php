<?php

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('admin:create', function (): int {
    $name = trim((string) $this->ask('Administrator name'));
    $email = strtolower(trim((string) $this->ask('Administrator email')));

    $validator = Validator::make(compact('name', 'email'), [
        'name' => ['required', 'string', 'max:255'],
        'email' => ['required', 'email', 'max:255', 'unique:users,email'],
    ]);

    if ($validator->fails()) {
        foreach ($validator->errors()->all() as $error) {
            $this->error($error);
        }

        return Command::FAILURE;
    }

    $password = (string) $this->secret('Password (minimum 12 characters)');
    $confirmation = (string) $this->secret('Confirm password');
    $passwordValidator = Validator::make(['password' => $password], [
        'password' => ['required', 'string', 'min:12'],
    ]);

    if ($passwordValidator->fails() || ! hash_equals($password, $confirmation)) {
        $this->error($passwordValidator->errors()->first('password') ?: 'The password confirmation does not match.');

        return Command::FAILURE;
    }

    if (! $this->confirm('Create this active administrator account?', false)) {
        $this->comment('Administrator creation cancelled.');

        return Command::SUCCESS;
    }

    $user = User::query()->make(['name' => $name, 'email' => $email, 'password' => $password]);
    $user->is_admin = true;
    $user->is_active = true;
    $user->save();

    $this->info('Administrator account created.');

    return Command::SUCCESS;
})->purpose('Interactively create an active admin account without a default password');
