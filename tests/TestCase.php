<?php

namespace Tests;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    protected function masukSebagai(string $username): Pengguna
    {
        $pengguna = Pengguna::where('username', $username)->firstOrFail();
        $this->actingAs($pengguna);

        return $pengguna;
    }
}
