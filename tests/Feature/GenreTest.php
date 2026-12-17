<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Genre;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GenreTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_shows_genres_with_book_count(): void
    {
        $genre = Genre::factory()->create();
        $genre->books()->attach(Book::factory()->count(2)->create());

        $this->actingAs(User::factory()->create())->get(route('genres.index'))
            ->assertOk()->assertSee($genre->name)->assertSee('2冊');
    }

    public function test_show_lists_books_of_genre(): void
    {
        $genre = Genre::factory()->create();
        $book = Book::factory()->create();
        $genre->books()->attach($book);

        $this->actingAs(User::factory()->create())->get(route('genres.show', $genre))->assertOk()->assertSee($book->title);
    }

    public function test_user_can_create_update_genre(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('genres.create'))->assertOk();
        $this->actingAs($user)->post(route('genres.store'), ['name' => '新ジャンル'])->assertRedirect(route('genres.index'));
        $genre = Genre::where('name', '新ジャンル')->firstOrFail();

        $this->actingAs($user)->get(route('genres.edit', $genre))->assertOk();
        $this->actingAs($user)->put(route('genres.update', $genre), ['name' => '更新ジャンル'])->assertRedirect(route('genres.index'));
        $this->assertDatabaseHas('genres', ['id' => $genre->id, 'name' => '更新ジャンル']);
    }

    public function test_name_validation(): void
    {
        $user = User::factory()->create();
        $genre = Genre::factory()->create(['name' => '重複']);
        $other = Genre::factory()->create();

        $this->actingAs($user)->post(route('genres.store'), [])->assertSessionHasErrors(['name' => 'ジャンル名を入力してください。']);
        $this->actingAs($user)->post(route('genres.store'), ['name' => str_repeat('あ', 51)])
            ->assertSessionHasErrors(['name' => 'ジャンル名は50文字以内で入力してください。']);
        $this->actingAs($user)->post(route('genres.store'), ['name' => '重複'])
            ->assertSessionHasErrors(['name' => 'このジャンル名は既に登録されています。']);
        $this->actingAs($user)->put(route('genres.update', $other), ['name' => '重複'])
            ->assertSessionHasErrors(['name' => 'このジャンル名は既に登録されています。']);
        $this->actingAs($user)->put(route('genres.update', $genre), ['name' => '重複'])->assertSessionHasNoErrors();
    }

    public function test_unused_genre_can_be_deleted(): void
    {
        $genre = Genre::factory()->create();

        $this->actingAs(User::factory()->create())->delete(route('genres.destroy', $genre))->assertRedirect(route('genres.index'));
        $this->assertDatabaseMissing('genres', ['id' => $genre->id]);
    }

    public function test_genre_with_books_cannot_be_deleted(): void
    {
        $genre = Genre::factory()->create();
        $genre->books()->attach(Book::factory()->create());

        $this->actingAs(User::factory()->create())->delete(route('genres.destroy', $genre))
            ->assertRedirect(route('genres.index'))
            ->assertSessionHas('error', 'このジャンルには書籍が登録されているため削除できません。');
        $this->assertDatabaseHas('genres', ['id' => $genre->id]);
    }
}
