<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * The same form is saved once, however many times it arrives.
 *
 * On a slow line the answer can get lost after the server saved the paper; the person sends the
 * page again and a payment would be written twice. The page puts a key (_once) in every form it
 * sends (layouts/admin/base). When the same key comes back with the same boxes, nothing is saved: the first answer is
 * given again. A form that was refused (a missing box, a rule) can be corrected and sent again.
 */
class OncePerForm
{
    public const FIELD = '_once';

    /** How long a saved form is remembered. */
    private const REMEMBER = 86400;

    /** A form still being saved blocks its copy this long at most (when PHP died on the way). */
    private const WORKING = 120;

    public function handle(Request $request, Closure $next): Response
    {
        $key = $request->isMethodSafe() ? null : $request->request->get(self::FIELD);
        $request->request->remove(self::FIELD);   // nothing behind this needs it
        if (! $request->user() || ! is_string($key) || ! preg_match('/^[A-Za-z0-9-]{12,64}$/', $key)) {
            return $next($request);
        }

        $request->attributes->set('once', true);   // PreventDuplicateSubmits need not guess by the clock
        $name = 'once:'.hash('sha256', implode('|', [$request->user()->getAuthIdentifier(), $request->method(), $request->fullUrl(), $key, $this->boxes($request)]));
        if (! Cache::add($name, ['state' => 'working'], self::WORKING)) {
            return $this->again($request, Cache::get($name));
        }

        try {
            $response = $next($request);
        } catch (\Throwable $e) {
            Cache::forget($name);

            throw $e;
        }

        $answer = $this->saved($request, $response) ? $this->remember($response) : null;
        $answer ? Cache::put($name, $answer, self::REMEMBER) : Cache::forget($name);

        return $response;
    }

    /** Was the form accepted? Refused ones go back with errors or a message in red. */
    private function saved(Request $request, Response $response): bool
    {
        // some screens answer a refusal with status 200 and success: false
        if ($response instanceof JsonResponse && (((array) $response->getData(true))['success'] ?? true) === false) {
            return false;
        }

        return empty($response->exception) && $response->getStatusCode() < 400
            && ! ($request->hasSession() && $request->session()->hasAny(['errors', 'danger', 'error', 'warning']));
    }

    private function remember(Response $response): ?array
    {
        return match (true) {
            $response instanceof RedirectResponse => ['state' => 'saved', 'to' => $response->getTargetUrl()],
            $response instanceof JsonResponse => ['state' => 'saved', 'json' => $response->getData(true), 'status' => $response->getStatusCode()],
            default => null,   // a page or a file: nothing to give again
        };
    }

    private function again(Request $request, ?array $first): Response
    {
        if (($first['state'] ?? null) === 'saved') {
            if (array_key_exists('json', $first)) {
                return response()->json($first['json'], $first['status']);
            }

            return redirect()->to($first['to'])->with('success', __('ui.already_saved'));
        }
        $message = __('ui.already_saving');

        return $request->expectsJson() ? response()->json(['message' => $message], 409) : back()->withInput()->with('danger', $message);
    }

    /** What the boxes hold: the same key with other values is another paper. */
    private function boxes(Request $request): string
    {
        $files = [];
        $all = $request->allFiles();
        array_walk_recursive($all, function ($file) use (&$files) {
            $files[] = $file instanceof UploadedFile ? $file->getClientOriginalName().':'.$file->getSize() : '';
        });

        return json_encode([$request->except(['_token', self::FIELD, ...array_keys($request->allFiles())]), $files], JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR) ?: '';
    }
}
