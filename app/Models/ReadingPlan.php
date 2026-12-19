<?php

namespace App\Models;

use App\Enums\ReadingPlanStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class ReadingPlan extends Model
{
    use HasFactory;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'book_id',
        'target_date',
        'status',
        'completed_at',
        'expired_at',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'target_date' => 'date',
        'status' => ReadingPlanStatus::class,
        'completed_at' => 'datetime',
        'expired_at' => 'datetime',
    ];

    /**
     * 計画の所有者。
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * 計画の対象の書籍。
     */
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    /**
     * 読書中の計画だけに絞り込む。
     */
    public function scopeInProgress(Builder $query): Builder
    {
        return $query->where('status', ReadingPlanStatus::InProgress);
    }

    /**
     * 状態の文字列で絞り込む。Enum の値以外（null を含む）は絞り込まない。
     */
    public function scopeStatus(Builder $query, ?string $status): Builder
    {
        $enum = $status === null ? null : ReadingPlanStatus::tryFrom($status);

        return $query->when($enum, fn (Builder $query) => $query->where('status', $enum));
    }

    /**
     * 期日が指定日の計画に絞り込む。
     */
    public function scopeDueOn(Builder $query, Carbon $date): Builder
    {
        return $query->whereDate('target_date', $date);
    }
}
