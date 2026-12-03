<?php

namespace App\Models\Marketing;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Marketing\ContentReport;
use App\Models\Marketing\ContentBrief;
use App\Models\Marketing\Concerns\HasStatusLogs;

class ContentPlan extends Model
{
    use HasFactory, HasStatusLogs;

    protected $table = 'marketing_content_plans';

    protected $fillable = [
        'judul',
        'brand',
        'program_id', // Program Marketing this content belongs to (optional)
        'deskripsi',
        'caption',
        'mention',
        'tanggal_produksi',
        'tanggal_publish',
        'platform',
        'status',
        'assigned_to',
        'jenis_konten',
        'konten_pilar',
        'target_audience',
        'link_asset',
        'link_referensi',
        'link_publikasi',
        'catatan',
        'gambar_referensi', // Gambar referensi
    ];

    protected $casts = [
        'platform' => 'array',
        'jenis_konten' => 'array',
        'brand' => 'array',
        'tanggal_produksi' => 'date',
        'tanggal_publish' => 'datetime',
        'link_publikasi' => 'array',
    ];

    public function reports()
    {
        return $this->hasMany(ContentReport::class, 'content_plan_id');
    }

    public function briefs()
    {
        return $this->hasMany(ContentBrief::class, 'content_plan_id');
    }

    public function designRequests()
    {
        return $this->hasMany(DesignRequest::class, 'content_plan_id');
    }

    public function assignedTo()
    {
        return $this->belongsTo(\App\Models\User::class, 'assigned_to');
    }

    /**
     * Only Story: an Instagram story has no shareable post link (and expires in 24 hours), so it can be
     * marked Published without one and is not listed as "tanpa link" for the insights.
     */
    public function isStoryOnly(): bool
    {
        $jenis = array_values(array_filter((array) ($this->jenis_konten ?? [])));

        return $jenis !== [] && !array_diff($jenis, ['Story']);
    }
}
