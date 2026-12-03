<?php

use App\Models\AiConversation;
use App\Models\AiMessageReport;
use App\Models\User;
use Inertia\Testing\AssertableInertia;

function reportedAnswer(): AiMessageReport
{
    $member = User::factory()->create();
    $room = AiConversation::query()->create(['user_id' => $member->id, 'title' => 'Ruang']);
    $room->messages()->create(['role' => 'user', 'content' => 'Rahasia lama']);
    $room->messages()->create(['role' => 'assistant', 'content' => 'Jawaban lama']);
    $room->messages()->create(['role' => 'user', 'content' => 'Pertanyaan terakhir']);
    $answer = $room->messages()->create(['role' => 'assistant', 'content' => 'Jawaban salah']);

    return AiMessageReport::query()->create(['ai_message_id' => $answer->id, 'user_id' => $member->id, 'reason' => 'wrong']);
}

test('admins see the reported answer and only the question before it', function () {
    reportedAnswer();

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.ai-reports.index', ['reason' => 'wrong']))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('admin/ai-reports/index')
            ->where('reports.data.0.answer', 'Jawaban salah')
            ->where('reports.data.0.question', 'Pertanyaan terakhir'))
        ->assertDontSee('Rahasia lama');
});

test('admins close a report and the answer stays', function () {
    $report = reportedAnswer();

    $this->actingAs(User::factory()->admin()->create())->delete(route('admin.ai-reports.destroy', $report))->assertRedirect();

    expect(AiMessageReport::query()->count())->toBe(0)->and($report->message()->exists())->toBeTrue();
});

test('members cannot open the reports', function () {
    $this->actingAs(User::factory()->create())->get(route('admin.ai-reports.index'))->assertForbidden();
});
