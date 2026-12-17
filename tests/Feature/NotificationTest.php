<?php

namespace Tests\Feature;

use App\Models\ReadingPlan;
use App\Models\User;
use App\Notifications\ReadingPlanReminder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    private function notify(User $user, string $timing = ReadingPlanReminder::ON_DUE_DATE): void
    {
        $plan = ReadingPlan::factory()->for($user)->create()->load('book');
        $user->notify(new ReadingPlanReminder($plan, $timing));
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('notifications.index'))->assertRedirect(route('login'));
        $this->post(route('notifications.read', 'x'))->assertRedirect(route('login'));
    }

    public function test_index_lists_only_own_notifications(): void
    {
        $user = User::factory()->create();
        $this->notify($user);
        $this->notify(User::factory()->create());

        $this->actingAs($user)->get(route('notifications.index'))->assertOk()
            ->assertSee('今日が期日です')
            ->assertViewHas('notifications', fn ($notifications) => $notifications->count() === 1);
    }

    public function test_index_renders_all_three_timings(): void
    {
        $user = User::factory()->create();
        collect([ReadingPlanReminder::THREE_DAYS_BEFORE, ReadingPlanReminder::ON_DUE_DATE, ReadingPlanReminder::THREE_DAYS_AFTER])
            ->each(fn (string $timing) => $this->notify($user, $timing));

        $this->actingAs($user)->get(route('notifications.index'))->assertOk()
            ->assertSee('期日まであと3日です')->assertSee('今日が期日です')->assertSee('期日から3日経ちました');
    }

    public function test_user_can_mark_notification_as_read(): void
    {
        $user = User::factory()->create();
        $this->notify($user);
        $notification = $user->notifications()->first();

        $this->actingAs($user)->from(route('notifications.index'))->post(route('notifications.read', $notification->id))
            ->assertRedirect(route('notifications.index'))->assertSessionHas('success', '通知を既読にしました。');

        $this->assertNotNull($notification->refresh()->read_at);
    }

    public function test_other_users_notification_cannot_be_read(): void
    {
        $owner = User::factory()->create();
        $this->notify($owner);
        $notification = $owner->notifications()->first();

        $this->actingAs(User::factory()->create())->post(route('notifications.read', $notification->id))->assertNotFound();
        $this->assertNull($notification->refresh()->read_at);
    }

    public function test_navigation_shows_unread_count_badge(): void
    {
        $user = User::factory()->create();
        $this->notify($user);
        $this->notify($user);
        $user->notifications()->first()->markAsRead();

        $this->actingAs($user)->get(route('books.index'))->assertOk()
            ->assertSee('bg-red-600 rounded-full">1</span>', false);
    }
}
