<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        $services = [
            [
                'slug' => 'cuci-ac',
                'name' => 'Cuci AC',
                'description' => 'Pembersihan unit indoor & outdoor agar AC kembali dingin dan bebas debu.',
                'base_price' => 75000,
            ],
            [
                'slug' => 'perbaikan-ac',
                'name' => 'Perbaikan AC',
                'description' => 'Pengecekan dan servis ringan AC bermasalah (belum termasuk sparepart atau tambah freon).',
                'base_price' => 75000,
            ],
            [
                'slug' => 'pasang-ac',
                'name' => 'Pasang AC',
                'description' => 'Jasa pemasangan unit AC standar (belum termasuk material pipa, kabel, dan bracket).',
                'base_price' => 250000,
            ],
            [
                'slug' => 'bongkar-ac',
                'name' => 'Bongkar AC',
                'description' => 'Jasa melepas unit indoor & outdoor AC dari instalasi lama secara aman.',
                'base_price' => 100000,
            ],
            [
                'slug' => 'bongkar-pasang-ac',
                'name' => 'Bongkar Pasang AC',
                'description' => 'Paket jasa melepas lalu memasang kembali unit AC (di luar material tambahan).',
                'base_price' => 300000,
            ],
            [
                'slug' => 'maintenance-ac',
                'name' => 'Maintenance AC',
                'description' => 'Perawatan rutin menyeluruh, pengecekan tekanan kerja, dan pembersihan saluran.',
                'base_price' => 120000,
            ],
            [
                'slug' => 'pemeriksaan-freon',
                'name' => 'Pemeriksaan Freon',
                'description' => 'Pengecekan tekanan, kebocoran pipa, dan diagnosa kebutuhan isi ulang freon.',
                'base_price' => 75000,
            ],
        ];

        foreach ($services as $i => $data) {
            Service::updateOrCreate(
                ['slug' => $data['slug']],
                $data + ['sort_order' => $i + 1, 'is_active' => true]
            );
        }
    }
}