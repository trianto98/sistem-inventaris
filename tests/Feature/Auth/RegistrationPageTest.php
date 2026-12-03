<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\Feature\Database\DatabaseTestCase;

class RegistrationPageTest extends DatabaseTestCase
{
    private const PASSWORD = 'Testing-Password-2026!';

    public function test_registration_page_renders_correct_view(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertViewIs('auth.register')
            ->assertSee('Buat akun baru')
            ->assertSee('Persetujuan akun')
            ->assertSee('Daftar sekarang');
    }

    public function test_registration_page_has_correct_form_action(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee(
                'action="'.route('register.store').'"',
                false
            )
            ->assertSee('method="POST"', false);
    }

    public function test_registration_form_contains_csrf_token(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('name="_token"', false);
    }

    public function test_registration_form_contains_required_fields(): void
    {
        $response = $this->get(route('register'));

        $response->assertOk();

        foreach ([
            'name',
            'email',
            'phone',
            'department',
            'password',
            'password_confirmation',
        ] as $field) {
            $response->assertSee(
                'name="'.$field.'"',
                false
            );
        }
    }

    public function test_registration_form_does_not_expose_privileged_fields(): void
    {
        $response = $this->get(route('register'));

        $response->assertOk();

        foreach ([
            'role_id',
            'status',
            'approved_at',
            'approved_by',
            'email_verified_at',
        ] as $field) {
            $response->assertDontSee(
                'name="'.$field.'"',
                false
            );
        }
    }

    public function test_registration_page_contains_login_link(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee(
                'href="'.route('login').'"',
                false
            )
            ->assertSee('Sudah memiliki akun?');
    }

    public function test_registration_page_contains_two_password_toggles(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee(
                'data-password-target="password"',
                false
            )
            ->assertSee(
                'data-password-target="password_confirmation"',
                false
            );
    }

    public function test_registration_page_displays_validation_errors(): void
    {
        // Workaround khusus simulasi session pada test.
        config(['session.serialization' => 'php']);

        $errors = new ViewErrorBag;

        $errors->put('default', new MessageBag([
            'name' => ['Nama lengkap wajib diisi.'],
            'email' => ['Email sudah terdaftar.'],
            'password' => ['Konfirmasi password tidak sesuai.'],
        ]));

        $this->withSession([
            'errors' => $errors,
        ])
            ->get(route('register'))
            ->assertOk()
            ->assertSee('Nama lengkap wajib diisi.')
            ->assertSee('Email sudah terdaftar.')
            ->assertSee('Konfirmasi password tidak sesuai.');
    }

    public function test_registration_page_preserves_non_sensitive_input(): void
    {
        $this->withSession([
            '_old_input' => [
                'name' => 'Test Registered User',
                'email' => 'registered@example.test',
                'phone' => '081234567890',
                'department' => 'Information Technology',
            ],
        ])
            ->get(route('register'))
            ->assertOk()
            ->assertSee(
                'value="Test Registered User"',
                false
            )
            ->assertSee(
                'value="registered@example.test"',
                false
            )
            ->assertSee(
                'value="081234567890"',
                false
            )
            ->assertSee(
                'value="Information Technology"',
                false
            );
    }

    public function test_password_fields_are_not_repopulated(): void
    {
        $this->withSession([
            '_old_input' => [
                'password' => self::PASSWORD,
                'password_confirmation' => self::PASSWORD,
            ],
        ])
            ->get(route('register'))
            ->assertOk()
            ->assertDontSee(self::PASSWORD);
    }

    public function test_user_can_register_from_registration_form(): void
    {
        $this->from(route('register'))
            ->post(route('register.store'), [
                'name' => 'Test Registered User',
                'email' => 'registered@example.test',
                'phone' => '081234567890',
                'department' => 'Information Technology',
                'password' => self::PASSWORD,
                'password_confirmation' => self::PASSWORD,
            ])
            ->assertRedirect(route('account.status'));

        $user = User::where(
            'email',
            'registered@example.test'
        )->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->isUser());
        $this->assertSame('pending', $user->status);
    }

    public function test_authenticated_user_cannot_view_registration_page(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->get(route('register'))
            ->assertRedirect(route('dashboard'));
    }
}
