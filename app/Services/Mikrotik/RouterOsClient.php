<?php

namespace App\Services\Mikrotik;

/**
 * Minimal RouterOS API client (TCP, plain "api" service). Works with RouterOS v6 and v7.
 *
 * Protocol: a sentence is a list of length-prefixed words ended by an empty word. Replies are
 * "!re" (one row), "!trap" (error), "!done" (end) or "!fatal" (connection closed by the router).
 */
class RouterOsClient
{
    /** @var resource|null */
    private $socket;

    public function __construct(
        private string $host,
        private int $port = 8728,
        private int $timeout = 5,
    ) {
    }

    public function connect(string $user, string $password): void
    {
        $errno = 0;
        $errstr = '';
        $socket = @stream_socket_client("tcp://{$this->host}:{$this->port}", $errno, $errstr, $this->timeout);
        if (! $socket) {
            throw new MikrotikException("Tidak bisa terhubung ke router {$this->host}:{$this->port} ({$errstr}). Cek IP/port dan Available From di IP > Services > api.");
        }
        stream_set_timeout($socket, $this->timeout);
        $this->socket = $socket;

        // RouterOS 6.43+ : plain name/password. Older versions answer with a challenge ("ret").
        $reply = $this->communicate('/login', ['name' => $user, 'password' => $password]);
        if ($reply['trap']) {
            $this->disconnect();
            throw new MikrotikException('Login ke router ditolak: ' . $reply['trap']);
        }
        if (isset($reply['done']['ret'])) {
            $response = '00' . md5(chr(0) . $password . pack('H*', $reply['done']['ret']));
            $reply = $this->communicate('/login', ['name' => $user, 'response' => $response]);
            if ($reply['trap']) {
                $this->disconnect();
                throw new MikrotikException('Login ke router ditolak: ' . $reply['trap']);
            }
        }
    }

    public function disconnect(): void
    {
        if ($this->socket) {
            @fclose($this->socket);
        }
        $this->socket = null;
    }

    public function __destruct()
    {
        $this->disconnect();
    }

    /**
     * Run a command and return its rows. Throws on "!trap".
     *
     * @param  array<string, scalar|null>  $attributes  sent as "=key=value"
     * @param  array<string, scalar>  $queries  sent as "?key=value" (print filters)
     * @return array<int, array<string, string>>
     */
    public function query(string $command, array $attributes = [], array $queries = []): array
    {
        $reply = $this->communicate($command, $attributes, $queries);
        if ($reply['trap']) {
            throw new MikrotikException('Router menolak perintah ' . $command . ': ' . $reply['trap']);
        }

        return $reply['rows'];
    }

    /** @return array{rows: array, done: array, trap: ?string} */
    private function communicate(string $command, array $attributes = [], array $queries = []): array
    {
        if (! $this->socket) {
            throw new MikrotikException('Belum terhubung ke router.');
        }

        $words = [$command];
        foreach ($attributes as $key => $value) {
            if ($value === null) {
                continue;
            }
            $words[] = '=' . $key . '=' . (is_bool($value) ? ($value ? 'yes' : 'no') : $value);
        }
        foreach ($queries as $key => $value) {
            $words[] = '?' . $key . '=' . $value;
        }
        $this->writeSentence($words);

        $rows = [];
        $done = [];
        $trap = null;
        while (true) {
            $sentence = $this->readSentence();
            $type = array_shift($sentence);
            $data = $this->parseAttributes($sentence);
            switch ($type) {
                case '!re':
                    $rows[] = $data;
                    break;
                case '!trap':
                    $trap = $trap ?? ($data['message'] ?? 'error');
                    break;
                case '!fatal':
                    $this->disconnect();
                    throw new MikrotikException('Router memutus koneksi: ' . ($data['message'] ?? implode(' ', $sentence)));
                case '!done':
                    $done = $data;
                    break 2;
                default:
                    // "!empty" (RouterOS 7.18+) and unknown reply types carry no rows.
                    break;
            }
        }

        return ['rows' => $rows, 'done' => $done, 'trap' => $trap];
    }

    /** @param string[] $sentence */
    private function parseAttributes(array $sentence): array
    {
        $data = [];
        foreach ($sentence as $word) {
            if ($word === '' || $word[0] !== '=') {
                continue; // ".tag=" and other words
            }
            $pos = strpos($word, '=', 1);
            if ($pos === false) {
                $data[substr($word, 1)] = '';
            } else {
                $data[substr($word, 1, $pos - 1)] = substr($word, $pos + 1);
            }
        }

        return $data;
    }

    /** @param string[] $words */
    private function writeSentence(array $words): void
    {
        $buffer = '';
        foreach ($words as $word) {
            $buffer .= $this->encodeLength(strlen($word)) . $word;
        }
        $buffer .= chr(0);

        $written = 0;
        $total = strlen($buffer);
        while ($written < $total) {
            $n = @fwrite($this->socket, substr($buffer, $written));
            if ($n === false || $n === 0) {
                $this->disconnect();
                throw new MikrotikException('Gagal mengirim data ke router.');
            }
            $written += $n;
        }
    }

    /** @return string[] */
    private function readSentence(): array
    {
        $words = [];
        while (true) {
            $length = $this->readLength();
            if ($length === 0) {
                return $words;
            }
            $words[] = $this->readBytes($length);
        }
    }

    private function readLength(): int
    {
        $b = ord($this->readBytes(1));
        if (($b & 0x80) === 0x00) {
            return $b;
        }
        if (($b & 0xC0) === 0x80) {
            return (($b & 0x3F) << 8) + ord($this->readBytes(1));
        }
        if (($b & 0xE0) === 0xC0) {
            $rest = $this->readBytes(2);

            return (($b & 0x1F) << 16) + (ord($rest[0]) << 8) + ord($rest[1]);
        }
        if (($b & 0xF0) === 0xE0) {
            $rest = $this->readBytes(3);

            return (($b & 0x0F) << 24) + (ord($rest[0]) << 16) + (ord($rest[1]) << 8) + ord($rest[2]);
        }
        $rest = $this->readBytes(4);

        return (ord($rest[0]) << 24) + (ord($rest[1]) << 16) + (ord($rest[2]) << 8) + ord($rest[3]);
    }

    private function readBytes(int $length): string
    {
        $data = '';
        while (strlen($data) < $length) {
            $chunk = @fread($this->socket, $length - strlen($data));
            if ($chunk === false || $chunk === '') {
                $meta = stream_get_meta_data($this->socket);
                $this->disconnect();
                throw new MikrotikException(! empty($meta['timed_out']) ? 'Router tidak menjawab (timeout).' : 'Koneksi ke router terputus.');
            }
            $data .= $chunk;
        }

        return $data;
    }

    private function encodeLength(int $length): string
    {
        if ($length < 0x80) {
            return chr($length);
        }
        if ($length < 0x4000) {
            $length |= 0x8000;

            return chr(($length >> 8) & 0xFF) . chr($length & 0xFF);
        }
        if ($length < 0x200000) {
            $length |= 0xC00000;

            return chr(($length >> 16) & 0xFF) . chr(($length >> 8) & 0xFF) . chr($length & 0xFF);
        }
        if ($length < 0x10000000) {
            $length |= 0xE0000000;

            return chr(($length >> 24) & 0xFF) . chr(($length >> 16) & 0xFF) . chr(($length >> 8) & 0xFF) . chr($length & 0xFF);
        }

        return chr(0xF0) . chr(($length >> 24) & 0xFF) . chr(($length >> 16) & 0xFF) . chr(($length >> 8) & 0xFF) . chr($length & 0xFF);
    }
}
