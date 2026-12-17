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
        $users = User::all();
        $genreIds = Genre::pluck('id', 'name');

        $books = [
            ['吾輩は猫である', '夏目漱石', '9784101010014', '1905-01-01', ['小説'], '中学校の英語教師の家に飼われる猫の視点から、人間社会を風刺的に描いた夏目漱石の処女小説。'],
            ['人を動かす', 'D・カーネギー', '9784422100524', '1936-10-01', ['ビジネス', '自己啓発'], '人間関係の原則を具体的なエピソードで解説した、自己啓発書の古典的名著。'],
            ['リーダブルコード', 'Dustin Boswell', '9784873115658', '2012-06-23', ['技術書'], '読みやすく保守しやすいコードを書くための実践的なテクニックをまとめた一冊。'],
            ['7つの習慣', 'スティーブン・R・コヴィー', '9784863940246', '2013-08-30', ['ビジネス', '自己啓発'], '人格主義に基づく成功の原則を、7つの習慣として体系的に解説した世界的ベストセラー。'],
            ['坊っちゃん', '夏目漱石', '9784101010021', '1906-04-01', ['小説'], '正義感の強い江戸っ子の青年教師が、四国の中学校で巻き起こす痛快な騒動を描く。'],
            ['サピエンス全史', 'ユヴァル・ノア・ハラリ', '9784309226712', '2016-09-08', ['歴史', '科学'], '認知革命・農業革命・科学革命を軸に、人類の歴史を大胆に読み解く話題作。'],
            ['Clean Code', 'Robert C. Martin', '9784048930598', '2017-12-18', ['技術書'], 'アジャイルソフトウェア達人の技として、クリーンなコードの書き方を示す定番の技術書。'],
            ['嫌われる勇気', '岸見一郎・古賀史健', '9784478025819', '2013-12-13', ['自己啓発'], 'アドラー心理学を対話形式で解説し、自由に生きるための考え方を示した一冊。'],
            ['火花', '又吉直樹', '9784163902302', '2015-03-11', ['小説'], '売れない芸人の徳永と先輩芸人の神谷の交流を通して、笑いと生き方を描いた芥川賞受賞作。'],
            ['FACTFULNESS', 'ハンス・ロスリング', '9784822289607', '2019-01-11', ['ビジネス', '科学'], '思い込みを乗り越え、データをもとに世界を正しく見るための10の習慣を紹介する。'],
            ['コンテナ物語', 'マルク・レビンソン', '9784822251468', '2007-01-18', ['ビジネス', '歴史'], '一つの箱が世界経済をどう変えたのかを描く、コンテナ輸送の歴史と物流革命の物語。'],
        ];

        collect($books)->each(function (array $row, int $index) use ($users, $genreIds) {
            [$title, $author, $isbn, $publishedDate, $genreNames, $description] = $row;

            $book = Book::firstOrCreate(
                ['isbn' => $isbn],
                [
                    'user_id' => $users->random()->id,
                    'title' => $title,
                    'author' => $author,
                    'published_date' => $publishedDate,
                    'description' => $description,
                    'image_url' => 'https://placehold.co/200x300/e2e8f0/475569?text='.($index + 1),
                ]
            );

            $book->genres()->sync(
                collect($genreNames)->map(fn (string $name) => $genreIds[$name])->all()
            );
        });
    }
}
