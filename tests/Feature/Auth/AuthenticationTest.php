<?php

namespace Tests\Feature\Auth;

use Tests\Concerns\UsaBancoLegado;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use UsaBancoLegado;

    protected function setUp(): void
    {
        parent::setUp();
        $this->criarBancoLegado();
    }

    public function test_login_screen_can_be_rendered()
    {
        $this->get('/login')->assertOk();
    }

    public function test_users_can_authenticate_using_the_login_screen()
    {
        $user = $this->criarServidor('11111111111');

        $this->post('/login', ['login' => '11111111111', 'password' => 'password'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($user);
    }

    public function test_users_can_not_authenticate_with_invalid_password()
    {
        $this->criarServidor('11111111111');

        $this->post('/login', ['login' => '11111111111', 'password' => 'wrong-password'])->assertSessionHasErrors('password');

        $this->assertGuest();
    }

    public function test_users_without_an_employee_record_can_not_authenticate()
    {
        $this->post('/login', ['login' => '22222222222', 'password' => 'password'])->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_users_can_logout()
    {
        $this->actingAs($this->criarServidor('11111111111'))->post('/logout')->assertRedirect('/');

        $this->assertGuest();
    }
}
