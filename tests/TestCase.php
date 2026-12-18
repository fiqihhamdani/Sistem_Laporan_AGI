<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();
        $database = $app['config']->get('database.connections.mysql');

        if ($app['config']->get('database.default') !== 'mysql'
            || $database['database'] !== 'agi_test'
            || $database['url']) {
            throw new RuntimeException('Pengujian memerlukan koneksi MySQL khusus dengan database agi_test. Salin .env.testing.example.');
        }
        $this->app = $app;
        $this->withoutVite();

        return $app;
    }
}
