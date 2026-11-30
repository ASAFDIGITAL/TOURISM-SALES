<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use App\Traits\BelongsToTenant;

class Trip extends Model
{
    use HasFactory, BelongsToTenant;

    public const STATUS_QUOTE = 'quote';
    public const STATUS_DRAFT = 'draft';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'tenant_id',
        'created_by_user_id',
        'customer_id',
        'travel_package_id',
        'title',
        'destination',
        'start_date',
        'end_date',
        'total_amount',
        'currency',
        'supplier_name',
        'supplier_cost',
        'status',
        'public_token',
        'quote_approved_at',
        'quote_approved_by_name',
        'portal_views_count',
        'portal_last_viewed_at',
        'notes',
        'hotels',
        'flights',
        'passengers',
        'trip_summary',
    ];

    protected $attributes = [
        'supplier_cost' => 0,
        'portal_views_count' => 0,
    ];

    protected static function booted(): void
    {
        static::creating(function (Trip $trip): void {
            if (! $trip->created_by_user_id && Auth::check()) {
                $trip->created_by_user_id = Auth::id();
            }
            if (empty($trip->public_token)) {
                $trip->public_token = self::generateShortToken();
            }
        });
    }

    public static function generateShortToken(int $length = 8): string
    {
        $alphabet = 'abcdefghjkmnpqrstuvwxyz23456789';
        $max = strlen($alphabet) - 1;

        do {
            $token = '';
            for ($i = 0; $i < $length; $i++) {
                $token .= $alphabet[random_int(0, $max)];
            }
        } while (static::withoutGlobalScopes()->where('public_token', $token)->exists());

        return $token;
    }

    public function getOrCreatePublicToken(): string
    {
        if (empty($this->public_token)) {
            $this->forceFill(['public_token' => self::generateShortToken()])->save();
        }

        return (string) $this->public_token;
    }

    public function getPortalUrl(): string
    {
        return route('trip.portal.show', ['token' => $this->getOrCreatePublicToken()]);
    }

    public function isQuote(): bool
    {
        return $this->status === self::STATUS_QUOTE;
    }

    public function getNetProfitAttribute(): float
    {
        return round((float) $this->total_amount - (float) $this->supplier_cost, 2);
    }

    public function getProfitMarginAttribute(): float
    {
        $total = (float) $this->total_amount;
        if ($total <= 0) {
            return 0.0;
        }

        return round(($this->net_profit / $total) * 100, 1);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'supplier_cost' => 'decimal:2',
        'quote_approved_at' => 'datetime',
        'portal_last_viewed_at' => 'datetime',
        'portal_views_count' => 'integer',
        'hotels' => 'array',
        'flights' => 'array',
        'passengers' => 'array',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function travelPackage()
    {
        return $this->belongsTo(TravelPackage::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function attachments()
    {
        return $this->hasMany(Attachment::class);
    }

    public function reminders()
    {
        return $this->hasMany(Reminder::class);
    }

    public static function currencyOptions(?string $locale = null): array
    {
        $tenant = auth()->check() ? auth()->user()?->getActiveTenant() : null;
        if ($tenant) {
            return $tenant->getCurrencyOptions($locale);
        }

        $options = [];
        foreach (\App\Services\ExchangeRateService::DEFAULT_ENABLED_CURRENCIES as $code) {
            $options[$code] = \App\Services\ExchangeRateService::getLocalizedLabel($code, $locale);
        }

        return $options;
    }

    public static function symbolForCurrency(?string $currency): string
    {
        return \App\Services\ExchangeRateService::getSymbol($currency);
    }

    public function getResolvedCurrencyAttribute(): string
    {
        $code = strtoupper((string) ($this->currency ?: ($this->tenant?->currency ?: 'ILS')));

        return \App\Services\ExchangeRateService::isSupported($code) ? $code : 'ILS';
    }

    public function getCurrencySymbolAttribute(): string
    {
        return self::symbolForCurrency($this->resolved_currency);
    }

    /**
     * Total amount paid toward this trip, automatically converted into the trip's own currency
     * whenever payments were recorded in different currencies (e.g., ILS + USD + EUR).
     */
    public function getPaidAmountAttribute(): float
    {
        $payments = $this->relationLoaded('payments')
            ? $this->payments
            : $this->payments()->get();

        if ($payments->isEmpty()) {
            return 0.0;
        }

        $tripCurrency = $this->resolved_currency;
        $fx = app(\App\Services\ExchangeRateService::class);
        $total = 0.0;

        foreach ($payments as $payment) {
            $payCurrency = $payment->currency
                ? strtoupper((string) $payment->currency)
                : $tripCurrency;

            $total += $fx->convert((float) $payment->amount, $payCurrency, $tripCurrency);
        }

        return round($total, 2);
    }

    public function getBalanceAttribute(): float
    {
        return round((float) $this->total_amount - $this->paid_amount, 2);
    }

    /**
     * Resolve trip IDs matching a payment state ('unpaid', 'partial', 'paid') using
     * live FX-converted balances so mixed-currency payments are classified accurately.
     *
     * @return array<int>
     */
    public static function matchingPaymentStateIds(\Illuminate\Database\Eloquent\Builder $baseQuery, string $state): array
    {
        $trips = (clone $baseQuery)
            ->select(['trips.id', 'trips.tenant_id', 'trips.total_amount', 'trips.currency', 'trips.status'])
            ->with(['payments:id,trip_id,amount,currency', 'tenant:id,currency'])
            ->get();

        $ids = [];

        foreach ($trips as $trip) {
            $total = (float) $trip->total_amount;
            $paid = $trip->paid_amount;
            $balance = $trip->balance;

            $matches = match ($state) {
                'unpaid' => $trip->status !== self::STATUS_CANCELLED && $total > 0 && $balance > 0.009,
                'partial' => $trip->status !== self::STATUS_CANCELLED && $paid > 0.009 && $balance > 0.009,
                'paid' => $total > 0 && $balance <= 0.009,
                default => true,
            };

            if ($matches) {
                $ids[] = (int) $trip->id;
            }
        }

        return $ids;
    }
}
