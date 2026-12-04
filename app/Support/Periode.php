<?php

namespace App\Support;

use Carbon\Carbon;

class Periode
{
    public const TIMEZONE = 'Asia/Jakarta';

    /**
     * Rentang pekan (Senin 00:00:00 sampai Minggu 23:59:59, timezone Asia/Jakarta).
     *
     * @return array{start: Carbon, end: Carbon, start_date: string, end_date: string}
     */
    public static function pekan(int $offset = 0): array
    {
        $now = Carbon::now(self::TIMEZONE);
        $start = $now->copy()->startOfWeek(Carbon::MONDAY)->addWeeks($offset)->startOfDay();
        $end = $start->copy()->endOfWeek(Carbon::SUNDAY)->endOfDay();

        return [
            'start' => $start,
            'end' => $end,
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
        ];
    }

    /**
     * Rentang bulan berjalan (timezone Asia/Jakarta) beserta nama bulan berbahasa Indonesia.
     *
     * @return array{start: Carbon, end: Carbon, start_date: string, end_date: string, nama_bulan: string}
     */
    public static function bulanBerjalan(): array
    {
        $now = Carbon::now(self::TIMEZONE);
        $start = $now->copy()->startOfMonth()->startOfDay();
        $end = $now->copy()->endOfMonth()->endOfDay();

        return [
            'start' => $start,
            'end' => $end,
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'nama_bulan' => $now->copy()->locale('id')->translatedFormat('F'),
        ];
    }
}
