{{-- tab Analitik of Content Plan: performa konten Instagram per periode --}}
@unless($insightEnabled)
    <div class="alert alert-warning">Tabel insight belum ada. Jalankan <code>php artisan migrate</code>.</div>
@endunless

<div class="card pl-filter-card"><div class="card-body pl-filterbar cp-filterbar">
    <div class="btn-group btn-group-sm cp-scroll-x" id="caRange" role="group" aria-label="Periode">
        <button type="button" class="btn btn-outline-primary" data-range="7">7 hari</button>
        <button type="button" class="btn btn-outline-primary" data-range="30">30 hari</button>
        <button type="button" class="btn btn-outline-primary" data-range="90">90 hari</button>
        <button type="button" class="btn btn-outline-primary" data-range="month">Bulan ini</button>
        <button type="button" class="btn btn-outline-primary" data-range="lastmonth">Bulan lalu</button>
        <button type="button" class="btn btn-outline-primary" data-range="custom" title="Pilih tanggal" aria-label="Pilih tanggal"><i class="far fa-calendar-alt"></i></button>
    </div>
    <span class="ca-dates" id="caDates">
        <input type="date" class="form-control form-control-sm" id="caStart" aria-label="Dari">
        <span class="wf-muted">–</span>
        <input type="date" class="form-control form-control-sm" id="caEnd" aria-label="Sampai">
    </span>
    <select class="form-control form-control-sm pl-select" id="caBrand" aria-label="Klinik">
        <option value="">Semua klinik</option>
        @foreach($brands as $b)<option value="{{ $b['value'] }}">{{ $b['label'] }}</option>@endforeach
    </select>
    <select class="form-control form-control-sm pl-select" id="caPilar" aria-label="Pilar">
        <option value="">Semua pilar</option>
        @foreach($kontenPilar as $p)<option value="{{ $p }}">{{ $p }}</option>@endforeach
    </select>
    <select class="form-control form-control-sm pl-select" id="caJenis" aria-label="Jenis konten">
        <option value="">Semua jenis</option>
        @foreach($jenisKonten as $j)<option value="{{ $j }}">{{ $j }}</option>@endforeach
    </select>
</div></div>

<div class="ca-note" id="caPeriod"></div>

<div id="caBody">
    {{-- KONTEN --}}
    <div>
        {{-- the figures, and beside them the followers they have to be read against --}}
        <div class="row ca-row ca-top">
            <div class="col-lg-8" id="caKpisCol"><div class="pk-kpis" id="caKpis" aria-live="polite"></div></div>
            <div class="col-lg-4 order-first order-lg-last" id="caBase" style="display:none">
                <div class="card ca-card">
                    <div class="ca-card-head"><h6 class="ca-card-title">Followers</h6><strong class="ca-base-total" id="caBaseTotal"></strong></div>
                    <div id="caBaseList"></div>
                    <p class="ca-note mb-0" id="caUnlinked"></p>
                </div>
            </div>
        </div>

        <div class="row ca-row">
            <div class="col-lg-8">
                <div class="card ca-card">
                    <div class="ca-card-head"><h6 class="ca-card-title">Views baru per hari</h6></div>
                    <p class="ca-story" id="caTrendStory"></p>
                    <div class="ca-chart" id="caTrend"></div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card ca-card">
                    <div class="ca-card-head"><h6 class="ca-card-title">Sorotan periode ini</h6></div>
                    <div id="caHighlights"></div>
                </div>
            </div>
        </div>

        <div class="card ca-card">
            <div class="ca-card-head">
                <h6 class="ca-card-title">Peringkat konten</h6>
                <label class="ca-only"><input type="checkbox" id="caOnlyNew" checked> Hanya yang tayang di periode ini</label>
            </div>
            <div class="table-responsive"><table class="pk-dt ca-table" id="caTable"></table></div>
        </div>

        <div class="row ca-row">
            <div class="col-lg-6">
                <div class="card ca-card">
                    <div class="ca-card-head">
                        <h6 class="ca-card-title">Waktu tayang terbaik</h6>
                        <div class="btn-group btn-group-sm" id="caTimeBy" role="group" aria-label="Per jam atau per hari">
                            <button type="button" class="btn btn-outline-primary active" data-by="slots">Jam</button>
                            <button type="button" class="btn btn-outline-primary" data-by="days">Hari</button>
                        </div>
                        <span class="ca-note">Rata-rata views 3 hari pertama, konten 90 hari terakhir</span>
                    </div>
                    <p class="ca-story" id="caTimeStory"></p>
                    <div id="caTime"></div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card ca-card">
                    <div class="ca-card-head">
                        <h6 class="ca-card-title">Performa per kelompok</h6>
                        <div class="btn-group btn-group-sm" id="caGroup" role="group" aria-label="Kelompok">
                            <button type="button" class="btn btn-outline-primary active" data-group="pilar">Pilar</button>
                            <button type="button" class="btn btn-outline-primary" data-group="jenis">Jenis</button>
                            <button type="button" class="btn btn-outline-primary" data-group="brand">Klinik</button>
                        </div>
                        <span class="ca-note">Rata-rata konten yang tayang di periode ini</span>
                    </div>
                    <div id="caBreakdown"></div>
                </div>
            </div>
        </div>
    </div>

    {{-- FOLLOWERS per clinic (each clinic = its connected Instagram account) --}}
    <div>
        <div class="card ca-card" id="caFollowersCard">
            <div class="ca-card-head"><h6 class="ca-card-title">Perkembangan followers</h6><span class="ca-note">Per akun Instagram, tidak ikut filter klinik, pilar dan jenis</span></div>
            <div class="ca-clinics" id="caClinics"></div>

            <div id="caFollowerDetail" class="ca-fdetail">
                <div class="ca-fdetail-title" id="caFollowerTitle"></div>
                <p class="ca-story" id="caFollowerStory"></p>
                <div id="caFollowerData">
                    <div class="pk-kpis" id="caFollowerKpis"></div>
                    <div class="ca-subtitle">Jumlah followers per hari</div>
                    <div class="ca-chart" id="caFollowerChart"></div>
                    <div class="ca-legend"><span><i class="line"></i>Jumlah followers</span><span><i class="est"></i>Perkiraan (hari tanpa update)</span><span><i class="post"></i>Ada konten tayang (arahkan kursor untuk judulnya)</span></div>
                    <div id="caFollowBox">
                        <div class="ca-subtitle mt-4">Follow &amp; berhenti follow per hari</div>
                        <div class="ca-chart" id="caFollowChart"></div>
                        <div class="ca-legend"><span><i class="new"></i>Mulai follow</span><span><i class="unf"></i>Berhenti follow</span></div>
                    </div>
                    <div id="caDemoBox">
                        <div class="ca-subtitle mt-4">Siapa followers-nya?</div>
                        <p class="ca-story" id="caDemoStory"></p>
                        <div class="ca-demo" id="caDemo"></div>
                    </div>
                    <p class="ca-note mt-3 mb-0" id="caFollowerMissing"></p>
                </div>
            </div>
        </div>
    </div>

    {{-- TIM --}}
    <div>
        <div class="card ca-card">
            <div class="ca-card-head"><h6 class="ca-card-title">Content creator</h6><span class="ca-note">PIC konten, semua klinik. Panah = dibanding periode sebelumnya</span></div>
            <div class="table-responsive"><table class="pk-dt ca-table" id="caCreators"></table></div>
        </div>
        <div class="card ca-card">
            <div class="ca-card-head"><h6 class="ca-card-title">Designer</h6></div>
            <div class="table-responsive"><table class="pk-dt ca-table" id="caDesigners"></table></div>
        </div>
        <p class="ca-note">Tepat waktu = tayang paling lambat 30 menit dari jadwal. Tepat deadline = designer menandai <em>Selesai dikerjakan</em> paling lambat di hari deadline.
            Lama pengerjaan = dari <em>Mulai kerjakan</em> sampai pertama kali <em>Selesai dikerjakan</em>. Revisi = jumlah "Revisi masuk" yang dicatat.</p>
        <p class="ca-note" id="caFoot"></p>
    </div>
</div>
