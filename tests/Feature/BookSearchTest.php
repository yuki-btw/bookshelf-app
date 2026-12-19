<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

class BookSearchTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return Collection<int, int>
     */
    private function listedIds(string $query = ''): Collection
    {
        $response = $this->get('/books'.$query)->assertOk();

        return $response->viewData('books')->pluck('id');
    }

    public function test_keyword_matches_title_or_author(): void
    {
        $byTitle = Book::factory()->create(['title' => '吾輩は猫である', 'author' => '夏目漱石']);
        $byAuthor = Book::factory()->create(['title' => 'こころ', 'author' => '猫田太郎']);
        Book::factory()->create(['title' => '坊っちゃん', 'author' => '夏目漱石']);

        $ids = $this->listedIds('?keyword='.urlencode('猫'));

        $this->assertEqualsCanonicalizing([$byTitle->id, $byAuthor->id], $ids->all());
    }

    public function test_genre_filter_only_returns_books_of_the_genre(): void
    {
        $genre = Genre::factory()->create();
        $inGenre = Book::factory()->create();
        $inGenre->genres()->attach($genre);
        Book::factory()->create();

        $this->assertSame([$inGenre->id], $this->listedIds('?genre='.$genre->id)->all());
    }

    public function test_keyword_and_genre_can_be_combined(): void
    {
        $genre = Genre::factory()->create();
        $match = Book::factory()->create(['title' => '猫の本']);
        $match->genres()->attach($genre);
        $otherGenre = Book::factory()->create(['title' => '猫の絵本']);
        $otherGenre->genres()->attach(Genre::factory()->create());

        $this->assertSame([$match->id], $this->listedIds('?keyword='.urlencode('猫').'&genre='.$genre->id)->all());
    }

    public function test_sort_newest_is_default_and_oldest_reverses(): void
    {
        $old = Book::factory()->create(['created_at' => now()->subDays(2)]);
        $new = Book::factory()->create(['created_at' => now()]);

        $this->assertSame([$new->id, $old->id], $this->listedIds()->all());
        $this->assertSame([$new->id, $old->id], $this->listedIds('?sort=latest')->all());
        $this->assertSame([$new->id, $old->id], $this->listedIds('?sort=newest')->all());
        $this->assertSame([$old->id, $new->id], $this->listedIds('?sort=oldest')->all());
    }

    public function test_sort_by_title_is_ascending(): void
    {
        $b = Book::factory()->create(['title' => 'B']);
        $a = Book::factory()->create(['title' => 'A']);

        $this->assertSame([$a->id, $b->id], $this->listedIds('?sort=title')->all());
    }

    public function test_sort_by_rating_puts_unreviewed_books_last(): void
    {
        $unreviewed = Book::factory()->create();
        $low = Book::factory()->create();
        $high = Book::factory()->create();
        Review::factory()->for($low)->create(['rating' => 2]);
        Review::factory()->for($high)->create(['rating' => 5]);

        $this->assertSame([$high->id, $low->id, $unreviewed->id], $this->listedIds('?sort=rating')->all());
    }

    public function test_invalid_sort_and_genre_are_ignored(): void
    {
        Book::factory()->count(2)->create();

        $this->assertCount(2, $this->listedIds('?sort=bogus&genre=abc'));
    }

    public function test_conditions_are_kept_in_pagination_links(): void
    {
        Book::factory()->count(12)->create(['title' => '猫の本']);

        $this->get('/books?keyword='.urlencode('猫').'&sort=title')
            ->assertSee('keyword=%E7%8C%AB', false)
            ->assertSee('sort=title', false);
    }

    public function test_no_result_message_is_shown(): void
    {
        $this->get('/books?keyword=zzz')->assertOk()->assertSee('書籍が見つかりませんでした。');
    }

    public function test_like_wildcards_in_keyword_are_treated_as_plain_text(): void
    {
        $literal = Book::factory()->create(['title' => '100%の本']);
        Book::factory()->create(['title' => '別の本']);

        $this->assertSame([$literal->id], $this->listedIds('?keyword='.urlencode('%'))->all());
        $this->assertSame([], $this->listedIds('?keyword='.urlencode('_'))->all());
    }
}
