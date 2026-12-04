<?php

namespace App\Support\Dashboard;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\View;
use Spatie\Permission\Models\Permission;

/**
 * Registry of the home dashboard widgets (config/dashboard_widgets.php). Visibility is the Spatie
 * permission "dashboard.widget.{key}", given to roles on the Widget Dashboard admin page.
 */
class DashboardWidgets
{
    public const PERMISSION_PREFIX = 'dashboard.widget.';

    /**
     * Groups the dashboard shows the widgets in, in display order (config "group"). A widget without a known
     * group goes to "lainnya". Each group is a collapsible section on the dashboard.
     */
    public const GROUPS = [
        'operasional' => ['label' => 'Operasional Hari Ini', 'icon' => 'activity', 'sub' => 'Antrian, dokter praktik, resep, lab, stok, kasir, dan buku menu'],
        'keuangan' => ['label' => 'Omset', 'icon' => 'trending-up', 'sub' => 'Omset, target, dan sumber omset'],
        'penjualan' => ['label' => 'Penjualan', 'icon' => 'shopping-bag', 'sub' => 'Tindakan, obat & produk, dan lab terlaris'],
        'pasien' => ['label' => 'Pasien', 'icon' => 'users', 'sub' => 'Statistik, retensi, dan kepuasan pasien'],
        'marketing' => ['label' => 'Marketing', 'icon' => 'share-2', 'sub' => 'Pasien baru, referral, dan omset marketing'],
        'sdm' => ['label' => 'SDM & Tim', 'icon' => 'briefcase', 'sub' => 'Karyawan, dokter, daily journal, dan ulang tahun'],
        'kos' => ['label' => 'Kos BCL', 'icon' => 'home', 'sub' => 'Kamar, sewa, dan kas kos'],
        'lainnya' => ['label' => 'Alat Bantu', 'icon' => 'tool', 'sub' => 'Pencarian harga dan lainnya'],
    ];

    /** The widgets in their groups: [['key', 'label', 'icon', 'sub', 'widgets' => Collection], ...], empty groups left out. */
    public static function grouped(Collection $widgets): array
    {
        return collect(self::GROUPS)
            ->map(fn ($group, $key) => ['key' => $key] + $group + ['widgets' => $widgets->where('group', $key)->values()])
            ->filter(fn ($group) => $group['widgets']->isNotEmpty())
            ->values()
            ->all();
    }

    /** @return Collection<string, object> keyed by widget key, ordered for display */
    public static function all(): Collection
    {
        return collect(config('dashboard_widgets', []))
            // A widget removed from the code but still in a stale config cache (production before
            // config:cache) is skipped instead of showing "Data widget gagal dimuat"
            ->filter(fn (array $config) => empty($config['class']) || class_exists($config['class']))
            ->map(function (array $config, string $key) {
                $view = $config['view'] ?? null;

                return (object) [
                    'id' => $key,
                    'key' => $key,
                    'widget_name' => $config['name'] ?? $key,
                    'description' => $config['description'] ?? null,
                    'icon' => $config['icon'] ?? 'grid',
                    'class' => $config['class'] ?? null,
                    'component_path' => $view,
                    'resolved_view' => $view,
                    'view_exists' => $view ? View::exists($view) : false,
                    'column_span' => max(1, min(12, (int) ($config['span'] ?? 6))),
                    'order' => (int) ($config['order'] ?? 0),
                    'group' => array_key_exists($config['group'] ?? '', self::GROUPS) ? $config['group'] : 'lainnya',
                    'uses_period' => (bool) ($config['uses_period'] ?? false),
                    'permission' => self::permissionName($key),
                    'data' => [],
                    'summary' => [],
                    'error' => null,
                ];
            })
            // Group order first (GROUPS), then "order" inside the group
            ->sortBy(fn ($w) => [array_search($w->group, array_keys(self::GROUPS)), $w->order]);
    }

    public static function permissionName(string $key): string
    {
        return self::PERMISSION_PREFIX . $key;
    }

    /** Widgets the user may see through any of their roles (or a direct permission). */
    public static function forUser(?User $user): Collection
    {
        if (!$user) {
            return collect();
        }

        // checkPermissionTo returns false (instead of throwing) for a permission not created yet
        return self::all()
            ->filter(fn ($widget) => $user->checkPermissionTo($widget->permission))
            ->values();
    }

    /**
     * Statistics widgets whose data is the same for every user and not live (operasional widgets, Kasir,
     * Kepuasan, Daily Journal, etc. stay fresh): cached briefly by DashboardCache.
     */
    private const CACHED = [
        'revenue_klinik', 'sumber_omset', 'retensi_pasien', 'pasien',
        'tindakan_terlaris', 'obat_terlaris', 'lab_terlaris', 'akuisisi_pasien', 'omset_marketing', 'kinerja_dokter',
    ];

    /** Fills ->data from the widget's class; a failing widget gets ->error instead of breaking the page. */
    public static function load(Collection $widgets, User $user, array $filter): Collection
    {
        return $widgets->each(function ($widget) use ($user, $filter) {
            if (!$widget->class) {
                return;
            }

            try {
                // Statistics widgets (not per user, not live) come from DashboardCache
                $widget->data = in_array($widget->key, self::CACHED, true)
                    ? DashboardCache::remember('widget:' . $widget->key, [$filter['start_date'], $filter['end_date']], $filter['period_end'],
                        fn () => app($widget->class)->data($user, $filter))
                    : app($widget->class)->data($user, $filter);
            } catch (\Throwable $e) {
                report($e);
                $widget->error = 'Data widget gagal dimuat.';

                return;
            }

            // The conclusion is extra: if a rule trips over unexpected data, the widget still shows
            try {
                $widget->summary = Summary::for($widget->key, $widget->data);
            } catch (\Throwable $e) {
                report($e);
            }
        });
    }

    /** Creates the permission of every configured widget, so new widgets show up on the admin page. */
    public static function syncPermissions(): void
    {
        foreach (self::all() as $widget) {
            Permission::findOrCreate($widget->permission, 'web');
        }
    }
}
