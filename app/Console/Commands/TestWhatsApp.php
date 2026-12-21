<?php

namespace App\Console\Commands;

use App\Services\WhatsAppNotificationService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('whatsapp:test {target : Nomor WhatsApp tujuan}')]
#[Description('Kirim satu pesan tes melalui Fonnte')]
class TestWhatsApp extends Command
{
    public function handle(WhatsAppNotificationService $whatsApp): int
    {
        $target = $this->argument('target');

        if (! is_string($target) || trim($target) === '') {
            $this->error('Nomor tujuan wajib diisi.');

            return self::INVALID;
        }

        $configured = is_string(config('services.fonnte.token'))
            && trim((string) config('services.fonnte.token')) !== '';

        if (! $configured) {
            $this->error('FONNTE_TOKEN tidak terbaca oleh konfigurasi Laravel.');

            return self::FAILURE;
        }

        $sent = $whatsApp->send(
            $target,
            'Tes notifikasi Labsins. Jika pesan ini diterima, integrasi WhatsApp Fonnte berfungsi.',
        );

        if (! $sent) {
            $this->error('Pesan tes gagal dikirim. Periksa storage/logs/laravel.log untuk respons Fonnte.');

            return self::FAILURE;
        }

        $this->info('Pesan tes berhasil dikirim.');

        return self::SUCCESS;
    }
}
