<?php

namespace Tests;

use App\Support\Settings;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Memo statis bertahan lintas tes dalam satu proses; reset agar
        // setiap tes membaca pengaturan dari database-nya sendiri.
        Settings::flush();
    }
}
