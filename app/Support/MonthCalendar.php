<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Value object sederhana untuk merender kalender bulanan (Senin sebagai awal pekan).
 */
final class MonthCalendar
{
    /** Data kalender satu bulan. */
    private function __construct(
        public readonly CarbonImmutable $month,
        public readonly ?CarbonImmutable $selected,
        /** @var array<string, int> tanggal (Y-m-d) => jumlah agenda */
        public readonly array $marks,
    ) {}

    /**
     * Membuat kalender untuk bulan tertentu, dengan tanggal terpilih dan jumlah penanda per tanggal.
     *
     * @param  array<string, int>  $marks
     */
    /**
     * Menjalankan proses make.
     */
    public static function make(CarbonInterface $month, ?CarbonInterface $selected = null, array $marks = []): self
    {
        return new self(
            CarbonImmutable::parse($month->format('Y-m-01'))->startOfDay(),
            $selected ? CarbonImmutable::parse($selected->format('Y-m-d'))->startOfDay() : null,
            $marks,
        );
    }

    /** Judul kalender, mis. "November 2026". */
    public function title(): string
    {
        return $this->month->translatedFormat('F Y');
    }

    /** Tanggal untuk tombol bulan sebelumnya. */
    public function previous(): CarbonImmutable
    {
        return $this->month->subMonthNoOverflow();
    }

    /** Tanggal untuk tombol bulan berikutnya. */
    public function next(): CarbonImmutable
    {
        return $this->month->addMonthNoOverflow();
    }

    /**
     * Label nama hari (mulai Senin).
     *
     * @return list<string>
     */
    /**
     * Menjalankan proses weekday labels.
     */
    public function weekdayLabels(): array
    {
        return ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
    }

    /**
     * Grid kalender per minggu (Senin–Minggu) beserta info tiap tanggal.
     *
     * @return list<list<array{date: CarbonImmutable, inMonth: bool, isToday: bool, isSelected: bool, count: int}>>
     */
    /**
     * Menjalankan proses weeks.
     */
    public function weeks(): array
    {
        $cursor = $this->month->startOfWeek(CarbonInterface::MONDAY);
        $end = $this->month->endOfMonth()->endOfWeek(CarbonInterface::SUNDAY);
        $weeks = [];

        while ($cursor <= $end) {
            $week = [];
            for ($i = 0; $i < 7; $i++) {
                $key = $cursor->format('Y-m-d');
                $week[] = [
                    'date' => $cursor,
                    'inMonth' => $cursor->month === $this->month->month,
                    'isToday' => $cursor->isToday(),
                    'isSelected' => $this->selected?->format('Y-m-d') === $key,
                    'count' => $this->marks[$key] ?? 0,
                ];
                $cursor = $cursor->addDay();
            }
            $weeks[] = $week;
        }

        return $weeks;
    }
}
