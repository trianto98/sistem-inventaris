<?php

namespace Tests\Feature\Auth;

use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\Feature\Database\DatabaseTestCase;

class LoginPageTest extends DatabaseTestCase
{
    private const PASSWORD = 'Testing-Password-2026!';

    public function test_login_page_renders_correct_view(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertViewIs('auth.login')
            ->assertSee('Selamat datang')
            ->assertSee('Alamat email')
            ->assertSee('Password')
            ->assertSee('Masuk');
    }

    public function test_login_page_has_correct_form_action(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee(
                'action="'.route('login.store').'"',
                false
            )
            ->assertSee(
                'method="POST"',
                false
            );
    }

    public function test_login_form_contains_csrf_token(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee(
                'name="_token"',
                false
            );
    }

    public function test_login_page_contains_registration_link(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee(
                'href="'.route('register').'"',
                false
            )
            ->assertSee('Daftar sekarang');
    }

    public function test_login_page_contains_password_toggle(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee(
                'data-password-toggle',
                false
            )
            ->assertSee(
                'data-password-target="password"',
                false
            )
            ->assertSee(
                'type="password"',
                false
            );
    }

    public function test_login_page_displays_validation_errors(): void
    {
        config(['session.serialization' => 'php']);
        $errors = new ViewErrorBag;

        $errors->put('default', new MessageBag([
            'email' => [
                'Email wajib diisi.',
            ],
            'password' => [
                'Password wajib diisi.',
            ],
        ]));

        $this->withSession([
            'errors' => $errors,
        ])
            ->get(route('login'))
            ->assertOk()
            ->assertSee('Email wajib diisi.')
            ->assertSee('Password wajib diisi.');
    }

    public function test_email_is_preserved_after_failed_login(): void
    {
        config(['session.serialization' => 'php']);
        $email = 'unknown@example.test';

        $errors = new ViewErrorBag;

        $errors->put('default', new MessageBag([
            'email' => [
                'Email atau password tidak sesuai.',
            ],
        ]));

        $this->withSession([
            'errors' => $errors,
            '_old_input' => [
                'email' => $email,
            ],
        ])
            ->get(route('login'))
            ->assertOk()
            ->assertSee(
                'value="'.$email.'"',
                false
            )
            ->assertSee(
                'Email atau password tidak sesuai.'
            );
    }

    public function test_password_is_not_preserved_after_failed_login(): void
    {
        $this->from(route('login'))
            ->post(route('login.store'), [
                'email' => 'unknown@example.test',
                'password' => self::PASSWORD,
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertNull(old('password'));

        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee(self::PASSWORD);
    }

    public function test_superadmin_can_login_from_login_form(): void
    {
        $user = $this->createUser('superadmin');

        $user->update([
            'password' => self::PASSWORD,
        ]);

        $this->from(route('login'))
            ->post(route('login.store'), [
                'email' => $user->email,
                'password' => self::PASSWORD,
            ])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_authenticated_user_cannot_view_login_page(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->get(route('login'))
            ->assertRedirect(route('dashboard'));
    }
}
