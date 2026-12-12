<?php

namespace App\Http\Controllers\BCL;

use App\Http\Controllers\Controller;
use App\Models\BCL\Rooms;
use App\Models\WifiRouterLog;
use App\Services\Mikrotik\MikrotikException;
use App\Services\Mikrotik\MikrotikService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * Kos BCL > Pengaturan > Router WiFi: hotspot users (password, speed, on/off), who is online, speed limits
 * per network (simple queues), SSID/password of the access points (CAPsMAN) and a log of every change.
 * The page itself makes no router call; each tab loads its data by AJAX so a router outage only shows an error.
 */
class RouterWifiController extends Controller
{
    public function __construct(private MikrotikService $router)
    {
    }

    public function index()
    {
        $rooms = Rooms::orderedForMapping()->get(['id', 'room_name', 'floor']);

        return view('bcl.router_wifi.index', [
            'rooms' => $rooms,
            'configured' => $this->router->configured(),
            'host' => config('services.mikrotik.host'),
            'port' => config('services.mikrotik.port'),
            'kosSsid' => config('services.mikrotik.kos_ssid'),
            'tvSsid' => config('services.mikrotik.tv_ssid'),
        ]);
    }

    /** Router identity + the lists the forms need (hotspot servers and profiles). */
    public function status()
    {
        return $this->run(fn () => [
            'info' => $this->router->info(),
            'servers' => $this->router->hotspotServers(),
            'profiles' => $this->router->hotspotProfiles(),
        ]);
    }

    public function users()
    {
        return $this->run(function () {
            $online = [];
            foreach ($this->router->activeSessions() as $s) {
                $online[$s['user']] = ($online[$s['user']] ?? 0) + 1;
            }
            $profiles = collect($this->router->hotspotProfiles())->keyBy('name');
            $rooms = $this->router->roomsByHotspotUser();

            $users = array_map(function ($u) use ($online, $profiles, $rooms) {
                $guestOf = MikrotikService::guestBase($u['name']);
                $room = $rooms[mb_strtolower($guestOf ?? $u['name'])] ?? null;
                $limit = MikrotikService::seconds($u['limit_uptime']);

                return $u + [
                    'online' => $online[$u['name']] ?? 0,
                    'rate_limit' => $profiles[$u['profile']]['rate_limit'] ?? '',
                    'shared_users' => (int) ($profiles[$u['profile']]['shared_users'] ?? 0),
                    'room_id' => $guestOf ? null : ($room['id'] ?? null),
                    'room_name' => $room['name'] ?? null,
                    'room_linked' => $room['linked'] ?? false,
                    'guest_of' => $guestOf,
                    // online time left for a guest access (router counts limit-uptime against uptime)
                    'remaining' => $limit ? max(0, $limit - MikrotikService::seconds($u['uptime'])) : null,
                ];
            }, $this->router->hotspotUsers());

            return ['users' => $users];
        });
    }

    public function saveUser(Request $request)
    {
        $data = Validator::make($request->all(), [
            'id' => 'nullable|string|max:20',
            'name' => 'required_without:id|nullable|string|max:60|regex:/^[^\s]+$/',
            'server' => 'nullable|string|max:60',
            'password' => 'nullable|string|min:4|max:60|regex:/^[^\s]+$/',
            'profile' => 'required|string|max:60',
            'comment' => 'nullable|string|max:120',
            'room_id' => 'nullable|exists:bcl_rooms,id',
            'kick' => 'nullable|boolean',
        ], [
            'name.regex' => 'Username tidak boleh mengandung spasi.',
            'password.regex' => 'Password tidak boleh mengandung spasi.',
            'password.min' => 'Password minimal 4 karakter.',
        ])->validate();

        return $this->run(function () use ($data) {
            $password = $data['password'] ?? null;
            if ($data['id'] ?? null) {
                $user = $this->router->hotspotUserById($data['id']);
                if (! $user) {
                    throw new MikrotikException('User hotspot tidak ditemukan di router (mungkin sudah dihapus lewat WinBox). Muat ulang halaman.');
                }
                $changes = ['profile' => $data['profile'], 'comment' => (string) ($data['comment'] ?? '')];
                if ($password) {
                    $changes['password'] = $password;
                }
                $this->router->setHotspotUser($user['id'], $changes);
                $name = $user['name'];
                $server = $user['server'];
                $notes = array_filter([
                    $password ? 'password diganti' : null,
                    $user['profile'] !== $data['profile'] ? 'profil ' . $user['profile'] . ' → ' . $data['profile'] : null,
                    $user['comment'] !== (string) ($data['comment'] ?? '') ? 'komentar diubah' : null,
                ]);
                $kicked = $password && ! empty($data['kick']) ? $this->router->kickHotspotUser($name) : 0;
                if ($password && empty($data['kick'])) {
                    // devices stay online now, but must log in with the new password next time
                    $this->router->clearCookies($name);
                }
                if ($kicked) {
                    $notes[] = $kicked . ' perangkat diputus';
                }
                $this->router->log('user_update', 'hotspot:' . $name, 'Ubah user hotspot ' . $name . ($notes ? ': ' . implode(', ', $notes) : ''));
            } else {
                $name = $data['name'];
                if ($this->router->findHotspotUser($name)) {
                    throw new MikrotikException('Username ' . $name . ' sudah ada di router.');
                }
                $password = $password ?: MikrotikService::generatePassword();
                $server = $data['server'] ?: 'all';
                $this->router->addHotspotUser($server, $name, $password, $data['profile'], (string) ($data['comment'] ?? ''));
                $this->router->log('user_add', 'hotspot:' . $name, 'Tambah user hotspot ' . $name . ' (server ' . $server . ', profil ' . $data['profile'] . ')');
            }

            if ($data['room_id'] ?? null) {
                $this->router->syncRoomWifi((int) $data['room_id'], $name, $password, $server);
            } elseif ($password && ($room = $this->router->roomsByHotspotUser()[mb_strtolower($name)] ?? null)) {
                // user named after a room (a1 = A1): keep the room's WiFi card up to date
                $this->router->syncRoomWifi((int) $room['id'], $name, $password, $server);
            }

            return ['message' => 'User ' . $name . ' tersimpan di router.', 'name' => $name, 'password' => $password];
        });
    }

    public function toggleUser(Request $request)
    {
        $data = $request->validate(['id' => 'required|string|max:20', 'disabled' => 'required|boolean']);

        return $this->run(function () use ($data) {
            $user = $this->router->hotspotUserById($data['id']);
            if (! $user) {
                throw new MikrotikException('User hotspot tidak ditemukan di router.');
            }
            $disabled = (bool) $data['disabled'];
            $this->router->setHotspotUser($user['id'], ['disabled' => $disabled]);
            $kicked = $disabled ? $this->router->kickHotspotUser($user['name']) : 0;
            $this->router->log($disabled ? 'user_disable' : 'user_enable', 'hotspot:' . $user['name'],
                ($disabled ? 'Nonaktifkan' : 'Aktifkan') . ' user hotspot ' . $user['name'] . ($kicked ? ' (' . $kicked . ' perangkat diputus)' : ''));

            return ['message' => 'User ' . $user['name'] . ($disabled ? ' dinonaktifkan' : ' diaktifkan') . ($kicked ? ', ' . $kicked . ' perangkat diputus' : '') . '.'];
        });
    }

    public function kickUser(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:60']);

        return $this->run(function () use ($data) {
            $kicked = $this->router->kickHotspotUser($data['name']);
            $this->router->log('user_reset', 'hotspot:' . $data['name'], 'Reset perangkat ' . $data['name'] . ': ' . $kicked . ' perangkat diputus, login otomatis dihapus');

            return ['message' => 'Perangkat ' . $data['name'] . ' direset (' . $kicked . ' diputus). Jatah perangkat kosong lagi.'];
        });
    }

    /**
     * New random password for many hotspot users at once (e.g. every kos room), optionally disconnecting all
     * their devices and saved logins so each user starts again at 0/N devices. Returns the new passwords with
     * the current tenant of each room, to hand out by WhatsApp.
     */
    public function bulkPassword(Request $request)
    {
        $data = $request->validate([
            'ids' => 'required|array|min:1|max:300',
            'ids.*' => 'string|max:20',
            'kick' => 'nullable|boolean',
        ]);

        return $this->run(function () use ($data) {
            $users = collect($this->router->hotspotUsers())->keyBy('id');
            $rooms = $this->router->roomsByHotspotUser();
            $tenants = $this->router->currentTenants();
            $kick = ! empty($data['kick']);
            $results = [];
            $failed = [];

            foreach (array_unique($data['ids']) as $id) {
                $user = $users[$id] ?? null;
                if (! $user || MikrotikService::guestBase($user['name']) !== null) {
                    continue; // guest accesses keep their own password
                }
                $room = $rooms[mb_strtolower($user['name'])] ?? null;
                try {
                    $password = MikrotikService::generatePassword();
                    $this->router->setHotspotUser($user['id'], ['password' => $password]);
                    $kicked = $kick ? $this->router->kickHotspotUser($user['name']) : 0;
                    if (! $kick) {
                        $this->router->clearCookies($user['name']);
                    }
                    if ($room) {
                        $this->router->syncRoomWifi((int) $room['id'], $user['name'], $password, $user['server']);
                    }
                    $tenant = $room ? ($tenants[$room['id']] ?? null) : null;
                    $results[] = [
                        'name' => $user['name'],
                        'password' => $password,
                        'room_name' => $room['name'] ?? null,
                        'tenant' => $tenant['nama'] ?? null,
                        'phone' => $tenant['phone'] ?? null,
                        'kicked' => $kicked,
                    ];
                } catch (MikrotikException $e) {
                    $failed[] = $user['name'] . ' (' . $e->getMessage() . ')';
                }
            }

            usort($results, fn ($a, $b) => strnatcasecmp($a['room_name'] ?? $a['name'], $b['room_name'] ?? $b['name']));
            $this->router->log('bulk_password', 'hotspot:massal',
                'Ganti password massal ' . count($results) . ' user' . ($kick ? ' + reset perangkat (' . array_sum(array_column($results, 'kicked')) . ' diputus)' : '')
                . ($failed ? '; gagal: ' . implode(', ', $failed) : ''),
                ['users' => array_column($results, 'name'), 'failed' => $failed], ! $failed);

            return [
                'message' => count($results) . ' password diganti' . ($failed ? ', ' . count($failed) . ' gagal' : '') . '.',
                'results' => $results,
                'failed' => $failed,
            ];
        });
    }

    /** Temporary access for a visitor: own device quota, stopped by the router after N days online. */
    public function addGuest(Request $request)
    {
        $data = $request->validate(['id' => 'required|string|max:20', 'days' => 'required|integer|min:1|max:30', 'note' => 'nullable|string|max:60']);

        return $this->run(function () use ($data) {
            $base = $this->router->hotspotUserById($data['id']);
            if (! $base || MikrotikService::guestBase($base['name']) !== null) {
                throw new MikrotikException('User hotspot tidak ditemukan.');
            }
            $room = $this->router->roomsByHotspotUser()[mb_strtolower($base['name'])] ?? null;
            $comment = trim('Tamu ' . ($room ? 'kamar ' . $room['name'] : $base['name']) . ' ' . ($data['note'] ?? '')) . ' | dibuat ' . now()->format('d/m/Y') . ' oleh ' . (auth()->user()->name ?? '-');
            $guest = $this->router->addGuestUser($base, (int) $data['days'], mb_substr($comment, 0, 120));
            $this->router->log('guest_add', 'hotspot:' . $guest['name'], 'Akses tamu ' . $guest['name'] . ' untuk ' . ($room ? 'kamar ' . $room['name'] : $base['name']) . ', ' . $data['days'] . ' hari online');

            return $guest + [
                'message' => 'Akses tamu ' . $guest['name'] . ' dibuat.',
                'days' => (int) $data['days'],
                'room_name' => $room['name'] ?? null,
            ];
        });
    }

    /** Only guest users ("a1-tamu1") can be removed here; room/staff users stay managed in WinBox. */
    public function removeGuest(Request $request)
    {
        $data = $request->validate(['id' => 'required|string|max:20']);

        return $this->run(function () use ($data) {
            $user = $this->router->hotspotUserById($data['id']);
            if (! $user || MikrotikService::guestBase($user['name']) === null) {
                throw new MikrotikException('Hanya akses tamu yang bisa dihapus dari sini.');
            }
            $this->router->removeHotspotUser($user);
            $this->router->log('guest_remove', 'hotspot:' . $user['name'], 'Hapus akses tamu ' . $user['name']);

            return ['message' => 'Akses tamu ' . $user['name'] . ' dihapus.'];
        });
    }

    public function profiles()
    {
        return $this->run(fn () => ['profiles' => $this->router->hotspotProfiles()]);
    }

    public function saveProfile(Request $request)
    {
        $data = $request->validate([
            'id' => 'nullable|string|max:20',
            'name' => 'required_without:id|nullable|string|max:60|regex:/^[^\s]+$/',
            'upload' => 'required|numeric|min:0|max:10000',
            'download' => 'required|numeric|min:0|max:10000',
            'shared_users' => 'required|integer|min:1|max:100',
        ], ['name.regex' => 'Nama profil tidak boleh mengandung spasi (pakai - atau _).']);

        return $this->run(function () use ($data) {
            $current = null;
            if ($data['id'] ?? null) {
                $current = collect($this->router->hotspotProfiles())->firstWhere('id', $data['id']);
                if (! $current) {
                    throw new MikrotikException('Profil tidak ditemukan di router.');
                }
            }
            $rate = MikrotikService::rateLimit((float) $data['upload'], (float) $data['download'], $current['rate_limit'] ?? '');
            $name = $current['name'] ?? $data['name'];
            $this->router->saveHotspotProfile($current['id'] ?? null, $name, $rate, (int) $data['shared_users']);
            $this->router->log($current ? 'profile_update' : 'profile_add', 'profile:' . $name,
                ($current ? 'Ubah' : 'Tambah') . ' profil kecepatan ' . $name . ': ' . ($current ? ($current['rate_limit'] ?: 'tanpa batas') . ' → ' : '') . $rate . ', ' . $data['shared_users'] . ' perangkat/user');

            return ['message' => 'Profil ' . $name . ' tersimpan (' . $rate . ').'];
        });
    }

    public function active()
    {
        return $this->run(function () {
            $rooms = $this->router->roomsByHotspotUser();

            return ['sessions' => array_map(fn ($s) => $s + ['room_name' => $rooms[mb_strtolower($s['user'])]['name'] ?? null], $this->router->activeSessions())];
        });
    }

    public function removeActive(Request $request)
    {
        $data = $request->validate(['id' => 'required|string|max:20', 'user' => 'nullable|string|max:60', 'mac' => 'nullable|string|max:30']);

        return $this->run(function () use ($data) {
            $this->router->removeActive($data['id']);
            if (! empty($data['user']) && ! empty($data['mac'])) {
                $this->router->clearCookies($data['user'], $data['mac']); // or the device logs straight back in
            }
            $this->router->log('session_kick', 'hotspot:' . ($data['user'] ?? '-'), 'Putuskan perangkat ' . ($data['mac'] ?? '') . ' (user ' . ($data['user'] ?? '-') . ')');

            return ['message' => 'Perangkat diputus.'];
        });
    }

    public function queues()
    {
        return $this->run(fn () => ['queues' => $this->router->simpleQueues()]);
    }

    public function saveQueue(Request $request)
    {
        $data = $request->validate([
            'id' => 'required|string|max:20',
            'upload' => 'required|numeric|min:0|max:100000',
            'download' => 'required|numeric|min:0|max:100000',
            'disabled' => 'required|boolean',
        ]);

        return $this->run(function () use ($data) {
            $queue = collect($this->router->simpleQueues())->firstWhere('id', $data['id']);
            if (! $queue) {
                throw new MikrotikException('Queue tidak ditemukan di router.');
            }
            if ($queue['dynamic']) {
                throw new MikrotikException('Queue ' . $queue['name'] . ' dibuat otomatis oleh router (misal dari DHCP), tidak bisa diubah dari sini.');
            }
            $limit = MikrotikService::rateLimit((float) $data['upload'], (float) $data['download']);
            $this->router->setSimpleQueue($queue['id'], $limit, (bool) $data['disabled']);
            $this->router->log('queue_update', 'queue:' . $queue['name'], 'Ubah batas kecepatan ' . $queue['name'] . ': ' . $queue['max_limit'] . ' → ' . $limit . ($data['disabled'] ? ' (dinonaktifkan)' : ''));

            return ['message' => 'Batas kecepatan ' . $queue['name'] . ' tersimpan (' . $limit . ').'];
        });
    }

    public function ssid()
    {
        return $this->run(fn () => $this->router->capsman());
    }

    public function saveSsid(Request $request)
    {
        $data = $request->validate([
            'type' => 'required|in:security,configuration',
            'id' => 'required|string|max:20',
            'ssid' => 'nullable|string|max:32',
            'passphrase' => 'nullable|string|min:8|max:63',
        ], ['passphrase.min' => 'Password WiFi (WPA) minimal 8 karakter.']);

        return $this->run(function () use ($data) {
            $caps = $this->router->capsman();
            if (! $caps['available']) {
                throw new MikrotikException('CAPsMAN tidak tersedia di router ini.');
            }
            if ($data['type'] === 'security') {
                $row = collect($caps['securities'])->firstWhere('id', $data['id']);
                if (! $row || empty($data['passphrase'])) {
                    throw new MikrotikException('Profil keamanan tidak ditemukan atau password kosong.');
                }
                $this->router->setCapsSecurityPassphrase($row['id'], $data['passphrase']);
                $this->router->log('ssid_password', 'caps-security:' . $row['name'], 'Ganti password WiFi (security ' . $row['name'] . ')');

                return ['message' => 'Password WiFi (' . $row['name'] . ') diganti. Perangkat yang terhubung perlu login ulang dengan password baru.'];
            }

            $row = collect($caps['configurations'])->firstWhere('id', $data['id']);
            if (! $row) {
                throw new MikrotikException('Konfigurasi SSID tidak ditemukan.');
            }
            $ssid = filled($data['ssid'] ?? null) && $data['ssid'] !== $row['ssid'] ? $data['ssid'] : null;
            $pass = $row['passphrase'] !== null && filled($data['passphrase'] ?? null) ? $data['passphrase'] : null;
            if ($ssid === null && $pass === null) {
                return ['message' => 'Tidak ada perubahan.'];
            }
            $this->router->setCapsConfiguration($row['id'], $ssid, $pass);
            $this->router->log('ssid_update', 'caps-config:' . $row['name'], 'Ubah konfigurasi WiFi ' . $row['name'] . ': ' . implode(', ', array_filter([
                $ssid ? 'SSID ' . $row['ssid'] . ' → ' . $ssid : null,
                $pass ? 'password diganti' : null,
            ])));

            return ['message' => 'Konfigurasi WiFi ' . $row['name'] . ' tersimpan.'];
        });
    }

    public function logs(Request $request)
    {
        $logs = WifiRouterLog::with('user:id,name')
            ->when($request->q, fn ($q, $term) => $q->where(fn ($w) => $w->where('target', 'like', "%$term%")->orWhere('description', 'like', "%$term%")))
            ->latest('id')
            ->limit(300)
            ->get()
            ->map(fn ($l) => [
                'time' => optional($l->created_at)->format('d/m/Y H:i'),
                'user' => optional($l->user)->name ?? 'Sistem',
                'action' => $l->action,
                'target' => $l->target,
                'description' => $l->description,
                'success' => $l->success,
            ]);

        return response()->json(['logs' => $logs]);
    }

    /** Run router calls; router errors come back as a 422 with a readable message. */
    private function run(callable $callback)
    {
        try {
            return response()->json($callback());
        } catch (MikrotikException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
