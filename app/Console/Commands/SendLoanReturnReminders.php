<?php

namespace App\Console\Commands;

use App\Models\Peminjaman;
use App\Services\WhatsAppNotificationService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('loans:send-return-reminders')]
#[Description('Kirim pengingat WhatsApp untuk peminjaman yang jatuh tempo besok')]
class SendLoanReturnReminders extends Command
{
    public function handle(WhatsAppNotificationService $whatsApp): int
    {
        $token = config('services.fonnte.token');

        if (! is_string($token) || trim($token) === '') {
            $this->error('FONNTE_TOKEN belum diatur.');

            return self::FAILURE;
        }

        $loans = Peminjaman::query()
            ->with(['alatDipinjam.alat'])
            ->whereDate('tanggal_kembali', now()->addDay()->toDateString())
            ->whereNull('pengingat_dikirim_pada')
            ->whereNotNull('nomor_hp')
            ->whereHas('alatDipinjam', fn ($query) => $query->whereNull('dikembalikan_pada'))
            ->get();

        $sentCount = 0;

        foreach ($loans as $loan) {
            $assetNames = $loan->alatDipinjam
                ->filter(fn ($item) => $item->dikembalikan_pada === null)
                ->map(fn ($item) => $item->alat?->nama_alat ?? $item->id_alat)
                ->join(', ');

            $message = "Halo {$loan->nama_peminjam}, pengingat dari Labsins: alat {$assetNames} jatuh tempo besok, {$loan->tanggal_kembali->format('d/m/Y')}. Mohon kembalikan alat ke laboratorium tepat waktu.";

            if (! $whatsApp->send($loan->nomor_hp, $message)) {
                $this->warn("Pengingat untuk peminjaman #{$loan->id} gagal dikirim.");

                continue;
            }

            $loan->update(['pengingat_dikirim_pada' => now()]);
            $sentCount++;
        }

        $this->info("Pengingat WhatsApp terkirim: {$sentCount}.");

        return self::SUCCESS;
    }
}
