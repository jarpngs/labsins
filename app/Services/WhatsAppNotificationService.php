<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppNotificationService
{
    public function send(string $phoneNumber, string $message): bool
    {
        $token = config('services.fonnte.token');

        if (! is_string($token) || trim($token) === '') {
            Log::warning('Pengingat WhatsApp tidak dikirim karena FONNTE_TOKEN belum diatur.');

            return false;
        }

        $target = preg_replace('/[^0-9]/', '', $phoneNumber);

        if (! is_string($target) || strlen($target) < 10) {
            Log::warning('Pengingat WhatsApp tidak dikirim karena nomor tidak valid.', [
                'phone' => $phoneNumber,
            ]);

            return false;
        }

        if (str_starts_with($target, '0')) {
            $target = '62'.substr($target, 1);
        }

        $response = Http::connectTimeout(3)
            ->timeout(10)
            ->withHeaders(['Authorization' => $token])
            ->asForm()
            ->post('https://api.fonnte.com/send', [
                'target' => $target,
                'message' => $message,
            ]);

        $payload = $response->json();
        $fonnteSucceeded = $response->successful()
            && (! is_array($payload) || ($payload['status'] ?? false) === true);

        if (! $fonnteSucceeded) {
            Log::warning('Pengiriman WhatsApp melalui Fonnte gagal.', [
                'status' => $response->status(),
                'target' => $target,
                'response' => $payload ?? $response->body(),
            ]);

            return false;
        }

        return true;
    }
}
