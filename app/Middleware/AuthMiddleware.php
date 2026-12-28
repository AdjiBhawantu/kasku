<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

final class AuthMiddleware
{
    public function handle(Request $request): void
    {
        Session::start();

        if (Session::userId() === null) {
            if ($request->isApi()) {
                Response::jsonError('UNAUTHENTICATED', 'Silakan login terlebih dahulu.', 401);
            }
            Response::redirect(url('/login'));
        }
    }
}
