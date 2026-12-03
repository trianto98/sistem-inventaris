<?php

namespace Tests\Feature\Database;

use App\Models\Role;
use App\Models\Stock;
use App\Models\User;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

abstract class DatabaseTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    protected function createUser(
        string $roleName = 'user',
        string $status = 'active'
    ): User {
        $user = new User([
            'name' => 'Test '.$roleName,
            'email' => Str::uuid().'@example.test',
            'password' => Str::random(32),
        ]);

        $user->role_id = Role::where('name', $roleName)
            ->firstOrFail()->id;

        $user->status = $status;

        $user->save();

        return $user;
    }

    protected function findStock(
        string $itemCode = 'ITM-001',
        string $warehouseCode = 'WH-001'
    ): Stock {
        return Stock::whereHas(
            'item',
            fn ($query) => $query->where('code', $itemCode)
        )->whereHas(
            'warehouse',
            fn ($query) => $query->where(
                'code',
                $warehouseCode
            )
        )->firstOrFail();
    }

    protected function assertDatabaseError(
        string $sqlState,
        Closure $callback
    ): void {
        try {
            DB::transaction($callback);
        } catch (QueryException $exception) {
            $this->assertSame(
                $sqlState,
                (string) $exception->getCode()
            );

            return;
        }

        $this->fail(
            'Expected SQLSTATE '.$sqlState.' was not thrown.'
        );
    }
}
