<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Book extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'title',
        'author',
        'isbn',
        'published_date',
        'description',
        'image_url',
    ];

    protected $casts = [
        'published_date' => 'date',
    ];

    /**
     * 書籍の登録者。
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * 書籍に紐づくジャンル。
     */
    public function genres(): BelongsToMany
    {
        return $this->belongsToMany(Genre::class)->withTimestamps();
    }

    /**
     * 書籍へのレビュー。
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /**
     * この書籍をお気に入りにしたユーザー。
     */
    public function favoritedByUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'favorites')->withTimestamps();
    }

    /**
     * この書籍の読書計画。
     */
    public function readingPlans(): HasMany
    {
        return $this->hasMany(ReadingPlan::class);
    }

    /**
     * タイトルまたは著者にキーワードを含む書籍に絞り込む。LIKE のワイルドカード（% と _）は普通の文字として扱う。
     *
     * @param  Builder<Book>  $query
     * @param  string|null  $keyword  検索キーワード（null・空は絞り込まない）
     * @return Builder<Book>
     */
    public function scopeKeyword(Builder $query, ?string $keyword): Builder
    {
        return $query->when(filled($keyword), function (Builder $query) use ($keyword) {
            $pattern = '%'.addcslashes($keyword, '%_\\').'%';

            $query->where(fn (Builder $query) => $query->where('title', 'like', $pattern)->orWhere('author', 'like', $pattern));
        });
    }

    /**
     * 指定したジャンルに紐づく書籍に絞り込む。
     *
     * @param  Builder<Book>  $query
     * @param  int|null  $genreId  ジャンル ID（null は絞り込まない）
     * @return Builder<Book>
     */
    public function scopeInGenre(Builder $query, ?int $genreId): Builder
    {
        return $query->when($genreId, fn (Builder $query) => $query->whereHas('genres', fn (Builder $query) => $query->where('genres.id', $genreId)));
    }
}
