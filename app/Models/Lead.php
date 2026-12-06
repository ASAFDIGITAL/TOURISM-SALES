<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Lead extends Model
{
    use HasFactory;

    public const STATUS_NEW = 'new';
    public const STATUS_CONTACTED = 'contacted';
    public const STATUS_QUALIFIED = 'qualified';
    public const STATUS_PROPOSAL_SENT = 'proposal_sent';
    public const STATUS_WON = 'won';
    public const STATUS_LOST = 'lost';

    public const SOURCE_FACEBOOK = 'facebook';
    public const SOURCE_INSTAGRAM = 'instagram';
    public const SOURCE_TIKTOK = 'tiktok';
    public const SOURCE_GOOGLE = 'google';
    public const SOURCE_WEBSITE = 'website';
    public const SOURCE_WHATSAPP = 'whatsapp';
    public const SOURCE_REFERRAL = 'referral';
    public const SOURCE_PHONE = 'phone';
    public const SOURCE_WEBHOOK = 'webhook';
    public const SOURCE_MANUAL = 'manual';
    public const SOURCE_OTHER = 'other';

    protected $fillable = [
        'tenant_id',
        'assigned_user_id',
        'name',
        'agency_name',
        'city',
        'phone',
        'email',
        'status',
        'source',
        'source_detail',
        'destination',
        'budget',
        'passengers_count',
        'follow_up_at',
        'notes',
        'raw_payload',
        'converted_customer_id',
        'converted_tenant_id',
        'converted_at',
    ];

    protected $casts = [
        'budget' => 'decimal:2',
        'passengers_count' => 'integer',
        'follow_up_at' => 'datetime',
        'raw_payload' => 'array',
        'converted_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $lead): void {
            if (is_string($lead->phone) && $lead->phone !== '') {
                $lead->phone = self::sanitizePhone($lead->phone);
            }
        });
    }

    public static function sanitizePhone(string $phone): string
    {
        // Strip invisible Unicode direction/format marks (e.g. copied from WhatsApp)
        $clean = preg_replace('/\p{Cf}+/u', '', $phone) ?? $phone;
        // Replace non-breaking spaces with regular spaces
        $clean = str_replace("\xC2\xA0", ' ', $clean);
        // Convert Arabic-Indic and Persian digits to Western 0-9
        $clean = strtr($clean, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ]);

        return trim(preg_replace('/\s+/', ' ', $clean) ?? $clean);
    }

    /**
     * Apply smart phone number search ignoring dashes, spaces, +, parentheses, WhatsApp BiDi marks,
     * Arabic digits, and 972/0 Israeli prefix differences (works on both MySQL and SQLite).
     */
    public static function applySmartPhoneSearch(\Illuminate\Database\Eloquent\Builder $query, string $search, string $column = 'phone'): \Illuminate\Database\Eloquent\Builder
    {
        $clean = self::sanitizePhone($search);
        $digits = preg_replace('/\D+/', '', $clean) ?? '';

        return $query->where(function (\Illuminate\Database\Eloquent\Builder $q) use ($column, $clean, $digits): void {
            $q->where($column, 'like', "%{$clean}%");

            if (strlen($digits) >= 3) {
                $candidates = [$digits];
                if (str_starts_with($digits, '972') && strlen($digits) > 4) {
                    $without972 = substr($digits, 3);
                    $candidates[] = '0' . $without972;
                    $candidates[] = $without972;
                } elseif (str_starts_with($digits, '0') && strlen($digits) > 2) {
                    $without0 = substr($digits, 1);
                    $candidates[] = $without0;
                    $candidates[] = '972' . $without0;
                }

                $expr = "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(COALESCE({$column}, ''), '-', ''), ' ', ''), '+', ''), '(', ''), ')', '')";
                foreach (array_unique($candidates) as $cand) {
                    $q->orWhereRaw("{$expr} LIKE ?", ["%{$cand}%"]);
                }
            }
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function convertedCustomer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'converted_customer_id');
    }

    public function convertedTenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'converted_tenant_id');
    }

    public function isConverted(): bool
    {
        return $this->converted_at !== null
            || $this->converted_customer_id !== null
            || $this->converted_tenant_id !== null;
    }

    /**
     * @return array<string, string>
     */
    public static function statusOptions(): array
    {
        return [
            self::STATUS_NEW => __('ui.crm_lead_status_new'),
            self::STATUS_CONTACTED => __('ui.crm_lead_status_contacted'),
            self::STATUS_QUALIFIED => __('ui.crm_lead_status_qualified'),
            self::STATUS_PROPOSAL_SENT => __('ui.crm_lead_status_proposal_sent'),
            self::STATUS_WON => __('ui.crm_lead_status_won'),
            self::STATUS_LOST => __('ui.crm_lead_status_lost'),
        ];
    }

    public static function statusColor(?string $status): string
    {
        return match ($status) {
            self::STATUS_NEW => 'info',
            self::STATUS_CONTACTED => 'warning',
            self::STATUS_QUALIFIED => 'primary',
            self::STATUS_PROPOSAL_SENT => 'gray',
            self::STATUS_WON => 'success',
            self::STATUS_LOST => 'danger',
            default => 'gray',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function sourceOptions(): array
    {
        return [
            self::SOURCE_FACEBOOK => __('ui.crm_lead_source_facebook'),
            self::SOURCE_INSTAGRAM => __('ui.crm_lead_source_instagram'),
            self::SOURCE_TIKTOK => __('ui.crm_lead_source_tiktok'),
            self::SOURCE_GOOGLE => __('ui.crm_lead_source_google'),
            self::SOURCE_WEBSITE => __('ui.crm_lead_source_website'),
            self::SOURCE_WHATSAPP => __('ui.crm_lead_source_whatsapp'),
            self::SOURCE_REFERRAL => __('ui.crm_lead_source_referral'),
            self::SOURCE_PHONE => __('ui.crm_lead_source_phone'),
            self::SOURCE_WEBHOOK => __('ui.crm_lead_source_webhook'),
            self::SOURCE_MANUAL => __('ui.crm_lead_source_manual'),
            self::SOURCE_OTHER => __('ui.crm_lead_source_other'),
        ];
    }

    public static function sourceColor(?string $source): string
    {
        return match ($source) {
            self::SOURCE_FACEBOOK => 'info',
            self::SOURCE_INSTAGRAM => 'danger',
            self::SOURCE_TIKTOK => 'gray',
            self::SOURCE_GOOGLE => 'warning',
            self::SOURCE_WHATSAPP => 'success',
            self::SOURCE_WEBSITE => 'primary',
            self::SOURCE_REFERRAL => 'success',
            self::SOURCE_WEBHOOK => 'info',
            default => 'gray',
        };
    }

    public static function normalizeSource(?string $raw): string
    {
        $clean = strtolower(trim((string) $raw));
        if ($clean === '') {
            return self::SOURCE_WEBHOOK;
        }

        if (array_key_exists($clean, self::sourceOptions())) {
            return $clean;
        }

        return match (true) {
            str_contains($clean, 'fb') || str_contains($clean, 'face') || str_contains($clean, 'meta') || str_contains($clean, 'פייסבוק') || str_contains($clean, 'فيسبوك') => self::SOURCE_FACEBOOK,
            str_contains($clean, 'ig') || str_contains($clean, 'insta') || str_contains($clean, 'אינסט') || str_contains($clean, 'انست') => self::SOURCE_INSTAGRAM,
            str_contains($clean, 'tik') || str_contains($clean, 'טיקטוק') || str_contains($clean, 'تيك') => self::SOURCE_TIKTOK,
            str_contains($clean, 'goog') || str_contains($clean, 'gads') || str_contains($clean, 'adwords') || str_contains($clean, 'גוגל') || str_contains($clean, 'جوجل') => self::SOURCE_GOOGLE,
            str_contains($clean, 'wa') || str_contains($clean, 'whats') || str_contains($clean, 'וואטס') || str_contains($clean, 'واتس') => self::SOURCE_WHATSAPP,
            str_contains($clean, 'web') || str_contains($clean, 'site') || str_contains($clean, 'land') || str_contains($clean, 'elem') || str_contains($clean, 'אתר') || str_contains($clean, 'موقع') => self::SOURCE_WEBSITE,
            str_contains($clean, 'ref') || str_contains($clean, 'friend') || str_contains($clean, 'המלצ') || str_contains($clean, 'توصي') => self::SOURCE_REFERRAL,
            str_contains($clean, 'phone') || str_contains($clean, 'call') || str_contains($clean, 'טלפון') || str_contains($clean, 'هاتف') => self::SOURCE_PHONE,
            default => self::SOURCE_WEBHOOK,
        };
    }

    public static function getOrCreateAdminWebhookToken(): string
    {
        $token = trim((string) SystemSetting::getValue('admin_leads_webhook_token', ''));
        if ($token === '') {
            $token = 'adm_' . Str::random(36);
            SystemSetting::setValue('admin_leads_webhook_token', $token);
        }

        return $token;
    }

    public static function rotateAdminWebhookToken(): string
    {
        $token = 'adm_' . Str::random(36);
        SystemSetting::setValue('admin_leads_webhook_token', $token);

        return $token;
    }
}
