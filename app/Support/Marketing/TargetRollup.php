<?php

namespace App\Support\Marketing;

use App\Models\Marketing\Campaign;
use App\Models\Marketing\ProgramTarget;

/**
 * How much of each program target its campaigns plan to contribute ("rencana kontribusi"). Only a plan: what counts
 * as achieved is measured on the program. Activity measures of event / promo / konten are never part of it.
 * Targets add up per metrik (+ label); percentage metrik (retensi) are never summed.
 * Pure (no database): targets come in as ['metrik' => string, 'label' => ?string, 'target' => float].
 */
class TargetRollup
{
    public static function key(string $metrik, ?string $label): string
    {
        return $metrik . '|' . mb_strtolower(trim((string) $label));
    }

    /** @return array<string, ?float> key => total (null for a percentage metrik) */
    public static function campaign(array $kontribusi): array
    {
        $out = [];
        foreach ($kontribusi as $t) {
            $k = self::key($t['metrik'], $t['label'] ?? null);
            if (in_array($t['metrik'], ProgramTarget::PERSEN, true)) {
                $out[$k] = null;
                continue;
            }
            $out[$k] = ($out[$k] ?? 0.0) + (float) $t['target'];
        }

        return $out;
    }

    /**
     * @param array $campaigns list of ['status' => string, 'totals' => campaign() result]
     * @return array<int, array{key:string, metrik:string, label:?string, target_besar:?float, dari_campaign:?float, tertutup:?int}>
     */
    public static function program(array $bigTargets, array $campaigns): array
    {
        $rows = [];
        foreach ($bigTargets as $t) {
            $k = self::key($t['metrik'], $t['label'] ?? null);
            $rows[$k] = ['key' => $k, 'metrik' => $t['metrik'], 'label' => $t['label'] ?? null,
                'target_besar' => ($rows[$k]['target_besar'] ?? 0.0) + (float) $t['target'], 'dari_campaign' => null];
        }

        $sums = [];
        foreach ($campaigns as $c) {
            if (in_array($c['status'], Campaign::NON_AKTIF, true)) {
                continue;
            }
            foreach ($c['totals'] as $k => $v) {
                if (!isset($rows[$k])) {
                    [$metrik, $label] = explode('|', $k, 2);
                    $rows[$k] = ['key' => $k, 'metrik' => $metrik, 'label' => $label !== '' ? $label : null, 'target_besar' => null, 'dari_campaign' => null];
                }
                if ($v !== null) {
                    $sums[$k] = ($sums[$k] ?? 0.0) + (float) $v;
                }
            }
        }

        foreach ($rows as $k => &$r) {
            $persen = in_array($r['metrik'], ProgramTarget::PERSEN, true);
            $r['dari_campaign'] = $persen ? null : ($sums[$k] ?? 0.0);
            $r['tertutup'] = !$persen && $r['target_besar'] > 0
                ? (int) round($r['dari_campaign'] / $r['target_besar'] * 100)
                : null;
        }
        unset($r);

        return array_values($rows);
    }
}
