<?php

namespace Database\Seeders;

use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;

class ReviewLikeSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::all();

        Review::all()->each(function (Review $review) use ($users) {
            $candidates = $users->where('id', '!=', $review->user_id)->pluck('id');

            $review->likedByUsers()->syncWithoutDetaching(
                $candidates->shuffle()->take(rand(0, 3))->all()
            );
        });
    }
}
