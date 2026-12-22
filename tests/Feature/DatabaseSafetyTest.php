<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DatabaseSafetyTest extends TestCase
{
    public function test_database_is_safe_for_testing(): void
    {
        $this->assertSame('testing', app()->environment());

        $this->assertSame(
            'mysql',
            DB::connection()->getDriverName()
        );

        $this->assertSame(
            'testing',
            DB::connection()->getDatabaseName()
        );

        $this->assertSame(
            'testing',
            DB::selectOne('SELECT DATABASE() AS db')->db
        );
    }
}
