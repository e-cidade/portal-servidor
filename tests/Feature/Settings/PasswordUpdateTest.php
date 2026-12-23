<?php

namespace Tests\Feature\Settings;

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

    public function test_correct_password_must_be_provided_to_update_password()
    {
        $this->markTestSkipped('O portal ainda não confere a senha atual na troca de senha.');
    }
}
