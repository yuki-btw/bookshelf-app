<?php

namespace Tests\Unit;

use App\Enums\ReadingPlanStatus;
use App\Models\Book;
use App\Models\ReadingPlan;
use App\Models\Review;
use App\Models\User;
use App\Policies\BookPolicy;
use App\Policies\ReadingPlanPolicy;
use App\Policies\ReviewPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_book_policy_allows_only_the_owner(): void
    {
        $owner = User::factory()->create();
        $book = Book::factory()->for($owner)->create();
        $policy = new BookPolicy;

        $this->assertTrue($policy->update($owner, $book));
        $this->assertTrue($policy->delete($owner, $book));
        $this->assertFalse($policy->update(User::factory()->create(), $book));
        $this->assertFalse($policy->delete(User::factory()->create(), $book));
    }

    public function test_review_policy_allows_only_the_author(): void
    {
        $author = User::factory()->create();
        $review = Review::factory()->for($author)->create();
        $policy = new ReviewPolicy;

        $this->assertTrue($policy->update($author, $review));
        $this->assertTrue($policy->delete($author, $review));
        $this->assertFalse($policy->update(User::factory()->create(), $review));
        $this->assertFalse($policy->delete(User::factory()->create(), $review));
    }

    public function test_reading_plan_policy_rules(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $inProgress = ReadingPlan::factory()->for($owner)->create();
        $expired = ReadingPlan::factory()->for($owner)->create(['status' => ReadingPlanStatus::Expired]);
        $completed = ReadingPlan::factory()->for($owner)->create(['status' => ReadingPlanStatus::Completed]);
        $policy = new ReadingPlanPolicy;

        $this->assertTrue($policy->view($owner, $inProgress));
        $this->assertFalse($policy->view($stranger, $inProgress));

        $this->assertTrue($policy->update($owner, $inProgress));
        $this->assertFalse($policy->update($owner, $expired));
        $this->assertFalse($policy->update($owner, $completed));
        $this->assertFalse($policy->update($stranger, $inProgress));

        $this->assertTrue($policy->complete($owner, $inProgress));
        $this->assertTrue($policy->complete($owner, $expired));
        $this->assertFalse($policy->complete($owner, $completed));
        $this->assertFalse($policy->complete($stranger, $inProgress));

        collect([$inProgress, $expired, $completed])->each(function (ReadingPlan $plan) use ($policy, $owner, $stranger) {
            $this->assertTrue($policy->delete($owner, $plan));
            $this->assertFalse($policy->delete($stranger, $plan));
        });
    }
}
