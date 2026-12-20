<?php

namespace App\Services\Api;

use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * Runs one action of the admin panel for the mobile app, through the website's own route: the same
 * middleware (role, permission), validation and controller code. Only the browser's CSRF check is left
 * out; the app is signed in with its token instead.
 *
 * Returns [status, body, message]: status is 'ok' or 'rejected' (the action refused it, with the reason).
 */
class WebAction
{
    /** Only the admin panel, and never its users, roles, permissions or system settings. */
    private const ALLOWED = '#^admin/(?!users|roles|permissions|settings|audit)#';

    public static function run(string $method, string $path, array $data = []): array
    {
        $method = strtoupper($method);
        $path = ltrim($path, '/');
        if (! preg_match(self::ALLOWED, $path) || ! in_array($method, ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return ['rejected', null, 'This action is not available in the app.', 403];
        }

        $outer = app('request');
        $user = Auth::user();
        $sub = Request::create('/'.$path, $method, $data);
        $sub->headers->set('Accept', 'application/json');
        $sub->headers->set('X-Requested-With', 'XMLHttpRequest');
        // the app's changes are made once already (api_ops), never refused as repeats
        $sub->attributes->set('mobile_op', true);
        $sub->setUserResolver(fn () => $user);

        try {
            $route = Route::getRoutes()->match($sub);
        } catch (HttpExceptionInterface) {
            return ['rejected', null, 'Unknown action: '.$method.' '.$path, 404];
        }
        $route->withoutMiddleware([VerifyCsrfToken::class, ValidateCsrfToken::class]);

        app()->instance('request', $sub);
        try {
            $response = Route::dispatchToRoute($sub);
        } catch (ValidationException $e) {
            return ['rejected', null, collect($e->errors())->flatten()->first(), 422];
        } finally {
            app()->instance('request', $outer);
            Auth::setUser($user);
        }

        $code = $response->getStatusCode();
        $body = $response instanceof JsonResponse ? $response->getData(true) : null;
        $message = is_array($body) ? ($body['message'] ?? $body['error'] ?? null) : null;
        if ($code === 422 && is_array($body['errors'] ?? null)) {
            $message = collect($body['errors'])->flatten()->first() ?? $message;
        }

        // a redirect means the panel refused (permission, missing record) unless it carries success
        if ($response instanceof RedirectResponse) {
            $session = $sub->hasSession() ? $sub->session() : null;
            $error = $session?->get('error') ?? $session?->get('errors')?->first();
            if ($error || ! $session?->has('success')) {
                return ['rejected', null, $error ?: 'Not allowed.', 403];
            }

            return ['ok', ['message' => $session->get('success')], $session->get('success'), 200];
        }

        $refused = $code >= 400
            || (is_array($body) && (($body['success'] ?? null) === false || ($body['status'] ?? null) === false || ($body['status'] ?? null) === 'error'));
        if ($refused) {
            return [$code >= 500 && ! is_array($body) ? 'error' : 'rejected', $body, $message ?: 'Refused ('.$code.').', $code];
        }

        return ['ok', $body, $message, $code];
    }

    /** The newest id of a table, to find the row an action created. */
    public static function lastId(?string $table): ?int
    {
        if (! $table || ! preg_match('/^[a-z_]+$/', $table)) {
            return null;
        }

        return DB::table($table)->max('id');
    }
}
