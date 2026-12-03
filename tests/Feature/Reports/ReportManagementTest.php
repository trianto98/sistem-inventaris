<?php

namespace Tests\Feature\Reports;

use App\Models\Stock;
use App\Models\User;
use Tests\Feature\Database\DatabaseTestCase;

class ReportManagementTest extends DatabaseTestCase
{
    public function test_reports_for_admin_roles(): void
    {
        foreach (['admin', 'superadmin'] as $role) {
            $this->actingAs($this->createUser($role));
            foreach (['stocks', 'loans', 'returns', 'movements'] as $type) {
                $this->get(route('admin.reports.index', ['type' => $type]))->assertOk();
            }
        }
    }

    public function test_regular_user_and_guest_cannot_read_reports(): void
    {
        $this->get(route('admin.reports.index'))->assertRedirect(route('login'));
        $this->actingAs($this->createUser())->get(route('admin.reports.index'))->assertForbidden();
        $this->get(route('admin.reports.export'))->assertForbidden();
    }

    public function test_stock_csv_export(): void
    {
        $response = $this->actingAs($this->createUser('admin'))->get(route('admin.reports.export', ['type' => 'stocks']));
        $response->assertOk();
        $this->assertStringContainsString('ITM-001', $response->streamedContent());
        $this->assertSame(12, Stock::count());
    }

    public function test_superadmin_can_create_and_disable_admin(): void
    {
        $actor = $this->createUser('superadmin');
        $this->actingAs($actor)->get(route('admin.system.index'))->assertOk();
        $this->post(route('admin.system.admins.store'), ['name' => 'New Administrator', 'email' => 'new-admin@example.test', 'password' => 'Secret12', 'password_confirmation' => 'Secret12'])->assertSessionHasNoErrors();
        $admin = User::where('email', 'new-admin@example.test')->firstOrFail();
        $this->assertTrue($admin->isAdmin());
        $this->assertTrue($admin->isActive());
        $this->patch(route('admin.system.admins.update', $admin), ['status' => 'inactive'])->assertSessionHasNoErrors();
        $this->assertFalse($admin->fresh()->isActive());
        $this->assertDatabaseHas('activity_logs', ['action' => 'admin_created', 'subject_id' => $admin->id]);
        $this->get(route('admin.system.logs'))->assertOk();
    }

    public function test_admin_cannot_manage_admins_or_read_global_logs(): void
    {
        $actor = $this->createUser('admin');
        $this->actingAs($actor)->get(route('admin.system.index'))->assertForbidden();
        $this->get(route('admin.system.logs'))->assertForbidden();
        $this->post(route('admin.system.admins.store'), [])->assertForbidden();
        $this->patch(route('admin.system.admins.update', $actor), ['status' => 'inactive'])->assertForbidden();
    }

    public function test_superadmin_cannot_disable_superadmin_or_regular_user(): void
    {
        $actor = $this->createUser('superadmin');
        $this->actingAs($actor)->patch(route('admin.system.admins.update', $actor), ['status' => 'inactive'])->assertForbidden();
        $this->patch(route('admin.system.admins.update', $this->createUser()), ['status' => 'inactive'])->assertForbidden();
    }
}
