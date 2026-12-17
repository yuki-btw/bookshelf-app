<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\User;
use Illuminate\Database\Seeder;

class FavoriteSeeder extends Seeder
{
    public function run(): void
    {
        $bookIds = Book::pluck('id');

        User::all()->each(fn (User $user) => $user->favoriteBooks()->syncWithoutDetaching(
            $bookIds->random(rand(3, 5))->all()
        ));
    }
}
