<?php

declare(strict_types=1);

namespace App;

use App\Lib\Auth;
use App\Lib\Db;
use App\Lib\DemoMode;
use App\Lib\Edition;
use App\Lib\EncryptionKeyNotice;
use App\Lib\Json;
use App\Lib\Url;

/**
 * Micro-router: [method, pattern] -> [controller class, action method].
 * Routes are registered under one of three guards (separate
 * public / session / API-key route groups):
 *   - public(): no auth (installer redirects here happen elsewhere; this is
 *     for things like /login itself).
 *   - session(): requires an authenticated admin session; redirects to
 *     /login otherwise.
 *   - apiKey(): requires `Authorization: Bearer <key>`. Registered
 *     as a capability now so route registration doesn't need to change
 *     later, but no controller uses it until /api/* endpoints
 *     exist.
 *
 * `:id`-style path segments are captured and passed to the action as named
 * parameters.
 */
final class Router
{
    private const GUARD_PUBLIC = 'public';
    private const GUARD_SESSION = 'session';
    private const GUARD_API = 'api';
    private const GUARD_API_KEY = 'apikey';

    /**
     * @var array<int, array{method: string, pattern: string, regex: string, params: string[], controller: string, action: string, guard: string, scope: ?string}>
     */
    private array $routes = [];

    public function public(string $method, string $pattern, string $controller, string $action): void
    {
        $this->register($method, $pattern, $controller, $action, self::GUARD_PUBLIC, null);
    }

    public function session(string $method, string $pattern, string $controller, string $action): void
    {
        $this->register($method, $pattern, $controller, $action, self::GUARD_SESSION, null);
    }

    public function api(string $method, string $pattern, string $controller, string $action, ?string $scope = null): void
    {
        $this->register($method, $pattern, $controller, $action, self::GUARD_API, $scope);
    }

    public function apiKey(string $method, string $pattern, string $controller, string $action, ?string $scope = null): void
    {
        $this->register($method, $pattern, $controller, $action, self::GUARD_API_KEY, $scope);
    }

    private function register(string $method, string $pattern, string $controller, string $action, string $guard, ?string $scope): void
    {
        $paramNames = [];
        $regex = preg_replace_callback('#:([a-zA-Z_][a-zA-Z0-9_]*)#', static function (array $m) use (&$paramNames): string {
            $paramNames[] = $m[1];

            return '(?P<' . $m[1] . '>[^/]+)';
        }, $pattern);

        $this->routes[] = [
            'method' => strtoupper($method),
            'pattern' => $pattern,
            'regex' => '#^' . $regex . '$#',
            'params' => $paramNames,
            'controller' => $controller,
            'action' => $action,
            'guard' => $guard,
            'scope' => $scope,
        ];
    }

    public function dispatch(string $method, string $path): void
    {
        $method = strtoupper($method);
        $requestPath = (string) parse_url($path, PHP_URL_PATH);
        $requestPath = Url::stripBasePath($requestPath); // subfolder installs — strip e.g. '/campaign' before matching
        $path = '/' . trim($requestPath, '/');
        $path = $path === '/' ? $path : rtrim($path, '/');

        foreach ($this->routes as $route) {
            $matchesMethod = $route['method'] === $method || ($method === 'HEAD' && $route['method'] === 'GET');
            if (!$matchesMethod) {
                continue;
            }

            if (preg_match($route['regex'], $path, $matches) !== 1) {
                continue;
            }

            $params = [];

            foreach ($route['params'] as $name) {
                $params[$name] = $matches[$name];
            }

            $this->runGuard($route['guard'], $route['scope']);

            if (!DemoMode::allowsRoute($method, $route['pattern'])) {
                $this->refuseInDemoMode($path);

                return;
            }

            if ($route['guard'] === self::GUARD_SESSION || $route['guard'] === self::GUARD_API) {
                Auth::enforceCsrf($method);
            }

            // After a one-click install the encryption key has not been shown yet: admin pages wait for that page.
            if ($route['guard'] === self::GUARD_SESSION && EncryptionKeyNotice::redirectsFrom($method, $path)
                && EncryptionKeyNotice::pending(Db::pdo())) {
                header('Location: ' . Url::to(EncryptionKeyNotice::PATH), true, 302);

                return;
            }

            // After authentication and CSRF, before the controller class is resolved: a Pro route whose
            // capability is off never loads its controller, for session and API key callers alike.
            $capability = Edition::capabilityForRoute($method, $path);
            if ($capability !== null && !Edition::can($capability)) {
                $this->refuseWithoutCapability($capability);
            }

            $controller = new $route['controller']();
            $controller->{$route['action']}($params);

            return;
        }

        http_response_code(404);
        echo 'Not found.';
    }

    /**
     * Demo mode keeps a fixed list of actions open (see DemoMode). API callers get the standard error envelope with a
     * stable code the front end recognises; page requests go back to the dashboard.
     */
    private function refuseInDemoMode(string $path): void
    {
        if (str_starts_with($path, '/api/')) {
            Json::error(__('demo.blocked'), DemoMode::ERROR_CODE, [], 403);
        }

        header('Location: ' . Url::to('/dashboard'), true, 302);
    }

    /**
     * Standard 403 envelope for a route whose capability is off in this edition. Nothing is logged and no detail
     * beyond the capability name is exposed.
     */
    private function refuseWithoutCapability(string $capability): never
    {
        if ($capability === 'starter_credits_free') {
            Json::error(__('edition.starter_requires_paid_license'), 'STARTER_REQUIRES_PAID_LICENSE', ['capability' => $capability], 403);
        }

        Json::error(__('edition.pro_required'), 'PRO_EDITION_REQUIRED', ['capability' => $capability], 403);
    }

    private function runGuard(string $guard, ?string $scope): void
    {
        match ($guard) {
            self::GUARD_PUBLIC => null,
            self::GUARD_SESSION => Auth::requireSession(),
            self::GUARD_API => Auth::requireApiOrSession($scope),
            self::GUARD_API_KEY => Auth::requireApiKey($scope),
            default => throw new \LogicException("Unknown route guard: {$guard}"),
        };
    }
}
