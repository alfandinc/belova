<?php

namespace App\Models\Marketing;

use App\Support\Marketing\LiveMetrics;
use Illuminate\Database\Eloquent\Model;

/** Figures of one live on one platform, as typed in from its report (LiveMetrics::KOLOM). */
class LiveResult extends Model
{
    protected $table = 'marketing_live_results';

    protected $guarded = ['id'];

    protected $casts = [
        'gmv' => 'integer', 'produk_terjual' => 'integer', 'penonton' => 'integer', 'impresi' => 'integer', 'tayangan' => 'integer',
        'durasi_tonton' => 'integer', 'tayangan_1m' => 'integer', 'persen_komentar' => 'float', 'rasio_follower' => 'float',
        'rasio_ketuk_pratinjau' => 'float', 'ctr' => 'float', 'persen_pesanan' => 'float', 'persen_dibagikan' => 'float', 'rasio_like' => 'float',
    ];

    public function session()
    {
        return $this->belongsTo(LiveSession::class, 'live_session_id');
    }

    /** Every figure of this platform, the calculated ones too. @return array<string, int|float|null> */
    public function angka(): array
    {
        $r = [];
        foreach (LiveMetrics::isian($this->platform) as $k) {
            $r[$k] = $this->{$k};
        }

        return array_intersect_key(LiveMetrics::hitung($r, $this->session->menit), array_flip(LiveMetrics::kolom($this->platform)));
    }
}
