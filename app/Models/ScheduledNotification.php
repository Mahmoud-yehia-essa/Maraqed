<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class ScheduledNotification extends Model
{
    protected $table = 'scheduled_notifications';

    protected $guarded = [];

    protected $casts = [
        'target_user_ids' => 'array',
        'recipients_count' => 'integer',
    ];

    /**
     * Parse scheduled_at explicitly as UTC regardless of app.timezone setting.
     */
    public function scheduledAtUtc(): Carbon
    {
        return Carbon::parse($this->attributes['scheduled_at'] ?? 'now', 'UTC');
    }

    public function scheduledEpochMs(): int
    {
        return $this->scheduledAtUtc()->getTimestamp() * 1000;
    }

    public function sentAtUtc(): ?Carbon
    {
        $raw = $this->attributes['sent_at'] ?? null;
        return $raw ? Carbon::parse($raw, 'UTC') : null;
    }
}
