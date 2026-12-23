<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserScopeTest extends TestCase
{
    use RefreshDatabase;

    public function test_logistics_scope_is_required_for_operator_admin_and_manager(): void
    {
        $superadmin = User::factory()->create(['role' => 'superadmin']);

        foreach (['operator', 'admin', 'manager'] as $role) {
            $this->actingAs($superadmin)
                ->post(route('settings.users.store'), [
                    'name' => "User {$role}",
                    'email' => "{$role}_missing@spvtrack.test",
                    'password' => 'password123',
                    'role' => $role,
                ])
                ->assertSessionHasErrors('logistics_scope');

            $this->actingAs($superadmin)
                ->post(route('settings.users.store'), [
                    'name' => "User {$role} Inbound",
                    'email' => "{$role}_inbound@spvtrack.test",
                    'password' => 'password123',
                    'role' => $role,
                    'logistics_scope' => 'inbound',
                ])
                ->assertRedirect(route('settings.users.index'));

            $created = User::where('email', "{$role}_inbound@spvtrack.test")->firstOrFail();
            $this->assertSame('inbound', $created->logistics_scope);
        }
    }

    public function test_logistics_scope_is_nullable_and_forced_null_for_security_supervisor_and_superadmin(): void
    {
        $superadmin = User::factory()->create(['role' => 'superadmin']);

        foreach (['security', 'supervisor', 'superadmin'] as $role) {
            $this->actingAs($superadmin)
                ->post(route('settings.users.store'), [
                    'name' => "User {$role}",
                    'email' => "{$role}_scope@spvtrack.test",
                    'password' => 'password123',
                    'role' => $role,
                    'logistics_scope' => 'inbound', // should be ignored & forced null
                ])
                ->assertRedirect(route('settings.users.index'));

            $created = User::where('email', "{$role}_scope@spvtrack.test")->firstOrFail();
            $this->assertNull($created->logistics_scope);
        }
    }
}
