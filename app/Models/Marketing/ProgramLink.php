<?php

namespace App\Models\Marketing;

use Illuminate\Database\Eloquent\Model;

/** An event / promo / konten (content plan) / live inside a campaign of a program; one item → one campaign. */
class ProgramLink extends Model
{
    protected $table = 'marketing_program_links';

    /** Items managed from the campaign page, with their own measures and costs. A live only points to its campaign (picked in the Live page). */
    public const TYPES = ['event', 'promo', 'konten'];

    public const TYPE_LABEL = ['event' => 'Event', 'promo' => 'Promo', 'konten' => 'Konten', 'live' => 'Live'];

    protected $fillable = ['program_id', 'campaign_id', 'linkable_type', 'linkable_id'];

    public function program()
    {
        return $this->belongsTo(Program::class, 'program_id');
    }

    public function campaign()
    {
        return $this->belongsTo(Campaign::class, 'campaign_id');
    }
}
