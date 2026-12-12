@extends('layouts.bcl.app')

@section('title', 'Router WiFi')

@section('pagecss')
<style>
    .rw-status { display: flex; flex-wrap: wrap; gap: 6px 16px; align-items: center; font-size: 13px; }
    .rw-status .rw-dot { display: inline-block; width: 9px; height: 9px; border-radius: 50%; background: var(--bcl-warn); margin-right: 6px; }
    .rw-status.is-ok .rw-dot { background: var(--bcl-good); }
    .rw-status.is-bad .rw-dot { background: var(--bcl-bad); }
    .rw-tabs .nav-link { padding: 6px 12px; }
    .rw-toolbar { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin-bottom: 10px; }
    .rw-toolbar .form-control { max-width: 220px; }
    .rw-actions { white-space: nowrap; }
    .rw-actions .btn { margin: 1px 0; }
    .rw-pass { font-family: monospace; }
    .rw-muted { color: var(--bcl-muted, #8a94a6); font-size: 12px; }
    .rw-table td, .rw-table th { vertical-align: middle; }
</style>
@endsection

@section('bcl-content')
<div class="page-title-box d-flex flex-wrap align-items-center justify-content-between" style="gap: 10px;">
    <div>
        <h4 class="page-title mb-0">Router WiFi</h4>
        <span>Atur user hotspot, password, kecepatan dan WiFi langsung di router MikroTik.</span>
    </div>
    <div class="rw-status" id="rw_status">
        <span><span class="rw-dot"></span><span id="rw_status_text">{{ $configured ? 'Menghubungkan ke router...' : 'Router belum diatur' }}</span></span>
    </div>
</div>
@include('bcl.partials.subnav', ['group' => 'settings'])

@unless($configured)
<div class="card">
    <div class="card-body">
        <h6 class="mt-0">Router belum diatur</h6>
        <p class="mb-2">Isi data koneksi router di file <code>.env</code> server Belova, lalu jalankan <code>php artisan config:cache</code>:</p>
<pre class="mb-2">MIKROTIK_HOST=192.168.40.1
MIKROTIK_PORT=8788
MIKROTIK_USER=...
MIKROTIK_PASSWORD=...
MIKROTIK_KOS_SSID=   (nama WiFi kos, opsional)</pre>
        <p class="rw-muted mb-0">Router hanya menerima login API dari IP server (WinBox: IP &gt; Services &gt; api &gt; Available From).</p>
    </div>
</div>
@else
<div class="card">
    <div class="card-body">
        <ul class="nav nav-tabs rw-tabs mb-3" role="tablist">
            <li class="nav-item"><a class="nav-link active" data-toggle="tab" href="#tab_users" data-load="users">User Hotspot</a></li>
            <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab_profiles" data-load="profiles">Profil Kecepatan</a></li>
            <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab_active" data-load="active">Sedang Online</a></li>
            <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab_queues" data-load="queues">Batas Kecepatan Jaringan</a></li>
            <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab_ssid" data-load="ssid">SSID &amp; Password WiFi</a></li>
            <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab_logs" data-load="logs">Log</a></li>
        </ul>

        <div class="tab-content">
            {{-- ===================================================== users --}}
            <div class="tab-pane fade show active" id="tab_users">
                <div class="rw-toolbar">
                    <select class="form-control form-control-sm" id="users_server"><option value="">Semua server</option></select>
                    <input type="search" class="form-control form-control-sm" id="users_search" placeholder="Cari user / kamar / komentar">
                    <button class="btn btn-sm btn-outline-secondary" data-reload="users"><i data-feather="refresh-cw" class="icon-xs"></i> Muat ulang</button>
                    <button class="btn btn-sm btn-outline-danger ml-auto" id="btn_bulk"><i data-feather="key" class="icon-xs"></i> Ganti Password Massal</button>
                    <button class="btn btn-sm btn-primary" id="btn_user_add"><i data-feather="plus" class="icon-xs"></i> Tambah User</button>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover rw-table mb-0">
                        <thead><tr><th>User</th><th>Server</th><th>Kamar</th><th>Password</th><th>Profil / Kecepatan</th><th>Status</th><th>Pemakaian</th><th>Komentar</th><th class="text-right">Aksi</th></tr></thead>
                        <tbody id="users_body"><tr><td colspan="9" class="text-center rw-muted">Memuat...</td></tr></tbody>
                    </table>
                </div>
            </div>

            {{-- ===================================================== profiles --}}
            <div class="tab-pane fade" id="tab_profiles">
                <div class="rw-toolbar">
                    <span class="rw-muted">Kecepatan setiap user hotspot mengikuti profilnya. Ubah profil di sini, semua user dengan profil itu ikut berubah.</span>
                    <button class="btn btn-sm btn-outline-secondary ml-auto" data-reload="profiles"><i data-feather="refresh-cw" class="icon-xs"></i> Muat ulang</button>
                    <button class="btn btn-sm btn-primary" id="btn_profile_add"><i data-feather="plus" class="icon-xs"></i> Tambah Profil</button>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover rw-table mb-0">
                        <thead><tr><th>Profil</th><th>Upload</th><th>Download</th><th>Rate limit (router)</th><th>Perangkat / user</th><th>Dipakai</th><th class="text-right">Aksi</th></tr></thead>
                        <tbody id="profiles_body"></tbody>
                    </table>
                </div>
            </div>

            {{-- ===================================================== active --}}
            <div class="tab-pane fade" id="tab_active">
                <div class="rw-toolbar">
                    <input type="search" class="form-control form-control-sm" id="active_search" placeholder="Cari user / IP / MAC">
                    <span class="rw-muted" id="active_count"></span>
                    <button class="btn btn-sm btn-outline-secondary ml-auto" data-reload="active"><i data-feather="refresh-cw" class="icon-xs"></i> Muat ulang</button>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover rw-table mb-0">
                        <thead><tr><th>User</th><th>Kamar</th><th>Server</th><th>IP</th><th>MAC</th><th>Lama online</th><th>Pemakaian</th><th class="text-right">Aksi</th></tr></thead>
                        <tbody id="active_body"></tbody>
                    </table>
                </div>
            </div>

            {{-- ===================================================== queues --}}
            <div class="tab-pane fade" id="tab_queues">
                <div class="rw-toolbar">
                    <input type="search" class="form-control form-control-sm" id="queues_search" placeholder="Cari nama / IP / MAC">
                    <div class="form-check mb-0">
                        <input type="checkbox" class="form-check-input" id="queues_hide_single" checked>
                        <label class="form-check-label" for="queues_hide_single">Sembunyikan queue per perangkat</label>
                    </div>
                    <span class="rw-muted" id="queues_count"></span>
                    <button class="btn btn-sm btn-outline-secondary ml-auto" data-reload="queues"><i data-feather="refresh-cw" class="icon-xs"></i> Muat ulang</button>
                </div>
                <p class="rw-muted">Simple Queue dibaca router dari atas ke bawah. Tipe <b>PCQ</b> membagi rata kecepatan ke setiap perangkat di jaringan itu. Queue otomatis dari hotspot tidak ditampilkan.</p>
                <div class="table-responsive">
                    <table class="table table-sm table-hover rw-table mb-0">
                        <thead><tr><th>Nama</th><th>Target</th><th>Parent</th><th>Upload</th><th>Download</th><th>Tipe</th><th>Asal</th><th>Status</th><th class="text-right">Aksi</th></tr></thead>
                        <tbody id="queues_body"></tbody>
                    </table>
                </div>
            </div>

            {{-- ===================================================== ssid --}}
            <div class="tab-pane fade" id="tab_ssid">
                <div class="rw-toolbar">
                    <span class="rw-muted">Nama WiFi (SSID) dan password dari CAPsMAN. Setelah password diganti, semua perangkat harus login ulang.</span>
                    <button class="btn btn-sm btn-outline-secondary ml-auto" data-reload="ssid"><i data-feather="refresh-cw" class="icon-xs"></i> Muat ulang</button>
                </div>
                <div id="ssid_unavailable" class="alert alert-warning d-none"></div>
                <h6>SSID (Configuration)</h6>
                <div class="table-responsive mb-3">
                    <table class="table table-sm table-hover rw-table mb-0">
                        <thead><tr><th>Konfigurasi</th><th>SSID</th><th>VLAN / Datapath</th><th>Keamanan</th><th>Komentar</th><th class="text-right">Aksi</th></tr></thead>
                        <tbody id="ssid_config_body"></tbody>
                    </table>
                </div>
                <h6>Password WiFi (Security)</h6>
                <div class="table-responsive">
                    <table class="table table-sm table-hover rw-table mb-0">
                        <thead><tr><th>Profil keamanan</th><th>Dipakai SSID</th><th>Password</th><th>Autentikasi</th><th class="text-right">Aksi</th></tr></thead>
                        <tbody id="ssid_security_body"></tbody>
                    </table>
                </div>
            </div>

            {{-- ===================================================== logs --}}
            <div class="tab-pane fade" id="tab_logs">
                <div class="rw-toolbar">
                    <input type="search" class="form-control form-control-sm" id="logs_search" placeholder="Cari user / keterangan">
                    <button class="btn btn-sm btn-outline-secondary" data-reload="logs"><i data-feather="refresh-cw" class="icon-xs"></i> Muat ulang</button>
                    <span class="rw-muted">300 perubahan terakhir. Password tidak pernah dicatat.</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover rw-table mb-0">
                        <thead><tr><th>Waktu</th><th>Oleh</th><th>Target</th><th>Keterangan</th><th>Hasil</th></tr></thead>
                        <tbody id="logs_body"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ===================================================== modal: user --}}
<div class="modal fade" id="md_user" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form class="modal-content" id="form_user">
            <div class="modal-header bg-light">
                <h6 class="modal-title m-0" id="user_title">User Hotspot</h6>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="user_id">
                <div class="form-row">
                    <div class="form-group col-6">
                        <label>Username</label>
                        <input type="text" class="form-control" id="user_name" maxlength="60" autocomplete="off">
                    </div>
                    <div class="form-group col-6">
                        <label>Server hotspot</label>
                        <select class="form-control" id="user_server"></select>
                    </div>
                </div>
                <div class="form-group">
                    <label>Password <small class="rw-muted" id="user_pass_hint"></small></label>
                    <div class="input-group">
                        <input type="text" class="form-control rw-pass" id="user_password" maxlength="60" autocomplete="off">
                        <div class="input-group-append"><button type="button" class="btn btn-outline-secondary" id="btn_user_gen">Acak</button></div>
                    </div>
                </div>
                <div class="form-group form-check" id="user_kick_wrap">
                    <input type="checkbox" class="form-check-input" id="user_kick" checked>
                    <label class="form-check-label" for="user_kick">Putuskan perangkat yang sedang terhubung (harus login lagi dengan password baru)</label>
                </div>
                <div class="form-row">
                    <div class="form-group col-6">
                        <label>Profil kecepatan</label>
                        <select class="form-control" id="user_profile"></select>
                    </div>
                    <div class="form-group col-6">
                        <label>Kamar kos (opsional)</label>
                        <select class="form-control" id="user_room">
                            <option value="">-- Bukan kamar kos --</option>
                            @foreach($rooms as $room)
                                <option value="{{ $room->id }}">{{ $room->room_name }}{{ $room->floor ? ' (Lantai ' . $room->floor . ')' : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="form-group mb-0">
                    <label>Komentar</label>
                    <input type="text" class="form-control" id="user_comment" maxlength="120" placeholder="misal nama penghuni / karyawan">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Simpan ke Router</button>
            </div>
        </form>
    </div>
</div>

{{-- ===================================================== modal: WhatsApp preview --}}
<div class="modal fade" id="md_wa" tabindex="-1" role="dialog" aria-hidden="true" style="z-index: 1060;">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-light">
                <h6 class="modal-title m-0">Preview Pesan WhatsApp</h6>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <p class="rw-muted mb-2">Kepada: <strong id="wa_to"></strong>. Pesan bisa diedit sebelum dikirim.</p>
                <textarea class="form-control" id="wa_text" rows="18" style="font-size: 13px;"></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-outline-secondary btn-sm" id="wa_copy">Salin</button>
                <button type="button" class="btn btn-success btn-sm" id="wa_send">Kirim WA</button>
            </div>
        </div>
    </div>
</div>

{{-- ===================================================== modal: bulk password --}}
<div class="modal fade" id="md_bulk" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <form class="modal-content" id="form_bulk">
            <div class="modal-header bg-light">
                <h6 class="modal-title m-0">Ganti Password Massal</h6>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="rw-toolbar">
                    <select class="form-control form-control-sm" id="bulk_server"></select>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="bulk_all">Pilih semua</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="bulk_rooms">Hanya kamar kos</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="bulk_none">Kosongkan</button>
                    <span class="rw-muted ml-auto" id="bulk_count"></span>
                </div>
                <div class="table-responsive" style="max-height: 50vh; overflow-y: auto;">
                    <table class="table table-sm table-hover rw-table mb-0">
                        <thead><tr><th style="width:30px"></th><th>User</th><th>Kamar</th><th>Profil</th><th>Perangkat</th><th>Komentar</th></tr></thead>
                        <tbody id="bulk_body"></tbody>
                    </table>
                </div>
                <div class="form-check mt-3">
                    <input type="checkbox" class="form-check-input" id="bulk_kick" checked>
                    <label class="form-check-label" for="bulk_kick">Reset perangkat: putus semua perangkat dan hapus login otomatis (jadi 0/3)</label>
                </div>
                <p class="rw-muted mb-0 mt-2">Akses tamu (…-tamuN) tidak ikut diganti. Setelah disimpan, semua penghuni yang dipilih harus login dengan password baru.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-danger btn-sm">Ganti Password</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="md_bulk_result" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-light">
                <h6 class="modal-title m-0">Password Baru</h6>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-warning py-2">Simpan atau bagikan daftar ini sekarang. Password juga tersimpan di WiFi Kamar dan tombol "lihat" di tab User Hotspot.</div>
                <div id="bulk_failed" class="alert alert-danger py-2 d-none"></div>
                <div class="table-responsive" style="max-height: 55vh; overflow-y: auto;" id="bulk_print_area">
                    <table class="table table-sm table-hover rw-table mb-0">
                        <thead><tr><th>Kamar</th><th>Username</th><th>Password baru</th><th>Penghuni</th><th class="text-right no-print">Aksi</th></tr></thead>
                        <tbody id="bulk_result_body"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" id="bulk_copy">Salin Semua</button>
                <button type="button" class="btn btn-outline-secondary btn-sm" id="bulk_print">Cetak Daftar</button>
                <button type="button" class="btn btn-outline-primary btn-sm" id="bulk_cards">Cetak Kartu per Kamar</button>
                <button type="button" class="btn btn-primary btn-sm" data-dismiss="modal">Selesai</button>
            </div>
        </div>
    </div>
</div>

{{-- ===================================================== modal: guest access --}}
<div class="modal fade" id="md_guest" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-sm" role="document">
        <form class="modal-content" id="form_guest">
            <div class="modal-header bg-light">
                <h6 class="modal-title m-0" id="guest_title">Akses Tamu</h6>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="guest_base_id">
                <p class="rw-muted" id="guest_info"></p>
                <div class="form-group">
                    <label>Berlaku</label>
                    <select class="form-control" id="guest_days">
                        <option value="1">1 hari</option>
                        <option value="2">2 hari</option>
                        <option value="3">3 hari</option>
                        <option value="7">7 hari</option>
                        <option value="14">14 hari</option>
                    </select>
                    <small class="rw-muted">Dihitung dari lama online. Setelah habis, router menolak login.</small>
                </div>
                <div class="form-group mb-0">
                    <label>Nama tamu (opsional)</label>
                    <input type="text" class="form-control" id="guest_note" maxlength="60">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Buat Akses</button>
            </div>
        </form>
    </div>
</div>

{{-- ===================================================== modal: profile --}}
<div class="modal fade" id="md_profile" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-sm" role="document">
        <form class="modal-content" id="form_profile">
            <div class="modal-header bg-light">
                <h6 class="modal-title m-0" id="profile_title">Profil Kecepatan</h6>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="profile_id">
                <div class="form-group">
                    <label>Nama profil</label>
                    <input type="text" class="form-control" id="profile_name" maxlength="60" placeholder="misal Kos-10M">
                </div>
                <div class="form-row">
                    <div class="form-group col-6"><label>Upload (Mbps)</label><input type="number" step="0.1" min="0" class="form-control" id="profile_up" required></div>
                    <div class="form-group col-6"><label>Download (Mbps)</label><input type="number" step="0.1" min="0" class="form-control" id="profile_down" required></div>
                </div>
                <div class="form-group">
                    <label>Maks. perangkat per user</label>
                    <input type="number" min="1" max="100" class="form-control" id="profile_shared" required>
                </div>
                <p class="rw-muted mb-0">0 = tanpa batas. Contoh: upload 2, download 10 → router menulis <code>2M/10M</code>.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
            </div>
        </form>
    </div>
</div>

{{-- ===================================================== modal: queue --}}
<div class="modal fade" id="md_queue" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-sm" role="document">
        <form class="modal-content" id="form_queue">
            <div class="modal-header bg-light">
                <h6 class="modal-title m-0">Batas Kecepatan <span id="queue_name"></span></h6>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="queue_id">
                <div class="form-row">
                    <div class="form-group col-6"><label>Upload (Mbps)</label><input type="number" step="0.1" min="0" class="form-control" id="queue_up" required></div>
                    <div class="form-group col-6"><label>Download (Mbps)</label><input type="number" step="0.1" min="0" class="form-control" id="queue_down" required></div>
                </div>
                <div class="form-check">
                    <input type="checkbox" class="form-check-input" id="queue_disabled">
                    <label class="form-check-label" for="queue_disabled">Nonaktifkan batas ini</label>
                </div>
                <p class="rw-muted mt-2 mb-0">0 = tanpa batas.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
            </div>
        </form>
    </div>
</div>

{{-- ===================================================== modal: ssid --}}
<div class="modal fade" id="md_ssid" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-sm" role="document">
        <form class="modal-content" id="form_ssid">
            <div class="modal-header bg-light">
                <h6 class="modal-title m-0" id="ssid_title">WiFi</h6>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="ssid_type">
                <input type="hidden" id="ssid_id">
                <div class="form-group" id="ssid_name_wrap">
                    <label>Nama WiFi (SSID)</label>
                    <input type="text" class="form-control" id="ssid_name" maxlength="32">
                </div>
                <div class="form-group mb-0" id="ssid_pass_wrap">
                    <label>Password WiFi baru</label>
                    <div class="input-group">
                        <input type="text" class="form-control rw-pass" id="ssid_pass" maxlength="63" autocomplete="off">
                        <div class="input-group-append"><button type="button" class="btn btn-outline-secondary" id="btn_ssid_gen">Acak</button></div>
                    </div>
                    <small class="rw-muted">Minimal 8 karakter. Kosongkan bila tidak diganti.</small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Simpan ke Router</button>
            </div>
        </form>
    </div>
</div>
@endunless
@endsection

@section('pagescript')
@if($configured)
<script>
$(function () {
    var URL = {
        status: @json(route('bcl.router.status')),
        users: @json(route('bcl.router.users')),
        userSave: @json(route('bcl.router.users.save')),
        userToggle: @json(route('bcl.router.users.toggle')),
        userKick: @json(route('bcl.router.users.kick')),
        bulk: @json(route('bcl.router.users.bulk')),
        guest: @json(route('bcl.router.users.guest')),
        guestRemove: @json(route('bcl.router.users.guest.remove')),
        profiles: @json(route('bcl.router.profiles')),
        profileSave: @json(route('bcl.router.profiles.save')),
        active: @json(route('bcl.router.active')),
        activeRemove: @json(route('bcl.router.active.remove')),
        queues: @json(route('bcl.router.queues')),
        queueSave: @json(route('bcl.router.queues.save')),
        ssid: @json(route('bcl.router.ssid')),
        ssidSave: @json(route('bcl.router.ssid.save')),
        logs: @json(route('bcl.router.logs'))
    };
    var KOS_SSID = @json($kosSsid);
    var TV_SSID = @json($tvSsid);

    // Tenant announcement for a room's WiFi (WhatsApp and printed card share the same text)
    function announcement(r, forPrint) {
        var ssid = KOS_SSID || 'BCL Premium Hostel';
        var lines = [];
        var room = String(r.room_name || r.name).toUpperCase();
        if (forPrint) {
            lines.push('Yth. Penghuni Kamar ' + room + ',', 'Mohon maaf mengganggu waktunya.', '');
        } else {
            var h = new Date().getHours();
            var waktu = h < 11 ? 'pagi' : (h < 15 ? 'siang' : (h < 18 ? 'sore' : 'malam'));
            lines.push(
                r.tenant ? 'Yth. Bapak/Ibu ' + r.tenant + ',' : 'Yth. Penghuni Kamar ' + room + ',',
                'Selamat ' + waktu + '. Mohon maaf mengganggu waktunya.',
                ''
            );
        }
        lines.push(
            'INFO WIFI KAMAR ' + String(r.room_name || r.name).toUpperCase(),
            '',
            'Password WiFi kamar Anda telah diganti. Silakan login kembali dengan data berikut:',
            '',
            'WiFi     : ' + ssid,
            'Username : ' + r.name,
            'Password : ' + r.password,
            '',
            'Cara login:',
            '1. Sambungkan HP/laptop ke WiFi "' + ssid + '".',
            '2. Halaman login akan muncul otomatis (jika tidak muncul, buka browser).',
            '3. Masukkan username dan password di atas.',
            '',
            'Catatan:',
            '- Untuk HP, laptop, dan perangkat pribadi, kami rekomendasikan menggunakan WiFi ' + ssid + ' agar kecepatan internet lebih optimal.',
            '- Maksimal 3 perangkat per kamar.',
            '- TV di kamar memakai WiFi ' + (TV_SSID || 'BCLSquare') + ' dan disambungkan oleh pengelola. Jika TV tidak tersambung, silakan hubungi pengelola.',
            '- Untuk koneksi internet yang lebih stabil, tersedia pemasangan jaringan kabel LAN dengan biaya Rp 50.000/bulan (belum termasuk jasa pemasangan). Info lebih lanjut silakan hubungi admin.',
            '- Mohon tidak membagikan password ke orang lain. Untuk teman yang berkunjung, hubungi pengelola untuk akses tamu.',
            '',
            'Terima kasih.',
            'Pengelola BCL'
        );
        return lines.join('\n');
    }
    var state = { servers: [], profiles: [], users: [], sessions: [], loaded: {} };

    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') } });

    function esc(s) { return $('<div>').text(s == null ? '' : String(s)).html(); }
    function errMsg(xhr, fallback) {
        if (xhr.responseJSON) {
            if (xhr.responseJSON.errors) return Object.values(xhr.responseJSON.errors)[0][0];
            if (xhr.responseJSON.message) return xhr.responseJSON.message;
        }
        return fallback || 'Gagal menghubungi router.';
    }
    function bytes(n) {
        n = Number(n || 0);
        if (n < 1024) return n + ' B';
        var u = ['KB', 'MB', 'GB', 'TB'], i = -1;
        do { n /= 1024; i++; } while (n >= 1024 && i < u.length - 1);
        return n.toFixed(n < 10 ? 1 : 0) + ' ' + u[i];
    }
    // "512k" / "10M" / "1G" / "2000000" -> Mbps
    function toMbps(v) {
        v = String(v || '').trim();
        if (!v || v === '0') return 0;
        var m = v.match(/^([\d.]+)\s*([kKmMgG]?)$/);
        if (!m) return 0;
        var n = parseFloat(m[1]), u = m[2].toLowerCase();
        if (u === 'k') return +(n / 1000).toFixed(3);
        if (u === 'm') return n;
        if (u === 'g') return n * 1000;
        return +(n / 1000000).toFixed(3);
    }
    // "rx/tx ..." -> {up, down}; rx (router receives) = client upload
    function splitRate(rate) {
        var first = String(rate || '').trim().split(/\s+/)[0] || '';
        var parts = first.split('/');
        return { up: toMbps(parts[0]), down: toMbps(parts[1] || parts[0]) };
    }
    function speedLabel(rate) {
        if (!rate || rate === '0/0') return 'tanpa batas';
        var r = splitRate(rate);
        var f = function (x) { return x ? (x < 1 ? Math.round(x * 1000) + ' kbps' : x + ' Mbps') : '∞'; };
        return '↑ ' + f(r.up) + ' · ↓ ' + f(r.down);
    }
    function duration(sec) {
        sec = Math.max(0, Math.round(sec));
        var d = Math.floor(sec / 86400), h = Math.floor(sec % 86400 / 3600), m = Math.floor(sec % 3600 / 60);
        return d ? d + ' hari' + (h ? ' ' + h + ' jam' : '') : (h ? h + ' jam' + (m ? ' ' + m + ' mnt' : '') : m + ' mnt');
    }
    function genPass(len) {
        var c = 'abcdefghjkmnpqrstuvwxyz23456789', s = '';
        var arr = new Uint32Array(len || 8);
        (window.crypto || window.msCrypto).getRandomValues(arr);
        for (var i = 0; i < arr.length; i++) s += c[arr[i] % c.length];
        return s;
    }
    function confirmBox(title, content, onYes, danger) {
        $.confirm({
            title: title, content: content || '',
            theme: document.documentElement.classList.contains('theme-dark') ? 'dark' : 'light',
            buttons: {
                confirm: { text: 'Ya', btnClass: danger ? 'btn-red' : 'btn-blue', keys: ['enter'], action: onYes },
                cancel: { text: 'Batal' }
            }
        });
    }
    function post(url, data, $btn, done) {
        if ($btn) $btn.prop('disabled', true);
        return $.post(url, data)
            .done(function (res) { bclToast(res.message || 'Tersimpan.'); if (done) done(res); })
            .fail(function (xhr) { bclToast(errMsg(xhr), 'error'); })
            .always(function () { if ($btn) $btn.prop('disabled', false); });
    }
    function setStatus(ok, text) {
        $('#rw_status').toggleClass('is-ok', ok === true).toggleClass('is-bad', ok === false);
        $('#rw_status_text').text(text);
    }
    function emptyRow(cols, text) { return '<tr><td colspan="' + cols + '" class="text-center rw-muted">' + esc(text) + '</td></tr>'; }

    // ------------------------------------------------------------ status
    function loadStatus() {
        return $.getJSON(URL.status).done(function (res) {
            state.servers = res.servers || [];
            state.profiles = res.profiles || [];
            var i = res.info || {};
            setStatus(true, 'Terhubung: ' + (i.identity || 'router') + ' · ' + (i.board || '') + ' · RouterOS ' + (i.version || '?') + ' · uptime ' + (i.uptime || '-'));
            var opts = '<option value="">Semua server</option>';
            state.servers.forEach(function (s) { opts += '<option value="' + esc(s.name) + '">' + esc(s.name) + (s.interface ? ' (' + esc(s.interface) + ')' : '') + '</option>'; });
            $('#users_server').html(opts);
            fillSelects();
        }).fail(function (xhr) {
            setStatus(false, errMsg(xhr, 'Tidak bisa terhubung ke router.'));
        });
    }
    function fillSelects() {
        var s = '<option value="all">all (semua server)</option>';
        state.servers.forEach(function (x) { s += '<option value="' + esc(x.name) + '">' + esc(x.name) + '</option>'; });
        $('#user_server').html(s);
        var p = '';
        state.profiles.forEach(function (x) { p += '<option value="' + esc(x.name) + '">' + esc(x.name) + ' — ' + esc(speedLabel(x.rate_limit)) + '</option>'; });
        $('#user_profile').html(p);
    }

    // ------------------------------------------------------------ users
    function loadUsers() {
        $('#users_body').html(emptyRow(9, 'Memuat...'));
        return $.getJSON(URL.users).done(function (res) {
            state.users = res.users || [];
            renderUsers();
        }).fail(function (xhr) { $('#users_body').html(emptyRow(9, errMsg(xhr))); });
    }
    function renderUsers() {
        var q = ($('#users_search').val() || '').toLowerCase(), server = $('#users_server').val();
        var rows = state.users.filter(function (u) {
            if (server && u.server !== server && u.server !== 'all') return false;
            if (!q) return true;
            return (u.name + ' ' + (u.room_name || '') + ' ' + (u.comment || '') + ' ' + u.profile).toLowerCase().indexOf(q) !== -1;
        });
        if (!rows.length) { $('#users_body').html(emptyRow(9, 'Tidak ada user.')); return; }
        var html = '';
        rows.forEach(function (u) {
            var full = u.shared_users > 0 && u.online >= u.shared_users;
            var devices = '<a href="#" class="bcl-pill js-devices ' + (full ? 'is-warn' : (u.online ? 'is-good' : '')) + '" title="Lihat perangkat yang terhubung">' +
                u.online + (u.shared_users ? '/' + u.shared_users : '') + ' perangkat' + (full ? ' · penuh' : '') + '</a>';
            var status = u.disabled ? '<span class="bcl-pill is-bad">Nonaktif</span>' : devices;
            if (u.guest_of && u.remaining !== null) {
                status += '<div class="rw-muted mt-1">' + (u.remaining > 0 ? 'sisa ' + duration(u.remaining) + ' online' : '<span class="text-danger">waktu habis</span>') + '</div>';
            }
            html += '<tr data-id="' + esc(u.id) + '">' +
                '<td><strong>' + esc(u.name) + '</strong>' + (u.guest_of ? ' <span class="bcl-pill is-accent">Tamu</span>' : '') + '</td>' +
                '<td>' + esc(u.server) + '</td>' +
                '<td>' + (u.room_name ? esc(u.room_name) + (u.guest_of ? ' <span class="rw-muted">(tamu)</span>' : (u.room_linked ? '' : ' <span class="rw-muted" title="Cocok dari nama">(otomatis)</span>')) : '<span class="rw-muted">-</span>') + '</td>' +
                '<td><span class="rw-pass" data-pass="' + esc(u.password) + '">••••••</span> <a href="#" class="rw-muted js-show-pass">lihat</a></td>' +
                '<td>' + esc(u.profile) + '<div class="rw-muted">' + esc(speedLabel(u.rate_limit)) + '</div></td>' +
                '<td>' + status + '</td>' +
                '<td class="rw-muted">↑ ' + bytes(u.bytes_in) + '<br>↓ ' + bytes(u.bytes_out) + '</td>' +
                '<td>' + esc(u.comment) + '</td>' +
                '<td class="text-right rw-actions">' +
                    '<button class="btn btn-sm btn-primary js-user-edit">Ubah</button> ' +
                    '<button class="btn btn-sm btn-outline-warning js-user-kick" title="Putus semua perangkat dan hapus login otomatis, jatah perangkat kosong lagi">Reset Perangkat</button> ' +
                    (u.guest_of ? '<button class="btn btn-sm btn-outline-danger js-guest-remove">Hapus</button> '
                                : '<button class="btn btn-sm btn-outline-info js-guest-add">Akses Tamu</button> ') +
                    (u.disabled ? '<button class="btn btn-sm btn-success js-user-toggle" data-disabled="0">Aktifkan</button> '
                                : '<button class="btn btn-sm btn-outline-danger js-user-toggle" data-disabled="1">Nonaktifkan</button> ') +
                    '<button class="btn btn-sm btn-outline-success js-user-share">Kirim WA</button>' +
                '</td></tr>';
        });
        $('#users_body').html(html);
    }
    function userById(id) { return state.users.find(function (u) { return u.id === id; }); }

    $('#users_search').on('input', renderUsers);
    $('#users_server').on('change', renderUsers);
    $('#users_body').on('click', '.js-show-pass', function (e) {
        e.preventDefault();
        var $p = $(this).siblings('.rw-pass');
        var shown = $p.data('shown');
        $p.text(shown ? '••••••' : ($p.data('pass') || '(kosong)')).data('shown', !shown);
        $(this).text(shown ? 'lihat' : 'sembunyikan');
    });

    function openUser(u) {
        $('#form_user')[0].reset();
        fillSelects();
        $('#user_id').val(u ? u.id : '');
        $('#user_title').text(u ? 'Ubah User ' + u.name : 'Tambah User Hotspot');
        $('#user_name').val(u ? u.name : '').prop('readonly', !!u);
        $('#user_server').val(u ? u.server : (state.servers[0] ? state.servers[0].name : 'all')).prop('disabled', !!u);
        $('#user_password').val('');
        $('#user_pass_hint').text(u ? '(kosongkan bila tidak diganti)' : '(kosong = dibuat acak)');
        $('#user_kick_wrap').toggle(!!u);
        $('#user_profile').val(u ? u.profile : (state.profiles[0] ? state.profiles[0].name : ''));
        $('#user_room').val(u && u.room_id ? String(u.room_id) : '');
        $('#user_comment').val(u ? u.comment : '');
        $('#md_user').modal('show');
    }
    $('#btn_user_add').on('click', function () { openUser(null); });
    $('#users_body').on('click', '.js-user-edit', function () { openUser(userById($(this).closest('tr').data('id'))); });
    $('#btn_user_gen').on('click', function () { $('#user_password').val(genPass(8)); });
    $('#user_name').on('blur', function () {
        // a new user named like a room (a1) gets that room preselected
        if ($('#user_id').val() || $('#user_room').val()) return;
        var name = ($(this).val() || '').trim().toLowerCase();
        $('#user_room option').each(function () {
            if ($(this).text().split(' (')[0].trim().toLowerCase() === name) { $('#user_room').val(this.value); return false; }
        });
    });
    $('#form_user').on('submit', function (e) {
        e.preventDefault();
        var id = $('#user_id').val();
        var data = {
            id: id || '',
            name: $('#user_name').val().trim(),
            server: $('#user_server').val(),
            password: $('#user_password').val().trim(),
            profile: $('#user_profile').val(),
            comment: $('#user_comment').val(),
            room_id: $('#user_room').val(),
            kick: id && $('#user_kick').is(':checked') ? 1 : 0
        };
        post(URL.userSave, data, $(this).find('[type=submit]'), function (res) {
            $('#md_user').modal('hide');
            loadUsers();
            if (res.password && data.password === '' && !id) {
                $.alert({ title: 'User dibuat', content: 'Username <b>' + esc(res.name) + '</b><br>Password <b class="rw-pass">' + esc(res.password) + '</b>' });
            }
        });
    });
    $('#users_body').on('click', '.js-user-toggle', function () {
        var u = userById($(this).closest('tr').data('id')), disabled = $(this).data('disabled') == 1, $btn = $(this);
        confirmBox((disabled ? 'Nonaktifkan' : 'Aktifkan') + ' user ' + u.name + '?',
            disabled ? 'Perangkat yang sedang terhubung akan diputus dan tidak bisa login lagi.' : 'User bisa login hotspot lagi.',
            function () { post(URL.userToggle, { id: u.id, disabled: disabled ? 1 : 0 }, $btn, loadUsers); }, disabled);
    });
    $('#users_body').on('click', '.js-user-kick', function () {
        var u = userById($(this).closest('tr').data('id')), $btn = $(this);
        confirmBox('Reset perangkat ' + u.name + '?', 'Semua perangkat (' + u.online + ' online) diputus dan login otomatisnya dihapus, jadi jatah perangkat kosong lagi. Password tidak berubah; setiap perangkat harus memasukkan username/password lagi.',
            function () { post(URL.userKick, { name: u.name }, $btn, loadUsers); }, true);
    });
    // "2/3 perangkat": open Sedang Online filtered on this user, to disconnect one device only
    $('#users_body').on('click', '.js-devices', function (e) {
        e.preventDefault();
        var u = userById($(this).closest('tr').data('id'));
        $('#active_search').val(u.name);
        state.loaded.active = true;
        $('a[href="#tab_active"]').tab('show');
        loadActive();
    });
    function wifiText(name, password, roomName, extra) {
        return 'Info WiFi' + (roomName ? ' kamar ' + roomName : '') + '\n' +
            (KOS_SSID ? 'WiFi: ' + KOS_SSID + '\n' : '') +
            'Username: ' + name + '\nPassword: ' + (password || '-') + (extra ? '\n' + extra : '');
    }
    // Every WhatsApp message is shown (and can be edited) in a preview first
    var waPending = null;
    function shareWa(text, phone, onSent) {
        waPending = { phone: waPhone(phone), onSent: onSent };
        $('#wa_text').val(text);
        $('#wa_to').text(waPending.phone ? '+' + waPending.phone : 'pilih kontak di WhatsApp');
        $('#md_wa').modal('show');
    }
    $('#wa_send').on('click', function () {
        if (!waPending) return;
        window.open('https://wa.me/' + waPending.phone + '?text=' + encodeURIComponent($('#wa_text').val()), '_blank');
        if (waPending.onSent) waPending.onSent();
        $('#md_wa').modal('hide');
    });
    $('#wa_copy').on('click', function () {
        var text = $('#wa_text').val();
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(function () { bclToast('Pesan disalin.'); }, function () { fallbackCopy(text); bclToast('Pesan disalin.'); });
        } else { fallbackCopy(text); bclToast('Pesan disalin.'); }
    });
    $('#users_body').on('click', '.js-user-share', function () {
        var u = userById($(this).closest('tr').data('id'));
        if (u.guest_of) {
            shareWa(wifiText(u.name, u.password, u.room_name, 'Akses tamu, berlaku ' + (u.remaining ? duration(u.remaining) : '-') + ' online.'));
        } else {
            shareWa(announcement({ name: u.name, password: u.password, room_name: u.room_name }));
        }
    });

    // ------------------------------------------------------------ bulk password
    function bulkCandidates() {
        var server = $('#bulk_server').val();
        return state.users.filter(function (u) { return !u.guest_of && (!server || u.server === server); });
    }
    function renderBulk(mode) {
        var html = '';
        bulkCandidates().forEach(function (u) {
            var checked = mode === 'all' || (mode === 'rooms' && !!u.room_name);
            html += '<tr><td><input type="checkbox" class="js-bulk-pick" value="' + esc(u.id) + '"' + (checked ? ' checked' : '') + '></td>' +
                '<td><strong>' + esc(u.name) + '</strong></td><td>' + esc(u.room_name || '-') + '</td><td>' + esc(u.profile) + '</td>' +
                '<td>' + u.online + (u.shared_users ? '/' + u.shared_users : '') + '</td><td class="rw-muted">' + esc(u.comment) + '</td></tr>';
        });
        $('#bulk_body').html(html || emptyRow(6, 'Tidak ada user.'));
        countBulk();
    }
    function countBulk() { $('#bulk_count').text($('.js-bulk-pick:checked').length + ' dipilih'); }
    $('#btn_bulk').on('click', function () {
        var opts = '';
        state.servers.forEach(function (s) { opts += '<option value="' + esc(s.name) + '">' + esc(s.name) + (s.interface ? ' (' + esc(s.interface) + ')' : '') + '</option>'; });
        $('#bulk_server').html(opts + '<option value="">Semua server</option>');
        $('#bulk_kick').prop('checked', true);
        renderBulk('rooms');
        $('#md_bulk').modal('show');
    });
    $('#bulk_server').on('change', function () { renderBulk('rooms'); });
    $('#bulk_all').on('click', function () { renderBulk('all'); });
    $('#bulk_rooms').on('click', function () { renderBulk('rooms'); });
    $('#bulk_none').on('click', function () { renderBulk('none'); });
    $('#bulk_body').on('change', '.js-bulk-pick', countBulk);
    $('#form_bulk').on('submit', function (e) {
        e.preventDefault();
        var ids = $('.js-bulk-pick:checked').map(function () { return this.value; }).get();
        if (!ids.length) { bclToast('Pilih minimal 1 user.', 'error'); return; }
        var kick = $('#bulk_kick').is(':checked'), $btn = $(this).find('[type=submit]');
        confirmBox('Ganti password ' + ids.length + ' user?',
            'Password lama tidak berlaku lagi' + (kick ? ' dan semua perangkat langsung terputus' : '') + '. Bagikan password baru ke setiap penghuni setelah ini.',
            function () {
                $btn.prop('disabled', true).text('Memproses...');
                $.post(URL.bulk, { ids: ids, kick: kick ? 1 : 0 })
                    .done(function (res) {
                        $('#md_bulk').modal('hide');
                        bclToast(res.message);
                        showBulkResult(res);
                        loadUsers();
                    })
                    .fail(function (xhr) { bclToast(errMsg(xhr), 'error'); })
                    .always(function () { $btn.prop('disabled', false).text('Ganti Password'); });
            }, true);
    });
    var bulkResults = [];
    function waPhone(p) { p = String(p || '').replace(/\D/g, ''); return p ? p.replace(/^0/, '62') : ''; }
    function showBulkResult(res) {
        bulkResults = res.results || [];
        $('#bulk_failed').toggleClass('d-none', !(res.failed || []).length).text('Gagal: ' + (res.failed || []).join(', '));
        var html = '';
        bulkResults.forEach(function (r, i) {
            html += '<tr><td>' + esc(r.room_name || '-') + '</td><td><strong>' + esc(r.name) + '</strong></td><td class="rw-pass">' + esc(r.password) + '</td>' +
                '<td>' + esc(r.tenant || '-') + (r.phone ? '<div class="rw-muted">' + esc(r.phone) + '</div>' : '') + '</td>' +
                '<td class="text-right no-print"><button class="btn btn-sm btn-outline-success js-bulk-wa" data-i="' + i + '">Kirim WA' + (r.phone ? '' : ' (pilih kontak)') + '</button></td></tr>';
        });
        $('#bulk_result_body').html(html || emptyRow(5, 'Tidak ada password yang diganti.'));
        $('#md_bulk_result').modal('show');
    }
    $('#bulk_result_body').on('click', '.js-bulk-wa', function () {
        var r = bulkResults[$(this).data('i')], $btn = $(this);
        shareWa(announcement(r), r.phone, function () {
            $btn.removeClass('btn-outline-success').addClass('btn-success').text('Terkirim ✓');
        });
    });
    $('#bulk_copy').on('click', function () {
        var text = bulkResults.map(function (r) { return (r.room_name || '-') + '\t' + r.name + '\t' + r.password + '\t' + (r.tenant || ''); }).join('\n');
        var done = function () { bclToast('Daftar password disalin.'); };
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(done, function () { fallbackCopy(text); done(); });
        } else { fallbackCopy(text); done(); }
    });
    function fallbackCopy(text) {
        var $t = $('<textarea>').val(text).css({ position: 'fixed', left: '-9999px' }).appendTo('body');
        $t[0].select(); try { document.execCommand('copy'); } catch (e) {} $t.remove();
    }
    $('#bulk_print').on('click', function () {
        var rows = bulkResults.map(function (r) { return '<tr><td>' + esc(r.room_name || '-') + '</td><td>' + esc(r.name) + '</td><td style="font-family:monospace;font-size:15px">' + esc(r.password) + '</td><td>' + esc(r.tenant || '') + '</td></tr>'; }).join('');
        var w = window.open('', '_blank');
        if (!w) { bclToast('Popup diblokir browser.', 'error'); return; }
        w.document.write('<!doctype html><html><head><meta charset="utf-8"><title>Password WiFi Kamar</title><style>body{font-family:sans-serif;padding:16px}table{border-collapse:collapse;width:100%}td,th{border:1px solid #999;padding:6px 8px;text-align:left}</style></head><body>' +
            '<h3>Password WiFi Kamar' + (KOS_SSID ? ' – ' + esc(KOS_SSID) : '') + '</h3><p>' + new Date().toLocaleString('id-ID') + '</p>' +
            '<table><thead><tr><th>Kamar</th><th>Username</th><th>Password</th><th>Penghuni</th></tr></thead><tbody>' + rows + '</tbody></table></body></html>');
        w.document.close(); w.focus(); w.print();
    });

    // one announcement card per room, two per A4 page, to cut and slip under each door
    $('#bulk_cards').on('click', function () {
        var cards = bulkResults.map(function (r) {
            return '<div class="card"><pre>' + esc(announcement(r, true)) + '</pre></div>';
        }).join('');
        var w = window.open('', '_blank');
        if (!w) { bclToast('Popup diblokir browser.', 'error'); return; }
        w.document.write('<!doctype html><html><head><meta charset="utf-8"><title>Kartu WiFi Kamar</title><style>' +
            '@page{size:A4;margin:10mm}body{font-family:sans-serif;margin:0}' +
            '.card{border:1px dashed #888;padding:10mm;margin-bottom:8mm;height:126mm;box-sizing:border-box;page-break-inside:avoid}' +
            '.card:nth-child(2n){page-break-after:always}' +
            'pre{font-family:inherit;font-size:13px;line-height:1.5;white-space:pre-wrap;margin:0}' +
            '</style></head><body>' + cards + '</body></html>');
        w.document.close(); w.focus(); w.print();
    });

    // ------------------------------------------------------------ guest access
    $('#users_body').on('click', '.js-guest-add', function () {
        var u = userById($(this).closest('tr').data('id'));
        $('#form_guest')[0].reset();
        $('#guest_base_id').val(u.id);
        $('#guest_title').text('Akses Tamu ' + (u.room_name ? 'kamar ' + u.room_name : u.name));
        $('#guest_info').text('Dibuat user baru ' + u.name + '-tamuN dengan profil ' + u.profile + (u.shared_users ? ' (' + u.shared_users + ' perangkat)' : '') + ', terpisah dari jatah penghuni.');
        $('#md_guest').modal('show');
    });
    $('#form_guest').on('submit', function (e) {
        e.preventDefault();
        var days = $('#guest_days').val();
        post(URL.guest, { id: $('#guest_base_id').val(), days: days, note: $('#guest_note').val() }, $(this).find('[type=submit]'), function (res) {
            $('#md_guest').modal('hide');
            loadUsers();
            var text = wifiText(res.name, res.password, res.room_name, 'Akses tamu, berlaku ' + res.days + ' hari online.');
            $.confirm({
                title: 'Akses tamu dibuat',
                content: 'Username <b>' + esc(res.name) + '</b><br>Password <b class="rw-pass">' + esc(res.password) + '</b><br><span class="rw-muted">Berhenti otomatis setelah ' + res.days + ' hari online.</span>',
                theme: document.documentElement.classList.contains('theme-dark') ? 'dark' : 'light',
                buttons: { wa: { text: 'Kirim WA', btnClass: 'btn-green', action: function () { shareWa(text); } }, close: { text: 'Tutup' } }
            });
        });
    });
    $('#users_body').on('click', '.js-guest-remove', function () {
        var u = userById($(this).closest('tr').data('id')), $btn = $(this);
        confirmBox('Hapus akses tamu ' + u.name + '?', 'Perangkat tamu langsung diputus dan user dihapus dari router.',
            function () { post(URL.guestRemove, { id: u.id }, $btn, loadUsers); }, true);
    });

    // ------------------------------------------------------------ profiles
    function loadProfiles() {
        $('#profiles_body').html(emptyRow(7, 'Memuat...'));
        var usersReady = state.loaded.users ? $.Deferred().resolve() : loadUsers().done(function () { state.loaded.users = true; });
        return $.when($.getJSON(URL.profiles), usersReady).done(function (res) {
            state.profiles = (res[0] || res).profiles || [];
            fillSelects();
            if (!state.profiles.length) { $('#profiles_body').html(emptyRow(7, 'Belum ada profil.')); return; }
            var used = {};
            state.users.forEach(function (u) { used[u.profile] = (used[u.profile] || 0) + 1; });
            var html = '';
            state.profiles.forEach(function (p) {
                var r = splitRate(p.rate_limit);
                html += '<tr data-id="' + esc(p.id) + '"><td><strong>' + esc(p.name) + '</strong></td>' +
                    '<td>' + (r.up ? r.up + ' Mbps' : '∞') + '</td><td>' + (r.down ? r.down + ' Mbps' : '∞') + '</td>' +
                    '<td><code>' + esc(p.rate_limit || '-') + '</code></td><td>' + esc(p.shared_users) + '</td>' +
                    '<td>' + (used[p.name] || 0) + ' user</td>' +
                    '<td class="text-right"><button class="btn btn-sm btn-primary js-profile-edit">Ubah</button></td></tr>';
            });
            $('#profiles_body').html(html);
        }).fail(function (xhr) { $('#profiles_body').html(emptyRow(7, errMsg(xhr))); });
    }
    function openProfile(p) {
        $('#form_profile')[0].reset();
        var r = splitRate(p ? p.rate_limit : '');
        $('#profile_id').val(p ? p.id : '');
        $('#profile_title').text(p ? 'Ubah Profil ' + p.name : 'Tambah Profil Kecepatan');
        $('#profile_name').val(p ? p.name : '').prop('readonly', !!p);
        $('#profile_up').val(p ? r.up : 2);
        $('#profile_down').val(p ? r.down : 10);
        $('#profile_shared').val(p ? (parseInt(p.shared_users, 10) || 1) : 2);
        $('#md_profile').modal('show');
    }
    $('#btn_profile_add').on('click', function () { openProfile(null); });
    $('#profiles_body').on('click', '.js-profile-edit', function () {
        var id = $(this).closest('tr').data('id');
        openProfile(state.profiles.find(function (p) { return p.id === id; }));
    });
    $('#form_profile').on('submit', function (e) {
        e.preventDefault();
        post(URL.profileSave, {
            id: $('#profile_id').val(), name: $('#profile_name').val().trim(),
            upload: $('#profile_up').val(), download: $('#profile_down').val(), shared_users: $('#profile_shared').val()
        }, $(this).find('[type=submit]'), function () { $('#md_profile').modal('hide'); loadProfiles(); state.loaded.users = false; });
    });

    // ------------------------------------------------------------ active
    function loadActive() {
        $('#active_body').html(emptyRow(8, 'Memuat...'));
        return $.getJSON(URL.active).done(function (res) {
            state.sessions = res.sessions || [];
            renderActive();
        }).fail(function (xhr) { $('#active_body').html(emptyRow(8, errMsg(xhr))); });
    }
    function renderActive() {
        var q = ($('#active_search').val() || '').toLowerCase();
        var rows = state.sessions.filter(function (s) { return !q || (s.user + ' ' + s.address + ' ' + s.mac + ' ' + (s.room_name || '')).toLowerCase().indexOf(q) !== -1; });
        $('#active_count').text(state.sessions.length + ' perangkat online');
        if (!rows.length) { $('#active_body').html(emptyRow(8, 'Tidak ada perangkat online.')); return; }
        var html = '';
        rows.forEach(function (s) {
            html += '<tr data-id="' + esc(s.id) + '"><td><strong>' + esc(s.user) + '</strong></td><td>' + esc(s.room_name || '-') + '</td><td>' + esc(s.server) + '</td>' +
                '<td>' + esc(s.address) + '</td><td class="rw-pass">' + esc(s.mac) + '</td><td>' + esc(s.uptime) + '</td>' +
                '<td class="rw-muted">↑ ' + bytes(s.bytes_in) + ' · ↓ ' + bytes(s.bytes_out) + '</td>' +
                '<td class="text-right"><button class="btn btn-sm btn-outline-danger js-active-kick">Putuskan</button></td></tr>';
        });
        $('#active_body').html(html);
    }
    $('#active_search').on('input', renderActive);
    $('#active_body').on('click', '.js-active-kick', function () {
        var id = $(this).closest('tr').data('id'), $btn = $(this);
        var s = state.sessions.find(function (x) { return x.id === id; });
        confirmBox('Putuskan perangkat ' + s.mac + '?', 'User ' + esc(s.user) + ' (' + esc(s.address) + ') akan diputus.',
            function () { post(URL.activeRemove, { id: s.id, user: s.user, mac: s.mac }, $btn, loadActive); }, true);
    });

    // ------------------------------------------------------------ queues
    function loadQueues() {
        $('#queues_body').html(emptyRow(9, 'Memuat...'));
        return $.getJSON(URL.queues).done(function (res) {
            state.queues = res.queues || [];
            renderQueues();
        }).fail(function (xhr) { $('#queues_body').html(emptyRow(9, errMsg(xhr))); });
    }
    function queueType(t) {
        if (!t) return '<span class="rw-muted">-</span>';
        return /pcq/i.test(t) ? '<span class="bcl-pill is-good" title="' + esc(t) + '">PCQ (bagi rata)</span>' : '<span class="rw-muted" title="' + esc(t) + '">' + esc(t.split('/')[0]) + '</span>';
    }
    function renderQueues() {
        var q = ($('#queues_search').val() || '').toLowerCase(), hide = $('#queues_hide_single').is(':checked');
        var singles = state.queues.filter(function (x) { return x.single; }).length;
        var rows = state.queues.filter(function (x) {
            if (hide && x.single && !q) return false;
            return !q || (x.name + ' ' + x.target + ' ' + x.comment).toLowerCase().indexOf(q) !== -1;
        });
        $('#queues_count').text(state.queues.length + ' queue, ' + singles + ' di antaranya per perangkat');
        if (!rows.length) { $('#queues_body').html(emptyRow(9, 'Tidak ada queue.')); return; }
        var html = '';
        rows.forEach(function (x) {
            var r = splitRate(x.max_limit);
            html += '<tr data-id="' + esc(x.id) + '"><td><strong>' + esc(x.name) + '</strong>' + (x.comment ? '<div class="rw-muted">' + esc(x.comment) + '</div>' : '') + '</td>' +
                '<td class="rw-muted">' + esc(x.target).replace(/,/g, ', ') + '</td>' +
                '<td>' + (x.parent && x.parent !== 'none' ? esc(x.parent) : '<span class="rw-muted">-</span>') + '</td>' +
                '<td>' + (r.up ? r.up + ' Mbps' : '∞') + '</td><td>' + (r.down ? r.down + ' Mbps' : '∞') + '</td>' +
                '<td>' + queueType(x.queue) + '</td>' +
                '<td>' + (x.dynamic ? '<span class="bcl-pill is-info" title="Dibuat router (misal DHCP lease rate limit)">Otomatis</span>' : '<span class="rw-muted">Manual</span>') + '</td>' +
                '<td>' + (x.disabled ? '<span class="bcl-pill is-bad">Nonaktif</span>' : '<span class="bcl-pill is-good">Aktif</span>') + '</td>' +
                '<td class="text-right">' + (x.dynamic ? '' : '<button class="btn btn-sm btn-primary js-queue-edit">Ubah</button>') + '</td></tr>';
        });
        $('#queues_body').html(html);
    }
    $('#queues_search').on('input', renderQueues);
    $('#queues_hide_single').on('change', renderQueues);
    $('#queues_body').on('click', '.js-queue-edit', function () {
        var id = $(this).closest('tr').data('id');
        var q = state.queues.find(function (x) { return x.id === id; }), r = splitRate(q.max_limit);
        $('#queue_id').val(q.id); $('#queue_name').text(q.name);
        $('#queue_up').val(r.up); $('#queue_down').val(r.down);
        $('#queue_disabled').prop('checked', q.disabled);
        $('#md_queue').modal('show');
    });
    $('#form_queue').on('submit', function (e) {
        e.preventDefault();
        post(URL.queueSave, { id: $('#queue_id').val(), upload: $('#queue_up').val(), download: $('#queue_down').val(), disabled: $('#queue_disabled').is(':checked') ? 1 : 0 },
            $(this).find('[type=submit]'), function () { $('#md_queue').modal('hide'); loadQueues(); });
    });

    // ------------------------------------------------------------ ssid
    function loadSsid() {
        $('#ssid_config_body, #ssid_security_body').html(emptyRow(6, 'Memuat...'));
        return $.getJSON(URL.ssid).done(function (res) {
            state.caps = res;
            $('#ssid_unavailable').toggleClass('d-none', !!res.available).text(res.available ? '' : 'CAPsMAN tidak tersedia di router ini (' + (res.message || '') + '). SSID dan password WiFi diatur langsung di access point.');
            var c = '';
            (res.configurations || []).forEach(function (x) {
                c += '<tr data-id="' + esc(x.id) + '"><td><strong>' + esc(x.name) + '</strong></td><td>' + esc(x.ssid) + '</td><td>' + esc(x.vlan || x.datapath || '-') + '</td>' +
                    '<td>' + (x.security ? esc(x.security) : (x.passphrase !== null ? '<span class="rw-muted">password di konfigurasi ini</span>' : '<span class="rw-muted">terbuka</span>')) + '</td>' +
                    '<td>' + esc(x.comment) + '</td><td class="text-right"><button class="btn btn-sm btn-primary js-ssid-config">Ubah</button></td></tr>';
            });
            $('#ssid_config_body').html(c || emptyRow(6, 'Tidak ada konfigurasi.'));
            var s = '';
            (res.securities || []).forEach(function (x) {
                var usedBy = (res.configurations || []).filter(function (cfg) { return cfg.security === x.name; }).map(function (cfg) { return cfg.ssid || cfg.name; });
                s += '<tr data-id="' + esc(x.id) + '"><td><strong>' + esc(x.name) + '</strong></td><td>' + esc(usedBy.join(', ') || '-') + '</td>' +
                    '<td><span class="rw-pass" data-pass="' + esc(x.passphrase) + '">••••••</span> <a href="#" class="rw-muted js-show-pass">lihat</a></td>' +
                    '<td class="rw-muted">' + esc(x.authentication) + '</td>' +
                    '<td class="text-right"><button class="btn btn-sm btn-primary js-ssid-security">Ganti Password</button></td></tr>';
            });
            $('#ssid_security_body').html(s || emptyRow(5, 'Tidak ada profil keamanan.'));
        }).fail(function (xhr) { $('#ssid_config_body, #ssid_security_body').html(emptyRow(6, errMsg(xhr))); });
    }
    $('#tab_ssid').on('click', '.js-show-pass', function (e) {
        e.preventDefault();
        var $p = $(this).siblings('.rw-pass'), shown = $p.data('shown');
        $p.text(shown ? '••••••' : ($p.data('pass') || '(kosong)')).data('shown', !shown);
        $(this).text(shown ? 'lihat' : 'sembunyikan');
    });
    $('#ssid_config_body').on('click', '.js-ssid-config', function () {
        var id = $(this).closest('tr').data('id');
        var x = state.caps.configurations.find(function (c) { return c.id === id; });
        $('#form_ssid')[0].reset();
        $('#ssid_type').val('configuration'); $('#ssid_id').val(x.id);
        $('#ssid_title').text('Konfigurasi ' + x.name);
        $('#ssid_name').val(x.ssid); $('#ssid_name_wrap').show();
        // password lives in a security profile unless this configuration holds its own
        $('#ssid_pass_wrap').toggle(x.passphrase !== null);
        $('#md_ssid').modal('show');
    });
    $('#ssid_security_body').on('click', '.js-ssid-security', function () {
        var id = $(this).closest('tr').data('id');
        var x = state.caps.securities.find(function (c) { return c.id === id; });
        $('#form_ssid')[0].reset();
        $('#ssid_type').val('security'); $('#ssid_id').val(x.id);
        $('#ssid_title').text('Password WiFi ' + x.name);
        $('#ssid_name_wrap').hide(); $('#ssid_pass_wrap').show();
        $('#md_ssid').modal('show');
    });
    $('#btn_ssid_gen').on('click', function () { $('#ssid_pass').val(genPass(10)); });
    $('#form_ssid').on('submit', function (e) {
        e.preventDefault();
        var $btn = $(this).find('[type=submit]');
        var data = { type: $('#ssid_type').val(), id: $('#ssid_id').val(), ssid: $('#ssid_name').val().trim(), passphrase: $('#ssid_pass').val().trim() };
        var go = function () { post(URL.ssidSave, data, $btn, function () { $('#md_ssid').modal('hide'); loadSsid(); }); };
        if (data.passphrase) {
            confirmBox('Ganti password WiFi?', 'Semua perangkat yang memakai WiFi ini akan terputus dan harus memasukkan password baru.', go, true);
        } else {
            go();
        }
    });

    // ------------------------------------------------------------ logs
    var logTimer;
    function loadLogs() {
        $('#logs_body').html(emptyRow(5, 'Memuat...'));
        return $.getJSON(URL.logs, { q: $('#logs_search').val() }).done(function (res) {
            var html = '';
            (res.logs || []).forEach(function (l) {
                html += '<tr><td class="text-nowrap">' + esc(l.time) + '</td><td>' + esc(l.user) + '</td><td class="rw-muted">' + esc(l.target) + '</td>' +
                    '<td>' + esc(l.description) + '</td><td>' + (l.success ? '<span class="bcl-pill is-good">Berhasil</span>' : '<span class="bcl-pill is-bad">Gagal</span>') + '</td></tr>';
            });
            $('#logs_body').html(html || emptyRow(5, 'Belum ada perubahan.'));
        });
    }
    $('#logs_search').on('input', function () { clearTimeout(logTimer); logTimer = setTimeout(loadLogs, 400); });

    // ------------------------------------------------------------ tabs
    var loaders = { users: loadUsers, profiles: loadProfiles, active: loadActive, queues: loadQueues, ssid: loadSsid, logs: loadLogs };
    $('a[data-toggle="tab"]').on('shown.bs.tab', function () {
        var key = $(this).data('load');
        if (!state.loaded[key]) { state.loaded[key] = true; loaders[key](); }
    });
    $('[data-reload]').on('click', function () { loaders[$(this).data('reload')](); });

    // ?q=a1 (from Daftar Kamar > WiFi > Atur) opens the list filtered on that room
    try { $('#users_search').val(new URLSearchParams(window.location.search).get('q') || ''); } catch (e) {}
    loadStatus().always(function () { state.loaded.users = true; loadUsers(); });
});
</script>
@endif
@endsection
