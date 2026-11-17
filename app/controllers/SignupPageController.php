<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Lib\Auth;
use App\Lib\Json;
use App\Services\SignupPageService;
use InvalidArgumentException;

final class SignupPageController
{
    private SignupPageService $service;

    public function __construct(?SignupPageService $service = null)
    {
        $this->service = $service ?? new SignupPageService();
    }

    /**
     * GET /api/signup-pages — List all signup pages + aggregate stats.
     *
     * @param array<string,string> $params
     */
    public function list(array $params): void
    {
        $result = $this->service->list();
        Json::success($result);
    }

    /**
     * GET /api/signup-pages/:id — Get a single signup page.
     *
     * @param array<string,string> $params
     */
    public function get(array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $page = $this->service->getById($id);

        if (!$page) {
            Json::error('Signup page not found', 'NOT_FOUND', [], 404);
        }

        Json::success($page);
    }

    /**
     * POST /api/signup-pages — Create a new hosted signup page.
     *
     * @param array<string,string> $params
     */
    public function create(array $params): void
    {
        $this->requireCsrf();
        $input = $this->readJsonBody();

        try {
            $page = $this->service->create($input);
            Json::success($page, 201);
        } catch (InvalidArgumentException $e) {
            Json::error($e->getMessage(), 'VALIDATION_ERROR', [], 400);
        }
    }

    /**
     * PUT /api/signup-pages/:id or POST /api/signup-pages/:id — Update a signup page.
     *
     * @param array<string,string> $params
     */
    public function update(array $params): void
    {
        $this->requireCsrf();
        $id = (int) ($params['id'] ?? 0);
        $input = $this->readJsonBody();

        try {
            $page = $this->service->update($id, $input);
            Json::success($page);
        } catch (InvalidArgumentException $e) {
            Json::error($e->getMessage(), 'VALIDATION_ERROR', [], 400);
        }
    }

    /**
     * DELETE /api/signup-pages/:id — Delete a signup page.
     *
     * @param array<string,string> $params
     */
    public function delete(array $params): void
    {
        $this->requireCsrf();
        $id = (int) ($params['id'] ?? 0);

        $deleted = $this->service->delete($id);
        if (!$deleted) {
            Json::error('Signup page not found or already deleted', 'NOT_FOUND', [], 404);
        }

        Json::success(['deleted' => true, 'id' => $id]);
    }

    /**
     * POST /api/signup-pages/:id/toggle-opt-in — Quick toggle double opt-in.
     *
     * @param array<string,string> $params
     */
    public function toggleOptIn(array $params): void
    {
        $this->requireCsrf();
        $id = (int) ($params['id'] ?? 0);

        try {
            $page = $this->service->toggleOptIn($id);
            Json::success($page);
        } catch (InvalidArgumentException $e) {
            Json::error($e->getMessage(), 'VALIDATION_ERROR', [], 400);
        }
    }

    /**
     * POST /api/signup-pages/:id/toggle-status — Quick toggle active/draft.
     *
     * @param array<string,string> $params
     */
    public function toggleStatus(array $params): void
    {
        $this->requireCsrf();
        $id = (int) ($params['id'] ?? 0);

        try {
            $page = $this->service->toggleStatus($id);
            Json::success($page);
        } catch (InvalidArgumentException $e) {
            Json::error($e->getMessage(), 'VALIDATION_ERROR', [], 400);
        }
    }

    private function requireCsrf(): void
    {
        if (isset($_SESSION['admin_email'])) {
            $csrf = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf'] ?? null;
            if (!is_string($csrf) || !Auth::verifyCsrf($csrf)) {
                Json::error('Invalid CSRF token', 'INVALID_CSRF', [], 403);
            }
        }
    }

    /**
     * @return array<string,mixed>
     */
    private function readJsonBody(): array
    {
        $raw = file_get_contents('php://input');
        if ($raw === false || trim($raw) === '') {
            return $_POST;
        }

        try {
            $decoded = Json::decode($raw);

            return is_array($decoded) ? $decoded : [];
        } catch (\Throwable) {
            return [];
        }
    }
}
