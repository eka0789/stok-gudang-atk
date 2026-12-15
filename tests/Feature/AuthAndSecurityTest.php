<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_users_are_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/items')->assertRedirect('/login');
        $this->get('/stock-in')->assertRedirect('/login');
        $this->get('/stock-out')->assertRedirect('/login');
        $this->get('/transactions')->assertRedirect('/login');
        $this->get('/stock-opname')->assertRedirect('/login');
        $this->get('/reports/monthly-recap')->assertRedirect('/login');
        $this->get('/users')->assertRedirect('/login');
        $this->get('/audit-logs')->assertRedirect('/login');
    }

    public function test_login_succeeds_and_records_audit_log_and_security_headers(): void
    {
        $owner = User::factory()->owner()->create([
            'email' => 'owner@tokoatk.id',
            'password' => Hash::make('rahasia123'),
        ]);

        $response = $this->post('/login', [
            'email' => 'owner@tokoatk.id',
            'password' => 'rahasia123',
        ]);

        $response->assertRedirect('/');
        $this->assertAuthenticatedAs($owner);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $owner->id,
            'action' => 'login_success',
        ]);

        $dashboard = $this->get('/');
        $dashboard->assertOk();
        $dashboard->assertHeader('X-Content-Type-Options', 'nosniff');
        $dashboard->assertHeader('X-Frame-Options', 'DENY');
        $dashboard->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertNotEmpty($dashboard->headers->get('Content-Security-Policy'));
    }

    public function test_login_fails_with_generic_message_and_inactive_user_cannot_login(): void
    {
        User::factory()->inactive()->create([
            'email' => 'nonaktif@tokoatk.id',
            'password' => Hash::make('rahasia123'),
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => 'nonaktif@tokoatk.id',
            'password' => 'rahasia123',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'login_failed',
        ]);
    }

    public function test_login_rate_limiter_returns_429_after_repeated_failures(): void
    {
        User::factory()->create([
            'email' => 'brute@tokoatk.id',
            'password' => Hash::make('benar123'),
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => 'brute@tokoatk.id',
                'password' => 'salah-terus',
            ])->assertStatus(302);
        }

        $this->post('/login', [
            'email' => 'brute@tokoatk.id',
            'password' => 'salah-terus',
        ])->assertStatus(429);
    }

    public function test_staff_cannot_access_owner_only_routes_while_owner_can(): void
    {
        $staff = User::factory()->create();
        $owner = User::factory()->owner()->create();

        $this->actingAs($staff)->get('/users')->assertForbidden();
        $this->actingAs($staff)->post('/users', [
            'name' => 'Test',
            'email' => 'test@tokoatk.id',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'owner',
        ])->assertForbidden();
        $this->actingAs($staff)->get('/audit-logs')->assertForbidden();

        $this->actingAs($owner)->get('/users')->assertOk();
        $this->actingAs($owner)->get('/audit-logs')->assertOk();
    }

    public function test_mass_assignment_of_current_stock_is_blocked(): void
    {
        $staff = User::factory()->create();

        $this->actingAs($staff)->post('/items', [
            'code' => 'ATK-SEC-01',
            'name' => 'Pulpen Uji Keamanan',
            'unit' => 'pcs',
            'min_stock' => 5,
            'current_stock' => 9999,
        ])->assertRedirect();

        $item = Item::query()->where('code', 'ATK-SEC-01')->firstOrFail();
        $this->assertSame(0, $item->current_stock);

        $this->actingAs($staff)->put("/items/{$item->id}", [
            'code' => 'ATK-SEC-01',
            'name' => 'Pulpen Uji Keamanan',
            'unit' => 'pcs',
            'min_stock' => 5,
            'current_stock' => 8888,
        ])->assertRedirect();

        $this->assertSame(0, $item->fresh()->current_stock);
    }

    public function test_audit_log_records_are_immutable(): void
    {
        $log = AuditLog::query()->create([
            'action' => 'login_success',
            'summary' => 'Uji immutability audit log',
            'created_at' => now(),
        ]);

        $this->expectException(\LogicException::class);
        $log->update(['summary' => 'Diubah']);
    }
}
