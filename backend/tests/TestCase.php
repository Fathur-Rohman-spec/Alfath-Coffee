<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use LogicException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication(): Application
    {
        $app = parent::createApplication();

        // RefreshDatabase membangun ulang semua tabel sebelum setUp() selesai.
        $db = $app['db']->connection();
        if ($db->getDriverName() !== 'sqlite' || $db->getDatabaseName() !== ':memory:') {
            throw new LogicException('Pengujian hanya boleh menggunakan SQLite :memory:.');
        }

        return $app;
    }
}
