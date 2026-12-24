{{-- Program Kerja tab of Timeline & Program (rencana_tahunan/index.blade.php) --}}
    <div class="cp-top">
        <div>
            <h4>Program Kerja</h4>
            <p>Rencana kerja tiap unit bisnis: target, campaign dan anggarannya.</p>
        </div>
        <div class="cp-top-actions">
            @if($canManage)
                <a href="{{ url('/marketing/program/baru') }}" class="btn btn-primary cp-new" id="pgAdd"><i class="fas fa-plus mr-1"></i> Program</a>
            @endif
        </div>
    </div>

@include('marketing.rencana_tahunan.partials.tablist', ['id' => 'pkProgramTable', 'perlu' => true])
