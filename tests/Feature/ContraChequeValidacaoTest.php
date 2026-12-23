<?php

namespace Tests\Feature;

use App\Models\RhemiteContracheque;
use Tests\TestCase;

class ContraChequeValidacaoTest extends TestCase
{
    public function test_codigo_novo_e_aleatorio_e_cabe_na_coluna(): void
    {
        $codigos = array_map(fn () => RhemiteContracheque::novoCodigoAutenticacao(), range(1, 200));

        $this->assertCount(200, array_unique($codigos));

        foreach ($codigos as $codigo) {
            $this->assertMatchesRegularExpression('/^p[0-9a-f]{19}$/', $codigo);
        }
    }

    public function test_so_o_codigo_novo_mostra_valores(): void
    {
        $antigo = new RhemiteContracheque(['rh85_codautent' => '0000100112026000123']);
        $novo = new RhemiteContracheque(['rh85_codautent' => RhemiteContracheque::novoCodigoAutenticacao()]);

        $this->assertTrue($antigo->temCodigoPrevisivel());
        $this->assertFalse($novo->temCodigoPrevisivel());

        $this->assertStringNotContainsString('1.234,56', $this->pagina($antigo));
        $this->assertStringContainsString('1.234,56', $this->pagina($novo));
    }

    private function pagina(RhemiteContracheque $contracheque): string
    {
        return view('validacao.valido', [
            'contracheque' => $contracheque,
            'instituicao' => (object) ['nomeinst' => 'Prefeitura de Teste'],
            'totais' => ['tot_prov' => 1234.56, 'tot_desc' => 0],
            'exibirTotais' => ! $contracheque->temCodigoPrevisivel(),
        ])->render();
    }
}
