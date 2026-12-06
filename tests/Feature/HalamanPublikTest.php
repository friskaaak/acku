<?php

namespace Tests\Feature;

use Tests\Concerns\BuildsAckuData;
use Tests\Concerns\SafeRefreshDatabase;
use Tests\TestCase;

class HalamanPublikTest extends TestCase
{
    use SafeRefreshDatabase;
    use BuildsAckuData;

    public function test_semua_halaman_publik_dapat_dibuka(): void
    {
        $service = $this->makeService(['name' => 'Cuci AC Standar']);
        $area = $this->makeArea(['name' => 'Bandung Kota']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee($service->name);

        $this->get(route('services.index'))
            ->assertOk()
            ->assertSee($service->name);

      $this->get(route('pages.about'))->assertOk();
        $this->get(route('pages.faq'))->assertOk();
        $this->get(route('pages.contact'))->assertOk();

        $this->get(route('bookings.create'))
            ->assertOk()
            ->assertSee($area->name);
        $this->get(route('tracking.form'))->assertOk();
    }

    public function test_layanan_nonaktif_tidak_tampil_di_halaman_publik(): void
    {
        $aktif = $this->makeService(['name' => 'Layanan Aktif', 'is_active' => true]);
        $nonaktif = $this->makeService(['name' => 'Layanan Sembunyi', 'is_active' => false]);

        $this->get(route('services.index'))
            ->assertOk()
            ->assertSee($aktif->name)
            ->assertDontSee($nonaktif->name);
    }
}