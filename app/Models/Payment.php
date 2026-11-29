<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use HasFactory, BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'trip_id',
        'receipt_id',
        'amount',
        'currency',
        'method',
        'paid_at',
        'cheque_number',
        'meta_data',
    ];

    protected $casts = [
        'paid_at' => 'date',
        'meta_data' => 'array',
    ];

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    public function receipt(): BelongsTo
    {
        return $this->belongsTo(Receipt::class);
    }

    public function getResolvedCurrencyAttribute(): string
    {
        $code = strtoupper((string) ($this->currency ?: ($this->trip?->resolved_currency ?: ($this->tenant?->currency ?: 'ILS'))));

        return \App\Services\ExchangeRateService::isSupported($code) ? $code : 'ILS';
    }

    public function getCurrencySymbolAttribute(): string
    {
        return Trip::symbolForCurrency($this->resolved_currency);
    }
}
