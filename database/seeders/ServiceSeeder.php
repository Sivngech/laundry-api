<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('services')->insert([
            [
                'name' => 'Wash and Fold',
                'description' => 'Washing, drying, and folding clothes.',
                'price' => 2.00,
                'pricing_unit' => 'kg',
                'is_active' => 1,
            ],
            [
                'name' => 'Dry Cleaning',
                'description' => 'Professional dry cleaning service.',
                'price' => 5.00,
                'pricing_unit' => 'piece',
                'is_active' => 1,
            ],
            [
                'name' => 'Ironing',
                'description' => 'Professional clothes ironing service.',
                'price' => 1.50,
                'pricing_unit' => 'piece',
                'is_active' => 1,
            ],
        ]);
    }
}