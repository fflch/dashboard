<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // nenhum teste acessa serviços reais: toda requisição HTTP precisa de um Http::fake
        Http::preventStrayRequests();
    }
}
