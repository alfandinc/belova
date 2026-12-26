@php
    use App\Support\Dashboard\Fmt;
    $data = $widget->data;
    // Content Plan (tab Analitik) is behind the marketing route group: link only for those roles
    $canOpen = auth()->user()?->hasAnyRole(['Marketing', 'Admin', 'Beautician', 'Finance', 'Perawat', 'Pendaftaran']);
    $href = $canOpen ? url('/marketing/content-plan?tab=analitik') : null;
    $followerTrend = function (?array $f) {
        if (!$f || $f['growth'] === null) {
            return null;
        }
        if ($f['growth'] === 0) {
            return ['dir' => 'flat', 'label' => '0', 'good' => null];
        }

        return [
            'dir' => $f['growth'] > 0 ? 'up' : 'down',
            'label' => ($f['growth'] > 0 ? '+' : '−') . Fmt::num(abs($f['growth']))
                . ($f['change'] !== null ? ' (' . Fmt::pct(abs($f['change']), 2) . ')' : ''),
            'good' => $f['growth'] > 0,
        ];
    };
    $signed = fn ($n) => $n === null ? null : (($n > 0 ? '+' : ($n < 0 ? '−' : '')) . Fmt::num(abs($n)));
@endphp

<x-dash.card :widget="$widget" :subtitle="($data['periodLabel'] ?? '') . ' · Instagram'" :href="$href" href-label="Buka Analitik">
    @if (!$data['enabled'])
        <x-dash.empty icon="instagram" title="Insight Instagram belum aktif"
            text="Tabel insight belum ada di server ini (perlu php artisan migrate)." />
    @elseif ($data['connected'] === 0 && $data['kpi']['published']['value'] === 0 && $data['kpi']['views']['value'] === 0)
        <x-dash.empty icon="instagram" title="Belum ada akun Instagram terhubung"
            text="Hubungkan akun Instagram klinik di Content Plan (menu Atur) agar followers, views, dan interaksi konten terbaca." />
    @else
        @php $k = $data['kpi']; $f = $data['followers']; @endphp
        <div class="dw-stats">
            <x-dash.stat label="Followers" :value="$f ? Fmt::num($f['value']) : '–'" :trend="$followerTrend($f)" trend-label="periode ini"
                :meta="$f && $f['new'] !== null ? Fmt::num($f['new']) . ' baru · ' . Fmt::num((int) $f['unfollows']) . ' berhenti mengikuti' : ($f ? null : 'belum ada data akun')" />
            <x-dash.stat label="Views" :value="Fmt::num($k['views']['value'])" :trend="$k['views']['trend']" :trend-label="'vs ' . $data['previousLabel']" meta="tambahan views semua konten" />
            <x-dash.stat label="Interaksi" :value="Fmt::num($k['interactions']['value'])" :trend="$k['interactions']['trend']" meta="like, komentar, simpan, bagikan" />
        </div>
        <div class="dw-stats mt-2">
            <x-dash.stat label="Konten terbit" :value="Fmt::num($k['published']['value'])" :trend="$k['published']['trend']"
                :meta="$k['on_time'] !== null ? Fmt::pct($k['on_time']) . ' tepat jadwal' : null" />
            <x-dash.stat label="Rata-rata views" :value="$k['avg_views'] !== null ? Fmt::num($k['avg_views']) : '–'" meta="per konten yang terbit" />
            <x-dash.stat label="Engagement rate" :value="$k['avg_er']['value'] !== null ? Fmt::pct($k['avg_er']['value'], 2) : '–'" :trend="$k['avg_er']['trend']"
                meta="rata-rata konten terbit (reach ≥ 50)" />
        </div>

        <div class="dw-section-label">Per klinik</div>
        <div class="dw-clinics is-columns is-compact">
            @foreach ($data['clinics'] as $c)
                <x-dash.clinic :klinik="$c['klinik']">
                    @if (empty($c['accounts']))
                        <div class="dw-stat-meta">Belum ada akun Instagram terhubung</div>
                    @else
                        <div class="dw-stat-value">{{ $c['followers'] !== null ? Fmt::num($c['followers']) : '–' }}</div>
                        <div class="dw-stat-meta">
                            followers{{ $c['growth'] !== null ? ' · ' . $signed($c['growth']) . ' periode ini' : '' }}
                        </div>
                        <div class="dw-stat-meta">
                            @foreach ($c['accounts'] as $a)
                                {{ '@' . $a['username'] }}@if (!$loop->last), @endif
                            @endforeach
                        </div>
                        @foreach ($c['accounts'] as $a)
                            @if ($a['error'])
                                <div class="mt-1"><x-dash.pill tone="warning" title="{{ $a['error'] }}">{{ '@' . $a['username'] }}: gagal update</x-dash.pill></div>
                            @endif
                        @endforeach
                    @endif
                    <div class="dw-stat-meta mt-1">
                        {{ Fmt::num($c['kpi']['views']['value']) }} views
                        · {{ Fmt::num($c['kpi']['published']['value']) }} konten terbit
                        @if ($c['kpi']['avg_er']['value'] !== null)
                            · ER {{ Fmt::pct($c['kpi']['avg_er']['value'], 2) }}
                        @endif
                    </div>
                    <x-dash.delta :trend="$c['kpi']['views']['trend']" label="views vs periode lalu" />
                </x-dash.clinic>
            @endforeach
        </div>
        <p class="dw-note">Konten untuk beberapa klinik dihitung di setiap kliniknya, jadi jumlah per klinik bisa lebih besar dari total.</p>

        <div class="dw-section-label">Konten dengan views terbanyak</div>
        @if (empty($data['top']))
            <p class="dw-note mt-0">Belum ada views konten yang tercatat pada periode ini.</p>
        @else
            <table class="dw-rank">
                <thead>
                    <tr>
                        <th class="dw-rank-no">#</th>
                        <th>Konten</th>
                        <th class="dw-rank-val">Views</th>
                        <th class="dw-rank-qty">ER</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($data['top'] as $row)
                        <tr>
                            <td class="dw-rank-no">{{ $loop->iteration }}</td>
                            <td class="dw-rank-name" title="{{ $row['judul'] }}">
                                {{ $row['judul'] }}
                                <div class="dw-stat-meta">{{ collect([$row['brand'] ?: null, $row['tanggal'] ? 'terbit ' . $row['tanggal'] : null])->filter()->implode(' · ') }}</div>
                            </td>
                            <td class="dw-rank-val" title="Total {{ Fmt::num($row['views']) }} views">{{ Fmt::num($row['views_gain']) }}</td>
                            <td class="dw-rank-qty">{{ $row['er'] !== null ? Fmt::pct($row['er'], 2) : '–' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    @endif

    @if (!empty($data['lastUpdate']))
        <x-slot:footer>Insight terakhir diambil {{ $data['lastUpdate'] }}</x-slot:footer>
    @endif
</x-dash.card>
