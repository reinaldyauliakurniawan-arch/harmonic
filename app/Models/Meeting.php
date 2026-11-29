<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Carbon\CarbonInterval;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Meeting extends Model
{
    use BelongsToOrganization;

    protected $fillable = ['team_seat_id', 'type', 'event_id', 'scheduled_for'];

    protected function casts(): array
    {
        return ['scheduled_for' => 'datetime', 'started_at' => 'datetime', 'ended_at' => 'datetime', 'segment_started_at' => 'datetime', 'off_tempo_at' => 'datetime'];
    }

    public function headlines(): HasMany
    {
        return $this->hasMany(MeetingHeadline::class);
    }

    public function isLive(): bool
    {
        return $this->started_at && ! $this->ended_at;
    }

    /** Still open six hours after starting: forgotten, not long (a meeting is at most 120 minutes, PRD ME-01). */
    public function isStale(): bool
    {
        return $this->isLive() && $this->started_at->lt(now()->subHours(6));
    }

    /** "1h 32m", or "1w 5d" for one left open. */
    public function length(): ?string
    {
        return $this->ended_at ? CarbonInterval::minutes(max(1, (int) $this->started_at->diffInMinutes($this->ended_at)))->cascade()->forHumans(['short' => true, 'parts' => 2]) : null;
    }
}
