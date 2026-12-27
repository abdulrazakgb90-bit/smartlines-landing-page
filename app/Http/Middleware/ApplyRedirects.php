<?php

namespace App\Http\Middleware;

use App\Models\Redirect;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Sends visitors from an old path to its new one, as managed in the dashboard (PRD section 6). */
class ApplyRedirects
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            return $next($request);
        }

        $rule = Redirect::lookup()[Redirect::normalise('/'.ltrim($request->getPathInfo(), '/'))] ?? null;

        if (! $rule) {
            return $next($request);
        }

        // Keep the visitor's query string (utm tags and so on) when the target has none.
        $to = $rule['to'];
        $query = $request->getQueryString();

        if ($query && ! str_contains($to, '?')) {
            $to .= '?'.$query;
        }

        return redirect()->to($to, $rule['status']);
    }
}
