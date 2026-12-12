<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Changes made to the MikroTik router from Belova (passwords are never stored here). */
class WifiRouterLog extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'wifi_router_logs';
    protected $guarded = ['id'];
    protected $casts = ['data' => 'array', 'success' => 'boolean'];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
