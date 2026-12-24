<?php

namespace App\Models\Marketing;

use App\Models\Marketing\Concerns\HasStatusLogs;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Campaign of a Program Kerja: its own period (inside the program's), targets, budget lines and
 * event / promo / konten items. Same statuses as Program; history in marketing_status_logs.
 */
class Campaign extends Model
{
    use HasStatusLogs, SoftDeletes;

    protected $table = 'marketing_campaigns';

    /** Statuses whose targets and budget no longer count in the program totals. */
    public const NON_AKTIF = ['batal', 'ditolak'];

    /** Fields whose change after approval needs a new approval (budget lines too, see CampaignController). */
    public const KEY_FIELDS = ['nama', 'tanggal_mulai', 'tanggal_selesai'];

    protected $fillable = [
        'program_id', 'nama', 'deskripsi', 'tanggal_mulai', 'tanggal_selesai', 'pic_id', 'proposal_path', 'proposal_nama',
        'status', 'approved_by', 'approved_at', 'evaluasi', 'created_by', 'updated_by',
    ];

    protected $casts = [
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
        'approved_at' => 'datetime',
    ];

    public function program()
    {
        return $this->belongsTo(Program::class, 'program_id');
    }

    /** Every target of the campaign: its own (linkable null) and per item. */
    public function targets()
    {
        return $this->hasMany(ProgramTarget::class, 'campaign_id')->orderBy('urutan')->orderBy('id');
    }

    /** Every budget line of the campaign: general (linkable null) and per item. */
    public function kebutuhan()
    {
        return $this->hasMany(ProgramKebutuhan::class, 'campaign_id')->orderBy('urutan')->orderBy('id');
    }

    public function links()
    {
        return $this->hasMany(ProgramLink::class, 'campaign_id');
    }

    public function pic()
    {
        return $this->belongsTo(User::class, 'pic_id');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getStatusLabelAttribute(): string
    {
        return Program::STATUS[$this->status] ?? $this->status;
    }

    /**
     * What happens to this campaign when its program is closed: "selesai" when it ran (running, or approved with its
     * start date reached or money spent), "batal" when it never did, null when it is already closed.
     */
    public function statusSaatProgramSelesai(): ?string
    {
        return match ($this->status) {
            'berjalan' => 'selesai',
            'disetujui' => $this->tanggal_mulai->lte(today()) || $this->kebutuhan->whereNotNull('realisasi')->isNotEmpty() ? 'selesai' : 'batal',
            'draft', 'diajukan' => 'batal',
            default => null,
        };
    }

    public function isAktif(): bool
    {
        return !in_array($this->status, self::NON_AKTIF, true);
    }
}
