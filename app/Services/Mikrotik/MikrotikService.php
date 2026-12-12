<?php

namespace App\Services\Mikrotik;

use App\Models\BCL\RoomWifi;
use App\Models\BCL\Rooms;
use App\Models\BCL\tr_renter;
use App\Models\WifiRouterLog;
use Carbon\Carbon;

/**
 * The only router operations Belova performs: hotspot users/profiles/active sessions, simple queues and
 * CAPsMAN SSID/passphrase. Anything else (firewall, interfaces, users of the router itself) stays in WinBox.
 */
class MikrotikService
{
    /** Hotspot's built-in row "counters and limits for trial users". */
    public const TRIAL_USER = 'default-trial';

    private ?RouterOsClient $client = null;

    public function configured(): bool
    {
        return filled(config('services.mikrotik.host')) && filled(config('services.mikrotik.user'));
    }

    public function client(): RouterOsClient
    {
        if (! $this->configured()) {
            throw new MikrotikException('Router belum diatur. Isi MIKROTIK_HOST, MIKROTIK_PORT, MIKROTIK_USER dan MIKROTIK_PASSWORD di file .env server, lalu jalankan php artisan config:cache.');
        }
        if (! $this->client) {
            $client = new RouterOsClient(
                (string) config('services.mikrotik.host'),
                (int) config('services.mikrotik.port', 8728),
                max(2, (int) config('services.mikrotik.timeout', 5)),
            );
            $client->connect((string) config('services.mikrotik.user'), (string) config('services.mikrotik.password'));
            $this->client = $client;
        }

        return $this->client;
    }

    // ------------------------------------------------------------ router info

    public function info(): array
    {
        $identity = $this->client()->query('/system/identity/print')[0]['name'] ?? '';
        $resource = $this->client()->query('/system/resource/print')[0] ?? [];

        return [
            'identity' => $identity,
            'version' => $resource['version'] ?? '',
            'board' => $resource['board-name'] ?? '',
            'uptime' => $resource['uptime'] ?? '',
        ];
    }

    // ------------------------------------------------------------ hotspot

    public function hotspotServers(): array
    {
        return array_map(fn ($r) => [
            'name' => $r['name'] ?? '',
            'interface' => $r['interface'] ?? '',
            'disabled' => ($r['disabled'] ?? 'false') === 'true',
        ], $this->client()->query('/ip/hotspot/print'));
    }

    public function hotspotUsers(): array
    {
        $rows = [];
        foreach ($this->client()->query('/ip/hotspot/user/print') as $r) {
            if (($r['name'] ?? '') === self::TRIAL_USER) {
                continue;
            }
            $rows[] = [
                'id' => $r['.id'] ?? '',
                'server' => $r['server'] ?? 'all',
                'name' => $r['name'] ?? '',
                'password' => $r['password'] ?? '',
                'profile' => $r['profile'] ?? 'default',
                'comment' => $r['comment'] ?? '',
                'disabled' => ($r['disabled'] ?? 'false') === 'true',
                'uptime' => $r['uptime'] ?? '',
                'limit_uptime' => $r['limit-uptime'] ?? '',
                'bytes_in' => (int) ($r['bytes-in'] ?? 0),
                'bytes_out' => (int) ($r['bytes-out'] ?? 0),
            ];
        }

        return $rows;
    }

    /** Temporary guest users are named "<room user>-tamu<N>" (a1-tamu1). Returns the room user, or null. */
    public static function guestBase(string $name): ?string
    {
        return preg_match('/^(.+)-tamu\d+$/i', $name, $m) ? $m[1] : null;
    }

    /** RouterOS duration ("1w2d3h4m5s", "00:30:00") to seconds. */
    public static function seconds(string $duration): int
    {
        $duration = trim($duration);
        if ($duration === '') {
            return 0;
        }
        if (preg_match('/^(\d+):(\d+):(\d+)$/', $duration, $m)) {
            return $m[1] * 3600 + $m[2] * 60 + $m[3];
        }
        $total = 0;
        preg_match_all('/(\d+)(w|d|h|m|s)/', $duration, $parts, PREG_SET_ORDER);
        foreach ($parts as [, $n, $unit]) {
            $total += (int) $n * ['w' => 604800, 'd' => 86400, 'h' => 3600, 'm' => 60, 's' => 1][$unit];
        }

        return $total;
    }

    /** Create the next free "<base>-tamuN" user; the router itself stops it after $days of online time. */
    public function addGuestUser(array $base, int $days, string $comment): array
    {
        $taken = collect($this->hotspotUsers())->pluck('name')->map(fn ($n) => mb_strtolower($n))->all();
        $n = 1;
        while (in_array(mb_strtolower($base['name'] . '-tamu' . $n), $taken, true)) {
            $n++;
        }
        $name = $base['name'] . '-tamu' . $n;
        $password = self::generatePassword();
        $this->client()->query('/ip/hotspot/user/add', [
            'server' => $base['server'] ?: 'all',
            'name' => $name,
            'password' => $password,
            'profile' => $base['profile'],
            'limit-uptime' => $days . 'd',
            'comment' => $comment,
        ]);

        return ['name' => $name, 'password' => $password];
    }

    /** Remove a hotspot user together with its sessions and saved logins. */
    public function removeHotspotUser(array $user): void
    {
        $this->kickHotspotUser($user['name']);
        $this->client()->query('/ip/hotspot/user/remove', ['.id' => $user['id']]);
    }

    public function findHotspotUser(string $name): ?array
    {
        foreach ($this->client()->query('/ip/hotspot/user/print', [], ['name' => $name]) as $r) {
            return ['id' => $r['.id'] ?? '', 'name' => $r['name'] ?? '', 'password' => $r['password'] ?? '', 'disabled' => ($r['disabled'] ?? 'false') === 'true'];
        }

        return null;
    }

    public function hotspotUserById(string $id): ?array
    {
        foreach ($this->hotspotUsers() as $u) {
            if ($u['id'] === $id) {
                return $u;
            }
        }

        return null;
    }

    /** @param array{password?: string, profile?: string, comment?: string, disabled?: bool, server?: string} $attributes */
    public function setHotspotUser(string $id, array $attributes): void
    {
        $allowed = array_intersect_key($attributes, array_flip(['password', 'profile', 'comment', 'disabled', 'server']));
        if ($allowed) {
            $this->client()->query('/ip/hotspot/user/set', ['.id' => $id] + $allowed);
        }
    }

    public function addHotspotUser(string $server, string $name, string $password, string $profile, string $comment = ''): void
    {
        $this->client()->query('/ip/hotspot/user/add', [
            'server' => $server,
            'name' => $name,
            'password' => $password,
            'profile' => $profile,
            'comment' => $comment !== '' ? $comment : null,
        ]);
    }

    public function hotspotProfiles(): array
    {
        return array_map(fn ($r) => [
            'id' => $r['.id'] ?? '',
            'name' => $r['name'] ?? '',
            'rate_limit' => $r['rate-limit'] ?? '',
            'shared_users' => $r['shared-users'] ?? '1',
            'session_timeout' => $r['session-timeout'] ?? '',
        ], $this->client()->query('/ip/hotspot/user/profile/print'));
    }

    public function saveHotspotProfile(?string $id, string $name, string $rateLimit, int $sharedUsers): void
    {
        $attributes = ['rate-limit' => $rateLimit, 'shared-users' => $sharedUsers];
        if ($id) {
            $this->client()->query('/ip/hotspot/user/profile/set', ['.id' => $id] + $attributes);
        } else {
            $this->client()->query('/ip/hotspot/user/profile/add', ['name' => $name] + $attributes);
        }
    }

    public function activeSessions(): array
    {
        return array_map(fn ($r) => [
            'id' => $r['.id'] ?? '',
            'server' => $r['server'] ?? '',
            'user' => $r['user'] ?? '',
            'address' => $r['address'] ?? '',
            'mac' => $r['mac-address'] ?? '',
            'uptime' => $r['uptime'] ?? '',
            'bytes_in' => (int) ($r['bytes-in'] ?? 0),
            'bytes_out' => (int) ($r['bytes-out'] ?? 0),
        ], $this->client()->query('/ip/hotspot/active/print'));
    }

    public function removeActive(string $id): void
    {
        $this->client()->query('/ip/hotspot/active/remove', ['.id' => $id]);
    }

    /**
     * Disconnect every device logged in as this hotspot user and drop its login cookies, otherwise the
     * devices log straight back in (cookie / mac-cookie login). Returns how many devices were disconnected.
     */
    public function kickHotspotUser(string $name): int
    {
        $count = 0;
        foreach ($this->client()->query('/ip/hotspot/active/print', [], ['user' => $name]) as $r) {
            $this->removeActive($r['.id']);
            $count++;
        }
        $this->clearCookies($name);

        return $count;
    }

    /**
     * Remove the hotspot's saved logins (IP > Hotspot > Cookies) for a user, optionally for one device only.
     * Without this a device that logged in before keeps getting in automatically until the cookie expires,
     * even after the password changed.
     */
    public function clearCookies(string $user, ?string $mac = null): int
    {
        try {
            $rows = $this->client()->query('/ip/hotspot/cookie/print', [], ['user' => $user]);
        } catch (MikrotikException $e) {
            return 0;
        }
        $count = 0;
        foreach ($rows as $r) {
            if ($mac && strcasecmp($r['mac-address'] ?? '', $mac) !== 0) {
                continue;
            }
            $this->client()->query('/ip/hotspot/cookie/remove', ['.id' => $r['.id']]);
            $count++;
        }

        return $count;
    }

    // ------------------------------------------------------------ simple queues (per VLAN / per device limits)

    public function simpleQueues(): array
    {
        $rows = [];
        foreach ($this->client()->query('/queue/simple/print') as $r) {
            if (str_starts_with($r['name'] ?? '', '<hotspot-')) {
                continue; // created by hotspot for each logged-in user; follows the user profile
            }
            $target = $r['target'] ?? '';
            $rows[] = [
                'id' => $r['.id'] ?? '',
                'name' => $r['name'] ?? '',
                'target' => $target,
                'max_limit' => $r['max-limit'] ?? '0/0',
                'parent' => $r['parent'] ?? 'none',
                'queue' => $r['queue'] ?? '', // queue type "upload/download", e.g. pcq-upload-default/pcq-download-default
                // created by the router itself (DHCP lease rate limit etc.): read-only, comes back if removed
                'dynamic' => ($r['dynamic'] ?? 'false') === 'true',
                // one device (x.x.x.x/32) rather than a whole network
                'single' => (bool) preg_match('#^[\d.]+(/32)?$#', $target),
                'comment' => $r['comment'] ?? '',
                'disabled' => ($r['disabled'] ?? 'false') === 'true',
            ];
        }

        return $rows;
    }

    public function setSimpleQueue(string $id, string $maxLimit, bool $disabled): void
    {
        $this->client()->query('/queue/simple/set', ['.id' => $id, 'max-limit' => $maxLimit, 'disabled' => $disabled]);
    }

    // ------------------------------------------------------------ CAPsMAN (SSID + WiFi password of the access points)

    /** @return array{available: bool, configurations: array, securities: array, message?: string} */
    public function capsman(): array
    {
        try {
            $configurations = $this->client()->query('/caps-man/configuration/print');
            $securities = $this->client()->query('/caps-man/security/print');
        } catch (MikrotikException $e) {
            return ['available' => false, 'configurations' => [], 'securities' => [], 'message' => $e->getMessage()];
        }

        return [
            'available' => true,
            'configurations' => array_map(fn ($r) => [
                'id' => $r['.id'] ?? '',
                'name' => $r['name'] ?? '',
                'ssid' => $r['ssid'] ?? '',
                'security' => $r['security'] ?? '',
                // a configuration can hold its own passphrase instead of pointing to a security profile
                'passphrase' => $r['security.passphrase'] ?? null,
                'datapath' => $r['datapath'] ?? ($r['datapath.vlan-id'] ?? ''),
                'vlan' => $r['datapath.vlan-id'] ?? '',
                'comment' => $r['comment'] ?? '',
            ], $configurations),
            'securities' => array_map(fn ($r) => [
                'id' => $r['.id'] ?? '',
                'name' => $r['name'] ?? '',
                'passphrase' => $r['passphrase'] ?? '',
                'authentication' => $r['authentication-types'] ?? '',
                'comment' => $r['comment'] ?? '',
            ], $securities),
        ];
    }

    public function setCapsSecurityPassphrase(string $id, string $passphrase): void
    {
        $this->client()->query('/caps-man/security/set', ['.id' => $id, 'passphrase' => $passphrase]);
    }

    public function setCapsConfiguration(string $id, ?string $ssid, ?string $passphrase): void
    {
        $this->client()->query('/caps-man/configuration/set', [
            '.id' => $id,
            'ssid' => $ssid,
            'security.passphrase' => $passphrase,
        ]);
    }

    // ------------------------------------------------------------ helpers

    /** Easy-to-read password: no 0/O, 1/l/I. */
    public static function generatePassword(int $length = 8): string
    {
        $chars = 'abcdefghjkmnpqrstuvwxyz23456789';
        $out = '';
        for ($i = 0; $i < $length; $i++) {
            $out .= $chars[random_int(0, strlen($chars) - 1)];
        }

        return $out;
    }

    /** "2M/10M" (upload/download) from Mbps values; keeps an existing burst part (" 4M/20M 1M/5M 8/8"). */
    public static function rateLimit(float $uploadMbps, float $downloadMbps, string $current = ''): string
    {
        $fmt = function (float $mbps): string {
            if ($mbps <= 0) {
                return '0';
            }
            if ($mbps < 1) {
                return round($mbps * 1000) . 'k';
            }

            return (floor($mbps) == $mbps ? (string) (int) $mbps : rtrim(rtrim(number_format($mbps, 2, '.', ''), '0'), '.')) . 'M';
        };
        $rate = $fmt($uploadMbps) . '/' . $fmt($downloadMbps);
        $rest = trim(substr(trim($current), strlen(strtok(trim($current), ' ') ?: '')));

        return $rate . ($rest !== '' ? ' ' . $rest : '');
    }

    public function log(string $action, ?string $target, string $description, array $data = [], bool $success = true): void
    {
        WifiRouterLog::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'target' => $target,
            'description' => $description,
            'data' => $data ?: null,
            'success' => $success,
            'created_at' => now(),
        ]);
    }

    // ------------------------------------------------------------ kos rooms

    /** Room for each hotspot user name: an explicit link in bcl_room_wifi, else a room with the same name (a1 = A1). */
    public function roomsByHotspotUser(): array
    {
        $map = [];
        foreach (Rooms::get(['id', 'room_name', 'floor']) as $room) {
            $map[mb_strtolower(trim($room->room_name))] = ['id' => $room->id, 'name' => $room->room_name, 'linked' => false];
        }
        foreach (RoomWifi::with('room')->whereNotNull('hotspot_user')->where('hotspot_user', '!=', '')->get() as $wifi) {
            if ($wifi->room && ! $wifi->room->trashed()) {
                $map[mb_strtolower($wifi->hotspot_user)] = ['id' => $wifi->room->id, 'name' => $wifi->room->room_name, 'linked' => true];
            }
        }

        return $map;
    }

    /**
     * Who lives in each room now: started, not cancelled, not checked out. Overstays still count, but
     * old rentals never marked "keluar" (ended over a month ago) are ignored.
     *
     * @return array<int, array{nama: string, phone: ?string}> keyed by room id
     */
    public function currentTenants(): array
    {
        $today = Carbon::today();
        $map = [];
        tr_renter::with('renter:id,nama,phone')
            ->whereNull('cancelled_at')
            ->whereNull('checked_out_at')
            ->whereDate('tgl_mulai', '<=', $today->format('Y-m-d'))
            ->whereDate('tgl_selesai', '>=', $today->copy()->subDays(31)->format('Y-m-d'))
            ->orderBy('tgl_mulai')
            ->get(['id', 'room_id', 'id_renter', 'tgl_mulai'])
            ->each(function ($trx) use (&$map) {
                if ($trx->renter) {
                    $map[$trx->room_id] = ['nama' => $trx->renter->nama, 'phone' => $trx->renter->phone];
                }
            });

        return $map;
    }

    public function hotspotUserForRoom(Rooms $room): string
    {
        $linked = RoomWifi::where('room_id', $room->id)->whereNotNull('hotspot_user')->where('hotspot_user', '!=', '')->latest('id')->value('hotspot_user');

        return $linked ?: mb_strtolower(trim($room->room_name));
    }

    /** Keep the room's WiFi card (shown on Daftar Kamar) in step with the router. */
    public function syncRoomWifi(int $roomId, string $hotspotUser, ?string $password, ?string $server = null): void
    {
        // a hotspot user belongs to one room only
        RoomWifi::where('hotspot_user', $hotspotUser)->where('room_id', '!=', $roomId)->update(['hotspot_user' => null]);

        $wifi = RoomWifi::where('room_id', $roomId)->latest('id')->first();
        $data = ['hotspot_user' => $hotspotUser, 'active' => true];
        if ($password !== null) {
            $data['password'] = $password;
        }
        if ($wifi) {
            $wifi->update($data);
        } else {
            RoomWifi::create($data + [
                'room_id' => $roomId,
                'ssid' => config('services.mikrotik.kos_ssid') ?: ($server && $server !== 'all' ? $server : 'Hotspot'),
                'password' => $password,
            ]);
        }
    }

    /**
     * After "Proses Keluar": the room's hotspot user gets a new password and its devices are disconnected,
     * so the leaving tenant can no longer use the WiFi. Never throws; returns a note for the checkout message.
     */
    public function resetRoomAfterCheckout(tr_renter $trx, Carbon $keluar): ?string
    {
        if (! $this->configured() || ! config('services.mikrotik.reset_on_checkout') || ! $trx->room) {
            return null;
        }
        if ($keluar->gt(Carbon::today())) {
            return 'WiFi belum diganti karena tanggal keluar belum tiba (ganti manual di Pengaturan > Router WiFi)';
        }
        $room = $trx->room;
        $today = Carbon::today()->format('Y-m-d');
        $occupied = tr_renter::where('room_id', $room->id)
            ->where('trans_id', '!=', $trx->trans_id)
            ->whereNull('cancelled_at')
            ->whereNull('checked_out_at')
            ->whereDate('tgl_mulai', '<=', $today)
            ->whereDate('tgl_selesai', '>=', $today)
            ->exists();
        if ($occupied) {
            return 'WiFi tidak diubah karena kamar sudah dihuni penyewa berikutnya';
        }

        $name = $this->hotspotUserForRoom($room);
        try {
            $user = $this->findHotspotUser($name);
            if (! $user) {
                return 'WiFi tidak diubah: user hotspot "' . $name . '" tidak ada di router';
            }
            $password = self::generatePassword();
            $this->setHotspotUser($user['id'], ['password' => $password, 'disabled' => false]);
            $kicked = $this->kickHotspotUser($name);
            // the leaving tenant's guest accesses go too
            $guests = 0;
            foreach ($this->hotspotUsers() as $u) {
                if (self::guestBase($u['name']) !== null && strcasecmp(self::guestBase($u['name']), $name) === 0) {
                    $this->removeHotspotUser($u);
                    $guests++;
                }
            }
            $this->syncRoomWifi($room->id, $name, $password);
            $this->log('checkout_reset', 'hotspot:' . $name, 'Penyewa keluar dari kamar ' . $room->room_name . ': password WiFi diganti, ' . $kicked . ' perangkat diputus' . ($guests ? ', ' . $guests . ' akses tamu dihapus' : ''), ['trans_id' => $trx->trans_id, 'kicked' => $kicked, 'guests' => $guests]);

            return 'password WiFi ' . $name . ' diganti' . ($kicked ? ', ' . $kicked . ' perangkat diputus' : '') . ($guests ? ', ' . $guests . ' akses tamu dihapus' : '');
        } catch (\Throwable $e) {
            $this->log('checkout_reset', 'hotspot:' . $name, 'Gagal mengganti password WiFi kamar ' . $room->room_name . ': ' . $e->getMessage(), ['trans_id' => $trx->trans_id], false);

            return 'WiFi gagal diganti (' . $e->getMessage() . ')';
        }
    }
}
