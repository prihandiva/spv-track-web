<?php

namespace Tests\Feature;

use App\Models\AuthActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MonitoringSystemTest extends TestCase
{
    use RefreshDatabase;

    public function test_superadmin_can_access_monitoring_sistem(): void
    {
        $superadmin = User::factory()->create(['role' => 'superadmin']);

        $response = $this->actingAs($superadmin)->get(route('settings.monitoring.index'));

        $response->assertOk();
        $response->assertSee('Monitoring Sistem');
        $response->assertSee('Grafik Aktivitas Harian');
    }

    public function test_non_superadmin_cannot_access_monitoring_sistem(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $operator = User::factory()->create(['role' => 'operator']);

        $this->actingAs($admin)->get(route('settings.monitoring.index'))->assertRedirect();
        $this->actingAs($operator)->get(route('settings.monitoring.index'))->assertRedirect();
    }

    public function test_login_logout_and_failed_login_are_logged_with_device_info(): void
    {
        $user = User::factory()->create([
            'username' => 'tester_monitor',
            'password' => Hash::make('secret123'),
            'role' => 'operator',
        ]);

        // Failed login
        $this->withHeaders([
            'User-Agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1',
        ])->post('/login', [
            'login' => 'tester_monitor',
            'password' => 'wrongpass',
        ]);

        $this->assertDatabaseHas('auth_activity_logs', [
            'username' => 'tester_monitor',
            'event' => AuthActivityLog::EVENT_LOGIN_FAILED,
            'device_type' => 'Mobile',
            'browser' => 'Safari',
            'platform' => 'iOS',
        ]);

        // Successful login
        $this->withHeaders([
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
        ])->post('/login', [
            'login' => 'tester_monitor',
            'password' => 'secret123',
        ])->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('auth_activity_logs', [
            'user_id' => $user->id,
            'event' => AuthActivityLog::EVENT_LOGIN,
            'device_type' => 'Desktop',
            'browser' => 'Chrome',
            'platform' => 'Windows 10/11',
        ]);

        // Logout
        $this->actingAs($user)
            ->withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
            ])
            ->post('/logout')
            ->assertRedirect();

        $this->assertDatabaseHas('auth_activity_logs', [
            'user_id' => $user->id,
            'event' => AuthActivityLog::EVENT_LOGOUT,
            'device_type' => 'Desktop',
        ]);
    }
}
