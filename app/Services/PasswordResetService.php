<?php
/** Forgot-password flow: token issuance (hashed, single-use, TTL) + consume. */

class PasswordResetService
{
    private const TTL_SECONDS = 1800; // 30 minutes
    private const MIN_REQUEST_INTERVAL = 120; // 2 min between requests per email

    /** Issue a reset token for an email. Returns the raw token (only time it is known), or null on throttle. */
    public function issue(string $email): ?string
    {
        $email = mb_strtolower(trim($email));
        $recent = Database::one(
            'SELECT created_at FROM password_resets WHERE email = ? AND created_at > (NOW() - INTERVAL ? SECOND) LIMIT 1',
            [$email, self::MIN_REQUEST_INTERVAL]
        );
        if ($recent)
            return null; // throttled

        $token = bin2hex(random_bytes(32));
        Database::run(
            'INSERT INTO password_resets (id, email, token_hash, expires_at, used) VALUES (?, ?, ?, (NOW() + INTERVAL ? SECOND), 0)',
            [uid('pwreset'), $email, hash('sha256', $token), self::TTL_SECONDS]
        );
        return $token;
    }

    /** Validate a token. Returns the associated email, or null if invalid/expired/used. */
    public function consume(string $token): ?string
    {
        $token = trim($token);
        if (!preg_match('/^[a-f0-9]{64}$/', $token))
            return null;
        $row = Database::one(
            'SELECT email, used FROM password_resets WHERE token_hash = ? AND expires_at > NOW()',
            [hash('sha256', $token)]
        );
        if (!$row || (int) $row['used'] === 1)
            return null;
        Database::run('UPDATE password_resets SET used = 1 WHERE token_hash = ?', [hash('sha256', $token)]);
        return (string) $row['email'];
    }

    /** Housekeeping: drop expired + used rows. */
    public function purge(): void
    {
        try {
            Database::run('DELETE FROM password_resets WHERE expires_at < (NOW() - INTERVAL 1 DAY) OR used = 1');
        } catch (Throwable $e) {
            error_log('[meklti] password_resets purge failed: ' . $e->getMessage());
        }
    }
}
