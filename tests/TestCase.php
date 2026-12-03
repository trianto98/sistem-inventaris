<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function setUpTraits()
    {
        $connection = DB::connection();

        dump([
            'app_environment' => $this->app->environment(),
            'database_default' => config('database.default'),
            'database_driver' => $connection->getDriverName(),
            'database_name' => $connection->getDatabaseName(),
            'database_username' => $connection->getConfig('username'),
            'config_cached' => $this->app->configurationIsCached(),
            'environment_file' => $this->app->environmentFile(),
        ]);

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
