<?php

return [
    'per_page' => 10,
    'api' => ['per_page' => 10, 'max_per_page' => 100],
    'ranking' => ['limit' => 10, 'min_reviews' => 1],
    'reviews' => [
        'one_per_book' => false,
        'comment_required' => false,
        'comment_max' => 1000,
    ],
    'likes' => ['allow_own_review' => true],
    'books' => [
        'allow_future_published_date' => false,
        'description_max' => 2000,
    ],
    'reading_plans' => [
        'editable_statuses' => ['in_progress'],
        'reminder_days_before' => 3,
        'reengage_days_after' => 3,
        'batch_time' => '09:00',
    ],
];
