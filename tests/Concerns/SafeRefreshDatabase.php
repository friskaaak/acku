<?php

namespace Tests\Concerns;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;

trait SafeRefreshDatabase
{
    use RefreshDatabase {
        refreshDatabase as baseRefreshDatabase;
    }

    public function refreshDatabase(): void
    {
        $database = (string) config('database.connections.' . config('database.default') . '.database');

        if (! str_ends_with($database, '_test')) {
            throw new RuntimeException(
                "DITOLAK: Database tes harus berakhiran '_test', terdeteksi '{$database}'. Pastikan phpunit.xml memakai acku_test."
            );
        }

        $this->baseRefreshDatabase();
    }
}