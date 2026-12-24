{{-- Timeline tab of Timeline & Program (index.blade.php) --}}
    <div class="cp-top">
        <div>
            <h4>Timeline</h4>
            <p>Program, campaign, event, promo dan hari penting dalam satu tahun. Klik item untuk detail.</p>
        </div>
        <div class="cp-top-actions flex-wrap">
            @if($canManage)
                <button type="button" class="btn btn-outline-primary cp-install" id="rtAddHari"><i class="fas fa-plus mr-1"></i> Hari Penting</button>
            @endif
            @if($canProgramAdd)
                <a href="{{ url('/marketing/program') }}?new=1" class="btn btn-primary cp-new"><i class="fas fa-plus mr-1"></i> Program</a>
            @endif
        </div>
    </div>

    <div class="card pl-filter-card">
        <div class="card-body pl-filterbar">
            <div class="btn-group btn-group-sm pl-year" role="group" aria-label="Periode">
                <button type="button" class="btn btn-outline-secondary" id="rtPrev" aria-label="Sebelumnya"><i class="fas fa-chevron-left"></i></button>
                <span class="btn btn-outline-secondary disabled pl-year-text" id="rtPeriod"></span>
                <button type="button" class="btn btn-outline-secondary" id="rtNext" aria-label="Berikutnya"><i class="fas fa-chevron-right"></i></button>
            </div>
            <select class="form-control form-control-sm pl-select" id="rtUnit" aria-label="Unit bisnis">
                <option value="">Semua unit</option>
                @foreach($brands as $b)
                    <option value="{{ $b['value'] }}">{{ $b['label'] }}</option>
                @endforeach
            </select>
            <div class="btn-group btn-group-sm" id="rtMode" role="group" aria-label="Tampilan">
                <button type="button" class="btn btn-outline-secondary" data-mode="year">Tahun</button>
                <button type="button" class="btn btn-outline-secondary" data-mode="month">Bulan</button>
                <button type="button" class="btn btn-outline-secondary" data-mode="week">Minggu</button>
            </div>
            <button type="button" class="btn btn-sm btn-outline-secondary" id="rtToday">Hari ini</button>
            <div class="dropdown rt-rows">
                <button type="button" class="btn btn-sm btn-outline-secondary" id="rtRowsBtn" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"><span>Baris</span><i class="fas fa-chevron-down" aria-hidden="true"></i></button>
                <div class="dropdown-menu dropdown-menu-right rt-rows-menu" id="rtRows" aria-labelledby="rtRowsBtn"></div>
            </div>
        </div>
    </div>

    <div class="rt-scroll"><div class="rt-grid" id="rtTimeline"><div class="wf-empty">Memuat…</div></div></div>

    <div class="rt-legend">
        @foreach($brands as $b)
            <span><i style="background:{{ $b['color'] }}"></i>{{ $b['label'] }}</span>
        @endforeach
        <span><i style="background:#64748b"></i>Semua unit</span>
        <span><i class="is-draft"></i>Belum disetujui</span>
        <details class="rt-help">
            <summary>Cara pakai</summary>
            <ul>
                <li>Klik item untuk melihat detailnya.</li>
                <li>Klik nama bulan untuk melihat per hari.</li>
                <li>Klik tempat kosong di sebuah baris untuk menambah item di tanggal itu. Di tampilan bulan dan minggu, klik angka tanggal untuk semua pilihan.</li>
                <li>Arahkan kursor ke musim untuk melihat rentangnya di semua baris, klik untuk keterangannya.</li>
                <li>Promo mengikuti unit campaign atau event-nya.</li>
            </ul>
        </details>
    </div>

    <div class="rt-att" id="rtAttention"></div>

{{-- Konten of a period with engagement (from the Konten row) --}}
<div class="modal fade wf-modal" id="rtKonten" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="rtKontenTitle">Konten</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body" id="rtKontenBody"></div>
            <div class="modal-footer">
                <small class="wf-muted mr-auto">Engagement = snapshot insight Instagram terakhir tiap konten (klik "Update insight" di Content Plan untuk memperbarui). ER = (like + komentar + simpan + share) ÷ reach.</small>
                <a class="btn btn-light" id="rtKontenOpenCp" href="{{ url('/marketing/content-plan') }}">Buka Content Plan</a>
                <a class="btn btn-primary" id="rtKontenNew" href="#"><i class="fas fa-plus mr-1"></i>Buat konten</a>
            </div>
        </div>
    </div>
</div>

{{-- Detail --}}
<div class="modal fade wf-modal" id="rtDetail" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="rtDetailTitle"></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body" id="rtDetailBody"></div>
            <div class="modal-footer wf-actions" id="rtDetailActions"></div>
        </div>
    </div>
</div>

@if($canManage)
{{-- Tambah / Edit hari penting & musim (saved as Hari Penting) --}}
<div class="modal fade wf-modal" id="rtForm" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">
            <form id="rtFormEl" autocomplete="off">
            <div class="modal-header">
                <h5 class="modal-title" id="rtFormTitle">Tambah</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id">
                <div class="form-row">
                    <div class="form-group col-12">
                        <label for="rtTitle">Judul <span class="text-danger">*</span></label>
                        <input type="text" id="rtTitle" name="title" class="form-control" required maxlength="255" placeholder="mis. Hari Ibu, Hari Kesehatan Gigi Nasional, Ulang Tahun Klinik">
                    </div>
                    <div class="form-group col-12">
                        <label>Kategori <span class="text-danger">*</span></label>
                        <div class="rt-kat-pick">
                            @foreach($kategori as $nama => $warna)
                                @php [$kr, $kg, $kb] = sscanf($warna, '#%02x%02x%02x'); @endphp
                                <label class="rt-kat" style="--k:{{ $warna }};--kt:rgba({{ $kr }},{{ $kg }},{{ $kb }},.16)">
                                    <input type="radio" name="kategori" value="{{ $nama }}" required>
                                    <span>{{ $nama }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="rtStart">Tanggal Mulai <span class="text-danger">*</span></label>
                        <input type="date" id="rtStart" name="start_date" class="form-control" required>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="rtEnd">Tanggal Selesai <small class="wf-muted">(opsional)</small></label>
                        <input type="date" id="rtEnd" name="end_date" class="form-control">
                    </div>
                    <div class="form-group col-md-4">
                        <label for="rtBrand">Klinik</label>
                        <select id="rtBrand" name="brand" class="form-control">
                            <option value="">Semua klinik</option>
                            @foreach($brands as $b)
                                <option value="{{ $b['value'] }}">{{ $b['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="rtIngat">Ingatkan</label>
                        <div class="input-group">
                            <div class="input-group-prepend"><span class="input-group-text">H-</span></div>
                            <input type="number" id="rtIngat" name="ingatkan_hari" class="form-control" min="0" max="90" value="7">
                        </div>
                    </div>
                    <div class="form-group col-md-8 d-flex align-items-center">
                        <div class="custom-control custom-switch mt-3">
                            <input type="checkbox" class="custom-control-input" name="berulang_tahunan" id="rtBerulang" value="1">
                            <label class="custom-control-label" for="rtBerulang">Berulang tiap tahun</label>
                        </div>
                    </div>
                    <div class="form-group col-12 mb-0">
                        <label for="rtDesc">Keterangan</label>
                        <textarea id="rtDesc" name="description" class="form-control" rows="3" maxlength="5000" placeholder="mis. alasan, atau layanan yang cocok di periode ini"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary" id="rtSave">Simpan</button>
            </div>
            </form>
        </div>
    </div>
</div>
@endif
