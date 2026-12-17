<?php

namespace Database\Seeders;

use App\Models\Genre;
use Illuminate\Database\Seeder;

class GenreSeeder extends Seeder
{
    public function run(): void
    {
        $names = ['小説', 'ビジネス', '技術書', '歴史', '科学', '哲学', '自己啓発', 'エッセイ', 'ミステリー', '児童書'];

        foreach ($names as $name) {
            Genre::firstOrCreate(['name' => $name]);
        }
    }
}
