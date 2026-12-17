<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Genre;
use App\Models\User;
use Illuminate\Database\Seeder;

class BookSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::orderBy('id')->get();
        $genreIds = Genre::pluck('id', 'name');

        $books = [
            ['吾輩は猫である', '夏目漱石', '9784101010014', '1905-01-01', ['小説']],
            ['こころ', '夏目漱石', '9784101010137', '1914-04-20', ['小説', '哲学']],
            ['人間失格', '太宰治', '9784101006055', '1948-06-10', ['小説']],
            ['銀河鉄道の夜', '宮沢賢治', '9784101240015', '1934-01-01', ['小説', '児童書']],
            ['坊っちゃん', '夏目漱石', '9784101010038', '1906-04-01', ['小説']],
            ['リーダブルコード', 'Dustin Boswell', '9784873115658', '2012-06-23', ['技術書']],
            ['嫌われる勇気', '岸見一郎', '9784478025819', '2013-12-12', ['自己啓発', '哲学']],
            ['サピエンス全史', 'ユヴァル・ノア・ハラリ', '9784309226712', '2016-09-08', ['歴史', '科学']],
            ['容疑者Xの献身', '東野圭吾', '9784167110123', '2008-02-10', ['ミステリー', '小説']],
            ['夢をかなえるゾウ', '水野敬也', '9784862760517', '2007-08-30', ['自己啓発', 'ビジネス']],
            ['モモ', 'ミヒャエル・エンデ', '9784001140316', '2005-06-16', ['児童書', '小説']],
        ];

        foreach ($books as $index => [$title, $author, $isbn, $publishedDate, $genreNames]) {
            $book = Book::firstOrCreate(
                ['isbn' => $isbn],
                [
                    'user_id' => $users[$index % $users->count()]->id,
                    'title' => $title,
                    'author' => $author,
                    'published_date' => $publishedDate,
                    'description' => "{$author}による「{$title}」。",
                    'image_url' => 'https://placehold.co/200x300/e2e8f0/475569?text='.($index + 1),
                ]
            );

            $book->genres()->syncWithoutDetaching(
                collect($genreNames)->map(fn (string $name) => $genreIds[$name])->all()
            );
        }
    }
}
