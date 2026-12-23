<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class PasswordController extends Controller
{
    /**
     * Show the user's password settings page.
     */
    public function edit(): Response
    {
        return Inertia::render('settings/Password');
    }

    /**
     * Update the user's password.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            // A regra current_password do Laravel usa Hash::check e não reconhece a senha legada (sha1 de md5).
            'current_password' => ['bail', 'required', 'string', function (string $attribute, mixed $value, Closure $fail) use ($request) {
                if (! hash_equals((string) $request->user()->senha, sha1(md5($value)))) {
                    $fail('validation.current_password')->translate();
                }
            }],
            'password' => ['bail', 'required', 'string', Password::defaults(), 'confirmed'],
        ]);

        $request->user()->update([
            'senha' => sha1(md5($validated['password'])),
        ]);

        return back();
    }
}
