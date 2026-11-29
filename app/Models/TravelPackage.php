<?php

namespace App\Models;

use App\Services\ExchangeRateService;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class TravelPackage extends Model
{
    use HasFactory, BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'created_by_user_id',
        'title',
        'destination',
        'image_path',
        'start_date',
        'end_date',
        'nights',
        'price',
        'currency',
        'language',
        'price_note',
        'supplier_name',
        'supplier_cost',
        'description',
        'includes',
        'hotels',
        'flights',
        'public_token',
        'is_active',
        'views_count',
    ];

    protected $attributes = [
        'price' => 0,
        'supplier_cost' => 0,
        'is_active' => true,
        'views_count' => 0,
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'nights' => 'integer',
        'price' => 'decimal:2',
        'supplier_cost' => 'decimal:2',
        'includes' => 'array',
        'hotels' => 'array',
        'flights' => 'array',
        'is_active' => 'boolean',
        'views_count' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (TravelPackage $package): void {
            if (! $package->created_by_user_id && Auth::check()) {
                $package->created_by_user_id = Auth::id();
            }
            if (empty($package->public_token)) {
                $package->public_token = Str::random(24);
            }
            if (empty($package->currency)) {
                $package->currency = $package->tenant?->currency ?: 'ILS';
            }
            if (empty($package->language)) {
                $lang = app()->getLocale();
                $package->language = in_array($lang, ['he', 'ar', 'en'], true)
                    ? $lang
                    : ($package->tenant?->language ?: 'he');
            }
            if ($package->nights === null && $package->start_date && $package->end_date) {
                $diff = (int) $package->start_date->diffInDays($package->end_date, false);
                if ($diff > 0) {
                    $package->nights = $diff;
                }
            }
        });
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function leads(): HasMany
    {
        return $this->hasMany(PackageLead::class)->orderByDesc('id');
    }

    public function trips(): HasMany
    {
        return $this->hasMany(Trip::class);
    }

    public function getOrCreatePublicToken(): string
    {
        if (empty($this->public_token)) {
            $this->forceFill(['public_token' => Str::random(24)])->save();
        }

        return (string) $this->public_token;
    }

    public function getPublicUrl(): string
    {
        return route('package.public.show', ['token' => $this->getOrCreatePublicToken()]);
    }

    public function getImageUrl(): ?string
    {
        if (blank($this->image_path)) {
            return null;
        }

        if (str_starts_with($this->image_path, 'http://') || str_starts_with($this->image_path, 'https://')) {
            return $this->image_path;
        }

        return route('package.public.image', ['token' => $this->getOrCreatePublicToken()]);
    }

    public function getResolvedCurrencyAttribute(): string
    {
        $code = strtoupper((string) ($this->currency ?: ($this->tenant?->currency ?: 'ILS')));

        return ExchangeRateService::isSupported($code) ? $code : 'ILS';
    }

    public function getCurrencySymbolAttribute(): string
    {
        return ExchangeRateService::getSymbol($this->resolved_currency);
    }

    public function getFormattedPriceAttribute(): string
    {
        return $this->currency_symbol . number_format((float) $this->price, 0);
    }

    public function getComputedNightsAttribute(): ?int
    {
        if ($this->nights !== null && $this->nights > 0) {
            return (int) $this->nights;
        }

        if ($this->start_date && $this->end_date) {
            $diff = (int) $this->start_date->diffInDays($this->end_date, false);

            return $diff > 0 ? $diff : null;
        }

        return null;
    }

    /**
     * Build a structured Trip form payload so selecting this package in CreateTrip
     * automatically populates title, destination, dates, currency, price, supplier,
     * hotels/apartments, flights/airports, and summary.
     *
     * @return array<string, mixed>
     */
    public function toTripFormPayload(): array
    {
        $summaryParts = [];
        if (filled($this->description)) {
            $summaryParts[] = trim((string) $this->description);
        }
        $includes = array_values(array_filter(is_array($this->includes) ? $this->includes : []));
        if (count($includes) > 0) {
            $summaryParts[] = __('ui.package_includes_label') . ': ' . implode(' • ', $includes);
        }

        return [
            'travel_package_id' => $this->id,
            'title' => (string) $this->title,
            'destination' => $this->destination ?: null,
            'start_date' => $this->start_date?->toDateString(),
            'end_date' => $this->end_date?->toDateString(),
            'currency' => $this->resolved_currency,
            'initial_payment_currency' => $this->resolved_currency,
            'total_amount' => (float) $this->price,
            'supplier_name' => $this->supplier_name ?: null,
            'supplier_cost' => (float) ($this->supplier_cost ?? 0),
            'hotels' => is_array($this->hotels) ? array_values($this->hotels) : [],
            'flights' => is_array($this->flights) ? array_values($this->flights) : [],
            'trip_summary' => implode("\n\n", $summaryParts) ?: null,
        ];
    }
}
