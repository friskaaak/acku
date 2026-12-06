<?php

/*
|--------------------------------------------------------------------------
| Konfigurasi terpusat ACKU
|--------------------------------------------------------------------------
*/

return [
    'name'    => env('APP_NAME', 'ACKU'),
    'tagline' => 'Layanan AC Rumah Yang Mudah Dan Terpercaya',

    'whatsapp' => [
        // Nilai default hanya CONTOH dari Figma. Ganti di .env.
        'number'    => env('ACKU_WA_NUMBER', '081100002258'),
        'is_sample' => (bool) env('ACKU_WA_IS_SAMPLE', true),
    ],

    // Kosong = belum ditentukan. Jangan mengarang jam kerja.
    'operating_hours' => env('ACKU_HOURS'),

    'warranty' => [
        'days'  => (int) env('ACKU_WARRANTY_DAYS', 7),
        'terms' => env('ACKU_WARRANTY_TERMS', 'Berlaku untuk pekerjaan yang dikerjakan teknisi ACKU. Kerusakan baru di luar pekerjaan tersebut tidak termasuk.'),
    ],

    // Form pemesanan
    'time_slots'     => ['09.00', '11.00', '13.00', '15.00', '17.00'],
    'ac_types'       => ['Split', 'Cassette', 'Standing', 'Jendela'],
    'ac_capacities'  => ['0.5', '1', '1.5', '2', '2.5', '3', '5'],
    'ac_type_multipliers' => [
        'Split'    => 1.0,
        'Jendela'  => 1.0,
        'Standing' => 1.35,
        'Cassette' => 1.5,
    ],
    'ac_capacity_multipliers' => [
        '0.5' => 1.0,
        '1'   => 1.0,
        '1.5' => 1.15,
        '2'   => 1.3,
        '2.5' => 1.45,
        '3'   => 1.6,
        '5'   => 2.0,
    ],
    'max_units'      => 10,
    'max_days_ahead' => (int) env('ACKU_MAX_DAYS_AHEAD', 30),

    // Maksimal pesanan per slot jam. Sesuaikan dengan jumlah teknisi.
    'slot_capacity'     => (int) env('ACKU_SLOT_CAPACITY', 2),
    // Slot yang mulai kurang dari sekian menit lagi tidak bisa dipilih.
    'slot_lead_minutes' => (int) env('ACKU_SLOT_LEAD_MINUTES', 60),
];