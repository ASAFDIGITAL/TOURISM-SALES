<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;

class WhatsAppCampaign extends Model
{
    use HasFactory, BelongsToTenant;

    protected $table = 'whatsapp_campaigns';

    public const STATUS_DRAFT = 'draft';
    public const STATUS_SENDING = 'sending';
    public const STATUS_PAUSED = 'paused';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_FAILED = 'failed';

    public const AUDIENCE_ALL = 'all';
    public const AUDIENCE_GROUPS = 'groups';
    public const AUDIENCE_DESTINATION = 'destination';
    public const AUDIENCE_MANUAL = 'manual';

    protected $fillable = [
        'tenant_id',
        'created_by_user_id',
        'travel_package_id',
        'name',
        'message',
        'image_path',
        'audience_type',
        'audience_filter',
        'status',
        'total_recipients',
        'sent_count',
        'failed_count',
        'min_delay_seconds',
        'max_delay_seconds',
        'started_at',
        'completed_at',
        'last_dispatched_at',
    ];

    protected $casts = [
        'audience_filter' => 'array',
        'total_recipients' => 'integer',
        'sent_count' => 'integer',
        'failed_count' => 'integer',
        'min_delay_seconds' => 'integer',
        'max_delay_seconds' => 'integer',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'last_dispatched_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (WhatsAppCampaign $campaign): void {
            if (! $campaign->created_by_user_id && Auth::check()) {
                $campaign->created_by_user_id = Auth::id();
            }
        });
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function travelPackage(): BelongsTo
    {
        return $this->belongsTo(TravelPackage::class);
    }

    public function recipients(): HasMany
    {
        return $this->hasMany(WhatsAppCampaignRecipient::class, 'campaign_id');
    }

    public function getProgressPercent(): int
    {
        if ($this->total_recipients <= 0) {
            return 0;
        }

        return (int) min(100, round((($this->sent_count + $this->failed_count) / $this->total_recipients) * 100));
    }

    public function resolveImageAbsolutePath(): ?string
    {
        $path = $this->image_path ?: $this->travelPackage?->cover_image_path;
        if (empty($path)) {
            return null;
        }

        $candidates = [
            storage_path('app/public/' . ltrim($path, '/')),
            storage_path('app/private/' . ltrim($path, '/')),
        ];

        foreach ($candidates as $candidate) {
            if (is_file($candidate) && is_readable($candidate)) {
                return $candidate;
            }
        }

        return null;
    }
}
