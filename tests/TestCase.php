<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function createApplication(): \Illuminate\Foundation\Application
    {
        $app = parent::createApplication();

        $connection = $app['db']->connection();

        if ($connection->getName() !== 'pgsql' || $connection->getDatabaseName() !== 'trade_core_test') {
            throw new \RuntimeException(
                'Tests must run against the trade_core_test PostgreSQL database. '
                . 'Actual connection: ' . $connection->getName()
                . ', database: ' . $connection->getDatabaseName(),
            );
        }

        return $app;
    }
}
