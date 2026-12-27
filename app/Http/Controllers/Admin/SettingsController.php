<?php

namespace App\Http\Controllers\Admin;

use Inertia\Inertia;
use Inertia\Response;

/** Placeholder until the Identity and Settings phase: the URL exists and is admin-only already. */
class SettingsController extends AdminController
{
    public function __invoke(): Response
    {
        return Inertia::render('admin/Settings');
    }
}
