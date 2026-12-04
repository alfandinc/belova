<?php

namespace App\Support\Dashboard;

/**
 * "Kesimpulan" at the bottom of each widget: 1–4 short sentences that say what the numbers mean and what
 * needs attention, written from the data the widget already loaded (no extra queries).
 *
 * Each line is ['tone' => good|warning|critical|info, 'html' => string]. Text is escaped here; only the
 * <strong> around key numbers is HTML. A widget without a rule (or without data) gets no block.
 */
class Summary
{
    private const MAX_LINES = 4;

    /** @return list<array{tone: string, html: string}> */
    public static function for(string $key, array $data): array
    {
        if (empty($data)) {
            return [];
        }

        $method = lcfirst(str_replace('_', '', ucwords($key, '_')));
        if (!method_exists(self::class, $method)) {
            return [];
        }

        $lines = array_values(array_filter(self::$method($data)));

        // Problems first, then neutral facts, then good news
        $rank = ['critical' => 0, 'warning' => 1, 'info' => 2, 'good' => 3];
        usort($lines, fn ($a, $b) => $rank[$a['tone']] <=> $rank[$b['tone']]);

        return array_slice($lines, 0, self::MAX_LINES);
    }

    /* ---------------------------------------------------------------- Pelayanan klinik */

    private static function kunjunganHariIni(array $d): array
    {
        if ($d['total'] === 0 && $d['batal'] === 0) {
            return [];
        }

        $busiest = collect($d['clinics'])->sortByDesc('menunggu')->first();

        return [
            $d['menunggu'] > 0
                ? self::warn(self::b(Fmt::num($d['menunggu'])) . ' pasien sudah datang dan menunggu diperiksa'
                    . ($busiest && $busiest['menunggu'] > 0 && count($d['clinics']) > 1 ? ', terbanyak di ' . self::b($busiest['klinik']->nama) . ' (' . Fmt::num($busiest['menunggu']) . ')' : '') . '.')
                : self::good('Tidak ada pasien yang menunggu diperiksa saat ini.'),
            self::info(self::b(Fmt::pct($d['progress'])) . ' kunjungan hari ini sudah selesai (' . Fmt::num($d['selesai']) . ' dari ' . Fmt::num($d['total']) . ').'),
            $d['belumDatang'] > 0 ? self::info(self::b(Fmt::num($d['belumDatang'])) . ' pasien terdaftar belum datang.') : null,
            $d['batal'] > 0 ? self::info(Fmt::num($d['batal']) . ' kunjungan dibatalkan hari ini.') : null,
        ];
    }

    private static function jadwalDokter(array $d): array
    {
        $rows = collect($d['schedules']);
        if ($rows->isEmpty()) {
            return [];
        }

        $soon = $rows->where('state', 'soon');
        $busiest = $rows->sortByDesc('pasien')->first();

        return [
            self::info(self::b(Fmt::num($rows->count())) . ' dokter terjadwal hari ini, ' . self::b(Fmt::num($d['onNow'])) . ' sedang praktik'
                . ($soon->isNotEmpty() ? ' dan ' . Fmt::num($soon->count()) . ' belum mulai' : '') . '.'),
            $busiest && $busiest->pasien > 0
                ? self::info('Pasien terbanyak: ' . self::b($busiest->nama) . ' dengan ' . Fmt::num($busiest->pasien) . ' pasien.')
                : null,
            $d['onNow'] === 0 && $soon->isEmpty() ? self::info('Semua jadwal praktik hari ini sudah selesai.') : null,
        ];
    }

    private static function resepFarmasi(array $d): array
    {
        if ($d['total'] === 0) {
            return [];
        }

        $oldest = collect($d['clinics'])->filter(fn ($c) => $c['pending'] > 0)->sortByDesc('pending')->first();

        return [
            $d['pending'] > 0
                ? self::warn(self::b(Fmt::num($d['pending'])) . ' dari ' . Fmt::num($d['total']) . ' resep belum diproses farmasi'
                    . ($oldest && count($d['clinics']) > 1 ? ', terbanyak dari ' . self::b($oldest['klinik']->nama) : '') . '.')
                : self::good('Semua ' . self::b(Fmt::num($d['total'])) . ' resep hari ini sudah diproses.'),
        ];
    }

    private static function stokObat(array $d): array
    {
        $kritis = collect($d['reorder'])->where('status', 'kritis')->pluck('nama')->take(3)->all();

        return [
            $d['kritis'] > 0
                ? self::crit(self::b(Fmt::num($d['kritis'])) . ' obat dalam stok kritis' . ($kritis ? ' (' . self::list($kritis) . ')' : '') . ', segera pesan.')
                : null,
            $d['pesan'] > 0 ? self::warn(self::b(Fmt::num($d['pesan'])) . ' obat sudah di bawah titik pesan.'
                . ($d['menunggu'] > 0 ? ' ' . Fmt::num($d['menunggu']) . ' lainnya sedang menunggu barang datang.' : '')) : null,
            $d['expired'] > 0 ? self::crit(self::b(Fmt::num($d['expired'])) . ' batch sudah kedaluwarsa, pisahkan dari stok jual.') : null,
            $d['expiringSoon'] > 0 ? self::warn(self::b(Fmt::num($d['expiringSoon'])) . ' batch kedaluwarsa dalam ' . $d['expiryDays'] . ' hari, dahulukan pemakaiannya.') : null,
            $d['kritis'] + $d['pesan'] + $d['expired'] + $d['expiringSoon'] === 0
                ? self::good('Stok aman: tidak ada obat kritis, perlu pesan, atau segera kedaluwarsa.')
                : null,
        ];
    }

    private static function lab(array $d): array
    {
        $old = collect($d['clinics'])->sum(fn ($c) => collect($c['open'])->where('old', true)->count());

        if ($d['requested'] + $d['processing'] + $d['completedToday'] === 0) {
            return [self::good('Tidak ada permintaan lab yang terbuka.')];
        }

        return [
            $old > 0 ? self::crit(self::b(Fmt::num($old)) . ' permintaan lab sudah menunggu sejak hari sebelumnya.') : null,
            $d['requested'] > 0
                ? self::warn(self::b(Fmt::num($d['requested'])) . ' permintaan belum diproses' . ($d['processing'] > 0 ? ', ' . Fmt::num($d['processing']) . ' sedang dikerjakan' : '') . '.')
                : self::good('Semua permintaan lab sudah ditangani' . ($d['processing'] > 0 ? ' (' . Fmt::num($d['processing']) . ' sedang dikerjakan)' : '') . '.'),
            $d['completedToday'] > 0 ? self::info(self::b(Fmt::num($d['completedToday'])) . ' pemeriksaan selesai hari ini.') : null,
        ];
    }

    /* ---------------------------------------------------------------- Kasir & omset */

    private static function kasir(array $d): array
    {
        $top = collect($d['caraBayar'])->sortByDesc('total')->first();

        return [
            $d['total'] > 0
                ? self::info('Uang masuk hari ini ' . self::b(Fmt::rp($d['total'])) . ' dari ' . Fmt::num($d['invoices']) . ' invoice' . self::trendText($d['trend'], 'kemarin') . '.')
                : self::info('Belum ada uang masuk hari ini.'),
            $top && count($d['caraBayar']) > 1 ? self::info('Cara bayar terbanyak: ' . self::b($top['label']) . ' (' . Fmt::pct($top['pct']) . ').') : null,
            $d['unpaidCount'] > 0 ? self::warn(self::b(Fmt::num($d['unpaidCount'])) . ' invoice belum dibayar senilai ' . self::b(Fmt::rp($d['unpaidAmount'])) . '.') : null,
            $d['piutangCount'] > 0 ? self::warn(Fmt::num($d['piutangCount']) . ' piutang berjalan dengan sisa ' . self::b(Fmt::rp($d['piutangSisa'])) . '.') : null,
        ];
    }

    private static function totalRevenue(array $d): array
    {
        $lines = [
            self::info('Omset ' . e($d['monthLabel']) . ' sampai hari ke-' . $d['day'] . ': ' . self::b(Fmt::rp($d['mtd'])) . self::trendText($d['mtdMoM'], 'periode yang sama bulan lalu') . '.'),
        ];

        if ($d['monthTarget'] > 0) {
            $gap = $d['monthGap'];
            $lines[] = match (true) {
                $gap['reached'] => self::good('Target bulan ini sudah tercapai (' . self::b(Fmt::pct($d['monthTargetPct'])) . ').'),
                $d['monthTargetPct'] >= $d['pace'] => self::good('Pencapaian ' . self::b(Fmt::pct($d['monthTargetPct'])) . ' sesuai jalur (seharusnya ±' . Fmt::pct($d['pace']) . ' hari ini). Proyeksi akhir bulan ' . Fmt::pct($d['projectionPct']) . ' dari target.'),
                default => self::warn('Pencapaian baru ' . self::b(Fmt::pct($d['monthTargetPct'])) . ', di bawah jalur ±' . Fmt::pct($d['pace']) . '. '
                    . ($gap['perDay'] ? 'Perlu ' . self::b(Fmt::rpShort($gap['perDay']) . '/hari') . ' selama ' . $gap['daysLeft'] . ' hari lagi.' : 'Kurang ' . self::b(Fmt::rp($gap['need'])) . '.')),
            };
        } else {
            $lines[] = self::warn('Target ' . e($d['monthLabel']) . ' belum diisi, jadi pencapaian belum bisa dinilai.');
        }

        $lines[] = self::info('Omset tahun ini ' . self::b(Fmt::rp($d['ytd'])) . self::trendText($d['ytdYoY'], 'tahun lalu') . '.');

        return $lines;
    }

    private static function revenueKlinik(array $d): array
    {
        $rows = collect($d['rows']);
        $lead = $rows->sortByDesc('mtd')->first();
        $withTarget = $rows->filter(fn ($r) => $r->monthPct !== null);
        $behind = $withTarget->filter(fn ($r) => $r->monthPct < 100 && $r->monthPct < $d['pace'])->sortBy('monthPct');
        $onTrack = $withTarget->filter(fn ($r) => $r->monthPct >= 100 || $r->monthPct >= $d['pace']);
        $year = $rows->filter(fn ($r) => $r->ytdPct !== null)->sortByDesc('ytdPct');

        return [
            $lead && $lead->mtd > 0
                ? self::info(self::b($lead->klinik->nama) . ' menyumbang omset terbesar bulan ini: ' . Fmt::rp($lead->mtd) . ' (' . Fmt::pct($lead->share) . ').')
                : self::info('Belum ada omset bulan ini di klinik mana pun.'),
            $behind->isNotEmpty()
                ? self::warn('Di bawah jalur target bulan ini: ' . self::list($behind->map(fn ($r) => $r->klinik->nama . ' ' . Fmt::pct($r->monthPct))->all(), true) . ' (seharusnya ±' . Fmt::pct($d['pace']) . ').')
                : null,
            $onTrack->isNotEmpty() ? self::good('Sesuai jalur atau sudah tercapai: ' . self::list($onTrack->map(fn ($r) => $r->klinik->nama)->all(), true) . '.') : null,
            $withTarget->isEmpty() ? self::warn('Target per klinik untuk ' . e($d['monthLabel']) . ' belum diisi.') : null,
            $year->isNotEmpty()
                ? self::info('Target ' . e($d['ytdTargetLabel']) . ' tercapai: ' . self::list($year->map(fn ($r) => $r->klinik->nama . ' ' . Fmt::pct($r->ytdPct))->all(), true) . '.')
                : null,
        ];
    }

    private static function sumberOmset(array $d): array
    {
        if ($d['total'] <= 0) {
            return [];
        }

        // One line per clinic: its biggest category and, when there is any, its insurance share
        return collect($d['clinics'])->map(function ($c) {
            if ($c['total'] <= 0) {
                return $c['klinik']->id !== null ? self::warn(self::b($c['klinik']->nama) . ': belum ada omset pada periode ini.') : null;
            }

            $top = collect($c['categories'])->sortByDesc('amount')->first();
            $asuransi = $c['metodeBayar']['asuransi']['pct'] ?? 0;
            $spesialis = collect($c['spesialisasiSlices'] ?? [])
                ->reject(fn ($s) => in_array($s['label'], ['Tanpa dokter', 'Spesialisasi belum diisi', 'Lainnya'], true))
                ->sortByDesc('amount')->first();

            return self::info(self::b($c['klinik']->nama) . ': omset terbesar dari ' . self::b($top['label']) . ' (' . Fmt::pct($top['pct'], 2) . ' dari ' . Fmt::rp($c['total']) . ')'
                . ($spesialis ? ', spesialisasi terbesar ' . self::b($spesialis['label']) . ' (' . Fmt::pct($spesialis['pct'], 2) . ')' : '')
                . ($asuransi > 0 ? ', pasien asuransi ' . Fmt::pct($asuransi, 2) : '') . '.');
        })->all();
    }

    private static function tindakanTerlaris(array $d): array
    {
        return self::bestSellers($d, [
            ['tindakan', 'medis', 'Tindakan medis', 'x'],
            ['tindakan', 'vaksin', 'Vaksin', 'x'],
            ['tindakan', 'slimming', 'Slimming', 'x'],
        ], 'tindakan');
    }

    private static function labTerlaris(array $d): array
    {
        $lines = self::bestSellers($d, [['lab', null, 'Pemeriksaan lab', 'x']], 'pemeriksaan lab');

        // Each clinic's most requested examination (by count), when more than one clinic has lab
        $leaders = collect($d['clinics'])
            ->map(fn ($c) => ['klinik' => $c['klinik'], 'item' => collect($c['sections'][0]['groups'][0]['items'] ?? [])->sortByDesc('qty')->first()])
            ->filter(fn ($x) => $x['item']);
        if ($leaders->count() > 1) {
            $lines[] = self::info('Paling sering diminta: ' . $leaders->map(fn ($x) => e($x['klinik']->nama) . ' — ' . self::b($x['item']->name) . ' (' . Fmt::num($x['item']->qty) . 'x)')->implode('; ') . '.');
        }

        return $lines;
    }

    private static function obatTerlaris(array $d): array
    {
        return self::bestSellers($d, [
            ['obat', 'obat', 'Obat', ' terjual'],
            ['obat', 'produk', 'Produk', ' terjual'],
            ['obat', 'lainnya', 'Lainnya', ' terjual'],
        ], 'obat atau produk');
    }

    /**
     * Best-seller widgets: the overall number one of each list (over all clinics) plus a warning for each
     * clinic that sold nothing. $lists: [category, jenis|null, label, unit].
     */
    private static function bestSellers(array $d, array $lists, string $nothing): array
    {
        if (!$d['hasItems']) {
            return [];
        }

        $groupItems = fn ($c, $category, $jenis) => collect($c['sections'])
            ->where('category', $category)
            ->flatMap(fn ($s) => collect($s['groups'])->filter(fn ($g) => $jenis === null || ($g['jenis'] ?? null) === $jenis))
            ->flatMap(fn ($g) => $g['items']);

        $lines = collect($d['clinics'])
            ->filter(fn ($c) => $c['klinik']->id !== null && !$c['hasItems'])
            ->map(fn ($c) => self::warn(self::b($c['klinik']->nama) . ' belum menjual ' . $nothing . ' pada periode ini.'))
            ->values()
            ->all();

        foreach ($lists as [$category, $jenis, $label, $unit]) {
            $best = collect($d['clinics'])
                ->flatMap(fn ($c) => $groupItems($c, $category, $jenis)->map(fn ($i) => (object) ['item' => $i, 'klinik' => $c['klinik']]))
                ->sortByDesc(fn ($x) => $x->item->total)
                ->first();

            if ($best) {
                $lines[] = self::info($label . ' terlaris: ' . self::b($best->item->name) . ' di ' . e($best->klinik->nama)
                    . ' (' . Fmt::rp($best->item->total) . ', ' . Fmt::num($best->item->qty) . $unit . ').');
            }
        }

        return $lines;
    }

    /* ---------------------------------------------------------------- Pasien & marketing */

    private static function akuisisiPasien(array $d): array
    {
        if ($d['newCount'] === 0) {
            return [self::info('Belum ada pasien baru pada periode ini.')];
        }

        $source = collect($d['sources'])->sortByDesc('count')->first();
        $lead = collect($d['clinics'])->sortByDesc('count')->first();

        return [
            self::tone($d['trend'], 'Pasien baru ' . self::b(Fmt::num($d['newCount'])) . self::trendText($d['trend'], 'periode sebelumnya')
                . ($lead && $lead['count'] > 0 && count($d['clinics']) > 1 ? ', terbanyak di ' . self::b($lead['klinik']->nama) . ' (' . Fmt::num($lead['count']) . ')' : '') . '.'),
            $source ? self::info('Sumber utama: ' . self::b($source['label']) . ' (' . Fmt::pct($source['pct']) . ' pasien baru).') : null,
            $d['newAvg'] > 0 && $d['oldAvg'] > 0
                ? self::info('Pasien baru belanja rata-rata ' . self::b(Fmt::rpShort($d['newAvg'])) . ', ' . ($d['newAvg'] >= $d['oldAvg'] ? 'lebih tinggi' : 'lebih rendah') . ' dari pasien lama (' . Fmt::rpShort($d['oldAvg']) . ').')
                : null,
        ];
    }

    private static function omsetMarketing(array $d): array
    {
        if (!$d['mapped']) {
            return [];
        }
        if ($d['total'] <= 0) {
            return [self::info('Belum ada omset dari referral Marketing & Sales pada periode ini.')];
        }

        $source = collect($d['sources'])->first();

        return [
            self::tone($d['trend'], 'Marketing & Sales menghasilkan ' . self::b(Fmt::rp($d['total'])) . ' atau ' . self::b(Fmt::pct($d['share'])) . ' dari omset' . self::trendText($d['trend'], 'periode sebelumnya') . '.'),
            $source ? self::info('Sumber terbesar: ' . self::b($source['label']) . ' (' . Fmt::pct($source['pct']) . ').') : null,
        ];
    }

    private static function kepuasanPasien(array $d): array
    {
        if ($d['total'] === 0) {
            return [];
        }

        $low = collect($d['clinics'])->filter(fn ($c) => $c['total'] > 0)->sortBy('avg')->first();
        $avgText = 'Rata-rata rating ' . self::b(Fmt::num($d['avg'], 2) . ' / 5') . ' dari ' . Fmt::num($d['total']) . ' survei; ' . Fmt::pct($d['puasPct']) . ' pasien puas.';

        return [
            $d['avg'] >= 4 ? self::good($avgText) : ($d['avg'] >= 3 ? self::warn($avgText) : self::crit($avgText)),
            $d['tidakPuas'] > 0 ? self::crit(self::b(Fmt::num($d['tidakPuas'])) . ' pasien memberi rating 1–2, tindak lanjuti keluhannya.') : null,
            $d['keluhanCount'] > 0 && $d['tidakPuas'] === 0 ? self::warn(self::b(Fmt::num($d['keluhanCount'])) . ' keluhan tertulis perlu dibaca.') : null,
            $low && count($d['clinics']) > 1 ? self::info('Rating terendah di ' . self::b($low['klinik']->nama) . ' (' . Fmt::num($low['avg'], 2) . ').') : null,
        ];
    }

    private static function kinerjaDokter(array $d): array
    {
        if ($d['total'] <= 0) {
            return [];
        }

        $all = collect($d['clinics'])->flatMap(fn ($c) => collect($c['rows'])->map(fn ($r) => (object) ['row' => $r, 'klinik' => $c['klinik']]));
        $top = $all->sortByDesc(fn ($x) => $x->row->total)->first();
        $down = $all->filter(fn ($x) => $x->row->trend['dir'] === 'down')->sortByDesc(fn ($x) => $x->row->total)->first();

        return [
            $top ? self::info('Omset tertinggi: ' . self::b($top->row->nama) . ' (' . e($top->klinik->nama) . ') ' . Fmt::rp($top->row->total) . ' dari ' . Fmt::num($top->row->patients) . ' pasien.') : null,
            $down ? self::warn(self::b($down->row->nama) . ' turun ' . $down->row->trend['label'] . ' dibanding periode sebelumnya.') : null,
            self::info('Total omset dokter ' . self::b(Fmt::rp($d['total'])) . '.'),
        ];
    }

    private static function pasien(array $d): array
    {
        $all = $d['all'];
        if ($all['patients'] === 0) {
            return [];
        }

        // Per clinic: patients, spend, the largest age group and where most of them live
        $lines = collect($d['clinics'])
            ->filter(fn ($c) => $c['klinik']->id !== null && $c['patients'] > 0)
            ->map(function ($c) {
                $age = collect($c['ages'])->sortByDesc('count')->first();
                $area = $c['areas'][Wilayah::DEFAULT_LEVEL][0] ?? null;

                return self::info(self::b($c['klinik']->nama) . ': ' . Fmt::num($c['patients']) . ' pasien'
                    . (($c['hari'] ?? 0) > 0 ? ' (rata-rata ' . Fmt::num($c['pasienPerHari'], 1) . '/hari dari ' . Fmt::num($c['hari']) . ' hari pelayanan)' : '')
                    . ', belanja ' . Fmt::rpShort($c['revenuePerPatient']) . '/pasien'
                    . ($age && $age['count'] > 0 ? ', terbanyak usia ' . self::b($age['label']) . ' (' . Fmt::pct($age['pct']) . ')' : '')
                    . ($area ? ', terbanyak dari ' . self::b($area['label']) . ' (' . Fmt::pct($area['pct'], $area['pct'] < 1 ? 1 : 0) . ')' : '') . '.');
            })
            ->values()
            ->all();

        $noWilayah = Fmt::share($all['noWilayah'], $all['patients']);
        if ($noWilayah >= 30) {
            array_unshift($lines, self::warn(self::b(Fmt::pct($noWilayah)) . ' pasien belum punya data kelurahan/desa, jadi sebaran wilayah belum lengkap.'));
        }

        return $lines;
    }

    private static function retensiPasien(array $d): array
    {
        $clinics = collect($d['clinics'])->filter(fn ($c) => $c['klinik']->id !== null);
        if ($clinics->sum('periodPatients') === 0 && $clinics->sum('atRisk') === 0) {
            return [];
        }

        $withRet = $clinics->filter(fn ($c) => $c['retention90'] !== null);
        $best = $withRet->sortByDesc('retention90')->first();
        $worst = $withRet->sortBy('retention90')->first();
        $atRisk = $clinics->sum('atRisk');

        return [
            $clinics->sum('periodPatients') > 0
                ? self::info(self::b(Fmt::pct(Fmt::share($clinics->sum('returning'), $clinics->sum('periodPatients')))) . ' pasien periode ini adalah pasien kembali.')
                : null,
            $best && $worst && $best !== $worst
                ? self::info('Retensi 90 hari terbaik di ' . self::b($best['klinik']->nama) . ' (' . Fmt::pct($best['retention90']) . '), terendah di ' . self::b($worst['klinik']->nama) . ' (' . Fmt::pct($worst['retention90']) . ').')
                : null,
            $atRisk > 0 ? self::warn(self::b(Fmt::num($atRisk)) . ' pasien tidak kembali 6–12 bulan; kandidat untuk di-follow up.') : null,
        ];
    }

    /* ---------------------------------------------------------------- Organisasi & Kos */

    private static function employee(array $d): array
    {
        $soon = collect($d['contracts'])->filter(fn ($c) => $c->days <= 7);

        return [
            $soon->isNotEmpty() ? self::crit('Kontrak segera berakhir (≤ 7 hari): ' . self::list($soon->pluck('nama')->all(), true) . '.') : null,
            $d['contractCount'] > $soon->count()
                ? self::warn(self::b(Fmt::num($d['contractCount'] - $soon->count())) . ' kontrak lain berakhir dalam ' . $d['contractDays'] . ' hari, siapkan perpanjangan.')
                : null,
            $d['contractCount'] === 0 ? self::good('Tidak ada kontrak yang berakhir dalam ' . $d['contractDays'] . ' hari.') : null,
            self::info(self::b(Fmt::num($d['count'])) . ' karyawan aktif' . ($d['joinerCount'] > 0 ? ', ' . Fmt::num($d['joinerCount']) . ' masuk pada periode ini' : '') . '.'),
        ];
    }

    private static function dailyJournal(array $d): array
    {
        if ($d['total'] === 0) {
            return [];
        }

        $who = $d['mode'] === 'team' ? 'Tim' : 'Anda';

        return [
            $d['overdue'] > 0 ? self::crit(self::b(Fmt::num($d['overdue'])) . ' task lewat deadline, selesaikan atau jadwalkan ulang.') : null,
            $d['progress'] >= 80
                ? self::good($who . ' sudah menyelesaikan ' . self::b(Fmt::pct($d['progress'])) . ' task (' . Fmt::num($d['done']) . ' dari ' . Fmt::num($d['total']) . ').')
                : self::info($who . ' baru menyelesaikan ' . self::b(Fmt::pct($d['progress'])) . ' task (' . Fmt::num($d['done']) . ' dari ' . Fmt::num($d['total']) . ').'),
        ];
    }

    private static function ulangTahun(array $d): array
    {
        $today = collect($d['people'])->where('days', 0);

        return $today->isNotEmpty()
            ? [self::good('Hari ini ulang tahun ' . self::list($today->pluck('nama')->all(), true) . '. Jangan lupa beri ucapan.')]
            : [];
    }

    private static function sewaKos(array $d): array
    {
        $soon = collect($d['expiring'])->where('extended', false);

        return [
            !empty($d['overdue']) ? self::crit(self::b(Fmt::num(count($d['overdue']))) . ' penyewa sudah lewat masa sewa dan belum perpanjang; hubungi hari ini.') : null,
            $soon->isNotEmpty() ? self::warn(self::b(Fmt::num($soon->count())) . ' sewa habis dalam ' . $d['daysAhead'] . ' hari dan belum diperpanjang.') : null,
            $d['receivable'] > 0 ? self::warn('Piutang sewa ' . self::b(Fmt::rp($d['receivable'])) . ' dari ' . Fmt::num($d['unpaidCount']) . ' transaksi.') : null,
            self::info('Okupansi ' . self::b($d['occupancy'] . '%') . '.'),
        ];
    }

    private static function ringkasanKos(array $d): array
    {
        return [
            self::info('Okupansi ' . self::b($d['occupancy'] . '%') . ' (' . $d['filled'] . ' dari ' . $d['totalRooms'] . ' kamar).'),
            ($d['trxCount'] ?? 0) > 0
                ? self::info(self::b(Fmt::num($d['trxCount'])) . ' transaksi sewa periode ini: '
                    . self::list(collect($d['byDuration'])->where('count', '>', 0)->map(fn ($r) => Fmt::num($r['count']) . ' ' . mb_strtolower($r['label']))->all())
                    . (($top = collect($d['byCategory'])->where('count', '>', 0)->first()) ? '; terbanyak ' . e($top['label']) . ' (' . Fmt::num($top['count']) . ')' : '') . '.')
                : null,
            $d['net'] < 0
                ? self::warn('Kas keluar lebih besar dari kas masuk; selisih ' . self::b('−' . Fmt::rp(abs($d['net']))) . '.')
                : ($d['cashIn'] > 0 ? self::good('Kas bersih periode ini ' . self::b(Fmt::rp($d['net'])) . self::trendText($d['cashInTrend'], 'periode lalu', 'kas masuk') . '.') : null),
            empty($d['attention'])
                ? self::good('Tidak ada sewa lewat, tagihan, atau perawatan yang tertunda.')
                : self::warn('Perlu tindakan: ' . self::list(collect($d['attention'])->map(fn ($a) => $a['count'] . ' ' . mb_strtolower($a['title']))->all()) . '.'),
        ];
    }

    /* ---------------------------------------------------------------- helpers */

    private static function line(string $tone, string $html): array
    {
        return ['tone' => $tone, 'html' => $html];
    }

    private static function good(string $html): array { return self::line('good', $html); }
    private static function warn(string $html): array { return self::line('warning', $html); }
    private static function crit(string $html): array { return self::line('critical', $html); }
    private static function info(string $html): array { return self::line('info', $html); }

    /** Good when the trend is good, warning when bad, info otherwise. */
    private static function tone(array $trend, string $html): array
    {
        return self::line(match ($trend['good']) { true => 'good', false => 'warning', default => 'info' }, $html);
    }

    private static function b(string $text): string
    {
        return '<strong>' . e($text) . '</strong>';
    }

    /** ", naik 12,5% dari kemarin" / ", sama dengan kemarin" / "" when there is nothing to compare. */
    private static function trendText(array $trend, string $versus, ?string $subject = null): string
    {
        $subject = $subject ? $subject . ' ' : '';

        return match ($trend['dir']) {
            'up' => ', ' . $subject . 'naik ' . self::b($trend['label']) . ' dari ' . e($versus),
            'down' => ', ' . $subject . 'turun ' . self::b($trend['label']) . ' dari ' . e($versus),
            'flat' => ', ' . $subject . 'sama dengan ' . e($versus),
            default => '',
        };
    }

    /** "A, B dan C" (escaped; $bold wraps each name in <strong>). */
    private static function list(array $items, bool $bold = false): string
    {
        $items = array_map(fn ($i) => $bold ? self::b((string) $i) : e((string) $i), array_values($items));
        $last = array_pop($items);

        return $items ? implode(', ', $items) . ' dan ' . $last : (string) $last;
    }
}
