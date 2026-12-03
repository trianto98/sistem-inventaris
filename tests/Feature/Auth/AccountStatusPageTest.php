<?php

namespace Tests\Feature\Auth;

use Tests\Feature\Database\DatabaseTestCase;

class AccountStatusPageTest extends DatabaseTestCase
{
    private const PASSWORD = 'Testing-Password-2026!';

    public function test_guest_cannot_access_account_status_page(): void
    {
        $this->get(route('account.status'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_pending_account_renders_correct_view(): void
    {
        $user = $this->createUser('user', 'pending');

        $this->actingAs($user)
            ->get(route('account.status'))
            ->assertOk()
            ->assertViewIs('auth.account-status')
            ->assertSee('Menunggu Persetujuan')
            ->assertSee('Proses aktivasi akun')
            ->assertSee('Persetujuan Administrator');
    }

    public function test_account_status_displays_user_information(): void
    {
        $user = $this->createUser('user', 'pending');

        $user->update([
            'name' => 'Test Pending User',
            'department' => 'Information Technology',
        ]);

        $this->actingAs($user)
            ->get(route('account.status'))
            ->assertOk()
            ->assertSee($user->name)
            ->assertSee($user->email)
            ->assertSee($user->department)
            ->assertSee('Tanggal registrasi');
    }

    public function test_account_status_does_not_display_other_user_information(): void
    {
        $user = $this->createUser('user', 'pending');

        $otherUser = $this->createUser('user', 'pending');

        $this->actingAs($user)
            ->get(route('account.status'))
            ->assertOk()
            ->assertSee($user->email)
            ->assertDontSee($otherUser->email);
    }

    public function test_rejected_account_displays_rejection_reason(): void
    {
        $user = $this->createUser('user', 'rejected');

        $user->rejection_reason = 'Departemen belum dapat diverifikasi.';

        $user->save();

        $this->actingAs($user)
            ->get(route('account.status'))
            ->assertOk()
            ->assertViewIs('auth.account-status')
            ->assertSee('Registrasi Ditolak')
            ->assertSee('Alasan penolakan')
            ->assertSee($user->rejection_reason)
            ->assertDontSee('Proses aktivasi akun');
    }

    public function test_rejected_account_without_reason_displays_fallback(): void
    {
        $user = $this->createUser('user', 'rejected');

        $this->actingAs($user)
            ->get(route('account.status'))
            ->assertOk()
            ->assertSee('Registrasi Ditolak')
            ->assertSee('Alasan penolakan belum tersedia.');
    }

    public function test_inactive_account_renders_correct_view(): void
    {
        $user = $this->createUser('user', 'inactive');

        $this->actingAs($user)
            ->get(route('account.status'))
            ->assertOk()
            ->assertViewIs('auth.account-status')
            ->assertSee('Akun Dinonaktifkan')
            ->assertDontSee('Proses aktivasi akun');
    }

    public function test_active_account_redirects_to_dashboard(): void
    {
        $user = $this->createUser('user', 'active');

        $this->actingAs($user)
            ->get(route('account.status'))
            ->assertRedirect(route('dashboard'));
    }

    public function test_account_status_contains_refresh_link(): void
    {
        $user = $this->createUser('user', 'pending');

        $this->actingAs($user)
            ->get(route('account.status'))
            ->assertOk()
            ->assertSee(
                'href="'.route('account.status').'"',
                false
            )
            ->assertSee('Periksa status akun');
    }

    public function test_account_status_contains_secure_logout_form(): void
    {
        $user = $this->createUser('user', 'pending');

        $this->actingAs($user)
            ->get(route('account.status'))
            ->assertOk()
            ->assertSee(
                'action="'.route('logout').'"',
                false
            )
            ->assertSee('method="POST"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('Keluar dari akun');
    }

    public function test_pending_account_can_logout(): void
    {
        $user = $this->createUser('user', 'pending');

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_rejected_account_can_logout(): void
    {
        $user = $this->createUser('user', 'rejected');

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_registration_success_message_is_displayed(): void
    {
        $user = $this->createUser('user', 'pending');

        $message = 'Registrasi berhasil. Silakan menunggu persetujuan Administrator.';

        $this->actingAs($user)
            ->withSession([
                'success' => $message,
            ])
            ->get(route('account.status'))
            ->assertOk()
            ->assertSee($message);
    }

    public function test_approved_account_is_redirected_after_refresh(): void
    {
        $user = $this->createUser('user', 'pending');

        $user->update([
            'password' => self::PASSWORD,
        ]);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => self::PASSWORD,
        ])->assertRedirect(route('account.status'));

        $this->assertAuthenticatedAs($user);

        $this->get(route('account.status'))
            ->assertOk()
            ->assertSee('Menunggu Persetujuan');

        // Simulasi perubahan status oleh administrator.
        $user->newQuery()->whereKey($user->id)->update([
            'status' => 'active',
            'approved_at' => now(),
        ]);

        // Mempertahankan session, membaca ulang data pengguna.
        $this->app['auth']->guard('web')->forgetUser();

        $this->get(route('account.status'))
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_rejection_reason_is_escaped(): void
    {
        $user = $this->createUser('user', 'rejected');

        $user->rejection_reason = '<script>alert("test")</script>';

        $user->save();

        $this->actingAs($user)
            ->get(route('account.status'))
            ->assertOk()
            ->assertSee($user->rejection_reason)
            ->assertDontSee(
                $user->rejection_reason,
                false
            );
    }

    public function test_unknown_account_status_is_denied_access(): void
    {
        $user = $this->createUser('user', 'unknown');

        $this->actingAs($user)
            ->get(route('account.status'))
            ->assertOk()
            ->assertSee('Akses Belum Tersedia');
    }
}
