<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

#[Signature('db:migrate-mysql-to-postgres')]
#[Description('Pindahkan data MySQL Laragon ke database PostgreSQL Neon')]
class MigrateMysqlToPostgres extends Command
{
    private const TABLES = [
        'asisten' => 'username',
        'alat_inventaris' => 'id_alat',
        'log_inspeksi' => 'id_log',
        'aspraks' => 'nim',
        'bahan_habis_pakai' => 'id',
        'pemakaian_bhp' => 'id',
        'peminjaman' => 'id',
        'peminjaman_alat' => 'id',
        'permohonan_peminjaman' => 'id',
        'permohonan_peminjaman_alat' => 'id',
        'asisten_password_reset_tokens' => 'email',
        'asprak_password_reset_tokens' => 'email',
        'asprak_email_verifications' => 'nim',
    ];

    private const SERIAL_COLUMNS = [
        'log_inspeksi' => 'id_log',
        'bahan_habis_pakai' => 'id',
        'pemakaian_bhp' => 'id',
        'peminjaman' => 'id',
        'peminjaman_alat' => 'id',
        'permohonan_peminjaman' => 'id',
        'permohonan_peminjaman_alat' => 'id',
    ];

    public function handle(): int
    {
        if (! $this->confirm('Data target Neon akan diganti. Lanjutkan?', false)) {
            $this->warn('Migrasi dibatalkan.');

            return self::INVALID;
        }

        try {
            $source = DB::connection('mysql_source');
            $target = DB::connection('pgsql_target');

            $this->validateTables($source, $target);

            $target->transaction(function () use ($source, $target): void {
                $this->clearTargetTables($target);
                $this->copyTables($source, $target);
            });

            $this->resetSequences($target);
            $this->info('Data MySQL berhasil dipindahkan ke Neon.');

            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }
    }

    private function validateTables(Connection $source, Connection $target): void
    {
        foreach (array_keys(self::TABLES) as $table) {
            if (! Schema::connection($source->getName())->hasTable($table)) {
                throw new \RuntimeException("Tabel sumber {$table} tidak ditemukan.");
            }

            if (! Schema::connection($target->getName())->hasTable($table)) {
                throw new \RuntimeException("Tabel target {$table} tidak ditemukan. Jalankan php artisan migrate terlebih dahulu.");
            }
        }
    }

    private function clearTargetTables(Connection $target): void
    {
        foreach (array_reverse(array_keys(self::TABLES)) as $table) {
            $target->table($table)->delete();
        }
    }

    private function copyTables(Connection $source, Connection $target): void
    {
        foreach (self::TABLES as $table => $primaryKey) {
            $copied = 0;

            $source->table($table)
                ->orderBy($primaryKey)
                ->chunk(500, function ($rows) use ($target, $table, &$copied): void {
                    $target->table($table)->insert(
                        $rows->map(static fn ($row) => (array) $row)->all(),
                    );
                    $copied += $rows->count();
                });

            $this->line("{$table}: {$copied} baris");
        }
    }

    private function resetSequences(Connection $target): void
    {
        foreach (self::SERIAL_COLUMNS as $table => $column) {
            $target->statement(
                "SELECT setval(pg_get_serial_sequence('{$table}', '{$column}'), "
                ."COALESCE((SELECT MAX(\"{$column}\") FROM \"{$table}\"), 1), "
                ."(SELECT MAX(\"{$column}\") IS NOT NULL FROM \"{$table}\"))",
            );
        }
    }
}
