<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OpenWaService
{
    public function getApiUrl(): string
    {
        return rtrim((string) config('services.openwa.url', 'http://openwa-api:2785'), '/');
    }

    public function getSessionId(): string
    {
        return (string) config('services.openwa.session_id', 'wa-dspot-pst');
    }

    public function getApiKey(): ?string
    {
        $key = config('services.openwa.api_key');

        return is_string($key) && $key !== '' ? $key : null;
    }

    /**
     * Format nomor HP Indonesia ke format WhatsApp chatId (628xxxx@c.us).
     */
    public function formatChatId(?string $noHp): ?string
    {
        $digits = preg_replace('/[^0-9]/', '', (string) $noHp);
        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62' . $digits;
        }

        if (strlen($digits) < 10) {
            return null;
        }

        return $digits . '@c.us';
    }

    /**
     * Hitung rentang jam layanan sesuai shift dan hari (Jumat istirahat lebih awal).
     */
    public static function shiftHours(string $shift, Carbon $date): string
    {
        $isFriday = $date->isFriday();

        if ($shift === 'Pagi') {
            return $isFriday ? '08.00 - 11.30 WIB' : '08.00 - 12.00 WIB';
        }

        return $isFriday ? '11.30 - 15.30 WIB' : '12.00 - 15.30 WIB';
    }

    /**
     * Periksa status session OpenWA saat ini.
     *
     * @return array{ready: bool, status: ?string, phone: ?string, push_name: ?string, error: ?string}
     */
    public function getSessionStatus(): array
    {
        $url = "{$this->getApiUrl()}/api/sessions/{$this->getSessionId()}";

        try {
            $req = Http::timeout(5);
            if ($apiKey = $this->getApiKey()) {
                $req = $req->withHeaders(['X-API-Key' => $apiKey]);
            }

            $response = $req->get($url);
            if (!$response->successful()) {
                return [
                    'ready' => false,
                    'status' => null,
                    'phone' => null,
                    'push_name' => null,
                    'error' => "HTTP {$response->status()}",
                ];
            }

            $json = $response->json() ?? [];
            $status = $json['status'] ?? null;

            return [
                'ready' => $status === 'ready',
                'status' => $status,
                'phone' => $json['phone'] ?? null,
                'push_name' => $json['pushName'] ?? null,
                'error' => null,
            ];
        } catch (\Throwable $e) {
            return [
                'ready' => false,
                'status' => null,
                'phone' => null,
                'push_name' => null,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Kirim pesan teks WhatsApp melalui OpenWA.
     *
     * @return array{success: bool, status: ?int, chat_id: ?string, error: ?string}
     */
    public function sendText(string $noHp, string $text): array
    {
        $chatId = $this->formatChatId($noHp);
        if (!$chatId) {
            return [
                'success' => false,
                'status' => null,
                'chat_id' => null,
                'error' => 'Nomor HP tidak valid.',
            ];
        }

        $url = "{$this->getApiUrl()}/api/sessions/{$this->getSessionId()}/messages/send-text";

        try {
            $req = Http::timeout(10);
            if ($apiKey = $this->getApiKey()) {
                $req = $req->withHeaders(['X-API-Key' => $apiKey]);
            }

            $response = $req->post($url, [
                'chatId' => $chatId,
                'text' => $text,
            ]);

            if ($response->successful()) {
                return [
                    'success' => true,
                    'status' => $response->status(),
                    'chat_id' => $chatId,
                    'error' => null,
                ];
            }

            $errorMsg = "HTTP {$response->status()}: " . mb_substr($response->body(), 0, 200);
            Log::warning("OpenWA gagal kirim ke {$chatId}: {$errorMsg}");

            return [
                'success' => false,
                'status' => $response->status(),
                'chat_id' => $chatId,
                'error' => $errorMsg,
            ];
        } catch (\Throwable $e) {
            Log::error("OpenWA exception saat kirim ke {$chatId}: {$e->getMessage()}");

            return [
                'success' => false,
                'status' => null,
                'chat_id' => $chatId,
                'error' => $e->getMessage(),
            ];
        }
    }
}
