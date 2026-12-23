<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\UsaBancoLegado;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use UsaBancoLegado;

    protected function setUp(): void
    {
        parent::setUp();
        $this->criarBancoLegado();
    }

    /** @return array<int, array{string}> */
    public static function paginasProtegidas(): array
    {
        return [['/dashboard'], ['/dependentes'], ['/contracheque'], ['/ferias'], ['/rendimentos']];
    }

    #[DataProvider('paginasProtegidas')]
    public function test_guests_are_redirected_to_the_login_page(string $pagina)
    {
        $this->get($pagina)->assertRedirect('/login');
    }
}
