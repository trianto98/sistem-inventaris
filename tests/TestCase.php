<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    protected function setUpTraits()
    {
        $connection = DB::connection();

        if (
            ! $this->app->environment('testing')
            || $connection->getDriverName() !== 'pgsql'
            || $connection->getDatabaseName() !== 'inventaris_test'
        ) {
            throw new RuntimeException(
                'Testing dihentikan: konfigurasi database tidak aman.'
            );
        }

        $database = $connection->selectOne(
            'SELECT current_database() AS db, current_user AS username'
        );

        if (
            $database->db !== 'inventaris_test'
            || $database->username !== 'inventaris_test_user'
        ) {
            throw new RuntimeException(
                'Testing dihentikan: koneksi PostgreSQL tidak aman.'
            );
        }

        return parent::setUpTraits();
    }
}
