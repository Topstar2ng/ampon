<?php
/**
 * Minimal SMTP client (AUTH LOGIN over SSL or STARTTLS) for sending HTML mail through a
 * real mailbox or provider instead of PHP mail(), which shared hosts often land in spam.
 * One connection can send many messages (used for the newsletter digest).
 */
class SMTPMailer {
    private $sock = null;
    public string $lastError = '';

    public function __construct(
        private string $host,
        private int $port,
        private string $user,
        private string $pass,
        private string $secure = 'tls', // 'ssl' (port 465), 'tls' (STARTTLS, port 587) or 'none'
        private int $timeout = 15,
    ) {}

    public function connect(): bool {
        $remote = ($this->secure === 'ssl' ? 'ssl://' : 'tcp://') . $this->host . ':' . $this->port;
        $this->sock = @stream_socket_client($remote, $errno, $errstr, $this->timeout);
        if (!$this->sock) return $this->fail("Connect failed: $errstr ($errno)");
        stream_set_timeout($this->sock, $this->timeout);
        if (!$this->expect(220)) return false;

        $ehloHost = parse_url(SITE_URL, PHP_URL_HOST) ?: 'localhost';
        if (!$this->cmd("EHLO $ehloHost", 250)) return false;
        if ($this->secure === 'tls') {
            if (!$this->cmd('STARTTLS', 220)) return false;
            if (!stream_socket_enable_crypto($this->sock, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
                return $this->fail('STARTTLS negotiation failed');
            }
            if (!$this->cmd("EHLO $ehloHost", 250)) return false;
        }
        if ($this->user !== '') {
            if (!$this->cmd('AUTH LOGIN', 334)) return false;
            if (!$this->cmd(base64_encode($this->user), 334)) return false;
            if (!$this->cmd(base64_encode($this->pass), 235)) return false;
        }
        return true;
    }

    // $headers: extra "Name: value" lines (e.g. List-Unsubscribe)
    public function send(string $fromEmail, string $fromName, string $to, string $subject, string $html, array $headers = []): bool {
        if (!$this->sock && !$this->connect()) return false;
        if (!$this->cmd("MAIL FROM:<$fromEmail>", 250)) return $this->reset();
        if (!$this->cmd("RCPT TO:<$to>", [250, 251])) return $this->reset();
        if (!$this->cmd('DATA', 354)) return $this->reset();

        $domain = substr(strrchr($fromEmail, '@') ?: '@localhost', 1);
        $lines = array_merge([
            'Date: ' . date('r'),
            'From: ' . $this->encodeHeader($fromName) . " <$fromEmail>",
            "To: <$to>",
            'Subject: ' . $this->encodeHeader($subject),
            'Message-ID: <' . bin2hex(random_bytes(12)) . "@$domain>",
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
        ], $headers);
        $body = implode("\r\n", $lines) . "\r\n\r\n" . rtrim(chunk_split(base64_encode($html), 76, "\r\n")) . "\r\n.";
        return $this->cmd($body, 250) || $this->reset();
    }

    public function quit(): void {
        if ($this->sock) {
            @fwrite($this->sock, "QUIT\r\n");
            @fclose($this->sock);
            $this->sock = null;
        }
    }

    public function __destruct() { $this->quit(); }

    private function encodeHeader(string $s): string {
        return preg_match('/[^\x20-\x7E]/', $s) ? '=?UTF-8?B?' . base64_encode($s) . '?=' : $s;
    }

    private function reset(): bool {
        if ($this->sock) @fwrite($this->sock, "RSET\r\n") && $this->read();
        return false;
    }

    private function cmd(string $line, int|array $expect): bool {
        if (@fwrite($this->sock, $line . "\r\n") === false) return $this->fail('Write failed');
        return $this->expect($expect);
    }

    private function expect(int|array $codes): bool {
        $reply = $this->read();
        $code  = (int)substr($reply, 0, 3);
        if (!in_array($code, (array)$codes, true)) return $this->fail('SMTP: ' . trim($reply));
        return true;
    }

    private function read(): string {
        $data = '';
        while (($line = fgets($this->sock, 515)) !== false) {
            $data .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') break; // last line of a multi-line reply
        }
        return $data;
    }

    private function fail(string $msg): bool {
        $this->lastError = $msg;
        return false;
    }
}
