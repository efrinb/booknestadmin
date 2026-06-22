<?php

namespace Database\Seeders;

use App\Models\Subscription;
use Illuminate\Database\Seeder;

class SubscriptionSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'library_id'   => 1,
                'name'         => 'Basic',
                'slug'         => 'basic',
                'max_books'    => 2,
                'duration_days'=> 15,
                'price'        => 99.00,
                'fine_per_day' => 2.00,
                'features'     => ['2 books at a time', '15-day borrow period'],
                'is_active'    => true,
            ],
            [
                'library_id'   => 1,
                'name'         => 'Premium',
                'slug'         => 'premium',
                'max_books'    => 5,
                'duration_days'=> 30,
                'price'        => 249.00,
                'fine_per_day' => 1.00,
                'features'     => ['5 books at a time', '30-day borrow period', 'Reduced fine rate'],
                'is_active'    => true,
            ],
            [
                'library_id'   => 1,
                'name'         => 'Student',
                'slug'         => 'student',
                'max_books'    => 3,
                'duration_days'=> 30,
                'price'        => 149.00,
                'fine_per_day' => 1.50,
                'features'     => ['3 books at a time', '30-day borrow period'],
                'is_active'    => true,
            ],
        ];

        foreach ($plans as $plan) {
            Subscription::firstOrCreate(
                ['library_id' => $plan['library_id'], 'slug' => $plan['slug']],
                $plan
            );
        }
    }
}
