<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        $services = [
            ['slug' => 'cuci-ac', 'name' => 'Cuci AC', 'description' => 'Pembersihan unit AC supaya dingin dan bersih.', 'base_price' => 100000],
            ['slug' => 'perbaikan-ac', 'name' => 'Perbaikan AC', 'description' => 'Pemeriksaan dan perbaikan AC yang bermasalah.', 'base_price' => 200000],
            ['slug' => 'pasang-ac', 'name' => 'Pasang AC', 'description' => 'Pemasangan unit AC di rumah kamu.', 'base_price' => 150000],
            ['slug' => 'bongkar-ac', 'name' => 'Bongkar AC', 'description' => 'Melepas unit AC dari instalasi.', 'base_price' => null],
            ['slug' => 'bongkar-pasang-ac', 'name' => 'Bongkar Pasang AC', 'description' => 'Melepas lalu memasang ulang AC.', 'base_price' => null],
            ['slug' => 'maintenance-ac', 'name' => 'Maintenance AC', 'description' => 'Perawatan rutin untuk kinerja AC.', 'base_price' => null],
            ['slug' => 'pemeriksaan-freon', 'name' => 'Pemeriksaan Freon', 'description' => 'Cek tekanan dan kebocoran freon.', 'base_price' => null],
        ];

        foreach ($services as $i => $data) {
            Service::updateOrCreate(
                ['slug' => $data['slug']],
                $data + ['sort_order' => $i + 1, 'is_active' => true]
            );
        }
    }
}