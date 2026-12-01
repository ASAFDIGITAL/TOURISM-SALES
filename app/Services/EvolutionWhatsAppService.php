<?php

namespace App\Services;

use App\Models\SystemSetting;
use App\Models\Tenant;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class EvolutionWhatsAppService
{
    public function isConfigured(): bool
    {
        return filled(config('services.evolution.url')) && filled(config('services.evolution.api_key'));
    }

    public function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        } elseif (str_starts_with($digits, '0') && strlen($digits) >= 9 && strlen($digits) <= 10) {
            $digits = '972' . substr($digits, 1);
        }

        return $digits;
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl((string) config('services.evolution.url'))
            ->timeout((int) config('services.evolution.timeout', 20))
            ->connectTimeout(6)
            ->withHeaders([
                'apikey' => (string) config('services.evolution.api_key'),
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ]);
    }

    /**
     * Create (if missing) or reconnect an Evolution API instance and return a QR code data URI.
     *
     * @return array{success: bool, state: string, qr_base64: ?string, phone: ?string, error: ?string}
     */
    public function connectInstance(Tenant $tenant): array
    {
        if (! $this->isConfigured()) {
            return [
                'success' => false,
                'state' => 'disconnected',
                'qr_base64' => null,
                'phone' => null,
                'error' => 'WhatsApp gateway is not configured.',
            ];
        }

        $instanceName = $tenant->getOrCreateWhatsAppInstanceName();

        try {
            // Check if instance already exists & is connected
            $stateCheck = $this->client()->get("/instance/connectionState/{$instanceName}");

            if ($stateCheck->successful()) {
                $state = (string) ($stateCheck->json('instance.state') ?? 'close');
                if ($state === 'open') {
                    $phone = $this->fetchOwnerPhone($instanceName);
                    $tenant->forceFill([
                        'whatsapp_status' => 'connected',
                        'whatsapp_phone' => $phone ?: $tenant->whatsapp_phone,
                        'whatsapp_connected_at' => $tenant->whatsapp_connected_at ?? now(),
                    ])->save();

                    return [
                        'success' => true,
                        'state' => 'open',
                        'qr_base64' => null,
                        'phone' => $tenant->whatsapp_phone,
                        'error' => null,
                    ];
                }

                // Exists but not open -> fetch fresh QR
                $connectRes = $this->client()->get("/instance/connect/{$instanceName}");
                if ($connectRes->successful()) {
                    $qr = $this->extractQrBase64($connectRes->json());
                    $tenant->forceFill(['whatsapp_status' => 'connecting'])->save();

                    return [
                        'success' => true,
                        'state' => 'connecting',
                        'qr_base64' => $qr,
                        'phone' => null,
                        'error' => null,
                    ];
                }
            }

            // Instance does not exist -> create it with QR enabled
            $createRes = $this->client()->post('/instance/create', [
                'instanceName' => $instanceName,
                'integration' => 'WHATSAPP-BAILEYS',
                'qrcode' => true,
            ]);

            if (! $createRes->successful()) {
                $msg = $this->extractErrorMessage($createRes);
                Log::warning('EvolutionWhatsAppService: createInstance failed', [
                    'tenant_id' => $tenant->id,
                    'status' => $createRes->status(),
                    'body' => $msg,
                ]);

                return [
                    'success' => false,
                    'state' => 'disconnected',
                    'qr_base64' => null,
                    'phone' => null,
                    'error' => $msg,
                ];
            }

            $qr = $this->extractQrBase64($createRes->json());
            if (! $qr) {
                $connectRes = $this->client()->get("/instance/connect/{$instanceName}");
                if ($connectRes->successful()) {
                    $qr = $this->extractQrBase64($connectRes->json());
                }
            }

            $tenant->forceFill(['whatsapp_status' => 'connecting'])->save();

            return [
                'success' => true,
                'state' => 'connecting',
                'qr_base64' => $qr,
                'phone' => null,
                'error' => null,
            ];
        } catch (\Throwable $e) {
            Log::error('EvolutionWhatsAppService: connectInstance exception', [
                'tenant_id' => $tenant->id,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'state' => 'disconnected',
                'qr_base64' => null,
                'phone' => null,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Poll Evolution API for current connection state and sync it onto the Tenant model.
     *
     * @return array{success: bool, state: string, phone: ?string, error: ?string}
     */
    public function refreshStatus(Tenant $tenant): array
    {
        if (! $this->isConfigured() || empty($tenant->whatsapp_instance_name)) {
            return [
                'success' => false,
                'state' => 'disconnected',
                'phone' => null,
                'error' => null,
            ];
        }

        $instanceName = (string) $tenant->whatsapp_instance_name;
        self::clearHealthCache($tenant->id);

        try {
            $res = $this->client()->get("/instance/connectionState/{$instanceName}");

            if (! $res->successful()) {
                if ($res->status() === 404) {
                    $tenant->forceFill([
                        'whatsapp_status' => 'disconnected',
                        'whatsapp_phone' => null,
                        'whatsapp_connected_at' => null,
                    ])->save();
                }

                return [
                    'success' => false,
                    'state' => 'disconnected',
                    'phone' => null,
                    'error' => null,
                ];
            }

            $state = (string) ($res->json('instance.state') ?? 'close');
            if ($state === 'open') {
                $phone = $this->fetchOwnerPhone($instanceName) ?: $tenant->whatsapp_phone;
                $tenant->forceFill([
                    'whatsapp_status' => 'connected',
                    'whatsapp_phone' => $phone,
                    'whatsapp_connected_at' => $tenant->whatsapp_connected_at ?? now(),
                ])->save();

                return [
                    'success' => true,
                    'state' => 'open',
                    'phone' => $phone,
                    'error' => null,
                ];
            }

            $mapped = $state === 'connecting' ? 'connecting' : 'disconnected';
            $tenant->forceFill([
                'whatsapp_status' => $mapped,
                'whatsapp_phone' => $mapped === 'disconnected' ? null : $tenant->whatsapp_phone,
                'whatsapp_connected_at' => $mapped === 'disconnected' ? null : $tenant->whatsapp_connected_at,
            ])->save();

            return [
                'success' => true,
                'state' => $mapped,
                'phone' => $tenant->whatsapp_phone,
                'error' => null,
            ];
        } catch (\Throwable $e) {
            Log::warning('EvolutionWhatsAppService: refreshStatus exception', [
                'tenant_id' => $tenant->id,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'state' => (string) ($tenant->whatsapp_status ?: 'disconnected'),
                'phone' => $tenant->whatsapp_phone,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Lightweight background health check (short 4s timeout, cached 3 min when healthy)
     * that verifies whether an agency's previously linked WhatsApp number is still live.
     *
     * @return array{checked: bool, status: string, was_linked: bool, phone: ?string, disconnected_alert: bool}
     */
    public function backgroundHealthCheck(Tenant $tenant, bool $force = false): array
    {
        if (! $tenant->hasWhatsAppAutomationEnabled() || ! $this->isConfigured()) {
            return [
                'checked' => false,
                'status' => 'disabled',
                'was_linked' => false,
                'phone' => null,
                'disconnected_alert' => false,
            ];
        }

        if (blank($tenant->whatsapp_instance_name)) {
            return [
                'checked' => false,
                'status' => 'never_connected',
                'was_linked' => false,
                'phone' => null,
                'disconnected_alert' => false,
            ];
        }

        $cacheKey = self::healthCacheKey($tenant->id);
        if (! $force) {
            $cached = \Illuminate\Support\Facades\Cache::get($cacheKey);
            if (is_array($cached)) {
                return $cached;
            }
        }

        $instanceName = (string) $tenant->whatsapp_instance_name;

        try {
            $res = Http::baseUrl((string) config('services.evolution.url'))
                ->timeout(4)
                ->connectTimeout(2.5)
                ->withHeaders([
                    'apikey' => (string) config('services.evolution.api_key'),
                    'Accept' => 'application/json',
                ])
                ->get("/instance/connectionState/{$instanceName}");

            if ($res->successful()) {
                $state = (string) ($res->json('instance.state') ?? 'close');
                if ($state === 'open') {
                    $phone = $tenant->whatsapp_phone ?: $this->fetchOwnerPhone($instanceName);
                    if ($tenant->whatsapp_status !== 'connected' || ($phone && $tenant->whatsapp_phone !== $phone)) {
                        $tenant->forceFill([
                            'whatsapp_status' => 'connected',
                            'whatsapp_phone' => $phone ?: $tenant->whatsapp_phone,
                            'whatsapp_connected_at' => $tenant->whatsapp_connected_at ?? now(),
                        ])->saveQuietly();
                    }

                    $result = [
                        'checked' => true,
                        'status' => 'connected',
                        'was_linked' => true,
                        'phone' => $tenant->whatsapp_phone,
                        'disconnected_alert' => false,
                    ];
                    \Illuminate\Support\Facades\Cache::put($cacheKey, $result, now()->addMinutes(3));

                    return $result;
                }

                $mapped = $state === 'connecting' ? 'connecting' : 'disconnected';
                $tenant->forceFill([
                    'whatsapp_status' => $mapped,
                ])->saveQuietly();

                $result = [
                    'checked' => true,
                    'status' => $mapped,
                    'was_linked' => true,
                    'phone' => $tenant->whatsapp_phone,
                    'disconnected_alert' => true,
                ];
                \Illuminate\Support\Facades\Cache::put($cacheKey, $result, now()->addSeconds(45));

                return $result;
            }

            if ($res->status() === 404) {
                $tenant->forceFill([
                    'whatsapp_status' => 'disconnected',
                ])->saveQuietly();

                $result = [
                    'checked' => true,
                    'status' => 'disconnected',
                    'was_linked' => true,
                    'phone' => $tenant->whatsapp_phone,
                    'disconnected_alert' => true,
                ];
                \Illuminate\Support\Facades\Cache::put($cacheKey, $result, now()->addSeconds(45));

                return $result;
            }
        } catch (\Throwable $e) {
            Log::debug('EvolutionWhatsAppService: backgroundHealthCheck skipped on transient error', [
                'tenant_id' => $tenant->id,
                'error' => $e->getMessage(),
            ]);
        }

        return [
            'checked' => false,
            'status' => (string) ($tenant->whatsapp_status ?: 'disconnected'),
            'was_linked' => true,
            'phone' => $tenant->whatsapp_phone,
            'disconnected_alert' => $tenant->whatsapp_status !== 'connected',
        ];
    }

    public static function healthCacheKey(int $tenantId): string
    {
        return 'wa_bg_health_' . $tenantId;
    }

    public static function clearHealthCache(int $tenantId): void
    {
        \Illuminate\Support\Facades\Cache::forget(self::healthCacheKey($tenantId));
    }

    /**
     * Disconnect/logout the agency's WhatsApp session.
     *
     * @return array{success: bool, error: ?string}
     */
    public function disconnectInstance(Tenant $tenant): array
    {
        if (! $this->isConfigured() || empty($tenant->whatsapp_instance_name)) {
            $tenant->forceFill([
                'whatsapp_status' => 'disconnected',
                'whatsapp_phone' => null,
                'whatsapp_connected_at' => null,
            ])->save();

            return ['success' => true, 'error' => null];
        }

        $instanceName = (string) $tenant->whatsapp_instance_name;
        self::clearHealthCache($tenant->id);

        try {
            $this->client()->delete("/instance/logout/{$instanceName}");
        } catch (\Throwable $e) {
            Log::warning('EvolutionWhatsAppService: logout exception', [
                'tenant_id' => $tenant->id,
                'error' => $e->getMessage(),
            ]);
        }

        $tenant->forceFill([
            'whatsapp_status' => 'disconnected',
            'whatsapp_phone' => null,
            'whatsapp_connected_at' => null,
        ])->save();

        return ['success' => true, 'error' => null];
    }

    /**
     * Send a plain text WhatsApp message through the agency's connected instance.
     *
     * @return array{success: bool, error: ?string}
     */
    public function sendText(Tenant $tenant, string $phone, string $text): array
    {
        if (! $this->isConfigured()) {
            return ['success' => false, 'error' => 'WhatsApp gateway is not configured.'];
        }

        if (! $tenant->isWhatsAppConnected()) {
            return ['success' => false, 'error' => 'WhatsApp is not connected for this agency.'];
        }

        $normalized = $this->normalizePhone($phone);
        if (strlen($normalized) < 8) {
            return ['success' => false, 'error' => 'Invalid recipient phone number.'];
        }

        try {
            $res = $this->client()->post("/message/sendText/{$tenant->whatsapp_instance_name}", [
                'number' => $normalized,
                'text' => mb_scrub($text, 'UTF-8'),
            ]);

            if ($res->successful()) {
                return ['success' => true, 'error' => null];
            }

            $err = $this->extractErrorMessage($res);
            Log::warning('EvolutionWhatsAppService: sendText failed', [
                'tenant_id' => $tenant->id,
                'phone' => $normalized,
                'status' => $res->status(),
                'error' => $err,
            ]);

            return ['success' => false, 'error' => $err];
        } catch (\Throwable $e) {
            Log::error('EvolutionWhatsAppService: sendText exception', [
                'tenant_id' => $tenant->id,
                'phone' => $normalized,
                'error' => $e->getMessage(),
            ]);

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Send an image with optional caption via raw base64 (works both locally and in production).
     *
     * @return array{success: bool, error: ?string}
     */
    public function sendImage(Tenant $tenant, string $phone, string $absoluteFilePath, string $caption = ''): array
    {
        if (! is_file($absoluteFilePath) || ! is_readable($absoluteFilePath)) {
            return $this->sendText($tenant, $phone, $caption);
        }

        $ext = strtolower(pathinfo($absoluteFilePath, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'png' => 'image/png',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            default => 'image/jpeg',
        };

        $binary = file_get_contents($absoluteFilePath);
        if ($binary === false) {
            return $this->sendText($tenant, $phone, $caption);
        }

        $fileName = basename($absoluteFilePath);

        // Optimize large images (> 800KB) to crisp JPEG so WhatsApp delivery is fast and never hits proxy limits
        if (strlen($binary) > 800 * 1024 && function_exists('imagecreatefromstring')) {
            $optimized = $this->compressImageToJpeg($binary);
            if ($optimized !== null) {
                $binary = $optimized;
                $mime = 'image/jpeg';
                $fileName = pathinfo($fileName, PATHINFO_FILENAME) . '.jpg';
            }
        }

        return $this->sendMedia(
            tenant: $tenant,
            phone: $phone,
            mediaType: 'image',
            mimeType: $mime,
            binaryContent: $binary,
            fileName: $fileName,
            caption: $caption,
        );
    }

    /**
     * Send a PDF/document attachment with optional caption.
     *
     * @return array{success: bool, error: ?string}
     */
    public function sendDocument(
        Tenant $tenant,
        string $phone,
        string $binaryContent,
        string $fileName,
        string $caption = '',
        string $mimeType = 'application/pdf',
    ): array {
        return $this->sendMedia(
            tenant: $tenant,
            phone: $phone,
            mediaType: 'document',
            mimeType: $mimeType,
            binaryContent: $binaryContent,
            fileName: $fileName,
            caption: $caption,
        );
    }

    /**
     * @return array{success: bool, error: ?string}
     */
    private function sendMedia(
        Tenant $tenant,
        string $phone,
        string $mediaType,
        string $mimeType,
        string $binaryContent,
        string $fileName,
        string $caption = '',
    ): array {
        if (! $this->isConfigured()) {
            return ['success' => false, 'error' => 'WhatsApp gateway is not configured.'];
        }

        if (! $tenant->isWhatsAppConnected()) {
            return ['success' => false, 'error' => 'WhatsApp is not connected for this agency.'];
        }

        $normalized = $this->normalizePhone($phone);
        if (strlen($normalized) < 8) {
            return ['success' => false, 'error' => 'Invalid recipient phone number.'];
        }

        try {
            $res = $this->client()->post("/message/sendMedia/{$tenant->whatsapp_instance_name}", [
                'number' => $normalized,
                'mediatype' => $mediaType,
                'mimetype' => $mimeType,
                'caption' => mb_scrub($caption, 'UTF-8'),
                'media' => base64_encode($binaryContent),
                'fileName' => $fileName,
            ]);

            if ($res->successful()) {
                return ['success' => true, 'error' => null];
            }

            $err = $this->extractErrorMessage($res);
            Log::warning('EvolutionWhatsAppService: sendMedia failed', [
                'tenant_id' => $tenant->id,
                'phone' => $normalized,
                'mediaType' => $mediaType,
                'status' => $res->status(),
                'error' => $err,
            ]);

            return ['success' => false, 'error' => $err];
        } catch (\Throwable $e) {
            Log::error('EvolutionWhatsAppService: sendMedia exception', [
                'tenant_id' => $tenant->id,
                'phone' => $normalized,
                'error' => $e->getMessage(),
            ]);

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    private function fetchOwnerPhone(string $instanceName): ?string
    {
        try {
            $res = $this->client()->get('/instance/fetchInstances', [
                'instanceName' => $instanceName,
            ]);

            if (! $res->successful()) {
                return null;
            }

            $json = $res->json();
            $first = is_array($json) && array_is_list($json) ? ($json[0] ?? []) : (is_array($json) ? $json : []);
            $jid = (string) ($first['ownerJid'] ?? $first['instance']['owner'] ?? '');
            if ($jid === '') {
                return null;
            }

            $digits = preg_replace('/\D+/', '', explode('@', $jid)[0] ?? '') ?? '';

            return $digits !== '' ? '+' . $digits : null;
        } catch (\Throwable) {
            return null;
        }
    }

    private function extractQrBase64(mixed $payload): ?string
    {
        if (! is_array($payload)) {
            return null;
        }

        $raw = $payload['qrcode']['base64']
            ?? $payload['base64']
            ?? null;

        if (! is_string($raw) || trim($raw) === '') {
            return null;
        }

        $raw = trim($raw);
        if (! str_starts_with($raw, 'data:image/')) {
            return 'data:image/png;base64,' . $raw;
        }

        return $raw;
    }

    public function isAdminConnected(): bool
    {
        return $this->isConfigured()
            && SystemSetting::getValue('admin_whatsapp_status') === 'connected';
    }

    public function getAdminInstanceName(): string
    {
        return SystemSetting::getValue('admin_whatsapp_instance', 'admin_master') ?: 'admin_master';
    }

    /**
     * @return array{success: bool, state: string, qr_base64: ?string, phone: ?string, error: ?string}
     */
    public function connectAdminInstance(): array
    {
        if (! $this->isConfigured()) {
            return ['success' => false, 'state' => 'disconnected', 'qr_base64' => null, 'phone' => null, 'error' => 'WhatsApp gateway is not configured.'];
        }

        $instanceName = $this->getAdminInstanceName();
        SystemSetting::setValue('admin_whatsapp_instance', $instanceName);

        try {
            $stateCheck = $this->client()->get("/instance/connectionState/{$instanceName}");

            if ($stateCheck->successful()) {
                $state = (string) ($stateCheck->json('instance.state') ?? 'close');
                if ($state === 'open') {
                    $phone = $this->fetchOwnerPhone($instanceName) ?: SystemSetting::getValue('admin_whatsapp_phone');
                    SystemSetting::setValue('admin_whatsapp_status', 'connected');
                    SystemSetting::setValue('admin_whatsapp_phone', $phone);
                    if (! SystemSetting::getValue('admin_whatsapp_connected_at')) {
                        SystemSetting::setValue('admin_whatsapp_connected_at', now()->toDateTimeString());
                    }

                    return ['success' => true, 'state' => 'open', 'qr_base64' => null, 'phone' => $phone, 'error' => null];
                }

                $connectRes = $this->client()->get("/instance/connect/{$instanceName}");
                if ($connectRes->successful()) {
                    SystemSetting::setValue('admin_whatsapp_status', 'connecting');

                    return ['success' => true, 'state' => 'connecting', 'qr_base64' => $this->extractQrBase64($connectRes->json()), 'phone' => null, 'error' => null];
                }
            }

            $createRes = $this->client()->post('/instance/create', [
                'instanceName' => $instanceName,
                'integration' => 'WHATSAPP-BAILEYS',
                'qrcode' => true,
            ]);

            if (! $createRes->successful()) {
                return ['success' => false, 'state' => 'disconnected', 'qr_base64' => null, 'phone' => null, 'error' => $this->extractErrorMessage($createRes)];
            }

            $qr = $this->extractQrBase64($createRes->json());
            if (! $qr) {
                $connectRes = $this->client()->get("/instance/connect/{$instanceName}");
                if ($connectRes->successful()) {
                    $qr = $this->extractQrBase64($connectRes->json());
                }
            }

            SystemSetting::setValue('admin_whatsapp_status', 'connecting');

            return ['success' => true, 'state' => 'connecting', 'qr_base64' => $qr, 'phone' => null, 'error' => null];
        } catch (\Throwable $e) {
            Log::error('EvolutionWhatsAppService: connectAdminInstance exception', ['error' => $e->getMessage()]);

            return ['success' => false, 'state' => 'disconnected', 'qr_base64' => null, 'phone' => null, 'error' => $e->getMessage()];
        }
    }

    /**
     * @return array{success: bool, state: string, phone: ?string, error: ?string}
     */
    public function refreshAdminStatus(): array
    {
        if (! $this->isConfigured()) {
            return ['success' => false, 'state' => 'disconnected', 'phone' => null, 'error' => null];
        }

        $instanceName = $this->getAdminInstanceName();

        try {
            $res = $this->client()->get("/instance/connectionState/{$instanceName}");
            if (! $res->successful()) {
                if ($res->status() === 404) {
                    SystemSetting::setValue('admin_whatsapp_status', 'disconnected');
                    SystemSetting::setValue('admin_whatsapp_phone', null);
                    SystemSetting::setValue('admin_whatsapp_connected_at', null);
                }

                return ['success' => false, 'state' => 'disconnected', 'phone' => null, 'error' => null];
            }

            $state = (string) ($res->json('instance.state') ?? 'close');
            if ($state === 'open') {
                $phone = $this->fetchOwnerPhone($instanceName) ?: SystemSetting::getValue('admin_whatsapp_phone');
                SystemSetting::setValue('admin_whatsapp_status', 'connected');
                SystemSetting::setValue('admin_whatsapp_phone', $phone);
                if (! SystemSetting::getValue('admin_whatsapp_connected_at')) {
                    SystemSetting::setValue('admin_whatsapp_connected_at', now()->toDateTimeString());
                }

                return ['success' => true, 'state' => 'open', 'phone' => $phone, 'error' => null];
            }

            $mapped = $state === 'connecting' ? 'connecting' : 'disconnected';
            SystemSetting::setValue('admin_whatsapp_status', $mapped);
            if ($mapped === 'disconnected') {
                SystemSetting::setValue('admin_whatsapp_phone', null);
                SystemSetting::setValue('admin_whatsapp_connected_at', null);
            }

            return ['success' => true, 'state' => $mapped, 'phone' => SystemSetting::getValue('admin_whatsapp_phone'), 'error' => null];
        } catch (\Throwable $e) {
            return ['success' => false, 'state' => SystemSetting::getValue('admin_whatsapp_status', 'disconnected') ?: 'disconnected', 'phone' => SystemSetting::getValue('admin_whatsapp_phone'), 'error' => $e->getMessage()];
        }
    }

    /**
     * @return array{success: bool, error: ?string}
     */
    public function disconnectAdminInstance(): array
    {
        $instanceName = $this->getAdminInstanceName();
        if ($this->isConfigured()) {
            try {
                $this->client()->delete("/instance/logout/{$instanceName}");
            } catch (\Throwable) {
            }
        }

        SystemSetting::setValue('admin_whatsapp_status', 'disconnected');
        SystemSetting::setValue('admin_whatsapp_phone', null);
        SystemSetting::setValue('admin_whatsapp_connected_at', null);

        return ['success' => true, 'error' => null];
    }

    /**
     * @return array{success: bool, error: ?string}
     */
    public function sendAdminText(string $phone, string $text): array
    {
        if (! $this->isAdminConnected()) {
            return ['success' => false, 'error' => 'Admin WhatsApp is not connected.'];
        }

        $normalized = $this->normalizePhone($phone);
        if (strlen($normalized) < 8) {
            return ['success' => false, 'error' => 'Invalid phone number.'];
        }

        try {
            $res = $this->client()->post("/message/sendText/{$this->getAdminInstanceName()}", [
                'number' => $normalized,
                'text' => mb_scrub($text, 'UTF-8'),
            ]);

            if ($res->successful()) {
                return ['success' => true, 'error' => null];
            }

            $err = $this->extractErrorMessage($res);
            Log::warning('EvolutionWhatsAppService: sendAdminText failed', ['phone' => $normalized, 'error' => $err]);

            return ['success' => false, 'error' => $err];
        } catch (\Throwable $e) {
            Log::error('EvolutionWhatsAppService: sendAdminText exception', ['phone' => $normalized, 'error' => $e->getMessage()]);

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    private function extractErrorMessage(\Illuminate\Http\Client\Response $response): string
    {
        $first = $response->json('response.message.0');

        if (is_array($first)) {
            if (array_key_exists('exists', $first) && $first['exists'] === false) {
                return __('ui.wa_number_not_on_whatsapp');
            }

            return (string) json_encode($first, JSON_UNESCAPED_UNICODE);
        }

        if (is_string($first) && trim($first) !== '') {
            return $first;
        }

        $msg = $response->json('response.message') ?? $response->json('message') ?? $response->json('error');
        if (is_array($msg)) {
            return (string) json_encode($msg, JSON_UNESCAPED_UNICODE);
        }
        if (is_string($msg) && trim($msg) !== '') {
            return $msg;
        }

        return mb_substr(trim((string) $response->body()), 0, 300) ?: ('HTTP ' . $response->status());
    }

    private function compressImageToJpeg(string $binary, int $maxDimension = 1280, int $quality = 82): ?string
    {
        try {
            $img = @imagecreatefromstring($binary);
            if (! $img) {
                return null;
            }

            $width = imagesx($img);
            $height = imagesy($img);
            $target = $img;

            if ($width > $maxDimension || $height > $maxDimension) {
                $ratio = min($maxDimension / max(1, $width), $maxDimension / max(1, $height));
                $newW = max(1, (int) round($width * $ratio));
                $newH = max(1, (int) round($height * $ratio));
                $resized = imagecreatetruecolor($newW, $newH);
                $white = imagecolorallocate($resized, 255, 255, 255);
                imagefill($resized, 0, 0, $white);
                imagecopyresampled($resized, $img, 0, 0, 0, 0, $newW, $newH, $width, $height);
                imagedestroy($img);
                $target = $resized;
            }

            ob_start();
            imagejpeg($target, null, $quality);
            $output = ob_get_clean();
            imagedestroy($target);

            return is_string($output) && $output !== '' ? $output : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
