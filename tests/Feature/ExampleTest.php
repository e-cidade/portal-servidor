<?php

namespace Tests\Feature;

use Tests\Concerns\UsaBancoLegado;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use UsaBancoLegado;

    protected function setUp(): void
    {
        parent::setUp();
        $this->criarBancoLegado();
    }

    public function test_returns_a_successful_response()
    {
        $this->get('/')->assertOk();
    }
}
