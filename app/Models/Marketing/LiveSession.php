<?php

namespace App\Models\Marketing;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/** One live broadcast of a business unit; its figures are kept per platform (LiveResult). */
class LiveSession extends Model
{
    protected $table = 'marketing_live_sessions';

    protected $fillable = ['brand', 'topik', 'host', 'mulai', 'selesai', 'catatan', 'created_by', 'updated_by'];

    protected $casts = ['mulai' => 'datetime', 'selesai' => 'datetime'];

    /** The tables come with a migration. */
    public static function ready(): bool
    {
        static $ready;

        return $ready ??= Schema::hasTable('marketing_live_results');
    }

    public function results()
    {
        return $this->hasMany(LiveResult::class, 'live_session_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getMenitAttribute(): int
    {
        return (int) round($this->mulai->diffInMinutes($this->selesai));
    }
}
