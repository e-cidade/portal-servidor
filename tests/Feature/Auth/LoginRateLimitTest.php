<?php

namespace Tests\Feature\Auth;

use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use ReflectionMethod;
use Tests\TestCase;

class LoginRateLimitTest extends TestCase
{
    public function test_bloqueia_o_login_mesmo_com_troca_de_ip(): void
    {
        for ($i = 1; $i <= 10; $i++) {
            $tentativa = $this->tentativa('11111111111', "10.0.0.{$i}");
            $tentativa->ensureIsNotRateLimited();
            $this->falhar($tentativa);
        }

        $this->tentativa('22222222222', '10.0.0.99')->ensureIsNotRateLimited();

        $this->expectException(ValidationException::class);
        $this->tentativa('11111111111', '10.0.0.99')->ensureIsNotRateLimited();
    }

    public function test_mantem_o_limite_por_ip(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->falhar($this->tentativa("login-{$i}", '10.0.0.1'));
        }

        $this->assertTrue(RateLimiter::tooManyAttempts($this->tentativa('outro', '10.0.0.1')->throttleKey(), 5));

        $this->expectException(ValidationException::class);
        $this->tentativa('outro', '10.0.0.1')->ensureIsNotRateLimited();
    }

    private function tentativa(string $login, string $ip): LoginRequest
    {
        return LoginRequest::create('/login', 'POST', ['login' => $login, 'password' => 'x'], server: ['REMOTE_ADDR' => $ip]);
    }

    private function falhar(LoginRequest $tentativa): void
    {
        (new ReflectionMethod($tentativa, 'registrarFalha'))->invoke($tentativa);
    }
}
