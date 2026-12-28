<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * The same change sent twice within a few seconds (a double click, or a slow connection that sends
 * the form again) is saved once: the second one is answered with 409 and changes nothing.
 * A form that carries its own key is left to OncePerForm, which knows a repeat from a second paper.
 * Different data, or the same data after the pause, goes through as usual.
 */
class PreventDuplicateSubmits
{
    private const SECONDS = 10;

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethodSafe() || $request->is('login', 'logout', 'api/*', 'admin/attendance/fetch') || $request->attributes->get('mobile_op') || $request->attributes->get('once')) {
            return $next($request);
        }
        $payload = $request->except(['_token', '_method']);
        ksort($payload);
        $key = 'dup:'.sha1(implode('|', [
            optional($request->user())->id ?? $request->ip(),
            $request->method(),
            $request->path(),
            json_encode($payload),
        ]));
        try {
            $first = Cache::add($key, 1, self::SECONDS);
        } catch (\Throwable $e) {
            report($e);
            $first = true; // without a cache nothing is refused
        }
        if (! $first) {
            $message = __('ui.already_saving');
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'duplicate' => true, 'message' => $message], 409);
            }

            return back()->with('warning', $message);
        }

        return $next($request);
    }
}
