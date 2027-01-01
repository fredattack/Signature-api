<?php

namespace App\Models;

use App\Enums\NoticeKind;
use App\Enums\ReportReason;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $profile_id
 * @property string|null $post_id
 * @property NoticeKind $kind
 * @property ReportReason|null $reason
 * @property string|null $subject
 * @property Carbon|null $read_at
 * @property Carbon|null $contested_at
 * @property Carbon|null $created_at
 */
class FanNotice extends Model
{
    use HasUuids, MassPrunable;

    /**
     * A decision leaves a year after it was told.
     *
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        return static::query()->where('created_at', '<', now()->subYear());
    }

    /**
     * @var array<int, string>
     */
    protected $fillable = ['profile_id', 'post_id', 'kind', 'reason', 'subject', 'read_at', 'contested_at'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => NoticeKind::class,
            'reason' => ReportReason::class,
            'read_at' => 'datetime',
            'contested_at' => 'datetime',
        ];
    }

    /** Once each, and an appeal already answered stays answered. */
    public function canBeContested(): bool
    {
        return $this->kind->canBeContested()
            && $this->contested_at === null
            && $this->reason !== ReportReason::Appeal;
    }
}
