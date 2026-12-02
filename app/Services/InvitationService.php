<?php
/** Invitation lifecycle: create, validate, consume, revoke. */

class InvitationService
{
    private JsonStorage $invitations;

    public function __construct()
    {
        $this->invitations = new JsonStorage('invitations.json');
    }

    public function create(string $email = '', string $restaurantName = '', int $ttlDays = INVITATION_DEFAULT_TTL_DAYS): array
    {
        $inv = [
            'id' => uid('inv'),
            'token' => random_token(24),
            'email' => trim($email),
            'restaurantName' => trim($restaurantName),
            'status' => 'pending',
            'createdBy' => current_user()['id'] ?? null,
            'createdAt' => gmdate('c'),
            'expiresAt' => gmdate('c', time() + $ttlDays * 86400),
            'usedAt' => null,
            'usedBy' => null,
        ];
        $this->invitations->insert($inv);
        return $inv;
    }

    /** Returns ['ok' => bool, 'invitation' => ?array, 'reason' => ?string]. */
    public function validate(string $token): array
    {
        $inv = $this->invitations->findWhere(fn($i) => ($i['token'] ?? '') === $token);
        if (!$inv)
            return ['ok' => false, 'reason' => 'invitation.not_found'];
        if ($inv['status'] === 'used')
            return ['ok' => false, 'reason' => 'invitation.used', 'invitation' => $inv];
        if ($inv['status'] === 'revoked')
            return ['ok' => false, 'reason' => 'invitation.revoked', 'invitation' => $inv];
        if ($inv['status'] === 'expired' || strtotime($inv['expiresAt']) < time()) {
            if ($inv['status'] !== 'expired')
                $this->invitations->update($inv['id'], ['status' => 'expired']);
            return ['ok' => false, 'reason' => 'invitation.expired', 'invitation' => $inv];
        }
        return ['ok' => true, 'invitation' => $inv];
    }

    public function consume(array $invitation, string $userId): bool
    {
        return $this->invitations->update($invitation['id'], [
            'status' => 'used',
            'usedAt' => gmdate('c'),
            'usedBy' => $userId,
        ]);
    }

    public function revoke(string $id): bool
    {
        $inv = $this->invitations->find($id);
        if (!$inv || $inv['status'] === 'used')
            return false;
        return $this->invitations->update($id, ['status' => 'revoked']);
    }

    /** Permanently delete an invitation record. */
    public function delete(string $id): bool
    {
        return $this->invitations->delete($id);
    }

    public function all(): array
    {
        $rows = $this->invitations->all();
        usort($rows, fn($a, $b) => strcmp($b['createdAt'] ?? '', $a['createdAt'] ?? ''));
        return $rows;
    }

    public function statusOf(array $inv): string
    {
        if ($inv['status'] !== 'pending')
            return $inv['status'];
        if (strtotime($inv['expiresAt']) < time())
            return 'expired';
        return 'pending';
    }

    public function linkFor(array $inv): string
    {
        return url('register?token=' . $inv['token']);
    }
}
