<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\HttpException;
use App\Core\Session;
use App\Repositories\LoginAttemptRepository;
use App\Repositories\UserRepository;
use PDO;

final class AuthService
{
    private UserRepository $users;
    private LoginAttemptRepository $attempts;

    public function __construct(PDO $pdo)
    {
        $this->users = new UserRepository($pdo);
        $this->attempts = new LoginAttemptRepository($pdo);
    }

    /**
     * @return array{id: int, name: string, email: string}
     */
    public function attemptLogin(string $email, string $password, string $ip): array
    {
        $email = strtolower(trim($email));
        $maxAttempts = (int) Config::get('app.max_login_attempts', 5);
        $windowMinutes = (int) Config::get('app.login_window_minutes', 15);

        $this->attempts->pruneOld(24);

        $failures = $this->attempts->countRecentFailures($email, $ip, $windowMinutes);
        if ($failures >= $maxAttempts) {
            throw new HttpException(
                429,
                'RATE_LIMITED',
                "Terlalu banyak percobaan login gagal. Coba lagi dalam {$windowMinutes} menit."
            );
        }

        $user = $this->users->findByEmail($email);
        $valid = $user !== null && password_verify($password, (string) $user['password_hash']);

        if (!$valid) {
            $this->attempts->recordFailure($email, $ip);
            throw new HttpException(401, 'INVALID_CREDENTIALS', 'Email atau password salah.');
        }

        $this->attempts->clearForEmailAndIp($email, $ip);

        // Regenerasi session ID saat login (NFR-SEC-02)
        Session::regenerate();
        Session::set('user_id', (int) $user['id']);
        Session::set('user_name', (string) $user['name']);
        Session::set('user_email', (string) $user['email']);

        return [
            'id' => (int) $user['id'],
            'name' => (string) $user['name'],
            'email' => (string) $user['email'],
        ];
    }

    public function logout(): void
    {
        Session::destroy();
    }

    public function changePassword(int $userId, string $currentPassword, string $newPassword): void
    {
        $user = $this->users->findById($userId);
        if ($user === null) {
            throw new HttpException(404, 'NOT_FOUND', 'Pengguna tidak ditemukan.');
        }

        if (!password_verify($currentPassword, (string) $user['password_hash'])) {
            throw new HttpException(422, 'VALIDATION_ERROR', 'Password saat ini tidak sesuai.', [
                'current_password' => 'Password saat ini salah.',
            ]);
        }

        if (strlen($newPassword) < 8) {
            throw new HttpException(422, 'VALIDATION_ERROR', 'Data tidak valid', [
                'new_password' => 'Password baru minimal 8 karakter.',
            ]);
        }

        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        $this->users->updatePassword($userId, $hash);
        Session::regenerate();
    }
}
