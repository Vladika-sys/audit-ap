<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Transaction extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'amount',
        'type',
        'status',
        'description',
        'ip_address',
        'metadata',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'metadata' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class)->orderBy('created_at', 'desc');
    }

    public function getRiskLevelAttribute(): string
    {
        $latestAudit = $this->auditLogs()->first();
        
        if (!$latestAudit) {
            return 'low';
        }

        $score = $latestAudit->risk_score;

        if ($score >= 70) {
            return 'high';
        }

        if ($score >= 40) {
            return 'medium';
        }

        return 'low';
    }

    public function getLatestRiskScoreAttribute(): int
    {
        return $this->auditLogs()->first()?->risk_score ?? 0;
    }

    public function getLatestFlagsAttribute(): array
    {
        return $this->auditLogs()->first()?->flags ?? [];
    }
}
