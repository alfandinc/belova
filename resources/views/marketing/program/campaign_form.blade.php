@extends('layouts.marketing.app')
@section('title', $campaignId ? 'Edit campaign' : 'Campaign baru')
@section('navbar')
@include('layouts.marketing.navbar')
@endsection

@push('styles')
@include('marketing.partials.workflow_styles')
<style>
@include('marketing.program.partials.styles')
</style>
@endpush

@section('content')
<div class="container-fluid cp-page pd-page pk-form-page">
    <nav class="pk-crumb" aria-label="Lokasi">
        <a href="{{ url('/marketing/program') }}">Program Kerja</a>
        <i class="fas fa-chevron-right" aria-hidden="true"></i><a href="{{ url('/marketing/program/' . $programId . '?tab=campaign') }}" id="cfCrumbProgram">Program</a>
        @if($campaignId)
            <i class="fas fa-chevron-right" aria-hidden="true"></i><a href="{{ url('/marketing/program/' . $programId . '/campaign/' . $campaignId) }}" id="cfCrumbCampaign">Campaign</a>
        @endif
        <i class="fas fa-chevron-right" aria-hidden="true"></i><span>{{ $campaignId ? 'Edit' : 'Campaign baru' }}</span>
    </nav>
    <div class="pk-form-head">
        <h1 id="cfTitle">{{ $campaignId ? 'Edit campaign' : 'Campaign baru' }}</h1>
    </div>
    <div class="alert alert-warning small d-none" id="cfReapprove">Campaign ini sudah disetujui. Mengubah nama, periode atau biaya umum akan <b>mengirim ulang ke Manager</b> untuk di-approve. Rencana kontribusi, event, promo dan konten bisa diubah tanpa approval ulang.</div>

    <form id="cfForm" class="pk-oneform" autocomplete="off" novalidate>
        <section class="pk-form-sec" data-sec="info">
            <div class="form-row">
                <div class="form-group col-md">
                    <label for="cfNama">Nama campaign <span class="text-danger">*</span></label>
                    <input type="text" id="cfNama" class="form-control" maxlength="150" placeholder="mis. Glow Ramadan">
                </div>
                <div class="form-group col-6 col-md-auto pk-w-date">
                    <label for="cfMulai">Mulai <span class="text-danger">*</span></label>
                    <input type="text" id="cfMulai" class="form-control" placeholder="Tanggal mulai" readonly>
                </div>
                <div class="form-group col-6 col-md-auto pk-w-date">
                    <label for="cfSelesai">Selesai <span class="text-danger">*</span></label>
                    <input type="text" id="cfSelesai" class="form-control" placeholder="Tanggal selesai" readonly>
                </div>
                <div class="form-group col-md-auto pk-w-pic">
                    <label for="cfPic">PIC</label>
                    <select id="cfPic" class="form-control">
                        <option value="">— belum ditentukan —</option>
                        @foreach($users as $u)
                            <option value="{{ $u->id }}">{{ $u->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 small wf-muted mt-n2 mb-2" id="cfPeriodeHint"></div>
                <div class="w-100"></div>
                <div class="form-group col-md-7">
                    <label for="cfDesk">Deskripsi singkat</label>
                    <textarea id="cfDesk" class="form-control" rows="1" maxlength="5000" placeholder="Ide / pesan utama campaign"></textarea>
                </div>
                <div class="form-group col-md-5">
                    <label for="cfProposal">Proposal</label>
                    <label class="pk-file mb-0">
                        <input type="file" id="cfProposal" class="sr-only" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx">
                        <span class="btn btn-sm btn-light"><i class="fas fa-paperclip mr-1" aria-hidden="true"></i>Pilih file</span>
                        <span class="pk-file-name" id="cfProposalName">PDF / Word / Excel / PowerPoint, maks 20 MB</span>
                    </label>
                    <small class="wf-muted d-block mt-1" id="cfProposalNow"></small>
                </div>
            </div>
        </section>

        <section class="pk-form-sec d-none" data-sec="kontribusi" id="cfKontribusiSec">
            <h2 class="pk-form-sec-t"><i class="fas fa-bullseye" aria-hidden="true"></i>Rencana kontribusi <small>Opsional. Bagian target program yang diharapkan dari campaign ini.</small></h2>
            <div class="table-responsive">
                <table class="pk-edit-table">
                    <thead><tr><th style="min-width:200px">Target program</th><th class="num" style="width:160px">Angka target</th><th class="num" style="width:180px">Rencana campaign lain</th><th style="width:200px">Kontribusi campaign ini</th></tr></thead>
                    <tbody id="cfKontribusi"></tbody>
                </table>
            </div>
            <button type="button" class="btn btn-sm btn-link px-0 pk-add" id="cfAddKontribusi"><i class="fas fa-plus mr-1"></i>Isi rencana kontribusi</button>
        </section>

        <section class="pk-form-sec" data-sec="biaya">
            <h2 class="pk-form-sec-t"><i class="fas fa-wallet" aria-hidden="true"></i>Biaya umum <small>Opsional. Biaya yang tidak terikat satu event, promo atau konten.</small></h2>
            <div class="table-responsive">
                <table class="pk-edit-table">
                    <thead><tr><th style="min-width:150px">Kategori</th><th style="min-width:200px">Kebutuhan</th><th style="width:90px">Jumlah</th><th style="width:150px">Harga satuan</th><th class="num" style="width:140px">Subtotal</th><th style="width:44px"></th></tr></thead>
                    <tbody id="cfBiaya"></tbody>
                    <tfoot><tr><td colspan="4">Total biaya umum</td><td class="num" id="cfTotal">Rp 0</td><td></td></tr></tfoot>
                </table>
            </div>
            <button type="button" class="btn btn-sm btn-link px-0 pk-add" id="cfAddBiaya"><i class="fas fa-plus mr-1"></i>Tambah biaya</button>
        </section>

        <div class="pk-step-error" role="alert" hidden></div>
        <footer class="pk-step-foot">
            <a class="btn btn-light" href="{{ $campaignId ? url('/marketing/program/' . $programId . '/campaign/' . $campaignId) : url('/marketing/program/' . $programId . '?tab=campaign') }}">Batal</a>
            <span class="pk-foot-sum ml-2 d-none d-md-inline">{{ $campaignId ? 'Event, promo & konten diatur di halaman campaign.' : 'Setelah disimpan, tambahkan event, promo & konten di halaman campaign.' }}</span>
            <span class="pk-step-gap"></span>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-2"></i>Simpan</button>
        </footer>
    </form>
</div>
@endsection

@push('scripts')
<script src="{{ asset('vendor/sweetalert2-11/sweetalert2.all.min.js') }}"></script>
<script src="{{ asset('vendor/flatpickr-4.6.13/l10n/id.js') }}"></script>
@include('marketing.partials.workflow_scripts')
<script>
$(function () {
@include('marketing.program.partials.js_common')
    var PROGRAM_ID = @json($programId), CAMPAIGN_ID = @json($campaignId);
@include('marketing.program.partials.js_campaign_form')
});
</script>
@endpush
