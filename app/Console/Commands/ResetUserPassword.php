<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ResetUserPassword extends Command
{
    protected $signature = 'app:reset-password {email : Email akun Owner/Admin} {--password= : Password baru (jika kosong akan diminta secara interaktif)}';

    protected $description = 'Reset password akun Owner/Admin langsung lewat CLI tanpa SMTP dan logout seluruh sesi aktif';

    public function handle(): int
    {
        $email = strtolower(trim((string) $this->argument('email')));
        $user = User::query()->where('email', $email)->first();

        if (! $user) {
            $this->error("Pengguna dengan email {$email} tidak ditemukan.");

            return self::FAILURE;
        }

        $password = (string) ($this->option('password') ?: $this->secret('Masukkan password baru (min. 8 karakter)'));

        if (strlen($password) < 8) {
            $this->error('Password minimal 8 karakter.');

            return self::FAILURE;
        }

        $user->forceFill([
            'password' => Hash::make($password),
            'is_active' => true,
        ])->save();

        // Hapus semua sesi aktif milik pengguna ini (jika driver session=database)
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }

        $this->info("Password untuk {$user->email} ({$user->role->label()}) berhasil direset dan seluruh sesi lama telah dicabut.");

        return self::SUCCESS;
    }
}
