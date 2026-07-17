<?php

namespace Tests\Feature;

use App\Models\Approval;
use App\Models\Approver;
use App\Models\User;
use App\Jobs\SendWhatsAppNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class ApprovalControllerTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function can_create_approval()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/approvals', [
            'title' => 'Test Approval',
            'approvers' => [
                ['name' => 'Alice', 'email' => 'alice@example.com'],
                ['name' => 'Bob', 'email' => 'bob@example.com']
            ]
        ]);

        $response->assertStatus(201)
                 ->assertJsonPath('title', 'Test Approval')
                 ->assertJsonCount(2, 'approvers');

        $this->assertDatabaseHas('approvers', ['name' => 'Alice']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'created']);
    }

    #[Test]
    public function can_get_approvals()
    {
        $user = User::factory()->create();
        $approval = Approval::create(['user_id' => $user->id, 'title' => 'My Approval']);
        $approval->approvers()->create(['name' => 'Charlie']);

        $response = $this->actingAs($user)->getJson('/api/approvals');
        $response->assertStatus(200)
                 ->assertJsonPath('0.title', 'My Approval')
                 ->assertJsonPath('0.approvers.0.name', 'Charlie');
    }

    #[Test]
    public function public_approve_page_accessible_with_token()
    {
        $user = User::factory()->create();
        $approval = Approval::create(['user_id' => $user->id, 'title' => 'My Approval']);
        $approver = $approval->approvers()->create(['name' => 'Dave']);

        $response = $this->get('/api/approve/' . $approver->token); // Note: Route is /api/approve/{token} in api.php
        $response->assertStatus(200);
        $response->assertViewIs('approve');
    }

    #[Test]
    public function cannot_access_approve_page_with_invalid_token()
    {
        $response = $this->get('/api/approve/invalid-token-123');
        $response->assertStatus(404);
    }

    #[Test]
    public function cannot_access_approve_page_with_expired_token()
    {
        $user = User::factory()->create();
        $approval = Approval::create(['user_id' => $user->id, 'title' => 'My Approval']);
        $approver = $approval->approvers()->create(['name' => 'Eve']);

        $approver->expires_at = now()->subDays(1);
        $approver->save();

        $response = $this->get('/api/approve/' . $approver->token);
        $response->assertStatus(403);
    }

    #[Test]
    public function full_approval_lifecycle_all_approve_triggers_notification()
    {
        Queue::fake();

        $user = User::factory()->create(['phone' => '1234567890']);
        $approval = Approval::create(['user_id' => $user->id, 'title' => 'My Approval']);
        $approver1 = $approval->approvers()->create(['name' => 'Alice']);
        $approver2 = $approval->approvers()->create(['name' => 'Bob']);

        $this->postJson('/api/approvers/' . $approver1->token . '/decide', ['status' => 'approved'])
             ->assertStatus(200)
             ->assertJsonPath('allDecided', false);

        $this->postJson('/api/approvers/' . $approver2->token . '/decide', ['status' => 'approved'])
             ->assertStatus(200)
             ->assertJsonPath('allDecided', true);

        $this->assertDatabaseHas('approvals', [
            'id' => $approval->id,
            'status' => 'approved'
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'approval_id' => $approval->id,
            'action' => 'fully_approved'
        ]);

        Queue::assertPushed(SendWhatsAppNotification::class, function ($job) use ($approval) {
            return $job->approval->id === $approval->id;
        });
    }

    #[Test]
    public function multi_approver_mixed_responses_rejects()
    {
        Queue::fake();

        $user = User::factory()->create();
        $approval = Approval::create(['user_id' => $user->id, 'title' => 'My Approval']);
        $approver1 = $approval->approvers()->create(['name' => 'Alice']);
        $approver2 = $approval->approvers()->create(['name' => 'Bob']);

        $this->postJson('/api/approvers/' . $approver1->token . '/decide', ['status' => 'approved']);
        $this->postJson('/api/approvers/' . $approver2->token . '/decide', ['status' => 'rejected']);

        $this->assertDatabaseHas('approvals', [
            'id' => $approval->id,
            'status' => 'rejected'
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'approval_id' => $approval->id,
            'action' => 'fully_rejected'
        ]);
    }

    #[Test]
    public function can_send_whatsapp_notification_job()
    {
        Http::fake([
            'api.fonnte.com/send' => Http::response(['status' => true], 200)
        ]);

        config(['app.env' => 'testing']); // Or you can use env('FONNTE_TOKEN', 'fake_token')
        config(['services.fonnte.token' => 'fake_token']);

        $user = User::factory()->create(['phone' => '08123456789']);
        $approval = Approval::create(['user_id' => $user->id, 'title' => 'Important Document', 'status' => 'approved']);

        $job = new SendWhatsAppNotification($approval);
        $job->handle();

        Http::assertSent(function (\Illuminate\Http\Client\Request $request) use ($user) {
            return $request->url() == 'https://api.fonnte.com/send' &&
                   $request['target'] == $user->phone &&
                   $request->hasHeader('Authorization', 'fake_token');
        });
    }
}
