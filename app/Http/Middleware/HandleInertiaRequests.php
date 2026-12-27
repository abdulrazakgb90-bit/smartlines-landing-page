<?php

namespace App\Http\Middleware;

use App\Models\Lead;
use App\Models\Product;
use App\Models\Service;
use App\Models\User;
use App\Support\SiteIcon;
use App\Support\SiteSettings;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'site' => fn () => SiteSettings::forFrontend(),
            // The logo in the admin panel and the sign-in screens: the uploaded site icon, or the default.
            'siteIcon' => fn () => SiteIcon::url(192),
            'auth' => [
                'user' => $request->user(),
                // Only decides which menu items to show. The server enforces every one of these on its own.
                'can' => fn () => ($user = $request->user()) ? [
                    'admin' => $user->can('access-admin'),
                    'leads' => $user->can('viewAny', Lead::class),
                    'products' => $user->can('viewAny', Product::class),
                    'services' => $user->can('viewAny', Service::class),
                    'users' => $user->can('viewAny', User::class),
                    'settings' => $user->can('manage-settings'),
                ] : null,
            ],
            // Admin UI text (lang/ar/admin.php), sent only to admin and account screens.
            'admin' => fn () => $request->is('admin', 'admin/*', 'settings', 'settings/*') ? __('admin') : null,
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
