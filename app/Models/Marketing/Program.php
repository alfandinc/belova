<?php

namespace App\Models\Marketing;

use App\Models\Marketing\Concerns\HasStatusLogs;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Program Marketing: a campaign of ONE business unit (brand), with targets, linked promo / event /
 * content plan and a Manager / Head Manager / Ceo approval. History lives in marketing_status_logs.
 */
class Program extends Model
{
    use HasStatusLogs, SoftDeletes;

    protected $table = 'marketing_programs';

    public const STATUS = [
        'draft' => 'Draft',
        'diajukan' => 'Menunggu ACC',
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
        'penjualan' => 'Penjualan tindakan / produk',
        'lainnya' => 'Lainnya',
    ];

    /** Roles that approve a program. Making / running one is MarketingAccess (Marketing, Admin). */
    public const APPROVER_ROLES = ['Manager', 'Head Manager', 'Ceo'];

    /** Roles that may open the program pages (and the Program row of Rencana Tahunan). */
    public const VIEWER_ROLES = ['Marketing', 'Admin', 'Finance', 'Manager', 'Head Manager', 'Ceo'];

    /** Fields whose change after approval needs a new approval (the kebutuhan list too, see ProgramController). */
    public const KEY_FIELDS = ['nama', 'tujuan', 'brand', 'tanggal_mulai', 'tanggal_selesai', 'proposal_path'];

    protected $fillable = [
        'nama', 'tujuan', 'brand', 'tanggal_mulai', 'tanggal_selesai', 'pic_id', 'proposal_path', 'proposal_nama',
        'status', 'approved_by', 'approved_at', 'evaluasi',
        'created_by', 'updated_by',
    ];

    protected $casts = [
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
        'approved_at' => 'datetime',
    ];

    public function targets()
    {
        return $this->hasMany(ProgramTarget::class, 'program_id')->orderBy('urutan')->orderBy('id');
    }

    /** Needs with their budget; the program's anggaran is their sum. */
    public function kebutuhan()
    {
        return $this->hasMany(ProgramKebutuhan::class, 'program_id')->orderBy('urutan')->orderBy('id');
    }

    public function links()
    {
        return $this->hasMany(ProgramLink::class, 'program_id');
    }

    public function contentPlans()
    {
        return $this->hasMany(ContentPlan::class, 'program_id');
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

    public static function isApprover(?User $user): bool
    {
        return $user !== null && $user->hasAnyRole(self::APPROVER_ROLES);
    }

    public static function isViewer(?User $user): bool
    {
        return $user !== null && $user->hasAnyRole(self::VIEWER_ROLES);
    }
}
