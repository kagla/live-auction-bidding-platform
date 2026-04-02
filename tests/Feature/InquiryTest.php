<?php

namespace Tests\Feature;

use App\Models\Inquiry;
use App\Models\InquiryMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InquiryTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_inquiry(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('inquiries.store'), [
            'subject' => '배송 문의',
            'message' => '배송은 언제 되나요?',
        ]);

        $this->assertDatabaseHas('inquiries', [
            'user_id' => $user->id,
            'subject' => '배송 문의',
            'status' => 'open',
        ]);

        $inquiry = Inquiry::where('user_id', $user->id)->first();
        $this->assertDatabaseHas('inquiry_messages', [
            'inquiry_id' => $inquiry->id,
            'user_id' => $user->id,
            'message' => '배송은 언제 되나요?',
        ]);

        $response->assertRedirect(route('inquiries.show', $inquiry));
    }

    public function test_user_can_send_message(): void
    {
        $user = User::factory()->create();
        $inquiry = Inquiry::create([
            'user_id' => $user->id,
            'subject' => '문의',
            'status' => 'open',
        ]);

        $response = $this->actingAs($user)->post(route('inquiries.messages', $inquiry), [
            'message' => '추가 질문입니다.',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('inquiry_messages', [
            'inquiry_id' => $inquiry->id,
            'user_id' => $user->id,
            'message' => '추가 질문입니다.',
        ]);
    }

    public function test_admin_can_reply(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create();
        $inquiry = Inquiry::create([
            'user_id' => $user->id,
            'subject' => '문의',
            'status' => 'open',
        ]);

        $response = $this->actingAs($admin)->post(route('admin.inquiries.messages', $inquiry), [
            'message' => '관리자 답변입니다.',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('inquiry_messages', [
            'inquiry_id' => $inquiry->id,
            'user_id' => $admin->id,
            'message' => '관리자 답변입니다.',
        ]);
    }

    public function test_admin_can_close_inquiry(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create();
        $inquiry = Inquiry::create([
            'user_id' => $user->id,
            'subject' => '문의',
            'status' => 'open',
        ]);

        $response = $this->actingAs($admin)->patch(route('admin.inquiries.close', $inquiry));

        $response->assertRedirect();
        $inquiry->refresh();
        $this->assertEquals('closed', $inquiry->status);
    }

    public function test_other_user_cannot_access_inquiry(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $inquiry = Inquiry::create([
            'user_id' => $user->id,
            'subject' => '문의',
            'status' => 'open',
        ]);

        $response = $this->actingAs($otherUser)->get(route('inquiries.show', $inquiry));

        $response->assertForbidden();
    }
}
