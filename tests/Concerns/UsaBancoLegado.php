<?php

namespace Tests\Concerns;

use App\Models\User;
use App\Repositories\RhPessoalRepository;
use Illuminate\Support\Facades\DB;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

/** Cria em memória, no SQLite, só as tabelas do e-Cidade que o login consulta. */
trait UsaBancoLegado
{
    protected function criarBancoLegado(): void
    {
        foreach (['configuracoes', 'protocolo', 'pessoal'] as $esquema) {
            DB::statement("ATTACH DATABASE ':memory:' AS {$esquema}");
        }
        DB::statement('CREATE TABLE configuracoes.db_usuarios (id_usuario INTEGER PRIMARY KEY, nome TEXT, email TEXT, login TEXT, senha TEXT, usuarioativo INTEGER, usuext INTEGER, administrador INTEGER, remember_token TEXT)');
        DB::statement('CREATE TABLE configuracoes.db_usuacgm (id_usuario INTEGER, cgmlogin INTEGER)');
        DB::statement('CREATE TABLE protocolo.cgm (z01_numcgm INTEGER, z01_cgccpf TEXT)');
        DB::statement('CREATE TABLE pessoal.rhpessoal (rh01_regist INTEGER, rh01_numcgm INTEGER)');

        // Em produção, quem define a constante é o middleware de tenancy, desligado aqui.
        if (! defined('CODIGOINSTITUICAO')) {
            define('CODIGOINSTITUICAO', 1);
        }

        $this->withoutVite();
        $this->withoutMiddleware([InitializeTenancyByDomain::class, PreventAccessFromCentralDomains::class]);
        $this->mock(RhPessoalRepository::class)->shouldReceive('getMenuFerias')->andReturn(false);
    }

    /** Servidor com CPF no CGM e matrícula no RH. A senha é "password". */
    protected function criarServidor(string $cpf): User
    {
        $user = User::factory()->create(['login' => $cpf]);
        DB::table('configuracoes.db_usuacgm')->insert(['id_usuario' => $user->id_usuario, 'cgmlogin' => 10]);
        DB::table('protocolo.cgm')->insert(['z01_numcgm' => 10, 'z01_cgccpf' => $cpf]);
        DB::table('pessoal.rhpessoal')->insert(['rh01_regist' => 100, 'rh01_numcgm' => 10]);

        return $user;
    }
}
