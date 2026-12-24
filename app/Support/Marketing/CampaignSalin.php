<?php

namespace App\Support\Marketing;

use App\Models\Marketing\Campaign;
use App\Models\Marketing\MarketingEvent;
use App\Models\Marketing\Program;
use App\Models\Marketing\ProgramLink;
use App\Models\Marketing\Promo;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Copies a campaign to a new start date. Results, spending, evaluasi, proposal and promo codes are not copied. */
class CampaignSalin
{
    public static function buat(Campaign $asal, Program $p, string $nama, Carbon $mulai, bool $denganItem, int $userId): Campaign
    {
        $geser = (int) round($asal->tanggal_mulai->copy()->startOfDay()->diffInDays($mulai, false));
        $akhir = $asal->tanggal_selesai->copy()->addDays($geser)->min($p->tanggal_selesai);

        $c = Campaign::create([
            'program_id' => $p->id, 'nama' => $nama, 'deskripsi' => $asal->deskripsi, 'pic_id' => $asal->pic_id,
            'tanggal_mulai' => $mulai, 'tanggal_selesai' => $akhir, 'status' => 'draft', 'created_by' => $userId,
        ]);

        $baru = ['' => null];   // 'type|old id' => new id; '' = the campaign itself
        foreach ($denganItem ? $asal->links->whereIn('linkable_type', ['event', 'promo']) : [] as $l) {
            $id = $l->linkable_type === 'event'
                ? self::event((int) $l->linkable_id, $geser, $akhir)
                : self::promo((int) $l->linkable_id, $geser, $akhir);
            if ($id) {
                $baru[$l->linkable_type . '|' . $l->linkable_id] = $id;
                ProgramLink::create(['program_id' => $p->id, 'campaign_id' => $c->id, 'linkable_type' => $l->linkable_type, 'linkable_id' => $id]);
            }
        }
        // a promo tied to an event works only there: tie the copy to the copied event (or to the same one)
        foreach ($asal->links->where('linkable_type', 'promo') as $l) {
            if ($promoBaru = $baru['promo|' . $l->linkable_id] ?? null) {
                $events = Promo::find($l->linkable_id)->events()->pluck('marketing_event.id')->map(fn ($id) => $baru['event|' . $id] ?? $id);
                Promo::find($promoBaru)->events()->sync($events);
            }
        }
        foreach (['kebutuhan' => ['realisasi' => null], 'targets' => ['realisasi_manual' => null]] as $rel => $kosong) {
            foreach ($asal->{$rel} as $row) {
                $key = $row->linkable_type ? $row->linkable_type . '|' . $row->linkable_id : '';
                // planned share of the program targets belongs to the old program
                if (!array_key_exists($key, $baru) || ($rel === 'targets' && $key === '')) {
                    continue;
                }
                $row->replicate()->fill($kosong + ['program_id' => $p->id, 'campaign_id' => $c->id, 'linkable_id' => $baru[$key]])->save();
            }
        }
        $c->logStatus('buat', null, 'draft', 'Disalin dari campaign ' . $asal->nama);

        return $c;
    }

    private static function event(int $id, int $geser, Carbon $akhir): ?int
    {
        $e = MarketingEvent::find($id);
        if (!$e) {
            return null;
        }
        $new = $e->replicate(['dokumen_proposal', 'dokumen_laporan', 'status', 'kode_event']);
        $new->status = 'aktif';
        $new->kode_event = self::kode((string) $e->kode_event);
        $new->tanggal_mulai = self::tanggal($e->tanggal_mulai, $geser, $akhir);
        $new->tanggal_selesai = self::tanggal($e->tanggal_selesai, $geser, $akhir);
        $new->save();

        return $new->id;
    }

    private static function promo(int $id, int $geser, Carbon $akhir): ?int
    {
        $old = Promo::with('promoItems')->find($id);
        if (!$old) {
            return null;
        }
        $new = $old->replicate(['voucher_image']);
        $new->start_date = self::tanggal($old->start_date, $geser, $akhir);
        $new->end_date = self::tanggal($old->end_date, $geser, $akhir);
        $disk = Storage::disk(VoucherPrint::DISK);
        if ($old->voucher_image && $disk->exists($old->voucher_image)) {
            $path = 'promo-voucher/' . Str::random(40) . '.' . pathinfo($old->voucher_image, PATHINFO_EXTENSION);
            if ($disk->copy($old->voucher_image, $path)) {
                $new->voucher_image = $path;
            }
        }
        $new->save();
        foreach ($old->promoItems as $item) {
            $item->replicate()->fill(['promo_id' => $new->id])->save();
        }

        return $new->id;
    }

    /** Moved along with the campaign, never past its end; the time of day stays. */
    private static function tanggal($d, int $geser, Carbon $akhir): ?Carbon
    {
        if (!$d) {
            return null;
        }
        $d = Carbon::parse($d)->addDays($geser);

        return $d->toDateString() > $akhir->toDateString() ? $d->setDate($akhir->year, $akhir->month, $akhir->day) : $d;
    }

    /** Event codes are unique (patients' referral code): GLOW, GLOW-2, GLOW-3 … */
    private static function kode(string $kode): string
    {
        $dasar = Str::limit(preg_replace('/-\d{1,2}$/', '', $kode) ?: 'EVENT', 94, '');
        for ($i = 2; MarketingEvent::where('kode_event', $dasar . '-' . $i)->exists(); $i++);

        return $dasar . '-' . $i;
    }
}
