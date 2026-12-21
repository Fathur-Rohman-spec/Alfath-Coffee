<?php

namespace App\Domain\Laporan\Support;

use Carbon\CarbonInterface;

/**
 * Nama hari dan bulan Indonesia serta penulisan rentang tanggal.
 * Ditulis sendiri (tanpa locale sistem) supaya hasilnya sama di semua server.
 */
final class Periode
{
    private const BULAN = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    private const BULAN_PENDEK = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    /** Indeks = Carbon::dayOfWeekIso - 1 (Senin = 0). */
    private const HARI = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

    private const HARI_PENDEK = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];

    public static function bulan(CarbonInterface $d): string
    {
        return self::BULAN[$d->month];
    }

    public static function hari(CarbonInterface $d): string
    {
        return self::HARI[$d->dayOfWeekIso - 1];
    }

    public static function hariPendek(CarbonInterface $d): string
    {
        return self::HARI_PENDEK[$d->dayOfWeekIso - 1];
    }

    /** "31 Oktober 2026" */
    public static function tanggalPanjang(CarbonInterface $d): string
    {
        return $d->day.' '.self::BULAN[$d->month].' '.$d->year;
    }

    /** "November 2026" */
    public static function bulanTahun(CarbonInterface $d): string
    {
        return self::BULAN[$d->month].' '.$d->year;
    }

    /** "26 Okt – 1 Nov 2026"; bila beda tahun: "29 Des 2026 – 4 Jan 2027". */
    public static function rentang(CarbonInterface $dari, CarbonInterface $sampai): string
    {
        $awal = $dari->day.' '.self::BULAN_PENDEK[$dari->month];
        $akhir = $sampai->day.' '.self::BULAN_PENDEK[$sampai->month].' '.$sampai->year;

        return $dari->year === $sampai->year
            ? "{$awal} – {$akhir}"
            : "{$awal} {$dari->year} – {$akhir}";
    }

    /** "Nov" untuk label rekap bulanan. */
    public static function bulanPendek(CarbonInterface $d): string
    {
        return self::BULAN_PENDEK[$d->month];
    }
}
