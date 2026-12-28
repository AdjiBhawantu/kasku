<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class LoginAttemptRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function countRecentFailures(string $email, string $ip, int $windowMinutes = 15): int
    {
        $cutoff = date('Y-m-d H:i:s', time() - ($windowMinutes * 60));
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM login_attempts
             WHERE (email = :email OR ip_address = :ip) AND attempted_at >= :cutoff'
        );
        $stmt->execute([
            'email' => strtolower(trim($email)),
            'ip' => $ip,
            'cutoff' => $cutoff,
        ]);
        return (int) $stmt->fetchColumn();
    }

    public function recordFailure(string $email, string $ip): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO login_attempts (email, ip_address, attempted_at) VALUES (:email, :ip, :attempted_at)'
        );
        $stmt->execute([
            'email' => strtolower(trim($email)),
            'ip' => $ip,
            'attempted_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function clearForEmailAndIp(string $email, string $ip): void
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM login_attempts WHERE email = :email AND ip_address = :ip'
        );
        $stmt->execute([
            'email' => strtolower(trim($email)),
            'ip' => $ip,
        ]);
    }

    public function pruneOld(int $olderThanHours = 24): void
    {
        $cutoff = date('Y-m-d H:i:s', time() - ($olderThanHours * 3600));
        $stmt = $this->pdo->prepare('DELETE FROM login_attempts WHERE attempted_at < :cutoff');
        $stmt->execute(['cutoff' => $cutoff]);
    }
}
