<?php

declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Database;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;
use App\Services\AuthService;

final class AuthController
{
    public function showLogin(Request $request): void
    {
        Session::start();
        if (Session::userId() !== null) {
            Response::redirect(url('/'));
        }

        $html = View::render('pages/login', [
            'title' => 'Masuk · KasKu',
            'error' => Session::pullFlash('error'),
            'oldEmail' => (string) Session::pullFlash('old_email', ''),
        ], 'layouts/auth');

        Response::html($html);
    }

    public function login(Request $request): void
    {
        Session::start();
        $validator = new Validator();
        $email = $validator->email($request->input('email'));
        $password = is_string($request->input('password')) ? (string) $request->input('password') : '';

        if ($password === '') {
            $validator->addError('password', 'Password wajib diisi.');
        }

        if ($validator->hasErrors()) {
            $errors = $validator->errors();
            Session::flash('error', reset($errors));
            Session::flash('old_email', $email);
            Response::redirect(url('/login'));
        }

        try {
            $service = new AuthService(Database::connection());
            $service->attemptLogin($email, $password, $request->ip());
            Response::redirect(url('/'));
        } catch (HttpException $e) {
            Session::flash('error', $e->getMessage());
            Session::flash('old_email', $email);
            Response::redirect(url('/login'));
        }
    }

    public function logout(Request $request): void
    {
        Session::start();
        $service = new AuthService(Database::connection());
        $service->logout();
        Response::redirect(url('/login'));
    }
}
