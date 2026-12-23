<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/** Pengaturan sederhana (kunci-nilai) di tabel `pengaturan`. Aman dipanggil sebelum migrasi (mengembalikan nilai bawaan). */
final class Pengaturan
{
    public static function get(string $kunci, mixed $bawaan = null): mixed
    {
        try {
            $nilai = DB::table('pengaturan')->where('kunci', $kunci)->value('nilai');
        } catch (\Throwable) {
            return $bawaan;
        }

        return ($nilai === null || $nilai === '') ? $bawaan : $nilai;
    }

    public static function int(string $kunci, int $bawaan): int
    {
        return (int) self::get($kunci, $bawaan);
    }

    public static function set(string $kunci, ?string $nilai): void
    {
        DB::table('pengaturan')->updateOrInsert(
            ['kunci' => $kunci],
            ['nilai' => $nilai, 'updated_at' => now(), 'created_at' => now()],
        );
    }
}
