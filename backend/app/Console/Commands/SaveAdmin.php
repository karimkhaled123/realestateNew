<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

#[Signature('admin:save {email} {--name=Admin}')]
#[Description('Create an admin, or set a new password for one. Signs that admin out everywhere.')]
class SaveAdmin extends Command
{
    public function handle(): int
    {
        // Asked for, not passed as an argument, so it does not end up in the shell history.
        $password = (string) $this->secret('Password (at least 12 characters)');

        $validator = Validator::make(
            ['email' => $this->argument('email'), 'password' => $password],
            ['email' => ['required', 'email', 'max:255'], 'password' => ['required', 'max:200', Password::min(12)]],
        );
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = User::query()->firstOrNew(['email' => $this->argument('email')], ['name' => $this->option('name')]);
        $user->password = $password;
        $user->role = User::ROLE_ADMIN;
        $user->save();
        $user->authSessions()->delete();
        $this->info('Saved.');

        return self::SUCCESS;
    }
}
