<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Question extends Model
{
    use HasFactory;

    protected $fillable = [
        'text',
        'status',
        'timer',
        'claimed_by',
        'claimed_at',
        'answer',
        'verified',
        'winner_id',
        'started_at',
    ];

    protected $casts = [
        'claimed_at' => 'datetime',
        'verified' => 'boolean',
        'started_at' => 'datetime',
    ];

    public function claimedBy()
    {
        return $this->belongsTo(User::class, 'claimed_by');
    }

    public function winner()
    {
        return $this->belongsTo(User::class, 'winner_id');
    }

    /**
     * Check if the question is expired based on started_at + timer.
     */
    public function isExpired(): bool
    {
        if (! $this->started_at) {
            return false;
        }

        $endTime = $this->started_at->copy()->addSeconds($this->timer);

        return now()->greaterThanOrEqualTo($endTime);
    }

    /**
     * Get remaining seconds (server-side) based on started_at + timer.
     */
    public function remainingSeconds(): int
    {
        if (! $this->started_at) {
            return $this->timer;
        }

        $endTime = $this->started_at->copy()->addSeconds($this->timer);
        $diff = $endTime->diffInSeconds(now(), false); // negative if in future

        // If still time left, return positive seconds; otherwise 0
        return $diff < 0 ? abs($diff) : 0;
    }
}
