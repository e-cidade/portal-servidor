<?php

namespace Tests\Feature;

use App\Models\Configuracoes\Usuacgm;
use App\Models\RhemiteContracheque;
use App\Models\User;
use App\Repositories\RhPessoalRepository;
use App\Services\ContrachequeService;
use Mockery;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Tests\TestCase;

class ContraChequeAcessoTest extends TestCase
{
    private MockInterface $repository;

    private MockInterface $service;

    protected function setUp(): void
    {
        parent::setUp();

        if (! defined('CODIGOINSTITUICAO')) {
            define('CODIGOINSTITUICAO', 1);
        }

        $this->withoutMiddleware();

        $this->repository = $this->mock(RhPessoalRepository::class);
        $this->service = $this->mock(ContrachequeService::class);

        // O servidor logado (CGM 10) só tem a matrícula 100, na competência 11/2026.
        $this->repository->shouldReceive('getMatriculasAtivas')->with(10, 1)->andReturn(collect([
            (object) ['regist' => 100, 'anousu' => 2026, 'mesusu' => 11],
        ]));

        $user = new User;
        $user->id_usuario = 1;
        $user->setRelation('usuacgm', new Usuacgm(['cgmlogin' => 10, 'id_usuario' => 1]));
        $this->actingAs($user);
    }

    /** @return array<string, array{array<string, mixed>}> */
    public static function dadosDeOutroServidor(): array
    {
        return [
            'matrícula de outro servidor' => [['registro' => 200, 'ano' => 2026, 'mes' => 11, 'tipo_folha' => 'r14']],
            'competência não liberada' => [['registro' => 100, 'ano' => 2026, 'mes' => 12, 'tipo_folha' => 'r14']],
            'matrícula ausente' => [['ano' => 2026, 'mes' => 11, 'tipo_folha' => 'r14']],
            'matrícula em lista' => [['registro' => [100], 'ano' => 2026, 'mes' => 11, 'tipo_folha' => 'r14']],
            'matrícula com texto' => [['registro' => '100abc', 'ano' => 2026, 'mes' => 11, 'tipo_folha' => 'r14']],
        ];
    }

    /**
     * @param  array<string, mixed>  $dados
     */
    #[DataProvider('dadosDeOutroServidor')]
    public function test_nega_contracheque_que_nao_e_do_servidor(array $dados): void
    {
        $this->repository->shouldNotReceive('getRubricas');
        $this->repository->shouldNotReceive('getTipoFolha');
        $this->repository->shouldNotReceive('getDadosServidor');
        $this->service->shouldNotReceive('gerarContracheque');

        $this->post('/contracheque', $dados, ['X-Inertia' => 'true'])->assertForbidden();
        $this->post('/folha/tipos', $dados, ['X-Inertia' => 'true'])->assertForbidden();
        $this->get('/contracheque/imprimir?'.http_build_query($dados))->assertForbidden();
    }

    public function test_permite_consultar_o_proprio_contracheque(): void
    {
        $this->repository->shouldReceive('getRubricas')->with('r14', 2026, 11, 100)->once()
            ->andReturn(['rubricas' => [], 'resumo' => ['tot_prov' => 1000]]);
        $this->repository->shouldReceive('getTipoFolha')->with(100, 2026, 11)->twice()
            ->andReturn(collect([(object) ['codigo' => 'r14', 'descr' => 'Salário']]));

        $dados = ['registro' => '100', 'ano' => '2026', 'mes' => '11', 'tipo_folha' => 'r14'];

        $this->post('/contracheque', $dados, ['X-Inertia' => 'true'])
            ->assertOk()
            ->assertJsonPath('props.filters.registro', 100)
            ->assertJsonPath('props.totais.tot_prov', 1000);
        $this->post('/folha/tipos', $dados, ['X-Inertia' => 'true'])
            ->assertOk()
            ->assertJsonPath('props.tipos_folha.0.codigo', 'r14');
    }

    public function test_permite_imprimir_o_proprio_contracheque(): void
    {
        // O QR code real exige a extensão imagick.
        $qrcode = Mockery::mock();
        $qrcode->shouldReceive('format', 'size', 'margin', 'errorCorrection')->andReturnSelf();
        $qrcode->shouldReceive('generate')->andReturn(base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
        QrCode::swap($qrcode);

        $contracheque = new RhemiteContracheque;
        $contracheque->rh85_codautent = 'codigo-de-teste';

        $this->service->shouldReceive('gerarContracheque')->with(100, 2026, 11, 'r14')->once()->andReturn($contracheque);
        $this->repository->shouldReceive('getRubricas')->with('r14', 2026, 11, 100)->once()->andReturn([
            'rubricas' => [],
            'resumo' => ['base_prev' => 0, 'base_irrf' => 0, 'tot_desc' => 0, 'tot_prov' => 0, 'saldo_devedor' => 0, 'base_irrf_ferias' => 0],
        ]);
        $this->repository->shouldReceive('getParametrosFerias')->andReturn(false);
        $this->repository->shouldReceive('getDadosServidor')->with(2026, 11, 100, 1)->once()->andReturn((object) array_fill_keys([
            'nomeinst', 'cgc', 'ender', 'uf', 'munic', 'bairro', 'numero', 'z01_nome', 'z01_cgccpf', 'rh37_descr', 'rh30_descr',
            'r70_descr', 'rh16_pis', 'rh44_codban', 'rh44_agencia', 'rh44_dvagencia', 'rh44_conta', 'rh44_dvconta', 'rh01_admiss',
        ], '2020-01-01'));

        $this->get('/contracheque/imprimir?registro=100&ano=2026&mes=11&tipo_folha=r14')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }
}
