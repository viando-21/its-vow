<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CreateAdminCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'make:admin {--name= : The name of the administrator} {--email= : The email of the administrator} {--password= : The password of the administrator}';

    /**
     * The console command description.
     */
    protected $description = 'Create a secure new administrator account for It\'s Vow system';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info("=== PEMBUATAN AKUN ADMINISTRATOR — IT'S VOW ===");

        $name = $this->option('name') ?: $this->ask('Masukkan Nama Lengkap Administrator');
        $email = $this->option('email') ?: $this->ask('Masukkan Alamat Email Administrator');
        $password = $this->option('password') ?: $this->secret('Masukkan Kata Sandi (Minimal 8 karakter)');

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $password,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
        ], [
            'name.required' => 'Nama administrator wajib diisi.',
            'email.required' => 'Email administrator wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar di sistem.',
            'password.min' => 'Kata sandi minimal terdiri dari 8 karakter.',
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error("❌ $error");
            }
            return self::FAILURE;
        }

        $admin = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'role' => 'admin',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $this->info("✅ Akun Administrator berhasil dibuat!");
        $this->table(['ID', 'Nama', 'Email', 'Role', 'Status'], [
            [$admin->id, $admin->name, $admin->email, $admin->role, 'Aktif'],
        ]);
        $this->line("Silakan login di: " . url('/login'));

        return self::SUCCESS;
    }
}
