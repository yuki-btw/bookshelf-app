<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_are_accessible_by_guest(): void
    {
        $book = Book::factory()->create();

        $this->get('/')->assertOk();
        $this->get(route('books.index'))->assertOk();
        $this->get(route('books.show', $book))->assertOk();
        $this->get(route('ranking.index'))->assertOk();
        $this->get(route('login'))->assertOk();
        $this->get(route('register'))->assertOk();
    }

    public function test_auth_pages_redirect_guest_to_login(): void
    {
        $book = Book::factory()->create();
        $review = Review::factory()->create();
        $genre = Genre::factory()->create();

        $this->get(route('books.create'))->assertRedirect(route('login'));
        $this->get(route('books.edit', $book))->assertRedirect(route('login'));
        $this->get(route('reviews.edit', $review))->assertRedirect(route('login'));
        $this->get(route('favorites.index'))->assertRedirect(route('login'));
        $this->get(route('genres.index'))->assertRedirect(route('login'));
        $this->get(route('genres.show', $genre))->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_open_auth_pages(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('books.create'))->assertOk();
        $this->actingAs($user)->get(route('favorites.index'))->assertOk();
        $this->actingAs($user)->get(route('genres.index'))->assertOk();
        $this->actingAs($user)->get(route('genres.create'))->assertOk();
    }

    public function test_authenticated_user_is_redirected_from_login_and_register(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('login'))->assertRedirect('/');
        $this->actingAs($user)->get(route('register'))->assertRedirect('/');
    }

    public function test_missing_records_return_404(): void
    {
        $this->get('/books/9999')->assertNotFound();
    }
}
