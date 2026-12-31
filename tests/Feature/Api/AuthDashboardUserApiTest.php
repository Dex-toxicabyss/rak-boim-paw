<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthDashboardUserApiTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role, bool $active = true, string $email = 'user@boimlaundry.test'): User
    {
        return User::factory()->create([
            'name' => ucfirst(str_replace('_', ' ', $role)),
            'email' => $email,
            'password' => Hash::make('password123'),
            'role' => $role,
            'is_active' => $active,
        ]);
    }

    public function test_active_user_can_login_fetch_me_and_logout_with_sanctum_token(): void
    {
        $owner = $this->createUser(User::ROLE_PEMILIK, true, 'owner@boimlaundry.test');

        $login = $this->postJson('/api/login', [
            'email' => 'OWNER@boimlaundry.test',
            'password' => 'password123',
            'device_name' => 'postman-test',
        ]);

        $login->assertOk()
            ->assertJsonStructure(['message', 'token_type', 'token', 'user' => ['id', 'name', 'email', 'role', 'role_label', 'is_active']])
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('user.email', 'owner@boimlaundry.test')
            ->assertJsonMissing(['password', 'remember_token']);

        $token = $login->json('token');

        $this->withToken($token)
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('user.id', $owner->id);

        $this->withToken($token)
            ->postJson('/api/logout')
            ->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_login_rejects_invalid_credentials_and_inactive_account(): void
    {
        $this->createUser(User::ROLE_KASIR, true, 'kasir@boimlaundry.test');
        $this->createUser(User::ROLE_KASIR, false, 'nonaktif@boimlaundry.test');

        $this->postJson('/api/login', [
            'email' => 'kasir@boimlaundry.test',
            'password' => 'wrong-password',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['email']);

        $this->postJson('/api/login', [
            'email' => 'nonaktif@boimlaundry.test',
            'password' => 'password123',
        ])->assertStatus(403)
            ->assertJsonPath('message', 'This account has been deactivated. Please contact the Owner.');
    }

    public function test_unauthenticated_api_requests_return_401(): void
    {
        $this->getJson('/api/me')->assertUnauthorized();
        $this->getJson('/api/dashboard')->assertUnauthorized();
        $this->getJson('/api/users')->assertUnauthorized();
    }

    public function test_authenticated_roles_can_read_dashboard_json(): void
    {
        $kasir = $this->createUser(User::ROLE_KASIR, true, 'kasir@boimlaundry.test');
        Sanctum::actingAs($kasir);

        $this->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonStructure([
                'user' => ['id', 'name', 'role', 'role_label'],
                'search',
                'kpis' => ['total_active', 'unclaimed', 'claimed', 'ready_pickup', 'pending_delete', 'pending_edit', 'high_load_racks'],
                'warehouse_capacity' => ['current_load_kg', 'max_capacity_kg', 'percentage', 'rack_count'],
                'racks',
                'active_items',
                'sales_chart' => [
                    'week' => [
                        'points',
                        'y_ticks',
                        'tx_ticks',
                        'collection_rate',
                        'avg_paid_revenue',
                        'peak_label',
                        'growth_direction',
                        'total_paid_revenue',
                        'total_billed',
                        'total_transactions',
                    ],
                    'month' => [
                        'points',
                        'y_ticks',
                        'tx_ticks',
                        'collection_rate',
                        'avg_paid_revenue',
                        'peak_label',
                        'growth_direction',
                        'total_paid_revenue',
                        'total_billed',
                        'total_transactions',
                    ],
                ],
            ]);
    }

    public function test_non_owner_cannot_access_users_api(): void
    {
        $kasir = $this->createUser(User::ROLE_KASIR, true, 'kasir@boimlaundry.test');
        $gudang = $this->createUser(User::ROLE_MANAJEMEN_GUDANG, true, 'gudang@boimlaundry.test');

        Sanctum::actingAs($kasir);
        $this->getJson('/api/users')->assertForbidden();
        $this->postJson('/api/users', [])->assertForbidden();

        Sanctum::actingAs($gudang);
        $this->getJson('/api/users')->assertForbidden();
    }

    public function test_owner_can_crud_staff_users_and_deactivation_revokes_tokens(): void
    {
        $owner = $this->createUser(User::ROLE_PEMILIK, true, 'owner@boimlaundry.test');
        Sanctum::actingAs($owner);

        $created = $this->postJson('/api/users', [
            'name' => 'Staff Baru',
            'email' => 'STAFF@boimlaundry.test',
            'role' => User::ROLE_KASIR,
            'password' => 'secret123',
        ]);

        $created->assertCreated()
            ->assertJsonPath('data.email', 'staff@boimlaundry.test')
            ->assertJsonPath('data.role', User::ROLE_KASIR)
            ->assertJsonPath('data.is_active', true);

        $staffId = $created->json('data.id');
        $staff = User::findOrFail($staffId);
        $staffToken = $staff->createToken('staff-device')->plainTextToken;
        $this->assertDatabaseHas('personal_access_tokens', ['tokenable_id' => $staffId]);

        $this->getJson('/api/users?q=Staff&role=kasir')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('summary.total', 2);

        $this->getJson("/api/users/{$staffId}")
            ->assertOk()
            ->assertJsonPath('data.name', 'Staff Baru');

        $this->putJson("/api/users/{$staffId}", [
            'name' => 'Staff Gudang Baru',
            'email' => 'staff@boimlaundry.test',
            'role' => User::ROLE_MANAJEMEN_GUDANG,
        ])->assertOk()
            ->assertJsonPath('data.role', User::ROLE_MANAJEMEN_GUDANG);

        $this->patchJson("/api/users/{$staffId}/toggle-status")
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        // Token milik staf nonaktif langsung dicabut
        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $staffId]);
        $this->assertNotEmpty($staffToken);
    }

    public function test_owner_self_protection_and_no_staff_promotion_to_owner(): void
    {
        $owner = $this->createUser(User::ROLE_PEMILIK, true, 'owner@boimlaundry.test');
        $staff = $this->createUser(User::ROLE_KASIR, true, 'kasir@boimlaundry.test');
        Sanctum::actingAs($owner);

        $this->patchJson("/api/users/{$owner->id}/toggle-status")
            ->assertStatus(422)
            ->assertJsonPath('message', 'You cannot deactivate your own account.');

        $this->putJson("/api/users/{$owner->id}", [
            'name' => $owner->name,
            'email' => $owner->email,
            'role' => User::ROLE_KASIR,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['role']);

        $this->putJson("/api/users/{$staff->id}", [
            'name' => $staff->name,
            'email' => $staff->email,
            'role' => User::ROLE_PEMILIK,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['role']);
    }

    public function test_web_toggle_status_also_revokes_sanctum_tokens(): void
    {
        $owner = $this->createUser(User::ROLE_PEMILIK, true, 'owner@boimlaundry.test');
        $staff = $this->createUser(User::ROLE_KASIR, true, 'kasir@boimlaundry.test');
        $staff->createToken('postman');

        $this->actingAs($owner)
            ->patch(route('users.toggle-status', $staff))
            ->assertRedirect(route('users.index'));

        $this->assertFalse($staff->fresh()->is_active);
        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $staff->id]);
    }
}
