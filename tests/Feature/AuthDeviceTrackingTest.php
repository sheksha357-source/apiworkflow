<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class AuthDeviceTrackingTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_records_device_details_and_reports_other_devices(): void
    {
        $user = User::create([
            'name' => 'Device User',
            'email' => 'device@example.com',
            'password' => 'password123',
        ]);

        $user->createToken('Existing Device');

        $response = $this
            ->withHeader('User-Agent', 'JUnit Browser')
            ->withHeader('X-Device-Id', 'device-002')
            ->postJson('/api/login', [
                'email' => 'device@example.com',
                'password' => 'password123',
                'device_name' => 'Office Laptop',
            ]);

        $response
            ->assertOk()
            ->assertJson([
                'status' => true,
                'has_other_devices' => true,
                'active_device_count' => 2,
            ]);

        $token = PersonalAccessToken::query()
            ->where('device_id', 'device-002')
            ->first();

        $this->assertNotNull($token);
        $this->assertSame('Office Laptop', $token->device_name);
        $this->assertSame('JUnit Browser', $token->user_agent);
        $this->assertNotNull($token->logged_in_at);
    }

    public function test_user_can_list_devices_and_logout_other_devices(): void
    {
        $user = User::create([
            'name' => 'Session User',
            'email' => 'session@example.com',
            'password' => 'password123',
        ]);

        $currentSession = $user->createToken('Current Device');
        $currentToken = $currentSession->accessToken;
        $currentToken->forceFill([
            'device_name' => 'Current Device',
            'device_id' => 'current-device',
        ])->save();

        $otherToken = $user->createToken('Other Device')->accessToken;
        $otherToken->forceFill([
            'device_name' => 'Other Device',
            'device_id' => 'other-device',
        ])->save();

        $devicesResponse = $this
            ->withToken($currentSession->plainTextToken)
            ->getJson('/api/devices');

        $devicesResponse
            ->assertOk()
            ->assertJsonCount(2, 'devices');

        $logoutOthersResponse = $this
            ->withToken($currentSession->plainTextToken)
            ->postJson('/api/logout-other-devices');

        $logoutOthersResponse
            ->assertOk()
            ->assertJson([
                'status' => true,
                'deleted_devices' => 1,
            ]);

        $this->assertDatabaseHas('personal_access_tokens', [
            'id' => $currentToken->id,
        ]);
        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $otherToken->id,
        ]);
    }
}
