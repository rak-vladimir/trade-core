<?php

namespace Tests;

abstract class ApiTestCase extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->authenticate();
    }
}
