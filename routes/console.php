<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

Artisan::command('agi:create-mel {email} {name}', function (string $email, string $name) {
    $password = $this->secret('Kata sandi Manager MEL (minimal 12 karakter)');
    $fields = Validator::make(compact('email', 'name', 'password'), [
        'email' => ['required', 'email', 'max:254', 'unique:users'],
        'name' => ['required', 'string', 'max:180'],
        'password' => ['required', Password::min(12)],
    ])->validate();
    User::create($fields + ['role' => Role::Mel]);
    $this->info('Akun Manager MEL dibuat.');
})->purpose('Membuat akun Manager MEL pertama');
