<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class BootstrapSuperAdmin extends Command
{
    protected $signature = 'dmanak:bootstrap-super-admin
        {email : Super Admin email}
        {--name= : Super Admin display name}
        {--password= : Password (omit to enter securely)}';

    protected $description = 'Create or promote the one-time initial Dmanak Super Admin';

    public function handle(): int
    {
        if (User::where('is_super_admin', true)->exists()) {
            $this->error('A Super Admin already exists. Refusing to create additional platform administrators.');

            return self::FAILURE;
        }

        $email = mb_strtolower(trim((string) $this->argument('email')));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('The email address is invalid.');

            return self::FAILURE;
        }

        $password = $this->option('password') ?: $this->secret('Enter a secure Super Admin password');
        if (strlen($password) < 8) {
            $this->error('The password must be at least 8 characters.');

            return self::FAILURE;
        }

        $user = User::where('email', $email)->first();
        if ($user) {
            $user->forceFill([
                'name' => $this->option('name') ?: $user->name,
                'password' => $password,
                'is_super_admin' => true,
                'is_active' => true,
            ])->save();
        } else {
            $baseUsername = Str::slug(Str::before($email, '@'), '_');
            $username = $baseUsername;
            $suffix = 1;
            while (User::where('username', $username)->exists()) {
                $username = $baseUsername.$suffix++;
            }

            $user = User::create([
                'name' => $this->option('name') ?: 'Super Admin',
                'username' => $username,
                'email' => $email,
                'password' => $password,
            ]);
            $user->forceFill([
                'is_super_admin' => true,
                'is_active' => true,
            ])->save();
        }

        $this->info("Super Admin {$user->email} has been configured.");

        return self::SUCCESS;
    }
}
