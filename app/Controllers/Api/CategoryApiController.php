<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Services\CategoryService;

final class CategoryApiController
{
    public function index(Request $request): void
    {
        $userId = (int) Session::userId();
        $type = $request->query('type');
        $typeFilter = ($type === 'income' || $type === 'expense') ? $type : null;

        $service = new CategoryService(Database::connection());
        Response::jsonSuccess(['items' => $service->list($userId, $typeFilter)]);
    }

    public function store(Request $request): void
    {
        $userId = (int) Session::userId();
        $input = $request->all();
        $v = new Validator();

        $name = $v->requiredString($input['name'] ?? '', 'name', 'Nama kategori', 1, 60);
        $type = $v->enum($input['type'] ?? '', ['income', 'expense'], 'type', 'Jenis kategori');
        $icon = is_string($input['icon'] ?? null) ? trim((string) $input['icon']) : 'tag';
        $v->failIfErrors();

        $service = new CategoryService(Database::connection());
        Response::jsonSuccess($service->create($userId, $name, $type, $icon), 201);
    }

    public function update(Request $request): void
    {
        $userId = (int) Session::userId();
        $id = $request->intParam('id');
        $input = $request->all();
        $v = new Validator();

        $name = $v->requiredString($input['name'] ?? '', 'name', 'Nama kategori', 1, 60);
        $icon = is_string($input['icon'] ?? null) ? trim((string) $input['icon']) : 'tag';
        $v->failIfErrors();

        $service = new CategoryService(Database::connection());
        Response::jsonSuccess($service->update($userId, $id, $name, $icon));
    }
}
