<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

#[Signature('portfolio:create-admin {--assistant : Create an assistant instead}')]
#[Description('Securely create a staff account with an interactive password prompt')]
class CreateAdmin extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('Run interactively in a terminal; passwords must not be passed as arguments.');

            return self::FAILURE;
        }
        $data = [
            'name' => $this->ask('Staff name'),
            'email' => strtolower($this->ask('Email')),
            'password' => $this->secret('Password (minimum 12 characters)'),
        ];
        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', Password::min(12)->mixedCase()->numbers()->symbols()],
        ]);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }
        if ($data['password'] !== $this->secret('Confirm password')) {
            $this->error('Passwords do not match.');

            return self::FAILURE;
        }
        $user = User::create($data + ['role' => $this->option('assistant') ? 'assistant' : 'admin', 'is_active' => true]);
        AuditLog::record('staff.created', $user);
        $this->info('Staff account created. Sign in at /login.');

        return self::SUCCESS;
    }
}
