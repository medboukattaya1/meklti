<?php
/** Minimal SMTP client (SSL/STARTTLS + AUTH LOGIN) — no external dependencies. */

class Mailer
{
    private $socket = null;

    /**
     * Send an email via SMTP. Returns [ok => bool, error => ?string].
     */
    public function send(string $to, string $subject, string $html, string $textAlt = '', ?string $replyTo = null): array
    {
        if (!MAIL_ENABLED)
            return ['ok' => false, 'error' => 'mail_disabled'];

        try {
            $this->connect();
            $this->startTLSIfNeeded();
            $this->auth();

            $this->cmd('MAIL FROM:<' . MAIL_FROM . '>', 250);
            $this->cmd('RCPT TO:<' . $to . '>', 250);
            $this->cmd('DATA', 354);

            $msg = $this->buildMessage($to, $subject, $html, $textAlt, $replyTo);
            // dot-stuffing per RFC 5321
            $msg = preg_replace('/^\./m', '..', $msg);
            // Write the body line by line — a single large fwrite can deadlock
            // against servers that read slowly over implicit TLS.
            foreach (explode("\n", $msg) as $line) {
                fwrite($this->socket, rtrim($line, "\r") . "\r\n");
            }
            fwrite($this->socket, ".\r\n");
            fflush($this->socket);
            $this->expect(250);

            $this->cmd('QUIT', 221);
            fclose($this->socket);
            $this->socket = null;
            return ['ok' => true, 'error' => null];
        } catch (Throwable $e) {
            if ($this->socket) {
                fclose($this->socket);
                $this->socket = null;
            }
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    // ─── internals ───────────────────────────────────────────────────────

    private function connect(): void
    {
        $host = ($this->encryption() === 'ssl' ? 'ssl://' : '') . MAIL_HOST;
        $socket = @stream_socket_client(
            "$host:" . MAIL_PORT,
            $errno,
            $errstr,
            MAIL_TIMEOUT
        );
        if (!$socket)
            throw new RuntimeException("SMTP connect failed: $errstr ($errno)");
        stream_set_timeout($socket, MAIL_TIMEOUT);
        $this->socket = $socket;
        $this->expect(220);
    }

    private function encryption(): string
    {
        return defined('MAIL_ENCRYPTION') ? MAIL_ENCRYPTION : 'ssl';
    }

    private function startTLSIfNeeded(): void
    {
        if ($this->encryption() !== 'tls')
            return;
        $resp = $this->cmd('EHLO ' . $this->heloHost(), 250);
        if (stripos($resp, 'STARTTLS') !== false) {
            $this->cmd('STARTTLS', 220);
            if (!stream_socket_enable_crypto($this->socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT))
                throw new RuntimeException('TLS negotiation failed');
            $this->cmd('EHLO ' . $this->heloHost(), 250);
        }
    }

    private function auth(): void
    {
        $this->cmd('EHLO ' . $this->heloHost(), 250);
        $this->cmd('AUTH LOGIN', 334);
        $this->cmd(base64_encode(MAIL_USERNAME), 334);
        $this->cmd(base64_encode(MAIL_PASSWORD), 235);
    }

    private function heloHost(): string
    {
        return parse_url(BASE_URL, PHP_URL_HOST) ?: 'meklti.tn';
    }

    private function buildMessage(string $to, string $subject, string $html, string $textAlt, ?string $replyTo = null): string
    {
        $from = MAIL_FROM;
        $fromName = '=?UTF-8?B?' . base64_encode(MAIL_FROM_NAME) . '?=';
        $subj = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $date = date('r');

        $headers = "From: $fromName <$from>\r\n"
            . "To: <$to>\r\n"
            . "Subject: $subj\r\n"
            . "Date: $date\r\n"
            . "Message-ID: <" . bin2hex(random_bytes(12)) . "@meklti.tn>\r\n"
            . ($replyTo ? "Reply-To: <$replyTo>\r\n" : '')
            . "MIME-Version: 1.0\r\n";

        if ($textAlt !== '') {
            $boundary = 'b_' . bin2hex(random_bytes(12));
            $headers .= "Content-Type: multipart/alternative; boundary=\"$boundary\"\r\n";
            $body = "--$boundary\r\n"
                . "Content-Type: text/plain; charset=UTF-8\r\n\r\n$textAlt\r\n"
                . "--$boundary\r\n"
                . "Content-Type: text/html; charset=UTF-8\r\n\r\n$html\r\n"
                . "--$boundary--\r\n";
        } else {
            $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
            $body = $html . "\r\n";
        }
        return $headers . "\r\n" . $body;
    }

    private function cmd(string $command, int $expect): string
    {
        fwrite($this->socket, $command . "\r\n");
        return $this->expect($expect);
    }

    private function expect(int $code): string
    {
        $data = '';
        while (($line = fgets($this->socket, 1024)) !== false) {
            $data .= $line;
            $t = rtrim($line, "\r\n");
            // Handle multiline greetings like "220-greeting\r\n220 welcome".
            if (strlen($t) < 4 || $t[3] === ' ')
                break;
        }
        if ($data === '' || trim($data) === '') {
            $meta = $this->socket ? stream_get_meta_data($this->socket) : [];
            throw new RuntimeException('SMTP: no response (timeout)' . (!empty($meta['timed_out']) ? ' [stream timed out]' : ''));
        }
        $got = (int) substr($data, 0, 3);
        if ($got !== $code)
            throw new RuntimeException("SMTP: expected $code, got $got — " . trim($data));
        return $data;
    }
}
