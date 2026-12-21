<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

#[Signature('rappelo:admin {email} {--name=Admin Rappelo}')]
#[Description('Create a Rappelo admin, or give admin rights to an existing user')]
class MakeAdmin extends Command
{
    public function handle(): int
    {
        $email = Str::lower((string) $this->argument('email'));
        $user = User::query()->where('email', $email)->first();

        if ($user !== null) {
            $user->forceFill(['is_admin' => true])->save();
            $this->info("{$email} est maintenant administrateur.");

            return self::SUCCESS;
        }

        $password = (string) $this->secret('Mot de passe');

        if (strlen($password) < 12) {
            $this->error('Le mot de passe doit compter au moins 12 caractères.');

            return self::FAILURE;
        }

        $user = User::query()->create(['name' => (string) $this->option('name'), 'email' => $email, 'password' => $password]);
        $user->forceFill(['is_admin' => true, 'email_verified_at' => now()])->save();

        $this->info("Administrateur {$email} créé.");

        return self::SUCCESS;
    }
}
