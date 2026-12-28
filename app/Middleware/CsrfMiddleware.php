<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

final class CsrfMiddleware
{
    public function handle(Request $request): void
    {
        if (in_array($request->rawMethod(), ['GET', 'HEAD', 'OPTIONS'], true)) {
            return;
        }

        Session::start();
        $token = $request->csrfToken();

        if (!Csrf::validate($token)) {
            if ($request->isApi()) {
                Response::jsonError('INVALID_CSRF', 'Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.', 403);
            }
            Session::flash('error', 'Sesi formulir kedaluwarsa. Silakan coba lagi.');
            Response::redirect(url($request->path()));
        }
    }
}
