<?php

namespace Database\Seeders;

use App\Models\Library;
use Illuminate\Database\Seeder;

class LibrarySeeder extends Seeder
{
    public function run(): void
    {
        Library::firstOrCreate(
            ['id' => 1],
            [
                'name'      => 'Book Nest Library',
                'address'   => '123 Main Street, Kochi, Kerala 682001',
                'phone'     => '+91 484 000 0000',
                'email'     => 'info@centrallibrary.in',
                'timezone'  => 'Asia/Kolkata',
                'currency'  => 'INR',
                'is_active' => true,
            ]
        );
    }
}
