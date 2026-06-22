<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@library.com', 'library_id' => 1],
            [
                'library_id'      => 1,
                'name'            => 'Super Admin',
                'email'           => 'admin@library.com',
                'phone'           => '+91 98000 00000',
                'password'        => Hash::make('Admin@12345'),
                'role'            => 'admin',
                'barcode'         => 'ADMIN001',
                'is_active'       => true,
                'email_verified_at' => now(),
            ]
        );

        $this->command->info('Super admin created:');
        $this->command->line('  Email    : admin@library.com');
        $this->command->line('  Password : Admin@12345');
        $this->command->warn('  Change this password after first login!');
    }
}
