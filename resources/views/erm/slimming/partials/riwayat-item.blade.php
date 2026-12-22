{{-- One slimming tindakan in "Riwayat Tindakan Slimming" ($riwayatTindakan, $quota from SlimmingController::packageQuotas) --}}
@php
    $isCurrentVisit = (string) $riwayatTindakan->visitation_id === (string) $visitation->id;
    $hasQuota = $quota && ($quota['rf_total'] !== null || $quota['inject_total'] !== null);
    $sisa = fn ($total, $used) => $total === null ? null : max($total - $used, 0);
@endphp
<div class="slimming-tindakan-history-item" data-riwayat-id="{{ $riwayatTindakan->id }}" data-multi-visit-usage-id="{{ $riwayatTindakan->multi_visit_usage_id ?? '' }}">
    <div class="slimming-tindakan-history-head">
        <div class="slimming-tindakan-history-main">
            <h5 class="slimming-list-item-title">
                {{ optional($riwayatTindakan->tindakan)->nama ?? 'Tindakan Slimming' }}
                @if($quota && $quota['session_total'])
                    <span class="badge badge-light border ml-1">Sesi {{ $quota['session'] }}/{{ $quota['session_total'] }}</span>
                @endif
            </h5>
            <div class="slimming-tindakan-history-meta">
                <span>{{ optional($riwayatTindakan->tanggal_tindakan)->format('d/m/Y') ?? '-' }}</span>
                @if($isCurrentVisit)
                    <span class="slimming-current-visit">Kunjungan ini</span>
                @endif
                @if(! $hasQuota)
                    <span class="text-muted" title="Isi Total RF / Inject paket di master Tindakan">&middot; kuota belum diatur</span>
                @endif
            </div>
        </div>
        <div class="slimming-tindakan-actions">
            <a href="{{ route('erm.tindakan.inform-consent', ['id' => $riwayatTindakan->tindakan_id, 'visitation_id' => $riwayatTindakan->visitation_id]) }}" target="_blank" class="btn btn-outline-secondary btn-sm">Inform Consent</a>
            @if($isCurrentVisit)
                <button type="button" class="btn btn-outline-danger btn-sm js-cancel-slimming-riwayat" data-riwayat-id="{{ $riwayatTindakan->id }}" data-multi-visit-usage-id="{{ $riwayatTindakan->multi_visit_usage_id ?? '' }}">Batal</button>
            @endif
        </div>
    </div>

    @if($hasQuota)
        <div class="slimming-quota" data-package="{{ $quota['package_key'] ?? '' }}">
            <div class="slimming-quota-summary">
                @if($quota['rf_total'] !== null)
                    <span class="slimming-quota-pill">RF paket: <b class="js-quota-rf">{{ $quota['rf_used'] }}/{{ $quota['rf_total'] }}</b> &middot; sisa <b class="js-quota-rf-sisa">{{ $sisa($quota['rf_total'], $quota['rf_used']) }}</b></span>
                @endif
                @if($quota['inject_total'] !== null)
                    <span class="slimming-quota-pill">Inject paket: <b class="js-quota-inject">{{ $quota['inject_used'] }}/{{ $quota['inject_total'] }}</b> &middot; sisa <b class="js-quota-inject-sisa">{{ $sisa($quota['inject_total'], $quota['inject_used']) }}</b></span>
                @endif
            </div>
            <form class="slimming-quota-form js-slimming-pemakaian-form" action="{{ route('erm.slimming.pemakaian', $riwayatTindakan->id) }}">
                <span class="text-muted">Dipakai sesi ini:</span>
                <label>RF <input type="number" name="rf_used" min="0" class="form-control form-control-sm" value="{{ (int) $riwayatTindakan->rf_used }}" @if($quota['rf_total'] === null) disabled @endif></label>
                <label>Inject <input type="number" name="inject_used" min="0" class="form-control form-control-sm" value="{{ (int) $riwayatTindakan->inject_used }}" @if($quota['inject_total'] === null) disabled @endif></label>
                <button type="submit" class="btn btn-sm btn-outline-primary">Simpan</button>
            </form>
        </div>
    @endif
</div>
