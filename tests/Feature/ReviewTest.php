<?php

namespace Tests\Feature;

use App\Models\Review;
use App\Models\User;
use App\Services\ReviewService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    private int $counter = 0;

    protected function setUp(): void
    {
        parent::setUp();

        // Hindi kailangan ng built assets (npm run build) para sa mga page test dito
        $this->withoutVite();
    }

    /**
     * @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Reana Cruz',
            'email' => 'reana@csav.edu.ph',
            'rating' => 5,
            'comment' => 'Easy to use and very clear.',
        ], $overrides);
    }

    /**
     * Para sa validation test: walang throttle, kasi maraming maling request ang sunod-sunod dito.
     *
     * @param array<string, mixed> $overrides
     */
    private function attempt(array $overrides = []): TestResponse
    {
        return $this->withoutMiddleware(ThrottleRequests::class)->post(route('reviews.store'), $this->payload($overrides));
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function makeReview(array $overrides = []): Review
    {
        $this->counter++;

        return Review::create(array_merge([
            'name' => 'Jane Doe',
            'email' => "user{$this->counter}@csav.edu.ph",
            'rating' => 5,
            'comment' => 'Works great for us.',
        ], $overrides));
    }

    private function approvedReview(int $rating = 5): Review
    {
        $review = $this->makeReview(['rating' => $rating]);
        $review->approve();

        return $review;
    }

    private function login(): void
    {
        $this->actingAs(User::factory()->create());
    }

    // ---------- Public form ----------

    public function test_review_form_is_public(): void
    {
        $this->get(route('reviews.create'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('review/create'));
    }

    public function test_a_guest_can_submit_a_review_that_waits_for_approval(): void
    {
        $this->post(route('reviews.store'), $this->payload())
            ->assertRedirect(route('reviews.create'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('reviews', ['email' => 'reana@csav.edu.ph', 'name' => 'Reana Cruz', 'rating' => 5]);

        $review = Review::query()->firstOrFail();

        $this->assertNull($review->approved_at);
        $this->assertNull($review->archived_at);
    }

    public function test_name_must_be_letters_and_single_spaces_up_to_30_characters(): void
    {
        $invalidNames = ['Jane123', 'Jane!', 'J. Doe', "O'Neil", 'Ann-Marie', 'Jane  Doe', str_repeat('a', 31), '', ['Jane']];

        foreach ($invalidNames as $name) {
            $this->attempt(['name' => $name])->assertSessionHasErrors('name');
        }

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_email_must_be_a_lowercase_email_up_to_30_characters(): void
    {
        $invalidEmails = ['Reana@csav.edu.ph', 'not-an-email', str_repeat('a', 20).'@csav.edu.ph', '', ['reana@csav.edu.ph']];

        foreach ($invalidEmails as $email) {
            $this->attempt(['email' => $email])->assertSessionHasErrors('email');
        }

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_rating_must_be_a_whole_number_from_1_to_5(): void
    {
        foreach ([0, 6, -1, 'abc', '3.5', '', ['5']] as $rating) {
            $this->attempt(['rating' => $rating])->assertSessionHasErrors('rating');
        }

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_comment_must_be_between_5_and_200_characters(): void
    {
        foreach (['abcd', str_repeat('a', 201), '', ['nice system'], '<b>nice system</b>', 'great system!!', 'nice, system', "it's good", "line one\nline two", 'good 😀 system'] as $comment) {
            $this->attempt(['comment' => $comment])->assertSessionHasErrors('comment');
        }

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_comment_allows_letters_numbers_spaces_and_periods(): void
    {
        $this->attempt(['comment' => 'Works for 20 staff. Very easy to use.'])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('reviews', 1);
    }

    public function test_the_limits_themselves_are_still_allowed(): void
    {
        $this->attempt(['name' => str_repeat('a', 30), 'rating' => 1, 'comment' => str_repeat('a', 200)])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('reviews', 1);
    }

    public function test_one_review_per_email_even_when_the_first_one_is_archived(): void
    {
        $this->makeReview(['email' => 'reana@csav.edu.ph'])->archive();

        $this->attempt()->assertSessionHasErrors('email');

        $this->assertDatabaseCount('reviews', 1);
    }

    public function test_the_hidden_bot_field_blocks_the_review(): void
    {
        $this->attempt(['website' => 'http://spam.test'])->assertSessionHasErrors('website');

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_extra_fields_added_by_hand_are_ignored(): void
    {
        $this->attempt([
            'id' => 999,
            'approved_at' => now()->toDateTimeString(),
            'archived_at' => now()->toDateTimeString(),
        ])->assertSessionHasNoErrors();

        $review = Review::query()->firstOrFail();

        $this->assertNotSame(999, $review->id);
        $this->assertNull($review->approved_at);
        $this->assertNull($review->archived_at);
    }

    public function test_approved_at_and_archived_at_are_not_mass_assignable(): void
    {
        $review = $this->makeReview(['approved_at' => now(), 'archived_at' => now()])->fresh();

        $this->assertNull($review->approved_at);
        $this->assertNull($review->archived_at);
    }

    public function test_the_service_cleans_the_text_when_called_directly(): void
    {
        $review = app(ReviewService::class)->submit([
            'name' => '  <b>Jane</b>   Doe ',
            'email' => ' Jane@Example.com ',
            'rating' => 4,
            'comment' => '<script>alert(1)</script>  Nice   system',
            'approved_at' => now(),
        ]);

        $this->assertSame('Jane Doe', $review->name);
        $this->assertSame('jane@example.com', $review->email);
        $this->assertSame('alert(1) Nice system', $review->comment);
        $this->assertNull($review->approved_at);
    }

    public function test_the_service_turns_a_database_duplicate_into_a_validation_error(): void
    {
        $this->makeReview(['email' => 'jane@example.com']);

        $this->expectException(ValidationException::class);

        app(ReviewService::class)->submit($this->payload(['email' => 'jane@example.com']));
    }

    public function test_submitting_is_limited_to_five_attempts_per_minute(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('reviews.store'), [])->assertSessionHasErrors();
        }

        $this->post(route('reviews.store'), $this->payload())->assertStatus(429);

        $this->assertDatabaseCount('reviews', 0);
    }

    // ---------- Welcome page ----------

    public function test_the_welcome_page_only_shows_approved_reviews_and_never_their_emails(): void
    {
        $this->approvedReview(5);
        $this->approvedReview(4);
        $this->makeReview(['rating' => 1]);
        $this->approvedReview(1)->archive();

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('welcome')
                ->where('summary.total', 2)
                ->where('summary.average', 4.5)
                ->where('summary.breakdown.0.rating', 5)
                ->where('summary.breakdown.0.total', 1)
                ->where('summary.breakdown.1.rating', 4)
                ->where('summary.breakdown.1.total', 1)
                ->has('latest', 2)
                ->missing('latest.0.email')
                ->missing('latest.1.email')
            );
    }

    public function test_the_welcome_page_works_with_no_reviews(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('summary.total', 0)
                ->where('summary.average', 0)
                ->has('summary.breakdown', 5)
                ->has('latest', 0)
            );
    }

    // ---------- Review management ----------

    public function test_guests_cannot_open_or_change_the_review_list(): void
    {
        $review = $this->makeReview();

        $this->get(route('reviews.index'))->assertRedirect('/login');
        $this->patch(route('reviews.approve', $review))->assertRedirect('/login');
        $this->patch(route('reviews.archive', $review))->assertRedirect('/login');
        $this->patch(route('reviews.restore', $review))->assertRedirect('/login');

        $this->assertNull($review->fresh()->approved_at);
        $this->assertNull($review->fresh()->archived_at);
    }

    public function test_the_list_shows_pending_first_and_can_switch_to_approved_or_archived(): void
    {
        $pending = $this->makeReview();
        $approved = $this->approvedReview();
        $archived = $this->makeReview();
        $archived->archive();

        $this->login();

        $this->get(route('reviews.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('review/index')
                ->where('filters.status', 'pending')
                ->has('reviews.data', 1)
                ->where('reviews.data.0.id', $pending->id)
                ->has('reviews.data.0.email')
            );

        $this->get(route('reviews.index', ['status' => 'approved']))
            ->assertInertia(fn ($page) => $page->has('reviews.data', 1)->where('reviews.data.0.id', $approved->id));

        $this->get(route('reviews.index', ['status' => 'archived']))
            ->assertInertia(fn ($page) => $page->has('reviews.data', 1)->where('reviews.data.0.id', $archived->id));
    }

    public function test_an_unknown_status_is_rejected(): void
    {
        $this->login();

        $this->get(route('reviews.index', ['status' => 'hack']))->assertSessionHasErrors('status');
        $this->get(route('reviews.index', ['status' => ['approved']]))->assertSessionHasErrors('status');
    }

    public function test_approving_a_review_puts_it_on_the_welcome_page(): void
    {
        $review = $this->makeReview();

        $this->login();

        $this->from(route('reviews.index'))
            ->patch(route('reviews.approve', $review))
            ->assertRedirect(route('reviews.index'))
            ->assertSessionHas('success');

        $this->assertNotNull($review->fresh()->approved_at);

        $this->get('/')->assertInertia(fn ($page) => $page->where('summary.total', 1)->has('latest', 1));
    }

    public function test_archiving_takes_a_review_off_the_welcome_page_and_restoring_brings_it_back(): void
    {
        $review = $this->approvedReview();

        $this->login();

        $this->patch(route('reviews.archive', $review))->assertSessionHas('success');

        $this->assertNotNull($review->fresh()->archived_at);
        $this->get('/')->assertInertia(fn ($page) => $page->where('summary.total', 0)->has('latest', 0));

        $this->patch(route('reviews.restore', $review))->assertSessionHas('success');

        $this->assertNull($review->fresh()->archived_at);
        $this->assertNotNull($review->fresh()->approved_at);
        $this->get('/')->assertInertia(fn ($page) => $page->where('summary.total', 1)->has('latest', 1));
    }

    public function test_unknown_or_non_numeric_review_ids_return_404(): void
    {
        $this->login();

        $this->patch(route('reviews.approve', 9999))->assertNotFound();
        $this->patch('/reviews/abc/approve')->assertNotFound();
    }

    public function test_an_empty_last_page_redirects_to_the_new_last_page(): void
    {
        foreach (range(1, 11) as $unused) {
            $this->makeReview();
        }

        $this->login();

        $this->get(route('reviews.index', ['page' => 3]))
            ->assertRedirect(route('reviews.index', ['status' => 'pending', 'page' => 2]));

        // walang review sa archived: hindi ito redirect, page 1 lang na walang laman
        $this->get(route('reviews.index', ['status' => 'archived']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('reviews.data', 0));
    }

    // ---------- Dashboard ----------

    public function test_the_dashboard_counts_pending_and_approved_reviews_without_archived_ones(): void
    {
        $this->approvedReview(5);
        $this->approvedReview(4);
        $this->makeReview();
        $this->approvedReview(1)->archive();
        $this->makeReview()->archive();

        $this->login();

        $this->get(route('dashboard'))
            ->assertInertia(fn ($page) => $page
                ->where('reviews.pending', 1)
                ->where('reviews.approved', 2)
                ->where('reviews.average', 4.5)
            );
    }

    public function test_the_dashboard_shows_zeros_when_there_are_no_reviews(): void
    {
        $this->login();

        $this->get(route('dashboard'))
            ->assertInertia(fn ($page) => $page
                ->where('reviews.pending', 0)
                ->where('reviews.approved', 0)
                ->where('reviews.average', 0)
            );
    }
}