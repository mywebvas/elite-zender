<?php

namespace App\Http\Controllers;

use App\Platform\Settings;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    /**
     * Generates a clean, canonical XML sitemap for search engines.
     */
    public function sitemap(): Response
    {
        $baseUrl = rtrim(url('/'), '/');
        $now = now()->toAtomString();

        $urls = [
            ['loc' => $baseUrl, 'lastmod' => $now, 'changefreq' => 'daily', 'priority' => '1.0'],
            ['loc' => "{$baseUrl}/terms", 'lastmod' => $now, 'changefreq' => 'monthly', 'priority' => '0.5'],
            ['loc' => "{$baseUrl}/privacy", 'lastmod' => $now, 'changefreq' => 'monthly', 'priority' => '0.5'],
            ['loc' => "{$baseUrl}/llms.txt", 'lastmod' => $now, 'changefreq' => 'weekly', 'priority' => '0.8'],
            ['loc' => "{$baseUrl}/llms-full.txt", 'lastmod' => $now, 'changefreq' => 'weekly', 'priority' => '0.7'],
        ];

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";

        foreach ($urls as $u) {
            $xml .= "    <url>\n";
            $xml .= "        <loc>{$u['loc']}</loc>\n";
            $xml .= "        <lastmod>{$u['lastmod']}</lastmod>\n";
            $xml .= "        <changefreq>{$u['changefreq']}</changefreq>\n";
            $xml .= "        <priority>{$u['priority']}</priority>\n";
            $xml .= "    </url>\n";
        }

        $xml .= '</urlset>';

        return response($xml, 200)
            ->header('Content-Type', 'application/xml; charset=utf-8')
            ->header('Cache-Control', 'public, max-age=3600');
    }

    /**
     * Generates an SEO/AEO optimized robots.txt file respecting admin indexation rules.
     */
    public function robots(): Response
    {
        $indexingEnabled = (bool) Settings::value('seo.indexing_enabled', true);
        $baseUrl = url('/');

        if (! $indexingEnabled) {
            $content = "User-agent: *\nDisallow: /\n";

            return response($content, 200)->header('Content-Type', 'text/plain; charset=utf-8');
        }

        $content = <<<ROBOTS
User-agent: *
Allow: /
Allow: /terms
Allow: /privacy
Allow: /llms.txt
Allow: /llms-full.txt
Disallow: /admin/
Disallow: /dashboard
Disallow: /campaigns/
Disallow: /contacts/
Disallow: /lists/
Disallow: /smtp/
Disallow: /settings/
Disallow: /billing/
Disallow: /automations/
Disallow: /lead-forms/
Disallow: /team/
Disallow: /ambassador/

# AI Crawlers & Answer Engines
User-agent: GPTBot
Allow: /
Allow: /llms.txt
Allow: /llms-full.txt
Disallow: /admin/

User-agent: PerplexityBot
Allow: /
Allow: /llms.txt
Allow: /llms-full.txt
Disallow: /admin/

User-agent: ClaudeBot
Allow: /
Allow: /llms.txt
Allow: /llms-full.txt
Disallow: /admin/

User-agent: Google-Extended
Allow: /
Allow: /llms.txt
Allow: /llms-full.txt
Disallow: /admin/

Sitemap: {$baseUrl}/sitemap.xml
ROBOTS;

        return response($content, 200)
            ->header('Content-Type', 'text/plain; charset=utf-8')
            ->header('Cache-Control', 'public, max-age=86400');
    }
}
