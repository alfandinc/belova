<?php

namespace App\Models\Marketing;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Hari penting / event marketing. A yearly one (berulang_tahunan) repeats on the same day and
 * month every year from its first year on; use occurrencesBetween() instead of querying dates.
 */
class HariPenting extends Model
{
    use HasFactory;

    protected $table = 'marketing_hari_pentings';

    public const MUSIM = 'Musim';

    public const KATEGORI = [
        'Libur Nasional' => '#dc3545',
        'Hari Nasional' => '#e8590c',
        'Hari Kesehatan' => '#16a34a',
        'Momen Promo' => '#db2777',
        'Event Internal' => '#4e73df',
        // clinic operations (tutup/libur klinik, rapat, pelatihan, servis alat, akreditasi): lane "Kegiatan Klinik" of Rencana Tahunan
        'Kegiatan Klinik' => '#475569',
        // weeks-long periods (Ramadan, libur sekolah, musim haji, Nataru…): lane "Musim" of Rencana Tahunan
        self::MUSIM => '#64748b',
        'Lainnya' => '#6b7280',
    ];

    protected $fillable = [
        'title',
        'kategori',
        'brand',
        'start_date',
        'end_date',
        'berulang_tahunan',
        'ingatkan_hari',
        'description',
        'color',
        'all_day',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'all_day' => 'boolean',
        'berulang_tahunan' => 'boolean',
        'ingatkan_hari' => 'integer',
    ];

    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(\App\Models\User::class, 'updated_by');
    }

    /** Colour of the kategori; the stored colour only counts for old rows without a kategori. */
    public function getWarnaAttribute(): string
    {
        return self::KATEGORI[$this->kategori] ?? ($this->color ?: self::KATEGORI['Lainnya']);
    }

    /** Same day & month in another year (29 Feb → 28 Feb outside leap years). */
    private static function inYear(Carbon $date, int $year): Carbon
    {
        $day = min($date->day, Carbon::create($year, $date->month, 1)->daysInMonth);

        return Carbon::create($year, $date->month, $day)->startOfDay();
    }

    /**
     * Every occurrence overlapping [$from, $to], sorted by start.
     * Each item: ['model' => HariPenting, 'start' => Carbon, 'end' => Carbon (inclusive)].
     */
    public static function occurrencesBetween(Carbon $from, Carbon $to, ?string $brand = null): Collection
    {
        $from = $from->copy()->startOfDay();
        $to = $to->copy()->startOfDay();

        $rows = static::query()
            ->with('creator:id,name')
            ->where('start_date', '<=', $to->toDateString())
            ->where(function ($q) use ($from) {
                $q->where('berulang_tahunan', true)
                    ->orWhere(fn ($w) => $w->whereNull('end_date')->where('start_date', '>=', $from->toDateString()))
                    ->orWhere('end_date', '>=', $from->toDateString());
            })
            ->when($brand, fn ($q) => $q->where(fn ($w) => $w->whereNull('brand')->orWhere('brand', $brand)))
            ->get();

        $out = collect();
        foreach ($rows as $row) {
            $start = $row->start_date->copy()->startOfDay();
            $end = ($row->end_date ?: $row->start_date)->copy()->startOfDay();
            if (!$row->berulang_tahunan) {
                $out->push(['model' => $row, 'start' => $start, 'end' => $end]);
                continue;
            }
            $span = $start->diffInDays($end);
            // a range crossing the new year (e.g. 30 Des – 2 Jan) can start in the year before $from
            for ($year = max($start->year, $from->year - 1); $year <= $to->year; $year++) {
                $s = self::inYear($start, $year);
                $e = $s->copy()->addDays($span);
                if ($e->lt($from) || $s->gt($to)) {
                    continue;
                }
                $out->push(['model' => $row, 'start' => $s, 'end' => $e]);
            }
        }

        return $out->filter(fn ($o) => $o['end']->gte($from) && $o['start']->lte($to))
            ->sortBy(fn ($o) => $o['start']->timestamp)->values();
    }

    /**
     * Today's events plus the coming ones whose reminder (H-ingatkan_hari) has started.
     *
     * @return array{today: Collection, soon: Collection}
     */
    public static function reminders(?Carbon $today = null): array
    {
        $today = ($today ?: Carbon::today())->copy()->startOfDay();
        $maxLead = (int) (static::query()->max('ingatkan_hari') ?? 0);
        $all = static::occurrencesBetween($today, $today->copy()->addDays(max($maxLead, 0)));

        // a musim lasts weeks: only its first day counts as "hari ini", not every day of it
        $todayList = $all->filter(fn ($o) => $o['model']->kategori === self::MUSIM
            ? $o['start']->equalTo($today)
            : $o['start']->lte($today) && $o['end']->gte($today))->values();
        $soon = $all->filter(function ($o) use ($today) {
            $lead = (int) $o['model']->ingatkan_hari;

            return $o['start']->gt($today) && $lead > 0 && $today->diffInDays($o['start']) <= $lead;
        })->unique(fn ($o) => $o['model']->id)->values();

        return ['today' => $todayList, 'soon' => $soon];
    }
}
