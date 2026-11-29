<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PackageLead extends Model
{
    use HasFactory, BelongsToTenant;

    public const STATUS_NEW = 'new';
    public const STATUS_CONTACTED = 'contacted';
    public const STATUS_CONVERTED = 'converted';
    public const STATUS_CLOSED = 'closed';

    protected $fillable = [
        'tenant_id',
        'travel_package_id',
        'customer_id',
        'trip_id',
        'name',
        'phone',
        'email',
        'passengers_count',
        'notes',
        'status',
    ];

    protected $attributes = [
        'passengers_count' => 2,
        'status' => self::STATUS_NEW,
    ];

    protected $casts = [
        'passengers_count' => 'integer',
    ];

    public function travelPackage(): BelongsTo
    {
        return $this->belongsTo(TravelPackage::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }
}
