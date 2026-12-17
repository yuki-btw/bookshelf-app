<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;

class ReviewSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::orderBy('id')->get();
        $books = Book::orderBy('id')->get();

        $comments = [
            3 => '普通に楽しめました。',
            4 => '読みやすくて面白かったです。',
            5 => '何度でも読み返したくなる一冊です。',
        ];

        // 32件：10冊に3件ずつ＋1冊に2件
        foreach ($books as $bookIndex => $book) {
            $count = $bookIndex === $books->count() - 1 ? 2 : 3;

            for ($offset = 0; $offset < $count; $offset++) {
                $user = $users[($bookIndex + $offset) % $users->count()];
                $rating = 3 + (($bookIndex + $offset) % 3);

                Review::firstOrCreate(
                    ['user_id' => $user->id, 'book_id' => $book->id],
                    ['rating' => $rating, 'comment' => $comments[$rating]]
                );
            }
        }
    }
}
