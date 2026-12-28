<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Services\AuthService;

final class SettingsApiController
{
    public function changePassword(Request $request): void
    {
        $userId = (int) Session::userId();
        $input = $request->all();
        $v = new Validator();

        $current = is_string($input['current_password'] ?? null) ? (string) $input['current_password'] : '';
        $new = is_string($input['new_password'] ?? null) ? (string) $input['new_password'] : '';
        $confirm = is_string($input['confirm_password'] ?? null) ? (string) $input['confirm_password'] : '';

        if ($current === '') {
            $v->addError('current_password', 'Password saat ini wajib diisi.');
        }
        if (strlen($new) < 8) {
            $v->addError('new_password', 'Password baru minimal 8 karakter.');
        }
        if ($new !== $confirm) {
            $v->addError('confirm_password', 'Konfirmasi password tidak cocok.');
        }
        $v->failIfErrors();

        $service = new AuthService(Database::connection());
        $service->changePassword($userId, $current, $new);

        Response::jsonSuccess(['updated' => true]);
    }
}
