<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\CategoryRepository;
use App\Repositories\UserRepository;
use App\Repositories\WalletRepository;
use PDO;
use RuntimeException;
use Throwable;

final class UserProvisionService
{
    private UserRepository $users;
    private WalletRepository $wallets;
    private CategoryRepository $categories;

    public function __construct(private PDO $pdo)
    {
        $this->users = new UserRepository($pdo);
        $this->wallets = new WalletRepository($pdo);
        $this->categories = new CategoryRepository($pdo);
    }

    public function createOwner(string $name, string $email, string $password): int
    {
        if ($this->users->findByEmail($email) !== null) {
            throw new RuntimeException("Akun dengan email {$email} sudah terdaftar.");
        }

        $defaults = require dirname(__DIR__, 2) . '/database/seeders/default_data.php';
        $hash = password_hash($password, PASSWORD_DEFAULT);

        $this->pdo->beginTransaction();
        try {
            $userId = $this->users->create($name, $email, $hash);

            foreach ($defaults['wallets'] as $wallet) {
                $this->wallets->create($userId, $wallet['name'], $wallet['type'], 0);
            }
            foreach ($defaults['categories'] as $category) {
                $this->categories->create($userId, $category['name'], $category['type'], $category['icon']);
            }

            $this->pdo->commit();
            return $userId;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }
}
