<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;

class ReviewSeeder extends Seeder
{
    /**
     * 評価別コメントのテンプレート。
     *
     * @var array<int, array<int, string>>
     */
    private const COMMENTS = [
        5 => ['素晴らしい本でした！', '人生が変わりました。', '何度も読み返しています。'],
        4 => ['とても参考になりました。', '読みやすくておすすめです。', '期待通りの内容でした。'],
        3 => ['普通でした。', '可もなく不可もなく。', '期待したほどではなかった。'],
        2 => ['少し期待外れでした。', '内容が薄い印象。', 'もう少し深掘りしてほしかった。'],
        1 => ['残念ながら合いませんでした。', '期待と違いました。'],
    ];

    /**
     * 各書籍に2〜4件のレビューを、ランダムな投稿者・評価（1〜5）で投入する。
     */
    public function run(): void
    {
        $users = User::all();

        Book::all()->each(function (Book $book) use ($users) {
            $users->random(rand(2, 4))->each(function (User $user) use ($book) {
                $rating = rand(1, 5);

                Review::create([
                    'user_id' => $user->id,
                    'book_id' => $book->id,
                    'rating' => $rating,
                    'comment' => collect(self::COMMENTS[$rating])->random(),
                ]);
            });
        });
    }
}
