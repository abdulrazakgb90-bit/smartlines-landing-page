<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Support\PageSeo;
use Illuminate\Http\Response;

/** robots.txt: the admin and account screens are always closed; everything else follows the SEO settings. */
class RobotsController extends Controller
{
    public function __invoke(): Response
    {
        $lines = ['User-agent: *'];

        if (Setting::get('seo', 'robots_block_all', false)) {
            $lines[] = 'Disallow: /';
        } else {
            foreach (['/admin', '/settings', '/login', ...(array) Setting::get('seo', 'robots_disallow', [])] as $path) {
                $lines[] = 'Disallow: '.$path;
            }

            $lines[] = 'Allow: /';
        }

        $lines[] = '';
        $lines[] = 'Sitemap: '.PageSeo::url('/sitemap.xml');

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
