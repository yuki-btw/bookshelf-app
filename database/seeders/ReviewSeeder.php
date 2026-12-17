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
            3 => ['普通でした。', '可もなく不可もなく。', '期待したほどではなかった。'],
            4 => ['とても参考になりました。', '読みやすくておすすめです。', '期待通りの内容でした。'],
            5 => ['素晴らしい本でした！', '人生が変わりました。', '何度も読み返しています。'],
        ];

        // 5人が11冊にレビュー。各書籍2〜4件、合計32件（3件×10冊＋2件×1冊）
        $reviewCounts = [3, 3, 3, 3, 3, 3, 3, 3, 3, 3, 2];

        foreach ($books as $bookIndex => $book) {
            for ($offset = 0; $offset < $reviewCounts[$bookIndex]; $offset++) {
                $user = $users[($bookIndex + $offset) % $users->count()];
                $rating = 3 + (($bookIndex + $offset) % 3);

                Review::create([
                    'user_id' => $user->id,
                    'book_id' => $book->id,
                    'rating' => $rating,
                    'comment' => $comments[$rating][($bookIndex + $offset) % 3],
                ]);
            }
        }
    }
}
