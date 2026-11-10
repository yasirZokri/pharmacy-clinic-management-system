<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        $database = $_ENV['DB_DATABASE'] ?? $_SERVER['DB_DATABASE'] ?? getenv('DB_DATABASE');

        if ($database !== 'pharmacy_testing') {
            throw new RuntimeException('Tests must run against the pharmacy_testing database.');
        }

        parent::setUp();
    }
}
