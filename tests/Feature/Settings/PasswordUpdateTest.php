<?php

namespace Tests\Feature\Settings;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\UsaBancoLegado;
use Tests\TestCase;

class PasswordUpdateTest extends TestCase
{
    use UsaBancoLegado;

    protected function setUp(): void
    {
        parent::setUp();
        $this->criarBancoLegado();
    }

    public function test_password_can_be_updated()
    {
        $user = $this->criarServidor('11111111111');

        $this->actingAs($user)
            ->from('/settings/password')
            ->put('/settings/password', [
                'current_password' => 'password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/settings/password');

        $this->assertSame(sha1(md5('new-password')), $user->refresh()->senha);
    }

    /** @return array<string, array{array<string, mixed>, string}> */
    public static function dadosRecusados(): array
    {
        $dados = ['current_password' => 'password', 'password' => 'new-password', 'password_confirmation' => 'new-password'];

        return [
            'senha atual errada' => [['current_password' => 'wrong-password'] + $dados, 'current_password'],
            'senha atual ausente' => [array_diff_key($dados, ['current_password' => '']), 'current_password'],
            'senha atual em lista' => [['current_password' => ['password']] + $dados, 'current_password'],
            'confirmação diferente' => [['password_confirmation' => 'other-password'] + $dados, 'password'],
            'nova senha curta' => [['password' => 'curta', 'password_confirmation' => 'curta'] + $dados, 'password'],
            'nova senha ausente' => [['current_password' => 'password'], 'password'],
        ];
    }

    /** @param array<string, mixed> $dados */
    #[DataProvider('dadosRecusados')]
    public function test_invalid_data_does_not_change_the_password(array $dados, string $campo)
    {
        $user = $this->criarServidor('11111111111');

        $this->actingAs($user)
            ->from('/settings/password')
            ->put('/settings/password', $dados)
            ->assertSessionHasErrors($campo)
            ->assertRedirect('/settings/password');

        $this->assertSame(sha1(md5('password')), $user->refresh()->senha);
    }
}
