<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUpTraits(): array
    {
        $connection = config('database.default');
        if (! app()->environment('testing') || $connection !== 'mysql' || config("database.connections.$connection.database") !== 'ward_portfolio_testing') {
            throw new \RuntimeException('Refusing destructive tests outside the isolated MySQL ward_portfolio_testing database.');
        }

        return parent::setUpTraits();
    }
}
