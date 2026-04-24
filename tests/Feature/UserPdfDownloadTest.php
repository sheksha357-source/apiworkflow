<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserPdfDownloadTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_download_their_pdf(): void
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password123',
        ]);

        Sanctum::actingAs($user);

        $response = $this->get('/api/user/pdf');

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $response->assertHeader('content-disposition', 'attachment; filename="user-' . $user->id . '.pdf"');

        $content = $response->getContent();

        $this->assertStringContainsString('User Details', $content);
        $this->assertStringContainsString('Name: Test User', $content);
        $this->assertStringContainsString('Email: test@example.com', $content);
    }

    public function test_authenticated_user_can_download_all_users_as_csv(): void
    {
        $authUser = User::create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => 'password123',
        ]);

        $otherUser = User::create([
            'name' => 'Second User',
            'email' => 'second@example.com',
            'password' => 'password123',
        ]);

        Sanctum::actingAs($authUser);

        $response = $this->get('/api/users/csv');

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $response->assertHeader('content-disposition', 'attachment; filename=users.csv');

        $content = $response->streamedContent();

        $this->assertStringContainsString('id,name,email,created_at,updated_at', $content);
        $this->assertStringContainsString($authUser->email, $content);
        $this->assertStringContainsString($otherUser->email, $content);
    }
}
