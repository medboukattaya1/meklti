<?php
/** Authentication: users, login, rate limiting. */

class AuthService
{
    private JsonStorage $users;

    public function __construct()
    {
        $this->users = new JsonStorage('users.json');
    }

    public function findByEmail(string $email): ?array
    {
        $email = mb_strtolower(trim($email));
        return $this->users->findWhere(fn($u) => mb_strtolower($u['email'] ?? '') === $email);
    }

    public function createUser(array $fields, string $role = 'owner'): ?array
    {
        if ($this->findByEmail($fields['email']))
            return null;
        $user = [
            'id' => uid('user'),
            'role' => $role,
            'name' => trim($fields['name']),
            'email' => mb_strtolower(trim($fields['email'])),
            'phone' => trim($fields['phone'] ?? ''),
            'password' => password_hash($fields['password'], PASSWORD_DEFAULT),
            'invitationId' => $fields['invitationId'] ?? null,
            'createdAt' => gmdate('c'),
        ];
        if (!$this->users->insert($user))
            return null;
        return $user;
    }

    public function verifyLogin(string $email, string $password): ?array
    {
        $user = $this->findByEmail($email);
        if (!$user || !password_verify($password, $user['password']))
            return null;
        // transparent rehash if needed
        if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
            $this->users->update($user['id'], ['password' => password_hash($password, PASSWORD_DEFAULT)]);
        }
        return $user;
    }

    public function countAdmins(): int
    {
        return count($this->users->filter(fn($u) => ($u['role'] ?? '') === 'admin'));
    }

    public function createAdmin(string $name, string $email, string $password): ?array
    {
        $user = [
            'id' => uid('user'),
            'role' => 'admin',
            'name' => $name,
            'email' => mb_strtolower(trim($email)),
            'phone' => '',
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'invitationId' => null,
            'createdAt' => gmdate('c'),
        ];
        if (!$this->users->insert($user))
            return null;
        return $user;
    }

    /** Update arbitrary fields of a user (email, name, password...). */
    public function update(string $id, array $changes): bool
    {
        if (isset($changes['email']))
            $changes['email'] = mb_strtolower(trim($changes['email']));
        if (isset($changes['password']))
            $changes['password'] = password_hash($changes['password'], PASSWORD_DEFAULT);
        return $this->users->update($id, $changes);
    }

    /** Verify a user's current password. */
    public function verifyPassword(array $user, string $password): bool
    {
        return $user !== null && password_verify($password, $user['password'] ?? '');
    }

    public function find(string $id): ?array
    {
        return $this->users->find($id);
    }

    public function all(): array
    {
        return $this->users->all();
    }

    public function delete(string $id): bool
    {
        return $this->users->delete($id);
    }

    /** Rate limiting for login attempts (stored in the DB, survives sessions). */
    public function tooManyAttempts(string $email): bool
    {
        $row = Database::one(
            'SELECT COUNT(*) AS c FROM login_attempts WHERE email = ? AND attempted_at > (NOW() - INTERVAL ? SECOND)',
            [mb_strtolower(trim($email)), LOGIN_RATE_LIMIT_WINDOW]
        );
        return (int) ($row['c'] ?? 0) >= LOGIN_RATE_LIMIT_MAX;
    }

    public function recordAttempt(string $email): void
    {
        try {
            Database::insert('login_attempts', ['email' => mb_strtolower(trim($email))]);
        } catch (Throwable $e) {
            error_log('[meklti] recordAttempt failed: ' . $e->getMessage());
        }
    }

    public function clearAttempts(string $email): void
    {
        Database::run('DELETE FROM login_attempts WHERE email = ?', [mb_strtolower(trim($email))]);
    }
}
