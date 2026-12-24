{{-- Campaign tab of Timeline & Program (rencana_tahunan/index.blade.php) --}}
    <div class="cp-top">
        <div>
            <h4>Campaign</h4>
            <p>Kegiatan pendukung program: event, promo dan konten dalam satu periode.</p>
        </div>
        <div class="cp-top-actions">
            @if($canManage)
                <button type="button" class="btn btn-primary cp-new" id="cgAdd"><i class="fas fa-plus mr-1"></i> Campaign</button>
            @endif
        </div>
    </div>

@include('marketing.rencana_tahunan.partials.tablist', ['id' => 'pkCampaignTable'])

@include('marketing.program.partials.campaign_modal', ['pilihProgram' => true])
