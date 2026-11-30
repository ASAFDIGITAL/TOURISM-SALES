<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgencyReview extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'user_id',
        'author_name',
        'agency_name',
        'city',
        'rating',
        'review_text',
        'language',
        'is_approved',
        'sort_order',
    ];

    protected $casts = [
        'rating' => 'integer',
        'is_approved' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getInitials(): string
    {
        $name = trim((string) $this->author_name);
        if ($name === '') {
            return '★';
        }

        return mb_strtoupper(mb_substr($name, 0, 2));
    }

    public function getSubtitle(): string
    {
        $parts = array_filter([
            trim((string) $this->agency_name),
            trim((string) $this->city),
        ]);

        return implode(' • ', $parts);
    }
}
