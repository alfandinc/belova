<?php

namespace App\Models\Marketing;

use Illuminate\Database\Eloquent\Model;

/** A promo or event that belongs to a program (linkable_type: promo / event). */
class ProgramLink extends Model
{
    protected $table = 'marketing_program_links';

    public const TYPES = ['promo', 'event'];

    protected $fillable = ['program_id', 'linkable_type', 'linkable_id'];

    public function program()
    {
        return $this->belongsTo(Program::class, 'program_id');
    }
}
