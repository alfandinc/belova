<?php

namespace App\Support\Marketing;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

/**
 * Who may run the marketing workflows. Every Marketing user can approve (agreed 2026-10-20);
 * each approval is recorded in the status log, so "who and when" stays visible.
 */
class MarketingAccess
{
    public const ROLES = ['Marketing', 'Admin'];

    /** Who has the Promo tab and menu; only ROLES may change promos and codes. */
    public const PROMO_VIEWERS = ['Marketing', 'Admin', 'Finance', 'Manager'];

    /** Who may look at the Live report; only ROLES record lives. */
    public const LIVE_VIEWERS = ['Marketing', 'Admin', 'Finance', 'Manager'];

    public static function isMarketing(?User $user): bool
    {
        return $user !== null && $user->hasAnyRole(self::ROLES);
    }

    public static function authorizePromo(): void
    {
        abort_unless(self::isMarketing(Auth::user()), 403, 'Hanya tim Marketing yang dapat mengubah promo dan kodenya.');
    }

    public static function canViewPromo(?User $user): bool
    {
        return $user !== null && $user->hasAnyRole(self::PROMO_VIEWERS);
    }

    /** Users that can be assigned marketing work (content PIC, designer). */
    public static function users()
    {
        try {
            return User::role('Marketing')->orderBy('name')->get(['id', 'name']);
        } catch (\Throwable $e) {
            return User::orderBy('name')->get(['id', 'name']);
        }
    }
}
