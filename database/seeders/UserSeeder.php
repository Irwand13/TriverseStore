<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

// Akun awal untuk login API — kredensialnya
// sama seperti contoh di spesifikasi(Task 01):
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
                'name' => 'Pengguna Triverse',
                'password' => 'password',
            ]
        );
    }
}
