<?php

namespace App\Models\Marketing;

use App\Models\Marketing\Concerns\HasStatusLogs;
use App\Models\User;
use App\Support\Marketing\MarketingAccess;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Program Kerja: ONE business unit (brand), 1+ tujuan, big targets and campaigns (each holding event / promo /
 * konten); Manager / Head Manager / Ceo approval. History lives in marketing_status_logs.
 */
class Program extends Model
{
    use HasStatusLogs, SoftDeletes;

    protected $table = 'marketing_programs';

    public const STATUS = [
        'draft' => 'Draft',
        'diajukan' => 'Menunggu approval',
        'disetujui' => 'Disetujui',
        'ditolak' => 'Ditolak',
        'berjalan' => 'Berjalan',
        'selesai' => 'Selesai',
        'batal' => 'Batal',
    ];

    public const TUJUAN = [
        'akuisisi' => 'Akuisisi pasien baru',
        'retensi' => 'Retensi / kunjungan ulang',
        'awareness' => 'Awareness',
        'penjualan' => 'Penjualan / omset',
        'lainnya' => 'Lainnya',
    ];

    /** Roles that approve a program. Making / running one is MarketingAccess (Marketing, Admin). */
    public const APPROVER_ROLES = ['Manager', 'Head Manager', 'Ceo'];

    /** Roles that may open the program pages (and the Program row of Rencana Tahunan). */
    public const VIEWER_ROLES = ['Marketing', 'Admin', 'Finance', 'Manager', 'Head Manager', 'Ceo'];

    /** Fields whose change after approval needs a new approval (the kebutuhan list too, see ProgramController). */
    public const KEY_FIELDS = ['nama', 'tujuan', 'brand', 'tanggal_mulai', 'tanggal_selesai', 'plafon_anggaran'];

    protected $fillable = [
        'nama', 'tujuan', 'brand', 'tanggal_mulai', 'tanggal_selesai', 'plafon_anggaran', 'pic_id',
        'status', 'approved_by', 'approved_at', 'evaluasi',
        'created_by', 'updated_by',
    ];

    protected $casts = [
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
        'approved_at' => 'datetime',
        'tujuan' => 'array',
    ];

    /** Big targets of the program itself (campaign / item targets live on the campaign). */
    public function targets()
    {
        return $this->hasMany(ProgramTarget::class, 'program_id')->whereNull('campaign_id')->orderBy('urutan')->orderBy('id');
    }

    /** General budget lines of the program (not part of a campaign). */
    public function kebutuhan()
    {
        return $this->hasMany(ProgramKebutuhan::class, 'program_id')->whereNull('campaign_id')->orderBy('urutan')->orderBy('id');
    }

    /** Every budget line: the program's own and its campaigns' (incl. per item). */
    public function allKebutuhan()
    {
        return $this->hasMany(ProgramKebutuhan::class, 'program_id');
    }

    /** Every event / promo / konten link of the program's campaigns. */
    public function links()
    {
        return $this->hasMany(ProgramLink::class, 'program_id');
    }

    public function campaigns()
    {
        return $this->hasMany(Campaign::class, 'program_id')->orderBy('tanggal_mulai')->orderBy('id');
    }

    /** @return string[] tujuan keys */
    public function tujuanList(): array
    {
        return is_array($this->tujuan) ? array_values($this->tujuan) : [];
    }

    public function tujuanLabel(): string
    {
        return implode(', ', array_map(fn ($k) => self::TUJUAN[$k] ?? $k, $this->tujuanList()));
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
        return self::STATUS[$this->status] ?? $this->status;
    }

    /**
     * Programs that wait for this user: approval (program or campaign) for approvers; to revise or to start for Marketing.
     * Same rules as perluAlasan(); used by the menu badge, the bell and the "Perlu tindakan" filter.
     */
    public static function perluTindakan(User $user)
    {
        $approver = self::isApprover($user);
        $marketing = MarketingAccess::isMarketing($user);
        $today = today()->toDateString();
        $campaign = fn ($w, array $program, string $status, bool $tiba = false) => $w->orWhere(fn ($x) => $x->whereIn('status', $program)
            ->whereHas('campaigns', fn ($c) => $c->where('status', $status)->when($tiba, fn ($t) => $t->where('tanggal_mulai', '<=', $today))));

        return static::query()->where(function ($w) use ($approver, $marketing, $today, $campaign) {
            $w->whereRaw('1 = 0');
            if ($approver) {
                $w->orWhere('status', 'diajukan');
                $campaign($w, ['disetujui', 'berjalan'], 'diajukan');
            }
            if ($marketing) {
                $w->orWhere('status', 'ditolak')->orWhere(fn ($x) => $x->where('status', 'disetujui')->where('tanggal_mulai', '<=', $today));
                $campaign($w, ['disetujui', 'berjalan'], 'ditolak');
                $campaign($w, ['berjalan'], 'disetujui', true);
            }
        });
    }

    /** Why the program is in perluTindakan(), in short words; empty when nothing waits for this user. */
    public function perluAlasan(User $user): array
    {
        $out = [];
        $n = fn (string $status, bool $tiba = false) => $this->campaigns->where('status', $status)
            ->filter(fn ($c) => !$tiba || $c->tanggal_mulai->lte(today()))->count();
        $aktif = in_array($this->status, ['disetujui', 'berjalan'], true);
        if (self::isApprover($user)) {
            if ($this->status === 'diajukan') {
                $out[] = 'menunggu approval Anda';
            }
            if ($aktif && ($k = $n('diajukan'))) {
                $out[] = $k . ' campaign menunggu approval Anda';
            }
        }
        if (MarketingAccess::isMarketing($user)) {
            if ($this->status === 'ditolak') {
                $out[] = 'perlu direvisi';
            }
            if ($this->status === 'disetujui' && $this->tanggal_mulai->lte(today())) {
                $out[] = 'siap dimulai';
            }
            if ($aktif && ($k = $n('ditolak'))) {
                $out[] = $k . ' campaign perlu direvisi';
            }
            if ($this->status === 'berjalan' && ($k = $n('disetujui', true))) {
                $out[] = $k . ' campaign siap dimulai';
            }
        }

        return $out;
    }

    public static function isApprover(?User $user): bool
    {
        return $user !== null && $user->hasAnyRole(self::APPROVER_ROLES);
    }

    public static function isViewer(?User $user): bool
    {
        return $user !== null && $user->hasAnyRole(self::VIEWER_ROLES);
    }
}
