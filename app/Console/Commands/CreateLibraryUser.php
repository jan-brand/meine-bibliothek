<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class CreateLibraryUser extends Command
{
    protected $signature = 'library:user {email : E-Mail-Adresse} {--name= : Anzeigename}';
    protected $description = 'Legt ein privates Bibliotheks-Benutzerkonto an (ohne öffentliche Registrierung)';

    public function handle(): int
    {
        $email = strtolower(trim($this->argument('email')));

        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || User::where('email', $email)->exists()) {
            $this->error('Ungültige oder bereits registrierte E-Mail-Adresse.');

            return self::FAILURE;
        }

        $name = trim((string) ($this->option('name') ?: $this->ask('Anzeigename')));
        $password = $this->secret('Passwort (mindestens 12 Zeichen)');
        if ($name === '' || ! is_string($password) || strlen($password) < 12) {
            $this->error('Name und ein Passwort mit mindestens 12 Zeichen sind erforderlich.');

            return self::FAILURE;
        }

        User::create(['name' => $name, 'email' => $email, 'password' => Hash::make($password)]);
        $this->info('Benutzerkonto angelegt.');

        return self::SUCCESS;
    }
}
