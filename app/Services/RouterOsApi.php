<?php

namespace App\Services;

class RouterOsApi
{
    /** @var resource|null */
    private $sock = null;

    public function connect(string $host, int $port, string $user, string $pass, int $timeout = 10, bool $ssl = false): void
    {
        $ctx = stream_context_create(['ssl' => ['verify_peer' => false, 'verify_peer_name' => false, 'allow_self_signed' => true, 'ciphers' => 'ALL:@SECLEVEL=0']]);
        $this->sock = @stream_socket_client(($ssl ? 'ssl' : 'tcp') . "://{$host}:{$port}", $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT, $ctx);
        if (! $this->sock) {
            throw new \RuntimeException("Router e connect hoyni ({$host}:{$port}): " . ($errstr ?: 'timeout'));
        }
        stream_set_timeout($this->sock, $timeout);

        try {
            $r = $this->cmd(['/login', '=name=' . $user, '=password=' . $pass]);
            if (isset($r[0]['ret'])) {  // RouterOS 6.43 er age-r challenge login
                $resp = '00' . md5(chr(0) . $pass . pack('H*', $r[0]['ret']));
                $this->cmd(['/login', '=name=' . $user, '=response=' . $resp]);
            }
        } catch (\RuntimeException $e) {
            $this->close();
            throw new \RuntimeException('Login hoyni: ' . $e->getMessage());
        }
    }

    public function close(): void
    {
        if ($this->sock) {
            @fclose($this->sock);
            $this->sock = null;
        }
    }

    /** @return array<int,array<string,string>> */
    public function cmd(array $words): array
    {
        $out = '';
        foreach ($words as $w) {
            $out .= $this->encodeLen(strlen($w)) . $w;
        }
        $out .= chr(0);
        for ($sent = 0; $sent < strlen($out);) {
            $n = @fwrite($this->sock, substr($out, $sent));
            if ($n === false || $n === 0) {
                throw new \RuntimeException('Router e data pathano jayni');
            }
            $sent += $n;
        }

        $rows = [];
        $trap = null;
        while (true) {
            $s = $this->readSentence();
            $t = $s['!type'] ?? '';
            if ($t === '!re') {
                $rows[] = $s;
            } elseif ($t === '!done') {
                if (isset($s['ret'])) {
                    $rows[] = ['ret' => $s['ret']];
                }
                break;
            } elseif ($t === '!trap') {
                $trap = $s['message'] ?? 'router error';
            } elseif ($t === '!fatal') {
                throw new \RuntimeException('Router: ' . ($s['message'] ?? 'fatal'));
            }
        }
        if ($trap !== null) {
            throw new \RuntimeException($trap);
        }

        return $rows;
    }

    private function encodeLen(int $l): string
    {
        if ($l < 0x80) {
            return chr($l);
        }
        if ($l < 0x4000) {
            return chr(($l >> 8) | 0x80) . chr($l & 0xFF);
        }
        if ($l < 0x200000) {
            return chr(($l >> 16) | 0xC0) . chr(($l >> 8) & 0xFF) . chr($l & 0xFF);
        }
        if ($l < 0x10000000) {
            return chr(($l >> 24) | 0xE0) . chr(($l >> 16) & 0xFF) . chr(($l >> 8) & 0xFF) . chr($l & 0xFF);
        }
        return chr(0xF0) . chr(($l >> 24) & 0xFF) . chr(($l >> 16) & 0xFF) . chr(($l >> 8) & 0xFF) . chr($l & 0xFF);
    }

    private function readBytes(int $n): string
    {
        $buf = '';
        while (strlen($buf) < $n) {
            $chunk = @fread($this->sock, $n - strlen($buf));
            if ($chunk === false || $chunk === '') {
                $meta = stream_get_meta_data($this->sock);
                throw new \RuntimeException(! empty($meta['timed_out']) ? 'Router reply dey ni (timeout)' : 'Connection bondho hoye geche');
            }
            $buf .= $chunk;
        }
        return $buf;
    }

    private function readLen(): int
    {
        $c = ord($this->readBytes(1));
        if (($c & 0x80) === 0) {
            return $c;
        }
        if (($c & 0xC0) === 0x80) {
            return (($c & 0x3F) << 8) + ord($this->readBytes(1));
        }
        if (($c & 0xE0) === 0xC0) {
            $b = $this->readBytes(2);
            return (($c & 0x1F) << 16) + (ord($b[0]) << 8) + ord($b[1]);
        }
        if (($c & 0xF0) === 0xE0) {
            $b = $this->readBytes(3);
            return (($c & 0x0F) << 24) + (ord($b[0]) << 16) + (ord($b[1]) << 8) + ord($b[2]);
        }
        $b = $this->readBytes(4);
        return (ord($b[0]) << 24) + (ord($b[1]) << 16) + (ord($b[2]) << 8) + ord($b[3]);
    }

    private function readSentence(): array
    {
        $s = [];
        while (true) {
            $len = $this->readLen();
            if ($len === 0) {
                break;
            }
            $w = $this->readBytes($len);
            if ($w[0] === '!') {
                $s['!type'] = $w;
            } elseif ($w[0] === '=') {
                $p = strpos($w, '=', 1);
                if ($p === false) {
                    $s[substr($w, 1)] = '';
                } else {
                    $s[substr($w, 1, $p - 1)] = substr($w, $p + 1);
                }
            }
        }
        return $s;
    }
}
