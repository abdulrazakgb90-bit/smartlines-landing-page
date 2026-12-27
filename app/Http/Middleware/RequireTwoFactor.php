<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps the admin panel closed to anyone who has not confirmed two-factor authentication
 * (PRD section 2). Fortify only offers 2FA as opt-in, so without this a stolen password
 * alone would open the dashboard, the leads (personal data) and the page editor.
 *
 * Accounts without it are sent to the security settings page to set it up. The settings
 * routes are outside /admin, so there is no redirect loop. Turn it off for local work with
 * ADMIN_REQUIRE_2FA=false; never in production.
 */
class RequireTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! config('site.require_two_factor') || ! $user || $user->two_factor_confirmed_at !== null) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            abort(403, __('admin.two_factor_required'));
        }

        Inertia::flash('toast', ['type' => 'error', 'message' => __('admin.two_factor_required')]);

        return redirect()->route('security.edit');
    }
}
