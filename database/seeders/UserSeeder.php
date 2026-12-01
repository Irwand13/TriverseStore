<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

// Akun demo untuk login API Sprint 09 — kredensialnya
// sama seperti contoh di PPT Week 11 (Task 01):
// email user@example.com, password "password".
// Dipakai Postman untuk meminta JWT sebelum memanggil
// endpoint products yang sudah dilindungi.
class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'user@example.com'],
            [
                'name' => 'Demo User',
                'password' => 'password',
            ]
        );
    }
}
