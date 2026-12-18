<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class ResetStaffPassword extends Command
{
    protected $signature = 'portfolio:reset-password';

    protected $description = 'Recover a staff account with an interactive password prompt';

    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            $this->error(__('Run interactively in a terminal; passwords must not be passed as arguments.'));

            return self::FAILURE;
        }
        $email = $this->ask(__('Staff email'));
        $user = is_string($email) ? User::where('email', strtolower($email))->first() : null;
        if (! $user || ! $user->isStaff()) {
            $this->error(__('An active staff account was not found.'));

            return self::FAILURE;
        }
        $password = $this->secret(__('New password'));
        $validator = Validator::make(['password' => $password], ['password' => ['required', 'string', Password::min(12)->mixedCase()->numbers()->symbols()]]);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }
        if ($password !== $this->secret(__('Confirm new password'))) {
            $this->error(__('Passwords do not match.'));

            return self::FAILURE;
        }
        DB::transaction(function () use ($user, $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            DB::table('sessions')->where('user_id', $user->id)->delete();
            AuditLog::record('staff.password_reset', $user);
        });
        $this->info(__('Password reset. Existing sessions have been revoked.'));

        return self::SUCCESS;
    }
}
