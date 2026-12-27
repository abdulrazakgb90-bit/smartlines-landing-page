<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

#[Signature('app:create-admin {--name= : The admin name} {--email= : The admin email}')]
#[Description('Create an admin user. The password is always asked for interactively.')]
class CreateAdmin extends Command
{
    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            $this->components->error('This command needs an interactive terminal to ask for the password.');

            return self::FAILURE;
        }

        $name = $this->option('name') ?: text(
            label: 'Name',
            required: true,
            validate: ['name' => ['required', 'string', 'max:255']],
        );

        $email = $this->option('email') ?: text(
            label: 'Email',
            required: true,
            validate: fn (string $value) => Validator::make(['email' => $value], [
                'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            ])->errors()->first('email') ?: null,
        );

        $validator = Validator::make(['name' => $name, 'email' => $email], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        $password = password(
            label: 'Password',
            required: true,
            validate: fn (string $value) => Validator::make(['password' => $value], [
                'password' => [Password::default()],
            ])->errors()->first('password') ?: null,
        );

        password(
            label: 'Confirm password',
            required: true,
            validate: fn (string $value) => $value === $password ? null : 'The passwords do not match.',
        );

        $user = new User(['name' => $name, 'email' => $email, 'password' => $password, 'role' => UserRole::Admin]);
        $user->email_verified_at = now();
        $user->save();

        $this->components->info("Admin {$user->email} created.");

        return self::SUCCESS;
    }
}
